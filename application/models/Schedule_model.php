<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Schedule_model
 * Mesin Resolusi Jadwal Harian Terpadu (Single Source of Truth)
 * Menggabungkan: Izin/Cuti Disetujui -> Kalender Libur & Jam Khusus -> Shift -> Pola Kerja Rutin
 */
class Schedule_model extends CI_Model {

    private static $schema_checked = false;
    private static $cache_setting = null;
    private static $cache_kalender = null;
    private static $cache_polas = null;
    private static $cache_pola_det = null;
    private static $cache_emp_pola = [];

    public function __construct() {
        parent::__construct();
        $this->load->database();
    }

    /**
     * Membersihkan cache internal (dipanggil setelah mutasi data aturan/kalender).
     */
    public function clear_cache() {
        self::$cache_setting = null;
        self::$cache_kalender = null;
        self::$cache_polas = null;
        self::$cache_pola_det = null;
        self::$cache_emp_pola = [];
    }

    /**
     * Self-healing migration guard: memastikan kolom Kalender Hari Khusus,
     * Sanksi Dinamis Global, dan Kolom Alfa/Potongan Disiplin tersedia tanpa mengganggu data lama.
     */
    public function ensure_schedule_schema() {
        if (self::$schema_checked) {
            return true;
        }
        self::$schema_checked = true;

        try {
            // 1. Pastikan tabel m_gaji_hari_khusus tersedia & lengkap kolom dinamisnya
            if ($this->db->query("SHOW TABLES LIKE 'm_gaji_hari_khusus'")->num_rows() == 0) {
                $this->db->query("CREATE TABLE IF NOT EXISTS `m_gaji_hari_khusus` (
                    `id` INT(11) NOT NULL AUTO_INCREMENT,
                    `tanggal` DATE NOT NULL,
                    `tanggal_selesai` DATE NULL DEFAULT NULL,
                    `keterangan` VARCHAR(255) NOT NULL,
                    `jenis_aturan` ENUM('libur','jam_khusus','bebas_pulang_awal') NOT NULL DEFAULT 'bebas_pulang_awal',
                    `jam_masuk_khusus` TIME NULL DEFAULT NULL,
                    `jam_pulang_khusus` TIME NULL DEFAULT NULL,
                    `jam_super_early_khusus` TIME NULL DEFAULT NULL,
                    `toleransi_menit_khusus` INT(11) NULL DEFAULT NULL,
                    `berlaku_untuk` VARCHAR(20) NOT NULL DEFAULT 'semua',
                    `target_pola_ids` TEXT NULL DEFAULT NULL,
                    `boleh_pulang_awal` ENUM('y','n') NOT NULL DEFAULT 'y',
                    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                    PRIMARY KEY (`id`),
                    KEY `idx_tgl_range` (`tanggal`, `tanggal_selesai`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
            } else {
                $cols_hk = $this->_get_column_names('m_gaji_hari_khusus');
                $alters_hk = [];
                if (!in_array('tanggal_selesai', $cols_hk)) {
                    $alters_hk[] = "ADD COLUMN `tanggal_selesai` DATE NULL DEFAULT NULL AFTER `tanggal`";
                }
                if (!in_array('jenis_aturan', $cols_hk)) {
                    $alters_hk[] = "ADD COLUMN `jenis_aturan` ENUM('libur','jam_khusus','bebas_pulang_awal') NOT NULL DEFAULT 'bebas_pulang_awal' AFTER `keterangan`";
                }
                if (!in_array('jam_masuk_khusus', $cols_hk)) {
                    $alters_hk[] = "ADD COLUMN `jam_masuk_khusus` TIME NULL DEFAULT NULL AFTER `jenis_aturan`";
                }
                if (!in_array('jam_pulang_khusus', $cols_hk)) {
                    $alters_hk[] = "ADD COLUMN `jam_pulang_khusus` TIME NULL DEFAULT NULL AFTER `jam_masuk_khusus`";
                }
                if (!in_array('jam_super_early_khusus', $cols_hk)) {
                    $alters_hk[] = "ADD COLUMN `jam_super_early_khusus` TIME NULL DEFAULT NULL AFTER `jam_pulang_khusus`";
                }
                if (!in_array('toleransi_menit_khusus', $cols_hk)) {
                    $alters_hk[] = "ADD COLUMN `toleransi_menit_khusus` INT(11) NULL DEFAULT NULL AFTER `jam_super_early_khusus`";
                }
                if (!in_array('berlaku_untuk', $cols_hk)) {
                    $alters_hk[] = "ADD COLUMN `berlaku_untuk` VARCHAR(20) NOT NULL DEFAULT 'semua' AFTER `toleransi_menit_khusus`";
                }
                if (!in_array('target_pola_ids', $cols_hk)) {
                    $alters_hk[] = "ADD COLUMN `target_pola_ids` TEXT NULL DEFAULT NULL AFTER `berlaku_untuk`";
                }
                if (!empty($alters_hk)) {
                    $this->db->query("ALTER TABLE `m_gaji_hari_khusus` " . implode(', ', $alters_hk));
                }

                // Hapus UNIQUE constraint lama agar tanggal sama boleh dipakai berbeda antar Pola Kerja
                $uniq = $this->db->query("SHOW INDEX FROM `m_gaji_hari_khusus` WHERE Key_name = 'idx_tgl_khusus' AND Non_unique = 0")->num_rows();
                if ($uniq > 0) {
                    $this->db->query("ALTER TABLE `m_gaji_hari_khusus` DROP INDEX `idx_tgl_khusus`, ADD INDEX `idx_tgl_range` (`tanggal`, `tanggal_selesai`)");
                }

                // Sinkronkan baris lama yang tanggal_selesai-nya masih NULL
                $this->db->query("UPDATE `m_gaji_hari_khusus` SET `tanggal_selesai` = `tanggal` WHERE `tanggal_selesai` IS NULL");
            }

            // 2. Kolom Sanksi Dinamis pada m_gaji_setting_global
            if ($this->db->query("SHOW TABLES LIKE 'm_gaji_setting_global'")->num_rows() > 0) {
                $cols_sg = $this->_get_column_names('m_gaji_setting_global');
                $alters_sg = [];
                if (!in_array('alfa_kebijakan', $cols_sg)) {
                    $alters_sg[] = "ADD COLUMN `alfa_kebijakan` VARCHAR(30) NOT NULL DEFAULT 'gugur_semua' AFTER `nominal_bonus_tier2`";
                }
                if (!in_array('potongan_alfa_harian', $cols_sg)) {
                    $alters_sg[] = "ADD COLUMN `potongan_alfa_harian` DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER `alfa_kebijakan`";
                }
                if (!in_array('telat_kebijakan', $cols_sg)) {
                    $alters_sg[] = "ADD COLUMN `telat_kebijakan` VARCHAR(30) NOT NULL DEFAULT 'gugur_bonus' AFTER `potongan_alfa_harian`";
                }
                if (!in_array('mode_potongan_telat', $cols_sg)) {
                    $alters_sg[] = "ADD COLUMN `mode_potongan_telat` VARCHAR(30) NOT NULL DEFAULT 'melebihi_batas' AFTER `telat_kebijakan`";
                }
                if (!in_array('potongan_telat_nominal', $cols_sg)) {
                    $alters_sg[] = "ADD COLUMN `potongan_telat_nominal` DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER `mode_potongan_telat`";
                }
                if (!empty($alters_sg)) {
                    $this->db->query("ALTER TABLE `m_gaji_setting_global` " . implode(', ', $alters_sg));
                }
            }

            // 3. Kolom Transparansi Disiplin pada tx_gaji_karyawan
            if ($this->db->query("SHOW TABLES LIKE 'tx_gaji_karyawan'")->num_rows() > 0) {
                $cols_gk = $this->_get_column_names('tx_gaji_karyawan');
                $alters_gk = [];
                if (!in_array('hari_wajib_kerja', $cols_gk)) {
                    $alters_gk[] = "ADD COLUMN `hari_wajib_kerja` INT(11) NOT NULL DEFAULT 0 AFTER `hari_hadir_presensi`";
                }
                if (!in_array('hari_alfa_count', $cols_gk)) {
                    $alters_gk[] = "ADD COLUMN `hari_alfa_count` INT(11) NOT NULL DEFAULT 0 AFTER `hari_wajib_kerja`";
                }
                if (!in_array('pulang_cepat_count', $cols_gk)) {
                    $alters_gk[] = "ADD COLUMN `pulang_cepat_count` INT(11) NOT NULL DEFAULT 0 AFTER `datang_lewat_0630_count`";
                }
                if (!in_array('potongan_kedisiplinan', $cols_gk)) {
                    $alters_gk[] = "ADD COLUMN `potongan_kedisiplinan` DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER `potongan_lainnya`";
                }
                if (!empty($alters_gk)) {
                    $this->db->query("ALTER TABLE `tx_gaji_karyawan` " . implode(', ', $alters_gk));
                }
            }
        } catch (\Throwable $e) {
            log_message('error', 'Schedule_model::ensure_schedule_schema error: ' . $e->getMessage());
        }

        return true;
    }

    private function _get_column_names($table) {
        $cols = [];
        $q = $this->db->query("SHOW COLUMNS FROM `{$table}`");
        if ($q) {
            foreach ($q->result_array() as $r) {
                $cols[] = $r['Field'];
            }
        }
        return $cols;
    }

    /**
     * Mengambil parameter global beserta default kolom sanksi dinamis.
     */
    public function get_setting_global() {
        $this->ensure_schedule_schema();
        if (self::$cache_setting !== null) {
            return self::$cache_setting;
        }

        $query = $this->db->query("SELECT * FROM m_gaji_setting_global WHERE setting_id = 1")->row_array();
        $defaults = [
            'setting_id'               => 1,
            'jam_masuk_standar'        => '06:45:00',
            'toleransi_menit'          => 3,
            'jam_masuk_super_early'    => '06:30:00',
            'max_toleransi_telat'      => 3,
            'nominal_bonus_tier1'      => 50000.00,
            'nominal_bonus_tier2'      => 50000.00,
            'alfa_kebijakan'           => 'gugur_semua',
            'potongan_alfa_harian'     => 0.00,
            'telat_kebijakan'          => 'gugur_bonus',
            'mode_potongan_telat'      => 'melebihi_batas',
            'potongan_telat_nominal'   => 0.00,
            'tarif_makan_lama'         => 5000.00,
            'tarif_makan_baru'         => 2500.00,
            'tarif_masa_kerja_tahunan' => 15000.00,
            'nominal_wali_kelas'       => 25000.00,
            'rekening_debit_yayasan'   => '219701000399305',
            'bank_sumber_yayasan'      => 'BRI'
        ];

        self::$cache_setting = $query ? array_merge($defaults, $query) : $defaults;
        return self::$cache_setting;
    }

    /**
     * Daftar pola kerja aktif untuk dropdown / checkbox UI.
     */
    public function get_all_pola_kerja() {
        if (self::$cache_polas !== null) {
            return self::$cache_polas;
        }
        $rows = $this->db->query("SELECT * FROM m_pola_kerja WHERE is_del = 'n' ORDER BY pola_kerja_id ASC")->result_array();
        $map = [];
        foreach ($rows as $r) {
            $map[(int)$r['pola_kerja_id']] = $r;
        }
        self::$cache_polas = $map;
        return self::$cache_polas;
    }

    private function _get_pola_det_map() {
        if (self::$cache_pola_det !== null) {
            return self::$cache_pola_det;
        }
        $rows = $this->db->query("SELECT * FROM m_pola_kerja_det")->result_array();
        $map = [];
        foreach ($rows as $r) {
            $pid = (int)$r['pola_kerja_id'];
            $day = (int)$r['is_day'];
            $map[$pid][$day] = $r;
        }
        self::$cache_pola_det = $map;
        return self::$cache_pola_det;
    }

    /**
     * Mengambil seluruh aturan kalender hari khusus / libur dalam cache request.
     */
    public function get_all_kalender_rules() {
        $this->ensure_schedule_schema();
        if (self::$cache_kalender !== null) {
            return self::$cache_kalender;
        }
        $rows = $this->db->query("SELECT * FROM m_gaji_hari_khusus ORDER BY tanggal DESC, id DESC")->result_array();
        foreach ($rows as &$r) {
            if (empty($r['tanggal_selesai'])) {
                $r['tanggal_selesai'] = $r['tanggal'];
            }
            if (empty($r['jenis_aturan'])) {
                $r['jenis_aturan'] = 'bebas_pulang_awal';
            }
            if (empty($r['berlaku_untuk'])) {
                $r['berlaku_untuk'] = 'semua';
            }
            $r['target_pola_array'] = $this->_parse_pola_ids(isset($r['target_pola_ids']) ? $r['target_pola_ids'] : '');
        }
        self::$cache_kalender = $rows;
        return self::$cache_kalender;
    }

    /**
     * Mengambil semua aturan kalender yang aktif pada tanggal tertentu (untuk banner Kehadiran Harian).
     */
    public function get_kalender_rules_for_date($tanggal) {
        $all = $this->get_all_kalender_rules();
        $matched = [];
        foreach ($all as $r) {
            $start = $r['tanggal'];
            $end   = !empty($r['tanggal_selesai']) ? $r['tanggal_selesai'] : $start;
            if ($tanggal >= $start && $tanggal <= $end) {
                $matched[] = $r;
            }
        }
        return $matched;
    }

    private function _parse_pola_ids($raw) {
        if (empty($raw)) {
            return [];
        }
        $decoded = json_decode((string)$raw, true);
        if (is_array($decoded)) {
            return array_values(array_filter(array_map('intval', $decoded)));
        }
        return array_values(array_filter(array_map('intval', explode(',', (string)$raw))));
    }

    /**
     * Mengambil pola kerja aktif pegawai pada tanggal evaluasi.
     */
    public function get_employee_pola_for_date($pegawai_id, $tanggal) {
        $pid = (int)$pegawai_id;
        if (!isset(self::$cache_emp_pola[$pid])) {
            $q = $this->db->query(
                "SELECT a.pegawai_pola_id, a.pegawai_id, a.pola_kerja_id, a.mulai_berlaku_tanggal, a.dari_hari_ke,
                        b.nama_pola, b.jumlah_hari_siklus, b.toleransi_terlambat
                 FROM m_pegawai_pola a
                 JOIN m_pola_kerja b ON a.pola_kerja_id = b.pola_kerja_id
                 WHERE a.pegawai_id = ? AND a.is_selected = 'y' AND a.is_del = 'n' AND b.is_del = 'n'
                 ORDER BY a.pegawai_pola_id DESC LIMIT 1",
                [$pid]
            )->row_array();
            self::$cache_emp_pola[$pid] = $q ?: false;
        }

        $ep = self::$cache_emp_pola[$pid];
        if (!$ep || empty($ep['mulai_berlaku_tanggal']) || $tanggal < $ep['mulai_berlaku_tanggal']) {
            return null;
        }

        $siklus = max(1, (int)$ep['jumlah_hari_siklus']);
        $jarak_hari = (int)floor((strtotime($tanggal) - strtotime($ep['mulai_berlaku_tanggal'])) / 86400);
        if ($jarak_hari < 0) {
            return null;
        }

        $pola_id = (int)$ep['pola_kerja_id'];
        $det_map = $this->_get_pola_det_map();
        $pola_rows = isset($det_map[$pola_id]) ? $det_map[$pola_id] : [];

        $has_explicit_off = false;
        foreach ($pola_rows as $dr) {
            if (isset($dr['is_work']) && $dr['is_work'] === 'n') {
                $has_explicit_off = true;
                break;
            }
        }

        // Pola mingguan standar (5 hari = Sen-Jum, 6 hari = Sen-Sab) tanpa baris libur eksplisit di DB:
        // petakan ke hari kalender (ISO N) agar Sabtu/Minggu tidak tergeser & tidak dihitung alfa.
        if (($siklus === 5 || $siklus === 6) && !$has_explicit_off) {
            $dow = (int)date('N', strtotime($tanggal)); // 1=Senin .. 7=Minggu
            if ($dow > $siklus) {
                $fallback = isset($pola_rows[1]) ? $pola_rows[1] : (!empty($pola_rows) ? reset($pola_rows) : null);
                return [
                    'pola_kerja_id'         => $pola_id,
                    'nama_pola'             => $ep['nama_pola'],
                    'mulai_berlaku_tanggal' => $ep['mulai_berlaku_tanggal'],
                    'is_day'                => $dow,
                    'is_work'               => 'n',
                    'jam_masuk'             => ($fallback && !empty($fallback['jam_masuk'])) ? $fallback['jam_masuk'] : '07:00',
                    'jam_pulang'            => ($fallback && !empty($fallback['jam_pulang'])) ? $fallback['jam_pulang'] : '14:00',
                    'toleransi_terlambat'   => (int)$ep['toleransi_terlambat']
                ];
            }
            $day_idx = $dow;
        } else {
            $hari_ke_raw = $jarak_hari + (int)$ep['dari_hari_ke'];
            $day_idx = ((($hari_ke_raw - 1) % $siklus) + $siklus) % $siklus + 1;
        }

        $det = isset($pola_rows[$day_idx]) ? $pola_rows[$day_idx] : null;

        return [
            'pola_kerja_id'         => $pola_id,
            'nama_pola'             => $ep['nama_pola'],
            'mulai_berlaku_tanggal' => $ep['mulai_berlaku_tanggal'],
            'is_day'                => $day_idx,
            'is_work'               => $det ? $det['is_work'] : 'y',
            'jam_masuk'             => $det && !empty($det['jam_masuk']) ? $det['jam_masuk'] : '07:00',
            'jam_pulang'            => $det && !empty($det['jam_pulang']) ? $det['jam_pulang'] : '14:00',
            'toleransi_terlambat'   => (int)$ep['toleransi_terlambat']
        ];
    }

    /**
     * Memilih aturan kalender yang paling spesifik untuk (pegawai, pola, tanggal).
     * Aturan spesifik pola (`pola_tertentu`) mengalahkan aturan `semua`.
     */
    public function get_matching_kalender_rule($tanggal, $pola_kerja_id = null) {
        $candidates = $this->get_kalender_rules_for_date($tanggal);
        if (empty($candidates)) {
            return null;
        }

        $specific_match = null;
        $global_match = null;

        foreach ($candidates as $rule) {
            $scope = isset($rule['berlaku_untuk']) ? $rule['berlaku_untuk'] : 'semua';
            if ($scope === 'pola_tertentu') {
                if ($pola_kerja_id !== null && in_array((int)$pola_kerja_id, $rule['target_pola_array'], true)) {
                    if ($specific_match === null) {
                        $specific_match = $rule;
                    }
                }
            } else {
                if ($global_match === null) {
                    $global_match = $rule;
                }
            }
        }

        return $specific_match !== null ? $specific_match : $global_match;
    }

    /**
     * Resolusi lengkap jadwal kerja harian pegawai pada suatu tanggal.
     * Hirarki Prioritas:
     * 1) Izin / Sakit / Cuti disetujui (dicek di pemanggil atau lewat param $approved_izin)
     * 2) Kalender Libur & Hari Khusus (libur / jam_khusus / bebas_pulang_awal)
     * 3) Shift Individual (tx_shift)
     * 4) Pola Kerja Rutin (m_pola_kerja_det) & Acuan Global 2-Tier
     *
     * @param int $pegawai_id
     * @param string $tanggal Y-m-d
     * @param array|null $shift_row Optional preload tx_shift row
     * @return array
     */
    public function resolve_jadwal_harian($pegawai_id, $tanggal, $shift_row = null) {
        $setting = $this->get_setting_global();
        $pola    = $this->get_employee_pola_for_date($pegawai_id, $tanggal);
        $pola_id = $pola ? (int)$pola['pola_kerja_id'] : null;

        // Ambil rule kalender aktif sesuai pola pegawai
        $rule = $this->get_matching_kalender_rule($tanggal, $pola_id);

        // Cek tx_shift bila tidak dipasok oleh pemanggil
        if ($shift_row === null) {
            $shift_row = $this->db->query(
                "SELECT shift_jam_mulai, shift_jam_selesai FROM tx_shift WHERE pegawai_id = ? AND tanggal_shift = ? LIMIT 1",
                [(int)$pegawai_id, $tanggal]
            )->row_array();
            if (!$shift_row) {
                $shift_row = [];
            }
        }

        // Base dari Pola Kerja
        $has_pola          = ($pola !== null);
        $is_libur_pola     = ($pola && $pola['is_work'] === 'n');
        $jam_masuk_pola    = ($pola && !empty($pola['jam_masuk'])) ? $this->_normalize_time($pola['jam_masuk']) : $setting['jam_masuk_standar'];
        $jam_pulang_pola   = ($pola && !empty($pola['jam_pulang'])) ? $this->_normalize_time($pola['jam_pulang']) : '14:00:00';
        $toleransi_global  = isset($setting['toleransi_menit']) ? (int)$setting['toleransi_menit'] : 3;

        $jam_masuk_tier1_default = !empty($setting['jam_masuk_standar']) ? $this->_normalize_time($setting['jam_masuk_standar']) : '06:45:00';
        $jam_super_early_default = !empty($setting['jam_masuk_super_early']) ? $this->_normalize_time($setting['jam_masuk_super_early']) : '06:30:00';

        // Override Shift jika ada
        $has_shift = !empty($shift_row['shift_jam_mulai']) && !empty($shift_row['shift_jam_selesai']);
        if ($has_shift) {
            $jam_masuk_pola  = $this->_normalize_time($shift_row['shift_jam_mulai']);
            $jam_pulang_pola = $this->_normalize_time($shift_row['shift_jam_selesai']);
            $is_libur_pola   = false;
        }

        $tier1_normal = $jam_masuk_tier1_default;
        $tier2_normal = $jam_super_early_default;
        if ($has_shift) {
            $tier1_normal = $jam_masuk_pola;
            $tier2_normal = $jam_masuk_pola;
        } elseif (!$is_libur_pola && $jam_masuk_pola > $jam_masuk_tier1_default) {
            // Contoh: Sabtu Admin/Ppg masuk 08:00 (> acuan 06:45) tidak dianggap telat bila hadir sebelum 08:00
            $tier1_normal = $jam_masuk_pola;
            $tier2_normal = $jam_masuk_pola;
        }

        $result = [
            'tanggal'                => $tanggal,
            'has_pola'               => $has_pola,
            'pola_kerja_id'          => $pola_id,
            'nama_pola'              => $pola ? $pola['nama_pola'] : '',
            'jenis_hari'             => $is_libur_pola ? 'libur_pola' : 'normal',
            'is_libur'               => $is_libur_pola,
            'is_wajib_masuk'         => $has_pola ? !$is_libur_pola : false,
            'is_kalender_libur'      => false,
            'is_jam_khusus'          => false,
            'bebas_pulang_awal'      => false,
            'keterangan'             => '',
            // Waktu acuan tampilan pola/absensi
            'jam_masuk_jadwal'       => $jam_masuk_pola,
            'jam_pulang_jadwal'      => $jam_pulang_pola,
            // Waktu acuan evaluasi kedisiplinan / bonus 2-tier
            'jam_masuk_tier1'        => $tier1_normal,
            'jam_super_early_tier2'  => $tier2_normal,
            'toleransi_menit'        => $has_shift ? 0 : $toleransi_global,
            'toleransi_pola_menit'   => $pola ? (int)$pola['toleransi_terlambat'] : $toleransi_global,
            'kalender_id'            => null
        ];

        // Terapkan Aturan Kalender (Prioritas di atas Pola & Shift)
        if ($rule) {
            $jenis = $rule['jenis_aturan'];
            $result['kalender_id'] = (int)$rule['id'];
            $result['keterangan']  = $rule['keterangan'];

            if ($jenis === 'libur') {
                $result['jenis_hari']        = 'libur';
                $result['is_libur']          = true;
                $result['is_wajib_masuk']    = false;
                $result['is_kalender_libur'] = true;
                $result['bebas_pulang_awal'] = true;
            } elseif ($jenis === 'jam_khusus') {
                $jm_khusus = !empty($rule['jam_masuk_khusus']) ? $this->_normalize_time($rule['jam_masuk_khusus']) : $result['jam_masuk_jadwal'];
                $jp_khusus = !empty($rule['jam_pulang_khusus']) ? $this->_normalize_time($rule['jam_pulang_khusus']) : $result['jam_pulang_jadwal'];
                $tol_khusus = ($rule['toleransi_menit_khusus'] !== null && $rule['toleransi_menit_khusus'] !== '')
                    ? (int)$rule['toleransi_menit_khusus']
                    : $toleransi_global;
                // Jika Jam Super Early khusus diisi admin pakai nilai itu, jika kosong ikut jam_masuk_khusus
                $je_khusus = !empty($rule['jam_super_early_khusus'])
                    ? $this->_normalize_time($rule['jam_super_early_khusus'])
                    : $jm_khusus;

                $result['jenis_hari']             = 'jam_khusus';
                $result['is_libur']               = false;
                $result['is_wajib_masuk']         = true;
                $result['is_jam_khusus']          = true;
                $result['jam_masuk_jadwal']       = $jm_khusus;
                $result['jam_pulang_jadwal']      = $jp_khusus;
                $result['jam_masuk_tier1']        = $jm_khusus;
                $result['jam_super_early_tier2']  = $je_khusus;
                $result['toleransi_menit']        = $tol_khusus;
                $result['toleransi_pola_menit']   = $tol_khusus;
                $result['bebas_pulang_awal']      = ($rule['boleh_pulang_awal'] === 'y');
            } else {
                // bebas_pulang_awal (legacy / agenda normal boleh pulang cepat)
                $result['jenis_hari']        = 'bebas_pulang_awal';
                $result['bebas_pulang_awal'] = ($rule['boleh_pulang_awal'] === 'y');
            }
        }

        // Batas maksimal masuk Tier 1 (HH:MM:SS)
        $ts_batas = strtotime('1970-01-01 ' . $result['jam_masuk_tier1'] . ' UTC') + ($result['toleransi_menit'] * 60);
        $result['jam_batas_tier1'] = gmdate('H:i:s', $ts_batas);
        $result['jam_masuk_hm']    = substr($result['jam_masuk_jadwal'], 0, 5);
        $result['jam_pulang_hm']   = substr($result['jam_pulang_jadwal'], 0, 5);

        return $result;
    }

    private function _normalize_time($time_str) {
        $t = trim((string)$time_str);
        if ($t === '') return '00:00:00';
        if (strlen($t) === 5) return $t . ':00';
        return date('H:i:s', strtotime($t));
    }
}
