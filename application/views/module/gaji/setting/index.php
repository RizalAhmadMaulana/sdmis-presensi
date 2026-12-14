<!-- Content -->
<div class="container-xxl flex-grow-1 container-p-y">

  <!-- Header & Breadcrumbs -->
  <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
      <h4 class="fw-bold py-1 mb-1">
        <span class="text-muted fw-light">Penggajian /</span> Pengaturan Aturan & Tarif
      </h4>
      <p class="text-muted mb-0 small">
        Konfigurasi parameter jam kerja, formula bonus 2-tier, sanksi alfa/telat dinamis, tarif tunjangan, serta kalender tanggal merah & jadwal khusus presensi.
      </p>
    </div>
  </div>

  <!-- Flash Toast & Modal Konfirmasi -->
  <?php $this->load->view('module/gaji/toast_and_modal'); ?>

  <div class="row">
    <!-- KOLOM KIRI: FORM PENGATURAN GLOBAL -->
    <div class="col-xl-7 col-lg-7 col-12 mb-4">
      <form action="<?=base_url('gaji/setting/update_setting');?>" method="POST">
        
        <!-- CARD 1: FORMULA BONUS & SANKSI PRESENSI DINAMIS -->
        <div class="card mb-4 border-top border-primary border-3">
          <div class="card-header pb-2 d-flex justify-content-between align-items-center">
            <h5 class="card-title mb-0 d-flex align-items-center text-primary">
              <i class="ti ti-clock-check me-2 fs-4"></i> Aturan Presensi 2-Tier, Bonus & Sanksi Dinamis
            </h5>
          </div>
          <div class="card-body">
            <div class="alert alert-info py-2 px-3 mb-3 small d-flex align-items-center">
              <i class="ti ti-info-circle me-2 fs-5 flex-shrink-0"></i>
              <div>
                <strong>Formula Apresiasi Bertingkat:</strong> Guru yang hadir sebelum jam Super Early berhak memperoleh <b>Tier 1</b> + <b>Tier 2</b> sesuai batas pelanggaran bulanan dan kebijakan sanksi di bawah ini.
              </div>
            </div>

            <div class="row g-3">
              <!-- Tier 1 Jam Acuan -->
              <div class="col-md-6 col-12">
                <label class="form-label fw-bold" for="jam_masuk_standar">
                  <i class="ti ti-clock me-1 text-primary"></i> Jam Masuk Acuan Standar (Tier 1)
                </label>
                <div class="input-group">
                  <span class="input-group-text"><i class="ti ti-alarm"></i></span>
                  <input type="text" class="form-control" id="jam_masuk_standar" name="jam_masuk_standar" 
                         value="<?=htmlspecialchars(isset($setting['jam_masuk_standar']) ? substr($setting['jam_masuk_standar'], 0, 5) : '06:45');?>" 
                         placeholder="06:45" required>
                  <span class="input-group-text">WIB</span>
                </div>
                <div class="form-text small">Standar kedatangan reguler (mis. 06.45 WIB).</div>
              </div>

              <!-- Toleransi Keterlambatan -->
              <div class="col-md-6 col-12">
                <label class="form-label fw-bold" for="toleransi_menit">
                  <i class="ti ti-hourglass-low me-1 text-warning"></i> Toleransi Keterlambatan
                </label>
                <div class="input-group">
                  <input type="number" min="0" max="60" class="form-control" id="toleransi_menit" name="toleransi_menit" 
                         value="<?=htmlspecialchars(isset($setting['toleransi_menit']) ? $setting['toleransi_menit'] : 3);?>" required>
                  <span class="input-group-text">Menit</span>
                </div>
                <div class="form-text small">Dispensasi standar di luar jadwal khusus.</div>
              </div>

              <!-- Tier 2 Jam Acuan Super Early -->
              <div class="col-md-6 col-12">
                <label class="form-label fw-bold" for="jam_masuk_super_early">
                  <i class="ti ti-sun me-1 text-warning"></i> Jam Hadir Pagi Super Early (Tier 2)
                </label>
                <div class="input-group">
                  <span class="input-group-text"><i class="ti ti-brightness-up"></i></span>
                  <input type="text" class="form-control" id="jam_masuk_super_early" name="jam_masuk_super_early" 
                         value="<?=htmlspecialchars(isset($setting['jam_masuk_super_early']) ? substr($setting['jam_masuk_super_early'], 0, 5) : '06:30');?>" 
                         placeholder="06:30" required>
                  <span class="input-group-text">WIB</span>
                </div>
                <div class="form-text small">Acuan reguler hadir pagi (mis. 06.30 WIB).</div>
              </div>

              <!-- Batas Maksimal Pelanggaran -->
              <div class="col-md-6 col-12">
                <label class="form-label fw-bold" for="max_toleransi_telat">
                  <i class="ti ti-alert-triangle me-1 text-danger"></i> Batas Maksimal Pelanggaran / Bulan
                </label>
                <div class="input-group">
                  <input type="number" min="0" max="31" class="form-control" id="max_toleransi_telat" name="max_toleransi_telat" 
                         value="<?=htmlspecialchars(isset($setting['max_toleransi_telat']) ? $setting['max_toleransi_telat'] : 3);?>" required>
                  <span class="input-group-text">Kali</span>
                </div>
                <div class="form-text small">Batas dispensasi telat/pulang cepat per bulan.</div>
              </div>

              <!-- Nominal Bonus Tier 1 -->
              <div class="col-md-6 col-12">
                <label class="form-label fw-bold" for="nominal_bonus_tier1">
                  <i class="ti ti-coin me-1 text-success"></i> Nominal Bonus Tier 1 (Tepat Waktu)
                </label>
                <div class="input-group">
                  <span class="input-group-text">Rp</span>
                  <input type="number" step="1000" min="0" class="form-control text-end fw-bold" id="nominal_bonus_tier1" name="nominal_bonus_tier1" 
                         value="<?=(int)(isset($setting['nominal_bonus_tier1']) ? $setting['nominal_bonus_tier1'] : 50000);?>" required>
                </div>
              </div>

              <!-- Nominal Bonus Tier 2 -->
              <div class="col-md-6 col-12">
                <label class="form-label fw-bold" for="nominal_bonus_tier2">
                  <i class="ti ti-award me-1 text-success"></i> Nominal Bonus Tier 2 (Super Early)
                </label>
                <div class="input-group">
                  <span class="input-group-text">Rp</span>
                  <input type="number" step="1000" min="0" class="form-control text-end fw-bold" id="nominal_bonus_tier2" name="nominal_bonus_tier2" 
                         value="<?=(int)(isset($setting['nominal_bonus_tier2']) ? $setting['nominal_bonus_tier2'] : 50000);?>" required>
                </div>
              </div>
            </div>

            <hr class="my-4">

            <h6 class="fw-bold text-danger mb-3 d-flex align-items-center">
              <i class="ti ti-gavel me-2"></i> Sanksi Kedisiplinan Dinamis (Alfa / Bolos & Keterlambatan)
            </h6>
            <div class="row g-3">
              <!-- Kebijakan Alfa terhadap Bonus -->
              <div class="col-md-7 col-12">
                <label class="form-label fw-bold" for="alfa_kebijakan">
                  Dampak Bolos (Alfa Tanpa Izin) ke Bonus Presensi
                </label>
                <select class="form-select" id="alfa_kebijakan" name="alfa_kebijakan">
                  <?php $ak = isset($setting['alfa_kebijakan']) ? $setting['alfa_kebijakan'] : 'gugur_semua'; ?>
                  <option value="gugur_semua" <?=$ak === 'gugur_semua' ? 'selected' : '';?>>Otomatis Gugurkan Bonus Tier 1 & Tier 2 (Jika Alfa >= 1 hari)</option>
                  <option value="hitung_pelanggaran" <?=$ak === 'hitung_pelanggaran' ? 'selected' : '';?>>Hitung 1 Alfa = +1 Pelanggaran (Ikut Batas Maksimal)</option>
                  <option value="abaikan_bonus" <?=$ak === 'abaikan_bonus' ? 'selected' : '';?>>Tidak Pengaruhi Bonus (Hanya Potongan Nominal/Uang Makan)</option>
                </select>
                <div class="form-text small">Hanya mengecek hari wajib masuk di luar Tanggal Merah & Izin Resmi.</div>
              </div>

              <!-- Potongan Alfa Harian -->
              <div class="col-md-5 col-12">
                <label class="form-label fw-bold" for="potongan_alfa_harian">
                  Potongan Gaji per Hari Alfa
                </label>
                <div class="input-group">
                  <span class="input-group-text">Rp</span>
                  <input type="number" step="1000" min="0" class="form-control text-end fw-bold" id="potongan_alfa_harian" name="potongan_alfa_harian"
                         value="<?=(int)(isset($setting['potongan_alfa_harian']) ? $setting['potongan_alfa_harian'] : 0);?>" required>
                  <span class="input-group-text">/ Hari</span>
                </div>
                <div class="form-text small">Isi <b>0</b> jika tidak ada pemotongan gaji pokok.</div>
              </div>

              <!-- Kebijakan Telat terhadap Bonus -->
              <div class="col-md-4 col-12">
                <label class="form-label fw-bold" for="telat_kebijakan">
                  Dampak Telat > Batas ke Bonus
                </label>
                <select class="form-select" id="telat_kebijakan" name="telat_kebijakan">
                  <?php $tk = isset($setting['telat_kebijakan']) ? $setting['telat_kebijakan'] : 'gugur_bonus'; ?>
                  <option value="gugur_bonus" <?=$tk === 'gugur_bonus' ? 'selected' : '';?>>Gugurkan Bonus Presensi</option>
                  <option value="abaikan_bonus" <?=$tk === 'abaikan_bonus' ? 'selected' : '';?>>Jangan Gugurkan Bonus</option>
                </select>
              </div>

              <!-- Mode Potongan Telat -->
              <div class="col-md-4 col-12">
                <label class="form-label fw-bold" for="mode_potongan_telat">
                  Aturan Denda Telat / Pulang Cepat
                </label>
                <select class="form-select" id="mode_potongan_telat" name="mode_potongan_telat">
                  <?php $mpt = isset($setting['mode_potongan_telat']) ? $setting['mode_potongan_telat'] : 'melebihi_batas'; ?>
                  <option value="melebihi_batas" <?=$mpt === 'melebihi_batas' ? 'selected' : '';?>>Denda Jika Melewati Batas</option>
                  <option value="semua_kejadian" <?=$mpt === 'semua_kejadian' ? 'selected' : '';?>>Denda Setiap Kejadian</option>
                </select>
              </div>

              <!-- Nominal Potongan Telat -->
              <div class="col-md-4 col-12">
                <label class="form-label fw-bold" for="potongan_telat_nominal">
                  Denda per Kejadian Telat
                </label>
                <div class="input-group">
                  <span class="input-group-text">Rp</span>
                  <input type="number" step="500" min="0" class="form-control text-end fw-bold" id="potongan_telat_nominal" name="potongan_telat_nominal"
                         value="<?=(int)(isset($setting['potongan_telat_nominal']) ? $setting['potongan_telat_nominal'] : 0);?>" required>
                  <span class="input-group-text">/ Kali</span>
                </div>
                <div class="form-text small">Isi <b>0</b> jika tanpa denda rupiah.</div>
              </div>
            </div>
          </div>
        </div>

        <!-- CARD 2: TARIF UANG MAKAN & MASA KERJA -->
        <div class="card mb-4 border-top border-info border-3">
          <div class="card-header pb-2 d-flex justify-content-between align-items-center">
            <h5 class="card-title mb-0 d-flex align-items-center text-info">
              <i class="ti ti-meat me-2 fs-4"></i> Tarif Uang Makan, Masa Kerja & Tunjangan Jabatan
            </h5>
          </div>
          <div class="card-body">
            <div class="row g-3">
              <!-- Uang Makan Guru Lama -->
              <div class="col-md-6 col-12">
                <label class="form-label fw-bold" for="tarif_makan_lama">
                  <i class="ti ti-user-check me-1 text-primary"></i> Uang Makan Guru Lama (&gt; 3 Tahun)
                </label>
                <div class="input-group">
                  <span class="input-group-text">Rp</span>
                  <input type="number" step="500" class="form-control text-end fw-bold" id="tarif_makan_lama" name="tarif_makan_lama" 
                         value="<?=(int)(isset($setting['tarif_makan_lama']) ? $setting['tarif_makan_lama'] : 5000);?>" required>
                  <span class="input-group-text">/ Hadir</span>
                </div>
                <div class="form-text small">Dikalikan akumulasi hadir fisik guru bermasa kerja &gt; 3 thn.</div>
              </div>

              <!-- Uang Makan Guru Baru -->
              <div class="col-md-6 col-12">
                <label class="form-label fw-bold" for="tarif_makan_baru">
                  <i class="ti ti-user-plus me-1 text-info"></i> Uang Makan Guru Baru (&le; 3 Tahun)
                </label>
                <div class="input-group">
                  <span class="input-group-text">Rp</span>
                  <input type="number" step="500" class="form-control text-end fw-bold" id="tarif_makan_baru" name="tarif_makan_baru" 
                         value="<?=(int)(isset($setting['tarif_makan_baru']) ? $setting['tarif_makan_baru'] : 2500);?>" required>
                  <span class="input-group-text">/ Hadir</span>
                </div>
                <div class="form-text small">Dikalikan akumulasi hadir fisik guru bermasa kerja &le; 3 thn.</div>
              </div>

              <!-- Tarif Masa Kerja GTY -->
              <div class="col-md-6 col-12">
                <label class="form-label fw-bold" for="tarif_masa_kerja_tahunan">
                  <i class="ti ti-calendar-time me-1 text-success"></i> Tunjangan Masa Kerja GTY (Per Tahun)
                </label>
                <div class="input-group">
                  <span class="input-group-text">Rp</span>
                  <input type="number" step="1000" class="form-control text-end fw-bold" id="tarif_masa_kerja_tahunan" name="tarif_masa_kerja_tahunan" 
                         value="<?=(int)(isset($setting['tarif_masa_kerja_tahunan']) ? $setting['tarif_masa_kerja_tahunan'] : 15000);?>" required>
                  <span class="input-group-text">/ Tahun</span>
                </div>
                <div class="form-text small">Khusus Guru Tetap Yayasan (GTY): Rp 15.000 x Lama Kerja.</div>
              </div>

              <!-- Tunjangan Wali Kelas -->
              <div class="col-md-6 col-12">
                <label class="form-label fw-bold" for="nominal_wali_kelas">
                  <i class="ti ti-school me-1 text-warning"></i> Tunjangan Wali Kelas (Bulanan)
                </label>
                <div class="input-group">
                  <span class="input-group-text">Rp</span>
                  <input type="number" step="1000" class="form-control text-end fw-bold" id="nominal_wali_kelas" name="nominal_wali_kelas" 
                         value="<?=(int)(isset($setting['nominal_wali_kelas']) ? $setting['nominal_wali_kelas'] : 25000);?>" required>
                  <span class="input-group-text">/ Bulan</span>
                </div>
                <div class="form-text small">Tunjangan tetap bulanan bagi guru penanggung jawab kelas.</div>
              </div>
            </div>
          </div>
        </div>

        <!-- CARD 3: REKENING SUMBER DISBURSEMENT YAYASAN -->
        <div class="card mb-4 border-top border-success border-3">
          <div class="card-header pb-2 d-flex justify-content-between align-items-center">
            <h5 class="card-title mb-0 d-flex align-items-center text-success">
              <i class="ti ti-building-bank me-2 fs-4"></i> Rekening Sumber Operasional Yayasan (CMS Payroll)
            </h5>
          </div>
          <div class="card-body">
            <div class="row g-3">
              <div class="col-md-4 col-12">
                <label class="form-label fw-bold" for="bank_sumber_yayasan">
                  <i class="ti ti-credit-card me-1"></i> Bank Sumber Payroll
                </label>
                <select class="form-select" id="bank_sumber_yayasan" name="bank_sumber_yayasan">
                  <option value="BRI" <?=(isset($setting['bank_sumber_yayasan']) && $setting['bank_sumber_yayasan'] == 'BRI') ? 'selected' : '';?>>Bank BRI</option>
                  <option value="BSI" <?=(isset($setting['bank_sumber_yayasan']) && $setting['bank_sumber_yayasan'] == 'BSI') ? 'selected' : '';?>>Bank BSI</option>
                  <option value="MANDIRI" <?=(isset($setting['bank_sumber_yayasan']) && $setting['bank_sumber_yayasan'] == 'MANDIRI') ? 'selected' : '';?>>Bank Mandiri</option>
                  <option value="BCA" <?=(isset($setting['bank_sumber_yayasan']) && $setting['bank_sumber_yayasan'] == 'BCA') ? 'selected' : '';?>>Bank BCA</option>
                </select>
                <div class="form-text small">Akun bank resmi yayasan.</div>
              </div>

              <div class="col-md-8 col-12">
                <label class="form-label fw-bold" for="rekening_debit_yayasan">
                  <i class="ti ti-numbers me-1"></i> Nomor Rekening Debit Yayasan
                </label>
                <input type="text" class="form-control fw-bold font-monospace fs-5" id="rekening_debit_yayasan" name="rekening_debit_yayasan" 
                       value="<?=htmlspecialchars(isset($setting['rekening_debit_yayasan']) ? $setting['rekening_debit_yayasan'] : '219701000399305');?>" required>
                <div class="form-text small">Nomor rekening debet untuk file transfer mutasi bank (BRI CMS).</div>
              </div>
            </div>
          </div>
        </div>

        <!-- TOMBOL SIMPAN -->
        <div class="text-end mb-4">
          <button type="submit" class="btn btn-primary px-4 py-2 fs-6 shadow">
            <i class="ti ti-device-floppy me-2"></i> Simpan Seluruh Pengaturan
          </button>
        </div>
      </form>
    </div>

    <!-- KOLOM KANAN: KALENDER LIBUR & JADWAL KHUSUS DINAMIS -->
    <div class="col-xl-5 col-lg-5 col-12 mb-4">
      <div class="card border-top border-warning border-3 h-100">
        <div class="card-header pb-2 d-flex justify-content-between align-items-center gap-2">
          <div>
            <h5 class="card-title mb-0 d-flex align-items-center text-warning">
              <i class="ti ti-calendar-event me-2 fs-4"></i> Kalender Libur & Hari Khusus
            </h5>
            <small class="text-muted">Tanggal Merah, Jam Khusus Dinamis &amp; Bebas Pulang Awal</small>
          </div>
          <button type="button" class="btn btn-sm btn-primary rounded-pill flex-shrink-0" data-bs-toggle="modal" data-bs-target="#modalTambahHariKhusus">
            <i class="ti ti-plus me-1"></i> Tambah
          </button>
        </div>

        <div class="card-body pt-2">
          <div class="alert alert-light border py-2 px-3 small mb-3">
            Aturan di kalender ini otomatis tersinkronisasi ke <b>Portal Presensi Guru</b>, <b>Kehadiran Harian</b>, <b>Rekap</b>, dan <b>Hitung Gaji</b> sesuai Pola Kerja masing-masing karyawan.
          </div>

          <div class="table-responsive" style="max-height: 640px; overflow-y: auto;">
            <table class="table table-sm table-hover border mb-0">
              <thead class="table-light">
                <tr>
                  <th style="width: 112px;">Tanggal</th>
                  <th>Agenda &amp; Perlakuan</th>
                  <th class="text-center" style="width: 72px;">Aksi</th>
                </tr>
              </thead>
              <tbody>
                <?php if (!empty($hari_khusus)) { ?>
                  <?php foreach ($hari_khusus as $hk) :
                    $tgl_start = $hk['tanggal'];
                    $tgl_end   = !empty($hk['tanggal_selesai']) ? $hk['tanggal_selesai'] : $tgl_start;
                    $jenis     = !empty($hk['jenis_aturan']) ? $hk['jenis_aturan'] : 'bebas_pulang_awal';
                    $scope     = !empty($hk['berlaku_untuk']) ? $hk['berlaku_untuk'] : 'semua';
                    $pola_arr  = !empty($hk['target_pola_array']) ? $hk['target_pola_array'] : [];

                    // Bangun label cakupan pola
                    $scope_label = 'Semua Karyawan';
                    if ($scope === 'pola_tertentu' && !empty($pola_arr)) {
                      $names = [];
                      foreach ($pola_arr as $pid_item) {
                        if (isset($polas[$pid_item])) {
                          $names[] = $polas[$pid_item]['nama_pola'];
                        }
                      }
                      $scope_label = !empty($names) ? implode(', ', $names) : 'Pola Pilihan';
                    }
                  ?>
                    <tr>
                      <td class="text-nowrap align-top">
                        <span class="fw-bold text-dark small"><?=date('d/m/Y', strtotime($tgl_start));?></span>
                        <?php if ($tgl_end !== $tgl_start) { ?>
                          <div class="small text-primary fw-semibold">s/d <?=date('d/m/Y', strtotime($tgl_end));?></div>
                        <?php } else { ?>
                          <div class="small text-muted"><?=date('D', strtotime($tgl_start));?></div>
                        <?php } ?>
                      </td>
                      <td>
                        <div class="text-dark small fw-semibold"><?=htmlspecialchars($hk['keterangan']);?></div>
                        <div class="d-flex flex-wrap gap-1 mt-1">
                          <?php if ($jenis === 'libur') { ?>
                            <span class="badge bg-label-danger" style="font-size: 10px;">
                              <i class="ti ti-calendar-off"></i> Tanggal Merah / Libur
                            </span>
                          <?php } elseif ($jenis === 'jam_khusus') { ?>
                            <span class="badge bg-label-info" style="font-size: 10px;">
                              <i class="ti ti-clock"></i> <?=substr($hk['jam_masuk_khusus'], 0, 5);?> - <?=substr($hk['jam_pulang_khusus'], 0, 5);?> WIB
                            </span>
                            <?php if (!empty($hk['jam_super_early_khusus'])) { ?>
                              <span class="badge bg-label-warning" style="font-size: 10px;">
                                Early &le; <?=substr($hk['jam_super_early_khusus'], 0, 5);?>
                              </span>
                            <?php } ?>
                          <?php } else { ?>
                            <span class="badge bg-label-success" style="font-size: 10px;">
                              <i class="ti ti-circle-check"></i> <?=$hk['boleh_pulang_awal'] === 'y' ? 'Bebas Pulang Awal' : 'Jadwal Normal';?>
                            </span>
                          <?php } ?>

                          <span class="badge bg-label-secondary" style="font-size: 10px;" title="<?=htmlspecialchars($scope_label);?>">
                            <i class="ti ti-users"></i> <?=htmlspecialchars($scope_label);?>
                          </span>
                        </div>
                      </td>
                      <td class="text-center align-middle text-nowrap">
                        <button type="button" 
                                class="btn btn-xs btn-icon btn-label-primary rounded-pill btn-edit-hari-khusus me-1" 
                                data-id="<?=$hk['id'];?>"
                                data-tanggal="<?=$tgl_start;?>"
                                data-tanggal-selesai="<?=$tgl_end;?>"
                                data-keterangan="<?=htmlspecialchars($hk['keterangan']);?>"
                                data-jenis="<?=htmlspecialchars($jenis);?>"
                                data-jam-masuk="<?=htmlspecialchars(!empty($hk['jam_masuk_khusus']) ? substr($hk['jam_masuk_khusus'], 0, 5) : '08:00');?>"
                                data-jam-pulang="<?=htmlspecialchars(!empty($hk['jam_pulang_khusus']) ? substr($hk['jam_pulang_khusus'], 0, 5) : '11:00');?>"
                                data-jam-early="<?=htmlspecialchars(!empty($hk['jam_super_early_khusus']) ? substr($hk['jam_super_early_khusus'], 0, 5) : '');?>"
                                data-toleransi="<?=htmlspecialchars($hk['toleransi_menit_khusus'] !== null ? (string)$hk['toleransi_menit_khusus'] : '');?>"
                                data-berlaku="<?=htmlspecialchars($scope);?>"
                                data-pola-ids="<?=htmlspecialchars(json_encode($pola_arr));?>"
                                data-boleh="<?=$hk['boleh_pulang_awal'];?>"
                                title="Edit Agenda">
                          <i class="ti ti-edit"></i>
                        </button>
                        <button type="button" 
                                class="btn btn-xs btn-icon btn-label-danger rounded-pill btn-confirm-delete" 
                                data-url="<?=base_url('gaji/setting/delete_hari_khusus/'.$hk['id']);?>" 
                                data-title="Hapus Agenda Kalender?" 
                                data-text="Apakah Anda yakin ingin menghapus agenda <b><?=htmlspecialchars($hk['keterangan']);?></b>?" 
                                title="Hapus Agenda">
                          <i class="ti ti-trash"></i>
                        </button>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                <?php } else { ?>
                  <tr>
                    <td colspan="3" class="text-center text-muted py-4">
                      <i class="ti ti-calendar-off fs-2 d-block mb-1 text-secondary"></i>
                      Belum ada tanggal libur atau jadwal khusus yang didaftarkan.
                    </td>
                  </tr>
                <?php } ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- MODAL TAMBAH AGENDA KALENDER DINAMIS -->
<div class="modal fade" id="modalTambahHariKhusus" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header border-bottom">
        <h5 class="modal-title d-flex align-items-center">
          <i class="ti ti-calendar-plus me-2 text-primary"></i> Tambah Tanggal Merah / Jadwal Khusus
        </h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <form action="<?=base_url('gaji/setting/add_hari_khusus');?>" method="POST">
        <div class="modal-body">
          <!-- Tipe Aturan -->
          <div class="mb-3">
            <label class="form-label fw-bold">Jenis Pengaturan Tanggal <span class="text-danger">*</span></label>
            <div class="row g-2">
              <div class="col-md-4 col-12">
                <label class="border rounded p-2 d-block cursor-pointer h-100">
                  <input class="form-check-input me-1" type="radio" name="jenis_aturan" id="add_jenis_libur" value="libur">
                  <strong class="text-danger">Tanggal Merah / Libur</strong>
                  <div class="small text-muted mt-1">Tidak masuk, bebas sanksi bolos &amp; alfa.</div>
                </label>
              </div>
              <div class="col-md-4 col-12">
                <label class="border rounded p-2 d-block cursor-pointer h-100">
                  <input class="form-check-input me-1" type="radio" name="jenis_aturan" id="add_jenis_jam" value="jam_khusus" checked>
                  <strong class="text-primary">Jam Kerja Khusus</strong>
                  <div class="small text-muted mt-1">Atur jam awal, jam akhir &amp; Super Early dinamis.</div>
                </label>
              </div>
              <div class="col-md-4 col-12">
                <label class="border rounded p-2 d-block cursor-pointer h-100">
                  <input class="form-check-input me-1" type="radio" name="jenis_aturan" id="add_jenis_pulang" value="bebas_pulang_awal">
                  <strong class="text-success">Bebas Pulang Awal</strong>
                  <div class="small text-muted mt-1">Masuk reguler, bebas penalti pulang cepat.</div>
                </label>
              </div>
            </div>
          </div>

          <!-- Rentang Tanggal & Keterangan -->
          <div class="row g-3 mb-3">
            <div class="col-md-6 col-12">
              <label class="form-label fw-bold" for="add_tanggal">Tanggal Mulai <span class="text-danger">*</span></label>
              <input type="date" class="form-control" id="add_tanggal" name="tanggal" value="<?=date('Y-m-d');?>" required>
            </div>
            <div class="col-md-6 col-12">
              <label class="form-label fw-bold" for="add_tanggal_selesai">Tanggal Selesai</label>
              <input type="date" class="form-control" id="add_tanggal_selesai" name="tanggal_selesai" value="<?=date('Y-m-d');?>">
              <div class="form-text small">Samakan untuk 1 hari, atau isi akhir rentang libur/ujian.</div>
            </div>
            <div class="col-12">
              <label class="form-label fw-bold" for="add_keterangan">Keterangan Agenda / Nama Libur <span class="text-danger">*</span></label>
              <input type="text" class="form-control" id="add_keterangan" name="keterangan" placeholder="Contoh: Libur Hari Raya / Pembagian Rapor / Jam Ramadhan" required>
            </div>
          </div>

          <!-- Box Jam Kerja Khusus (Muncul saat tipe Jam Kerja Khusus) -->
          <div id="add_jam_khusus_box" class="border rounded p-3 mb-3 bg-light">
            <h6 class="fw-bold text-primary mb-2"><i class="ti ti-clock me-1"></i> Pengaturan Jam Kerja &amp; Bonus Hari Khusus</h6>
            <div class="row g-3">
              <div class="col-md-3 col-6">
                <label class="form-label fw-bold small" for="add_jam_masuk">Jam Awal Masuk <span class="text-danger">*</span></label>
                <input type="time" class="form-control" id="add_jam_masuk" name="jam_masuk_khusus" value="08:00">
              </div>
              <div class="col-md-3 col-6">
                <label class="form-label fw-bold small" for="add_jam_pulang">Jam Akhir Pulang <span class="text-danger">*</span></label>
                <input type="time" class="form-control" id="add_jam_pulang" name="jam_pulang_khusus" value="11:00">
              </div>
              <div class="col-md-3 col-6">
                <label class="form-label fw-bold small" for="add_jam_early">Jam Super Early (Tier 2)</label>
                <input type="time" class="form-control" id="add_jam_early" name="jam_super_early_khusus" value="07:45">
                <div class="form-text" style="font-size: 11px;">Kosong = ikuti Jam Masuk Khusus.</div>
              </div>
              <div class="col-md-3 col-6">
                <label class="form-label fw-bold small" for="add_toleransi">Toleransi (Menit)</label>
                <input type="number" min="0" max="60" class="form-control" id="add_toleransi" name="toleransi_menit_khusus" placeholder="Default (3)">
                <div class="form-text" style="font-size: 11px;">Kosong = ikut global.</div>
              </div>
            </div>
          </div>

          <!-- Perlakuan Pulang Awal (Tampil utk Jam Khusus & Bebas Pulang Awal) -->
          <div id="add_pulang_box" class="mb-3">
            <label class="form-label fw-bold">Perlakuan Absen Pulang</label>
            <div class="d-flex flex-wrap gap-3">
              <div class="form-check">
                <input class="form-check-input" type="radio" name="boleh_pulang_awal" id="add_bpa_n" value="n" checked>
                <label class="form-check-label" for="add_bpa_n">
                  Wajib Ikuti Jam Pulang Terdaftar
                </label>
              </div>
              <div class="form-check">
                <input class="form-check-input" type="radio" name="boleh_pulang_awal" id="add_bpa_y" value="y">
                <label class="form-check-label" for="add_bpa_y">
                  <strong>Bebas Sanksi Pulang Lebih Awal</strong>
                </label>
              </div>
            </div>
          </div>

          <!-- Cakupan Pola Kerja -->
          <div class="mb-2">
            <label class="form-label fw-bold">Berlaku Untuk Siapa?</label>
            <div class="d-flex flex-wrap gap-3 mb-2">
              <div class="form-check">
                <input class="form-check-input" type="radio" name="berlaku_untuk" id="add_scope_semua" value="semua" checked>
                <label class="form-check-label" for="add_scope_semua"><strong>Semua Karyawan &amp; Pola Kerja</strong></label>
              </div>
              <div class="form-check">
                <input class="form-check-input" type="radio" name="berlaku_untuk" id="add_scope_pola" value="pola_tertentu">
                <label class="form-check-label" for="add_scope_pola"><strong>Pilih Pola Kerja Tertentu</strong> (mis. Guru Libur, Admin Masuk)</label>
              </div>
            </div>
            <div id="add_pola_list_box" class="border rounded p-2 bg-light" style="display: none;">
              <div class="row g-2">
                <?php if (!empty($polas)) { foreach ($polas as $p) : ?>
                  <div class="col-md-4 col-6">
                    <div class="form-check">
                      <input class="form-check-input add-pola-cb" type="checkbox" name="target_pola_ids[]" value="<?=$p['pola_kerja_id'];?>" id="add_pola_<?=$p['pola_kerja_id'];?>">
                      <label class="form-check-label small fw-semibold" for="add_pola_<?=$p['pola_kerja_id'];?>"><?=htmlspecialchars($p['nama_pola']);?> (<?=$p['jumlah_hari_siklus'];?> Hr)</label>
                    </div>
                  </div>
                <?php endforeach; } ?>
              </div>
            </div>
          </div>
        </div>
        <div class="modal-footer border-top">
          <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-primary">
            <i class="ti ti-plus me-1"></i> Simpan ke Kalender
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- MODAL EDIT AGENDA KALENDER DINAMIS -->
<div class="modal fade" id="modalEditHariKhusus" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header border-bottom">
        <h5 class="modal-title d-flex align-items-center">
          <i class="ti ti-edit me-2 text-warning"></i> Edit Agenda Kalender &amp; Jadwal Khusus
        </h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <form action="<?=base_url('gaji/setting/edit_hari_khusus');?>" method="POST">
        <input type="hidden" name="id" id="edit_hk_id">
        <div class="modal-body">
          <!-- Tipe Aturan -->
          <div class="mb-3">
            <label class="form-label fw-bold">Jenis Pengaturan Tanggal <span class="text-danger">*</span></label>
            <div class="row g-2">
              <div class="col-md-4 col-12">
                <label class="border rounded p-2 d-block cursor-pointer h-100">
                  <input class="form-check-input me-1" type="radio" name="jenis_aturan" id="edit_jenis_libur" value="libur">
                  <strong class="text-danger">Tanggal Merah / Libur</strong>
                  <div class="small text-muted mt-1">Tidak masuk, bebas sanksi bolos &amp; alfa.</div>
                </label>
              </div>
              <div class="col-md-4 col-12">
                <label class="border rounded p-2 d-block cursor-pointer h-100">
                  <input class="form-check-input me-1" type="radio" name="jenis_aturan" id="edit_jenis_jam" value="jam_khusus">
                  <strong class="text-primary">Jam Kerja Khusus</strong>
                  <div class="small text-muted mt-1">Atur jam awal, jam akhir &amp; Super Early dinamis.</div>
                </label>
              </div>
              <div class="col-md-4 col-12">
                <label class="border rounded p-2 d-block cursor-pointer h-100">
                  <input class="form-check-input me-1" type="radio" name="jenis_aturan" id="edit_jenis_pulang" value="bebas_pulang_awal">
                  <strong class="text-success">Bebas Pulang Awal</strong>
                  <div class="small text-muted mt-1">Masuk reguler, bebas penalti pulang cepat.</div>
                </label>
              </div>
            </div>
          </div>

          <div class="row g-3 mb-3">
            <div class="col-md-6 col-12">
              <label class="form-label fw-bold" for="edit_tanggal">Tanggal Mulai <span class="text-danger">*</span></label>
              <input type="date" class="form-control" id="edit_tanggal" name="tanggal" required>
            </div>
            <div class="col-md-6 col-12">
              <label class="form-label fw-bold" for="edit_tanggal_selesai">Tanggal Selesai</label>
              <input type="date" class="form-control" id="edit_tanggal_selesai" name="tanggal_selesai">
            </div>
            <div class="col-12">
              <label class="form-label fw-bold" for="edit_keterangan">Keterangan Agenda / Nama Libur <span class="text-danger">*</span></label>
              <input type="text" class="form-control" id="edit_keterangan" name="keterangan" required>
            </div>
          </div>

          <div id="edit_jam_khusus_box" class="border rounded p-3 mb-3 bg-light">
            <h6 class="fw-bold text-primary mb-2"><i class="ti ti-clock me-1"></i> Pengaturan Jam Kerja &amp; Bonus Hari Khusus</h6>
            <div class="row g-3">
              <div class="col-md-3 col-6">
                <label class="form-label fw-bold small" for="edit_jam_masuk">Jam Awal Masuk <span class="text-danger">*</span></label>
                <input type="time" class="form-control" id="edit_jam_masuk" name="jam_masuk_khusus">
              </div>
              <div class="col-md-3 col-6">
                <label class="form-label fw-bold small" for="edit_jam_pulang">Jam Akhir Pulang <span class="text-danger">*</span></label>
                <input type="time" class="form-control" id="edit_jam_pulang" name="jam_pulang_khusus">
              </div>
              <div class="col-md-3 col-6">
                <label class="form-label fw-bold small" for="edit_jam_early">Jam Super Early (Tier 2)</label>
                <input type="time" class="form-control" id="edit_jam_early" name="jam_super_early_khusus">
                <div class="form-text" style="font-size: 11px;">Kosong = ikuti Jam Masuk Khusus.</div>
              </div>
              <div class="col-md-3 col-6">
                <label class="form-label fw-bold small" for="edit_toleransi">Toleransi (Menit)</label>
                <input type="number" min="0" max="60" class="form-control" id="edit_toleransi" name="toleransi_menit_khusus" placeholder="Default (3)">
              </div>
            </div>
          </div>

          <div id="edit_pulang_box" class="mb-3">
            <label class="form-label fw-bold">Perlakuan Absen Pulang</label>
            <div class="d-flex flex-wrap gap-3">
              <div class="form-check">
                <input class="form-check-input" type="radio" name="boleh_pulang_awal" id="edit_bpa_n" value="n">
                <label class="form-check-label" for="edit_bpa_n">Wajib Ikuti Jam Pulang Terdaftar</label>
              </div>
              <div class="form-check">
                <input class="form-check-input" type="radio" name="boleh_pulang_awal" id="edit_bpa_y" value="y">
                <label class="form-check-label" for="edit_bpa_y"><strong>Bebas Sanksi Pulang Lebih Awal</strong></label>
              </div>
            </div>
          </div>

          <div class="mb-2">
            <label class="form-label fw-bold">Berlaku Untuk Siapa?</label>
            <div class="d-flex flex-wrap gap-3 mb-2">
              <div class="form-check">
                <input class="form-check-input" type="radio" name="berlaku_untuk" id="edit_scope_semua" value="semua">
                <label class="form-check-label" for="edit_scope_semua"><strong>Semua Karyawan &amp; Pola Kerja</strong></label>
              </div>
              <div class="form-check">
                <input class="form-check-input" type="radio" name="berlaku_untuk" id="edit_scope_pola" value="pola_tertentu">
                <label class="form-check-label" for="edit_scope_pola"><strong>Pilih Pola Kerja Tertentu</strong></label>
              </div>
            </div>
            <div id="edit_pola_list_box" class="border rounded p-2 bg-light" style="display: none;">
              <div class="row g-2">
                <?php if (!empty($polas)) { foreach ($polas as $p) : ?>
                  <div class="col-md-4 col-6">
                    <div class="form-check">
                      <input class="form-check-input edit-pola-cb" type="checkbox" name="target_pola_ids[]" value="<?=$p['pola_kerja_id'];?>" id="edit_pola_<?=$p['pola_kerja_id'];?>">
                      <label class="form-check-label small fw-semibold" for="edit_pola_<?=$p['pola_kerja_id'];?>"><?=htmlspecialchars($p['nama_pola']);?> (<?=$p['jumlah_hari_siklus'];?> Hr)</label>
                    </div>
                  </div>
                <?php endforeach; } ?>
              </div>
            </div>
          </div>
        </div>
        <div class="modal-footer border-top">
          <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-primary">
            <i class="ti ti-check me-1"></i> Simpan Perubahan
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
  // Move modals to body to prevent stacking context or backdrop overlap
  ['modalTambahHariKhusus', 'modalEditHariKhusus'].forEach(function (id) {
    const el = document.getElementById(id);
    if (el && el.parentElement !== document.body) {
      document.body.appendChild(el);
    }
  });

  function syncKalenderModalState(prefix, setDefaultPulang) {
    const isLibur   = document.getElementById(prefix + '_jenis_libur').checked;
    const isJam     = document.getElementById(prefix + '_jenis_jam').checked;
    const isPulang  = document.getElementById(prefix + '_jenis_pulang').checked;
    const jamBox    = document.getElementById(prefix + '_jam_khusus_box');
    const pulangBox = document.getElementById(prefix + '_pulang_box');
    const jmInput   = document.getElementById(prefix + '_jam_masuk');
    const jpInput   = document.getElementById(prefix + '_jam_pulang');

    if (jamBox) {
      jamBox.style.display = isJam ? 'block' : 'none';
    }
    if (jmInput) jmInput.required = isJam;
    if (jpInput) jpInput.required = isJam;

    if (pulangBox) {
      pulangBox.style.display = isLibur ? 'none' : 'block';
    }
    if (setDefaultPulang) {
      if (isPulang || isLibur) {
        document.getElementById(prefix + '_bpa_y').checked = true;
      } else if (isJam) {
        document.getElementById(prefix + '_bpa_n').checked = true;
      }
    }

    const scopePola = document.getElementById(prefix + '_scope_pola').checked;
    const polaBox   = document.getElementById(prefix + '_pola_list_box');
    if (polaBox) {
      polaBox.style.display = scopePola ? 'block' : 'none';
    }
  }

  ['add', 'edit'].forEach(function (prefix) {
    ['jenis_libur', 'jenis_jam', 'jenis_pulang'].forEach(function (suf) {
      const r = document.getElementById(prefix + '_' + suf);
      if (r) r.addEventListener('change', function () { syncKalenderModalState(prefix, true); });
    });
    ['scope_semua', 'scope_pola'].forEach(function (suf) {
      const r = document.getElementById(prefix + '_' + suf);
      if (r) r.addEventListener('change', function () { syncKalenderModalState(prefix, false); });
    });
    const tglStart = document.getElementById(prefix + '_tanggal');
    const tglEnd   = document.getElementById(prefix + '_tanggal_selesai');
    if (tglStart && tglEnd) {
      tglStart.addEventListener('change', function () {
        if (!tglEnd.value || tglEnd.value < tglStart.value) {
          tglEnd.value = tglStart.value;
        }
      });
    }
  });

  syncKalenderModalState('add', false);

  const modalEditEl = document.getElementById('modalEditHariKhusus');
  document.querySelectorAll('.btn-edit-hari-khusus').forEach(function (btn) {
    btn.addEventListener('click', function () {
      const id        = this.getAttribute('data-id');
      const tanggal   = this.getAttribute('data-tanggal');
      const tglEnd    = this.getAttribute('data-tanggal-selesai') || tanggal;
      const ket       = this.getAttribute('data-keterangan');
      const jenis     = this.getAttribute('data-jenis') || 'bebas_pulang_awal';
      const jamMasuk  = this.getAttribute('data-jam-masuk') || '08:00';
      const jamPulang = this.getAttribute('data-jam-pulang') || '11:00';
      const jamEarly  = this.getAttribute('data-jam-early') || '';
      const toleransi = this.getAttribute('data-toleransi') || '';
      const berlaku   = this.getAttribute('data-berlaku') || 'semua';
      const boleh     = this.getAttribute('data-boleh') || 'y';
      let polaIds = [];
      try {
        polaIds = JSON.parse(this.getAttribute('data-pola-ids') || '[]');
      } catch (e) { polaIds = []; }

      document.getElementById('edit_hk_id').value = id;
      document.getElementById('edit_tanggal').value = tanggal;
      document.getElementById('edit_tanggal_selesai').value = tglEnd;
      document.getElementById('edit_keterangan').value = ket;
      document.getElementById('edit_jam_masuk').value = jamMasuk;
      document.getElementById('edit_jam_pulang').value = jamPulang;
      document.getElementById('edit_jam_early').value = jamEarly;
      document.getElementById('edit_toleransi').value = toleransi;

      if (jenis === 'libur') {
        document.getElementById('edit_jenis_libur').checked = true;
      } else if (jenis === 'jam_khusus') {
        document.getElementById('edit_jenis_jam').checked = true;
      } else {
        document.getElementById('edit_jenis_pulang').checked = true;
      }

      if (boleh === 'n') {
        document.getElementById('edit_bpa_n').checked = true;
      } else {
        document.getElementById('edit_bpa_y').checked = true;
      }

      if (berlaku === 'pola_tertentu') {
        document.getElementById('edit_scope_pola').checked = true;
      } else {
        document.getElementById('edit_scope_semua').checked = true;
      }

      document.querySelectorAll('.edit-pola-cb').forEach(function (cb) {
        cb.checked = polaIds.indexOf(parseInt(cb.value, 10)) !== -1;
      });

      syncKalenderModalState('edit', false);

      if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
        bootstrap.Modal.getOrCreateInstance(modalEditEl).show();
      } else if (typeof $ !== 'undefined') {
        $('#modalEditHariKhusus').modal('show');
      }
    });
  });
});
</script>
