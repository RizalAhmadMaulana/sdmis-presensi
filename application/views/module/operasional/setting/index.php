<!-- Content -->
<div class="container-xxl flex-grow-1 container-p-y">
  <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
    <div>
      <h4 class="fw-bold py-1 mb-1">
        <span class="text-muted fw-light">Tugas Marbot &amp; OB /</span> Pengaturan Drive, Unit &amp; Kalender
      </h4>
      <p class="text-muted mb-0 small">
        Konfigurasi penyimpanan bukti foto ke Google Drive (OAuth 2.0), kebijakan kamera live, unit kerja Masjid/Sekolah, serta kalender libur operasional dinamis.
      </p>
    </div>
    <a href="<?=base_url('operasional/master_tugas');?>" class="btn btn-outline-primary btn-sm">
      <i class="ti ti-list-check me-1"></i> Kelola Master Tugas &amp; Jadwal
    </a>
  </div>

  <?php $this->load->view('module/gaji/toast_and_modal'); ?>

  <div class="row g-4">
    <!-- KIRI: KONEKSI GOOGLE DRIVE + KEBIJAKAN PORTAL -->
    <div class="col-lg-6">
      <div class="card shadow-sm mb-4">
        <div class="card-header border-bottom d-flex justify-content-between align-items-center">
          <h5 class="card-title mb-0"><i class="ti ti-brand-google-drive text-success me-2"></i>Koneksi Google Drive (OAuth 2.0)</h5>
          <?php if ($setting['is_connected']): ?>
            <span class="badge bg-label-success"><i class="ti ti-check me-1"></i>Terhubung</span>
          <?php else: ?>
            <span class="badge bg-label-warning"><i class="ti ti-alert-circle me-1"></i>Belum Terhubung</span>
          <?php endif; ?>
        </div>
        <div class="card-body pt-3">
          <?php if ($setting['is_connected']): ?>
            <div class="alert alert-success py-2 px-3 small mb-3">
              <strong>Akun Terhubung:</strong> <?=htmlspecialchars($setting['gdrive_connected_email'] ?: 'Akun Google');?><br>
              <strong>Root Folder:</strong> <?=htmlspecialchars($setting['gdrive_root_folder_name']);?>
              <?php if (!empty($setting['gdrive_root_folder_id'])): ?>
                <span class="font-monospace">(ID: <?=htmlspecialchars($setting['gdrive_root_folder_id']);?>)</span>
              <?php endif; ?>
            </div>
          <?php endif; ?>

          <form action="<?=base_url('operasional/setting/save_gdrive');?>" method="POST">
            <div class="mb-3">
              <label class="form-label fw-bold small">Authorized Redirect URI (Salin ke Google Cloud Console)</label>
              <div class="input-group input-group-sm">
                <input type="text" class="form-control font-monospace bg-light" id="gdRedirectUri" value="<?=htmlspecialchars($setting['redirect_uri']);?>" readonly>
                <button type="button" class="btn btn-outline-secondary" onclick="navigator.clipboard.writeText(document.getElementById('gdRedirectUri').value);">Salin</button>
              </div>
            </div>
            <div class="mb-3">
              <label class="form-label fw-bold small">Google Client ID <span class="text-danger">*</span></label>
              <input type="text" class="form-control" name="gdrive_client_id" value="<?=htmlspecialchars($setting['gdrive_client_id'] ?? '');?>" placeholder="xxxx.apps.googleusercontent.com">
            </div>
            <div class="mb-3">
              <label class="form-label fw-bold small">Google Client Secret</label>
              <input type="password" class="form-control" name="gdrive_client_secret" placeholder="<?=$setting['has_secret'] ? 'Tersimpan terenkripsi (isi hanya jika ingin ganti)' : 'Masukkan Client Secret dari Google Cloud';?>">
            </div>
            <div class="row g-2 mb-3">
              <div class="col-md-6">
                <label class="form-label fw-bold small">Nama Root Folder di Drive</label>
                <input type="text" class="form-control" name="gdrive_root_folder_name" value="<?=htmlspecialchars($setting['gdrive_root_folder_name'] ?? 'Arsip_Tugas_SDMIS');?>">
              </div>
              <div class="col-md-6">
                <label class="form-label fw-bold small">Root Folder ID (Otomatis dibuat)</label>
                <input type="text" class="form-control font-monospace" name="gdrive_root_folder_id" value="<?=htmlspecialchars($setting['gdrive_root_folder_id'] ?? '');?>" placeholder="Kosongkan untuk auto-create">
              </div>
            </div>

            <div class="d-flex flex-wrap gap-2">
              <button type="submit" class="btn btn-primary btn-sm">
                <i class="ti ti-device-floppy me-1"></i> Simpan Kredensial
              </button>
              <a href="<?=base_url('operasional/setting/gdrive_connect');?>" class="btn btn-success btn-sm">
                <i class="ti ti-plug-connected me-1"></i> <?=$setting['is_connected'] ? 'Hubungkan Ulang Google' : 'Hubungkan Akun Google Drive';?>
              </a>
              <?php if ($setting['is_connected']): ?>
                <a href="<?=base_url('operasional/setting/gdrive_test');?>" class="btn btn-outline-info btn-sm">
                  <i class="ti ti-activity me-1"></i> Tes Koneksi Drive
                </a>
                <a href="<?=base_url('operasional/setting/gdrive_disconnect');?>" class="btn btn-outline-danger btn-sm">
                  <i class="ti ti-plug-off me-1"></i> Putuskan
                </a>
              <?php endif; ?>
            </div>
          </form>
        </div>
      </div>

      <!-- PERILAKU KAMERA, WATERMARK & APPROVAL -->
      <div class="card shadow-sm">
        <div class="card-header border-bottom">
          <h5 class="card-title mb-0"><i class="ti ti-camera text-primary me-2"></i>Kebijakan Kamera, Watermark &amp; Approval</h5>
        </div>
        <div class="card-body pt-3">
          <form action="<?=base_url('operasional/setting/save_behavior');?>" method="POST">
            <div class="row g-3">
              <div class="col-md-6">
                <label class="form-label fw-bold small">Persetujuan Laporan Tepat Waktu</label>
                <select class="form-select" name="approval_mode_tepat_waktu">
                  <option value="auto_approve" <?=($setting['approval_mode_tepat_waktu'] ?? '') === 'auto_approve' ? 'selected' : '';?>>Otomatis Disetujui (Admin tetap bisa tolak)</option>
                  <option value="manual_approve" <?=($setting['approval_mode_tepat_waktu'] ?? '') === 'manual_approve' ? 'selected' : '';?>>Semua Wajib Persetujuan Admin</option>
                </select>
                <small class="text-muted">Laporan telat selalu masuk antrean Persetujuan Admin.</small>
              </div>
              <div class="col-md-6">
                <label class="form-label fw-bold small">Batas Akhir Lapor Harian Default</label>
                <input type="time" class="form-control" name="batas_akhir_lapor_harian" value="<?=htmlspecialchars(substr($setting['batas_akhir_lapor_harian'] ?? '23:59:00', 0, 5));?>">
              </div>
              <div class="col-md-6">
                <label class="form-label fw-bold small">Watermark Foto Otomatis</label>
                <select class="form-select" name="watermark_enabled">
                  <option value="y" <?=($setting['watermark_enabled'] ?? 'y') === 'y' ? 'selected' : '';?>>Aktif (Tanggal, Jam WIB, Petugas, Tugas)</option>
                  <option value="n" <?=($setting['watermark_enabled'] ?? '') === 'n' ? 'selected' : '';?>>Nonaktif</option>
                </select>
              </div>
              <div class="col-md-6">
                <label class="form-label fw-bold small">Tampilkan Estimasi Honor di HP Petugas</label>
                <select class="form-select" name="show_honor_di_portal">
                  <option value="y" <?=($setting['show_honor_di_portal'] ?? 'y') === 'y' ? 'selected' : '';?>>Tampilkan</option>
                  <option value="n" <?=($setting['show_honor_di_portal'] ?? '') === 'n' ? 'selected' : '';?>>Sembunyikan</option>
                </select>
              </div>
              <div class="col-md-4">
                <label class="form-label fw-bold small">Lebar Maks Foto (px)</label>
                <input type="number" class="form-control" name="max_image_width" min="480" max="1920" value="<?=(int)($setting['max_image_width'] ?? 1024);?>">
              </div>
              <div class="col-md-4">
                <label class="form-label fw-bold small">Kualitas JPEG (40-95)</label>
                <input type="number" class="form-control" name="jpeg_quality" min="40" max="95" value="<?=(int)($setting['jpeg_quality'] ?? 80);?>">
              </div>
              <div class="col-md-4">
                <label class="form-label fw-bold small">Izinkan + Custom Tugas</label>
                <select class="form-select" name="allow_custom_tugas">
                  <option value="y" <?=($setting['allow_custom_tugas'] ?? 'y') === 'y' ? 'selected' : '';?>>Ya</option>
                  <option value="n" <?=($setting['allow_custom_tugas'] ?? '') === 'n' ? 'selected' : '';?>>Tidak</option>
                </select>
              </div>
            </div>
            <div class="mt-3">
              <button type="submit" class="btn btn-primary btn-sm">
                <i class="ti ti-device-floppy me-1"></i> Simpan Kebijakan Portal
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>

    <!-- KANAN: UNIT LAYANAN & KALENDER LIBUR DINAMIS -->
    <div class="col-lg-6">
      <div class="card shadow-sm mb-4">
        <div class="card-header border-bottom d-flex justify-content-between align-items-center">
          <h5 class="card-title mb-0"><i class="ti ti-building-mosque text-info me-2"></i>Unit Layanan (Masjid &amp; OB Sekolah)</h5>
          <button type="button" class="btn btn-primary btn-sm" onclick="openUnitModal(null)">
            <i class="ti ti-plus me-1"></i> Tambah Unit
          </button>
        </div>
        <div class="table-responsive">
          <table class="table table-hover mb-0">
            <thead class="table-light">
              <tr>
                <th>Unit &amp; Lokasi</th>
                <th>Ibadah 5 Waktu</th>
                <th>Ikut Libur Sekolah</th>
                <th class="text-center">Aksi</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($units as $u): ?>
                <tr>
                  <td>
                    <div class="fw-bold text-dark"><?=htmlspecialchars($u['nama_unit']);?></div>
                    <small class="text-muted"><?=htmlspecialchars($u['keterangan_lokasi'] ?: '-');?> &bull; <span class="font-monospace">/<?=htmlspecialchars($u['folder_drive_slug']);?></span></small>
                  </td>
                  <td>
                    <?=$u['has_ibadah_5_waktu'] === 'y' ? '<span class="badge bg-label-success">Aktif (Marbot)</span>' : '<span class="badge bg-label-secondary">Tidak</span>';?>
                  </td>
                  <td>
                    <?=$u['ikuti_kalender_libur_sdmis'] === 'y' ? '<span class="badge bg-label-info">Ikut Kalender SDMIS</span>' : '<span class="badge bg-label-warning">Independen</span>';?>
                  </td>
                  <td class="text-center">
                    <button type="button" class="btn btn-sm btn-outline-primary"
                      onclick='openUnitModal(<?=htmlspecialchars(json_encode($u), ENT_QUOTES);?>)'>
                      <i class="ti ti-edit"></i>
                    </button>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>

      <!-- KALENDER LIBUR & JAM KHUSUS DINAMIS OPERASIONAL -->
      <div class="card shadow-sm">
        <div class="card-header border-bottom">
          <h5 class="card-title mb-0"><i class="ti ti-calendar-event text-warning me-2"></i>Kalender Libur &amp; Jam Khusus Marbot / OB</h5>
          <small class="text-muted">Pengaturan libur khusus atau perubahan jam operasional per Unit maupun per Pegawai.</small>
        </div>
        <div class="card-body pt-3">
          <form action="<?=base_url('operasional/setting/add_kalender');?>" method="POST" class="border rounded p-3 bg-light mb-3">
            <div class="row g-2">
              <div class="col-md-6">
                <label class="form-label small fw-bold">Tanggal Mulai</label>
                <input type="date" class="form-control form-control-sm" name="tanggal_mulai" required>
              </div>
              <div class="col-md-6">
                <label class="form-label small fw-bold">Tanggal Selesai</label>
                <input type="date" class="form-control form-control-sm" name="tanggal_selesai">
              </div>
              <div class="col-md-4">
                <label class="form-label small fw-bold">Jenis Aturan</label>
                <select class="form-select form-select-sm" name="jenis" id="kalOpJenis" onchange="toggleKalOpHours()">
                  <option value="libur">Libur Operasional</option>
                  <option value="jam_khusus">Jam Tugas Khusus</option>
                </select>
              </div>
              <div class="col-md-4">
                <label class="form-label small fw-bold">Cakupan Unit</label>
                <select class="form-select form-select-sm" name="unit_id">
                  <option value="">Semua Unit</option>
                  <?php foreach ($units as $u): ?>
                    <option value="<?=$u['unit_id'];?>"><?=htmlspecialchars($u['nama_unit']);?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-md-4">
                <label class="form-label small fw-bold">Pegawai Spesifik</label>
                <select class="form-select form-select-sm" name="pegawai_id">
                  <option value="">Semua Petugas Unit</option>
                  <?php foreach ($pegawai as $pg): ?>
                    <option value="<?=$pg['pegawai_id'];?>"><?=htmlspecialchars($pg['nama_pegawai']);?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-md-6 kal-jam-wrap" style="display:none;">
                <label class="form-label small fw-bold">Override Jam Mulai</label>
                <input type="time" class="form-control form-control-sm" name="jam_mulai_override">
              </div>
              <div class="col-md-6 kal-jam-wrap" style="display:none;">
                <label class="form-label small fw-bold">Override Jam Selesai</label>
                <input type="time" class="form-control form-control-sm" name="jam_selesai_override">
              </div>
              <div class="col-12">
                <label class="form-label small fw-bold">Keterangan Agenda <span class="text-danger">*</span></label>
                <div class="input-group input-group-sm">
                  <input type="text" class="form-control" name="keterangan" placeholder="Misal: Libur Idul Fitri / Jadwal Ramadhan OB" required>
                  <button type="submit" class="btn btn-primary">+ Tambah</button>
                </div>
              </div>
            </div>
          </form>

          <div class="table-responsive" style="max-height: 260px;">
            <table class="table table-sm table-hover mb-0">
              <thead class="table-light">
                <tr>
                  <th>Tanggal</th>
                  <th>Aturan &amp; Target</th>
                  <th>Aksi</th>
                </tr>
              </thead>
              <tbody>
                <?php if (empty($kalender)): ?>
                  <tr><td colspan="3" class="text-center text-muted py-3 small">Belum ada agenda kalender operasional khusus.</td></tr>
                <?php endif; ?>
                <?php foreach ($kalender as $k): ?>
                  <tr>
                    <td class="small">
                      <strong><?=date('d/m/Y', strtotime($k['tanggal_mulai']));?></strong>
                      <?php if ($k['tanggal_selesai'] !== $k['tanggal_mulai']): ?>
                        - <?=date('d/m/Y', strtotime($k['tanggal_selesai']));?>
                      <?php endif; ?>
                    </td>
                    <td class="small">
                      <span class="badge <?=$k['jenis'] === 'libur' ? 'bg-label-danger' : 'bg-label-warning';?>"><?=$k['jenis'] === 'libur' ? 'Libur' : 'Jam Khusus';?></span>
                      <?=htmlspecialchars($k['keterangan']);?>
                      <div class="text-muted" style="font-size:11px;">
                        <?=htmlspecialchars($k['nama_unit'] ?: 'Semua Unit');?> &bull; <?=htmlspecialchars($k['nama_pegawai'] ?: 'Semua Petugas');?>
                      </div>
                    </td>
                    <td>
                      <button type="button" class="btn btn-xs btn-outline-danger btn-confirm-delete-op"
                        data-url="<?=base_url('operasional/setting/delete_kalender/' . $k['id']);?>"
                        data-title="Hapus Agenda Kalender?"
                        data-text="Hapus aturan <?=htmlspecialchars($k['keterangan']);?>?">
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

<!-- MODAL TAMBAH / EDIT UNIT OPERASIONAL -->
<div class="modal fade" id="modalUnitOperasional" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header border-bottom">
        <h5 class="modal-title fw-bold" id="modalUnitTitle">Tambah Unit Operasional</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form action="<?=base_url('operasional/setting/save_unit');?>" method="POST">
        <input type="hidden" name="unit_id" id="u_unit_id">
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label fw-bold small">Nama Unit / Lokasi <span class="text-danger">*</span></label>
            <input type="text" class="form-control" name="nama_unit" id="u_nama_unit" required placeholder="Misal: Masjid Al Mahabbah">
          </div>
          <div class="row g-2 mb-3">
            <div class="col-md-6">
              <label class="form-label fw-bold small">Kode Unit</label>
              <input type="text" class="form-control font-monospace" name="kode_unit" id="u_kode_unit" placeholder="MASJID_AL_MAHABBAH">
            </div>
            <div class="col-md-6">
              <label class="form-label fw-bold small">Slug Folder Google Drive</label>
              <input type="text" class="form-control font-monospace" name="folder_drive_slug" id="u_folder_slug" placeholder="Masjid_Al_Mahabbah">
            </div>
          </div>
          <div class="mb-3">
            <label class="form-label fw-bold small">Keterangan Alamat / Wilayah</label>
            <input type="text" class="form-control" name="keterangan_lokasi" id="u_ket_lok" placeholder="Jimus - Polanharjo">
          </div>
          <div class="row g-2 mb-3">
            <div class="col-md-4">
              <label class="form-label fw-bold small">Ibadah 5 Waktu</label>
              <select class="form-select" name="has_ibadah_5_waktu" id="u_ibadah">
                <option value="n">Tidak</option>
                <option value="y">Ya (Masjid)</option>
              </select>
            </div>
            <div class="col-md-4">
              <label class="form-label fw-bold small">Kalender Libur SDMIS</label>
              <select class="form-select" name="ikuti_kalender_libur_sdmis" id="u_libur_sdmis">
                <option value="y">Ikut Libur Sekolah</option>
                <option value="n">Independen</option>
              </select>
            </div>
            <div class="col-md-4">
              <label class="form-label fw-bold small">Status Unit</label>
              <select class="form-select" name="is_active" id="u_is_active">
                <option value="y">Aktif</option>
                <option value="n">Nonaktif</option>
              </select>
            </div>
          </div>
          <div class="mb-1">
            <label class="form-label fw-bold small d-block">Hari Kerja Operasional Rutin</label>
            <?php
              $hari_names = [1=>'Sen', 2=>'Sel', 3=>'Rab', 4=>'Kam', 5=>'Jum', 6=>'Sab', 7=>'Min'];
              foreach ($hari_names as $hn_idx => $hn_lbl):
            ?>
              <div class="form-check form-check-inline">
                <input class="form-check-input u-hari-cb" type="checkbox" name="hari_aktif[]" value="<?=$hn_idx;?>" id="uhari_<?=$hn_idx;?>" checked>
                <label class="form-check-label small" for="uhari_<?=$hn_idx;?>"><?=$hn_lbl;?></label>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
        <div class="modal-footer border-top">
          <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-primary">Simpan Unit</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
function toggleKalOpHours() {
  var isJam = document.getElementById('kalOpJenis').value === 'jam_khusus';
  document.querySelectorAll('.kal-jam-wrap').forEach(function(el) {
    el.style.display = isJam ? '' : 'none';
  });
}

function openUnitModal(u) {
  var modalEl = document.getElementById('modalUnitOperasional');
  if (modalEl && modalEl.parentNode !== document.body) {
    document.body.appendChild(modalEl);
  }
  document.getElementById('modalUnitTitle').textContent = u ? 'Edit Unit Operasional' : 'Tambah Unit Operasional';
  document.getElementById('u_unit_id').value = u ? u.unit_id : '';
  document.getElementById('u_nama_unit').value = u ? u.nama_unit : '';
  document.getElementById('u_kode_unit').value = u ? u.kode_unit : '';
  document.getElementById('u_folder_slug').value = u ? u.folder_drive_slug : '';
  document.getElementById('u_ket_lok').value = u ? (u.keterangan_lokasi || '') : '';
  document.getElementById('u_ibadah').value = u ? u.has_ibadah_5_waktu : 'n';
  document.getElementById('u_libur_sdmis').value = u ? u.ikuti_kalender_libur_sdmis : 'y';
  document.getElementById('u_is_active').value = u ? u.is_active : 'y';

  var activeDays = (u && u.hari_aktif_arr) ? u.hari_aktif_arr.map(Number) : [1,2,3,4,5,6];
  document.querySelectorAll('.u-hari-cb').forEach(function(cb) {
    cb.checked = activeDays.indexOf(parseInt(cb.value, 10)) !== -1;
  });

  new bootstrap.Modal(modalEl).show();
}

document.addEventListener('DOMContentLoaded', function() {
  document.querySelectorAll('.btn-confirm-delete-op').forEach(function(btn) {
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
