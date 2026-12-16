<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Controller operasional/Approval
 * Antrean persetujuan laporan Tugas / Ibadah yang melewati jam batas atau dalam tinjauan Admin.
 */
class Approval extends CI_Controller {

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
        $data['nmenusub']   = 'Persetujuan Tugas Telat';
        $data['title']      = 'Persetujuan Tugas Telat & Tinjauan';
        $data['namalabel']  = $data['title'];
        $data['auth']       = authUser();

        $pending = $this->operasional->count_pending_approvals(150);
        $data['pending_num']   = $pending['num'];
        $data['pending_items'] = $pending['result'];

        $this->load->view('templates/header', $data);
        $this->load->view('templates/sidemenu', $data);
        $this->load->view('templates/sidenav', $data);
        $this->load->view('module/operasional/approval/index', $data);
        $this->load->view('templates/footer', $data);
        $this->load->view('templates/fscript-html-end', $data);
    }

    public function approve($type = 'tugas', $item_id = null, $tarif_mode = 'auto') {
        cek_menu_access();
        $uid = (int)$this->session->userdata('u_id');
        if ($item_id) {
            $this->operasional->approve_log($type, (int)$item_id, $uid, $tarif_mode);
            $this->session->set_flashdata('gaji_toast', ['type' => 'success', 'message' => 'Laporan disetujui & siap masuk penggajian!']);
        }
        redirect('operasional/approval');
    }

    public function reject() {
        cek_menu_access();
        $type    = $this->input->post('item_type', true) === 'ibadah' ? 'ibadah' : 'tugas';
        $item_id = (int)$this->input->post('item_id', true);
        $alasan  = trim((string)$this->input->post('alasan_tolak', true));
        $uid     = (int)$this->session->userdata('u_id');
        if ($item_id > 0) {
            $this->operasional->reject_log($type, $item_id, $uid, $alasan);
            $this->session->set_flashdata('gaji_toast', ['type' => 'warning', 'message' => 'Laporan ditolak (Honor Rp 0).']);
        }
        redirect('operasional/approval');
    }

    public function bulk_approve() {
        cek_menu_access();
        $items = $this->input->post('items', true);
        $tarif_mode = in_array($this->input->post('tarif_mode', true), ['penuh', 'telat', 'auto'], true)
            ? $this->input->post('tarif_mode', true)
            : 'auto';
        $uid = (int)$this->session->userdata('u_id');
        $cnt = 0;

        if (is_array($items)) {
            foreach ($items as $token) {
                $parts = explode(':', (string)$token);
                if (count($parts) === 2) {
                    $tp = $parts[0] === 'ibadah' ? 'ibadah' : 'tugas';
                    $id = (int)$parts[1];
                    if ($id > 0 && $this->operasional->approve_log($tp, $id, $uid, $tarif_mode)) {
                        $cnt++;
                    }
                }
            }
        }
        $this->session->set_flashdata('gaji_toast', ['type' => 'success', 'message' => $cnt . ' laporan berhasil disetujui sekaligus.']);
        redirect('operasional/approval');
    }
}
