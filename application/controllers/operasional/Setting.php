<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Controller operasional/Setting
 * Mengelola Koneksi OAuth 2.0 Google Drive, Pengaturan Global Portal Tugas,
 * Manajemen Unit Operasional (Masjid & Area Sekolah), dan Kalender Libur/Jam Khusus Dinamis.
 */
class Setting extends CI_Controller {

    public function __construct() {
        parent::__construct();
        is_logged_in();
        $this->load->model('Operasional_model', 'operasional');
        $this->load->model('user/menu_model', 'menu');
        $this->load->library('Google_drive_client', null, 'gdrive');
    }

    public function index() {
        cek_menu_access();
        $data['htmlpagejs'] = 'none';
        $data['nmenu']      = 'Tugas Marbot & OB';
        $data['nmenusub']   = 'Pengaturan Drive & Unit';
        $data['title']      = 'Pengaturan Drive & Unit';
        $data['namalabel']  = $data['title'];
        $data['auth']       = authUser();

        $setting = $this->operasional->get_setting();
        $setting['has_secret']  = !empty($setting['gdrive_client_secret']);
        $setting['is_connected'] = !empty($setting['gdrive_refresh_token']) && !empty($setting['gdrive_client_id']);
        $setting['redirect_uri'] = base_url('operasional/setting/gdrive_callback');

        $data['setting']  = $setting;
        $data['units']    = $this->operasional->get_all_units(false);
        $data['kalender'] = $this->operasional->get_all_kalender(60);
        $data['pegawai']  = $this->db->query("SELECT pegawai_id, id_pegawai, nama_pegawai FROM m_pegawai WHERE is_del = 'n' AND is_status = 'y' ORDER BY nama_pegawai ASC")->result_array();

        $this->load->view('templates/header', $data);
        $this->load->view('templates/sidemenu', $data);
        $this->load->view('templates/sidenav', $data);
        $this->load->view('module/operasional/setting/index', $data);
        $this->load->view('templates/footer', $data);
        $this->load->view('templates/fscript-html-end', $data);
    }

    public function save_gdrive() {
        cek_menu_access();
        $client_id   = trim((string)$this->input->post('gdrive_client_id', true));
        $secret_raw  = trim((string)$this->input->post('gdrive_client_secret', false));
        $folder_name = trim((string)$this->input->post('gdrive_root_folder_name', true)) ?: 'Arsip_Tugas_SDMIS';
        $folder_id   = trim((string)$this->input->post('gdrive_root_folder_id', true));

        $payload = [
            'gdrive_client_id'        => $client_id !== '' ? $client_id : null,
            'gdrive_root_folder_name' => $folder_name,
            'gdrive_root_folder_id'   => $folder_id !== '' ? $folder_id : null
        ];
        if ($secret_raw !== '') {
            $payload['gdrive_client_secret'] = $this->gdrive->encrypt_secret($secret_raw);
        }

        $this->operasional->update_setting($payload);
        $this->session->set_flashdata('gaji_toast', ['type' => 'success', 'message' => 'Kredensial Google Drive & Root Folder berhasil disimpan.']);
        redirect('operasional/setting');
    }

    public function gdrive_connect() {
        cek_menu_access();
        $setting = $this->operasional->get_setting();
        if (empty($setting['gdrive_client_id']) || empty($setting['gdrive_client_secret'])) {
            $this->session->set_flashdata('gaji_toast', ['type' => 'warning', 'message' => 'Simpan Google Client ID & Client Secret terlebih dahulu sebelum menghubungkan.']);
            redirect('operasional/setting');
            return;
        }

        $state = bin2hex(random_bytes(16));
        $this->session->set_userdata('gdrive_oauth_state', $state);
        $redirect_uri = base_url('operasional/setting/gdrive_callback');
        $auth_url = $this->gdrive->build_auth_url($setting['gdrive_client_id'], $redirect_uri, $state);
        redirect($auth_url);
    }

    public function gdrive_callback() {
        cek_menu_access();
        $err   = $this->input->get('error', true);
        $code  = $this->input->get('code', false);
        $state = $this->input->get('state', true);

        if (!empty($err)) {
            $this->session->set_flashdata('gaji_toast', ['type' => 'danger', 'message' => 'Otorisasi Google dibatalkan / gagal: ' . $err]);
            redirect('operasional/setting');
            return;
        }

        $saved_state = (string)$this->session->userdata('gdrive_oauth_state');
        $this->session->unset_userdata('gdrive_oauth_state');
        if ($saved_state === '' || !hash_equals($saved_state, (string)$state) || empty($code)) {
            $this->session->set_flashdata('gaji_toast', ['type' => 'danger', 'message' => 'State OAuth tidak valid. Silakan ulangi hubungkan Google Drive.']);
            redirect('operasional/setting');
            return;
        }

        $setting = $this->operasional->get_setting();
        $csec    = $this->gdrive->decrypt_secret($setting['gdrive_client_secret']);
        $redir   = base_url('operasional/setting/gdrive_callback');
        $res     = $this->gdrive->exchange_code($setting['gdrive_client_id'], $csec, $code, $redir);

        if (!$res['ok']) {
            $this->session->set_flashdata('gaji_toast', ['type' => 'danger', 'message' => 'Gagal menukar token Google: ' . $res['message']]);
            redirect('operasional/setting');
            return;
        }

        $update = [
            'gdrive_connected_email' => !empty($res['email']) ? $res['email'] : $setting['gdrive_connected_email']
        ];
        if (!empty($res['refresh_token'])) {
            $update['gdrive_refresh_token'] = $this->gdrive->encrypt_secret($res['refresh_token']);
        }

        // Buat folder root otomatis jika belum terisi agar scope drive.file dapat menulis penuh
        $root_name = !empty($setting['gdrive_root_folder_name']) ? $setting['gdrive_root_folder_name'] : 'Arsip_Tugas_SDMIS';
        if (empty($setting['gdrive_root_folder_id']) && !empty($res['access_token'])) {
            $rf = $this->gdrive->ensure_folder($res['access_token'], $root_name, 'root');
            if ($rf['ok']) {
                $update['gdrive_root_folder_id'] = $rf['folder_id'];
            }
        }

        $this->operasional->update_setting($update);
        $this->session->set_flashdata('gaji_toast', ['type' => 'success', 'message' => 'Google Drive berhasil terhubung (' . ($update['gdrive_connected_email'] ?: 'Akun Google') . ')!']);
        redirect('operasional/setting');
    }

    public function gdrive_disconnect() {
        cek_menu_access();
        $this->operasional->update_setting([
            'gdrive_refresh_token'   => null,
            'gdrive_connected_email' => null
        ]);
        $this->session->set_flashdata('gaji_toast', ['type' => 'warning', 'message' => 'Koneksi akun Google Drive diputuskan.']);
        redirect('operasional/setting');
    }

    public function gdrive_test() {
        cek_menu_access();
        $setting = $this->operasional->get_setting();
        $res = $this->gdrive->test_connection($setting);
        if (!$res['ok']) {
            $this->session->set_flashdata('gaji_toast', ['type' => 'danger', 'message' => 'Tes Koneksi Gagal: ' . $res['message']]);
            redirect('operasional/setting');
            return;
        }

        if (!empty($res['root_folder_id']) && empty($setting['gdrive_root_folder_id'])) {
            $this->operasional->update_setting(['gdrive_root_folder_id' => $res['root_folder_id']]);
        }

        $used_gb = round($res['usage_bytes'] / 1073741824, 2);
        $lim_gb  = $res['limit_bytes'] > 0 ? round($res['limit_bytes'] / 1073741824, 2) . ' GB' : 'Unlimited';
        $this->session->set_flashdata('gaji_toast', [
            'type'    => 'success',
            'message' => 'Koneksi Drive OK! Akun: ' . ($res['email'] ?: '-') . ' | Terpakai: ' . $used_gb . ' GB / ' . $lim_gb
        ]);
        redirect('operasional/setting');
    }

    public function save_behavior() {
        cek_menu_access();
        $approval_mode = $this->input->post('approval_mode_tepat_waktu', true) === 'manual_approve' ? 'manual_approve' : 'auto_approve';
        $batas_akhir   = trim((string)$this->input->post('batas_akhir_lapor_harian', true));
        if (strlen($batas_akhir) === 5) $batas_akhir .= ':00';
        if (!preg_match('/^\d{2}:\d{2}:\d{2}$/', $batas_akhir)) $batas_akhir = '23:59:00';

        $max_w = max(480, min(1920, (int)$this->input->post('max_image_width', true)));
        $qual  = max(40, min(95, (int)$this->input->post('jpeg_quality', true)));

        $this->operasional->update_setting([
            'approval_mode_tepat_waktu' => $approval_mode,
            'batas_akhir_lapor_harian'  => $batas_akhir,
            'show_honor_di_portal'      => $this->input->post('show_honor_di_portal', true) === 'n' ? 'n' : 'y',
            'watermark_enabled'         => $this->input->post('watermark_enabled', true) === 'n' ? 'n' : 'y',
            'max_image_width'           => $max_w,
            'jpeg_quality'              => $qual,
            'allow_custom_tugas'        => $this->input->post('allow_custom_tugas', true) === 'n' ? 'n' : 'y'
        ]);
        $this->session->set_flashdata('gaji_toast', ['type' => 'success', 'message' => 'Pengaturan perilaku kamera, approval & portal berhasil diperbarui.']);
        redirect('operasional/setting');
    }

    public function save_unit() {
        cek_menu_access();
        $unit_id = (int)$this->input->post('unit_id', true);
        $nama    = trim((string)$this->input->post('nama_unit', true));
        $kode    = trim((string)$this->input->post('kode_unit', true));
        $lok     = trim((string)$this->input->post('keterangan_lokasi', true));
        $slug    = trim((string)$this->input->post('folder_drive_slug', true));
        $days    = $this->input->post('hari_aktif', true);
        $days_arr = is_array($days) ? array_values(array_unique(array_filter(array_map('intval', $days)))) : [1, 2, 3, 4, 5, 6];
        if (empty($days_arr)) $days_arr = [1, 2, 3, 4, 5, 6];

        if ($nama === '') {
            $this->session->set_flashdata('gaji_toast', ['type' => 'danger', 'message' => 'Nama unit operasional wajib diisi.']);
            redirect('operasional/setting');
            return;
        }
        if ($kode === '') {
            $kode = strtoupper(preg_replace('/[^a-zA-Z0-9]+/', '_', $nama));
        }
        if ($slug === '') {
            $slug = preg_replace('/[^a-zA-Z0-9_-]+/', '_', $nama);
        }

        $data = [
            'kode_unit'                  => $kode,
            'nama_unit'                  => $nama,
            'keterangan_lokasi'          => $lok ?: null,
            'folder_drive_slug'          => $slug,
            'has_ibadah_5_waktu'         => $this->input->post('has_ibadah_5_waktu', true) === 'y' ? 'y' : 'n',
            'ikuti_kalender_libur_sdmis' => $this->input->post('ikuti_kalender_libur_sdmis', true) === 'y' ? 'y' : 'n',
            'hari_aktif_json'            => json_encode($days_arr),
            'is_active'                  => $this->input->post('is_active', true) === 'n' ? 'n' : 'y'
        ];

        $this->operasional->save_unit($data, $unit_id > 0 ? $unit_id : null);
        $this->session->set_flashdata('gaji_toast', ['type' => 'success', 'message' => 'Data Unit Operasional "' . $nama . '" berhasil disimpan.']);
        redirect('operasional/setting');
    }

    public function add_kalender() {
        cek_menu_access();
        $tgl_mulai   = trim((string)$this->input->post('tanggal_mulai', true));
        $tgl_selesai = trim((string)$this->input->post('tanggal_selesai', true)) ?: $tgl_mulai;
        if ($tgl_selesai < $tgl_mulai) $tgl_selesai = $tgl_mulai;

        $unit_id    = (int)$this->input->post('unit_id', true);
        $pegawai_id = (int)$this->input->post('pegawai_id', true);
        $jenis      = $this->input->post('jenis', true) === 'jam_khusus' ? 'jam_khusus' : 'libur';
        $jm         = trim((string)$this->input->post('jam_mulai_override', true));
        $js         = trim((string)$this->input->post('jam_selesai_override', true));
        $ket        = trim((string)$this->input->post('keterangan', true));

        if ($tgl_mulai === '' || $ket === '') {
            $this->session->set_flashdata('gaji_toast', ['type' => 'danger', 'message' => 'Tanggal dan keterangan kalender wajib diisi.']);
            redirect('operasional/setting');
            return;
        }

        $this->operasional->save_kalender([
            'tanggal_mulai'        => $tgl_mulai,
            'tanggal_selesai'      => $tgl_selesai,
            'unit_id'              => $unit_id > 0 ? $unit_id : null,
            'pegawai_id'           => $pegawai_id > 0 ? $pegawai_id : null,
            'jenis'                => $jenis,
            'jam_mulai_override'   => ($jenis === 'jam_khusus' && $jm !== '') ? (strlen($jm) === 5 ? $jm . ':00' : $jm) : null,
            'jam_selesai_override' => ($jenis === 'jam_khusus' && $js !== '') ? (strlen($js) === 5 ? $js . ':00' : $js) : null,
            'keterangan'           => $ket
        ]);
        $this->session->set_flashdata('gaji_toast', ['type' => 'success', 'message' => 'Aturan kalender operasional berhasil ditambahkan.']);
        redirect('operasional/setting');
    }

    public function delete_kalender($id = null) {
        cek_menu_access();
        if ($id) {
            $this->operasional->delete_kalender((int)$id);
            $this->session->set_flashdata('gaji_toast', ['type' => 'warning', 'message' => 'Aturan kalender operasional dihapus.']);
        }
        redirect('operasional/setting');
    }
}
