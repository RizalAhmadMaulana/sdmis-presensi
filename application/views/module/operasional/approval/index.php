<div class="container-xxl flex-grow-1 container-p-y">
  <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
    <div>
      <h4 class="fw-bold py-1 mb-1">
        <span class="text-muted fw-light">Tugas Marbot &amp; OB /</span> Menunggu Persetujuan Tugas Telat
      </h4>
      <p class="text-muted mb-0 small">
        Antrean laporan tugas/ibadah yang melewati jam batas atau berstatus tinjauan manual. Honor baru masuk ke penggajian setelah Anda klik <strong>Setujui</strong>.
      </p>
    </div>
    <span class="badge bg-label-warning px-3 py-2 fs-6">
      <i class="ti ti-clock-exclamation me-1"></i> <?=(int)$pending_num;?> Antrean Menunggu
    </span>
  </div>

  <?php $this->load->view('module/gaji/toast_and_modal'); ?>

  <div class="card shadow-sm">
    <form action="<?=base_url('operasional/approval/bulk_approve');?>" method="POST">
      <div class="card-header border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div class="d-flex align-items-center gap-2">
          <div class="form-check mb-0">
            <input class="form-check-input" type="checkbox" id="cbSelectAllOp" onclick="document.querySelectorAll('.cb-op-item').forEach(c => c.checked = this.checked)">
            <label class="form-check-label small fw-bold" for="cbSelectAllOp">Pilih Semua</label>
          </div>
          <select name="tarif_mode" class="form-select form-select-sm" style="width:auto;">
            <option value="auto">Tarif Otomatis (Sesuai Setting Telat/Normal)</option>
            <option value="penuh">Berikan Tarif Penuh (100%)</option>
            <option value="telat">Berikan Tarif Telat</option>
          </select>
          <button type="submit" class="btn btn-success btn-sm">
            <i class="ti ti-checks me-1"></i> Setujui Terpilih
          </button>
        </div>
      </div>

      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead class="table-light">
            <tr>
              <th style="width:36px;"></th>
              <th>Tanggal &amp; Jam Lapor</th>
              <th>Petugas &amp; Unit</th>
              <th>Kegiatan / Sholat &amp; Alasan</th>
              <th>Bukti Google Drive</th>
              <th>Estimasi Tarif</th>
              <th class="text-center">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($pending_items)): ?>
              <tr>
                <td colspan="7" class="text-center text-muted py-5">
                  <i class="ti ti-circle-check fs-2 text-success d-block mb-2"></i>
                  Semua laporan tugas &amp; ibadah sudah diperiksa. Tidak ada antrean menunggu persetujuan.
                </td>
              </tr>
            <?php endif; ?>
            <?php foreach ($pending_items as $p): $token = $p['item_type'] . ':' . $p['item_id']; ?>
              <tr>
                <td><input class="form-check-input cb-op-item" type="checkbox" name="items[]" value="<?=htmlspecialchars($token);?>"></td>
                <td class="small">
                  <strong><?=date('d/m/Y', strtotime($p['tanggal']));?></strong>
                  <div class="text-muted"><?=substr($p['waktu_lapor'], 11, 5);?> WIB</div>
                  <?php if ($p['status_waktu'] === 'terlambat'): ?>
                    <span class="badge bg-label-danger">Telat +<?=(int)$p['menit_terlambat'];?> mnt</span>
                  <?php else: ?>
                    <span class="badge bg-label-info">Tinjauan Manual</span>
                  <?php endif; ?>
                </td>
                <td>
                  <div class="fw-bold text-dark"><?=htmlspecialchars($p['nama_pegawai']);?></div>
                  <small class="text-muted"><?=htmlspecialchars($p['nama_unit']);?></small>
                </td>
                <td>
                  <div class="fw-bold">
                    <span class="badge bg-label-<?=$p['item_type']==='ibadah'?'primary':'secondary';?>"><?=strtoupper($p['item_type']);?></span>
                    <?=htmlspecialchars($p['judul']);?>
                  </div>
                  <?php if (!empty($p['alasan_telat'])): ?>
                    <div class="small text-warning mt-1"><strong>Alasan Telat:</strong> "<?=htmlspecialchars($p['alasan_telat']);?>"</div>
                  <?php endif; ?>
                  <?php if (!empty($p['catatan']) && $p['catatan'] !== $p['alasan_telat']): ?>
                    <div class="small text-muted">"<?=htmlspecialchars($p['catatan']);?>"</div>
                  <?php endif; ?>
                </td>
                <td>
                  <?php if (!empty($p['gdrive_web_view_link'])): ?>
                    <a href="<?=htmlspecialchars($p['gdrive_web_view_link']);?>" target="_blank" class="btn btn-xs btn-outline-success">
                      <i class="ti ti-brand-google-drive me-1"></i> Lihat Foto Drive
                    </a>
                  <?php else: ?>
                    <span class="text-muted small">-</span>
                  <?php endif; ?>
                </td>
                <td class="small">
                  <div class="text-success fw-bold">Penuh: Rp <?=number_format((float)($p['nominal_honor'] ?? 0), 0, ',', '.');?></div>
                  <div class="text-warning">Telat: Rp <?=number_format((float)($p['nominal_honor_telat'] ?? 0), 0, ',', '.');?></div>
                </td>
                <td class="text-center">
                  <div class="btn-group btn-group-sm">
                    <a href="<?=base_url('operasional/approval/approve/' . $p['item_type'] . '/' . $p['item_id'] . '/penuh');?>" class="btn btn-success">ACC Penuh</a>
                    <a href="<?=base_url('operasional/approval/approve/' . $p['item_type'] . '/' . $p['item_id'] . '/telat');?>" class="btn btn-warning">ACC Telat</a>
                    <button type="button" class="btn btn-danger" onclick="openRejectAppModal('<?=$p['item_type'];?>', <?=(int)$p['item_id'];?>, '<?=htmlspecialchars($p['judul'], ENT_QUOTES);?>')">Tolak</button>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </form>
  </div>
</div>

<!-- MODAL TOLAK APPROVAL -->
<div class="modal fade" id="modalRejectApproval" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-sm">
    <div class="modal-content">
      <form action="<?=base_url('operasional/approval/reject');?>" method="POST">
        <input type="hidden" name="item_type" id="app_rej_type">
        <input type="hidden" name="item_id" id="app_rej_id">
        <div class="modal-header border-bottom">
          <h6 class="modal-title fw-bold text-danger">Tolak Laporan Tugas</h6>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <p class="small mb-2" id="app_rej_title"></p>
          <label class="form-label small fw-bold">Alasan Penolakan</label>
          <textarea class="form-control" name="alasan_tolak" rows="2" required placeholder="Alasan penolakan..."></textarea>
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
  var el = document.getElementById('modalRejectApproval');
  if (el && el.parentNode !== document.body) document.body.appendChild(el);
});
function openRejectAppModal(type, id, title) {
  document.getElementById('app_rej_type').value = type;
  document.getElementById('app_rej_id').value = id;
  document.getElementById('app_rej_title').textContent = title;
  new bootstrap.Modal(document.getElementById('modalRejectApproval')).show();
}
</script>
