# Buku Panduan Pengguna (*Manual Book*)
## Sistem Presensi Biometrik (*Face Recognition*) & Manajemen Penggajian (*Mukafaah*)
**Yayasan Mentari Mandiri Sejahtera — SD Mentari Islamic School (SDMIS)**

---

## Tentang Panduan Ini

Dokumen ini merupakan panduan resmi operasional bagi **Admin/HRD Sekolah**, **Bendahara/Keuangan Yayasan**, dan **Guru/Karyawan SDMIS** dalam menggunakan dua pembaruan utama sistem:

1. **Presensi Biometrik Pengenalan Wajah (*Face Recognition*)** — terintegrasi antara **Web Portal Presensi Guru (`https://presensi.administrasi.mentariku.org/`)** dan **Web Portal Administrasi Admin (`https://administrasi.mentariku.org/`)**.
2. **Modul Kelola Penggajian (*Mukafaah*)** — tersedia eksklusif di **Web Portal Administrasi (`https://administrasi.mentariku.org/`)** (tersembunyi sepenuhnya dari Web Portal Presensi Guru) dengan perhitungan otomatis dari data presensi, masa kerja, uang makan, honor ekstrakurikuler, penyesuaian manual, audit rekonsiliasi saldo, cetak slip PDF, dan export mutasi payroll bank.

### Alamat Akses Sistem (2 Web Terpisah — Lingkungan Testing Production)

> **Catatan Lingkungan:** Saat ini sistem terpasang pada domain **Production Testing** sebelum nantinya diterapkan pada domain utama sekolah. Terdapat **2 alamat web terpisah** dengan fungsi masing-masing sebagai berikut:

| Aplikasi / Web Portal | Pengguna | Alamat Akses (`Production Testing`) | Fungsi Utama |
|---|---|---|---|
| **1. Web Portal Administrasi & Penggajian SDMIS** | Admin, HRD, Bendahara, Kepala Sekolah | `https://administrasi.mentariku.org/` | Login Admin, manajemen data karyawan/guru, pengaturan lokasi GPS & pola kerja, verifikasi/approval wajah biometrik, monitoring data presensi & izin karyawan, serta seluruh menu **Kelola Penggajian**. |
| **2. Web Portal Presensi Guru (TemanMIS)** | Seluruh Guru & Karyawan | `https://presensi.administrasi.mentariku.org/` | Login Guru/Karyawan untuk perekaman biometrik wajah 5 sudut (*Face ID*), absensi harian (*Absen Masuk, Istirahat, Pulang*), pengajuan izin/sakit/cuti, riwayat kehadiran pribadi, dan profil. |

---

## Daftar Isi

- **BAGIAN I — Panduan Pengaturan dan Penggunaan Presensi Face Recognition**
  - [Bab 1: Pengaturan Wajib Sebelum Menggunakan Face Recognition (Admin)](#bab-1-pengaturan-wajib-sebelum-menggunakan-face-recognition-admin)
  - [Bab 2: Panduan Pendaftaran dan Presensi Wajah untuk Guru (TemanMIS)](#bab-2-panduan-pendaftaran-dan-presensi-wajah-untuk-guru-temanmis)
  - [Bab 3: Persetujuan, Reset Wajah, dan Audit Kehadiran oleh Admin](#bab-3-persetujuan-reset-wajah-dan-audit-kehadiran-oleh-admin)
- **BAGIAN II — Panduan Konfigurasi dan Alur Kerja Menu Kelola Penggajian**
  - [Bab 4: Alur Penggajian Bulanan Secara Ringkas](#bab-4-alur-penggajian-bulanan-secara-ringkas)
  - [Bab 5: Pengaturan Aturan, Tarif, dan Kalender Hari Khusus](#bab-5-pengaturan-aturan-tarif-dan-kalender-hari-khusus)
  - [Bab 6: Master Gaji dan Rekening Pegawai](#bab-6-master-gaji-dan-rekening-pegawai)
  - [Bab 7: Manajemen Ekstra dan Honor Pengampu (Sistem 2-Tab)](#bab-7-manajemen-ekstra-dan-honor-pengampu-sistem-2-tab)
  - [Bab 8: Periode, Hitung Gaji, dan Penyesuaian Manual](#bab-8-periode-hitung-gaji-dan-penyesuaian-manual)
  - [Bab 9: Rekonsiliasi dan Balance Matching](#bab-9-rekonsiliasi-dan-balance-matching)
  - [Bab 10: Slip Gaji dan Rekapitulasi (Unduh PDF Resmi)](#bab-10-slip-gaji-dan-rekapitulasi-unduh-pdf-resmi)
  - [Bab 11: Export Mutasi Bank (BRI CMS, BSI CMS, dan Master Excel)](#bab-11-export-mutasi-bank-bri-cms-bsi-cms-dan-master-excel)
- **BAGIAN III — Lampiran dan Pemecahan Masalah**
  - [Bab 12: Tanya Jawab dan Pemecahan Masalah (*Troubleshooting*)](#bab-12-tanya-jawab-dan-pemecahan-masalah-troubleshooting)
  - [Bab 13: Referensi Aktivasi Awal dan Diagnostik (Khusus Tim IT)](#bab-13-referensi-aktivasi-awal-dan-diagnostik-khusus-tim-it)

---

# BAGIAN I — Panduan Pengaturan & Penggunaan Presensi *Face Recognition*

Sistem *Face Recognition* bekerja dengan mencocokkan wajah guru pada kamera presensi secara langsung (*real-time*) terhadap **5 sudut wajah** (*Depan, Kanan, Kiri, Atas, Bawah*) yang sudah direkam guru dan **disetujui Admin**. Fitur ini mencegah titip absen, mencegah penggunaan foto dari galeri maupun layar HP lain, sekaligus mencatat skor akurasi kecocokan wajah ke laporan kehadiran harian.

---

## Bab 1: Pengaturan Wajib Sebelum Menggunakan Face Recognition (Admin)

Agar fitur *Face Recognition* berjalan akurat dan data absensi dapat terbaca dengan benar oleh modul Penggajian, pastikan **5 hal berikut** sudah diatur:

### 1.1 Prasyarat Perangkat & Koneksi
1. **Gunakan HTTPS di Production / Testing Live**: Browser pada Android, iPhone, maupun laptop hanya mengizinkan akses kamera pada situs berprotokol **`https://`** (sudah aktif di `https://presensi.administrasi.mentariku.org/`).
2. **Izin Kamera & GPS (*Location*)**: Saat pertama kali membuka web presensi `https://presensi.administrasi.mentariku.org/`, guru wajib menekan **Izinkan / *Allow*** untuk permintaan akses **Kamera** dan **Lokasi/GPS**.
3. **Koneksi Internet Stabil Saat Pertama Membuka Kamera**: Saat halaman scanner/kamera dibuka, browser akan mengunduh model AI deteksi wajah (*Face-API*) agar dapat memindai wajah langsung di perangkat.

### 1.2 Pengaturan Hak Akses Operator / Admin (`Perusahaan -> Jabatan & Izin` & `Admin`)
Pastikan akun pengelola di Web Portal Administrasi (`https://administrasi.mentariku.org/`) memiliki hak akses ke menu yang dibutuhkan:
1. Buka menu **Perusahaan** $\to$ **Jabatan & Izin** $\to$ **Jabatan** untuk mengatur role/jabatan admin sekolah atau bendahara.
2. Centang menu yang relevan untuk operator terkait (misalnya: **Karyawan -> Data Karyawan**, **Lokasi Kehadiran**, **Pola Kerja**, **Kehadiran Harian**, **Menunggu Persetujuan**, dan **Penggajian**).
3. Buka **Perusahaan** $\to$ **Admin** untuk memastikan akun user pengelola berstatus **Aktif** dan terhubung ke Jabatan (*Role*) yang sesuai.
   > **Catatan:** Akun dengan peran utama **Superadmin** dan **Keuangan** otomatis memiliki akses menu Penggajian.

### 1.3 Pengaturan Data Induk Guru & Karyawan (`Karyawan -> Data Karyawan`)
Setiap guru/karyawan yang akan melakukan presensi wajib terdaftar dengan data lengkap di **Karyawan** $\to$ **Data Karyawan**:
1. Klik tombol **`+ Tambah Data`** (atau ikon pensil **Edit** pada data guru yang sudah ada).
2. Pastikan kolom berikut terisi dengan benar:
   - **ID Karyawan**: Nomor identitas/NIP pegawai yang unik.
   - **Nama Lengkap**: Nama guru/karyawan.
   - **Email** & **Password**: Kredensial yang digunakan guru untuk *login* di Web Portal Presensi `https://presensi.administrasi.mentariku.org/`. *(Saat edit data, kosongkan password jika tidak ingin mengubah password lama).*
   - **No WhatsApp** & **Jenis Kelamin**.
   - **Tanggal Mulai Kerja (`YYYY-MM-DD`)**: **Sangat penting**, karena selain menentukan awal pencatatan rekap kehadiran, tanggal ini juga dipakai mesin Penggajian untuk menghitung **Masa Kerja (tahun)**, **Tunjangan Masa Kerja (GTY)**, dan kategori **Uang Makan** (`> 3 tahun` vs `≤ 3 tahun`).
   - **Status**: Wajib **`Aktif`**. Pegawai berstatus `Tidak Aktif` tidak dapat login presensi dan tidak diikutkan dalam perhitungan gaji bulanan.
3. Klik **`Simpan Data`**.

### 1.4 Pengaturan Titik Lokasi & Radius GPS (`Lokasi Kehadiran`)
Face Recognition tetap terintegrasi dengan validasi koordinat lokasi sekolah:
1. Buka menu **Lokasi Kehadiran** $\to$ klik **`+ Tambah Data`** (atau ikon pensil **Edit** pada lokasi sekolah yang sudah tersedia).
2. Cari lokasi sekolah pada peta atau geser penanda hingga koordinat **Garis Lintang**, **Garis Bujur**, dan **Alamat** terisi akurat.
3. Isi **Nama Lokasi** (contoh: `SD Mentari Islamic School`) dan pilih **Radius** jangkauan GPS yang diizinkan (`10`, `20`, `30`, `40`, `50`, `100`, atau `150 Meter`; standar awal `50 Meter`), lalu klik **`Simpan Data`**.
4. **Wajib Tugaskan Guru ke Lokasi Tersebut**:
   - Pada tabel **Lokasi Kehadiran**, klik ikon **Pengaturan Lokasi Karyawan** (ikon orang bertanda `+` pada kolom *Action*).
   - Klik **`+ Tambah Data`**, pilih seluruh guru yang bertugas di lokasi tersebut (bisa menekan **`Select All`**), lalu klik **`Simpan`**.
   > **Info:** Jika guru melakukan absen di luar radius lokasi, absensi tetap diproses setelah wajah terverifikasi, namun statusnya masuk ke menu **Menunggu Persetujuan** untuk ditinjau HRD/Admin.

### 1.5 Pengaturan Pola Kerja & Jam Pulang (`Pola Kerja` & `Karyawan -> Waktu Kerja`)
Jadwal jam kerja sangat penting karena dipakai untuk menentukan **Jam Pulang jadwal (`j_pulang`)** pegawai:
1. Buka menu **Pola Kerja** $\to$ klik **`+ Tambah Data`**.
2. Isi **Nama Pola** (misal: `MIS 5 Hari Kerja`), **Toleransi Keterlambatan (Menit)**, dan **Jumlah Hari (Dalam Siklus)** (misal: `7` hari).
3. Atur masing-masing hari (`Day 1` s/d `Day 7`): pilih **Hari Kerja** atau **Libur**, sistem **WFO/WFH**, serta jam **Masuk** dan jam **Pulang** masing-masing hari, lalu klik **`Simpan Data`**.
4. Buka menu **Karyawan** $\to$ **Waktu Kerja**, klik **`Set Pola Kerja`** (atau **`Lihat Pola Kerja`**) pada tiap guru, pilih **Pola Kerja**, tanggal **Mulai Berlaku**, dan **Hari (dari pola kerja)**, lalu klik **`Simpan Data`**.
   > **Kaitan ke Penggajian:** Saat mesin hitung gaji memeriksa apakah guru **pulang lebih awal (pulang cepat)**, sistem membandingkan jam absen keluar guru dengan **Jam Pulang jadwal** dari Pola Kerja ini (kecuali pada tanggal **Kalender Hari Khusus** di menu Penggajian).

---

## Bab 2: Panduan Pendaftaran dan Presensi Wajah untuk Guru (TemanMIS)

Bagian ini dapat dibagikan langsung kepada seluruh guru dan karyawan SDMIS.

### 2.1 Mengenal Status Face ID di Halaman Beranda
Setelah guru login di **`https://presensi.administrasi.mentariku.org/`** menggunakan Email dan Password masing-masing, pada halaman **Beranda** akan tampil widget status **Face ID** tepat di bawah kartu tanggal (serta tombol melayang **Face ID** di pojok kanan bawah):

| Warna Widget | Status | Keterangan & Tindakan Guru |
|---|---|---|
| 🔴 **Merah (`Wajib`)** | **Perekaman Wajah Diperlukan** | Guru belum pernah merekam wajah. Klik **`Daftar Sekarang ➔`** atau tombol **`Face ID`** untuk mulai scan 5 sudut. |
| 🟡 **Kuning (`Pending`)** | **Menunggu Verifikasi Admin** | Data wajah 5 sudut sudah terkirim ke server, menunggu Admin/HRD menekan **Setujui Wajah**. Jika ingin mengulang foto karena kurang jelas, tersedia tombol **`Scan Ulang`**. |
| 🟢 **Hijau (`Terverifikasi`)** | **Face ID Aktif** | Wajah sudah disetujui Admin dan siap dipakai presensi otomatis. Tersedia tombol **`Uji Face ID`** jika ingin mencoba ulang kapan saja. |

> **Catatan:** Tombol melayang **Face ID** hanya muncul di halaman Beranda agar tidak menutupi tombol lain saat guru membuka menu **Request Izin**, **Riwayat**, atau **Profil**.

### 2.2 Cara Merekam Biometrik Wajah 5 Sudut (*Registrasi Awal*)
1. Dari halaman Beranda, tekan **`Daftar Sekarang ➔`** (atau tombol biru **`Face ID`**).
2. Jika browser meminta izin kamera, pilih **Izinkan (*Allow*)**.
3. Pastikan pencahayaan cukup terang (wajah tidak membelakangi cahaya/lampu), tidak memakai masker, dan kacamata hitam dilepas sementara.
4. Ikuti panduan instruksi **5 sudut** secara berurutan dengan memposisikan wajah di dalam oval radar:
   - **Langkah 1 — Hadap Depan**: Tatap lurus ke kamera. *(Foto pada posisi ini sekaligus disimpan sebagai foto sampel untuk verifikasi Admin).*
   - **Langkah 2 — Tengok Kanan**: Putar kepala perlahan sedikit ke arah kanan.
   - **Langkah 3 — Tengok Kiri**: Putar kepala perlahan sedikit ke arah kiri.
   - **Langkah 4 — Hadap Atas**: Angkat dagu sedikit ke atas.
   - **Langkah 5 — Hadap Bawah**: Tundukkan kepala/dagu sedikit ke bawah.
5. Sistem otomatis mengambil sudut ketika posisi wajah stabil selama beberapa detik (disertai bunyi nada konfirmasi). Jika pencahayaan kurang mendukung auto-snap, guru dapat menekan tombol **`Ambil Sudut Ini`** secara manual.
6. Setelah ke-5 sudut selesai, muncul notifikasi pop-up **`Perekaman Wajah Berhasil`** (otomatis menutup dalam beberapa detik). Hubungi Admin/HRD sekolah untuk melakukan persetujuan (*approval*).

### 2.3 Cara Melakukan Presensi Harian (*Auto-Capture*)
Setelah status berubah menjadi 🟢 **Face ID Aktif (Terverifikasi)**:
1. Pada Beranda TemanMIS, pilih menu **Absen Masuk** (atau **Absen Pulang / Istirahat**).
2. Kamera depan akan menyala dengan **Radar Oval Biometrik** di tengah layar:
   - Jika belum rekam wajah atau masih berstatus Pending Approval, kamera menampilkan kartu peringatan dan tombol absensi terkunci.
   - Arahkan wajah ke dalam lingkaran radar:
     - **Radar Merah (`⛔ Wajah Tidak Cocok`)**: Sistem mendeteksi wajah berbeda/tidak sesuai dengan pemilik akun. Kamera mengunci jepretan secara otomatis (*anti-titip absen*).
     - **Radar Hijau (`✅ Wajah Cocok (XX%) - Tahan Posisi...`)**: Wajah dikenali cocok. Tahan posisi sejenak selama hitungan mundur **`2... 1... 📸`** (±1,2 detik) hingga terdengar bunyi *shutter* dan foto **otomatis terambil sendiri (*Auto-Capture*)**.
3. Layar berpindah ke halaman konfirmasi foto:
   - Periksa pesan jangkauan GPS (jika di luar jangkauan sekolah, muncul keterangan menunggu persetujuan HRD).
   - Isi catatan bila perlu, lalu tekan **`Absen Sekarang`**.
4. Sistem menyimpan kehadiran beserta skor akurasi kecocokan wajah ke server.

---

## Bab 3: Persetujuan, Reset Wajah, dan Audit Kehadiran oleh Admin

### 3.1 Menyetujui atau Mereset Pendaftaran Wajah (`Karyawan -> Data Karyawan`)
Setiap guru yang baru selesai merekam wajah 5 sudut harus diverifikasi keasliannya oleh Admin sebelum bisa absen:
1. Buka Web Portal Administrasi **`https://administrasi.mentariku.org/`** $\to$ menu **Karyawan** $\to$ **Data Karyawan**.
2. Perhatikan kolom **`Face Biometrik`** pada tabel:
   - **Terverifikasi** (tombol garis hijau) $\to$ Sudah aktif.
   - **Menunggu Verifikasi** (tombol kuning) $\to$ Baru mendaftar, perlu dicek Admin.
   - **Belum Rekam** (tombol abu-abu) $\to$ Guru belum scan wajah di TemanMIS.
3. Klik tombol kuning **`Menunggu Verifikasi`** pada baris guru terkait.
4. Jendela pop-up akan menampilkan **Foto Sampel Wajah** yang diambil saat guru scan serta waktu perekamannya:
   - Jika wajah sesuai dan jelas $\to$ klik tombol hijau **`Setujui Wajah`**. Guru langsung bisa melakukan presensi biometrik.
   - Jika foto buram, gelap, tertutup benda, atau bukan wajah guru bersangkutan $\to$ klik **`Tolak & Reset`**.
5. Untuk guru yang sudah terverifikasi namun perlu mendaftar ulang (misal ganti HP/penampilan sangat berubah atau foto awal kurang bagus), klik tombol **`Terverifikasi`** $\to$ klik **`Reset Wajah`**. Data lama terhapus dan guru dapat merekam ulang 5 sudut di TemanMIS.
6. Notifikasi hasil persetujuan/reset akan tampil singkat di bagian atas-tengah layar sebagai *floating toast* dan **otomatis menghilang setelah ±3,2 detik**.

### 3.2 Memeriksa Foto Absen, Akurasi Wajah, & Peta (`Kehadiran Harian`)
1. Buka menu **Kehadiran Harian** dan filter tanggal yang diinginkan.
2. Pada kolom **Jam Masuk** maupun **Jam Keluar** tiap pegawai tersedia 3 ikon audit di bawah jam:
   - 📍 **Lihat Map**: Menampilkan titik koordinat lokasi guru saat absen dibandingkan titik lokasi sekolah.
   - 🖼️ **Lihat Foto Absen**: Menampilkan foto *selfie* presensi beserta badge status verifikasi biometrik:
     - **`Wajah Terverifikasi Cocok (Akurasi: XX%)`**
     - **`Wajah Tidak Cocok`**
   - 📝 **Lihat Catatan**: Menampilkan catatan yang ditulis guru saat absen.
3. Admin juga dapat mengubah status harian (`HHK` = Hadir Hari Kerja, `HBHK` = Hadir Bukan Hari Kerja, `TL` = Tugas Luar, `S` = Sakit, `I` = Izin, `TH` = Tidak Hadir, dll.) atau mengedit jam bila terjadi kendala teknis di lapangan.

### 3.3 Persetujuan Absen di Luar Jangkauan (`Menunggu Persetujuan`)
Jika guru melakukan presensi di luar radius GPS lokasi sekolah (misal sedang dinas atau sinyal bergeser):
1. Buka menu **Menunggu Persetujuan**.
2. Admin dapat mengecek lokasi di **Map**, memeriksa **Foto Absen + Akurasi Wajah**, dan membaca **Catatan**.
3. Klik ikon **`✓` (Setujui)** apabila absensi sah, atau **`✕` (Tolak)** apabila tidak disetujui.

---

# BAGIAN II — Panduan Konfigurasi & Alur Kerja Menu Kelola Penggajian

Menu **Penggajian** hanya dapat diakses melalui **Web Portal Administrasi (`https://administrasi.mentariku.org/`)** oleh **Admin / Superadmin / Bendahara / Keuangan** (tidak muncul di Web Portal Presensi Guru `https://presensi.administrasi.mentariku.org/`) dan terdiri dari **7 Submenu** yang tersusun berurutan sesuai alur kerja.

---

## Bab 4: Alur Penggajian Bulanan Secara Ringkas

### A. Pengaturan Awal *(Cukup Sekali di Awal, Diperbarui Hanya Bila Ada Perubahan Kebijakan/Pegawai)*
1. **[Pengaturan Aturan & Tarif]** — Set jam acuan Tier 1 (`06:45` + toleransi `3` menit = `06:48`), jam Tier 2 (`06:30`), batas telat (`3x`), nominal bonus, tarif uang makan, tarif masa kerja GTY, tunjangan wali kelas, dan rekening debit yayasan.
2. **[Master Gaji & Rekening]** — Lengkapi Status Kepegawaian (`GTY` / `Kontrak` / `Guru Ekstra` / `Karyawan`), Gaji Pokok, Status Wali Kelas, Jabatan & Tunjangan Struktural, Bank (`BRI` / `BSI`), Nomor Rekening, Atas Nama, dan Customer Reff.
3. **[Master Cabang Ekstra]** *(di dalam menu Manajemen Ekstra & Siswa)* — Pastikan cabang ekstra beserta Guru Pengampu, Tipe Honor (`Per Anak Lunas` / `Per Sesi` / `Per Kedatangan`), dan Tarif Standar sudah terdaftar.

### B. Rutinitas Bulanan Setiap Tutup Bulan (*Siklus Payroll*)
```
1. Pengaturan Aturan & Tarif
   └─► Tambahkan tanggal Agenda Sekolah (Raker/Rapor/Ujian) ke Kalender Hari Khusus (jika ada)

2. Manajemen Ekstra & Siswa
   ├─► Tab 1 (Ekstra Per Anak): Ketik jumlah anak lunas di Blok A + catat/lunasi tunggakan di Blok B
   └─► Tab 2 (Ekstra Per Sesi/Kedatangan): Catat jumlah sesi/kedatangan guru (multi-baris)

3. Periode & Hitung Gaji
   ├─► Buat Periode Baru (Pilih Bulan, Tahun, Tanggal Awal–Akhir Cut-Off, Hari Kerja Aktif)
   ├─► Klik ⚡ HITUNG OTOMATIS DARI PRESENSI
   └─► Input Penyesuaian Manual (Talangan Operasional, Kasbon, Transport, ANBK/TKA, dll.)

4. Rekonsiliasi & Balance
   └─► Pastikan Banner Hijau "BALANCE MATCHING: 100% KLOP" (Selisih Rp 0) & seluruh rekening siap

5. Kunci Final Periode
   └─► Klik "Kunci Final" (bisa dari Detail Periode atau Dashboard Rekonsiliasi)

6. Distribusi & Transfer Bank
   ├─► Slip Gaji & Rekapitulasi: Unduh Semua Slip (PDF A5), Unduh Rekapitulasi (PDF A4), atau per guru
   └─► Export Mutasi Bank: Unduh Excel (.xlsx) CMS BRI, CMS BSI, & Master Rekap Yayasan
```

---

## Bab 5: Pengaturan Aturan, Tarif, dan Kalender Hari Khusus

**Akses Menu:** `Penggajian` $\to$ `Pengaturan Aturan & Tarif`

Halaman ini terbagi menjadi **Kolom Kiri (Form Pengaturan Global)** dan **Kolom Kanan (Kalender Hari Khusus)**.

### 5.1 Card 1: Aturan Presensi 2-Tier & Bonus Kedisiplinan

| Parameter | Nilai Default | Penjelasan & Dampak Perhitungan |
|---|---|---|
| **Jam Masuk Acuan Standar (Tier 1)** | `06:45` WIB | Jam masuk standar guru/karyawan SDMIS (format `HH:MM`, contoh `06:45`). |
| **Toleransi Keterlambatan** | `3` Menit | Menit dispensasi di atas jam standar. Default `06:45` + `3` menit = **`06:48` WIB**. Kedatangan tepat hingga `06:48:00` masih dianggap tepat waktu. |
| **Jam Hadir Pagi Super Early (Tier 2)** | `06:30` WIB | Jam acuan kedatangan pagi lebih awal untuk bonus apresiasi tambahan (Tier 2). |
| **Batas Maksimal Pelanggaran / Bulan** | `3` Kali | Jumlah maksimal pelanggaran per bulan agar guru tetap berhak menerima bonus. Jika melebihi batas ini (`> 3` kali), bonus **hangus (Rp 0)**. |
| **Nominal Bonus Tier 1 (Tepat Waktu)** | `50000` (Rp 50.000) | Nominal bonus jika lolos evaluasi Tier 1. |
| **Nominal Bonus Tier 2 (Super Early)** | `50000` (Rp 50.000) | Tambahan bonus jika lolos evaluasi Tier 2. |

#### Bagaimana Mesin Menentukan Guru Mendapat Bonus Presensi?
1. **Kehadiran yang Dihitung**: Data diambil dari tabel absensi dalam rentang *Cut-Off* periode untuk hari masuk kerja berstatus **Hadir Hari Kerja (`HHK`)**, **Hadir Bukan Hari Kerja (`HBHK`)**, atau **Tugas Luar (`TL`)**. Pegawai harus memiliki minimal **1 hari hadir** untuk bisa memperoleh bonus presensi.
2. **Evaluasi Bonus Tier 1 (Rp 50.000)**:
   - Sistem menjumlahkan **Keterlambatan Datang (`> 06:48:00`)** ditambah **Kepulangan Lebih Awal / Pulang Cepat** (`jam_keluar < jadwal jam pulang` pada Pola Kerja guru tersebut di luar tanggal Kalender Hari Khusus).
   - Jika **`Total Pelanggaran Tier 1 ≤ 3 kali`** $\to$ Guru mendapat **Bonus Tier 1 (`Rp 50.000`)**.
   - Jika **`> 3 kali`** $\to$ Bonus Tier 1 **Hangus (Rp 0)** *(otomatis Bonus Tier 2 juga tidak cair)*.
3. **Evaluasi Bonus Tier 2 (+Rp 50.000)**:
   - Syaratnya guru **wajib lolos Tier 1**, DAN jumlah kedatangan **lewat dari jam `06:30:00`** tidak lebih dari **`3 kali`** dalam periode tersebut.
   - Jika memenuhi $\to$ Guru mendapat tambahan **Bonus Tier 2 (`Rp 50.000`)**, sehingga total bonus kedisiplinan menjadi **Rp 100.000,-**.

### 5.2 Card 2: Tarif Uang Makan, Masa Kerja & Tunjangan Jabatan

| Parameter | Nilai Default | Rumus & Ketentuan |
|---|---|---|
| **Uang Makan Guru Lama (> 3 Tahun)** | `5000` (Rp 5.000) `/ Hadir` | Dikalikan jumlah hari hadir fisik apabila masa kerja pegawai **lebih dari 3 tahun**. |
| **Uang Makan Guru Baru (≤ 3 Tahun)** | `2500` (Rp 2.500) `/ Hadir` | Dikalikan jumlah hari hadir fisik apabila masa kerja pegawai **kurang dari atau sama dengan 3 tahun**. |
| **Tunjangan Masa Kerja GTY (Per Tahun)** | `15000` (Rp 15.000) `/ Tahun` | **Khusus Guru Tetap Yayasan (`GTY`)**: `Jumlah Tahun Masa Kerja × Rp 15.000`. |
| **Tunjangan Wali Kelas (Bulanan)** | `25000` (Rp 25.000) `/ Bulan` | Otomatis ditambahkan bagi pegawai yang ditandai **Wali Kelas Aktif** di *Master Gaji & Rekening*. |

> **Penting Saat Mengisi Angka & Masa Kerja:**
> - Semua kolom nominal menggunakan format input angka bulat **tanpa tanda titik maupun koma** (tulis `50000`, bukan `50.000`).
> - **Masa Kerja (Tahun)** dihitung otomatis dari selisih `Tanggal Mulai Kerja` di **Data Karyawan** terhadap tanggal akhir *Cut-Off* periode.
> - **Uang Makan** hanya dikalikan hari **hadir fisik** (`HHK`, `HBHK`, `TL`); izin, sakit, cuti, atau tidak hadir tidak dihitung sebagai hari hadir uang makan.

### 5.3 Card 3: Rekening Sumber Operasional Yayasan (CMS Payroll)
- **Bank Sumber Payroll**: Pilih akun bank resmi yayasan (`Bank BRI`, `Bank BSI`, `Bank Mandiri`, atau `Bank BCA`).
- **Nomor Rekening Debit Yayasan**: Isi nomor rekening sumber dana yayasan (default: **`219701000399305`**). Nomor ini otomatis dimasukkan sebagai nilai **`DEBITACCOUNT`** pada baris kontrol file Export Mutasi Bank BRI CMS.

Setelah mengubah parameter di Card 1, 2, atau 3, klik tombol biru **`Simpan Seluruh Pengaturan`** di bagian bawah kolom kiri.

### 5.4 Kolom Kanan: Kalender Hari Khusus (*Waiver Pulang Lebih Awal*)
Digunakan untuk mendaftarkan tanggal kegiatan resmi sekolah (seperti Rapat Kerja, Pembagian Rapor, Ujian, atau agenda khusus) di mana guru diperbolehkan pulang lebih awal dari jadwal Pola Kerja normal tanpa dianggap pelanggaran pulang cepat:
1. Klik tombol **`+ Tambah`** di kanan atas panel **Kalender Hari Khusus**.
2. Pilih **Tanggal Agenda Sekolah** *(1 tanggal hanya bisa didaftarkan 1 kali)*.
3. Isi **Keterangan / Nama Agenda** (contoh: `Pembagian Rapor Semester Ganjil`).
4. Pilih **Perlakuan Absen Pulang**:
   - **Bebas Sanksi (Boleh Pulang Lebih Awal)** *(Rekomendasi)* $\to$ Guru yang pulang sebelum jadwal di tanggal ini **tidak terkena sanksi pulang cepat** pada perhitungan Bonus Tier 1.
   - **Tetap Wajib Mengikuti Jam Kerja Normal** $\to$ Catatan agenda tetap ada, namun jam pulang normal tetap berlaku.
5. Klik **`Simpan ke Kalender`**.
6. Untuk mengubah atau menghapus agenda, gunakan tombol ikon **Edit (pensil biru)** atau **Hapus (tempat sampah merah)** pada kolom **Aksi** di tabel kalender.

---

## Bab 6: Master Gaji dan Rekening Pegawai

**Akses Menu:** `Penggajian` $\to$ `Master Gaji & Rekening`

Menu ini mengatur komponen penghasilan tetap dan informasi rekening bank masing-masing guru/karyawan. Bagian atas menampilkan 4 kartu ringkasan (*Total Guru & Karyawan*, *Guru Tetap Yayasan [GTY]*, *Kontrak / Ekstra / Staff*, *Rekening Siap Transfer*).

### Cara Mengatur Profil Gaji & Rekening Guru
1. Cari nama guru pada tabel, lalu klik tombol **`Edit`** di kolom **Aksi**.
2. Modal **Edit Profil Gaji** akan terbuka dengan **2 Tab**:

#### Tab 1: `1. Profil Gaji & Jabatan`
| Field | Penjelasan Pengisian |
|---|---|
| **Status Kepegawaian** | Pilih salah satu: **Guru Tetap Yayasan (GTY)**, **Guru Kontrak**, **Guru Pengampu Ekstra**, atau **Karyawan / Staff Operasional**. Hanya status **GTY** yang otomatis menerima Tunjangan Masa Kerja (Rp 15.000 × tahun kerja). |
| **Gaji Pokok Bulanan (Rp)** | Isi nominal gaji pokok acuan per bulan (tulis angka bulat tanpa titik, misal `550000` atau `0` bagi guru ekstra yang hanya dibayar per anak/sesi). |
| **Penugasan Wali Kelas** | Pilih **Wali Kelas Aktif (+Rp 25.000)** atau **Bukan Wali Kelas (Rp 0)**. |
| **Nama Tugas / Jabatan Struktural** | Contoh: `Kepala SD`, `Waka Kurikulum`, `Kepala PAUD dan TK B MK`, `Waka Sarpras & Admin`. Akan tampil pada label jabatan dan slip gaji PDF. Kosongkan jika tidak ada. |
| **Nominal Tunjangan Struktural (Rp)** | Isi besaran tunjangan tetap untuk jabatan struktural di atas (isi `0` jika tidak ada). |
| **Tunjangan Khusus / Tetap Lainnya (Rp)** | Isi jika pegawai memiliki tunjangan rutin khusus bulanan di luar komponen standar (akan tercatat pada komponen *Apresiasi / Tunj. Khusus* di slip gaji). |

#### Tab 2: `2. Rekening Bank & CMS`
| Field | Penjelasan Pengisian |
|---|---|
| **Nama Bank** | Pilih bank tujuan transfer: **Bank BRI**, **Bank BSI (Syariah)**, **Bank Mandiri**, **Bank BCA**, atau **Bank BNI**. *(Pemilihan `Bank BSI` memisahkan penerima ke file Export BSI CMS sekaligus memberi kode kliring `BSMDIDJA` jika ditransfer lewat BRI CMS).* |
| **Nomor Rekening Bank** | Ketik nomor rekening **hanya angka tanpa spasi atau tanda strip** (contoh: `003501092708504`). Jika kosong, gaji pegawai dianggap **Tunai / Pending** pada preview export bank. |
| **Atas Nama Pemilik Rekening** | Isi nama pemilik sesuai buku tabungan *(terutama jika rekening yang dipakai milik pasangan/keluarga, misal rekening istri)*. Nama inilah yang dicetak di kolom penerima file Mutasi Bank. |
| **Kantor Cabang Bank** | Nama cabang bank (default: `Klaten`). |
| **Customer Reference CMS (Internet Banking)** | Kode referensi unik untuk unggah transfer bank (contoh: `MTNOVE001`). Jika dikosongkan, sistem otomatis membangkitkan kode urutan saat export bank. |

3. Klik **`Simpan Perubahan`**.

---

## Bab 7: Manajemen Ekstra dan Honor Pengampu (Sistem 2-Tab)

**Akses Menu:** `Penggajian` $\to$ `Manajemen Ekstra & Siswa`

Menu ini dirancang dengan **Arsitektur 2-Tab** yang memisahkan sistem pembayaran ekstra **Per Anak** (dengan pelacakan tunggakan *Carry-Over*) dan ekstra **Per Sesi / Kedatangan** (multi-baris pertemuan tanpa input nama siswa).

### 7.1 Mengelola Master Cabang Ekstra (`Master Cabang Ekstra`)
Sebelum mengisi rekap bulanan, pastikan seluruh cabang ekstra sudah dipetakan dengan benar:
1. Di halaman **Manajemen Ekstra & Honor Pengampu**, klik tombol **`Master Cabang Ekstra`** di pojok kanan atas.
2. Halaman menampilkan form di kolom kiri dan daftar cabang aktif di kolom kanan:
   - **Nama Cabang Ekstrakurikuler**: Misal `Panahan`, `Sepatu Roda`, `Renang`, `Tahfidz & Tasmi`.
   - **Guru Pengampu**: Pilih nama guru/karyawan yang berhak menerima honor cabang tersebut di slip gajinya.
   - **Tipe Honor**:
     - **`Per Anak Lunas`** $\to$ Cabang otomatis masuk ke **Tab 1** (dibayar berdasarkan jumlah anak yang lunas + pelunasan tunggakan *carry-over*).
     - **`Per Sesi`** atau **`Per Kedatangan`** $\to$ Cabang otomatis masuk ke **Tab 2** (dibayar per jumlah sesi atau kedatangan guru).
   - **Tarif Standar (Rp)**: Tarif per 1 anak, per 1 sesi, atau per 1 kedatangan.
   - **Keterangan Tambahan**: Catatan jadwal/ketentuan ekstra.
3. Klik **`Simpan Cabang Ekstra`**. Gunakan tombol **Edit** (pensil) atau **Hapus** (tempat sampah) pada daftar di sebelah kanan jika ingin memperbarui cabang.
   > **Perhatian:** Menghapus sebuah cabang ekstra juga akan menghapus riwayat rekap, catatan tunggakan, dan log sesi yang tertaut pada cabang tersebut.

### 7.2 Memfilter Bulan, Tahun, & Cabang
Pada bar filter di bagian atas **Manajemen Ekstra & Honor Pengampu**:
- Pilih **Filter Cabang Ekstrakurikuler** *(opsional, bisa semua cabang)*, **Bulan Periode**, dan **Tahun**, lalu klik **`Tampilkan`**.
- 4 Kartu KPI di atasnya akan otomatis menghitung: *Anak Ekstra Lunas (Tab 1)*, *Sesi & Kedatangan (Tab 2)*, *Tunggakan Belum Lunas*, dan *Total Honor Ekstra Cair* untuk bulan yang dipilih.

### 7.3 Tab 1: Ekstra Per Anak & Tunggakan Siswa
Tab ini terdiri dari **2 Blok**:

#### Blok A: Input Cepat Jumlah Anak Lunas *(Tanpa Input Nama Siswa)*
1. Pada tabel **Blok A**, admin cukup mengetikkan angka total anak yang sudah **lunas** pada kolom **`Jml Anak Lunas`** di baris cabang masing-masing (misalnya: `Panahan` = `12` anak).
2. Kolom **`Carry-Over (Blok B)`** otomatis menampilkan siswa tunggakan dari Blok B yang pelunasannya dicairkan ke bulan ini.
3. Kolom **`Total Honor Cair`** langsung menghitung secara *live*: `(Jml Anak Lunas × Tarif/Anak) + Nominal Carry-Over`.
4. Isi kolom **`Catatan`** bila perlu, lalu klik **`Simpan Rekap Lunas`** (atau `Simpan Perubahan Rekap`).

#### Blok B: Daftar Tunggakan Siswa Belum Lunas *(Piutang & Carry-Over)*
Blok B **khusus untuk mencatat nama siswa yang belum membayar** iuran ekstra di awal bulan, sehingga honor atas siswa tersebut **ditangguhkan** dan tidak ikut cair sebelum dibayar:
1. Klik tombol **`+ Catat Tunggakan Siswa`**.
2. Pilih **Cabang Ekstrakurikuler (Per Anak)** $\to$ kolom **Nominal Tagihan (Rp)** otomatis terisi sesuai tarif standar cabang (bisa disesuaikan jika perlu).
3. Isi **Nama Lengkap Siswa**, **Kelas**, **Bulan Tunggakan**, **Tahun**, serta **Catatan (Opsional)**, lalu klik **`Simpan Tunggakan`**. Status siswa otomatis menjadi **`BELUM LUNAS`** (*Honor ditangguhkan*).
4. **Ketika Wali Murid Melunasi Pembayaran (Pencairan *Carry-Over*)**:
   - Cari nama siswa di Blok B (bisa menggunakan kotak pencarian `Cari siswa / cabang...`).
   - Klik tombol hijau **`Lunasi`** pada baris siswa tersebut.
   - Pada modal konfirmasi pelunasan:
     - Pilih **Cairkan Honor ke Mukafaah Bulan** & **Tahun** (misal tunggakan bulan November baru dibayar Desember dan ingin dicairkan ke *Mukafaah Desember*, pilih `Desember` / `2026`).
     - Tentukan **Tanggal Bayar Siswa**.
     - Klik **`Konfirmasi Lunas`**.
   - Status siswa berubah menjadi **`LUNAS (Carry-Over)`** dan nominalnya otomatis ditambahkan ke **Blok A** cabang terkait pada bulan pencairan yang dipilih.
5. Jika terjadi salah klik pelunasan, klik tombol kuning **`Batalkan Lunas`** (`↶`) untuk mengembalikannya ke status tunggakan. Tersedia juga tombol **Edit** (`✎`) dan **Hapus** (`🗑`).

### 7.4 Tab 2: Rekap Sesi & Kedatangan Guru *(Tanpa Input Nama Siswa)*
Tab ini mengelola cabang ekstra bertipe **`Per Sesi`** maupun **`Per Kedatangan`** (misalnya *Renang*, *Tahfidz & Tasmi*):
1. Bagian atas menampilkan **Kartu Ringkasan Per Cabang / Pengampu** yang merangkum total sesi disetujui, nominal cair, serta sesi pending.
2. Untuk mencatat sesi atau kedatangan baru, klik **`+ Catat`** pada kartu cabang terkait, atau klik **`Catat Sesi / Kedatangan`** di header tabel log.
3. Isi form modal:
   - **Cabang Ekstra (Per Sesi / Kedatangan)**: Memilih cabang akan otomatis mengisi **Tarif per Sesi / Kedatangan (Rp)** sesuai Master Cabang (tetap dapat disesuaikan per baris bila ada tarif khusus, misal beda jenjang PAUD vs SD).
   - **Bulan Periode** & **Tahun**: Menentukan ke periode mukafaah bulan mana honor ini akan masuk.
   - **Tanggal (Opsional)**: Isi tanggal pertemuan jika ingin mencatat log per tanggal, atau kosongkan bila langsung merekap gabungan per kelompok (misal 1 baris `17` kedatangan PAUD dan 1 baris lagi `4` kedatangan SD).
   - **Jumlah Sesi / Kedatangan** & **Tarif per Sesi / Kedatangan (Rp)**: Panel **Estimasi Total Honor Baris Ini** akan otomatis menghitung perkaliannya.
   - **Keterangan**: Misalnya `Tahfidz PAUD 17x` atau `Renang Putra Tanggal 12 Nov`.
   - **Status**:
     - **`Disetujui (Cair)`** $\to$ Langsung ikut dihitung cair ke slip gaji guru pengampu di bulan tersebut.
     - **`Pending`** $\to$ Ditahan/dicatat terlebih dahulu dan belum masuk total honor cair.
4. Klik **`Simpan Catatan Sesi`**. Tabel mendukung pencatatan **multi-baris** untuk cabang yang sama dalam sebulan, dan setiap baris dapat di-Edit atau Dihapus.

---

## Bab 8: Periode, Hitung Gaji, dan Penyesuaian Manual

**Akses Menu:** `Penggajian` $\to$ `Periode & Hitung Gaji`

### 8.1 Membuat Periode Penggajian Baru
1. Klik tombol **`Buat Periode Baru`** di kanan atas.
2. Isi form modal:
   - **Bulan Penggajian** & **Tahun** *(setiap kombinasi Bulan + Tahun hanya dapat memiliki 1 periode aktif; jika sudah pernah dibuat, sistem akan mengarahkan langsung ke halaman rincian periode tersebut)*.
   - **Nama Label Periode**: Contoh `Mukafaah Desember 2026` *(jika dikosongkan, otomatis dibuat dengan format `Mukafaah <Bulan> <Tahun>`)*.
   - **Tanggal Awal Cut-Off** & **Tanggal Akhir Cut-Off**: Tentukan rentang tanggal evaluasi presensi (`tx_absensi`), standar tanggal 1 s/d tanggal 30/31 bulan terkait.
   - **Total Hari Kerja Aktif (Hari)**: Jumlah hari operasional sekolah dalam bulan tersebut (default: `20` hari).
3. Klik **`Buat Periode & Lanjut`**. Status awal periode adalah **`DRAFT`**.

### 8.2 Menjalankan Perhitungan Otomatis (`⚡ HITUNG OTOMATIS DARI PRESENSI`)
Setelah berada di halaman detail periode (atau klik **`Rincian Gaji`** dari daftar periode):
1. Pastikan pengaturan aturan, master gaji, Kalender Hari Khusus, dan data Manajemen Ekstra untuk bulan terkait sudah diisi lengkap.
2. Klik tombol kuning **`⚡ HITUNG OTOMATIS DARI PRESENSI`**.
3. Dalam satu proses otomatis, mesin kalkulasi memproses seluruh pegawai aktif (`Status = Aktif`) untuk:
   - Menarik **Gaji Pokok**, **Tunjangan Struktural**, **Tunjangan Wali Kelas**, dan **Tunjangan Khusus Tetap**.
   - Menghitung **Masa Kerja** hingga tanggal akhir cut-off serta **TMK** (khusus `GTY`).
   - Membaca riwayat presensi `HHK`, `HBHK`, `TL` dalam rentang cut-off untuk menghitung **Hari Hadir**, **Uang Makan**, jumlah **Telat > 06.48**, **Pulang Cepat** (mengecualikan Kalender Hari Khusus), **Datang > 06.30**, serta kelulusan **Bonus Presensi Tier 1 & Tier 2**.
   - Menghitung **Honor Ekstra Lunas** (Rekap Tab 1 Blok A + Pelunasan *Carry-Over* Blok B + Sesi `Disetujui` Tab 2) untuk bulan & tahun periode tersebut.
   - Mempertahankan item **Penyesuaian Manual** yang sudah diinput pada periode ini dan memperbarui **Penghasilan Kotor**, **Potongan**, serta **Take Home Pay (THP)** tiap pegawai.
4. Status periode otomatis berubah menjadi **`DIHITUNG`**.
   > **Tips Penting:** Apabila setelah klik Hitung Otomatis ternyata masih ada data Ekstra, Hari Khusus, Master Gaji, atau koreksi jam Kehadiran Harian yang baru diubah, **klik kembali tombol `⚡ HITUNG OTOMATIS DARI PRESENSI`** (selama periode belum dikunci `FINAL`) agar seluruh angka slip termutakhirkan.

### 8.3 Menginput Penyesuaian Manual (`Talangan / Kasbon / Transport / dll.`)
Untuk komponen di luar perhitungan otomatis (penggantian uang talangan operasional sekolah, potongan kasbon/cicilan, uang transport luar kota, insentif kegiatan khusus, dll.):
1. Klik **`+ Penyesuaian Manual (Talangan / Kasbon)`** di atas tabel, atau klik tombol **`+ Adjust`** pada kolom **Aksi** di baris guru yang bersangkutan *(otomatis memilih guru tersebut)*.
2. Lengkapi form:
   - **Pilih Guru / Pegawai**.
   - **Jenis Penyesuaian**:
     - **`Penambahan (+ Penghasilan)`** $\to$ menambah penghasilan kotor dan THP.
     - **`Potongan (- Potong Gaji)`** $\to$ masuk ke total potongan dan mengurangi THP.
   - **Kategori Penyesuaian**:
     - `Talangan Operasional Sekolah`
     - `Potongan Kasbon / Pinjaman`
     - `Tunjangan Transport Luar Kota / Klaten`
     - `Insentif ANBK / TKA / Data`
     - `Apresiasi / Tunjangan Khusus`
     - `Lain-lain`
   - **Keterangan Penyesuaian**: Contoh `Talangan servis mobil jemputan` atau `Transport Klaten 2x`.
   - **Nominal Penyesuaian (Rp)**: Angka bulat tanpa titik.
3. Klik **`Simpan Penyesuaian`**. Nominal **Take Home Pay (THP)** guru dan **Total Pengeluaran Periode** langsung diperbarui secara otomatis.
4. Untuk menghapus item penyesuaian yang keliru, klik ikon **`×`** merah di sebelah kanan keterangan item pada kolom *Penyesuaian*.

### 8.4 Mengunci Final Periode (`Kunci Final`)
Apabila seluruh perhitungan, penyesuaian, dan audit saldo sudah benar-benar final:
1. Klik tombol **`Kunci Final`**, lalu konfirmasi **`Ya, Kunci Final`**.
2. Status periode berubah menjadi **`FINAL`** (tombol hitung otomatis, penyesuaian per baris, dan hapus penyesuaian akan terkunci untuk menjaga keutuhan arsip pembukuan sebelum pencairan).

---

## Bab 9: Rekonsiliasi dan Balance Matching

**Akses Menu:** `Penggajian` $\to$ `Rekonsiliasi & Balance`

Menu ini berfungsi sebagai meja pemeriksaan akhir (*audit 3-arah*) bagi Bendahara/Kepala Sekolah sebelum dana dicairkan ke rekening guru:

1. **Pilih Periode** pada dropdown di kanan atas.
2. **Periksa Hero Verification Banner & 3 Pilar Audit Balance**:
   - **1. Total Tabel Periode**: Total pengeluaran yang tercatat pada header periode.
   - **2. Total Akumulasi Slip Guru**: Penjumlahan aktual **Take Home Pay (THP)** seluruh slip guru pada periode tersebut.
   - **3. Total Payroll Mutasi Bank**: Total seluruh nominal pada distribusi perbankan (BRI + BSI + Tunai/Lainnya).
   - **Selisih / Variance**: Jika **`Rp 0`** dan data terhitung ada, muncul banner hijau **`BALANCE MATCHING: 100% KLOP`**.
   > Jika muncul banner merah bertuliskan **`TERDAPAT SELISIH BALANCE`**, berarti total pada header periode tidak sama dengan jumlah slip rincian (periksa kembali di *Periode & Hitung Gaji* dan jalankan hitung ulang, kecuali untuk periode benchmark November 2026 yang memiliki tombol **`Sinkronkan & Seimbangkan`**).
3. **Periksa 3 Kartu Distribusi Perbankan**:
   - **Bank BRI**: Jumlah rekening dan total transfer menuju nasabah Bank BRI (beserta *Debit Account Yayasan*).
   - **Bank BSI**: Jumlah rekening dan total transfer menuju nasabah Bank BSI.
   - **Cash / Rekening Belum Terdaftar**: Jika angkanya `> 0` (*Perlu Dilengkapi*), artinya masih ada pegawai pada periode tersebut yang belum diisi nomor rekeningnya di menu **Master Gaji & Rekening**.
4. **Periksa Matrix Komponen & Tabel Audit Rincian**:
   - Tersedia tabel rekap seluruh komponen yayasan dan rincian per guru, serta tombol pintas **`Kunci Final`**, **`Unduh Rekapitulasi`**, **`Unduh Semua Slip`**, dan **`Menu Export Bank`**.

---

## Bab 10: Slip Gaji dan Rekapitulasi (Unduh PDF Resmi)

**Akses Menu:** `Penggajian` $\to$ `Slip Gaji & Rekapitulasi`

Seluruh tombol pada menu ini menghasilkan **unduhan file PDF langsung** berformat formal hitam-putih lengkap dengan **Kop Resmi Yayasan Mentari Mandiri Sejahtera — SD Mentari Islamic School (SDMIS)**, logo sekolah, garis tabel tegas, dan format huruf tebal terstruktur.

1. Pilih **Periode** pada dropdown di bagian kanan atas.
2. Gunakan salah satu tombol unduh sesuai kebutuhan:

| Tombol / Aksi | Format & Ukuran | Isi Dokumen PDF |
|---|---|---|
| **`Unduh Semua Slip`** *(tombol biru di atas)* | **PDF A5 Portrait** *(Multi-halaman, 1 halaman per guru)* | Mengunduh 1 file PDF (`Slip_Mukafaah_Semua_<Periode>.pdf`) berisi seluruh slip gaji semua pegawai untuk periode terpilih. Siap cetak massal atau dipotong per lembar A5. |
| **`Unduh Rekapitulasi`** *(tombol hijau di atas)* | **PDF A4 Landscape** | Mengunduh laporan pembukuan yayasan (`Rekapitulasi_Mukafaah_<Periode>.pdf`) berisi 14 kolom komponen gaji seluruh guru, baris **GRAND TOTAL YAYASAN**, kotak **Terbilang Total Disbursement**, serta kolom tanda tangan **Kepala SD Mentari Islamic School** (`Guruh Suasana Eddy, S.Pd`) dan **Bendahara Yayasan** (`Dewi Fatmala Sari, S.Pd`). |
| **`Unduh File`** *(kolom **`Aksi`** tiap baris guru)* | **PDF A5 Portrait** *(1 halaman)* | Mengunduh slip gaji perorangan (`Slip_Mukafaah_<Nama>_<Bulan>_<Tahun>.pdf`) berisi No. Slip, NIP/ID, Jabatan, Status Kerja, tabel **I. Penerimaan/Hak** vs **II. Potongan**, kotak **Mukafaah Bersih Diterima (Take Home Pay)** beserta kalimat **Terbilang Rupiah**, rincian rekening pencairan + Ref, serta kolom tanda tangan **Penerima Mukafaah** dan **Bendahara Yayasan**. |

---

## Bab 11: Export Mutasi Bank (BRI CMS, BSI CMS, dan Master Excel)

**Akses Menu:** `Penggajian` $\to$ `Export Mutasi Bank`

Menu ini menyiapkan file mutasi transfer massal yang siap dibuka rapi di Microsoft Excel maupun diunggah ke portal *Corporate Internet Banking* (CMS).

1. Pilih **Periode** pada dropdown di kanan atas.
2. Periksa tabel **Preview Daftar Transfer Rekening Payroll** di bagian bawah untuk memastikan seluruh pegawai penerima transfer sudah berstatus **`Siap`** (nomor rekening sudah terisi dengan benar).
3. Unduh berkas sesuai kebutuhan pada **3 Kartu Export** yang tersedia:

| Kartu | File Utama (`.xlsx`) | Opsi Sekunder | Penjelasan Struktur File |
|---|---|---|---|
| **1. Bank BRI CMS** | **`Unduh File CMS BRI (Excel)`** (`Payroll_CMS_BRI_SDMIS_<MM>_<YYYY>.xlsx`) | `Unduh CSV Mentah (.csv)` | Memuat seluruh pegawai periode terpilih dengan kolom resmi: `NO`, `NAMA` (atas nama rekening kapital), `ACCOUNT`, `AMOUNT`, `Email`, `CUSTOMERREFF`, `BENEFICIARY BANK` (otomatis terisi **`BSMDIDJA`** untuk penerima rekening Bank BSI), `BENEFICIARY ADDRESS`. Di bagian bawah otomatis disertakan 5 baris kontrol CMS: **`COUNT`**, **`TOTAL`**, **`CHECK`**, **`VALUEDATE (DDMMYYYY)`**, dan **`DEBITACCOUNT`** (mengikuti Nomor Rekening Debit Yayasan di *Pengaturan Aturan & Tarif*). |
| **2. Bank BSI CMS** | **`Unduh File CMS BSI (Excel)`** (`Payroll_CMS_BSI_SDMIS_<MM>_<YYYY>.xlsx`) | `Unduh CSV Mentah (.csv)` | Khusus memfilter dan mengekspor pegawai pemilik rekening **`BSI`** yang nomor rekeningnya sudah terisi, berisi kolom: `NO`, `BENEFICIARY_NAME`, `BENEFICIARY_ACCOUNT`, `AMOUNT`, `BANK_NAME`, `CUSTOMER_REFF`, `REMARKS`, dan baris total `TOTAL BSI`. |
| **3. Master Excel** | **`Unduh Master Rekap (Excel)`** (`Master_Payroll_SDMIS_<MM>_<YYYY>.xlsx`) | `Unduh CSV Mentah (.csv)` | Arsip pembukuan yayasan lengkap dalam **27 kolom** (NIP, Nama, Status, Masa Kerja, seluruh komponen hak & potongan, hingga data lengkap rekening bank) plus baris `GRAND TOTAL`. |

> **Keunggulan Format Excel (`.xlsx`) Sistem Baru:** Seluruh file `.xlsx` sudah dibuat bergaris tabel (*border*) penuh, baris header terkunci (*freeze header*), lebar kolom otomatis rapi, serta kolom nomor rekening, NIP, dan *Customer Reff* diformat sebagai **Teks (`@`)** sehingga nomor rekening panjang (misal 15 digit) **tidak berubah menjadi angka ilmiah (`6.9E+14`)** dan angka `0` di depan nomor rekening tidak hilang saat dibuka di Excel.

---

# BAGIAN III — Lampiran & Pemecahan Masalah

## Bab 12: Tanya Jawab dan Pemecahan Masalah (*Troubleshooting*)

### A. Seputar Face Recognition & Presensi
1. **Kamera gagal dibuka / muncul pesan "Izin Kamera Dibutuhkan" di HP atau Laptop guru.**
   - Pastikan akses melalui alamat `https://presensi.administrasi.mentariku.org/` (memakai `https://`, bukan `http://`).
   - Klik ikon gembok / pengaturan situs di bilah alamat browser Chrome/Safari $\to$ ubah izin **Kamera** dan **Lokasi** menjadi **Izinkan (*Allow*)**, lalu muat ulang halaman.
   - Tutup aplikasi lain yang mungkin sedang memakai kamera (WhatsApp Web video call, Zoom, dll.).
2. **Wajah guru asli tertolak atau radar terus merah saat Absen Masuk.**
   - Pastikan guru berdiri di tempat cukup terang dan tidak membelakangi matahari/lampu (*backlight*).
   - Lepaskan masker atau kacamata hitam/tebal yang menutup area mata dan hidung.
   - Jika saat pendaftaran awal guru memakai foto gelap/buram atau kondisi penampilan berbeda jauh, Admin dapat masuk ke **Karyawan -> Data Karyawan**, klik tombol `Terverifikasi` pada nama guru tersebut, lalu klik **`Reset Wajah`**. Minta guru melakukan scan ulang 5 sudut di tempat terang, kemudian Admin klik **`Setujui Wajah`**.
3. **Guru sudah scan 5 sudut, tetapi saat mau absen muncul "Menunggu Verifikasi Admin".**
   - Artinya Admin belum menyetujui data wajah guru tersebut. Buka **Karyawan -> Data Karyawan**, cari status kuning **`Menunggu Verifikasi`**, periksa foto sampelnya, lalu klik **`Setujui Wajah`**.
4. **Menu/halaman terlihat masih memakai tampilan lama setelah ada update sistem.**
   - Lakukan *Hard Refresh* di browser (`Ctrl + Shift + R` di Windows atau tarik layar / bersihkan *cache* browser di HP).

### B. Seputar Penggajian (*Mukafaah*)
1. **Guru sudah rutin absen pakai Face Recognition, tapi di Detail Periode jumlah "Hadir" masih 0 atau tidak sesuai.**
   - Periksa rentang **Tanggal Awal Cut-Off** dan **Tanggal Akhir Cut-Off** pada Periode tersebut apakah sudah mencakup tanggal absen berjalan.
   - Periksa di menu **Kehadiran Harian** bahwa status harian guru tersebut tercatat sebagai hadir (`HHK`, `HBHK`, atau `TL`).
   - Pastikan tombol **`⚡ HITUNG OTOMATIS DARI PRESENSI`** sudah diklik ulang setelah data absensi masuk.
2. **Guru merasa datang selalu sebelum jam 06.45, tetapi Bonus Presensi Tier 1 tetap Hangus.**
   - Bonus Tier 1 menghitung **Total Pelanggaran = Keterlambatan Datang (`> 06:48`) + Pulang Cepat** (`jam_keluar < jadwal jam pulang` pada Pola Kerja guru).
   - Jika sekolah pada tanggal tertentu memulangkan guru lebih awal (misal Raker/Rapor/Ujian), Admin wajib mendaftarkan tanggal tersebut di **Pengaturan Aturan & Tarif -> Kalender Hari Khusus** dengan status **`Bebas Sanksi`**, lalu klik ulang **`⚡ HITUNG OTOMATIS DARI PRESENSI`**.
3. **Honor guru Ekstrakurikuler tidak masuk saat Hitung Otomatis.**
   - Cek **Manajemen Ekstra & Siswa -> Master Cabang Ekstra**: pastikan **Guru Pengampu** sudah dipilih sesuai nama guru penerima, dan **Tipe Honor** sudah tepat (`Per Anak Lunas` vs `Per Sesi`/`Per Kedatangan`).
   - Jika bertipe **`Per Anak Lunas`**: pastikan jumlah anak lunas di **Tab 1 Blok A** sudah diisi & disimpan pada **Bulan dan Tahun** yang sama dengan Periode Gaji (atau tunggakan Blok B sudah di-**Lunasi** dengan pilihan **Bulan Cair** sesuai Periode Gaji).
   - Jika bertipe **`Per Sesi` / `Per Kedatangan`**: pastikan baris log di **Tab 2** berstatus **`Disetujui (Cair)`** (bukan `Pending`) dan berada di **Bulan & Tahun** periode terkait.
   - Setelah memperbarui data ekstra, klik ulang **`⚡ HITUNG OTOMATIS DARI PRESENSI`** di menu **Periode & Hitung Gaji**.
4. **Setelah klik "Kunci Final", ternyata masih ada nilai yang perlu dikoreksi.**
   - Mode `FINAL` berfungsi mengunci arsip periode agar tidak berubah tidak sengaja sebelum transfer bank. Karena itu, pastikan audit di **Rekonsiliasi & Balance** sudah 100% klop (`Rp 0` selisih) dan semua penyesuaian/ekstra sudah beres sebelum mengklik **`Kunci Final`**. *(Jika terlanjur dikunci dan sangat darurat perlu hitung ulang, hubungi Tim IT Admin untuk membuka kunci status periode di database).*
5. **Di menu Export Mutasi Bank, ada pegawai masuk kolom Tunai/Pending meskipun sudah punya rekening.**
   - Buka **Penggajian -> Master Gaji & Rekening** $\to$ klik **`Edit`** pada pegawai tersebut $\to$ buka tab **`2. Rekening Bank & CMS`** $\to$ pastikan **Nomor Rekening Bank** terisi angka dengan benar (tanpa spasi/strip) dan **Simpan Perubahan**.

---

## Bab 13: Referensi Aktivasi Awal dan Diagnostik *(Khusus Tim IT)*

Bagian ini **tidak perlu dilakukan dalam penggunaan harian**. Hanya digunakan saat instalasi perdana di server baru atau pemeriksaan teknis oleh tim IT:

1. **Inisialisasi Struktur Database (Sekali Klik via Browser):**
   - **Migrasi Biometrik Wajah**: `https://administrasi.mentariku.org/migrate_face` *(membuat tabel `m_pegawai_face`, kolom `is_face_registered` di `m_pegawai`, kolom audit `face_similarity_score` & `face_status` di `tx_absensi`, serta folder `assets/uploaded/faces/`)*.
   - **Migrasi Modul Penggajian**: `https://administrasi.mentariku.org/migrate_payroll` *(membuat 8 tabel inti gaji, mendaftarkan parent & 7 submenu `Penggajian`, dan mengisi pengaturan default + master awal)*.
2. **Suite Diagnostik Biometrik (`/test_biometric`):**
   - Akses `https://administrasi.mentariku.org/test_biometric` untuk memeriksa kesehatan 4 komponen database, izin tulis (*writable*) folder `assets/uploaded/faces/`, status model AI, serta melakukan uji kecocokan kamera langsung terhadap wajah guru terdaftar sebelum operasional.
3. **Persyaratan Ekstensi PHP Server (hPanel Hostinger / Server Production):**
   - Ekstensi **`gd`** wajib aktif agar logo resmi SDMIS muncul pada kop dokumen PDF Slip Gaji & Rekapitulasi, serta fallback *watermark* foto tugas Marbot/OB.
   - Ekstensi **`curl`** dan **`openssl`** wajib aktif untuk otorisasi OAuth 2.0, *streaming upload* ke Google Drive API v3, serta enkripsi token AES-256-CBC.
   - Ekstensi **`zip`** dianjurkan aktif untuk pembuatan file Excel `.xlsx` *(sistem juga dilengkapi fallback pure-PHP apabila ekstensi `zip` sedang tidak aktif)*.
   - Folder `assets/uploaded/faces/`, `assets/uploaded/users/`, dan `application/cache/` harus memiliki izin tulis (*writable*).

---

## 🕌 Bab 14: Pemantauan Tugas Marbot & OB, Kamera Real-Time Google Drive, & Gaji Per Pekerjaan

Modul **Tugas Marbot & OB** mengintegrasikan pemantauan tugas kebersihan/operasional harian, pelaporan **Ibadah 5 Waktu** (Muadzin & Imam Rawatib), arsip foto *real-time* langsung ke **Google Drive** (0 byte tersimpan permanen di disk VPS/Hosting), alur persetujuan laporan telat oleh Admin, serta perhitungan gaji dinamis skema ***Pay-Per-Task* (`per_pekerjaan`)** dan **`kombinasi`**. Seluruh alur berjalan penuh pada sistem SDMIS & Portal TemanMIS **tanpa ketergantungan WA Gateway**.

### 14.1 Setup Awal Google Drive OAuth 2.0 (Sekali Saja)
Agar foto bukti tugas Marbot & OB tersimpan rapi di Google Drive sekolah/masjid tanpa membebani kapasitas hosting:
1. Buka [Google Cloud Console](https://console.cloud.google.com/) dan buat/pilih Project (misalnya `SDMIS Drive Storage`).
2. Aktifkan **Google Drive API** pada menu **APIs & Services -> Library**.
3. Pada **Google Auth Platform / OAuth Consent Screen**, pilih tipe *External* (tambahkan akun Google admin/pengelola sebagai *Test User* jika aplikasi belum dipublish ke status Production, atau publish aplikasi agar *refresh token* tidak kedaluwarsa tiap 7 hari).
4. Buat kredensial **OAuth 2.0 Client ID** tipe **Web Application**:
   - **Authorized redirect URIs (Production):** `https://administrasi.mentariku.org/operasional/setting/gdrive_callback`
   - **Authorized redirect URIs (Local XAMPP, opsional):** `http://localhost/mis_dev/sdmis/operasional/setting/gdrive_callback`
5. Masuk ke Portal Admin **Tugas Marbot & OB -> Pengaturan Drive & Unit** (`operasional/setting/`):
   - Masukkan **Google Client ID**, **Client Secret**, dan nama folder root Drive (bawaan: `Arsip_Tugas_SDMIS`). Klik **Simpan Kredensial**.
   - Klik tombol **Hubungkan Google Drive**, login dengan akun Google penyimpanan arsip sekolah/masjid, dan izinkan akses (`drive.file` & `userinfo.email`).
   - Klik **Tes Koneksi Drive** untuk memastikan status **Terhubung** dan kuota Drive terbaca.
   - Foto otomatis tersusun ke folder `/Arsip_Tugas_SDMIS/<YYYY-MM>/<YYYY-MM-DD>_<Slug_Unit>/<HHii>_<Petugas>_<Tugas>.jpg`.

### 14.2 Konfigurasi Unit, Kebijakan Portal, Kalender, & Master Tugas
1. **Pengaturan Drive & Unit (`operasional/setting/`)**:
   - **Kebijakan Kamera, Approval & Portal**: Atur mode persetujuan tugas tepat waktu (`auto_approve` atau `manual_approve`), batas akhir lapor harian (bawaan `23:59`), aktif/nonaktif *watermark* otomatis, lebar maks gambar & kualitas JPEG, visibilitas estimasi honor di portal pegawai, serta izin tambah **Custom Tugas**.
   - **Unit Operasional**: Kelola unit lokasi kerja (bawaan tersedia *Masjid Al Mahabbah* dengan Ibadah 5 Waktu aktif, dan *Area Sekolah SD & PAUD MIS*), hari aktif unit, serta pilihan apakah unit mengikuti kalender libur sekolah SDMIS.
   - **Kalender Libur & Jam Khusus Operasional**: Atur tanggal libur atau jam khusus spesifik per unit atau per petugas (misalnya libur shift individu atau jam masuk khusus Ramadan/ujian).
2. **Master Tugas & Jadwal (`operasional/master_tugas/`)**:
   - **Tab 1 — Master Tugas Kebersihan & OB**:
     - Kelola daftar tugas harian atau mingguan per unit dan gunakan filter **Unit** serta **Filter per Petugas** untuk memeriksa daftar tugas milik masing-masing individu.
     - **Penugasan Dinamis Per-Orang**: Admin dapat menugaskan tugas ke **Tim Unit** (berdasarkan peran `marbot`, `ob`, atau `semua`) maupun **Khusus Petugas Spesifik** (centang 1 atau lebih petugas sehingga tugas tiap Marbot maupun OB bisa dibuat berbeda-beda), serta memilih **Aturan Klaim Selesai** (`1 Laporan Bersama` vs `Tiap Petugas Wajib Lapor Sendiri`).
     - **Pengaturan Jam Tugas Opsional**: Admin dapat memilih apakah tugas **Wajib Sesuai Rentang Jam** (menggunakan 4 zona waktu: terkunci sebelum jam mulai, tepat waktu, toleransi, & lapor telat perlu ACC) atau bersifat **Opsional / Fleksibel Sepanjang Hari** (langsung terbuka sepanjang hari tanpa penguncian jam & tanpa status telat), serta mengisi **Tarif Honor Tepat Waktu** dan **Tarif Honor Telat**.
   - **Tab 2 — Jadwal & Tarif Ibadah 5 Waktu**: Atur jam buka-tutup, toleransi, kebijakan lewat jam, kebijakan foto (bawaan `wajib_foto`), dan tarif honor untuk **Subuh, Dzuhur, Ashar, Maghrib, & Isya**.
   - **Tab 3 — Petugas Marbot / OB & Imam**: Daftarkan pegawai dari `m_pegawai` sebagai `marbot`, `ob`, atau `keduanya` beserta unit kerjanya, serta tambahkan daftar **Master Imam** (pegawai internal maupun ustadz eksternal).

### 14.3 Pengaturan Skema Gaji *Pay-Per-Task* (`per_pekerjaan`)
Pada menu **Penggajian -> Master Gaji & Rekening** (`gaji/karyawan/`), Admin dapat mengatur kolom **Skema Gaji** untuk setiap petugas Marbot/OB:
- **Reguler**: Perhitungan gaji pokok, tunjangan, bonus kedisiplinan, & potongan presensi standar SDMIS.
- **Per Pekerjaan (*Pay-Per-Task*)**: Sistem otomatis mematikan komponen gaji tetap/tunjangan makan/bonus/potongan alfa presensi reguler *(dapat dikustomisasi lewat saklar komponen)*; penghasilan bersih bersumber dari total **Honor Tugas & Ibadah Valid (`disetujui`)** pada periode terkait. Tugas yang terlewat atau ditolak bernilai **Rp 0**.
- **Kombinasi**: Menggabungkan komponen gaji pokok/tunjangan dengan tambahan **Honor Tugas Marbot/OB** di Slip Gaji A5 dan Rekapitulasi Penggajian.

### 14.4 Alur Kerja Petugas di Portal `https://presensi.administrasi.mentariku.org/`
1. **Tampilan Khusus Marbot & OB**: Petugas login menggunakan akun masing-masing *(1 HP per petugas)* pada `https://presensi.administrasi.mentariku.org/`. Begitu sistem mendeteksi akun terdaftar di menu **Petugas Marbot / OB & Imam**, Beranda otomatis berubah menjadi **Mode Portal Khusus Marbot / OB** (grid presensi guru standar seperti *Absen Istirahat* dan *Absen S.Istirahat* disembunyikan). Akun **OB murni** hanya melihat daftar tugas OB/kebersihan (tanpa kartu Ibadah 5 Waktu), sedangkan **Marbot / Keduanya** melihat kartu **Ibadah 5 Waktu** beserta daftar tugasnya.
2. **Akses Tetap untuk Presensi, Izin, & Riwayat**: Pada header Portal Marbot / OB tetap tersedia 4 tombol cepat: **Absen Masuk**, **Absen Pulang** *(terintegrasi kamera Face ID & GPS)*, **Ajukan Izin**, dan **Riwayat** (selain bilah tab di bagian bawah layar).
3. **4 Zona Waktu Pengerjaan (WIB) & Tugas Fleksibel**:
   - **Tugas Fleksibel (Jam Opsional)**: Jika admin mengatur *Opsional / Fleksibel Sepanjang Hari*, tombol **Kerjakan** langsung aktif kapan saja pada hari berjalan tanpa menunggu jam buka dan tanpa penalti terlambat.
   - **Terkunci (Belum Waktunya)**: Untuk tugas/sholat berjadwal jam, tombol dikunci hingga memasuki `jam_mulai`.
   - **Aktif Tepat Jadwal**: Tombol terbuka; petugas menjepret bukti foto secara langsung.
   - **Lapor Telat (Lewat Jam Batas)**: Jika kebijakan adalah `izinkan_telat_acc` dan belum melewati `batas_akhir_telat`, tombol tetap dapat diklik sebagai **Lapor Telat**. Petugas wajib mengisi alasan keterlambatan serta melampirkan foto langsung untuk masuk ke antrean **Persetujuan Admin** *(honor menunggu ACC)*.
   - **Terlewat (Hangus)**: Melewati batas harian / berganti hari tanpa laporan -> bernilai **Rp 0**.
4. **Kamera Real-Time Tanpa Galeri & Wajib Foto Ibadah 5 Waktu**:
   - Aplikasi membuka stream kamera perangkat secara langsung (disertai tombol balik kamera depan/belakang) dan menempelkan *watermark* otomatis (Unit, Tanggal/Jam WIB, Nama Petugas, Judul Tugas, serta penanda `[TELAT]` jika terlambat). Tidak ada tombol pilih file dari galeri.
   - Untuk **Ibadah 5 Waktu**, petugas wajib memilih **Muadzin**, **Imam Rawatib**, dan mengambil foto langsung (sebelum/sesudah sholat) sebagai bukti sah.

### 14.5 Monitoring Harian, Persetujuan Admin, & Rekap Laporan
- **Monitoring Harian (`operasional/monitoring/`)**: Lihat progres Ibadah 5 Waktu & Kebersihan per tanggal dan unit, buka bukti foto langsung di Google Drive, ekspor PDF Harian, atau klik **Salin Rekap Harian** untuk dibagikan manual secara ringkas.
- **Persetujuan Tugas Telat (`operasional/approval/`)**: Topbar Header Admin menampilkan lencana (*badge*) jumlah laporan telat yang menunggu ACC (`Tugas Telat Marbot & OB`). Admin dapat meninjau alasan & bukti foto Google Drive lalu menyetujui (**Tarif Penuh** atau **Tarif Telat**), menolak (**Rp 0**), atau menyetujui banyak data sekaligus (*Bulk Approve*).
- **Rekap & Kinerja Tugas (`operasional/rekap/`)**: Pantau rekap ketepatan waktu dan akumulasi honor per petugas dalam rentang tanggal serta ekspor ke **PDF** maupun **Excel `.xlsx`**.

---

*Dokumen Panduan Pengguna Sistem SDMIS — Disusun sesuai modul aktif portal administrasi SD Mentari Islamic School & aplikasi presensi TemanMIS.*
