<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Controller operasional/Master_tugas
 * Mengelola Daftar Tugas Kebersihan/OB/Marbot + Jam Buka-Tutup + Tarif Honor,
 * Jadwal & Tarif Ibadah 5 Waktu, serta Penugasan Petugas & Master Imam.
 */
class Master_tugas extends CI_Controller {

    public function __construct() {
        parent::__construct();
        is_logged_in();
        $this->load->model('Operasional_model', 'operasional');
        $this->load->model('user/menu_model', 'menu');
    }

    public function index() {
        cek_menu_access();
        $data['htmlpagejs'] = 'none';
        $data['nmenu']      = 'Tugas Marbot & OB';
        $data['nmenusub']   = 'Master Tugas & Jadwal';
        $data['title']      = 'Master Tugas & Jadwal';
        $data['namalabel']  = $data['title'];
        $data['auth']       = authUser();

        $filter_unit    = $this->input->get('unit_id', true);
        $filter_pegawai = $this->input->get('pegawai_id', true);
        $data['filter_unit']    = $filter_unit ? (int)$filter_unit : '';
        $data['filter_pegawai'] = $filter_pegawai ? (int)$filter_pegawai : '';
        $data['units']          = $this->operasional->get_all_units(false);
        $data['tugas_list']     = $this->operasional->get_all_tugas(
            $data['filter_unit'] ?: null,
            false,
            $data['filter_pegawai'] ?: null
        );
        $data['ibadah_list']    = $this->operasional->get_ibadah_jadwal(null, false);
        $data['petugas_list']   = $this->operasional->get_all_petugas();
        $data['pegawai_all']    = $this->db->query("SELECT pegawai_id, id_pegawai, nama_pegawai FROM m_pegawai WHERE is_del = 'n' AND is_status = 'y' ORDER BY nama_pegawai ASC")->result_array();

        $op_role_map = [];
        foreach ($data['petugas_list'] as $pt) {
            if (!empty($pt['pegawai_id']) && ($pt['is_active'] ?? 'y') === 'y' && in_array($pt['peran'], ['marbot', 'ob', 'keduanya'], true)) {
                $pid_pt = (int)$pt['pegawai_id'];
                $lbl_pt = strtoupper($pt['peran']) . (!empty($pt['nama_unit']) ? ' - ' . $pt['nama_unit'] : ' - Semua Unit');
                if (!isset($op_role_map[$pid_pt])) $op_role_map[$pid_pt] = [];
                $op_role_map[$pid_pt][] = $lbl_pt;
            }
        }
        $data['op_role_map'] = $op_role_map;

        $this->load->view('templates/header', $data);
        $this->load->view('templates/sidemenu', $data);
        $this->load->view('templates/sidenav', $data);
        $this->load->view('module/operasional/master_tugas/index', $data);
        $this->load->view('templates/footer', $data);
        $this->load->view('templates/fscript-html-end', $data);
    }

    private function _clean_money($val) {
        $cleaned = preg_replace('/[^0-9.]/', '', str_replace(',', '.', (string)$val));
        return is_numeric($cleaned) ? (float)$cleaned : 0.00;
    }

    private function _norm_time($t, $default = '08:00:00') {
        $t = trim((string)$t);
        if ($t === '') return $default;
        if (strlen($t) === 5) return $t . ':00';
        return $t;
    }

    public function save_tugas() {
        cek_menu_access();
        $tugas_id   = (int)$this->input->post('tugas_id', true);
        $unit_id    = (int)$this->input->post('unit_id', true);
        $judul      = trim((string)$this->input->post('judul_tugas', true));
        $role_tgt   = $this->input->post('role_target', true);
        if (!in_array($role_tgt, ['marbot', 'ob', 'semua'], true)) $role_tgt = 'semua';

        $penugasan_mode = $this->input->post('penugasan_mode', true) === 'spesifik' ? 'spesifik' : 'tim';
        $raw_tgt_ids    = $this->input->post('target_pegawai_ids', true);
        $tgt_ids_arr    = is_array($raw_tgt_ids)
            ? array_values(array_unique(array_filter(array_map('intval', $raw_tgt_ids))))
            : [];
        if (empty($tgt_ids_arr)) {
            $fallback_single = (int)$this->input->post('target_pegawai_id', true);
            if ($fallback_single > 0) $tgt_ids_arr = [$fallback_single];
        }

        if ($penugasan_mode === 'spesifik' && empty($tgt_ids_arr)) {
            $this->session->set_flashdata('gaji_toast', ['type' => 'danger', 'message' => 'Pilih minimal 1 petugas spesifik jika menggunakan mode Khusus Petugas Spesifik.']);
            redirect('operasional/master_tugas');
            return;
        }

        if ($penugasan_mode === 'spesifik') {
            $tgt_peg_single = count($tgt_ids_arr) === 1 ? $tgt_ids_arr[0] : null;
            $tgt_peg_json   = json_encode($tgt_ids_arr);
            $mode_klaim     = ($this->input->post('mode_klaim', true) === 'per_orang') ? 'per_orang' : 'bersama';
        } else {
            $tgt_peg_single = null;
            $tgt_peg_json   = null;
            $mode_klaim     = ($this->input->post('mode_klaim', true) === 'per_orang') ? 'per_orang' : 'bersama';
        }

        if ($unit_id <= 0 || $judul === '') {
            $this->session->set_flashdata('gaji_toast', ['type' => 'danger', 'message' => 'Unit dan Judul Tugas wajib diisi.']);
            redirect('operasional/master_tugas');
            return;
        }

        $frek = $this->input->post('frekuensi', true) === 'mingguan' ? 'mingguan' : 'harian';
        $hari = $this->input->post('hari_pelaksanaan', true);
        $hari_arr = ($frek === 'mingguan' && is_array($hari) && !empty($hari))
            ? array_values(array_unique(array_filter(array_map('intval', $hari))))
            : [1, 2, 3, 4, 5, 6, 7];

        $ikut_libur = $this->input->post('ikuti_kalender_libur', true);
        if (!in_array($ikut_libur, ['ikut_unit', 'ikut_libur_sekolah', 'selalu_aktif'], true)) {
            $ikut_libur = 'ikut_unit';
        }

        $pakai_jam = $this->input->post('pakai_jam_tugas', true) === 'n' ? 'n' : 'y';
        $kebijakan_telat = $this->input->post('kebijakan_lewat_jam', true) === 'kunci_hangus' ? 'kunci_hangus' : 'izinkan_telat_acc';
        $batas_raw = trim((string)$this->input->post('batas_akhir_telat', true));

        $jam_mulai_val   = $pakai_jam === 'n' ? '00:00:00' : $this->_norm_time($this->input->post('jam_mulai', true), '06:00:00');
        $jam_selesai_val = $pakai_jam === 'n' ? '23:59:00' : $this->_norm_time($this->input->post('jam_selesai', true), '12:00:00');
        $toleransi_val   = $pakai_jam === 'n' ? 0 : max(0, (int)$this->input->post('toleransi_menit', true));
        $batas_val       = $pakai_jam === 'n' ? '23:59:00' : ($batas_raw !== '' ? $this->_norm_time($batas_raw, '23:59:00') : '23:59:00');
        if ($pakai_jam === 'n') {
            $kebijakan_telat = 'izinkan_telat_acc';
        }

        $data = [
            'unit_id'              => $unit_id,
            'role_target'          => $role_tgt,
            'target_pegawai_id'    => $tgt_peg_single,
            'target_pegawai_ids'   => $tgt_peg_json,
            'mode_klaim'           => $mode_klaim,
            'judul_tugas'          => $judul,
            'deskripsi'            => trim((string)$this->input->post('deskripsi', true)) ?: null,
            'jenis_bukti'          => $this->input->post('jenis_bukti', true) === 'checklist' ? 'checklist' : 'wajib_foto',
            'frekuensi'            => $frek,
            'hari_pelaksanaan'     => json_encode($hari_arr),
            'pakai_jam_tugas'      => $pakai_jam,
            'jam_mulai'            => $jam_mulai_val,
            'jam_selesai'          => $jam_selesai_val,
            'toleransi_menit'      => $toleransi_val,
            'batas_akhir_telat'    => $batas_val,
            'kebijakan_lewat_jam'  => $kebijakan_telat,
            'ikuti_kalender_libur' => $ikut_libur,
            'nominal_honor'        => $this->_clean_money($this->input->post('nominal_honor', true)),
            'nominal_honor_telat'  => $this->_clean_money($this->input->post('nominal_honor_telat', true)),
            'urutan'               => max(1, (int)$this->input->post('urutan', true)),
            'is_active'            => $this->input->post('is_active', true) === 'n' ? 'n' : 'y'
        ];

        $this->operasional->save_tugas($data, $tugas_id > 0 ? $tugas_id : null);
        $this->session->set_flashdata('gaji_toast', ['type' => 'success', 'message' => 'Master tugas "' . $judul . '" berhasil disimpan.']);
        redirect('operasional/master_tugas');
    }

    public function delete_tugas($id = null) {
        cek_menu_access();
        if ($id) {
            $this->operasional->delete_tugas((int)$id);
            $this->session->set_flashdata('gaji_toast', ['type' => 'warning', 'message' => 'Item tugas dihapus dari master.']);
        }
        redirect('operasional/master_tugas');
    }

    public function save_ibadah() {
        cek_menu_access();
        $ids      = $this->input->post('id', true);
        $jm_arr   = $this->input->post('jam_mulai', true);
        $js_arr   = $this->input->post('jam_selesai', true);
        $tol_arr  = $this->input->post('toleransi_menit', true);
        $bt_arr   = $this->input->post('batas_akhir_telat', true);
        $kl_arr   = $this->input->post('kebijakan_lewat_jam', true);
        $kf_arr   = $this->input->post('kebijakan_foto', true);
        $nom_arr  = $this->input->post('nominal_honor', true);
        $nomt_arr = $this->input->post('nominal_honor_telat', true);
        $act_arr  = $this->input->post('is_active', true);

        if (is_array($ids)) {
            foreach ($ids as $idx => $id) {
                $id = (int)$id;
                if ($id <= 0) continue;
                $kl = (isset($kl_arr[$idx]) && $kl_arr[$idx] === 'kunci_hangus') ? 'kunci_hangus' : 'izinkan_telat_acc';
                $kf = isset($kf_arr[$idx]) && in_array($kf_arr[$idx], ['wajib_foto', 'opsional_foto', 'tanpa_foto'], true)
                    ? $kf_arr[$idx]
                    : 'wajib_foto';
                $this->operasional->save_ibadah_jadwal($id, [
                    'jam_mulai'           => $this->_norm_time($jm_arr[$idx] ?? '04:00', '04:00:00'),
                    'jam_selesai'         => $this->_norm_time($js_arr[$idx] ?? '05:30', '05:30:00'),
                    'toleransi_menit'     => max(0, (int)($tol_arr[$idx] ?? 10)),
                    'batas_akhir_telat'   => $this->_norm_time($bt_arr[$idx] ?? '23:59', '23:59:00'),
                    'kebijakan_lewat_jam' => $kl,
                    'kebijakan_foto'      => $kf,
                    'nominal_honor'       => $this->_clean_money($nom_arr[$idx] ?? 0),
                    'nominal_honor_telat' => $this->_clean_money($nomt_arr[$idx] ?? 0),
                    'is_active'           => (isset($act_arr[$id]) && $act_arr[$id] === 'y') ? 'y' : 'n'
                ]);
            }
        }
        $this->session->set_flashdata('gaji_toast', ['type' => 'success', 'message' => 'Pengaturan jam & tarif Ibadah 5 Waktu berhasil disimpan.']);
        redirect('operasional/master_tugas?tab=ibadah');
    }

    public function save_petugas() {
        cek_menu_access();
        $peran      = $this->input->post('peran', true);
        if (!in_array($peran, ['marbot', 'ob', 'keduanya', 'imam'], true)) $peran = 'ob';
        $pegawai_id = (int)$this->input->post('pegawai_id', true);
        $nama_eks   = trim((string)$this->input->post('nama_eksternal', true));
        $unit_id    = (int)$this->input->post('unit_id', true);

        if ($pegawai_id <= 0 && ($peran !== 'imam' || $nama_eks === '')) {
            $this->session->set_flashdata('gaji_toast', ['type' => 'danger', 'message' => 'Pilih pegawai dari master atau isi nama ustadz/imam eksternal.']);
            redirect('operasional/master_tugas?tab=petugas');
            return;
        }

        // Cegah duplikasi pegawai yang sama di peran operasional aktif
        if ($pegawai_id > 0 && $peran !== 'imam') {
            $dup = $this->db->query(
                "SELECT id FROM m_operasional_petugas WHERE pegawai_id = ? AND peran IN ('marbot','ob','keduanya') AND is_active = 'y' LIMIT 1",
                [$pegawai_id]
            )->row_array();
            if ($dup) {
                $this->operasional->save_petugas([
                    'peran'   => $peran,
                    'unit_id' => $unit_id > 0 ? $unit_id : null
                ], (int)$dup['id']);
                $this->session->set_flashdata('gaji_toast', ['type' => 'success', 'message' => 'Penugasan peran & unit pegawai diperbarui.']);
                redirect('operasional/master_tugas?tab=petugas');
                return;
            }
        }

        $this->operasional->save_petugas([
            'pegawai_id'     => $pegawai_id > 0 ? $pegawai_id : null,
            'nama_eksternal' => $pegawai_id > 0 ? null : $nama_eks,
            'peran'          => $peran,
            'unit_id'        => $unit_id > 0 ? $unit_id : null,
            'is_active'      => 'y'
        ]);
        $this->session->set_flashdata('gaji_toast', ['type' => 'success', 'message' => 'Data petugas/imam operasional berhasil ditambahkan.']);
        redirect('operasional/master_tugas?tab=petugas');
    }

    public function delete_petugas($id = null) {
        cek_menu_access();
        if ($id) {
            $this->operasional->delete_petugas((int)$id);
            $this->session->set_flashdata('gaji_toast', ['type' => 'warning', 'message' => 'Penugasan petugas/imam berhasil dihapus.']);
        }
        redirect('operasional/master_tugas?tab=petugas');
    }
}
