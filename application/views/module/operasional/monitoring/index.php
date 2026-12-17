<div class="container-xxl flex-grow-1 container-p-y">
  <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
    <div>
      <h4 class="fw-bold py-1 mb-1">
        <span class="text-muted fw-light">Tugas Marbot &amp; OB /</span> Monitoring Harian
      </h4>
      <p class="text-muted mb-0 small">
        Pantau real-time kepatuhan jam tugas, foto bukti di Google Drive, laporan Ibadah 5 Waktu, serta validasi laporan terlambat.
      </p>
    </div>
    <div class="d-flex flex-wrap gap-2">
      <button type="button" class="btn btn-outline-success btn-sm" data-bs-toggle="modal" data-bs-target="#modalCopyRekapHarian">
        <i class="ti ti-copy me-1"></i> Salin Rekap Teks
      </button>
      <a href="<?=base_url('operasional/monitoring/export_pdf?tanggal=' . urlencode($tanggal) . '&unit_id=' . urlencode((string)$unit_id));?>" class="btn btn-outline-primary btn-sm">
        <i class="ti ti-file-download me-1"></i> Unduh PDF Harian
      </a>
      <a href="<?=base_url('operasional/approval');?>" class="btn btn-warning btn-sm">
        <i class="ti ti-clock-exclamation me-1"></i> Antrean ACC (<?=(int)$mon['summary']['pending_acc'];?>)
      </a>
    </div>
  </div>

  <?php $this->load->view('module/gaji/toast_and_modal'); ?>

  <!-- FILTER BAR -->
  <div class="card shadow-sm mb-4">
    <div class="card-body py-3">
      <form method="GET" action="<?=base_url('operasional/monitoring');?>" class="row g-2 align-items-end">
        <div class="col-md-3 col-sm-6">
          <label class="form-label small fw-bold">Tanggal Pemantauan</label>
          <input type="date" class="form-control form-control-sm" name="tanggal" value="<?=htmlspecialchars($tanggal);?>">
        </div>
        <div class="col-md-4 col-sm-6">
          <label class="form-label small fw-bold">Filter Unit Operasional</label>
          <select class="form-select form-select-sm" name="unit_id">
            <option value="">Semua Unit (Masjid &amp; Sekolah)</option>
            <?php foreach ($units as $u): ?>
              <option value="<?=$u['unit_id'];?>" <?=(int)$unit_id === (int)$u['unit_id'] ? 'selected' : '';?>><?=htmlspecialchars($u['nama_unit']);?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-2">
          <button type="submit" class="btn btn-primary btn-sm w-100"><i class="ti ti-filter me-1"></i> Tampilkan</button>
        </div>
      </form>
    </div>
  </div>

  <!-- SUMMARY KPI -->
  <div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
      <div class="card h-100 border-start border-success border-4 shadow-sm">
        <div class="card-body py-3">
          <span class="text-muted small fw-semibold">Tugas Kebersihan Selesai</span>
          <h3 class="mb-0 text-success fw-bold"><?=(int)$mon['summary']['tugas_done'];?> / <?=(int)$mon['summary']['tugas_total'];?></h3>
        </div>
      </div>
    </div>
    <div class="col-sm-6 col-xl-3">
      <div class="card h-100 border-start border-primary border-4 shadow-sm">
        <div class="card-body py-3">
          <span class="text-muted small fw-semibold">Ibadah 5 Waktu Masjid</span>
          <h3 class="mb-0 text-primary fw-bold"><?=(int)$mon['summary']['ibadah_done'];?> / <?=(int)$mon['summary']['ibadah_total'];?></h3>
        </div>
      </div>
    </div>
    <div class="col-sm-6 col-xl-3">
      <div class="card h-100 border-start border-warning border-4 shadow-sm">
        <div class="card-body py-3">
          <span class="text-muted small fw-semibold">Menunggu Persetujuan Admin</span>
          <h3 class="mb-0 text-warning fw-bold"><?=(int)$mon['summary']['pending_acc'];?></h3>
        </div>
      </div>
    </div>
    <div class="col-sm-6 col-xl-3">
      <div class="card h-100 border-start border-danger border-4 shadow-sm">
        <div class="card-body py-3">
          <span class="text-muted small fw-semibold">Laporan Terlambat</span>
          <h3 class="mb-0 text-danger fw-bold"><?=(int)$mon['summary']['telat_count'];?></h3>
        </div>
      </div>
    </div>
  </div>

  <?php foreach ($mon['units'] as $ub): $u = $ub['unit']; ?>
    <div class="card shadow-sm mb-4">
      <div class="card-header border-bottom bg-light d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
          <h5 class="mb-0 fw-bold text-dark"><i class="ti ti-building me-1 text-success"></i> <?=htmlspecialchars($u['nama_unit']);?></h5>
          <small class="text-muted"><?=htmlspecialchars($u['keterangan_lokasi'] ?: '-');?></small>
        </div>
        <?php if (!empty($ub['day_status']['is_libur'])): ?>
          <span class="badge bg-label-info"><i class="ti ti-calendar-off me-1"></i> Hari Libur Unit: <?=htmlspecialchars($ub['day_status']['reason']);?></span>
        <?php else: ?>
          <span class="badge bg-label-success"><i class="ti ti-check me-1"></i> Hari Kerja Operasional</span>
        <?php endif; ?>
      </div>

      <div class="card-body p-0">
        <?php if (!empty($ub['ibadah'])): ?>
          <div class="px-3 py-2 bg-label-success fw-bold small border-bottom">
            <i class="ti ti-building-mosque me-1"></i> IBADAH 5 WAKTU (ADZAN, IMAM &amp; FOTO DRIVE)
          </div>
          <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
              <thead class="table-light">
                <tr>
                  <th>Waktu &amp; Jam</th>
                  <th>Petugas Adzan &amp; Imam</th>
                  <th>Bukti Foto Drive</th>
                  <th>Status &amp; Honor</th>
                  <th class="text-center">Validasi</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($ub['ibadah'] as $ib): $jd = $ib['jadwal']; $lg = $ib['log']; ?>
                  <tr>
                    <td>
                      <strong class="text-dark"><?=ucfirst($jd['waktu_sholat']);?></strong>
                      <div class="small font-monospace text-muted"><?=substr($jd['jam_mulai'], 0, 5);?> - <?=substr($jd['jam_selesai'], 0, 5);?> WIB</div>
                    </td>
                    <td>
                      <?php if ($lg): ?>
                        <div>Adzan: <strong><?=htmlspecialchars($lg['nama_adzan_snapshot']);?></strong></div>
                        <div class="small text-muted">Imam: <?=htmlspecialchars($lg['nama_imam'] ?: '-');?> &bull; <?=substr($lg['waktu_lapor'], 11, 5);?> WIB</div>
                        <?php if (!empty($lg['alasan_telat'])): ?>
                          <div class="small text-warning">Alasan Telat: "<?=htmlspecialchars($lg['alasan_telat']);?>"</div>
                        <?php endif; ?>
                        <?php if (!empty($lg['catatan']) && $lg['catatan'] !== $lg['alasan_telat']): ?>
                          <div class="small text-muted">"<?=htmlspecialchars($lg['catatan']);?>"</div>
                        <?php endif; ?>
                      <?php else: ?>
                        <span class="text-muted small">Belum ada laporan</span>
                      <?php endif; ?>
                    </td>
                    <td>
                      <?php if ($lg && !empty($lg['gdrive_web_view_link'])): ?>
                        <a href="<?=htmlspecialchars($lg['gdrive_web_view_link']);?>" target="_blank" class="btn btn-xs btn-outline-success">
                          <i class="ti ti-brand-google-drive me-1"></i> Lihat Foto Drive
                        </a>
                      <?php else: ?>
                        <span class="text-muted small">-</span>
                      <?php endif; ?>
                    </td>
                    <td>
                      <?php if ($lg): ?>
                        <?php if ($lg['status_approval'] === 'disetujui'): ?>
                          <span class="badge bg-label-success">Disetujui</span>
                        <?php elseif ($lg['status_approval'] === 'menunggu'): ?>
                          <span class="badge bg-label-warning">Menunggu ACC (+<?=(int)$lg['menit_terlambat'];?> mnt)</span>
                        <?php else: ?>
                          <span class="badge bg-label-danger">Ditolak</span>
                        <?php endif; ?>
                        <div class="small fw-bold mt-1">Rp <?=number_format($lg['nominal_honor_snapshot'], 0, ',', '.');?></div>
                      <?php else: ?>
                        <span class="badge bg-label-secondary"><?=$ib['window']['label'];?></span>
                      <?php endif; ?>
                    </td>
                    <td class="text-center">
                      <?php if ($lg): ?>
                        <div class="btn-group btn-group-sm">
                          <a href="<?=base_url('operasional/monitoring/approve/ibadah/' . $lg['ibadah_id'] . '/penuh?tanggal=' . urlencode($tanggal));?>" class="btn btn-outline-success" title="Setujui Tarif Penuh">ACC Penuh</a>
                          <?php if ($lg['status_waktu'] === 'terlambat'): ?>
                            <a href="<?=base_url('operasional/monitoring/approve/ibadah/' . $lg['ibadah_id'] . '/telat?tanggal=' . urlencode($tanggal));?>" class="btn btn-outline-warning" title="Setujui Tarif Telat">ACC Telat</a>
                          <?php endif; ?>
                          <button type="button" class="btn btn-outline-danger" onclick="openRejectOpModal('ibadah', <?=(int)$lg['ibadah_id'];?>, '<?=htmlspecialchars(ucfirst($jd['waktu_sholat']), ENT_QUOTES);?>')">Tolak</button>
                        </div>
                      <?php endif; ?>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>

        <div class="px-3 py-2 bg-label-primary fw-bold small border-bottom border-top">
          <i class="ti ti-broom me-1"></i> DAFTAR TUGAS KEBERSIHAN &amp; OPERASIONAL
        </div>
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th>Jam Target &amp; Tugas</th>
                <th>Pelaksana &amp; Catatan</th>
                <th>Foto Google Drive</th>
                <th>Status &amp; Honor</th>
                <th class="text-center">Validasi</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($ub['tugas'] as $tk): $m = $tk['master']; $logs_t = !empty($tk['logs']) ? $tk['logs'] : [null]; ?>
                <?php foreach ($logs_t as $l_idx => $lg): ?>
                <tr>
                  <td>
                    <div class="fw-bold text-dark"><?=htmlspecialchars($m['judul_tugas']);?></div>
                    <?php if (($m['pakai_jam_tugas'] ?? 'y') === 'n'): ?>
                      <span class="badge bg-label-info" style="font-size:10px;">Fleksibel Sepanjang Hari</span>
                    <?php else: ?>
                      <small class="font-monospace text-muted"><?=substr($m['jam_mulai'], 0, 5);?> - <?=substr($m['jam_selesai'], 0, 5);?> WIB</small>
                    <?php endif; ?>
                    <?php if (!empty($m['target_pegawai_names'])): ?>
                      <div class="small text-primary mt-1"><i class="ti ti-user"></i> <?=htmlspecialchars(implode(', ', $m['target_pegawai_names']));?></div>
                    <?php endif; ?>
                    <?php if ($l_idx > 0): ?>
                      <div class="small text-muted">(Laporan tambahan #<?=$l_idx + 1;?>)</div>
                    <?php endif; ?>
                  </td>
                  <td>
                    <?php if ($lg): ?>
                      <div class="fw-bold"><?=htmlspecialchars($lg['nama_pelaksana']);?> <small class="text-muted">(<?=substr($lg['waktu_selesai'], 11, 5);?> WIB)</small></div>
                      <?php if (!empty($lg['alasan_telat'])): ?>
                        <div class="small text-warning">Alasan Telat: "<?=htmlspecialchars($lg['alasan_telat']);?>"</div>
                      <?php endif; ?>
                      <?php if (!empty($lg['catatan']) && $lg['catatan'] !== $lg['alasan_telat']): ?>
                        <div class="small text-muted">"<?=htmlspecialchars($lg['catatan']);?>"</div>
                      <?php endif; ?>
                    <?php elseif (!empty($tk['day_policy']['is_libur'])): ?>
                      <span class="badge bg-label-info"><?=htmlspecialchars($tk['day_policy']['reason']);?></span>
                    <?php else: ?>
                      <span class="text-muted small">Belum dilaporkan</span>
                    <?php endif; ?>
                  </td>
                  <td>
                    <?php if ($lg && !empty($lg['gdrive_web_view_link'])): ?>
                      <a href="<?=htmlspecialchars($lg['gdrive_web_view_link']);?>" target="_blank" class="btn btn-xs btn-outline-success">
                        <i class="ti ti-brand-google-drive me-1"></i> Lihat Foto Drive
                      </a>
                    <?php else: ?>
                      <span class="text-muted small">-</span>
                    <?php endif; ?>
                  </td>
                  <td>
                    <?php if ($lg): ?>
                      <?php if ($lg['status_approval'] === 'disetujui'): ?>
                        <span class="badge bg-label-success">Disetujui</span>
                      <?php elseif ($lg['status_approval'] === 'menunggu'): ?>
                        <span class="badge bg-label-warning">Menunggu ACC (+<?=(int)$lg['menit_terlambat'];?> mnt)</span>
                      <?php else: ?>
                        <span class="badge bg-label-danger">Ditolak</span>
                      <?php endif; ?>
                      <div class="small fw-bold mt-1">Rp <?=number_format($lg['nominal_honor_snapshot'], 0, ',', '.');?></div>
                    <?php else: ?>
                      <span class="badge bg-label-secondary"><?=$tk['window']['label'];?></span>
                    <?php endif; ?>
                  </td>
                  <td class="text-center">
                    <?php if ($lg): ?>
                      <div class="btn-group btn-group-sm">
                        <a href="<?=base_url('operasional/monitoring/approve/tugas/' . $lg['log_id'] . '/penuh?tanggal=' . urlencode($tanggal));?>" class="btn btn-outline-success">ACC Penuh</a>
                        <?php if ($lg['status_waktu'] === 'terlambat'): ?>
                          <a href="<?=base_url('operasional/monitoring/approve/tugas/' . $lg['log_id'] . '/telat?tanggal=' . urlencode($tanggal));?>" class="btn btn-outline-warning">ACC Telat</a>
                        <?php endif; ?>
                        <button type="button" class="btn btn-outline-danger" onclick="openRejectOpModal('tugas', <?=(int)$lg['log_id'];?>, '<?=htmlspecialchars($m['judul_tugas'], ENT_QUOTES);?>')">Tolak</button>
                      </div>
                    <?php endif; ?>
                  </td>
                </tr>
                <?php endforeach; ?>
              <?php endforeach; ?>

              <?php foreach ($ub['custom_logs'] as $cl): ?>
                <tr class="table-warning">
                  <td><span class="badge bg-label-dark">Tambahan</span> <strong><?=htmlspecialchars($cl['judul_tugas_snapshot']);?></strong></td>
                  <td><?=htmlspecialchars($cl['nama_pelaksana']);?> (<?=substr($cl['waktu_selesai'], 11, 5);?> WIB)<br><small class="text-muted"><?=htmlspecialchars($cl['catatan'] ?? '');?></small></td>
                  <td><?php if (!empty($cl['gdrive_web_view_link'])): ?><a href="<?=htmlspecialchars($cl['gdrive_web_view_link']);?>" target="_blank" class="btn btn-xs btn-outline-success">Lihat Foto Drive</a><?php endif; ?></td>
                  <td><span class="badge bg-label-<?=$cl['status_approval']==='disetujui'?'success':($cl['status_approval']==='ditolak'?'danger':'warning');?>"><?=ucfirst($cl['status_approval']);?></span></td>
                  <td class="text-center">
                    <div class="btn-group btn-group-sm">
                      <a href="<?=base_url('operasional/monitoring/approve/tugas/' . $cl['log_id'] . '/penuh?tanggal=' . urlencode($tanggal));?>" class="btn btn-outline-success">ACC</a>
                      <button type="button" class="btn btn-outline-danger" onclick="openRejectOpModal('tugas', <?=(int)$cl['log_id'];?>, '<?=htmlspecialchars($cl['judul_tugas_snapshot'], ENT_QUOTES);?>')">Tolak</button>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<!-- MODAL SALIN REKAP HARIAN (TANPA WA GATEWAY) -->
<div class="modal fade" id="modalCopyRekapHarian" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header border-bottom">
        <h5 class="modal-title fw-bold">Salin Teks Rekap Operasional Harian</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <textarea id="opAdminCopyArea" class="form-control font-monospace small" rows="12" readonly><?=htmlspecialchars($copy_text);?></textarea>
      </div>
      <div class="modal-footer border-top">
        <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Tutup</button>
        <button type="button" class="btn btn-success" onclick="navigator.clipboard.writeText(document.getElementById('opAdminCopyArea').value);"><i class="ti ti-copy me-1"></i> Salin Teks</button>
      </div>
    </div>
  </div>
</div>

<!-- MODAL TOLAK LAPORAN -->
<div class="modal fade" id="modalRejectOp" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-sm">
    <div class="modal-content">
      <form action="<?=base_url('operasional/monitoring/reject');?>" method="POST">
        <input type="hidden" name="item_type" id="rej_type">
        <input type="hidden" name="item_id" id="rej_id">
        <input type="hidden" name="tanggal" value="<?=htmlspecialchars($tanggal);?>">
        <div class="modal-header border-bottom">
          <h6 class="modal-title fw-bold text-danger">Tolak Laporan Tugas</h6>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <p class="small mb-2" id="rej_title"></p>
          <label class="form-label small fw-bold">Alasan Penolakan</label>
          <textarea class="form-control" name="alasan_tolak" rows="2" required placeholder="Misal: Foto gelap / bukan area kerja"></textarea>
        </div>
        <div class="modal-footer border-top">
          <button type="button" class="btn btn-label-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-danger btn-sm">Tolak (Honor Rp 0)</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
  ['modalCopyRekapHarian', 'modalRejectOp'].forEach(function(id) {
    var el = document.getElementById(id);
    if (el && el.parentNode !== document.body) document.body.appendChild(el);
  });
});

function openRejectOpModal(type, id, title) {
  document.getElementById('rej_type').value = type;
  document.getElementById('rej_id').value = id;
  document.getElementById('rej_title').textContent = title;
  new bootstrap.Modal(document.getElementById('modalRejectOp')).show();
}
</script>
