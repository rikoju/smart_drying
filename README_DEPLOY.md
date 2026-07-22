# Panduan Deployment Smart Drying System di aaPanel

Dokumen ini berisi panduan langkah demi langkah untuk men-deploy sistem **Smart Drying Monitoring** ke server menggunakan **aaPanel**.

---

## Persiapan Server di aaPanel
Pastikan server Anda sudah menginstal aplikasi berikut melalui **aaPanel App Store**:
1. **Nginx** (atau Apache)
2. **MySQL Server**
3. **PHP** (Rekomendasi PHP 8.0 ke atas, dengan ekstensi `pdo_mysql` diaktifkan)
4. **Python Manager** (atau **PM2 Manager** jika ingin menggunakan Node.js/PM2 untuk mengelola service Python)

---

## Langkah 1: Unggah dan Ekstrak File
1. Buka menu **Website** di panel kiri aaPanel, lalu buat website baru (contoh: `smartdrying.my.id`).
2. Masuk ke direktori root website tersebut (biasanya di `/www/wwwroot/smartdrying.my.id`).
3. Hapus file bawaan aaPanel seperti `index.html` dan `404.html`.
4. Unggah berkas **`aapanel_deploy.zip`** yang sudah disiapkan.
5. Klik kanan pada berkas zip tersebut di File Manager aaPanel, lalu pilih **Unzip** untuk mengekstrak seluruh file langsung ke root folder website Anda.

---

## Langkah 2: Setup Database MySQL
1. Buka menu **Database** di aaPanel.
2. Tambahkan database baru:
   - **Database Name**: `smart_drying` (atau sesuaikan keinginan Anda)
   - **Username**: (sesuaikan keinginan Anda)
   - **Password**: (sesuaikan keinginan Anda)
3. Setelah dibuat, klik tombol **Import** pada database tersebut.
4. Klik **Upload from local** dan pilih berkas **`smart_drying.sql`** yang ada di direktori root website.
5. Klik **Import** untuk mengeksekusi script SQL. Database Anda sekarang sudah memiliki tabel-tabel yang dibutuhkan.

---

## Langkah 3: Konfigurasi Database pada Kode PHP & Python
Anda perlu menyesuaikan kredensial database di dua file konfigurasi:

### A. Konfigurasi PHP Backend
Buka file **`core/config.php`** di File Manager aaPanel, sesuaikan baris berikut:
```php
define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');
define('DB_NAME', 'smart_drying'); // Ganti dengan nama database aaPanel Anda
define('DB_USER', 'root');         // Ganti dengan username database aaPanel Anda
define('DB_PASSWORD', '');         // Ganti dengan password database aaPanel Anda
```

### B. Konfigurasi Python Server
Buka file **`python/config.py`** di File Manager aaPanel, sesuaikan baris berikut:
```python
DB_HOST = "127.0.0.1"
DB_PORT = 3306
DB_NAME = "smart_drying" # Ganti dengan nama database aaPanel Anda
DB_USER = "root"         # Ganti dengan username database aaPanel Anda
DB_PASSWORD = ""         # Ganti dengan password database aaPanel Anda
```

---

## Langkah 4: Menjalankan Service Python ML (Flask)
Untuk menjalankan server prediksi Python secara permanen di background, Anda bisa menggunakan **Python Manager** di aaPanel:

1. Buka aplikasi **Python Manager** dari menu App Store aaPanel.
2. Klik **Add Project**:
   - **Project Name**: `smart-drying-ml`
   - **Path**: Pilih direktori `/www/wwwroot/smartdrying.my.id/python`
   - **Python Version**: Pilih Python 3.9 ke atas (jika belum ada, silakan instal versi Python di Python Manager terlebih dahulu).
   - **Startup File**: Pilih `app.py`
   - **Run Port**: `5000`
   - **Environment**: Gunakan virtual environment (centang pilihan create venv).
3. Klik **Submit**. Python Manager akan otomatis menginstal virtual environment untuk proyek tersebut.
4. Setelah proyek ditambahkan, buka menu terminal/manajemen modul untuk proyek tersebut di Python Manager, atau klik **Install dependencies** menggunakan file `requirements.txt` yang sudah disediakan di folder `python/`.
5. Pastikan status proyek Python adalah **Running**.

*Alternatif (Menggunakan Command Line/SSH):*
Jika Anda tidak ingin menggunakan GUI Python Manager, Anda bisa masuk menggunakan SSH ke server, lalu jalankan perintah berikut di direktori `/www/wwwroot/smartdrying.my.id/python`:
```bash
# Membuat virtual environment
python3 -m venv venv
source venv/bin/activate

# Menginstal dependensi
pip install -r requirements.txt

# Menjalankan Flask di background menggunakan nohup atau screen
nohup python app.py > flask.log 2>&1 &
```

---

## Langkah 5: Keamanan & Pengujian
- **Keamanan Folder Python**: Kami telah menyertakan file `.htaccess` di dalam folder `python/` untuk memblokir akses web langsung ke file source code Python dan model AI melalui browser (Nginx/Apache).
- **Uji Coba**: Buka browser dan akses halaman utama website Anda (contoh: `http://smartdrying.my.id`). Periksa bagian status di navbar atas:
  - **Database Status**: Harus berwarna hijau (**Connected**).
  - **Model Server (Python)**: Harus berwarna hijau (**Online**).
