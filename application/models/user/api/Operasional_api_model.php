<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Operasional_api_model
 * REST API Bridge untuk Portal Pegawai (presensi.administrasi.mentariku.org)
 * Menangani deteksi peran Marbot/OB, penguncian 4 zona waktu WIB, validasi kamera real-time,
 * streaming langsung bukti foto ke Google Drive (0 byte di VPS), & laporan Ibadah 5 Waktu.
 */
class Operasional_api_model extends CI_Model {

    public function __construct() {
        parent::__construct();
        $this->load->database();
        $this->load->model('Operasional_model', 'operasional');
        $this->load->library('Google_drive_client', null, 'gdrive');
    }

    /**
     * Mengambil dashboard tugas harian Marbot/OB bagi pegawai login.
     */
    public function tugas_dashboard($postjson) {
        $this->operasional->ensure_operasional_schema();
        $pegawai_id = isset($postjson['id']) ? (int)$postjson['id'] : (isset($postjson['pegawai_id']) ? (int)$postjson['pegawai_id'] : 0);
        if ($pegawai_id <= 0) {
            return json_encode(['status' => false, 'is_operasional' => false, 'msg' => 'ID Pegawai tidak valid.']);
        }

        $pegawai = $this->db->query("SELECT pegawai_id, id_pegawai, nama_pegawai, is_status FROM m_pegawai WHERE pegawai_id = ? AND is_del = 'n'", [$pegawai_id])->row_array();
        if (!$pegawai || $pegawai['is_status'] !== 'y') {
            return json_encode(['status' => false, 'is_operasional' => false, 'msg' => 'Akun pegawai tidak aktif.']);
        }

        $assignments = $this->operasional->get_petugas_by_pegawai($pegawai_id);
        if (empty($assignments)) {
            return json_encode(['status' => true, 'is_operasional' => false]);
        }

        // Kumpulkan unit yang dapat diakses pegawai ini
        $all_units = $this->operasional->get_all_units(true);
        $has_global_unit = false;
        $assigned_unit_ids = [];
        $roles = [];
        foreach ($assignments as $as) {
            $roles[] = $as['peran'];
            if (empty($as['unit_id'])) {
                $has_global_unit = true;
            } else {
                $assigned_unit_ids[] = (int)$as['unit_id'];
            }
        }
        $is_marbot = in_array('marbot', $roles, true) || in_array('keduanya', $roles, true);
        $is_ob     = in_array('ob', $roles, true) || in_array('keduanya', $roles, true);

        $accessible_units = [];
        foreach ($all_units as $u) {
            if ($has_global_unit || in_array((int)$u['unit_id'], $assigned_unit_ids, true)) {
                $accessible_units[] = $u;
            }
        }
        if (empty($accessible_units)) {
            return json_encode(['status' => true, 'is_operasional' => false]);
        }

        $req_unit_id = isset($postjson['unit_id']) ? (int)$postjson['unit_id'] : 0;
        $active_unit = $accessible_units[0];
        foreach ($accessible_units as $au) {
            if ((int)$au['unit_id'] === $req_unit_id) {
                $active_unit = $au;
                break;
            }
        }
        $uid = (int)$active_unit['unit_id'];

        $unit_roles_here = [];
        foreach ($assignments as $as) {
            if (empty($as['unit_id']) || (int)$as['unit_id'] === $uid) {
                $unit_roles_here[] = $as['peran'];
            }
        }
        if (empty($unit_roles_here)) {
            $unit_roles_here = $roles;
        }
        $unit_is_marbot = in_array('marbot', $unit_roles_here, true) || in_array('keduanya', $unit_roles_here, true);
        $unit_is_ob     = in_array('ob', $unit_roles_here, true) || in_array('keduanya', $unit_roles_here, true);

        $now     = $this->operasional->now_wib();
        $today   = $now['date'];
        $setting = $this->operasional->get_setting();
        $gdrive_ok = !empty($setting['gdrive_refresh_token']) && !empty($setting['gdrive_client_id']);

        $day_status = $this->operasional->resolve_day_policy($active_unit, $pegawai_id, $today, null);

        // Daftar Muadzin / Petugas (untuk opsi badal di modal Ibadah) & Master Imam
        $imam_list = $this->operasional->get_all_petugas('imam');
        $staff_marbot = $this->db->query(
            "SELECT DISTINCT p.pegawai_id, pg.nama_pegawai
             FROM m_operasional_petugas p
             JOIN m_pegawai pg ON p.pegawai_id = pg.pegawai_id
             WHERE p.peran IN ('marbot','keduanya') AND p.is_active = 'y' AND pg.is_del = 'n'
             ORDER BY pg.nama_pegawai ASC"
        )->result_array();

        // 1. Ibadah 5 Waktu (hanya jika unit mendukung DAN petugas aktif berperan sebagai Marbot/Keduanya di unit ini)
        $ibadah_items = [];
        $ibadah_done = 0;
        if ($active_unit['has_ibadah_5_waktu'] === 'y' && $unit_is_marbot) {
            $jadwals = $this->operasional->get_ibadah_jadwal($uid, true);
            $ib_logs_raw = $this->db->query(
                "SELECT * FROM tx_operasional_ibadah_log WHERE tanggal = ? AND unit_id = ?",
                [$today, $uid]
            )->result_array();
            $ib_logs = [];
            foreach ($ib_logs_raw as $il) {
                $ib_logs[$il['waktu_sholat']] = $il;
            }

            foreach ($jadwals as $jd) {
                $ws  = $jd['waktu_sholat'];
                $log = isset($ib_logs[$ws]) ? $ib_logs[$ws] : null;
                $win = $this->operasional->evaluate_time_window(
                    $today, $jd['jam_mulai'], $jd['jam_selesai'],
                    $jd['toleransi_menit'], $jd['batas_akhir_telat'],
                    $jd['kebijakan_lewat_jam'], $now['datetime']
                );

                $ui_state = $win['state'];
                if ($day_status['is_libur']) {
                    $ui_state = 'libur';
                } elseif ($log && $log['status_approval'] !== 'ditolak') {
                    $ui_state = 'done';
                    $ibadah_done++;
                } elseif ($log && $log['status_approval'] === 'ditolak' && $win['can_submit']) {
                    // Boleh upload ulang jika ditolak admin & masih dalam rentang waktu lapor
                    $ui_state = $win['state'];
                }

                $ibadah_items[] = [
                    'id'                  => (int)$jd['id'],
                    'waktu_sholat'        => $ws,
                    'label'               => ucfirst($ws),
                    'jam_mulai'           => substr($jd['jam_mulai'], 0, 5),
                    'jam_selesai'         => substr($jd['jam_selesai'], 0, 5),
                    'kebijakan_foto'      => $jd['kebijakan_foto'],
                    'nominal_honor'       => (float)$jd['nominal_honor'],
                    'nominal_honor_telat' => (float)$jd['nominal_honor_telat'],
                    'window'              => $win,
                    'ui_state'            => $ui_state,
                    'log'                 => $log
                ];
            }
        }

        // 2. Tugas Kebersihan & Operasional
        $all_tasks = $this->operasional->get_all_tugas($uid, true);
        $logs_raw = $this->db->query(
            "SELECT l.*, p.nama_pegawai AS nama_pelaksana
             FROM tx_operasional_tugas_log l
             JOIN m_pegawai p ON l.pegawai_id_pelaksana = p.pegawai_id
             WHERE l.tanggal = ? AND l.unit_id = ?
             ORDER BY l.waktu_selesai DESC",
            [$today, $uid]
        )->result_array();

        $task_log_map = [];
        $task_log_by_peg = [];
        $custom_items = [];
        foreach ($logs_raw as $lr) {
            if ($lr['is_custom'] === 'y' || empty($lr['tugas_id'])) {
                if ((int)$lr['pegawai_id_pelaksana'] === $pegawai_id || $unit_is_marbot) {
                    $custom_items[] = $lr;
                }
            } else {
                $tid = (int)$lr['tugas_id'];
                $pid_exec = (int)$lr['pegawai_id_pelaksana'];
                if (!isset($task_log_map[$tid]) || ($task_log_map[$tid]['status_approval'] === 'ditolak' && $lr['status_approval'] !== 'ditolak')) {
                    $task_log_map[$tid] = $lr;
                }
                if (!isset($task_log_by_peg[$tid][$pid_exec]) || ($task_log_by_peg[$tid][$pid_exec]['status_approval'] === 'ditolak' && $lr['status_approval'] !== 'ditolak')) {
                    $task_log_by_peg[$tid][$pid_exec] = $lr;
                }
            }
        }

        $tugas_items = [];
        $tugas_done = 0;
        $tugas_total = 0;
        foreach ($all_tasks as $tk) {
            $target_ids = isset($tk['target_pegawai_ids_arr']) ? $tk['target_pegawai_ids_arr'] : [];
            if (empty($target_ids) && !empty($tk['target_pegawai_id'])) {
                $target_ids = [(int)$tk['target_pegawai_id']];
            }
            if (!empty($target_ids)) {
                if (!in_array($pegawai_id, $target_ids, true)) {
                    continue;
                }
            } else {
                if ($tk['role_target'] === 'marbot' && !$unit_is_marbot) continue;
                if ($tk['role_target'] === 'ob' && !$unit_is_ob) continue;
            }

            $t_pol = $this->operasional->resolve_day_policy($active_unit, $pegawai_id, $today, $tk);
            $jm = !empty($t_pol['jam_mulai_override']) ? $t_pol['jam_mulai_override'] : $tk['jam_mulai'];
            $js = !empty($t_pol['jam_selesai_override']) ? $t_pol['jam_selesai_override'] : $tk['jam_selesai'];
            $pakai_jam = isset($tk['pakai_jam_tugas']) ? $tk['pakai_jam_tugas'] : 'y';

            $win = $this->operasional->evaluate_time_window(
                $today, $jm, $js,
                $tk['toleransi_menit'], $tk['batas_akhir_telat'],
                $tk['kebijakan_lewat_jam'], $now['datetime'], $pakai_jam
            );

            $tid = (int)$tk['tugas_id'];
            $mode_klaim = isset($tk['mode_klaim']) ? $tk['mode_klaim'] : 'bersama';
            $log = ($mode_klaim === 'per_orang')
                ? (isset($task_log_by_peg[$tid][$pegawai_id]) ? $task_log_by_peg[$tid][$pegawai_id] : null)
                : (isset($task_log_map[$tid]) ? $task_log_map[$tid] : null);

            $ui_state = $win['state'];
            if ($t_pol['is_libur']) {
                $ui_state = 'libur';
            } else {
                $tugas_total++;
                if ($log && $log['status_approval'] !== 'ditolak') {
                    $ui_state = 'done';
                    $tugas_done++;
                }
            }

            $tugas_items[] = [
                'tugas_id'            => $tid,
                'judul_tugas'         => $tk['judul_tugas'],
                'deskripsi'           => $tk['deskripsi'],
                'role_target'         => $tk['role_target'],
                'mode_klaim'          => $mode_klaim,
                'is_personal_target'  => !empty($target_ids),
                'target_pegawai_label'=> $tk['target_pegawai_label'] ?? 'Tim Unit',
                'jenis_bukti'         => $tk['jenis_bukti'],
                'pakai_jam_tugas'     => $pakai_jam,
                'jam_mulai'           => substr($jm, 0, 5),
                'jam_selesai'         => substr($js, 0, 5),
                'is_libur'            => $t_pol['is_libur'],
                'libur_reason'        => $t_pol['reason'],
                'nominal_honor'       => (float)$tk['nominal_honor'],
                'nominal_honor_telat' => (float)$tk['nominal_honor_telat'],
                'window'              => $win,
                'ui_state'            => $ui_state,
                'log'                 => $log
            ];
        }

        // Estimasi honor periode berjalan (bila diaktifkan admin)
        $honor_summary = null;
        if (($setting['show_honor_di_portal'] ?? 'y') === 'y') {
            $per = $this->db->query("SELECT tanggal_awal, tanggal_akhir, nama_periode FROM tx_gaji_periode WHERE status_periode IN ('draft','dihitung') ORDER BY periode_id DESC LIMIT 1")->row_array();
            $p_start = $per ? $per['tanggal_awal'] : date('Y-m-01', strtotime($today));
            $p_end   = $per ? $per['tanggal_akhir'] : date('Y-m-t', strtotime($today));
            $h = $this->operasional->hitung_honor_operasional_periode($pegawai_id, $p_start, $p_end);
            $h['nama_periode'] = $per ? $per['nama_periode'] : date('F Y', strtotime($today));
            $honor_summary = $h;
        }

        $role_label = ($is_marbot && $is_ob)
            ? 'Marbot & Office Boy (OB)'
            : ($is_marbot ? 'Marbot Masjid' : 'Office Boy (OB)');

        $pola_row = $this->db->query(
            "SELECT pp.pola_kerja_id, pk.nama_pola, pp.mulai_berlaku_tanggal
             FROM m_pegawai_pola pp
             LEFT JOIN m_pola_kerja pk ON pp.pola_kerja_id = pk.pola_kerja_id
             WHERE pp.pegawai_id = ? AND pp.is_selected = 'y'
             LIMIT 1",
            [$pegawai_id]
        )->row_array();

        return json_encode([
            'status'          => true,
            'is_operasional'  => true,
            'pegawai'         => [
                'pegawai_id'     => $pegawai_id,
                'nama_pegawai'   => $pegawai['nama_pegawai'],
                'roles'          => array_values(array_unique($roles)),
                'is_marbot'      => $is_marbot,
                'is_ob'          => $is_ob,
                'unit_is_marbot' => $unit_is_marbot,
                'unit_is_ob'     => $unit_is_ob,
                'role_label'     => $role_label,
                'has_pola_kerja' => !empty($pola_row),
                'nama_pola'      => $pola_row ? ($pola_row['nama_pola'] ?? '') : ''
            ],
            'server_now'      => $now,
            'gdrive_connected'=> $gdrive_ok,
            'config'          => [
                'watermark_enabled' => ($setting['watermark_enabled'] ?? 'y') === 'y',
                'max_image_width'   => (int)($setting['max_image_width'] ?? 1024),
                'jpeg_quality'      => (int)($setting['jpeg_quality'] ?? 80),
                'allow_custom_tugas'=> ($setting['allow_custom_tugas'] ?? 'y') === 'y'
            ],
            'accessible_units'=> array_map(function($u) {
                return [
                    'unit_id'           => (int)$u['unit_id'],
                    'nama_unit'         => $u['nama_unit'],
                    'keterangan_lokasi' => $u['keterangan_lokasi'],
                    'has_ibadah_5_waktu'=> $u['has_ibadah_5_waktu'] === 'y'
                ];
            }, $accessible_units),
            'active_unit'     => [
                'unit_id'           => $uid,
                'nama_unit'         => $active_unit['nama_unit'],
                'keterangan_lokasi' => $active_unit['keterangan_lokasi'],
                'has_ibadah_5_waktu'=> $active_unit['has_ibadah_5_waktu'] === 'y',
                'day_status'        => $day_status
            ],
            'summary'         => [
                'ibadah_done'  => $ibadah_done,
                'ibadah_total' => count($ibadah_items),
                'tugas_done'   => $tugas_done,
                'tugas_total'  => $tugas_total
            ],
            'honor_summary'   => $honor_summary,
            'imam_options'    => array_map(function($im) {
                return !empty($im['nama_pegawai']) ? $im['nama_pegawai'] : $im['nama_eksternal'];
            }, $imam_list),
            'staff_marbot'    => $staff_marbot,
            'ibadah'          => $ibadah_items,
            'tugas'           => $tugas_items,
            'custom_logs'     => $custom_items
        ]);
    }

    /**
     * Submit penyelesaian tugas kebersihan / OB + upload stream langsung ke Google Drive.
     */
    public function tugas_submit($postjson) {
        $this->operasional->ensure_operasional_schema();
        $pegawai_id = (int)($postjson['pegawai_id'] ?? $postjson['id'] ?? 0);
        $tugas_id   = (int)($postjson['tugas_id'] ?? 0);
        $catatan    = trim((string)($postjson['catatan'] ?? ''));
        $foto_b64   = (string)($postjson['foto_base64'] ?? '');
        $wm_done    = !empty($postjson['client_watermarked']);

        $pegawai = $this->db->query("SELECT pegawai_id, nama_pegawai FROM m_pegawai WHERE pegawai_id = ? AND is_del = 'n' AND is_status = 'y'", [$pegawai_id])->row_array();
        $tugas   = $this->operasional->get_tugas_by_id($tugas_id);
        if (!$pegawai || !$tugas) {
            return json_encode(['status' => false, 'msg' => 'Data petugas atau master tugas tidak ditemukan.']);
        }

        // Validasi penugasan spesifik jika tugas hanya untuk petugas tertentu
        $raw_tgt = !empty($tugas['target_pegawai_ids']) ? json_decode((string)$tugas['target_pegawai_ids'], true) : [];
        $tgt_arr = is_array($raw_tgt) ? array_values(array_unique(array_filter(array_map('intval', $raw_tgt)))) : [];
        if (empty($tgt_arr) && !empty($tugas['target_pegawai_id'])) {
            $tgt_arr = [(int)$tugas['target_pegawai_id']];
        }
        if (!empty($tgt_arr) && !in_array($pegawai_id, $tgt_arr, true)) {
            return json_encode(['status' => false, 'msg' => 'Tugas ini ditugaskan khusus untuk petugas lain.']);
        }

        $unit = $this->operasional->get_unit_by_id($tugas['unit_id']);
        $now  = $this->operasional->now_wib();
        $today = $now['date'];

        // Cek apakah sudah ada laporan valid / menunggu hari ini
        $mode_klaim = isset($tugas['mode_klaim']) ? $tugas['mode_klaim'] : 'bersama';
        if ($mode_klaim === 'per_orang') {
            $exist = $this->db->query(
                "SELECT log_id, status_approval FROM tx_operasional_tugas_log WHERE tanggal = ? AND unit_id = ? AND tugas_id = ? AND pegawai_id_pelaksana = ? AND status_approval != 'ditolak' LIMIT 1",
                [$today, (int)$unit['unit_id'], $tugas_id, $pegawai_id]
            )->row_array();
        } else {
            $exist = $this->db->query(
                "SELECT log_id, status_approval FROM tx_operasional_tugas_log WHERE tanggal = ? AND unit_id = ? AND tugas_id = ? AND status_approval != 'ditolak' LIMIT 1",
                [$today, (int)$unit['unit_id'], $tugas_id]
            )->row_array();
        }
        if ($exist) {
            return json_encode(['status' => false, 'msg' => 'Tugas ini sudah dilaporkan hari ini.']);
        }

        $pol = $this->operasional->resolve_day_policy($unit, $pegawai_id, $today, $tugas);
        if ($pol['is_libur']) {
            return json_encode(['status' => false, 'msg' => 'Hari ini berstatus Libur (' . $pol['reason'] . '), tugas tidak perlu dilaporkan.']);
        }

        $jm = !empty($pol['jam_mulai_override']) ? $pol['jam_mulai_override'] : $tugas['jam_mulai'];
        $js = !empty($pol['jam_selesai_override']) ? $pol['jam_selesai_override'] : $tugas['jam_selesai'];
        $pakai_jam = isset($tugas['pakai_jam_tugas']) ? $tugas['pakai_jam_tugas'] : 'y';
        $win = $this->operasional->evaluate_time_window(
            $today, $jm, $js, $tugas['toleransi_menit'], $tugas['batas_akhir_telat'], $tugas['kebijakan_lewat_jam'], $now['datetime'], $pakai_jam
        );

        if ($win['state'] === 'locked_early') {
            return json_encode(['status' => false, 'msg' => 'Tugas terkunci sebelum jam mulai (' . substr($jm, 0, 5) . ' WIB).']);
        }
        if ($win['state'] === 'locked_expired') {
            return json_encode(['status' => false, 'msg' => 'Batas waktu pengerjaan tugas hari ini sudah berakhir.']);
        }

        if ($win['is_late'] && mb_strlen($catatan) < 5) {
            return json_encode(['status' => false, 'msg' => 'Melewati jam tugas! Wajib mengisi alasan/catatan keterlambatan minimal 5 karakter untuk Persetujuan Admin.']);
        }

        $setting = $this->operasional->get_setting();
        $gdrive_file_id = null;
        $gdrive_link    = null;
        $gdrive_path    = null;
        $sync_status    = 'no_photo';

        if ($tugas['jenis_bukti'] === 'wajib_foto' || $foto_b64 !== '') {
            if ($foto_b64 === '') {
                return json_encode(['status' => false, 'msg' => 'Tugas ini wajib melampirkan foto bukti langsung dari kamera.']);
            }
            $up = $this->_stream_photo_to_drive(
                $foto_b64, $setting, $unit, $today, $now['time'],
                $pegawai['nama_pegawai'], $tugas['judul_tugas'], $win['is_late'], $wm_done
            );
            if (!$up['ok']) {
                return json_encode(['status' => false, 'msg' => $up['msg']]);
            }
            $gdrive_file_id = $up['file_id'];
            $gdrive_link    = $up['web_view_link'];
            $gdrive_path    = $up['folder_path'];
            $sync_status    = 'synced';
        }

        $approval_mode = isset($setting['approval_mode_tepat_waktu']) ? $setting['approval_mode_tepat_waktu'] : 'auto_approve';
        if ($win['is_late'] || $approval_mode === 'manual_approve') {
            $status_app = 'menunggu';
            $honor_snap = 0.00;
        } else {
            $status_app = 'disetujui';
            $honor_snap = (float)$tugas['nominal_honor'];
        }

        $this->db->insert('tx_operasional_tugas_log', [
            'tanggal'                => $today,
            'unit_id'                => (int)$unit['unit_id'],
            'tugas_id'               => $tugas_id,
            'is_custom'              => 'n',
            'judul_tugas_snapshot'   => $tugas['judul_tugas'],
            'pegawai_id_pelaksana'   => $pegawai_id,
            'pegawai_id_pelapor'     => $pegawai_id,
            'jam_mulai_snapshot'     => $jm,
            'jam_selesai_snapshot'   => $js,
            'waktu_selesai'          => $now['datetime'],
            'menit_terlambat'        => (int)$win['menit_terlambat'],
            'status_waktu'           => $win['is_late'] ? 'terlambat' : 'tepat_jadwal',
            'status_approval'        => $status_app,
            'alasan_telat'           => $win['is_late'] ? $catatan : null,
            'nominal_honor_snapshot' => $honor_snap,
            'catatan'                => $catatan ?: null,
            'gdrive_file_id'         => $gdrive_file_id,
            'gdrive_web_view_link'   => $gdrive_link,
            'gdrive_folder_path'     => $gdrive_path,
            'gdrive_sync_status'     => $sync_status
        ]);

        return json_encode([
            'status'          => true,
            'msg'             => $status_app === 'menunggu'
                ? 'Laporan & foto tersimpan ke Google Drive dan masuk antrean Persetujuan Admin.'
                : 'Tugas berhasil dilaporkan & tersimpan di Google Drive!',
            'status_approval' => $status_app,
            'status_waktu'    => $win['is_late'] ? 'terlambat' : 'tepat_jadwal',
            'gdrive_link'     => $gdrive_link,
            'gdrive_path'     => $gdrive_path,
            'waktu_selesai'   => $now['hm'] . ' WIB'
        ]);
    }

    /**
     * Submit tugas tambahan / custom insidental + foto langsung ke Google Drive.
     */
    public function tugas_custom($postjson) {
        $this->operasional->ensure_operasional_schema();
        $setting = $this->operasional->get_setting();
        if (($setting['allow_custom_tugas'] ?? 'y') !== 'y') {
            return json_encode(['status' => false, 'msg' => 'Fitur tugas tambahan sedang dinonaktifkan admin.']);
        }

        $pegawai_id = (int)($postjson['pegawai_id'] ?? $postjson['id'] ?? 0);
        $unit_id    = (int)($postjson['unit_id'] ?? 0);
        $judul      = trim((string)($postjson['judul_tugas'] ?? ''));
        $catatan    = trim((string)($postjson['catatan'] ?? ''));
        $foto_b64   = (string)($postjson['foto_base64'] ?? '');
        $wm_done    = !empty($postjson['client_watermarked']);

        $pegawai = $this->db->query("SELECT pegawai_id, nama_pegawai FROM m_pegawai WHERE pegawai_id = ? AND is_del = 'n' AND is_status = 'y'", [$pegawai_id])->row_array();
        $unit    = $this->operasional->get_unit_by_id($unit_id);
        if (!$pegawai || !$unit || $judul === '' || $foto_b64 === '') {
            return json_encode(['status' => false, 'msg' => 'Lengkapi unit, judul tugas tambahan, dan foto bukti kamera langsung.']);
        }

        $now = $this->operasional->now_wib();
        $up  = $this->_stream_photo_to_drive(
            $foto_b64, $setting, $unit, $now['date'], $now['time'],
            $pegawai['nama_pegawai'], '[Tambahan] ' . $judul, false, $wm_done
        );
        if (!$up['ok']) {
            return json_encode(['status' => false, 'msg' => $up['msg']]);
        }

        $this->db->insert('tx_operasional_tugas_log', [
            'tanggal'                => $now['date'],
            'unit_id'                => $unit_id,
            'tugas_id'               => null,
            'is_custom'              => 'y',
            'judul_tugas_snapshot'   => $judul,
            'pegawai_id_pelaksana'   => $pegawai_id,
            'pegawai_id_pelapor'     => $pegawai_id,
            'waktu_selesai'          => $now['datetime'],
            'menit_terlambat'        => 0,
            'status_waktu'           => 'tepat_jadwal',
            'status_approval'        => 'menunggu',
            'nominal_honor_snapshot' => 0.00,
            'catatan'                => $catatan ?: null,
            'gdrive_file_id'         => $up['file_id'],
            'gdrive_web_view_link'   => $up['web_view_link'],
            'gdrive_folder_path'     => $up['folder_path'],
            'gdrive_sync_status'     => 'synced'
        ]);

        return json_encode([
            'status'      => true,
            'msg'         => 'Tugas tambahan & foto berhasil diunggah ke Google Drive (menunggu tinjauan admin).',
            'gdrive_link' => $up['web_view_link'],
            'gdrive_path' => $up['folder_path']
        ]);
    }

    /**
     * Submit laporan Ibadah 5 Waktu (Adzan, Imam, Wajib Foto Live ke Drive, & Evaluasi Jam Sholat).
     */
    public function ibadah_submit($postjson) {
        $this->operasional->ensure_operasional_schema();
        $pelapor_id = (int)($postjson['pegawai_id'] ?? $postjson['id'] ?? 0);
        $adzan_id   = (int)($postjson['pegawai_id_adzan'] ?? $pelapor_id);
        $unit_id    = (int)($postjson['unit_id'] ?? 0);
        $ws         = strtolower(trim((string)($postjson['waktu_sholat'] ?? '')));
        $nama_imam  = trim((string)($postjson['nama_imam'] ?? ''));
        $catatan    = trim((string)($postjson['catatan'] ?? ''));
        $foto_b64   = (string)($postjson['foto_base64'] ?? '');
        $wm_done    = !empty($postjson['client_watermarked']);

        $valid_ws = ['subuh', 'dzuhur', 'ashar', 'maghrib', 'isya'];
        $pelapor  = $this->db->query("SELECT pegawai_id, nama_pegawai FROM m_pegawai WHERE pegawai_id = ? AND is_del = 'n' AND is_status = 'y'", [$pelapor_id])->row_array();
        $adzan    = $this->db->query("SELECT pegawai_id, nama_pegawai FROM m_pegawai WHERE pegawai_id = ? AND is_del = 'n'", [$adzan_id])->row_array();
        $unit     = $this->operasional->get_unit_by_id($unit_id);

        if (!$pelapor || !$adzan || !$unit || !in_array($ws, $valid_ws, true)) {
            return json_encode(['status' => false, 'msg' => 'Parameter laporan ibadah tidak lengkap.']);
        }

        $jadwal = $this->db->query(
            "SELECT * FROM m_operasional_ibadah_jadwal WHERE unit_id = ? AND waktu_sholat = ? AND is_active = 'y' LIMIT 1",
            [$unit_id, $ws]
        )->row_array();
        if (!$jadwal) {
            return json_encode(['status' => false, 'msg' => 'Jadwal waktu sholat belum diaktifkan untuk unit ini.']);
        }

        $now   = $this->operasional->now_wib();
        $today = $now['date'];

        $exist = $this->db->query(
            "SELECT ibadah_id, status_approval FROM tx_operasional_ibadah_log WHERE tanggal = ? AND unit_id = ? AND waktu_sholat = ? LIMIT 1",
            [$today, $unit_id, $ws]
        )->row_array();
        if ($exist && $exist['status_approval'] !== 'ditolak') {
            return json_encode(['status' => false, 'msg' => 'Waktu sholat ' . ucfirst($ws) . ' hari ini sudah dilaporkan.']);
        }

        $win = $this->operasional->evaluate_time_window(
            $today, $jadwal['jam_mulai'], $jadwal['jam_selesai'],
            $jadwal['toleransi_menit'], $jadwal['batas_akhir_telat'],
            $jadwal['kebijakan_lewat_jam'], $now['datetime']
        );

        if ($win['state'] === 'locked_early') {
            return json_encode(['status' => false, 'msg' => 'Waktu sholat ' . ucfirst($ws) . ' baru dapat diisi mulai pukul ' . substr($jadwal['jam_mulai'], 0, 5) . ' WIB.']);
        }
        if ($win['state'] === 'locked_expired') {
            return json_encode(['status' => false, 'msg' => 'Batas pelaporan waktu sholat ' . ucfirst($ws) . ' hari ini sudah berakhir.']);
        }
        if ($win['is_late'] && mb_strlen($catatan) < 5) {
            return json_encode(['status' => false, 'msg' => 'Melewati batas jam sholat! Wajib isi alasan keterlambatan minimal 5 karakter untuk Persetujuan Admin.']);
        }

        $setting = $this->operasional->get_setting();
        $gdrive_file_id = null;
        $gdrive_link    = null;
        $gdrive_path    = null;

        if ($jadwal['kebijakan_foto'] === 'wajib_foto' || $foto_b64 !== '') {
            if ($foto_b64 === '') {
                return json_encode(['status' => false, 'msg' => 'Laporan Ibadah ' . ucfirst($ws) . ' wajib menyertakan foto kamera langsung (sebelum/sesudah sholat).']);
            }
            $up = $this->_stream_photo_to_drive(
                $foto_b64, $setting, $unit, $today, $now['time'],
                $adzan['nama_pegawai'], 'Sholat ' . ucfirst($ws) . ' (Imam: ' . ($nama_imam ?: '-') . ')',
                $win['is_late'], $wm_done
            );
            if (!$up['ok']) {
                return json_encode(['status' => false, 'msg' => $up['msg']]);
            }
            $gdrive_file_id = $up['file_id'];
            $gdrive_link    = $up['web_view_link'];
            $gdrive_path    = $up['folder_path'];
        }

        $approval_mode = isset($setting['approval_mode_tepat_waktu']) ? $setting['approval_mode_tepat_waktu'] : 'auto_approve';
        if ($win['is_late'] || $approval_mode === 'manual_approve') {
            $status_app = 'menunggu';
            $honor_snap = 0.00;
        } else {
            $status_app = 'disetujui';
            $honor_snap = (float)$jadwal['nominal_honor'];
        }

        $row_data = [
            'tanggal'                => $today,
            'unit_id'                => $unit_id,
            'waktu_sholat'           => $ws,
            'pegawai_id_adzan'       => (int)$adzan['pegawai_id'],
            'nama_adzan_snapshot'    => $adzan['nama_pegawai'],
            'nama_imam'              => $nama_imam ?: null,
            'pegawai_id_pelapor'     => $pelapor_id,
            'waktu_lapor'            => $now['datetime'],
            'menit_terlambat'        => (int)$win['menit_terlambat'],
            'status_waktu'           => $win['is_late'] ? 'terlambat' : 'tepat_jadwal',
            'status_approval'        => $status_app,
            'alasan_telat'           => $win['is_late'] ? $catatan : null,
            'alasan_tolak'           => null,
            'nominal_honor_snapshot' => $honor_snap,
            'catatan'                => $catatan ?: null,
            'gdrive_file_id'         => $gdrive_file_id,
            'gdrive_web_view_link'   => $gdrive_link,
            'gdrive_folder_path'     => $gdrive_path
        ];

        if ($exist && $exist['status_approval'] === 'ditolak') {
            $this->db->where('ibadah_id', (int)$exist['ibadah_id'])->update('tx_operasional_ibadah_log', $row_data);
        } else {
            $this->db->insert('tx_operasional_ibadah_log', $row_data);
        }

        return json_encode([
            'status'          => true,
            'msg'             => $status_app === 'menunggu'
                ? 'Laporan Sholat ' . ucfirst($ws) . ' & foto tersimpan di Google Drive (menunggu Persetujuan Admin).'
                : 'Laporan Sholat ' . ucfirst($ws) . ' & foto berhasil tersimpan di Google Drive!',
            'status_approval' => $status_app,
            'gdrive_link'     => $gdrive_link,
            'gdrive_path'     => $gdrive_path
        ]);
    }

    public function tugas_rekap_harian($postjson) {
        $this->operasional->ensure_operasional_schema();
        $unit_id = !empty($postjson['unit_id']) ? (int)$postjson['unit_id'] : null;
        $tgl     = !empty($postjson['tanggal']) ? trim((string)$postjson['tanggal']) : $this->operasional->now_wib()['date'];
        $text    = $this->operasional->build_copy_rekap_text($tgl, $unit_id);
        return json_encode([
            'status'  => true,
            'tanggal' => $tgl,
            'text'    => $text
        ]);
    }

    /**
     * Mengambil riwayat pelaksanaan tugas OB / Marbot (& Ibadah 5 Waktu untuk Marbot)
     * plus ringkasan presensi masuk/pulang tanpa Istirahat/S.Istirahat.
     */
    public function tugas_riwayat($postjson) {
        $this->operasional->ensure_operasional_schema();
        $pegawai_id = isset($postjson['id']) ? (int)$postjson['id'] : (isset($postjson['pegawai_id']) ? (int)$postjson['pegawai_id'] : 0);
        if ($pegawai_id <= 0) {
            return json_encode(['status' => false, 'is_operasional' => false, 'msg' => 'ID Pegawai tidak valid.']);
        }

        $assignments = $this->operasional->get_petugas_by_pegawai($pegawai_id);
        if (empty($assignments)) {
            return json_encode(['status' => true, 'is_operasional' => false]);
        }

        $roles = array_map(function ($a) { return $a['peran']; }, $assignments);
        $is_marbot = in_array('marbot', $roles, true) || in_array('keduanya', $roles, true);
        $is_ob     = in_array('ob', $roles, true) || in_array('keduanya', $roles, true);

        $now = $this->operasional->now_wib();
        $bulan = isset($postjson['bulan']) ? trim((string)$postjson['bulan']) : '';
        if (!preg_match('/^\d{4}-\d{2}$/', $bulan)) {
            $bulan = substr($now['date'], 0, 7);
        }
        $tgl_awal  = $bulan . '-01';
        $tgl_akhir = date('Y-m-t', strtotime($tgl_awal));

        $status_filter = isset($postjson['status']) ? trim((string)$postjson['status']) : 'semua';
        $setting = $this->operasional->get_setting();
        $show_honor = ($setting['show_honor_di_portal'] ?? 'y') === 'y';

        $tugas_logs = $this->db->query(
            "SELECT l.log_id, l.tanggal, l.unit_id, u.nama_unit, l.is_custom, l.judul_tugas_snapshot,
                    l.waktu_selesai, l.menit_terlambat, l.status_waktu, l.status_approval,
                    l.alasan_telat, l.alasan_tolak, l.catatan, l.nominal_honor_snapshot,
                    l.gdrive_web_view_link, COALESCE(t.pakai_jam_tugas, 'y') AS pakai_jam_tugas
             FROM tx_operasional_tugas_log l
             LEFT JOIN m_operasional_unit u ON l.unit_id = u.unit_id
             LEFT JOIN m_operasional_tugas t ON l.tugas_id = t.tugas_id
             WHERE l.pegawai_id_pelaksana = ? AND l.tanggal BETWEEN ? AND ?
             ORDER BY l.tanggal DESC, l.waktu_selesai DESC",
            [$pegawai_id, $tgl_awal, $tgl_akhir]
        )->result_array();

        $ibadah_logs = [];
        if ($is_marbot) {
            $ibadah_logs = $this->db->query(
                "SELECT i.ibadah_id, i.tanggal, i.unit_id, u.nama_unit, i.waktu_sholat,
                        i.nama_adzan_snapshot, i.nama_imam, i.waktu_lapor, i.menit_terlambat,
                        i.status_waktu, i.status_approval, i.alasan_telat, i.alasan_tolak, i.catatan,
                        i.nominal_honor_snapshot, i.gdrive_web_view_link
                 FROM tx_operasional_ibadah_log i
                 LEFT JOIN m_operasional_unit u ON i.unit_id = u.unit_id
                 WHERE (i.pegawai_id_adzan = ? OR i.pegawai_id_pelapor = ?) AND i.tanggal BETWEEN ? AND ?
                 ORDER BY i.tanggal DESC, i.waktu_lapor DESC",
                [$pegawai_id, $pegawai_id, $tgl_awal, $tgl_akhir]
            )->result_array();
        }

        $items = [];
        $summary = [
            'total_laporan' => 0,
            'disetujui'     => 0,
            'menunggu'      => 0,
            'ditolak'       => 0,
            'tepat_jadwal'  => 0,
            'terlambat'     => 0,
            'total_honor'   => 0.00
        ];

        $accumFn = function ($item) use (&$summary, &$items, $status_filter) {
            $summary['total_laporan']++;
            if ($item['status_approval'] === 'disetujui') {
                $summary['disetujui']++;
                $summary['total_honor'] += (float)$item['nominal_honor_snapshot'];
            } elseif ($item['status_approval'] === 'menunggu') {
                $summary['menunggu']++;
            } else {
                $summary['ditolak']++;
            }
            if ($item['status_waktu'] === 'terlambat') {
                $summary['terlambat']++;
            } else {
                $summary['tepat_jadwal']++;
            }
            if ($status_filter === 'semua' || $item['status_approval'] === $status_filter) {
                $items[] = $item;
            }
        };

        foreach ($tugas_logs as $tl) {
            $dt_str = $tl['waktu_selesai'] ?: ($tl['tanggal'] . ' 00:00:00');
            $accumFn([
                'item_type'              => 'tugas',
                'item_id'                => (int)$tl['log_id'],
                'tanggal'                => $tl['tanggal'],
                'tanggal_fmt'            => function_exists('indo') ? indo($tl['tanggal']) : date('d/m/Y', strtotime($tl['tanggal'])),
                'jam_wib'                => substr($dt_str, 11, 5) . ' WIB',
                'sort_dt'                => $dt_str,
                'nama_unit'              => $tl['nama_unit'] ?: '-',
                'kategori'               => $tl['is_custom'] === 'y' ? 'Tugas Tambahan' : 'Tugas Operasional',
                'judul'                  => $tl['judul_tugas_snapshot'],
                'pakai_jam_tugas'        => $tl['pakai_jam_tugas'],
                'status_waktu'           => $tl['status_waktu'],
                'menit_terlambat'        => (int)$tl['menit_terlambat'],
                'status_approval'        => $tl['status_approval'],
                'alasan_telat'           => $tl['alasan_telat'],
                'alasan_tolak'           => $tl['alasan_tolak'],
                'catatan'                => $tl['catatan'],
                'nama_imam'              => null,
                'nominal_honor_snapshot' => $show_honor ? (float)$tl['nominal_honor_snapshot'] : null,
                'gdrive_web_view_link'   => $tl['gdrive_web_view_link']
            ]);
        }

        foreach ($ibadah_logs as $il) {
            $dt_str = $il['waktu_lapor'] ?: ($il['tanggal'] . ' 00:00:00');
            $accumFn([
                'item_type'              => 'ibadah',
                'item_id'                => (int)$il['ibadah_id'],
                'tanggal'                => $il['tanggal'],
                'tanggal_fmt'            => function_exists('indo') ? indo($il['tanggal']) : date('d/m/Y', strtotime($il['tanggal'])),
                'jam_wib'                => substr($dt_str, 11, 5) . ' WIB',
                'sort_dt'                => $dt_str,
                'nama_unit'              => $il['nama_unit'] ?: '-',
                'kategori'               => 'Ibadah 5 Waktu',
                'judul'                  => 'Sholat ' . ucfirst($il['waktu_sholat']),
                'pakai_jam_tugas'        => 'y',
                'status_waktu'           => $il['status_waktu'],
                'menit_terlambat'        => (int)$il['menit_terlambat'],
                'status_approval'        => $il['status_approval'],
                'alasan_telat'           => $il['alasan_telat'],
                'alasan_tolak'           => $il['alasan_tolak'],
                'catatan'                => $il['catatan'],
                'nama_imam'              => $il['nama_imam'],
                'nominal_honor_snapshot' => $show_honor ? (float)$il['nominal_honor_snapshot'] : null,
                'gdrive_web_view_link'   => $il['gdrive_web_view_link']
            ]);
        }

        usort($items, function ($a, $b) {
            return strcmp((string)$b['sort_dt'], (string)$a['sort_dt']);
        });

        // Ringkasan presensi hadir (hanya Masuk & Pulang, tanpa Istirahat / S.Istirahat)
        $absensi_rows = $this->db->query(
            "SELECT tanggal_absen, jam_masuk, jam_keluar, is_status, is_pending
             FROM tx_absensi
             WHERE pegawai_id = ? AND tanggal_absen BETWEEN ? AND ?
             ORDER BY tanggal_absen DESC",
            [$pegawai_id, $tgl_awal, $tgl_akhir]
        )->result_array();
        $absensi_ringkas = array_map(function ($ab) {
            return [
                'tanggal'     => $ab['tanggal_absen'],
                'tanggal_fmt' => function_exists('indo') ? indo($ab['tanggal_absen']) : date('d/m/Y', strtotime($ab['tanggal_absen'])),
                'jam_masuk'   => $ab['jam_masuk'] ? substr($ab['jam_masuk'], 0, 5) : '',
                'jam_keluar'  => $ab['jam_keluar'] ? substr($ab['jam_keluar'], 0, 5) : '',
                'is_status'   => $ab['is_status'],
                'is_pending'  => $ab['is_pending'] === 'y'
            ];
        }, $absensi_rows);

        return json_encode([
            'status'         => true,
            'is_operasional' => true,
            'bulan'          => $bulan,
            'show_honor'     => $show_honor,
            'pegawai'        => [
                'pegawai_id' => $pegawai_id,
                'is_marbot'  => $is_marbot,
                'is_ob'      => $is_ob
            ],
            'summary'        => $summary,
            'items'          => $items,
            'absensi'        => $absensi_ringkas
        ]);
    }

    /**
     * Memproses decoding base64 + optional server-side GD watermark & streaming langsung ke Google Drive API v3.
     */
    private function _stream_photo_to_drive($foto_base64, $setting, $unit, $tanggal, $time_wib, $nama_petugas, $judul_tugas, $is_late, $client_watermarked = true) {
        if (empty($setting['gdrive_client_id']) || empty($setting['gdrive_client_secret']) || empty($setting['gdrive_refresh_token'])) {
            return ['ok' => false, 'msg' => 'Google Drive belum dihubungkan di Pengaturan Admin SDMIS. Hubungi Admin untuk menyambungkan Google Drive.'];
        }

        if (preg_match('/^data:image\/(\w+);base64,/', $foto_base64, $m)) {
            $foto_base64 = substr($foto_base64, strpos($foto_base64, ',') + 1);
        }
        $binary = base64_decode($foto_base64, true);
        if ($binary === false || strlen($binary) < 200) {
            return ['ok' => false, 'msg' => 'Format foto bukti tidak valid atau korup.'];
        }

        // Validasi gambar nyata & beri watermark fallback via GD bila tidak berasal dari canvas ber-watermark
        if (function_exists('imagecreatefromstring')) {
            $im = @imagecreatefromstring($binary);
            if ($im === false) {
                return ['ok' => false, 'msg' => 'Data yang diunggah bukan file gambar yang sah.'];
            }
            if (($setting['watermark_enabled'] ?? 'y') === 'y' && !$client_watermarked) {
                $w = imagesx($im);
                $h = imagesy($im);
                $strip_h = max(46, (int)round($h * 0.12));
                $bg = imagecolorallocatealpha($im, 10, 20, 15, 35);
                imagefilledrectangle($im, 0, $h - $strip_h, $w, $h, $bg);
                $white = imagecolorallocate($im, 255, 255, 255);
                $line1 = substr($unit['nama_unit'] . ' | ' . date('d/m/Y', strtotime($tanggal)) . ' ' . substr($time_wib, 0, 5) . ' WIB' . ($is_late ? ' [TELAT]' : ''), 0, 75);
                $line2 = substr($nama_petugas . ' - ' . $judul_tugas, 0, 75);
                imagestring($im, 3, 10, $h - $strip_h + 6, $line1, $white);
                imagestring($im, 2, 10, $h - $strip_h + 24, $line2, $white);
            }
            $qual = max(45, min(95, (int)($setting['jpeg_quality'] ?? 80)));
            ob_start();
            imagejpeg($im, null, $qual);
            $binary = ob_get_clean();
            imagedestroy($im);
        }

        $cid  = $setting['gdrive_client_id'];
        $csec = $this->gdrive->decrypt_secret($setting['gdrive_client_secret']);
        $rtok = $this->gdrive->decrypt_secret($setting['gdrive_refresh_token']);

        $tok = $this->gdrive->refresh_access_token($cid, $csec, $rtok);
        if (!$tok['ok']) {
            return ['ok' => false, 'msg' => $tok['message']];
        }

        $root_name = !empty($setting['gdrive_root_folder_name']) ? $setting['gdrive_root_folder_name'] : 'Arsip_Tugas_SDMIS';
        $root_id   = !empty($setting['gdrive_root_folder_id']) ? $setting['gdrive_root_folder_id'] : '';
        if ($root_id === '') {
            $rf = $this->gdrive->ensure_folder($tok['access_token'], $root_name, 'root');
            if (!$rf['ok']) {
                return ['ok' => false, 'msg' => $rf['message']];
            }
            $root_id = $rf['folder_id'];
            $this->operasional->update_setting(['gdrive_root_folder_id' => $root_id]);
        }

        $month_seg = substr($tanggal, 0, 7); // YYYY-MM
        $day_seg   = $tanggal . '_' . ($unit['folder_drive_slug'] ?: 'Unit');
        $fp = $this->gdrive->ensure_folder_path($tok['access_token'], [$month_seg, $day_seg], $root_id);
        if (!$fp['ok']) {
            return ['ok' => false, 'msg' => $fp['message']];
        }

        $safe_pet = preg_replace('/[^a-zA-Z0-9]+/', '_', $nama_petugas);
        $safe_tgs = substr(preg_replace('/[^a-zA-Z0-9]+/', '_', $judul_tugas), 0, 36);
        $fname = str_replace(':', '', substr($time_wib, 0, 5)) . '_' . trim($safe_pet, '_') . '_' . trim($safe_tgs, '_') . ($is_late ? '_TELAT' : '') . '.jpg';

        $up = $this->gdrive->upload_binary($tok['access_token'], $binary, $fname, 'image/jpeg', $fp['folder_id'], true);
        if (!$up['ok']) {
            return ['ok' => false, 'msg' => $up['message']];
        }

        return [
            'ok'            => true,
            'file_id'       => $up['file_id'],
            'web_view_link' => $up['web_view_link'],
            'folder_path'   => '/' . $root_name . '/' . $month_seg . '/' . $day_seg . '/' . $fname
        ];
    }
}
