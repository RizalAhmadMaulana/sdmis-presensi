# Panduan Migrasi & Deployment Update (Localhost ke Production Hostinger)

**Proyek:** SD Mentari Islamic School — Portal SDMIS (`https://sdmis.sch.id`) & TemanMIS Presensi (`https://presensi.sdmis.sch.id`)  
**Repository GitHub:** `https://github.com/RizalAhmadMaulana/sdmis-presensi.git` (Branch: `main`)  
**Folder Proyek Lokal:** `C:\xampp\htdocs\mis_dev\sdmis`  
**Folder Production Hostinger:** `~/domains/sdmis.sch.id/public_html`  
**Diperbarui Mulai Rilis:** 1 Desember 2026

> Catatan: File panduan ini dimulai ulang (*reset*) dari pembaruan tanggal **1 Desember 2026** karena seluruh pembaruan Face Recognition dan Penggajian sebelumnya sudah berada di server production.

---

## 📦 Rilis 1 Desember 2026 — Perbaikan Notifikasi Auto-Dismiss Karyawan/Biometrik, Audit PHP 8+ Session Flashdata, & Penyempurnaan UI/Keamanan

### Ringkasan Perubahan pada Rilis Ini
1. **Perbaikan Notifikasi Menetap di Halaman Karyawan & Lintas Menu**:
   - Memperbaiki bug kompatibilitas CodeIgniter 3 pada PHP 8+ di `system/libraries/Session/Session.php` agar flashdata `'message'` tidak lagi tertahan selamanya sebagai `'old'`.
   - Menghadirkan komponen bersama `application/views/templates/toast_notif.php` (Floating Pill Toast ala Penggajian yang tampil selama **3,2 detik** lalu otomatis hilang, sekaligus membersihkan session flashdata seketika) untuk menu **Data Karyawan** (`karyawan/data/`) dan **Waktu Kerja** (`karyawan/timework/`), serta auto-fade 4 detik untuk alert legacy di `fscript-html-end.php`.
2. **Perbaikan Akurasi Skor Wajah, Akses Sub-Menu Role, & Responsiveness Modal**:
   - Memperbaiki perhitungan persentase akurasi biometrik pada popup foto kehadiran (`application/views/module/attendance/action.php`) dari rumus terbalik `1 - score` menjadi persentase kemiripan sebenarnya.
   - Memperbarui `cek_menu_access()` di `application/helpers/i_helper.php` dengan query terparameter serta fallback 2-segmen menu induk agar role selain Superadmin (misalnya Keuangan/Bendahara) tetap dapat membuka sub-halaman (`detail`, `cabang`, `slip`, `face_approve`, dll.).
   - Memindahkan seluruh modal pada halaman **Data Karyawan** dan **Penggajian** (`Setting`, `Master Gaji & Rekening`, `Periode`, `Detail Periode`) ke `document.body` agar tidak tertutup backdrop Bootstrap 5, serta merapikan tata letak header/tombol di layar mobile.

> **Status Database:** **TIDAK ADA perubahan struktur database atau skrip SQL baru** pada rilis ini. Tidak perlu menjalankan `/migrate_face` ataupun `/migrate_payroll` ulang (cukup update file kode melalui Git).

### Daftar File Baru & Dimodifikasi
- `system/libraries/Session/Session.php` *(Dimodifikasi)*
- `application/views/templates/toast_notif.php` *(File Baru)*
- `application/views/templates/fscript-html-end.php` *(Dimodifikasi)*
- `application/views/module/gaji/toast_and_modal.php` *(Dimodifikasi)*
- `application/views/module/karyawan/data/index.php` *(Dimodifikasi)*
- `application/views/module/karyawan/timework/index.php` *(Dimodifikasi)*
- `application/views/module/attendance/action.php` *(Dimodifikasi)*
- `application/helpers/i_helper.php` *(Dimodifikasi)*
- `application/views/module/gaji/setting/index.php` *(Dimodifikasi)*
- `application/views/module/gaji/karyawan/index.php` *(Dimodifikasi)*
- `application/views/module/gaji/periode/index.php` *(Dimodifikasi)*
- `application/views/module/gaji/periode/detail.php` *(Dimodifikasi)*
- `application/views/module/gaji/rekonsiliasi/index.php` *(Dimodifikasi)*
- `application/views/module/gaji/ekstra/cabang.php` *(Dimodifikasi)*
- `session.md` & `tutorial_migrasi.md` *(Diperbarui)*

---

## 🛠️ Langkah 1: Pengujian & Persiapan di Komputer Lokal (`localhost/mis_dev/sdmis`)

Jalankan langkah verifikasi lokal ini sebelum melakukan push ke GitHub:

1. **Pastikan Apache & MySQL di XAMPP menyala**.
2. **Hard Refresh Browser (`Ctrl + Shift + R` / `Ctrl + F5`)** agar CSS/JS terbaru langsung termuat.
   *(Jika sebelumnya masih ada session lama dengan banner alert nyangkut di browser lokal, cukup pindah/refresh 1 kali halaman mana pun — bug di `Session.php` kini otomatis membersihkan `'old'` flashdata di sesi tersebut).*
3. **Uji Notifikasi Verifikasi / Reset Wajah**:
   - Buka `http://localhost/mis_dev/sdmis/karyawan/data/`.
   - Klik salah satu status pada kolom **Face Biometrik** (misal akun uji coba), lalu coba aksi **Setujui Wajah** atau **Reset Wajah** pada akun test.
   - Pastikan **Floating Pill Toast** muncul di bagian atas-tengah layar, otomatis hilang setelah **±3,2 detik**, dan **tidak muncul lagi** saat pindah ke menu `karyawan/timework/` maupun `sliders/`.
4. **Uji Modul Face Recognition & Penggajian**:
   - Cek `http://localhost/mis_dev/sdmis/test_biometric` dan `http://localhost/mis_dev/sdmis/presensi_webapp/`.
   - Cek ke-7 submenu **Penggajian**: `gaji/setting/`, `gaji/karyawan/`, `gaji/ekstra/` (Tab 1, Tab 2, & `cabang`), `gaji/periode/` (+ `detail`), `gaji/rekonsiliasi/`, `gaji/laporan/` (Unduh PDF Slip/Batch/Rekap), dan `gaji/export_bank/` (Unduh `.xlsx` BRI/BSI/Master), baik pada tampilan Desktop maupun Mobile (DevTools responsive mode).

---

## ☁️ Langkah 2: Push Perubahan dari Local ke GitHub

Buka terminal (**Git Bash / PowerShell / Terminal VS Code**) di komputer lokal Anda, lalu jalankan:

```bash
cd "C:\xampp\htdocs\mis_dev\sdmis"
git status
git add .
git commit -m "fix(notif,ui,audit): auto-dismiss toast karyawan, fix CI3 PHP 8 flashdata, role subroute access, & modal responsiveness"
git push origin main
```

---

## 🚀 Langkah 3: Pull & Penerapan di Production Hostinger (SSH)

Setelah push ke GitHub berhasil, masuk ke server Hostinger melalui SSH dan tarik pembaruan terbaru:

### Cara Cepat (1 Perintah via SSH Alias)
```bash
ssh sdmis-hostinger "cd ~/domains/sdmis.sch.id/public_html && git pull origin main"
```

### Atau Cara Manual Bertahap di Terminal SSH Hostinger
1. Hubungkan ke SSH Hostinger:
   ```bash
   ssh sdmis-hostinger
   ```
   *(Atau gunakan hostname/port SSH dari hPanel Hostinger jika belum memakai alias SSH config).*
2. Masuk ke folder root aplikasi web:
   ```bash
   cd ~/domains/sdmis.sch.id/public_html
   ```
3. Cek status file di server agar tidak ada konflik sebelum `pull`:
   ```bash
   git status
   ```
   > **Tips jika ada perubahan tak sengaja di server yang menghalangi `git pull`:**  
   > Jalankan `git stash` terlebih dahulu, lalu lanjutkan `git pull origin main`.
4. Tarik pembaruan terbaru dari GitHub:
   ```bash
   git pull origin main
   ```
5. Pastikan ekstensi PHP di **hPanel Hostinger → Advanced → PHP Configuration → PHP Extensions** tetap aktif:
   - **`gd`**: aktif (agar logo SDMIS muncul pada kop dokumen PDF).
   - **`zip`**: dianjurkan aktif untuk export `.xlsx` (tetap berjalan normal walau nonaktif berkat fallback pure-PHP pada `Simple_xlsx`).
6. Pastikan folder penyimpanan memiliki izin tulis (*writable*, minimal `755`):
   ```bash
   ls -ld assets/uploaded/faces application/cache
   ```

---

## ✅ Langkah 4: Verifikasi Setelah Deploy di Production

Setelah `git pull origin main` sukses tanpa error di Hostinger:

1. Buka `https://sdmis.sch.id/karyawan/data/` dan tekan **`Ctrl + Shift + R`**.
2. Uji klik salah satu badge **Face Biometrik**, pastikan modal terbuka lancar di desktop maupun HP, dan setelah verifikasi/reset toast menghilang otomatis dalam ~3 detik serta tidak membekas saat berpindah menu (`Waktu Kerja`, `Slider`, `Penggajian`).
3. Uji klik random beberapa submenu **Penggajian** (`https://sdmis.sch.id/gaji/periode`, `https://sdmis.sch.id/gaji/laporan`, `https://sdmis.sch.id/gaji/export_bank`), pastikan halaman terbuka normal, unduhan PDF dan `.xlsx` berjalan mulus, dan tata letak responsif di layar desktop maupun smartphone.

---

> **Catatan untuk Pembaruan Berikutnya:**  
> Setiap ada pembaruan kode program baru di masa mendatang, tambahkan entri rilis baru tepat di bawah garis ini atau di bagian atas riwayat rilis beserta rincian migrasi SQL (jika ada) dan perintah `git push` / `git pull`-nya.
