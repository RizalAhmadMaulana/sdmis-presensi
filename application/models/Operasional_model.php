<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Operasional_model
 * Engine utama Manajemen Tugas Marbot & OB, Jadwal Ibadah 5 Waktu,
 * Validasi Rentang Jam & Toleransi Telat (Approval Admin), Kalender Libur Dinamis,
 * Rekap Kinerja, dan Integrasi Honor Per Pekerjaan (Pay-Per-Task) SDMIS.
 */
class Operasional_model extends CI_Model {

    private static $schema_checked = false;
    private static $cache_setting = null;

    public function __construct() {
        parent::__construct();
        $this->load->database();
        $this->load->model('Schedule_model', 'schedule');
    }

    public function now_wib() {
        $dt = new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta'));
        return [
            'date'     => $dt->format('Y-m-d'),
            'time'     => $dt->format('H:i:s'),
            'hm'       => $dt->format('H:i'),
            'datetime' => $dt->format('Y-m-d H:i:s'),
            'ts'       => $dt->getTimestamp()
        ];
    }

    public function clear_cache() {
        self::$cache_setting = null;
    }

    /**
     * Self-healing migration guard: menciptakan seluruh tabel & kolom operasional
     * beserta menu admin dan seed awal secara idempoten.
     */
    public function ensure_operasional_schema() {
        if (self::$schema_checked) {
            return true;
        }
        self::$schema_checked = true;

        try {
            $this->_create_core_tables();
            $this->_alter_payroll_extensions();
            $this->_seed_initial_data();
            $this->ensure_operasional_menus();
        } catch (\Throwable $e) {
            log_message('error', 'Operasional_model::ensure_operasional_schema error: ' . $e->getMessage());
        }
        return true;
    }

    private function _create_core_tables() {
        $queries = [
            "CREATE TABLE IF NOT EXISTS `m_operasional_setting` (
                `setting_id` INT(11) NOT NULL AUTO_INCREMENT,
                `gdrive_client_id` VARCHAR(255) DEFAULT NULL,
                `gdrive_client_secret` TEXT DEFAULT NULL,
                `gdrive_refresh_token` TEXT DEFAULT NULL,
                `gdrive_connected_email` VARCHAR(150) DEFAULT NULL,
                `gdrive_root_folder_id` VARCHAR(150) DEFAULT NULL,
                `gdrive_root_folder_name` VARCHAR(150) NOT NULL DEFAULT 'Arsip_Tugas_SDMIS',
                `approval_mode_tepat_waktu` ENUM('auto_approve','manual_approve') NOT NULL DEFAULT 'auto_approve',
                `batas_akhir_lapor_harian` TIME NOT NULL DEFAULT '23:59:00',
                `show_honor_di_portal` ENUM('y','n') NOT NULL DEFAULT 'y',
                `watermark_enabled` ENUM('y','n') NOT NULL DEFAULT 'y',
                `max_image_width` INT(11) NOT NULL DEFAULT 1024,
                `jpeg_quality` INT(11) NOT NULL DEFAULT 80,
                `allow_custom_tugas` ENUM('y','n') NOT NULL DEFAULT 'y',
                `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`setting_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;",

            "CREATE TABLE IF NOT EXISTS `m_operasional_unit` (
                `unit_id` INT(11) NOT NULL AUTO_INCREMENT,
                `kode_unit` VARCHAR(50) NOT NULL,
                `nama_unit` VARCHAR(120) NOT NULL,
                `keterangan_lokasi` VARCHAR(150) DEFAULT NULL,
                `folder_drive_slug` VARCHAR(100) NOT NULL,
                `has_ibadah_5_waktu` ENUM('y','n') NOT NULL DEFAULT 'n',
                `ikuti_kalender_libur_sdmis` ENUM('y','n') NOT NULL DEFAULT 'y',
                `hari_aktif_json` VARCHAR(50) NOT NULL DEFAULT '[1,2,3,4,5,6]',
                `is_active` ENUM('y','n') NOT NULL DEFAULT 'y',
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`unit_id`),
                UNIQUE KEY `uniq_kode_unit` (`kode_unit`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;",

            "CREATE TABLE IF NOT EXISTS `m_operasional_kalender` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `tanggal_mulai` DATE NOT NULL,
                `tanggal_selesai` DATE NOT NULL,
                `unit_id` INT(11) DEFAULT NULL,
                `pegawai_id` INT(11) DEFAULT NULL,
                `jenis` ENUM('libur','jam_khusus') NOT NULL DEFAULT 'libur',
                `jam_mulai_override` TIME DEFAULT NULL,
                `jam_selesai_override` TIME DEFAULT NULL,
                `keterangan` VARCHAR(255) NOT NULL,
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_op_kal_tgl` (`tanggal_mulai`, `tanggal_selesai`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;",

            "CREATE TABLE IF NOT EXISTS `m_operasional_petugas` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `pegawai_id` INT(11) DEFAULT NULL,
                `nama_eksternal` VARCHAR(120) DEFAULT NULL,
                `peran` ENUM('marbot','ob','keduanya','imam') NOT NULL DEFAULT 'ob',
                `unit_id` INT(11) DEFAULT NULL,
                `is_active` ENUM('y','n') NOT NULL DEFAULT 'y',
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_petugas_pegawai` (`pegawai_id`),
                KEY `idx_petugas_peran` (`peran`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;",

            "CREATE TABLE IF NOT EXISTS `m_operasional_ibadah_jadwal` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `unit_id` INT(11) NOT NULL,
                `waktu_sholat` ENUM('subuh','dzuhur','ashar','maghrib','isya') NOT NULL,
                `jam_mulai` TIME NOT NULL,
                `jam_selesai` TIME NOT NULL,
                `toleransi_menit` INT(11) NOT NULL DEFAULT 10,
                `batas_akhir_telat` TIME DEFAULT '23:59:00',
                `kebijakan_lewat_jam` ENUM('izinkan_telat_acc','kunci_hangus') NOT NULL DEFAULT 'izinkan_telat_acc',
                `kebijakan_foto` ENUM('wajib_foto','opsional_foto','tanpa_foto') NOT NULL DEFAULT 'wajib_foto',
                `nominal_honor` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                `nominal_honor_telat` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                `is_active` ENUM('y','n') NOT NULL DEFAULT 'y',
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_unit_sholat` (`unit_id`, `waktu_sholat`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;",

            "CREATE TABLE IF NOT EXISTS `m_operasional_tugas` (
                `tugas_id` INT(11) NOT NULL AUTO_INCREMENT,
                `unit_id` INT(11) NOT NULL,
                `role_target` ENUM('marbot','ob','semua') NOT NULL DEFAULT 'semua',
                `target_pegawai_id` INT(11) DEFAULT NULL,
                `target_pegawai_ids` TEXT DEFAULT NULL COMMENT 'JSON array pegawai_id spesifik (NULL = seluruh role unit)',
                `mode_klaim` ENUM('bersama','per_orang') NOT NULL DEFAULT 'bersama' COMMENT 'bersama = 1 laporan mewakili tim; per_orang = tiap petugas wajib lapor sendiri',
                `judul_tugas` VARCHAR(180) NOT NULL,
                `deskripsi` TEXT DEFAULT NULL,
                `jenis_bukti` ENUM('wajib_foto','checklist') NOT NULL DEFAULT 'wajib_foto',
                `frekuensi` ENUM('harian','mingguan') NOT NULL DEFAULT 'harian',
                `hari_pelaksanaan` VARCHAR(40) NOT NULL DEFAULT '[1,2,3,4,5,6,7]',
                `pakai_jam_tugas` ENUM('y','n') NOT NULL DEFAULT 'y' COMMENT 'n = fleksibel sepanjang hari tanpa batas jam & tanpa status telat',
                `jam_mulai` TIME NOT NULL DEFAULT '06:00:00',
                `jam_selesai` TIME NOT NULL DEFAULT '12:00:00',
                `toleransi_menit` INT(11) NOT NULL DEFAULT 10,
                `batas_akhir_telat` TIME DEFAULT '23:59:00',
                `kebijakan_lewat_jam` ENUM('izinkan_telat_acc','kunci_hangus') NOT NULL DEFAULT 'izinkan_telat_acc',
                `ikuti_kalender_libur` ENUM('ikut_unit','ikut_libur_sekolah','selalu_aktif') NOT NULL DEFAULT 'ikut_unit',
                `nominal_honor` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                `nominal_honor_telat` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                `urutan` INT(11) NOT NULL DEFAULT 1,
                `is_active` ENUM('y','n') NOT NULL DEFAULT 'y',
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`tugas_id`),
                KEY `idx_tugas_unit` (`unit_id`, `is_active`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;",

            "CREATE TABLE IF NOT EXISTS `tx_operasional_tugas_log` (
                `log_id` INT(11) NOT NULL AUTO_INCREMENT,
                `tanggal` DATE NOT NULL,
                `unit_id` INT(11) NOT NULL,
                `tugas_id` INT(11) DEFAULT NULL,
                `is_custom` ENUM('y','n') NOT NULL DEFAULT 'n',
                `judul_tugas_snapshot` VARCHAR(180) NOT NULL,
                `pegawai_id_pelaksana` INT(11) NOT NULL,
                `pegawai_id_pelapor` INT(11) NOT NULL,
                `jam_mulai_snapshot` TIME DEFAULT NULL,
                `jam_selesai_snapshot` TIME DEFAULT NULL,
                `waktu_selesai` DATETIME NOT NULL,
                `menit_terlambat` INT(11) NOT NULL DEFAULT 0,
                `status_waktu` ENUM('tepat_jadwal','terlambat') NOT NULL DEFAULT 'tepat_jadwal',
                `status_approval` ENUM('disetujui','menunggu','ditolak') NOT NULL DEFAULT 'disetujui',
                `alasan_telat` TEXT DEFAULT NULL,
                `alasan_tolak` TEXT DEFAULT NULL,
                `approved_by` INT(11) DEFAULT NULL,
                `approved_at` DATETIME DEFAULT NULL,
                `nominal_honor_snapshot` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                `catatan` TEXT DEFAULT NULL,
                `gdrive_file_id` VARCHAR(150) DEFAULT NULL,
                `gdrive_web_view_link` TEXT DEFAULT NULL,
                `gdrive_folder_path` VARCHAR(255) DEFAULT NULL,
                `gdrive_sync_status` ENUM('synced','pending','no_photo') NOT NULL DEFAULT 'no_photo',
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`log_id`),
                KEY `idx_op_log_tgl` (`tanggal`, `unit_id`),
                KEY `idx_op_log_pegawai` (`pegawai_id_pelaksana`, `tanggal`),
                KEY `idx_op_log_status` (`status_approval`, `tanggal`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;",

            "CREATE TABLE IF NOT EXISTS `tx_operasional_ibadah_log` (
                `ibadah_id` INT(11) NOT NULL AUTO_INCREMENT,
                `tanggal` DATE NOT NULL,
                `unit_id` INT(11) NOT NULL,
                `waktu_sholat` ENUM('subuh','dzuhur','ashar','maghrib','isya') NOT NULL,
                `pegawai_id_adzan` INT(11) NOT NULL,
                `nama_adzan_snapshot` VARCHAR(120) NOT NULL,
                `pegawai_id_imam` INT(11) DEFAULT NULL,
                `nama_imam` VARCHAR(120) DEFAULT NULL,
                `pegawai_id_pelapor` INT(11) NOT NULL,
                `waktu_lapor` DATETIME NOT NULL,
                `menit_terlambat` INT(11) NOT NULL DEFAULT 0,
                `status_waktu` ENUM('tepat_jadwal','terlambat') NOT NULL DEFAULT 'tepat_jadwal',
                `status_approval` ENUM('disetujui','menunggu','ditolak') NOT NULL DEFAULT 'disetujui',
                `alasan_telat` TEXT DEFAULT NULL,
                `alasan_tolak` TEXT DEFAULT NULL,
                `approved_by` INT(11) DEFAULT NULL,
                `approved_at` DATETIME DEFAULT NULL,
                `nominal_honor_snapshot` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                `catatan` TEXT DEFAULT NULL,
                `gdrive_file_id` VARCHAR(150) DEFAULT NULL,
                `gdrive_web_view_link` TEXT DEFAULT NULL,
                `gdrive_folder_path` VARCHAR(255) DEFAULT NULL,
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`ibadah_id`),
                UNIQUE KEY `uniq_log_sholat` (`tanggal`, `unit_id`, `waktu_sholat`),
                KEY `idx_ibadah_pegawai` (`pegawai_id_adzan`, `tanggal`),
                KEY `idx_ibadah_status` (`status_approval`, `tanggal`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;"
        ];

        foreach ($queries as $sql) {
            $this->db->query($sql);
        }
    }

    private function _alter_payroll_extensions() {
        $cols_pgs = $this->_column_names('m_pegawai_gaji_setting');
        if (!empty($cols_pgs)) {
            $alters = [];
            if (!in_array('skema_gaji', $cols_pgs, true)) {
                $alters[] = "ADD COLUMN `skema_gaji` ENUM('reguler','per_pekerjaan','kombinasi') NOT NULL DEFAULT 'reguler' AFTER `status_kepegawaian`";
            }
            if (!in_array('hitung_tunj_makan', $cols_pgs, true)) {
                $alters[] = "ADD COLUMN `hitung_tunj_makan` ENUM('y','n') NOT NULL DEFAULT 'y' AFTER `skema_gaji`";
            }
            if (!in_array('hitung_bonus_presensi', $cols_pgs, true)) {
                $alters[] = "ADD COLUMN `hitung_bonus_presensi` ENUM('y','n') NOT NULL DEFAULT 'y' AFTER `hitung_tunj_makan`";
            }
            if (!in_array('hitung_potongan_alfa_presensi', $cols_pgs, true)) {
                $alters[] = "ADD COLUMN `hitung_potongan_alfa_presensi` ENUM('y','n') NOT NULL DEFAULT 'y' AFTER `hitung_bonus_presensi`";
            }
            if (!empty($alters)) {
                $this->db->query("ALTER TABLE `m_pegawai_gaji_setting` " . implode(', ', $alters));
            }
        }

        $cols_gk = $this->_column_names('tx_gaji_karyawan');
        if (!empty($cols_gk)) {
            $alters_gk = [];
            if (!in_array('jumlah_tugas_valid', $cols_gk, true)) {
                $alters_gk[] = "ADD COLUMN `jumlah_tugas_valid` INT(11) NOT NULL DEFAULT 0 AFTER `honor_ekstra_pending`";
            }
            if (!in_array('honor_operasional', $cols_gk, true)) {
                $alters_gk[] = "ADD COLUMN `honor_operasional` DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER `jumlah_tugas_valid`";
            }
            if (!empty($alters_gk)) {
                $this->db->query("ALTER TABLE `tx_gaji_karyawan` " . implode(', ', $alters_gk));
            }
        }

        $cols_mt = $this->_column_names('m_operasional_tugas');
        if (!empty($cols_mt)) {
            $alters_mt = [];
            if (!in_array('target_pegawai_ids', $cols_mt, true)) {
                $alters_mt[] = "ADD COLUMN `target_pegawai_ids` TEXT DEFAULT NULL AFTER `target_pegawai_id`";
            }
            if (!in_array('mode_klaim', $cols_mt, true)) {
                $alters_mt[] = "ADD COLUMN `mode_klaim` ENUM('bersama','per_orang') NOT NULL DEFAULT 'bersama' AFTER `target_pegawai_ids`";
            }
            if (!in_array('pakai_jam_tugas', $cols_mt, true)) {
                $alters_mt[] = "ADD COLUMN `pakai_jam_tugas` ENUM('y','n') NOT NULL DEFAULT 'y' AFTER `hari_pelaksanaan`";
            }
            if (!empty($alters_mt)) {
                $this->db->query("ALTER TABLE `m_operasional_tugas` " . implode(', ', $alters_mt));
            }
        }
    }

    private function _seed_initial_data() {
        $has_setting = $this->db->query("SELECT setting_id FROM m_operasional_setting LIMIT 1")->row_array();
        if (!$has_setting) {
            $this->db->insert('m_operasional_setting', [
                'setting_id'                => 1,
                'gdrive_root_folder_name'   => 'Arsip_Tugas_SDMIS',
                'approval_mode_tepat_waktu' => 'auto_approve',
                'batas_akhir_lapor_harian'  => '23:59:00',
                'show_honor_di_portal'      => 'y',
                'watermark_enabled'         => 'y',
                'max_image_width'           => 1024,
                'jpeg_quality'              => 80,
                'allow_custom_tugas'        => 'y'
            ]);
        }

        $has_units = $this->db->query("SELECT COUNT(*) AS c FROM m_operasional_unit")->row_array();
        if ((int)$has_units['c'] === 0) {
            $this->db->insert('m_operasional_unit', [
                'kode_unit'                  => 'MASJID_AL_MAHABBAH',
                'nama_unit'                  => 'Masjid Al Mahabbah',
                'keterangan_lokasi'          => 'Jimus - Polanharjo',
                'folder_drive_slug'          => 'Masjid_Al_Mahabbah',
                'has_ibadah_5_waktu'         => 'y',
                'ikuti_kalender_libur_sdmis' => 'n',
                'hari_aktif_json'            => '[1,2,3,4,5,6,7]',
                'is_active'                  => 'y'
            ]);
            $masjid_id = $this->db->insert_id();

            $this->db->insert('m_operasional_unit', [
                'kode_unit'                  => 'OB_SEKOLAH_SDMIS',
                'nama_unit'                  => 'Area Sekolah SD & PAUD MIS',
                'keterangan_lokasi'          => 'SD Mentari Islamic School',
                'folder_drive_slug'          => 'Area_Sekolah_SDMIS',
                'has_ibadah_5_waktu'         => 'n',
                'ikuti_kalender_libur_sdmis' => 'y',
                'hari_aktif_json'            => '[1,2,3,4,5,6]',
                'is_active'                  => 'y'
            ]);
            $sekolah_id = $this->db->insert_id();

            $default_prayers = [
                ['subuh',   '04:00:00', '05:30:00'],
                ['dzuhur',  '11:30:00', '13:00:00'],
                ['ashar',   '14:45:00', '16:15:00'],
                ['maghrib', '17:30:00', '18:30:00'],
                ['isya',    '18:45:00', '21:00:00']
            ];
            foreach ($default_prayers as $pr) {
                $this->db->insert('m_operasional_ibadah_jadwal', [
                    'unit_id'             => $masjid_id,
                    'waktu_sholat'        => $pr[0],
                    'jam_mulai'           => $pr[1],
                    'jam_selesai'         => $pr[2],
                    'toleransi_menit'     => 10,
                    'batas_akhir_telat'   => '23:59:00',
                    'kebijakan_lewat_jam' => 'izinkan_telat_acc',
                    'kebijakan_foto'      => 'wajib_foto',
                    'nominal_honor'       => 0.00,
                    'nominal_honor_telat' => 0.00,
                    'is_active'           => 'y'
                ]);
            }

            $starter_tasks = [
                [$masjid_id,  'marbot', 'Menyapu & Mengepel Ruang Utama Sholat',       'wajib_foto', '04:30:00', '07:00:00', 1],
                [$masjid_id,  'marbot', 'Membersihkan Area Wudhu & Toilet Pria/Wanita',  'wajib_foto', '06:00:00', '09:00:00', 2],
                [$masjid_id,  'marbot', 'Merapikan Mukena, Sarung & Rak Al-Qur\'an',     'wajib_foto', '09:00:00', '11:30:00', 3],
                [$masjid_id,  'marbot', 'Menyapu Halaman Parkir & Teras Masjid',         'wajib_foto', '15:00:00', '17:30:00', 4],
                [$masjid_id,  'marbot', 'Cek Sound System, AC & Lampu Utama',            'wajib_foto', '17:00:00', '19:30:00', 5],
                [$sekolah_id, 'ob',     'Sapu & Pel Koridor serta Ruang Kelas Pagi',     'wajib_foto', '05:30:00', '07:15:00', 1],
                [$sekolah_id, 'ob',     'Kebersihan Toilet Siswa & Guru (Pagi/Siang)',   'wajib_foto', '09:00:00', '12:30:00', 2],
                [$sekolah_id, 'ob',     'Kebersihan Ruang Kantor, Guru & Dapur',         'wajib_foto', '12:30:00', '14:30:00', 3],
                [$sekolah_id, 'ob',     'Angkut Sampah, Matikan AC/Lampu & Kunci Gerbang','wajib_foto', '14:00:00', '16:30:00', 4],
            ];
            foreach ($starter_tasks as $t) {
                $this->db->insert('m_operasional_tugas', [
                    'unit_id'             => $t[0],
                    'role_target'         => $t[1],
                    'judul_tugas'         => $t[2],
                    'jenis_bukti'         => $t[3],
                    'frekuensi'           => 'harian',
                    'hari_pelaksanaan'    => '[1,2,3,4,5,6,7]',
                    'jam_mulai'           => $t[4],
                    'jam_selesai'         => $t[5],
                    'toleransi_menit'     => 10,
                    'batas_akhir_telat'   => '23:59:00',
                    'kebijakan_lewat_jam' => 'izinkan_telat_acc',
                    'ikuti_kalender_libur'=> 'ikut_unit',
                    'urutan'              => $t[6],
                    'is_active'           => 'y'
                ]);
            }
        }
    }

    /**
     * Daftarkan menu Tugas Marbot & OB di m_menu & m_role_access secara idempoten.
     */
    public function ensure_operasional_menus() {
        $parent = $this->db->query("SELECT menu_id FROM m_menu WHERE nama_menu = 'Tugas Marbot & OB' LIMIT 1")->row_array();
        if (!$parent) {
            $this->db->insert('m_menu', [
                'urutan'    => 9,
                'nama_menu' => 'Tugas Marbot & OB',
                'tipe'      => 1,
                'parent'    => null,
                'link_url'  => '#',
                'icon'      => 'ti ti-clipboard-check',
                'color'     => null,
                'is_active' => '1'
            ]);
            $parent_id = (int)$this->db->insert_id();
            $this->_grant_menu_role_if_missing(1, $parent_id);
        } else {
            $parent_id = (int)$parent['menu_id'];
        }

        $subs = [
            ['nama' => 'Monitoring Harian',        'url' => 'operasional/monitoring/',   'urutan' => 1],
            ['nama' => 'Persetujuan Tugas Telat',  'url' => 'operasional/approval/',     'urutan' => 2],
            ['nama' => 'Rekap & Kinerja Tugas',    'url' => 'operasional/rekap/',        'urutan' => 3],
            ['nama' => 'Master Tugas & Jadwal',    'url' => 'operasional/master_tugas/', 'urutan' => 4],
            ['nama' => 'Pengaturan Drive & Unit',  'url' => 'operasional/setting/',      'urutan' => 5],
        ];

        foreach ($subs as $sm) {
            $ex = $this->db->query("SELECT menu_id FROM m_menu WHERE link_url = ? LIMIT 1", [$sm['url']])->row_array();
            if (!$ex) {
                $this->db->insert('m_menu', [
                    'urutan'    => $sm['urutan'],
                    'nama_menu' => $sm['nama'],
                    'tipe'      => 2,
                    'parent'    => $parent_id,
                    'link_url'  => $sm['url'],
                    'icon'      => '',
                    'color'     => null,
                    'is_active' => '1'
                ]);
                $sm_id = (int)$this->db->insert_id();
                $this->_grant_menu_role_if_missing(1, $sm_id);
            }
        }

        $CI = get_instance();
        if (isset($CI->menu) && method_exists($CI->menu, 'ensureSidebarOrder')) {
            $CI->menu->ensureSidebarOrder();
        } else {
            $CI->load->model('user/menu_model', 'op_menu_sync');
            if (method_exists($CI->op_menu_sync, 'ensureSidebarOrder')) {
                $CI->op_menu_sync->ensureSidebarOrder();
            }
        }
    }

    private function _grant_menu_role_if_missing($role_id, $menu_id) {
        $ex = $this->db->query("SELECT id_access FROM m_role_access WHERE id_role = ? AND id_menu = ? LIMIT 1", [(int)$role_id, (int)$menu_id])->row_array();
        if (!$ex) {
            $this->db->insert('m_role_access', ['id_role' => (int)$role_id, 'id_menu' => (int)$menu_id]);
        }
    }

    private function _column_names($table) {
        $q = $this->db->query("SHOW COLUMNS FROM `{$table}`");
        if (!$q) return [];
        return array_column($q->result_array(), 'Field');
    }

    // =========================================================================
    // SETTING GLOBAL, UNIT, PETUGAS, & KALENDER OPERASIONAL
    // =========================================================================

    public function get_setting() {
        $this->ensure_operasional_schema();
        if (self::$cache_setting !== null) {
            return self::$cache_setting;
        }
        $row = $this->db->query("SELECT * FROM m_operasional_setting WHERE setting_id = 1")->row_array();
        self::$cache_setting = $row ?: [];
        return self::$cache_setting;
    }

    public function update_setting(array $data) {
        $this->ensure_operasional_schema();
        $this->db->where('setting_id', 1)->update('m_operasional_setting', $data);
        $this->clear_cache();
        return true;
    }

    public function get_all_units($only_active = false) {
        $this->ensure_operasional_schema();
        $where = $only_active ? "WHERE is_active = 'y'" : "";
        $rows = $this->db->query("SELECT * FROM m_operasional_unit {$where} ORDER BY unit_id ASC")->result_array();
        foreach ($rows as &$r) {
            $days = json_decode((string)$r['hari_aktif_json'], true);
            $r['hari_aktif_arr'] = is_array($days) ? array_map('intval', $days) : [1, 2, 3, 4, 5, 6];
        }
        return $rows;
    }

    public function get_unit_by_id($unit_id) {
        $this->ensure_operasional_schema();
        $r = $this->db->query("SELECT * FROM m_operasional_unit WHERE unit_id = ?", [(int)$unit_id])->row_array();
        if ($r) {
            $days = json_decode((string)$r['hari_aktif_json'], true);
            $r['hari_aktif_arr'] = is_array($days) ? array_map('intval', $days) : [1, 2, 3, 4, 5, 6];
        }
        return $r;
    }

    public function save_unit(array $data, $unit_id = null) {
        $this->ensure_operasional_schema();
        if ($unit_id) {
            $ok = $this->db->where('unit_id', (int)$unit_id)->update('m_operasional_unit', $data);
            return $ok;
        }
        $this->db->insert('m_operasional_unit', $data);
        return $this->db->insert_id();
    }

    public function get_petugas_by_pegawai($pegawai_id) {
        $this->ensure_operasional_schema();
        return $this->db->query(
            "SELECT p.*, u.nama_unit, u.kode_unit, u.keterangan_lokasi, u.has_ibadah_5_waktu, u.folder_drive_slug, u.ikuti_kalender_libur_sdmis, u.hari_aktif_json
             FROM m_operasional_petugas p
             LEFT JOIN m_operasional_unit u ON p.unit_id = u.unit_id
             WHERE p.pegawai_id = ? AND p.peran IN ('marbot','ob','keduanya') AND p.is_active = 'y'
             ORDER BY p.id ASC",
            [(int)$pegawai_id]
        )->result_array();
    }

    public function get_all_petugas($peran = null) {
        $this->ensure_operasional_schema();
        $params = [];
        $sql = "SELECT p.*, pg.nama_pegawai, pg.id_pegawai, pg.nomor_pegawai, u.nama_unit
                FROM m_operasional_petugas p
                LEFT JOIN m_pegawai pg ON p.pegawai_id = pg.pegawai_id
                LEFT JOIN m_operasional_unit u ON p.unit_id = u.unit_id
                WHERE (pg.is_del = 'n' OR p.pegawai_id IS NULL)";
        if ($peran !== null && $peran !== '') {
            $sql .= " AND p.peran = ?";
            $params[] = $peran;
        }
        $sql .= " ORDER BY p.peran ASC, pg.nama_pegawai ASC, p.nama_eksternal ASC";
        return $this->db->query($sql, $params)->result_array();
    }

    public function save_petugas(array $data, $id = null) {
        $this->ensure_operasional_schema();
        if ($id) {
            return $this->db->where('id', (int)$id)->update('m_operasional_petugas', $data);
        }
        return $this->db->insert('m_operasional_petugas', $data);
    }

    public function delete_petugas($id) {
        return $this->db->where('id', (int)$id)->delete('m_operasional_petugas');
    }

    public function get_all_kalender($limit = 100) {
        $this->ensure_operasional_schema();
        return $this->db->query(
            "SELECT k.*, u.nama_unit, p.nama_pegawai
             FROM m_operasional_kalender k
             LEFT JOIN m_operasional_unit u ON k.unit_id = u.unit_id
             LEFT JOIN m_pegawai p ON k.pegawai_id = p.pegawai_id
             ORDER BY k.tanggal_mulai DESC, k.id DESC LIMIT ?",
            [(int)$limit]
        )->result_array();
    }

    public function save_kalender(array $data) {
        $this->ensure_operasional_schema();
        return $this->db->insert('m_operasional_kalender', $data);
    }

    public function delete_kalender($id) {
        return $this->db->where('id', (int)$id)->delete('m_operasional_kalender');
    }

    // =========================================================================
    // MASTER TUGAS & JADWAL IBADAH 5 WAKTU
    // =========================================================================

    public function get_ibadah_jadwal($unit_id = null, $only_active = false) {
        $this->ensure_operasional_schema();
        $conds = [];
        $params = [];
        if ($unit_id !== null) {
            $conds[] = "j.unit_id = ?";
            $params[] = (int)$unit_id;
        }
        if ($only_active) {
            $conds[] = "j.is_active = 'y'";
        }
        $where = !empty($conds) ? ("WHERE " . implode(" AND ", $conds)) : "";
        return $this->db->query(
            "SELECT j.*, u.nama_unit
             FROM m_operasional_ibadah_jadwal j
             JOIN m_operasional_unit u ON j.unit_id = u.unit_id
             {$where}
             ORDER BY j.unit_id ASC, FIELD(j.waktu_sholat, 'subuh','dzuhur','ashar','maghrib','isya')",
            $params
        )->result_array();
    }

    public function save_ibadah_jadwal($id, array $data) {
        $this->ensure_operasional_schema();
        return $this->db->where('id', (int)$id)->update('m_operasional_ibadah_jadwal', $data);
    }

    public function get_all_tugas($unit_id = null, $only_active = false, $filter_pegawai_id = null) {
        $this->ensure_operasional_schema();
        $conds = [];
        $params = [];
        if ($unit_id !== null && $unit_id !== '') {
            $conds[] = "t.unit_id = ?";
            $params[] = (int)$unit_id;
        }
        if ($only_active) {
            $conds[] = "t.is_active = 'y'";
        }
        $where = !empty($conds) ? ("WHERE " . implode(" AND ", $conds)) : "";
        $rows = $this->db->query(
            "SELECT t.*, u.nama_unit, u.folder_drive_slug, p.nama_pegawai AS nama_target_pegawai
             FROM m_operasional_tugas t
             JOIN m_operasional_unit u ON t.unit_id = u.unit_id
             LEFT JOIN m_pegawai p ON t.target_pegawai_id = p.pegawai_id
             {$where}
             ORDER BY t.unit_id ASC, t.urutan ASC, t.pakai_jam_tugas DESC, t.jam_mulai ASC, t.tugas_id ASC",
            $params
        )->result_array();

        $all_pids = [];
        foreach ($rows as &$r) {
            $days = json_decode((string)$r['hari_pelaksanaan'], true);
            $r['hari_arr'] = is_array($days) ? array_map('intval', $days) : [1, 2, 3, 4, 5, 6, 7];

            $raw_ids = !empty($r['target_pegawai_ids']) ? json_decode((string)$r['target_pegawai_ids'], true) : [];
            $ids = is_array($raw_ids) ? array_values(array_unique(array_filter(array_map('intval', $raw_ids)))) : [];
            if (empty($ids) && !empty($r['target_pegawai_id'])) {
                $ids = [(int)$r['target_pegawai_id']];
            }
            $r['target_pegawai_ids_arr'] = $ids;
            foreach ($ids as $pid) {
                $all_pids[$pid] = true;
            }
            if (empty($r['pakai_jam_tugas'])) $r['pakai_jam_tugas'] = 'y';
            if (empty($r['mode_klaim'])) $r['mode_klaim'] = 'bersama';
        }
        unset($r);

        $peg_names = [];
        if (!empty($all_pids)) {
            $id_list = implode(',', array_map('intval', array_keys($all_pids)));
            $p_rows = $this->db->query("SELECT pegawai_id, nama_pegawai FROM m_pegawai WHERE pegawai_id IN ({$id_list})")->result_array();
            foreach ($p_rows as $pr) {
                $peg_names[(int)$pr['pegawai_id']] = $pr['nama_pegawai'];
            }
        }

        foreach ($rows as &$r) {
            $names = [];
            foreach ($r['target_pegawai_ids_arr'] as $pid) {
                if (isset($peg_names[$pid])) $names[] = $peg_names[$pid];
            }
            $r['target_pegawai_names'] = $names;
            $r['target_pegawai_label'] = !empty($names) ? implode(', ', $names) : 'Tim Unit';
        }
        unset($r);

        if ($filter_pegawai_id !== null && $filter_pegawai_id !== '') {
            $fpid = (int)$filter_pegawai_id;
            $assigns = $this->get_petugas_by_pegawai($fpid);
            $unit_roles = [];
            $has_global = false;
            $global_roles = [];
            foreach ($assigns as $as) {
                if (empty($as['unit_id'])) {
                    $has_global = true;
                    $global_roles[] = $as['peran'];
                } else {
                    $unit_roles[(int)$as['unit_id']][] = $as['peran'];
                }
            }
            $filtered = [];
            foreach ($rows as $r) {
                $ids = $r['target_pegawai_ids_arr'];
                if (!empty($ids)) {
                    if (in_array($fpid, $ids, true)) {
                        $filtered[] = $r;
                    }
                    continue;
                }
                // Tugas Tim Unit: cocokkan jika pegawai bertugas pada unit & peran tersebut
                $uid_r = (int)$r['unit_id'];
                $roles_here = $has_global ? $global_roles : (isset($unit_roles[$uid_r]) ? $unit_roles[$uid_r] : []);
                if (empty($roles_here)) continue;
                $is_m = in_array('marbot', $roles_here, true) || in_array('keduanya', $roles_here, true);
                $is_o = in_array('ob', $roles_here, true) || in_array('keduanya', $roles_here, true);
                if ($r['role_target'] === 'semua' || ($r['role_target'] === 'marbot' && $is_m) || ($r['role_target'] === 'ob' && $is_o)) {
                    $filtered[] = $r;
                }
            }
            return $filtered;
        }

        return $rows;
    }

    public function get_tugas_by_id($tugas_id) {
        $this->ensure_operasional_schema();
        return $this->db->query("SELECT * FROM m_operasional_tugas WHERE tugas_id = ?", [(int)$tugas_id])->row_array();
    }

    public function save_tugas(array $data, $tugas_id = null) {
        $this->ensure_operasional_schema();
        if ($tugas_id) {
            return $this->db->where('tugas_id', (int)$tugas_id)->update('m_operasional_tugas', $data);
        }
        $this->db->insert('m_operasional_tugas', $data);
        return $this->db->insert_id();
    }

    public function delete_tugas($tugas_id) {
        return $this->db->where('tugas_id', (int)$tugas_id)->delete('m_operasional_tugas');
    }

    // =========================================================================
    // ENGINE PENGECEKAN JAM TUGAS (4 ZONA) & LIBUR DINAMIS
    // =========================================================================

    /**
     * Mengevaluasi status waktu saat ini terhadap rentang jam tugas / sholat.
     * Zona 1: locked_early (< jam_mulai)
     * Zona 2: open (jam_mulai .. jam_selesai + toleransi_menit)
     * Zona 3: open_late (> selesai+tol .. batas_akhir_telat bila izinkan_telat_acc) -> WAJIB ALASAN + ACC ADMIN
     * Zona 4: locked_expired (hari lewat atau kebijakan kunci_hangus atau lewat batas_akhir_telat)
     */
    public function evaluate_time_window($tanggal, $jam_mulai, $jam_selesai, $toleransi_menit = 10, $batas_akhir_telat = '23:59:00', $kebijakan_lewat_jam = 'izinkan_telat_acc', $eval_datetime = null, $pakai_jam_tugas = 'y') {
        $tz = new DateTimeZone('Asia/Jakarta');
        $now_dt = $eval_datetime ? new DateTimeImmutable($eval_datetime, $tz) : new DateTimeImmutable('now', $tz);
        $now_date = $now_dt->format('Y-m-d');
        $now_ts   = $now_dt->getTimestamp();

        if ($tanggal > $now_date) {
            return [
                'state'           => 'locked_early',
                'can_submit'      => false,
                'is_late'         => false,
                'menit_terlambat' => 0,
                'seconds_to_open' => 0,
                'flexible'        => ($pakai_jam_tugas === 'n'),
                'label'           => 'Belum Tanggalnya'
            ];
        }

        if ($tanggal < $now_date) {
            return [
                'state'           => 'locked_expired',
                'can_submit'      => false,
                'is_late'         => true,
                'menit_terlambat' => 0,
                'seconds_to_open' => 0,
                'flexible'        => ($pakai_jam_tugas === 'n'),
                'label'           => 'Terlewat'
            ];
        }

        if ($pakai_jam_tugas === 'n') {
            return [
                'state'           => 'open',
                'can_submit'      => true,
                'is_late'         => false,
                'menit_terlambat' => 0,
                'seconds_to_open' => 0,
                'flexible'        => true,
                'label'           => 'Fleksibel Sepanjang Hari'
            ];
        }

        $jm = strlen((string)$jam_mulai) === 5 ? ($jam_mulai . ':00') : (string)$jam_mulai;
        $js = strlen((string)$jam_selesai) === 5 ? ($jam_selesai . ':00') : (string)$jam_selesai;
        $bt = !empty($batas_akhir_telat)
            ? (strlen((string)$batas_akhir_telat) === 5 ? ($batas_akhir_telat . ':00') : (string)$batas_akhir_telat)
            : '23:59:59';

        $ts_start     = strtotime($tanggal . ' ' . $jm);
        $ts_end       = strtotime($tanggal . ' ' . $js);
        $ts_grace_end = $ts_end + (max(0, (int)$toleransi_menit) * 60);
        $ts_max_end   = max($ts_grace_end, strtotime($tanggal . ' ' . $bt));

        if ($now_ts < $ts_start) {
            return [
                'state'           => 'locked_early',
                'can_submit'      => false,
                'is_late'         => false,
                'menit_terlambat' => 0,
                'seconds_to_open' => $ts_start - $now_ts,
                'label'           => 'Buka jam ' . substr($jm, 0, 5)
            ];
        }

        if ($now_ts <= $ts_grace_end) {
            return [
                'state'           => 'open',
                'can_submit'      => true,
                'is_late'         => false,
                'menit_terlambat' => 0,
                'seconds_to_open' => 0,
                'label'           => 'Tepat Jadwal'
            ];
        }

        $menit_telat = max(1, (int)floor(($now_ts - $ts_end) / 60));
        if ($kebijakan_lewat_jam === 'kunci_hangus' || $now_ts > $ts_max_end) {
            return [
                'state'           => 'locked_expired',
                'can_submit'      => false,
                'is_late'         => true,
                'menit_terlambat' => $menit_telat,
                'seconds_to_open' => 0,
                'label'           => 'Terlewat'
            ];
        }

        return [
            'state'           => 'open_late',
            'can_submit'      => true,
            'is_late'         => true,
            'menit_terlambat' => $menit_telat,
            'seconds_to_open' => 0,
            'label'           => 'Telat +' . $menit_telat . ' mnt (Butuh ACC Admin)'
        ];
    }

    /**
     * Resolusi dinamis apakah pada tanggal tertentu unit/petugas/tugas berstatus Libur atau Override Jam.
     */
    public function resolve_day_policy($unit_row, $pegawai_id, $tanggal, $tugas_row = null) {
        $dow = (int)date('N', strtotime($tanggal));

        // 1. Cek izin resmi karyawan di tx_request_izin (is_status=1 disetujui)
        if ($pegawai_id) {
            $izin = $this->db->query(
                "SELECT a.tipe_request FROM tx_request_izin a
                 JOIN tx_request_izin_pegawai b ON a.request_izin_id = b.request_izin_id
                 WHERE b.pegawai_id = ? AND a.is_status = 1
                   AND a.tanggal_request <= ? AND COALESCE(NULLIF(a.tanggal_request_end,''), a.tanggal_request) >= ?
                 LIMIT 1",
                [(int)$pegawai_id, $tanggal, $tanggal]
            )->row_array();
            if ($izin) {
                return ['is_libur' => true, 'reason' => 'Izin/Cuti Resmi (' . strtoupper($izin['tipe_request']) . ')', 'jam_mulai_override' => null, 'jam_selesai_override' => null];
            }
        }

        // 2. Cek Kalender Operasional khusus (m_operasional_kalender)
        $unit_id = (int)$unit_row['unit_id'];
        $kal_op = $this->db->query(
            "SELECT * FROM m_operasional_kalender
             WHERE tanggal_mulai <= ? AND tanggal_selesai >= ?
               AND (pegawai_id = ? OR pegawai_id IS NULL)
               AND (unit_id = ? OR unit_id IS NULL)
             ORDER BY (pegawai_id IS NOT NULL) DESC, (unit_id IS NOT NULL) DESC, id DESC LIMIT 1",
            [$tanggal, $tanggal, (int)$pegawai_id, $unit_id]
        )->row_array();

        if ($kal_op) {
            if ($kal_op['jenis'] === 'libur') {
                return ['is_libur' => true, 'reason' => $kal_op['keterangan'], 'jam_mulai_override' => null, 'jam_selesai_override' => null];
            }
            return [
                'is_libur'             => false,
                'reason'               => $kal_op['keterangan'],
                'jam_mulai_override'   => $kal_op['jam_mulai_override'],
                'jam_selesai_override' => $kal_op['jam_selesai_override']
            ];
        }

        // 3. Cek hari aktif tugas (jika mingguan/harian) & aturan mengikuti kalender sekolah SDMIS
        if ($tugas_row) {
            $hari_arr = isset($tugas_row['hari_arr']) ? $tugas_row['hari_arr'] : json_decode((string)$tugas_row['hari_pelaksanaan'], true);
            if (is_array($hari_arr) && !in_array($dow, array_map('intval', $hari_arr), true)) {
                return ['is_libur' => true, 'reason' => 'Bukan Hari Jadwal Tugas', 'jam_mulai_override' => null, 'jam_selesai_override' => null];
            }
            $ikut_setting = isset($tugas_row['ikuti_kalender_libur']) ? $tugas_row['ikuti_kalender_libur'] : 'ikut_unit';
            if ($ikut_setting === 'selalu_aktif') {
                return ['is_libur' => false, 'reason' => '', 'jam_mulai_override' => null, 'jam_selesai_override' => null];
            }
            $check_sdmis_cal = ($ikut_setting === 'ikut_libur_sekolah') || ($ikut_setting === 'ikut_unit' && $unit_row['ikuti_kalender_libur_sdmis'] === 'y');
        } else {
            $check_sdmis_cal = ($unit_row['ikuti_kalender_libur_sdmis'] === 'y');
        }

        $unit_days = isset($unit_row['hari_aktif_arr']) ? $unit_row['hari_aktif_arr'] : json_decode((string)$unit_row['hari_aktif_json'], true);
        if (is_array($unit_days) && !in_array($dow, array_map('intval', $unit_days), true)) {
            return ['is_libur' => true, 'reason' => 'Hari Libur Rutin Unit', 'jam_mulai_override' => null, 'jam_selesai_override' => null];
        }

        if ($check_sdmis_cal) {
            if ($pegawai_id) {
                $jadwal = $this->schedule->resolve_jadwal_harian($pegawai_id, $tanggal);
                if (!empty($jadwal['is_kalender_libur']) || ($jadwal['has_pola'] && $jadwal['is_libur'])) {
                    return ['is_libur' => true, 'reason' => !empty($jadwal['keterangan']) ? $jadwal['keterangan'] : 'Libur Kalender Sekolah', 'jam_mulai_override' => null, 'jam_selesai_override' => null];
                }
            } else {
                $rules = $this->schedule->get_kalender_rules_for_date($tanggal);
                foreach ($rules as $rl) {
                    if ($rl['jenis_aturan'] === 'libur' && ($rl['berlaku_untuk'] === 'semua')) {
                        return ['is_libur' => true, 'reason' => $rl['keterangan'], 'jam_mulai_override' => null, 'jam_selesai_override' => null];
                    }
                }
            }
        }

        return ['is_libur' => false, 'reason' => '', 'jam_mulai_override' => null, 'jam_selesai_override' => null];
    }

    // =========================================================================
    // APPROVAL ANTREAN TELAT (MIRIP ATTENDANCE_APPROVAL + NOTIF TOPBAR)
    // =========================================================================

    public function count_pending_approvals($limit = 15) {
        $this->ensure_operasional_schema();
        $tugas_rows = $this->db->query(
            "SELECT 'tugas' AS item_type, l.log_id AS item_id, l.tanggal, l.unit_id, u.nama_unit,
                    l.judul_tugas_snapshot AS judul, l.waktu_selesai AS waktu_lapor, l.menit_terlambat,
                    l.status_waktu, l.alasan_telat, l.catatan, l.gdrive_web_view_link,
                    p.nama_pegawai, l.pegawai_id_pelaksana AS pegawai_id,
                    t.nominal_honor, t.nominal_honor_telat
             FROM tx_operasional_tugas_log l
             JOIN m_operasional_unit u ON l.unit_id = u.unit_id
             JOIN m_pegawai p ON l.pegawai_id_pelaksana = p.pegawai_id
             LEFT JOIN m_operasional_tugas t ON l.tugas_id = t.tugas_id
             WHERE l.status_approval = 'menunggu'
             ORDER BY l.waktu_selesai DESC LIMIT ?",
            [(int)$limit]
        )->result_array();

        $ibadah_rows = $this->db->query(
            "SELECT 'ibadah' AS item_type, i.ibadah_id AS item_id, i.tanggal, i.unit_id, u.nama_unit,
                    CONCAT('Sholat ', UPPER(LEFT(i.waktu_sholat,1)), SUBSTRING(i.waktu_sholat,2)) AS judul,
                    i.waktu_lapor, i.menit_terlambat, i.status_waktu, i.alasan_telat, i.catatan, i.gdrive_web_view_link,
                    i.nama_adzan_snapshot AS nama_pegawai, i.pegawai_id_adzan AS pegawai_id,
                    j.nominal_honor, j.nominal_honor_telat
             FROM tx_operasional_ibadah_log i
             JOIN m_operasional_unit u ON i.unit_id = u.unit_id
             LEFT JOIN m_operasional_ibadah_jadwal j ON i.unit_id = j.unit_id AND i.waktu_sholat = j.waktu_sholat
             WHERE i.status_approval = 'menunggu'
             ORDER BY i.waktu_lapor DESC LIMIT ?",
            [(int)$limit]
        )->result_array();

        $c1 = $this->db->query("SELECT COUNT(*) AS c FROM tx_operasional_tugas_log WHERE status_approval = 'menunggu'")->row_array();
        $c2 = $this->db->query("SELECT COUNT(*) AS c FROM tx_operasional_ibadah_log WHERE status_approval = 'menunggu'")->row_array();
        $total = (int)$c1['c'] + (int)$c2['c'];

        $merged = array_merge($tugas_rows, $ibadah_rows);
        usort($merged, function ($a, $b) {
            return strcmp((string)$b['waktu_lapor'], (string)$a['waktu_lapor']);
        });

        return [
            'num'    => $total,
            'result' => array_slice($merged, 0, (int)$limit)
        ];
    }

    /**
     * Menyetujui laporan tugas / ibadah (tepat waktu atau telat).
     * $tarif_mode: 'penuh' | 'telat' | 'auto'
     */
    public function approve_log($type, $item_id, $admin_user_id, $tarif_mode = 'auto') {
        $this->ensure_operasional_schema();
        $now = $this->now_wib()['datetime'];
        $id  = (int)$item_id;

        if ($type === 'ibadah') {
            $row = $this->db->query(
                "SELECT i.*, j.nominal_honor, j.nominal_honor_telat
                 FROM tx_operasional_ibadah_log i
                 LEFT JOIN m_operasional_ibadah_jadwal j ON i.unit_id = j.unit_id AND i.waktu_sholat = j.waktu_sholat
                 WHERE i.ibadah_id = ?",
                [$id]
            )->row_array();
            if (!$row) return false;
            $honor = $this->_pick_honor($row, $tarif_mode);
            return $this->db->where('ibadah_id', $id)->update('tx_operasional_ibadah_log', [
                'status_approval'        => 'disetujui',
                'approved_by'            => (int)$admin_user_id,
                'approved_at'            => $now,
                'nominal_honor_snapshot' => $honor,
                'alasan_tolak'           => null
            ]);
        }

        $row = $this->db->query(
            "SELECT l.*, t.nominal_honor, t.nominal_honor_telat
             FROM tx_operasional_tugas_log l
             LEFT JOIN m_operasional_tugas t ON l.tugas_id = t.tugas_id
             WHERE l.log_id = ?",
            [$id]
        )->row_array();
        if (!$row) return false;
        $honor = $this->_pick_honor($row, $tarif_mode);
        return $this->db->where('log_id', $id)->update('tx_operasional_tugas_log', [
            'status_approval'        => 'disetujui',
            'approved_by'            => (int)$admin_user_id,
            'approved_at'            => $now,
            'nominal_honor_snapshot' => $honor,
            'alasan_tolak'           => null
        ]);
    }

    private function _pick_honor($row, $tarif_mode) {
        $nom_full = isset($row['nominal_honor']) ? (float)$row['nominal_honor'] : 0.00;
        $nom_late = isset($row['nominal_honor_telat']) ? (float)$row['nominal_honor_telat'] : $nom_full;
        if ($tarif_mode === 'penuh') return $nom_full;
        if ($tarif_mode === 'telat') return $nom_late;
        return (isset($row['status_waktu']) && $row['status_waktu'] === 'terlambat') ? $nom_late : $nom_full;
    }

    public function reject_log($type, $item_id, $admin_user_id, $alasan = '') {
        $this->ensure_operasional_schema();
        $now = $this->now_wib()['datetime'];
        $id  = (int)$item_id;
        $data = [
            'status_approval'        => 'ditolak',
            'alasan_tolak'           => trim((string)$alasan) ?: 'Ditolak oleh Admin / Koordinator.',
            'approved_by'            => (int)$admin_user_id,
            'approved_at'            => $now,
            'nominal_honor_snapshot' => 0.00
        ];
        if ($type === 'ibadah') {
            return $this->db->where('ibadah_id', $id)->update('tx_operasional_ibadah_log', $data);
        }
        return $this->db->where('log_id', $id)->update('tx_operasional_tugas_log', $data);
    }

    // =========================================================================
    // MONITORING HARIAN, REKAP KINERJA, & PAYROLL PER-PEKERJAAN
    // =========================================================================

    public function get_monitoring_data($tanggal, $unit_id = null) {
        $this->ensure_operasional_schema();
        $units = $this->get_all_units(true);
        $active_units = [];
        foreach ($units as $u) {
            if ($unit_id && (int)$u['unit_id'] !== (int)$unit_id) continue;
            $active_units[] = $u;
        }

        $result = [
            'tanggal'   => $tanggal,
            'units'     => [],
            'summary'   => ['ibadah_done' => 0, 'ibadah_total' => 0, 'tugas_done' => 0, 'tugas_total' => 0, 'pending_acc' => 0, 'telat_count' => 0]
        ];

        $now_dt = $this->now_wib()['datetime'];

        foreach ($active_units as $u) {
            $uid = (int)$u['unit_id'];
            $day_status = $this->resolve_day_policy($u, null, $tanggal, null);

            // 1. Ibadah 5 Waktu
            $ibadah_list = [];
            if ($u['has_ibadah_5_waktu'] === 'y') {
                $jadwals = $this->get_ibadah_jadwal($uid, true);
                $logs_raw = $this->db->query(
                    "SELECT i.*, p_imp.nama_pegawai AS nama_pelapor
                     FROM tx_operasional_ibadah_log i
                     LEFT JOIN m_pegawai p_imp ON i.pegawai_id_pelapor = p_imp.pegawai_id
                     WHERE i.tanggal = ? AND i.unit_id = ?",
                    [$tanggal, $uid]
                )->result_array();
                $logs_map = [];
                foreach ($logs_raw as $lr) {
                    $logs_map[$lr['waktu_sholat']] = $lr;
                }

                foreach ($jadwals as $jd) {
                    $result['summary']['ibadah_total']++;
                    $ws  = $jd['waktu_sholat'];
                    $log = isset($logs_map[$ws]) ? $logs_map[$ws] : null;
                    $win = $this->evaluate_time_window($tanggal, $jd['jam_mulai'], $jd['jam_selesai'], $jd['toleransi_menit'], $jd['batas_akhir_telat'], $jd['kebijakan_lewat_jam'], $now_dt);

                    if ($log) {
                        if ($log['status_approval'] !== 'ditolak') $result['summary']['ibadah_done']++;
                        if ($log['status_approval'] === 'menunggu') $result['summary']['pending_acc']++;
                        if ($log['status_waktu'] === 'terlambat') $result['summary']['telat_count']++;
                    }

                    $ibadah_list[] = [
                        'jadwal' => $jd,
                        'log'    => $log,
                        'window' => $win
                    ];
                }
            }

            // 2. Tugas Harian + Custom
            $tasks = $this->get_all_tugas($uid, true);
            $task_logs = $this->db->query(
                "SELECT l.*, p.nama_pegawai AS nama_pelaksana, t.nominal_honor, t.nominal_honor_telat
                 FROM tx_operasional_tugas_log l
                 JOIN m_pegawai p ON l.pegawai_id_pelaksana = p.pegawai_id
                 LEFT JOIN m_operasional_tugas t ON l.tugas_id = t.tugas_id
                 WHERE l.tanggal = ? AND l.unit_id = ?
                 ORDER BY l.waktu_selesai ASC",
                [$tanggal, $uid]
            )->result_array();

            $by_task_id = [];
            $custom_logs = [];
            foreach ($task_logs as $tl) {
                if ($tl['is_custom'] === 'y' || empty($tl['tugas_id'])) {
                    $custom_logs[] = $tl;
                    if ($tl['status_approval'] === 'menunggu') $result['summary']['pending_acc']++;
                    if ($tl['status_approval'] !== 'ditolak') $result['summary']['tugas_done']++;
                } else {
                    $by_task_id[(int)$tl['tugas_id']][] = $tl;
                }
            }

            $tugas_items = [];
            foreach ($tasks as $tk) {
                $t_policy = $this->resolve_day_policy($u, $tk['target_pegawai_id'], $tanggal, $tk);
                $logs_for_t = isset($by_task_id[(int)$tk['tugas_id']]) ? $by_task_id[(int)$tk['tugas_id']] : [];
                $jm = !empty($t_policy['jam_mulai_override']) ? $t_policy['jam_mulai_override'] : $tk['jam_mulai'];
                $js = !empty($t_policy['jam_selesai_override']) ? $t_policy['jam_selesai_override'] : $tk['jam_selesai'];
                $pakai_jam = isset($tk['pakai_jam_tugas']) ? $tk['pakai_jam_tugas'] : 'y';
                $win = $this->evaluate_time_window($tanggal, $jm, $js, $tk['toleransi_menit'], $tk['batas_akhir_telat'], $tk['kebijakan_lewat_jam'], $now_dt, $pakai_jam);

                $target_ids = isset($tk['target_pegawai_ids_arr']) ? $tk['target_pegawai_ids_arr'] : [];
                $is_per_orang = (($tk['mode_klaim'] ?? 'bersama') === 'per_orang');
                $expected_count = ($is_per_orang && count($target_ids) > 1) ? count($target_ids) : 1;

                if (!$t_policy['is_libur']) {
                    $result['summary']['tugas_total'] += $expected_count;
                }
                foreach ($logs_for_t as $lg) {
                    if ($lg['status_approval'] === 'menunggu') $result['summary']['pending_acc']++;
                    if ($lg['status_waktu'] === 'terlambat') $result['summary']['telat_count']++;
                    if ($lg['status_approval'] !== 'ditolak') $result['summary']['tugas_done']++;
                }

                $tugas_items[] = [
                    'master'     => $tk,
                    'day_policy' => $t_policy,
                    'window'     => $win,
                    'logs'       => $logs_for_t
                ];
            }

            $result['units'][] = [
                'unit'        => $u,
                'day_status'  => $day_status,
                'ibadah'      => $ibadah_list,
                'tugas'       => $tugas_items,
                'custom_logs' => $custom_logs
            ];
        }

        return $result;
    }

    /**
     * Menghitung total honor tugas & ibadah operasional yang berstatus 'disetujui' untuk Payroll_model.
     */
    public function hitung_honor_operasional_periode($pegawai_id, $tgl_awal, $tgl_akhir) {
        $this->ensure_operasional_schema();
        $pid = (int)$pegawai_id;

        $q_t_ok = $this->db->query(
            "SELECT COUNT(*) AS cnt, COALESCE(SUM(nominal_honor_snapshot), 0.00) AS nom
             FROM tx_operasional_tugas_log
             WHERE pegawai_id_pelaksana = ? AND tanggal BETWEEN ? AND ? AND status_approval = 'disetujui'",
            [$pid, $tgl_awal, $tgl_akhir]
        )->row_array();

        $q_i_ok = $this->db->query(
            "SELECT COUNT(*) AS cnt, COALESCE(SUM(nominal_honor_snapshot), 0.00) AS nom
             FROM tx_operasional_ibadah_log
             WHERE pegawai_id_adzan = ? AND tanggal BETWEEN ? AND ? AND status_approval = 'disetujui'",
            [$pid, $tgl_awal, $tgl_akhir]
        )->row_array();

        $q_t_pend = $this->db->query(
            "SELECT COUNT(*) AS cnt FROM tx_operasional_tugas_log
             WHERE pegawai_id_pelaksana = ? AND tanggal BETWEEN ? AND ? AND status_approval = 'menunggu'",
            [$pid, $tgl_awal, $tgl_akhir]
        )->row_array();

        $q_i_pend = $this->db->query(
            "SELECT COUNT(*) AS cnt FROM tx_operasional_ibadah_log
             WHERE pegawai_id_adzan = ? AND tanggal BETWEEN ? AND ? AND status_approval = 'menunggu'",
            [$pid, $tgl_awal, $tgl_akhir]
        )->row_array();

        return [
            'jumlah_tugas_valid'   => (int)$q_t_ok['cnt'] + (int)$q_i_ok['cnt'],
            'honor_tugas'          => (float)$q_t_ok['nom'],
            'honor_ibadah'         => (float)$q_i_ok['nom'],
            'total_honor_valid'    => (float)$q_t_ok['nom'] + (float)$q_i_ok['nom'],
            'jumlah_pending'       => (int)$q_t_pend['cnt'] + (int)$q_i_pend['cnt']
        ];
    }

    public function get_rekap_kinerja($tgl_awal, $tgl_akhir, $unit_id = null, $pegawai_id = null) {
        $this->ensure_operasional_schema();
        $params = [];
        $sql = "SELECT DISTINCT pg.pegawai_id, pg.id_pegawai, pg.nama_pegawai,
                       MAX(op.peran) AS peran, MAX(op.unit_id) AS default_unit_id,
                       MAX(u.nama_unit) AS nama_unit, MAX(gs.skema_gaji) AS skema_gaji
                FROM m_pegawai pg
                JOIN m_operasional_petugas op ON pg.pegawai_id = op.pegawai_id AND op.is_active = 'y' AND op.peran IN ('marbot','ob','keduanya')
                LEFT JOIN m_operasional_unit u ON op.unit_id = u.unit_id
                LEFT JOIN m_pegawai_gaji_setting gs ON pg.pegawai_id = gs.pegawai_id
                WHERE pg.is_del = 'n' AND pg.is_status = 'y'";
        if ($unit_id) {
            $sql .= " AND op.unit_id = ?";
            $params[] = (int)$unit_id;
        }
        if ($pegawai_id) {
            $sql .= " AND pg.pegawai_id = ?";
            $params[] = (int)$pegawai_id;
        }
        $sql .= " GROUP BY pg.pegawai_id, pg.id_pegawai, pg.nama_pegawai ORDER BY pg.nama_pegawai ASC";

        $staffs = $this->db->query($sql, $params)->result_array();
        $rows = [];

        foreach ($staffs as $st) {
            $pid = (int)$st['pegawai_id'];
            $qt = $this->db->query(
                "SELECT
                    SUM(CASE WHEN status_approval='disetujui' THEN 1 ELSE 0 END) AS tugas_valid,
                    SUM(CASE WHEN status_approval='disetujui' AND status_waktu='tepat_jadwal' THEN 1 ELSE 0 END) AS tugas_tepat,
                    SUM(CASE WHEN status_waktu='terlambat' THEN 1 ELSE 0 END) AS tugas_telat,
                    SUM(CASE WHEN status_approval='menunggu' THEN 1 ELSE 0 END) AS tugas_menunggu,
                    SUM(CASE WHEN status_approval='ditolak' THEN 1 ELSE 0 END) AS tugas_ditolak,
                    COALESCE(SUM(CASE WHEN status_approval='disetujui' THEN nominal_honor_snapshot ELSE 0 END), 0.00) AS honor_tugas
                 FROM tx_operasional_tugas_log
                 WHERE pegawai_id_pelaksana = ? AND tanggal BETWEEN ? AND ?",
                [$pid, $tgl_awal, $tgl_akhir]
            )->row_array();

            $qi = $this->db->query(
                "SELECT
                    SUM(CASE WHEN status_approval='disetujui' THEN 1 ELSE 0 END) AS ibadah_valid,
                    SUM(CASE WHEN status_approval='menunggu' THEN 1 ELSE 0 END) AS ibadah_menunggu,
                    COALESCE(SUM(CASE WHEN status_approval='disetujui' THEN nominal_honor_snapshot ELSE 0 END), 0.00) AS honor_ibadah
                 FROM tx_operasional_ibadah_log
                 WHERE pegawai_id_adzan = ? AND tanggal BETWEEN ? AND ?",
                [$pid, $tgl_awal, $tgl_akhir]
            )->row_array();

            $tot_valid = (int)$qt['tugas_valid'] + (int)$qi['ibadah_valid'];
            $rows[] = [
                'pegawai_id'      => $pid,
                'id_pegawai'      => $st['id_pegawai'],
                'nama_pegawai'    => $st['nama_pegawai'],
                'peran'           => $st['peran'],
                'nama_unit'       => $st['nama_unit'],
                'skema_gaji'      => $st['skema_gaji'] ?: 'reguler',
                'tugas_valid'     => (int)$qt['tugas_valid'],
                'tugas_tepat'     => (int)$qt['tugas_tepat'],
                'tugas_telat'     => (int)$qt['tugas_telat'],
                'tugas_menunggu'  => (int)$qt['tugas_menunggu'] + (int)$qi['ibadah_menunggu'],
                'tugas_ditolak'   => (int)$qt['tugas_ditolak'],
                'ibadah_valid'    => (int)$qi['ibadah_valid'],
                'total_valid'     => $tot_valid,
                'total_honor'     => (float)$qt['honor_tugas'] + (float)$qi['honor_ibadah']
            ];
        }

        return $rows;
    }

    /**
     * Format teks Rekap Operasional Harian (siap salin manual ke WA tanpa WA Gateway).
     */
    public function build_copy_rekap_text($tanggal, $unit_id = null) {
        $mon = $this->get_monitoring_data($tanggal, $unit_id);
        $lines = [];
        $lines[] = "*REKAP OPERASIONAL HARIAN*";
        $lines[] = "Tanggal: " . date('d/m/Y', strtotime($tanggal));

        foreach ($mon['units'] as $u_block) {
            $u = $u_block['unit'];
            $lines[] = "";
            $lines[] = "*" . strtoupper($u['nama_unit']) . "* (" . ($u['keterangan_lokasi'] ?: '-') . ")";
            if (!empty($u_block['day_status']['is_libur'])) {
                $lines[] = "_Status Hari: Libur (" . $u_block['day_status']['reason'] . ")_";
            }

            if (!empty($u_block['ibadah'])) {
                $lines[] = "*IBADAH 5 WAKTU:*";
                foreach ($u_block['ibadah'] as $ib) {
                    $nm = ucfirst($ib['jadwal']['waktu_sholat']);
                    if ($ib['log']) {
                        $lg = $ib['log'];
                        $jam = substr($lg['waktu_lapor'], 11, 5) . ' WIB';
                        $st  = $lg['status_approval'] === 'disetujui' ? '✅' : ($lg['status_approval'] === 'menunggu' ? '⏳' : '❌');
                        $lines[] = "• {$nm}: {$st} Adzan {$lg['nama_adzan_snapshot']} | Imam " . ($lg['nama_imam'] ?: '-') . " ({$jam})";
                    } else {
                        $lines[] = "• {$nm}: ⬜ _Belum dilaporkan_";
                    }
                }
            }

            $lines[] = "*TUGAS KEBERSIHAN & OPERASIONAL:*";
            foreach ($u_block['tugas'] as $tk) {
                $m = $tk['master'];
                if (!empty($tk['logs'])) {
                    foreach ($tk['logs'] as $lg) {
                        $jam = substr($lg['waktu_selesai'], 11, 5) . ' WIB';
                        $st  = $lg['status_approval'] === 'disetujui' ? '✅' : ($lg['status_approval'] === 'menunggu' ? '⏳ACC' : '❌Ditolak');
                        $lines[] = "{$st} {$m['judul_tugas']} — {$lg['nama_pelaksana']} ({$jam})";
                    }
                } elseif (!empty($tk['day_policy']['is_libur'])) {
                    $lines[] = "🏖️ {$m['judul_tugas']} — _Libur_";
                } else {
                    $lines[] = "⬜ {$m['judul_tugas']} — _Belum/Terlewat_";
                }
            }
            foreach ($u_block['custom_logs'] as $cl) {
                $jam = substr($cl['waktu_selesai'], 11, 5) . ' WIB';
                $lines[] = "➕ [Tambahan] {$cl['judul_tugas_snapshot']} — {$cl['nama_pelaksana']} ({$jam})";
            }
        }

        $lines[] = "";
        $lines[] = "📁 _Seluruh foto bukti tersimpan di Google Drive SDMIS._";
        return implode("\n", $lines);
    }
}
