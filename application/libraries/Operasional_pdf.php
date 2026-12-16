<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Operasional_pdf
 * Generator PDF Laporan Harian & Rekapitulasi Kinerja Tugas Marbot & OB SDMIS (memakai Simple_pdf).
 */
class Operasional_pdf {

    public function __construct() {
        if (!class_exists('Simple_pdf', false)) {
            require_once APPPATH . 'libraries/Simple_pdf.php';
        }
    }

    public function download_harian($mon, $filename) {
        $pdf = new Simple_pdf();
        $pdf->add_page('A4', 'portrait');
        $mx = 12.0;
        $cw = 186.0;
        $y  = 14.0;

        $pdf->set_text_color(0, 0, 0);
        $pdf->set_font('B', 12.0);
        $pdf->cell($mx, $y, $cw, 5.5, 'LAPORAN PEMANTAUAN TUGAS HARIAN MARBOT & OB', 'C', 0, true);
        $y += 5.5;
        $pdf->set_font('', 8.5);
        $pdf->cell($mx, $y, $cw, 4.5, 'SD Mentari Islamic School (SDMIS)  |  Tanggal: ' . date('d/m/Y', strtotime($mon['tanggal'])), 'C');
        $y += 7.5;

        foreach ($mon['units'] as $ub) {
            if ($y > 255.0) {
                $pdf->add_page('A4', 'portrait');
                $y = 14.0;
            }
            $u = $ub['unit'];
            $pdf->set_fill_color(235, 235, 235);
            $pdf->set_draw_color(0, 0, 0);
            $pdf->set_font('B', 9.0);
            $pdf->rect($mx, $y, $cw, 6.5, 'DF', 0.6);
            $pdf->cell($mx, $y, $cw, 6.5, strtoupper($u['nama_unit']) . ' (' . ($u['keterangan_lokasi'] ?: '-') . ')', 'L', 2.0);
            $y += 7.5;

            if (!empty($ub['ibadah'])) {
                $pdf->set_font('B', 8.0);
                $pdf->cell($mx, $y, $cw, 4.5, 'A. IBADAH 5 WAKTU', 'L');
                $y += 5.0;
                foreach ($ub['ibadah'] as $ib) {
                    $lg = $ib['log'];
                    $txt = ucfirst($ib['jadwal']['waktu_sholat']) . ' (' . substr($ib['jadwal']['jam_mulai'], 0, 5) . '-' . substr($ib['jadwal']['jam_selesai'], 0, 5) . ') : ';
                    if ($lg) {
                        $txt .= 'Adzan ' . $lg['nama_adzan_snapshot'] . ' | Imam ' . ($lg['nama_imam'] ?: '-') . ' | ' . substr($lg['waktu_lapor'], 11, 5) . ' WIB [' . strtoupper($lg['status_approval']) . ']';
                    } else {
                        $txt .= 'Belum dilaporkan';
                    }
                    $pdf->set_font('', 7.6);
                    $lines = $pdf->wrap_lines($txt, $cw - 2.4);
                    $block_h = max(4.5, count($lines) * 4.0 + 0.5);
                    if ($y + $block_h > 275.0) { $pdf->add_page('A4', 'portrait'); $y = 14.0; }
                    $pdf->multi_text($mx, $y, $cw, 4.0, $txt, 'L');
                    $y += $block_h;
                }
                $y += 2.5;
            }

            $pdf->set_font('B', 8.0);
            $pdf->cell($mx, $y, $cw, 4.5, 'B. TUGAS KEBERSIHAN & OPERASIONAL', 'L');
            $y += 5.0;
            foreach ($ub['tugas'] as $tk) {
                $m = $tk['master'];
                $line = '[' . substr($m['jam_mulai'], 0, 5) . '-' . substr($m['jam_selesai'], 0, 5) . '] ' . $m['judul_tugas'] . ' => ';
                if (!empty($tk['logs'])) {
                    $lg = $tk['logs'][0];
                    $line .= $lg['nama_pelaksana'] . ' (' . substr($lg['waktu_selesai'], 11, 5) . ' WIB, ' . strtoupper($lg['status_approval']) . ')';
                } elseif (!empty($tk['day_policy']['is_libur'])) {
                    $line .= 'LIBUR (' . $tk['day_policy']['reason'] . ')';
                } else {
                    $line .= 'Belum / Terlewat';
                }
                $pdf->set_font('', 7.6);
                $lines = $pdf->wrap_lines($line, $cw - 2.4);
                $block_h = max(4.5, count($lines) * 4.0 + 0.5);
                if ($y + $block_h > 275.0) { $pdf->add_page('A4', 'portrait'); $y = 14.0; }
                $pdf->multi_text($mx, $y, $cw, 4.0, $line, 'L');
                $y += $block_h;
            }
            $y += 5.0;
        }

        $pdf->download($filename, 'Laporan Harian Marbot OB');
    }

    public function download_rekap($rows, $tgl_awal, $tgl_akhir, $unit_label, $filename) {
        $pdf = new Simple_pdf();
        $pdf->add_page('A4', 'landscape');
        $mx = 12.0;
        $cw = 273.0;
        $y  = 14.0;

        $pdf->set_text_color(0, 0, 0);
        $pdf->set_font('B', 11.5);
        $pdf->cell($mx, $y, $cw, 5.5, 'REKAPITULASI KINERJA & HONOR TUGAS MARBOT / OB', 'C', 0, true);
        $y += 5.5;
        $pdf->set_font('', 8.5);
        $pdf->cell($mx, $y, $cw, 4.5, 'Periode: ' . date('d/m/Y', strtotime($tgl_awal)) . ' s/d ' . date('d/m/Y', strtotime($tgl_akhir)) . '  |  Unit: ' . $unit_label, 'C');
        $y += 7.5;

        $cols = [
            ['t' => 'NO',            'w' => 10.0, 'a' => 'C'],
            ['t' => 'NAMA PETUGAS',  'w' => 56.0, 'a' => 'L'],
            ['t' => 'PERAN / UNIT',  'w' => 45.0, 'a' => 'L'],
            ['t' => 'SKEMA GAJI',    'w' => 28.0, 'a' => 'C'],
            ['t' => 'TEPAT',         'w' => 18.0, 'a' => 'R'],
            ['t' => 'TELAT',         'w' => 18.0, 'a' => 'R'],
            ['t' => 'PENDING',       'w' => 18.0, 'a' => 'R'],
            ['t' => 'DITOLAK',       'w' => 18.0, 'a' => 'R'],
            ['t' => 'IBADAH',        'w' => 18.0, 'a' => 'R'],
            ['t' => 'TOTAL SAH',     'w' => 20.0, 'a' => 'R'],
            ['t' => 'TOTAL HONOR',   'w' => 24.0, 'a' => 'R'],
        ];

        $pdf->set_fill_color(232, 232, 232);
        $pdf->set_font('B', 7.3);
        $cx = $mx;
        foreach ($cols as $c) {
            $pdf->rect($cx, $y, $c['w'], 7.0, 'DF', 0.6);
            $pdf->cell($cx, $y, $c['w'], 7.0, $c['t'], 'C');
            $cx += $c['w'];
        }
        $y += 7.0;

        $grand_honor = 0.0;
        foreach ($rows as $idx => $r) {
            if ($y > 186.0) {
                $pdf->add_page('A4', 'landscape');
                $y = 14.0;
            }
            $grand_honor += (float)$r['total_honor'];
            $vals = [
                $idx + 1,
                $r['nama_pegawai'],
                strtoupper($r['peran']) . ' / ' . ($r['nama_unit'] ?: 'Semua'),
                strtoupper($r['skema_gaji']),
                $r['tugas_tepat'],
                $r['tugas_telat'],
                $r['tugas_menunggu'],
                $r['tugas_ditolak'],
                $r['ibadah_valid'],
                $r['total_valid'],
                'Rp ' . number_format($r['total_honor'], 0, ',', '.')
            ];
            $pdf->set_font('', 7.4);
            $cx = $mx;
            foreach ($cols as $ci => $c) {
                $pdf->rect($cx, $y, $c['w'], 6.2, 'D', 0.45);
                $pdf->cell($cx, $y, $c['w'], 6.2, (string)$vals[$ci], $c['a'], 1.2);
                $cx += $c['w'];
            }
            $y += 6.2;
        }

        $pdf->set_fill_color(238, 238, 238);
        $pdf->set_font('B', 8.0);
        $pdf->rect($mx, $y, 249.0, 6.8, 'DF', 0.7);
        $pdf->cell($mx, $y, 249.0, 6.8, 'TOTAL HONOR OPERASIONAL DISETUJUI', 'R', 2.0);
        $pdf->rect($mx + 249.0, $y, 24.0, 6.8, 'DF', 0.7);
        $pdf->cell($mx + 249.0, $y, 24.0, 6.8, 'Rp ' . number_format($grand_honor, 0, ',', '.'), 'R', 1.2);

        $pdf->download($filename, 'Rekap Tugas Marbot OB');
    }
}
