<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Controller operasional/Monitoring
 * Pusat pemantauan real-time laporan Ibadah 5 Waktu & Tugas Kebersihan Marbot / OB.
 */
class Monitoring extends CI_Controller {

    public function __construct() {
        parent::__construct();
        is_logged_in();
        $this->load->model('Operasional_model', 'operasional');
        $this->load->model('user/menu_model', 'menu');
    }

    public function index($tgl = null) {
        cek_menu_access();
        $data['htmlpagejs'] = 'none';
        $data['nmenu']      = 'Tugas Marbot & OB';
        $data['nmenusub']   = 'Monitoring Harian';
        $data['title']      = 'Monitoring Harian Marbot & OB';
        $data['namalabel']  = $data['title'];
        $data['auth']       = authUser();

        $tanggal = trim((string)($this->input->get('tanggal', true) ?: $tgl));
        if ($tanggal === '') {
            $tanggal = $this->operasional->now_wib()['date'];
        }
        $unit_id = $this->input->get('unit_id', true);
        $unit_id = $unit_id !== null && $unit_id !== '' ? (int)$unit_id : null;

        $data['tanggal']     = $tanggal;
        $data['unit_id']     = $unit_id;
        $data['units']       = $this->operasional->get_all_units(true);
        $data['mon']         = $this->operasional->get_monitoring_data($tanggal, $unit_id);
        $data['copy_text']   = $this->operasional->build_copy_rekap_text($tanggal, $unit_id);

        $this->load->view('templates/header', $data);
        $this->load->view('templates/sidemenu', $data);
        $this->load->view('templates/sidenav', $data);
        $this->load->view('module/operasional/monitoring/index', $data);
        $this->load->view('templates/footer', $data);
        $this->load->view('templates/fscript-html-end', $data);
    }

    public function approve($type = 'tugas', $item_id = null, $tarif_mode = 'auto') {
        cek_menu_access();
        $tgl  = trim((string)$this->input->get('tanggal', true)) ?: $this->operasional->now_wib()['date'];
        $uid  = (int)$this->session->userdata('u_id');
        if ($item_id) {
            $this->operasional->approve_log($type, (int)$item_id, $uid, $tarif_mode);
            $this->session->set_flashdata('gaji_toast', ['type' => 'success', 'message' => 'Laporan disetujui & honor masuk hitungan gaji periode.']);
        }
        redirect('operasional/monitoring?tanggal=' . urlencode($tgl));
    }

    public function reject() {
        cek_menu_access();
        $type    = $this->input->post('item_type', true) === 'ibadah' ? 'ibadah' : 'tugas';
        $item_id = (int)$this->input->post('item_id', true);
        $alasan  = trim((string)$this->input->post('alasan_tolak', true));
        $tgl     = trim((string)$this->input->post('tanggal', true)) ?: $this->operasional->now_wib()['date'];
        $uid     = (int)$this->session->userdata('u_id');
        if ($item_id > 0) {
            $this->operasional->reject_log($type, $item_id, $uid, $alasan);
            $this->session->set_flashdata('gaji_toast', ['type' => 'warning', 'message' => 'Laporan ditolak dan honor ditetapkan Rp 0.']);
        }
        redirect('operasional/monitoring?tanggal=' . urlencode($tgl));
    }

    public function export_pdf() {
        cek_menu_access();
        $this->load->library('Operasional_pdf');
        $tanggal = trim((string)$this->input->get('tanggal', true)) ?: $this->operasional->now_wib()['date'];
        $unit_id = $this->input->get('unit_id', true) ?: null;
        $mon     = $this->operasional->get_monitoring_data($tanggal, $unit_id);
        $this->operasional_pdf->download_harian($mon, 'Monitoring_Marbot_OB_' . $tanggal . '.pdf');
    }
}
