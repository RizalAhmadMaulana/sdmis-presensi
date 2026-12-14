<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Controller Setting
 * Modul Penggajian SD Mentari Islamic School (SDMIS)
 * Mengelola Pengaturan Parameter Global, Formula Presensi 2-Tier, dan Kalender Hari Khusus
 */
class Setting extends CI_Controller {

    public function __construct() {
        parent::__construct();
        is_logged_in();
        $this->load->library('form_validation');
        $this->load->model('payroll_model', 'payroll');
        $this->load->model('Schedule_model', 'schedule');
        $this->load->model('user/menu_model', 'menu');
    }

    /**
     * Halaman Utama Pengaturan Aturan & Tarif Penggajian
     */
    public function index() {
        cek_menu_access();
        $data['htmlpagejs'] = 'none';
        $data['nmenu']      = 'Penggajian';
        $data['nmenusub']   = 'Pengaturan Aturan & Tarif';
        $data['title']      = 'Pengaturan Aturan & Tarif';
        $data['namalabel']  = $data['title'];
        $data['auth']       = authUser();

        $data['setting']     = $this->payroll->get_setting_global();
        $data['hari_khusus'] = $this->payroll->get_all_hari_khusus();
        $data['polas']       = $this->schedule->get_all_pola_kerja();

        $this->load->view('templates/header', $data);
        $this->load->view('templates/sidemenu', $data);
        $this->load->view('templates/sidenav', $data);
        $this->load->view('module/gaji/setting/index', $data);
        $this->load->view('templates/footer', $data);
        $this->load->view('templates/fscript-html-end', $data);
    }

    /**
     * Proses Simpan Pembaruan Setting Global (Aturan Presensi, Bonus, Sanksi Dinamis & Tarif)
     */
    public function update_setting() {
        cek_menu_access();

        // Helper pembersih angka desimal/rupiah
        $clean_num = function($val, $min_expected = 1000) {
            if ($val === '' || $val === null) return 0.00;
            $val = str_replace(' ', '', (string)$val);
            $val = str_replace('.', '', $val);
            $val = str_replace(',', '.', $val);
            $cleaned = preg_replace('/[^0-9.]/', '', $val);
            $num = is_numeric($cleaned) ? (float)$cleaned : 0.00;
            if ($min_expected > 0 && $num > 0 && $num < 100 && ($num * 1000) >= $min_expected) {
                $num = $num * 1000;
            }
            return $num;
        };

        $jam_masuk_standar     = trim($this->input->post('jam_masuk_standar', true));
        $toleransi_menit       = (int)$this->input->post('toleransi_menit', true);
        $jam_masuk_super_early = trim($this->input->post('jam_masuk_super_early', true));
        $max_toleransi_telat   = (int)$this->input->post('max_toleransi_telat', true);
        $nominal_bonus_tier1   = $clean_num($this->input->post('nominal_bonus_tier1', true), 10000);
        $nominal_bonus_tier2   = $clean_num($this->input->post('nominal_bonus_tier2', true), 10000);

        // Pengaturan Sanksi Dinamis (Alfa/Bolos & Keterlambatan)
        $alfa_kebijakan = trim($this->input->post('alfa_kebijakan', true));
        if (!in_array($alfa_kebijakan, ['gugur_semua', 'hitung_pelanggaran', 'abaikan_bonus'], true)) {
            $alfa_kebijakan = 'gugur_semua';
        }
        $potongan_alfa_harian = $clean_num($this->input->post('potongan_alfa_harian', true), 0);

        $telat_kebijakan = trim($this->input->post('telat_kebijakan', true));
        if (!in_array($telat_kebijakan, ['gugur_bonus', 'abaikan_bonus'], true)) {
            $telat_kebijakan = 'gugur_bonus';
        }
        $mode_potongan_telat = trim($this->input->post('mode_potongan_telat', true));
        if (!in_array($mode_potongan_telat, ['melebihi_batas', 'semua_kejadian'], true)) {
            $mode_potongan_telat = 'melebihi_batas';
        }
        $potongan_telat_nominal = $clean_num($this->input->post('potongan_telat_nominal', true), 0);

        $tarif_makan_lama      = $clean_num($this->input->post('tarif_makan_lama', true), 1000);
        $tarif_makan_baru      = $clean_num($this->input->post('tarif_makan_baru', true), 1000);
        $tarif_masa_kerja      = $clean_num($this->input->post('tarif_masa_kerja_tahunan', true), 5000);
        $nominal_wali_kelas    = $clean_num($this->input->post('nominal_wali_kelas', true), 5000);
        $rekening_debit        = trim($this->input->post('rekening_debit_yayasan', true));
        $bank_sumber           = trim($this->input->post('bank_sumber_yayasan', true));

        // Format waktu agar valid format TIME HH:MM:SS
        if (strlen($jam_masuk_standar) == 5) $jam_masuk_standar .= ':00';
        if (strlen($jam_masuk_super_early) == 5) $jam_masuk_super_early .= ':00';

        $data_update = [
            'jam_masuk_standar'        => !empty($jam_masuk_standar) ? $jam_masuk_standar : '06:45:00',
            'toleransi_menit'          => $toleransi_menit >= 0 ? $toleransi_menit : 3,
            'jam_masuk_super_early'    => !empty($jam_masuk_super_early) ? $jam_masuk_super_early : '06:30:00',
            'max_toleransi_telat'      => $max_toleransi_telat >= 0 ? $max_toleransi_telat : 3,
            'nominal_bonus_tier1'      => $nominal_bonus_tier1,
            'nominal_bonus_tier2'      => $nominal_bonus_tier2,
            'alfa_kebijakan'           => $alfa_kebijakan,
            'potongan_alfa_harian'     => $potongan_alfa_harian,
            'telat_kebijakan'          => $telat_kebijakan,
            'mode_potongan_telat'      => $mode_potongan_telat,
            'potongan_telat_nominal'   => $potongan_telat_nominal,
            'tarif_makan_lama'         => $tarif_makan_lama,
            'tarif_makan_baru'         => $tarif_makan_baru,
            'tarif_masa_kerja_tahunan' => $tarif_masa_kerja,
            'nominal_wali_kelas'       => $nominal_wali_kelas,
            'rekening_debit_yayasan'   => !empty($rekening_debit) ? $rekening_debit : '219701000399305',
            'bank_sumber_yayasan'      => !empty($bank_sumber) ? $bank_sumber : 'BRI'
        ];

        $res = $this->payroll->update_setting_global($data_update);

        if ($res) {
            $this->session->set_flashdata('message', '<div class="alert alert-success alert-dismissible p-3 mb-4" role="alert"><i class="ti ti-check me-2"></i> Pengaturan aturan presensi, sanksi kedisiplinan dinamis, dan tarif gaji berhasil diperbarui!<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>');
        } else {
            $this->session->set_flashdata('message', '<div class="alert alert-danger alert-dismissible p-3 mb-4" role="alert"><i class="ti ti-x me-2"></i> Terjadi kesalahan saat menyimpan pengaturan.<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>');
        }

        redirect('gaji/setting');
    }

    /**
     * Parsing & validasi input form Kalender Libur & Hari Khusus
     */
    private function _build_hari_khusus_payload(&$error_msg = '') {
        $tanggal         = trim($this->input->post('tanggal', true));
        $tanggal_selesai = trim($this->input->post('tanggal_selesai', true));
        $keterangan      = trim($this->input->post('keterangan', true));
        $jenis_aturan    = trim($this->input->post('jenis_aturan', true));

        if (!in_array($jenis_aturan, ['libur', 'jam_khusus', 'bebas_pulang_awal'], true)) {
            $jenis_aturan = 'bebas_pulang_awal';
        }
        if (empty($tanggal_selesai)) {
            $tanggal_selesai = $tanggal;
        }
        if (empty($tanggal) || empty($keterangan)) {
            $error_msg = 'Tanggal mulai dan keterangan agenda kalender wajib diisi!';
            return null;
        }
        if ($tanggal_selesai < $tanggal) {
            $error_msg = 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai!';
            return null;
        }

        $jam_masuk_khusus       = null;
        $jam_pulang_khusus      = null;
        $jam_super_early_khusus = null;
        $toleransi_menit_khusus = null;
        $boleh_pulang_awal      = ($this->input->post('boleh_pulang_awal', true) === 'n') ? 'n' : 'y';

        $norm_time = function($t) {
            $t = trim((string)$t);
            if ($t === '') return null;
            if (strlen($t) === 5) return $t . ':00';
            return date('H:i:s', strtotime($t));
        };

        if ($jenis_aturan === 'libur') {
            $boleh_pulang_awal = 'y';
        } elseif ($jenis_aturan === 'jam_khusus') {
            $jam_masuk_khusus       = $norm_time($this->input->post('jam_masuk_khusus', true));
            $jam_pulang_khusus      = $norm_time($this->input->post('jam_pulang_khusus', true));
            $jam_super_early_khusus = $norm_time($this->input->post('jam_super_early_khusus', true));
            $tol_raw                = trim((string)$this->input->post('toleransi_menit_khusus', true));
            $toleransi_menit_khusus = ($tol_raw !== '') ? max(0, (int)$tol_raw) : null;

            if (empty($jam_masuk_khusus) || empty($jam_pulang_khusus)) {
                $error_msg = 'Untuk tipe Jam Kerja Khusus, Jam Awal Masuk dan Jam Akhir Pulang wajib diisi!';
                return null;
            }
            if ($jam_pulang_khusus <= $jam_masuk_khusus) {
                $error_msg = 'Jam Akhir Pulang khusus harus lebih lambat daripada Jam Awal Masuk!';
                return null;
            }
        }

        $berlaku_untuk = trim($this->input->post('berlaku_untuk', true));
        if ($berlaku_untuk !== 'pola_tertentu') {
            $berlaku_untuk = 'semua';
            $target_pola_json = null;
        } else {
            $pola_ids = $this->input->post('target_pola_ids', true);
            $pola_clean = is_array($pola_ids) ? array_values(array_unique(array_filter(array_map('intval', $pola_ids)))) : [];
            if (empty($pola_clean)) {
                $error_msg = 'Silakan centang minimal satu Pola Kerja atau pilih berlaku untuk Semua Karyawan!';
                return null;
            }
            $target_pola_json = json_encode($pola_clean);
        }

        return [
            'tanggal'                => $tanggal,
            'tanggal_selesai'        => $tanggal_selesai,
            'keterangan'             => $keterangan,
            'jenis_aturan'           => $jenis_aturan,
            'jam_masuk_khusus'       => $jam_masuk_khusus,
            'jam_pulang_khusus'      => $jam_pulang_khusus,
            'jam_super_early_khusus' => $jam_super_early_khusus,
            'toleransi_menit_khusus' => $toleransi_menit_khusus,
            'berlaku_untuk'          => $berlaku_untuk,
            'target_pola_ids'        => $target_pola_json,
            'boleh_pulang_awal'      => $boleh_pulang_awal
        ];
    }

    /**
     * Tambah Agenda Kalender (Tanggal Merah / Jam Khusus / Bebas Pulang Awal)
     */
    public function add_hari_khusus() {
        cek_menu_access();

        $err = '';
        $data_insert = $this->_build_hari_khusus_payload($err);
        if (!$data_insert) {
            $this->session->set_flashdata('message', '<div class="alert alert-warning alert-dismissible p-3 mb-4" role="alert"><i class="ti ti-alert-circle me-2"></i> ' . $err . '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>');
            redirect('gaji/setting');
            return;
        }

        $res = $this->payroll->add_hari_khusus($data_insert);
        $tgl_lbl = date('d M Y', strtotime($data_insert['tanggal'])) . ($data_insert['tanggal_selesai'] !== $data_insert['tanggal'] ? ' s/d ' . date('d M Y', strtotime($data_insert['tanggal_selesai'])) : '');

        if ($res === true) {
            $this->session->set_flashdata('message', '<div class="alert alert-success alert-dismissible p-3 mb-4" role="alert"><i class="ti ti-check me-2"></i> Agenda kalender tanggal <b>' . $tgl_lbl . '</b> berhasil ditambahkan!<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>');
        } else if (is_string($res)) {
            $this->session->set_flashdata('message', '<div class="alert alert-warning alert-dismissible p-3 mb-4" role="alert"><i class="ti ti-alert-triangle me-2"></i> ' . $res . '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>');
        } else {
            $this->session->set_flashdata('message', '<div class="alert alert-danger alert-dismissible p-3 mb-4" role="alert"><i class="ti ti-x me-2"></i> Gagal menambahkan agenda kalender.<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>');
        }

        redirect('gaji/setting');
    }

    /**
     * Hapus Agenda Hari Khusus
     */
    public function delete_hari_khusus($id = null) {
        cek_menu_access();

        if ($id) {
            $this->payroll->delete_hari_khusus((int)$id);
            $this->session->set_flashdata('message', '<div class="alert alert-success alert-dismissible p-3 mb-4" role="alert"><i class="ti ti-check me-2"></i> Agenda kalender berhasil dihapus.<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>');
        }

        redirect('gaji/setting');
    }

    /**
     * Edit / Perbarui Agenda Kalender (Tanggal Merah / Jam Khusus / Bebas Pulang Awal)
     */
    public function edit_hari_khusus() {
        cek_menu_access();

        $id = (int)$this->input->post('id', true);
        if (!$id) {
            redirect('gaji/setting');
            return;
        }

        $err = '';
        $data_update = $this->_build_hari_khusus_payload($err);
        if (!$data_update) {
            $this->session->set_flashdata('message', '<div class="alert alert-warning alert-dismissible p-3 mb-4" role="alert"><i class="ti ti-alert-circle me-2"></i> ' . $err . '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>');
            redirect('gaji/setting');
            return;
        }

        $res = $this->payroll->update_hari_khusus($id, $data_update);
        $tgl_lbl = date('d M Y', strtotime($data_update['tanggal'])) . ($data_update['tanggal_selesai'] !== $data_update['tanggal'] ? ' s/d ' . date('d M Y', strtotime($data_update['tanggal_selesai'])) : '');

        if ($res === true) {
            $this->session->set_flashdata('message', '<div class="alert alert-success alert-dismissible p-3 mb-4" role="alert"><i class="ti ti-check me-2"></i> Perubahan agenda tanggal <b>' . $tgl_lbl . '</b> berhasil disimpan!<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>');
        } else if (is_string($res)) {
            $this->session->set_flashdata('message', '<div class="alert alert-warning alert-dismissible p-3 mb-4" role="alert"><i class="ti ti-alert-triangle me-2"></i> ' . $res . '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>');
        } else {
            $this->session->set_flashdata('message', '<div class="alert alert-danger alert-dismissible p-3 mb-4" role="alert"><i class="ti ti-x me-2"></i> Gagal memperbarui agenda kalender.<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>');
        }

        redirect('gaji/setting');
    }
}
