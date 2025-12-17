# TOEFL IBT Web Application

Aplikasi web ujian TOEFL Institutional Testing Program (ITP) lengkap yang dibangun menggunakan PHP Native, MySQL, Bootstrap 5, dan JavaScript.

## 🎯 Fitur Utama

### Format Ujian Sesuai TOEFL IBT Resmi
- **Section 1: Listening Comprehension (48 soal)**
  - Part A: Short Dialogues (30 soal) - 1 soal per audio
  - Part B: Longer Dialogues (9 soal) - 3 soal per percakapan (3 percakapan)
  - Part C: Talks/Lectures (12 soal) - 3 soal per lecture (4 lectures)
  
- **Section 2: Structure & Written Expression (40 soal)**
  - Part A: Structure (15 soal) - kalimat rumpang
  - Part B: Written Expression (25 soal) - identifikasi kesalahan dengan underline
  
- **Section 3: Reading Comprehension (50 soal)**
  - 5 teks bacaan akademik
  - 10 soal per teks (main idea, vocabulary, inference, detail)

### Sistem Scoring TOEFL IBT Akurat
- **Listening**: Skala 31-68
- **Structure**: Skala 31-68  
- **Reading**: Skala 31-67
- **Total Score**: (L + S + R) × 10 ÷ 3 = **310-677**

### Fitur Aplikasi Lengkap
- ✅ **Login System**: User dan Admin dengan role-based access
- ✅ **Timer Akurat**: 35 menit (Listening), 25 menit (Structure), 55 menit (Reading)
- ✅ **Progress Tracking**: Progress bar dan navigasi Previous/Next
- ✅ **Auto-submit**: Otomatis submit saat waktu habis
- ✅ **Audio Support**: Upload dan putar file audio untuk listening
- ✅ **Admin Panel**: Kelola soal, audio, dan lihat hasil ujian
- ✅ **Export PDF**: Download hasil ujian dalam format PDF
- ✅ **Responsive Design**: Bootstrap 5 dengan animasi JavaScript

## 🛠️ Teknologi

- **Backend**: PHP Native (tanpa framework)
- **Database**: MySQL/MariaDB
- **Frontend**: Bootstrap 5, Font Awesome
- **Client Script**: JavaScript (timer, animasi, navigasi)
- **PDF Export**: TCPDF Library

## 📁 Struktur Aplikasi

```
toefl_pbt/
├── admin/                      # Panel Admin
│   ├── index.php              # Dashboard admin
│   ├── manage_listening.php    # Kelola soal listening
│   ├── manage_structure.php    # Kelola soal structure
│   ├── manage_reading.php      # Kelola soal reading
│   ├── manage_audio.php        # Kelola file audio
│   ├── test_results.php        # Lihat hasil ujian
│   └── users.php               # Kelola pengguna
├── user/                       # Panel Peserta
│   ├── index.php              # Dashboard peserta
│   ├── test.php               # Halaman ujian
│   ├── result.php             # Hasil ujian
│   └── export_pdf.php         # Export PDF
├── includes/                   # File PHP Shared
│   └── config.php             # Konfigurasi database & fungsi
├── uploads/                    # File Upload
│   └── audio/                 # File audio listening
├── lib/                        # Library Eksternal
│   └── TCPDF-6.6.2/          # Library PDF
├── database.sql               # Skema database
├── index.php                  # Router utama
├── login.php                  # Halaman login
├── logout.php                 # Logout handler
└── README.md                  # Dokumentasi
```

## 🗄️ Struktur Database

### Tabel Utama
- **`users`**: Data pengguna (student/admin)
- **`audio_listening`**: File audio dan transcript
- **`soal_listening`**: Soal listening comprehension
- **`soal_structure`**: Soal structure & written expression
- **`teks_bacaan`**: Teks bacaan untuk reading comprehension
- **`soal_reading`**: Soal reading comprehension
- **`jawaban_user`**: Jawaban peserta per test session
- **`test_results`**: Hasil ujian dan skor

### Relasi Database
- **1 audio → 1+ soal** (listening)
- **1 teks → 10 soal** (reading)
- **1 user → banyak test results**
- **1 test session → banyak jawaban**

## 🚀 Instalasi & Setup

### 1. Persiapan Server
```bash
# Pastikan tersedia:
- PHP 7.4+ dengan ekstensi mysqli
- MySQL/MariaDB
- Web server (Apache/Nginx) atau XAMPP/WAMP
```

### 2. Database Setup
```sql
# Import skema database
mysql -u root -p < toefl_pbt_complete_schema.sql

# Atau melalui phpMyAdmin:
# - Buat database 'toefl_pbt_db'
# - Import file toefl_pbt_complete_schema.sql
```

### 3. Konfigurasi
Edit `includes/config.php` sesuai pengaturan MySQL:
```php
define('DB_HOST', 'localhost');
define('DB_USERNAME', 'root');
define('DB_PASSWORD', '@Jancuk12345');
define('DB_NAME', 'toefl_pbt_db');
```

### 4. Permissions
```bash
# Set permission untuk upload folder
chmod 755 uploads/
chmod 755 uploads/audio/
```

## 👥 Akun Default

### Student Account (login.php)
- **Username**: `testuser`
- **Password**: `password`
- **Role**: Student
- **Access**: User dashboard dan ujian

### Admin Account (admin/login.php)
- **Username**: `admin`
- **Password**: `password`
- **Role**: Admin
- **Access**: Admin panel untuk kelola soal

## 📊 Data Sample

### Listening Comprehension
- **9 Audio Files**: Dialog dan lecture dengan transcript
- **21 Soal**: Mencakup Part A, B, dan C

### Structure & Written Expression
- **40 Soal**: 15 structure + 25 written expression
- **Format Underline**: Menggunakan tag `<u>` untuk written expression

### Reading Comprehension
- **5 Teks Bacaan**: Photography, Marine Ecosystems, Urban Planning, Sleep Science, Renewable Energy
- **50 Soal**: 10 soal per teks dengan berbagai tipe pertanyaan

## 🎮 Cara Penggunaan

### Untuk Peserta (Student)
1. **Login** dengan akun student
2. **Dashboard**: Lihat overview test sections dan riwayat
3. **Start Test**: Klik "Start New Test" untuk memulai
4. **Mengerjakan**:
   - Section 1: Listening (48 soal, 35 menit)
   - Section 2: Structure (40 soal, 25 menit)  
   - Section 3: Reading (50 soal, 55 menit)
5. **Hasil**: Lihat skor dan breakdown per section
6. **Export**: Download hasil dalam format PDF

### Untuk Admin
1. **Login** dengan akun admin
2. **Dashboard**: Lihat statistik dan hasil ujian terbaru
3. **Kelola Konten**:
   - Upload file audio untuk listening
   - Tambah/edit soal per section
   - Tambah teks bacaan untuk reading
4. **Monitor**: Lihat hasil ujian semua peserta
5. **Manajemen**: Kelola akun pengguna

## ⚙️ Kustomisasi

### Mengubah Durasi Timer
Edit `user/test.php`:
```php
$timer_settings = [
    'listening' => 35 * 60,  // 35 menit
    'structure' => 25 * 60,  // 25 menit
    'reading' => 55 * 60     // 55 menit
];
```

### Mengubah Tabel Konversi Skor
Edit `includes/config.php`:
```php
function calculateListeningScore($correct_count) {
    $conversion_table = [
        0 => 31, 5 => 32, 10 => 35, // dst...
    ];
    // ...
}
```

### Menambah Soal Manual
1. Login sebagai admin
2. Pilih section yang ingin ditambah
3. Isi form soal baru
4. Upload audio (jika listening)
5. Simpan

## 🔧 Troubleshooting

### Database Connection Error
```bash
# Cek service MySQL
sudo systemctl status mysql

# Cek kredensial di config.php
# Pastikan database 'toefl_pbt_db' sudah dibuat
```

### Audio Upload Error
```bash
# Cek permission folder
chmod 755 uploads/audio/

# Cek PHP upload settings
upload_max_filesize = 50M
post_max_size = 50M
```

### Timer Tidak Berfungsi
- Pastikan JavaScript enabled di browser
- Cek console browser untuk error
- Clear browser cache dan session storage

### PDF Export Error
- Pastikan library TCPDF ter-install di `lib/TCPDF-6.6.2/`
- Cek permission folder lib/
- Pastikan tidak ada output sebelum header PDF

## 📈 Pengembangan Lanjutan

### Fitur yang Bisa Ditambahkan
- [ ] **Audio Player**: Kontrol play/pause/repeat untuk listening
- [ ] **Bulk Upload**: Import soal via Excel/CSV
- [ ] **Analytics**: Statistik detail per soal dan section
- [ ] **Multi-language**: Support bahasa Indonesia
- [ ] **Mobile App**: Versi mobile dengan React Native
- [ ] **Real-time**: Live monitoring test progress
- [ ] **AI Scoring**: Automatic essay scoring untuk TWE

### Optimisasi Performance
- [ ] **Caching**: Redis untuk session dan query caching
- [ ] **CDN**: Serve static assets via CDN
- [ ] **Database**: Indexing dan query optimization
- [ ] **Compression**: Gzip compression untuk assets

### Keamanan Enhancement
- [ ] **CSRF Protection**: Token untuk form submission
- [ ] **Rate Limiting**: Prevent brute force attacks
- [ ] **Input Validation**: Comprehensive sanitization
- [ ] **SSL/HTTPS**: Secure data transmission
- [ ] **Audit Log**: Track admin activities

## 📄 Lisensi

Aplikasi ini dibuat untuk keperluan edukasi dan simulasi TOEFL IBT. Tidak untuk penggunaan komersial tanpa izin.

## 🤝 Kontribusi

Kontribusi sangat diterima! Silakan:
1. Fork repository
2. Buat feature branch
3. Commit changes
4. Push ke branch
5. Create Pull Request

## 📞 Support

Jika ada pertanyaan atau issue:
- Buat issue di repository
- Email: support@toeflpbt.com
- Documentation: [Wiki](link-to-wiki)

---

**TOEFL ITP Web Application** - Simulasi ujian TOEFL Institutional Testing Program yang akurat dan lengkap.