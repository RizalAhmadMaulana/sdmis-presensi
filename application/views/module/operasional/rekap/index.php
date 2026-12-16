<div class="container-xxl flex-grow-1 container-p-y">
  <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
    <div>
      <h4 class="fw-bold py-1 mb-1">
        <span class="text-muted fw-light">Tugas Marbot &amp; OB /</span> Rekap &amp; Kinerja Tugas
      </h4>
      <p class="text-muted mb-0 small">
        Akumulasi kepatuhan jam tugas, jumlah laporan ibadah, &amp; honor bersih tugas valid yang otomatis terhubung ke Periode &amp; Hitung Gaji.
      </p>
    </div>
    <div class="d-flex flex-wrap gap-2">
      <a href="<?=base_url('operasional/rekap/export_pdf?tgl_awal=' . urlencode($tgl_awal) . '&tgl_akhir=' . urlencode($tgl_akhir) . '&unit_id=' . urlencode((string)$unit_id));?>" class="btn btn-outline-primary btn-sm">
        <i class="ti ti-file-type-pdf me-1"></i> Unduh PDF
      </a>
      <a href="<?=base_url('operasional/rekap/export_xlsx?tgl_awal=' . urlencode($tgl_awal) . '&tgl_akhir=' . urlencode($tgl_akhir) . '&unit_id=' . urlencode((string)$unit_id));?>" class="btn btn-success btn-sm">
        <i class="ti ti-file-spreadsheet me-1"></i> Unduh Excel
      </a>
    </div>
  </div>

  <?php $this->load->view('module/gaji/toast_and_modal'); ?>

  <div class="card shadow-sm mb-4">
    <div class="card-body py-3">
      <form method="GET" action="<?=base_url('operasional/rekap');?>" class="row g-2 align-items-end">
        <div class="col-md-3 col-sm-6">
          <label class="form-label small fw-bold">Dari Tanggal</label>
          <input type="date" class="form-control form-control-sm" name="tgl_awal" value="<?=htmlspecialchars($tgl_awal);?>">
        </div>
        <div class="col-md-3 col-sm-6">
          <label class="form-label small fw-bold">Sampai Tanggal</label>
          <input type="date" class="form-control form-control-sm" name="tgl_akhir" value="<?=htmlspecialchars($tgl_akhir);?>">
        </div>
        <div class="col-md-4 col-sm-6">
          <label class="form-label small fw-bold">Unit Operasional</label>
          <select class="form-select form-select-sm" name="unit_id">
            <option value="">Semua Unit</option>
            <?php foreach ($units as $u): ?>
              <option value="<?=$u['unit_id'];?>" <?=(int)$unit_id === (int)$u['unit_id'] ? 'selected' : '';?>><?=htmlspecialchars($u['nama_unit']);?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-2 col-sm-6">
          <button type="submit" class="btn btn-primary btn-sm w-100"><i class="ti ti-search me-1"></i> Filter</button>
        </div>
      </form>
    </div>
  </div>

  <div class="card shadow-sm">
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
          <tr>
            <th>No</th>
            <th>Nama Petugas</th>
            <th>Peran / Unit</th>
            <th>Skema Gaji</th>
            <th class="text-end">Tepat Jadwal</th>
            <th class="text-end">Telat</th>
            <th class="text-end">Pending ACC</th>
            <th class="text-end">Ditolak</th>
            <th class="text-end">Ibadah Sah</th>
            <th class="text-end">Total Sah</th>
            <th class="text-end">Honor Operasional</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($rows)): ?>
            <tr><td colspan="11" class="text-center text-muted py-4">Belum ada petugas Marbot/OB terdaftar atau tidak ada aktivitas pada rentang ini.</td></tr>
          <?php endif; ?>
          <?php $grand = 0; foreach ($rows as $i => $r): $grand += (float)$r['total_honor']; ?>
            <tr>
              <td><?=$i + 1;?></td>
              <td>
                <div class="fw-bold text-dark"><?=htmlspecialchars($r['nama_pegawai']);?></div>
                <small class="text-muted">NIP: <?=htmlspecialchars($r['id_pegawai']);?></small>
              </td>
              <td>
                <span class="badge bg-label-primary"><?=strtoupper($r['peran']);?></span>
                <div class="small text-muted"><?=htmlspecialchars($r['nama_unit'] ?: 'Semua Unit');?></div>
              </td>
              <td>
                <span class="badge bg-label-<?=$r['skema_gaji']==='per_pekerjaan'?'success':($r['skema_gaji']==='kombinasi'?'warning':'secondary');?>">
                  <?=strtoupper($r['skema_gaji']);?>
                </span>
              </td>
              <td class="text-end fw-bold text-success"><?=$r['tugas_tepat'];?></td>
              <td class="text-end text-warning"><?=$r['tugas_telat'];?></td>
              <td class="text-end"><?=$r['tugas_menunggu'] > 0 ? '<span class="badge bg-label-warning">'.$r['tugas_menunggu'].'</span>' : '0';?></td>
              <td class="text-end text-danger"><?=$r['tugas_ditolak'];?></td>
              <td class="text-end text-primary fw-bold"><?=$r['ibadah_valid'];?></td>
              <td class="text-end fw-bold"><?=$r['total_valid'];?></td>
              <td class="text-end fw-bold text-success">Rp <?=number_format($r['total_honor'], 0, ',', '.');?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
        <?php if (!empty($rows)): ?>
          <tfoot class="table-light fw-bold">
            <tr>
              <td colspan="10" class="text-end">GRAND TOTAL HONOR DISETUJUI</td>
              <td class="text-end text-success fs-6">Rp <?=number_format($grand, 0, ',', '.');?></td>
            </tr>
          </tfoot>
        <?php endif; ?>
      </table>
    </div>
  </div>
</div>
