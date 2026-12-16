<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Controller operasional/Rekap
 * Rekapitulasi kinerja ketepatan jam tugas, ibadah & akumulasi honor Marbot/OB per periode.
 */
class Rekap extends CI_Controller {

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
        $data['nmenusub']   = 'Rekap & Kinerja Tugas';
        $data['title']      = 'Rekap & Kinerja Tugas Marbot & OB';
        $data['namalabel']  = $data['title'];
        $data['auth']       = authUser();

        $today = $this->operasional->now_wib()['date'];
        $tgl_awal  = trim((string)$this->input->get('tgl_awal', true)) ?: date('Y-m-01', strtotime($today));
        $tgl_akhir = trim((string)$this->input->get('tgl_akhir', true)) ?: $today;
        $unit_id   = $this->input->get('unit_id', true);
        $unit_id   = $unit_id !== null && $unit_id !== '' ? (int)$unit_id : null;

        $data['tgl_awal']  = $tgl_awal;
        $data['tgl_akhir'] = $tgl_akhir;
        $data['unit_id']   = $unit_id;
        $data['units']     = $this->operasional->get_all_units(false);
        $data['rows']      = $this->operasional->get_rekap_kinerja($tgl_awal, $tgl_akhir, $unit_id);

        $this->load->view('templates/header', $data);
        $this->load->view('templates/sidemenu', $data);
        $this->load->view('templates/sidenav', $data);
        $this->load->view('module/operasional/rekap/index', $data);
        $this->load->view('templates/footer', $data);
        $this->load->view('templates/fscript-html-end', $data);
    }

    public function export_pdf() {
        cek_menu_access();
        $this->load->library('Operasional_pdf');
        $today     = $this->operasional->now_wib()['date'];
        $tgl_awal  = trim((string)$this->input->get('tgl_awal', true)) ?: date('Y-m-01', strtotime($today));
        $tgl_akhir = trim((string)$this->input->get('tgl_akhir', true)) ?: $today;
        $unit_id   = $this->input->get('unit_id', true) ?: null;

        $unit_label = 'Semua Unit';
        if ($unit_id) {
            $u = $this->operasional->get_unit_by_id($unit_id);
            if ($u) $unit_label = $u['nama_unit'];
        }
        $rows = $this->operasional->get_rekap_kinerja($tgl_awal, $tgl_akhir, $unit_id);
        $this->operasional_pdf->download_rekap($rows, $tgl_awal, $tgl_akhir, $unit_label, 'Rekap_Marbot_OB_' . $tgl_awal . '_sd_' . $tgl_akhir . '.pdf');
    }

    public function export_xlsx() {
        cek_menu_access();
        $this->load->library('Simple_xlsx');
        $today     = $this->operasional->now_wib()['date'];
        $tgl_awal  = trim((string)$this->input->get('tgl_awal', true)) ?: date('Y-m-01', strtotime($today));
        $tgl_akhir = trim((string)$this->input->get('tgl_akhir', true)) ?: $today;
        $unit_id   = $this->input->get('unit_id', true) ?: null;

        $rekap = $this->operasional->get_rekap_kinerja($tgl_awal, $tgl_akhir, $unit_id);
        $columns = [
            ['title' => 'NO',              'type' => 'int',    'align' => 'center', 'min_width' => 5],
            ['title' => 'NAMA PETUGAS',    'type' => 'text',   'align' => 'left',   'min_width' => 26],
            ['title' => 'PERAN',           'type' => 'text',   'align' => 'center', 'min_width' => 12],
            ['title' => 'UNIT',            'type' => 'text',   'align' => 'left',   'min_width' => 22],
            ['title' => 'SKEMA GAJI',      'type' => 'text',   'align' => 'center', 'min_width' => 15],
            ['title' => 'TUGAS TEPAT',     'type' => 'int',    'align' => 'right',  'min_width' => 12],
            ['title' => 'TUGAS TELAT',     'type' => 'int',    'align' => 'right',  'min_width' => 12],
            ['title' => 'MENUNGGU ACC',    'type' => 'int',    'align' => 'right',  'min_width' => 12],
            ['title' => 'DITOLAK',         'type' => 'int',    'align' => 'right',  'min_width' => 10],
            ['title' => 'IBADAH VALID',    'type' => 'int',    'align' => 'right',  'min_width' => 12],
            ['title' => 'TOTAL SAH',       'type' => 'int',    'align' => 'right',  'min_width' => 12],
            ['title' => 'TOTAL HONOR (RP)','type' => 'number', 'align' => 'right',  'min_width' => 16],
        ];

        $rows = [];
        $tot_honor = 0.0;
        foreach ($rekap as $i => $r) {
            $tot_honor += (float)$r['total_honor'];
            $rows[] = [
                $i + 1,
                $r['nama_pegawai'],
                strtoupper($r['peran']),
                $r['nama_unit'] ?: 'Semua Unit',
                strtoupper($r['skema_gaji']),
                (int)$r['tugas_tepat'],
                (int)$r['tugas_telat'],
                (int)$r['tugas_menunggu'],
                (int)$r['tugas_ditolak'],
                (int)$r['ibadah_valid'],
                (int)$r['total_valid'],
                (float)$r['total_honor']
            ];
        }

        $footer = [[
            'cells' => ['', 'TOTAL HONOR OPERASIONAL DISETUJUI', '', '', '', '', '', '', '', '', '', $tot_honor],
            'types' => ['text', 'text', 'text', 'text', 'text', 'text', 'text', 'text', 'text', 'text', 'text', 'number']
        ]];

        $this->simple_xlsx->download('Rekap_Marbot_OB_' . $tgl_awal . '_sd_' . $tgl_akhir . '.xlsx', $columns, $rows, $footer, 'Rekap Tugas');
    }
}
