<?php
$active_tab = $this->input->get('tab', true) ?: 'tugas';
$hari_lbls  = [1=>'Senin', 2=>'Selasa', 3=>'Rabu', 4=>'Kamis', 5=>'Jumat', 6=>'Sabtu', 7=>'Minggu'];
?>
<div class="container-xxl flex-grow-1 container-p-y">
  <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
    <div>
      <h4 class="fw-bold py-1 mb-1">
        <span class="text-muted fw-light">Tugas Marbot &amp; OB /</span> Master Tugas, Jadwal Sholat &amp; Petugas
      </h4>
      <p class="text-muted mb-0 small">
        Atur daftar checklist tugas, rentang jam buka/tutup, kebijakan laporan telat (persetujuan admin), tarif honor per pekerjaan, jadwal 5 waktu, &amp; penugasan staf.
      </p>
    </div>
    <div class="d-flex gap-2">
      <a href="<?=base_url('operasional/monitoring');?>" class="btn btn-outline-success btn-sm">
        <i class="ti ti-eye me-1"></i> Monitoring Harian
      </a>
      <a href="<?=base_url('operasional/setting');?>" class="btn btn-outline-secondary btn-sm">
        <i class="ti ti-settings me-1"></i> Setting Drive &amp; Unit
      </a>
    </div>
  </div>

  <?php $this->load->view('module/gaji/toast_and_modal'); ?>

  <ul class="nav nav-pills mb-3 gap-2" role="tablist">
    <li class="nav-item">
      <a class="nav-link <?=$active_tab === 'tugas' ? 'active' : '';?>" data-bs-toggle="pill" href="#tabTugas">
        <i class="ti ti-clipboard-list me-1"></i> 1. Master Tugas Kebersihan &amp; OB
      </a>
    </li>
    <li class="nav-item">
      <a class="nav-link <?=$active_tab === 'ibadah' ? 'active' : '';?>" data-bs-toggle="pill" href="#tabIbadah">
        <i class="ti ti-building-mosque me-1"></i> 2. Jadwal &amp; Tarif Ibadah 5 Waktu
      </a>
    </li>
    <li class="nav-item">
      <a class="nav-link <?=$active_tab === 'petugas' ? 'active' : '';?>" data-bs-toggle="pill" href="#tabPetugas">
        <i class="ti ti-users me-1"></i> 3. Petugas Marbot / OB &amp; Imam
      </a>
    </li>
  </ul>

  <div class="tab-content p-0">
    <!-- TAB 1: MASTER TUGAS -->
    <div class="tab-pane fade <?=$active_tab === 'tugas' ? 'show active' : '';?>" id="tabTugas">
      <div class="card shadow-sm">
        <div class="card-header border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
          <div class="d-flex align-items-center gap-2">
            <h5 class="card-title mb-0">Daftar Master Tugas Harian / Mingguan</h5>
            <form method="GET" action="<?=base_url('operasional/master_tugas');?>" class="d-inline-flex">
              <select name="unit_id" class="form-select form-select-sm" onchange="this.form.submit()">
                <option value="">Semua Unit</option>
                <?php foreach ($units as $u): ?>
                  <option value="<?=$u['unit_id'];?>" <?=(int)$filter_unit === (int)$u['unit_id'] ? 'selected' : '';?>><?=htmlspecialchars($u['nama_unit']);?></option>
                <?php endforeach; ?>
              </select>
            </form>
          </div>
          <button type="button" class="btn btn-primary btn-sm" onclick="openTugasModal(null)">
            <i class="ti ti-plus me-1"></i> Tambah Tugas Baru
          </button>
        </div>
        <div class="table-responsive">
          <table class="table table-hover mb-0">
            <thead class="table-light">
              <tr>
                <th>Urut</th>
                <th>Tugas &amp; Unit</th>
                <th>Target Pelaksana</th>
                <th>Jam Tugas &amp; Telat</th>
                <th>Bukti &amp; Libur</th>
                <th class="text-end">Tarif Honor</th>
                <th class="text-center">Aksi</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($tugas_list)): ?>
                <tr><td colspan="7" class="text-center text-muted py-4">Belum ada daftar tugas.</td></tr>
              <?php endif; ?>
              <?php foreach ($tugas_list as $t): ?>
                <tr>
                  <td><span class="badge bg-label-secondary">#<?=(int)$t['urutan'];?></span></td>
                  <td>
                    <div class="fw-bold text-dark"><?=htmlspecialchars($t['judul_tugas']);?></div>
                    <small class="text-muted"><?=htmlspecialchars($t['nama_unit']);?> &bull; <?=ucfirst($t['frekuensi']);?></small>
                  </td>
                  <td>
                    <span class="badge bg-label-primary"><?=strtoupper($t['role_target']);?></span>
                    <?php if (!empty($t['nama_target_pegawai'])): ?>
                      <div class="small text-muted mt-1"><i class="ti ti-user"></i> <?=htmlspecialchars($t['nama_target_pegawai']);?></div>
                    <?php else: ?>
                      <div class="small text-muted">Tim Unit</div>
                    <?php endif; ?>
                  </td>
                  <td class="small">
                    <span class="fw-bold font-monospace"><?=substr($t['jam_mulai'], 0, 5);?> - <?=substr($t['jam_selesai'], 0, 5);?></span> WIB
                    <div class="text-muted">Tol: <?=(int)$t['toleransi_menit'];?> mnt &bull; <?=$t['kebijakan_lewat_jam'] === 'izinkan_telat_acc' ? 'Telat Perlu ACC' : 'Kunci Hangus';?></div>
                  </td>
                  <td class="small">
                    <span class="badge <?=$t['jenis_bukti'] === 'wajib_foto' ? 'bg-label-success' : 'bg-label-info';?>">
                      <?=$t['jenis_bukti'] === 'wajib_foto' ? 'Wajib Foto Live' : 'Checklist';?>
                    </span>
                    <div class="text-muted" style="font-size:11px;"><?=htmlspecialchars($t['ikuti_kalender_libur']);?></div>
                  </td>
                  <td class="text-end small">
                    <div class="fw-bold text-success">Rp <?=number_format($t['nominal_honor'], 0, ',', '.');?></div>
                    <?php if ($t['kebijakan_lewat_jam'] === 'izinkan_telat_acc'): ?>
                      <div class="text-warning">Telat ACC: Rp <?=number_format($t['nominal_honor_telat'], 0, ',', '.');?></div>
                    <?php endif; ?>
                  </td>
                  <td class="text-center">
                    <button type="button" class="btn btn-sm btn-outline-primary" onclick='openTugasModal(<?=htmlspecialchars(json_encode($t), ENT_QUOTES);?>)'>
                      <i class="ti ti-edit"></i>
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-danger btn-del-op"
                      data-url="<?=base_url('operasional/master_tugas/delete_tugas/' . $t['tugas_id']);?>"
                      data-title="Hapus Master Tugas?"
                      data-text="Hapus tugas <?=htmlspecialchars($t['judul_tugas']);?>?">
                      <i class="ti ti-trash"></i>
                    </button>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- TAB 2: JADWAL IBADAH 5 WAKTU -->
    <div class="tab-pane fade <?=$active_tab === 'ibadah' ? 'show active' : '';?>" id="tabIbadah">
      <div class="card shadow-sm">
        <div class="card-header border-bottom">
          <h5 class="card-title mb-0">Pengaturan Jam Pengerjaan, Wajib Foto, &amp; Honor Ibadah 5 Waktu</h5>
          <small class="text-muted">Tombol di HP Marbot terkunci sebelum Jam Mulai dan berubah menjadi mode Telat (butuh catatan + Persetujuan Admin) setelah melewati Jam Selesai + Toleransi.</small>
        </div>
        <form action="<?=base_url('operasional/master_tugas/save_ibadah');?>" method="POST">
          <div class="table-responsive">
            <table class="table table-bordered align-middle mb-0">
              <thead class="table-light">
                <tr>
                  <th>Waktu Sholat &amp; Unit</th>
                  <th>Jam Mulai</th>
                  <th>Jam Batas</th>
                  <th>Tol (Mnt)</th>
                  <th>Batas Telat</th>
                  <th>Kebijakan Lewat Jam</th>
                  <th>Bukti Foto</th>
                  <th>Honor Sah (Rp)</th>
                  <th>Honor Telat ACC (Rp)</th>
                  <th>Aktif</th>
                </tr>
              </thead>
              <tbody>
                <?php if (empty($ibadah_list)): ?>
                  <tr><td colspan="10" class="text-center text-muted py-4">Tidak ada unit dengan Ibadah 5 Waktu aktif.</td></tr>
                <?php endif; ?>
                <?php foreach ($ibadah_list as $idx => $ib): ?>
                  <tr>
                    <td>
                      <input type="hidden" name="id[]" value="<?=$ib['id'];?>">
                      <strong class="text-success"><?=ucfirst($ib['waktu_sholat']);?></strong>
                      <div class="small text-muted"><?=htmlspecialchars($ib['nama_unit']);?></div>
                    </td>
                    <td><input type="time" class="form-control form-control-sm" name="jam_mulai[]" value="<?=substr($ib['jam_mulai'], 0, 5);?>"></td>
                    <td><input type="time" class="form-control form-control-sm" name="jam_selesai[]" value="<?=substr($ib['jam_selesai'], 0, 5);?>"></td>
                    <td><input type="number" class="form-control form-control-sm" style="width:70px;" name="toleransi_menit[]" value="<?=(int)$ib['toleransi_menit'];?>"></td>
                    <td><input type="time" class="form-control form-control-sm" name="batas_akhir_telat[]" value="<?=substr($ib['batas_akhir_telat'] ?? '23:59:00', 0, 5);?>"></td>
                    <td>
                      <select class="form-select form-select-sm" name="kebijakan_lewat_jam[]">
                        <option value="izinkan_telat_acc" <?=$ib['kebijakan_lewat_jam'] === 'izinkan_telat_acc' ? 'selected' : '';?>>Boleh Telat + ACC Admin</option>
                        <option value="kunci_hangus" <?=$ib['kebijakan_lewat_jam'] === 'kunci_hangus' ? 'selected' : '';?>>Kunci Hangus</option>
                      </select>
                    </td>
                    <td>
                      <select class="form-select form-select-sm" name="kebijakan_foto[]">
                        <option value="wajib_foto" <?=$ib['kebijakan_foto'] === 'wajib_foto' ? 'selected' : '';?>>Wajib Foto Live</option>
                        <option value="opsional_foto" <?=$ib['kebijakan_foto'] === 'opsional_foto' ? 'selected' : '';?>>Opsional Foto</option>
                        <option value="tanpa_foto" <?=$ib['kebijakan_foto'] === 'tanpa_foto' ? 'selected' : '';?>>Tanpa Foto</option>
                      </select>
                    </td>
                    <td><input type="number" step="500" class="form-control form-control-sm text-end" style="width:110px;" name="nominal_honor[]" value="<?=(float)$ib['nominal_honor'];?>"></td>
                    <td><input type="number" step="500" class="form-control form-control-sm text-end" style="width:110px;" name="nominal_honor_telat[]" value="<?=(float)$ib['nominal_honor_telat'];?>"></td>
                    <td class="text-center">
                      <input type="checkbox" class="form-check-input" name="is_active[<?=$ib['id'];?>]" value="y" <?=$ib['is_active'] === 'y' ? 'checked' : '';?>>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
          <div class="card-footer border-top">
            <button type="submit" class="btn btn-primary btn-sm">
              <i class="ti ti-device-floppy me-1"></i> Simpan Jadwal &amp; Tarif Ibadah 5 Waktu
            </button>
          </div>
        </form>
      </div>
    </div>

    <!-- TAB 3: PENUGASAN PETUGAS MARBOT / OB & IMAM -->
    <div class="tab-pane fade <?=$active_tab === 'petugas' ? 'show active' : '';?>" id="tabPetugas">
      <div class="row g-4">
        <div class="col-md-5">
          <div class="card shadow-sm">
            <div class="card-header border-bottom">
              <h5 class="card-title mb-0"><i class="ti ti-user-plus me-2 text-primary"></i>Tetapkan Petugas Marbot / OB / Imam</h5>
            </div>
            <div class="card-body pt-3">
              <form action="<?=base_url('operasional/master_tugas/save_petugas');?>" method="POST">
                <div class="mb-3">
                  <label class="form-label fw-bold small">Peran Operasional</label>
                  <select class="form-select" name="peran" id="pPeranSelect" onchange="toggleImamEksternal()">
                    <option value="marbot">Marbot Masjid</option>
                    <option value="ob">OB (Office Boy Sekolah)</option>
                    <option value="keduanya">Marbot &amp; OB (Keduanya)</option>
                    <option value="imam">Imam Tetap / Ustadz Sholat Rawatib</option>
                  </select>
                </div>
                <div class="mb-3">
                  <label class="form-label fw-bold small">Pilih Akun Pegawai SDMIS (`m_pegawai`)</label>
                  <select class="form-select" name="pegawai_id" id="pPegawaiSelect">
                    <option value="">-- Pilih Pegawai (atau kosongkan jika Imam tamu) --</option>
                    <?php foreach ($pegawai_all as $pg): ?>
                      <option value="<?=$pg['pegawai_id'];?>"><?=htmlspecialchars($pg['nama_pegawai']);?> (<?=htmlspecialchars($pg['id_pegawai']);?>)</option>
                    <?php endforeach; ?>
                  </select>
                  <small class="text-muted">Pegawai yang ditetapkan sebagai Marbot/OB otomatis melihat menu Tugas saat login di Portal Presensi HP-nya.</small>
                </div>
                <div class="mb-3" id="wrapNamaEksternal" style="display:none;">
                  <label class="form-label fw-bold small">Nama Imam / Ustadz (Jika Eksternal Non-Pegawai)</label>
                  <input type="text" class="form-control" name="nama_eksternal" placeholder="Misal: Ust. Ahmad Fauzi">
                </div>
                <div class="mb-3">
                  <label class="form-label fw-bold small">Unit Layanan Default</label>
                  <select class="form-select" name="unit_id">
                    <option value="">Semua Unit</option>
                    <?php foreach ($units as $u): ?>
                      <option value="<?=$u['unit_id'];?>"><?=htmlspecialchars($u['nama_unit']);?></option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <button type="submit" class="btn btn-primary w-100">
                  <i class="ti ti-plus me-1"></i> Simpan Penugasan
                </button>
              </form>
            </div>
          </div>
        </div>

        <div class="col-md-7">
          <div class="card shadow-sm">
            <div class="card-header border-bottom">
              <h5 class="card-title mb-0">Daftar Petugas Marbot, OB, &amp; Imam Terdaftar</h5>
            </div>
            <div class="table-responsive">
              <table class="table table-hover mb-0">
                <thead class="table-light">
                  <tr>
                    <th>Nama</th>
                    <th>Peran</th>
                    <th>Unit Default</th>
                    <th class="text-center">Aksi</th>
                  </tr>
                </thead>
                <tbody>
                  <?php if (empty($petugas_list)): ?>
                    <tr><td colspan="4" class="text-center text-muted py-4">Belum ada pegawai ditugaskan sebagai Marbot/OB/Imam.</td></tr>
                  <?php endif; ?>
                  <?php foreach ($petugas_list as $pt): ?>
                    <tr>
                      <td>
                        <div class="fw-bold"><?=htmlspecialchars($pt['nama_pegawai'] ?: $pt['nama_eksternal']);?></div>
                        <?php if (!empty($pt['id_pegawai'])): ?>
                          <small class="text-muted">ID: <?=htmlspecialchars($pt['id_pegawai']);?></small>
                        <?php endif; ?>
                      </td>
                      <td>
                        <span class="badge bg-label-<?=$pt['peran'] === 'marbot' ? 'success' : ($pt['peran'] === 'ob' ? 'primary' : ($pt['peran'] === 'keduanya' ? 'info' : 'warning'));?>">
                          <?=strtoupper($pt['peran']);?>
                        </span>
                      </td>
                      <td class="small"><?=htmlspecialchars($pt['nama_unit'] ?: 'Semua Unit');?></td>
                      <td class="text-center">
                        <button type="button" class="btn btn-sm btn-outline-danger btn-del-op"
                          data-url="<?=base_url('operasional/master_tugas/delete_petugas/' . $pt['id']);?>"
                          data-title="Hapus Penugasan?"
                          data-text="Hapus <?=htmlspecialchars($pt['nama_pegawai'] ?: $pt['nama_eksternal']);?> dari daftar tugas?">
                          <i class="ti ti-trash"></i>
                        </button>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- MODAL TAMBAH / EDIT MASTER TUGAS -->
<div class="modal fade" id="modalTugasOperasional" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header border-bottom">
        <h5 class="modal-title fw-bold" id="modalTugasTitle">Tambah Master Tugas</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form action="<?=base_url('operasional/master_tugas/save_tugas');?>" method="POST">
        <input type="hidden" name="tugas_id" id="tk_id">
        <div class="modal-body">
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label fw-bold small">Unit Layanan <span class="text-danger">*</span></label>
              <select class="form-select" name="unit_id" id="tk_unit_id" required>
                <?php foreach ($units as $u): ?>
                  <option value="<?=$u['unit_id'];?>"><?=htmlspecialchars($u['nama_unit']);?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-3">
              <label class="form-label fw-bold small">Target Peran</label>
              <select class="form-select" name="role_target" id="tk_role_target">
                <option value="marbot">Marbot</option>
                <option value="ob">OB Sekolah</option>
                <option value="semua">Semua (Marbot &amp; OB)</option>
              </select>
            </div>
            <div class="col-md-3">
              <label class="form-label fw-bold small">Khusus Pegawai (Opsional)</label>
              <select class="form-select" name="target_pegawai_id" id="tk_target_peg">
                <option value="">-- Tim Unit --</option>
                <?php foreach ($pegawai_all as $pg): ?>
                  <option value="<?=$pg['pegawai_id'];?>"><?=htmlspecialchars($pg['nama_pegawai']);?></option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="col-md-8">
              <label class="form-label fw-bold small">Judul Tugas <span class="text-danger">*</span></label>
              <input type="text" class="form-control" name="judul_tugas" id="tk_judul" required placeholder="Misal: Menyapu &amp; Mengepel Ruang Utama Sholat">
            </div>
            <div class="col-md-2">
              <label class="form-label fw-bold small">Urutan</label>
              <input type="number" class="form-control" name="urutan" id="tk_urutan" value="1" min="1">
            </div>
            <div class="col-md-2">
              <label class="form-label fw-bold small">Status</label>
              <select class="form-select" name="is_active" id="tk_active">
                <option value="y">Aktif</option>
                <option value="n">Nonaktif</option>
              </select>
            </div>

            <div class="col-md-12">
              <label class="form-label fw-bold small">Deskripsi / Panduan Singkat (Opsional)</label>
              <input type="text" class="form-control" name="deskripsi" id="tk_desc" placeholder="Detail standar kebersihan...">
            </div>

            <div class="col-md-3">
              <label class="form-label fw-bold small">Jam Mulai Buka</label>
              <input type="time" class="form-control" name="jam_mulai" id="tk_jm" value="06:00" required>
            </div>
            <div class="col-md-3">
              <label class="form-label fw-bold small">Jam Selesai Batas</label>
              <input type="time" class="form-control" name="jam_selesai" id="tk_js" value="08:00" required>
            </div>
            <div class="col-md-3">
              <label class="form-label fw-bold small">Toleransi (Menit)</label>
              <input type="number" class="form-control" name="toleransi_menit" id="tk_tol" value="10" min="0">
            </div>
            <div class="col-md-3">
              <label class="form-label fw-bold small">Batas Maks Lapor Telat</label>
              <input type="time" class="form-control" name="batas_akhir_telat" id="tk_bt" value="23:59">
            </div>

            <div class="col-md-4">
              <label class="form-label fw-bold small">Perlakuan Lewat Jam Batas</label>
              <select class="form-select" name="kebijakan_lewat_jam" id="tk_lewat">
                <option value="izinkan_telat_acc">Boleh Telat + Alasan &amp; ACC Admin</option>
                <option value="kunci_hangus">Langsung Kunci Hangus (Rp 0)</option>
              </select>
            </div>
            <div class="col-md-4">
              <label class="form-label fw-bold small">Kewajiban Bukti</label>
              <select class="form-select" name="jenis_bukti" id="tk_bukti">
                <option value="wajib_foto">Wajib Foto Kamera Live ke Drive</option>
                <option value="checklist">Checklist (+ Foto Opsional)</option>
              </select>
            </div>
            <div class="col-md-4">
              <label class="form-label fw-bold small">Aturan Kalender Libur</label>
              <select class="form-select" name="ikuti_kalender_libur" id="tk_libur">
                <option value="ikut_unit">Ikuti Setting Unit</option>
                <option value="ikut_libur_sekolah">Ikuti Kalender Libur Sekolah</option>
                <option value="selalu_aktif">Selalu Aktif (Termasuk Tanggal Merah)</option>
              </select>
            </div>

            <div class="col-md-4">
              <label class="form-label fw-bold small">Honor Tepat Jadwal (Rp)</label>
              <input type="number" step="500" class="form-control text-end fw-bold" name="nominal_honor" id="tk_nom" value="0">
            </div>
            <div class="col-md-4">
              <label class="form-label fw-bold small">Honor Jika Telat Di-ACC (Rp)</label>
              <input type="number" step="500" class="form-control text-end" name="nominal_honor_telat" id="tk_nom_telat" value="0">
            </div>
            <div class="col-md-4">
              <label class="form-label fw-bold small">Frekuensi</label>
              <select class="form-select" name="frekuensi" id="tk_frek" onchange="toggleHariTugas()">
                <option value="harian">Harian (Mengikuti Hari Unit)</option>
                <option value="mingguan">Hari Tertentu (Mingguan)</option>
              </select>
            </div>

            <div class="col-12" id="wrapHariTugas" style="display:none;">
              <label class="form-label fw-bold small d-block">Pilih Hari Pelaksanaan</label>
              <?php foreach ($hari_lbls as $hi => $hl): ?>
                <div class="form-check form-check-inline">
                  <input class="form-check-input tk-hari-cb" type="checkbox" name="hari_pelaksanaan[]" value="<?=$hi;?>" id="tk_h_<?=$hi;?>" checked>
                  <label class="form-check-label small" for="tk_h_<?=$hi;?>"><?=$hl;?></label>
                </div>
              <?php endforeach; ?>
            </div>
          </div>
        </div>
        <div class="modal-footer border-top">
          <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-primary">Simpan Tugas</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
function toggleImamEksternal() {
  var isImam = document.getElementById('pPeranSelect').value === 'imam';
  document.getElementById('wrapNamaEksternal').style.display = isImam ? '' : 'none';
}

function toggleHariTugas() {
  var isMingguan = document.getElementById('tk_frek').value === 'mingguan';
  document.getElementById('wrapHariTugas').style.display = isMingguan ? '' : 'none';
}

function openTugasModal(t) {
  var modalEl = document.getElementById('modalTugasOperasional');
  if (modalEl && modalEl.parentNode !== document.body) {
    document.body.appendChild(modalEl);
  }
  document.getElementById('modalTugasTitle').textContent = t ? 'Edit Master Tugas' : 'Tambah Master Tugas Baru';
  document.getElementById('tk_id').value = t ? t.tugas_id : '';
  if (t && t.unit_id) document.getElementById('tk_unit_id').value = t.unit_id;
  document.getElementById('tk_role_target').value = t ? t.role_target : 'marbot';
  document.getElementById('tk_target_peg').value = (t && t.target_pegawai_id) ? t.target_pegawai_id : '';
  document.getElementById('tk_judul').value = t ? t.judul_tugas : '';
  document.getElementById('tk_urutan').value = t ? t.urutan : 1;
  document.getElementById('tk_active').value = t ? t.is_active : 'y';
  document.getElementById('tk_desc').value = t ? (t.deskripsi || '') : '';
  document.getElementById('tk_jm').value = t ? String(t.jam_mulai).substring(0,5) : '06:00';
  document.getElementById('tk_js').value = t ? String(t.jam_selesai).substring(0,5) : '08:00';
  document.getElementById('tk_tol').value = t ? t.toleransi_menit : 10;
  document.getElementById('tk_bt').value = (t && t.batas_akhir_telat) ? String(t.batas_akhir_telat).substring(0,5) : '23:59';
  document.getElementById('tk_lewat').value = t ? t.kebijakan_lewat_jam : 'izinkan_telat_acc';
  document.getElementById('tk_bukti').value = t ? t.jenis_bukti : 'wajib_foto';
  document.getElementById('tk_libur').value = t ? t.ikuti_kalender_libur : 'ikut_unit';
  document.getElementById('tk_nom').value = t ? parseFloat(t.nominal_honor || 0) : 0;
  document.getElementById('tk_nom_telat').value = t ? parseFloat(t.nominal_honor_telat || 0) : 0;
  document.getElementById('tk_frek').value = t ? t.frekuensi : 'harian';

  var hariArr = (t && t.hari_arr) ? t.hari_arr.map(Number) : [1,2,3,4,5,6,7];
  document.querySelectorAll('.tk-hari-cb').forEach(function(cb) {
    cb.checked = hariArr.indexOf(parseInt(cb.value, 10)) !== -1;
  });
  toggleHariTugas();
  new bootstrap.Modal(modalEl).show();
}

document.addEventListener('DOMContentLoaded', function() {
  document.querySelectorAll('.btn-del-op').forEach(function(btn) {
    btn.addEventListener('click', function() {
      if (typeof showConfirmGajiModal === 'function') {
        showConfirmGajiModal(this.dataset.url, this.dataset.title, this.dataset.text);
      } else {
        window.location.href = this.dataset.url;
      }
    });
  });
});
</script>
