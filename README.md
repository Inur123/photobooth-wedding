# titip.moment

[![Tes](https://github.com/Inur123/photobooth-wedding/actions/workflows/tests.yml/badge.svg?branch=main)](https://github.com/Inur123/photobooth-wedding/actions/workflows/tests.yml)
[![Lisensi MIT](https://img.shields.io/badge/lisensi-MIT-blue.svg)](LICENSE)

titip.moment adalah photobooth digital dan buku tamu untuk pernikahan, ulang tahun, dan acara lain. Tamu memindai kode QR atau membuka tautan acara di ponsel. Mereka bisa berfoto, menitipkan ucapan, atau merekam pesan tanpa membuat akun.

## Siapa yang menggunakan aplikasi ini?

- **Tamu** memilih tata letak foto, membuka album dalam tampilan daftar atau kisi, melihat video di Reels, serta membaca ucapan dan memutar pesan suara di Catatan. Kiriman bisa dibagikan ke galeri atau ditujukan hanya kepada pemilik acara.
- **Klien** mengelola acara miliknya, membagikan kode QR, mengatur akses galeri, memoderasi kiriman, dan mengunduh arsip jika paketnya mendukung.
- **Admin** mengelola akun, paket, acara, serta kiriman dari seluruh acara. Admin juga bisa mengatur status acara secara manual.

### Batas paket bawaan

| Paket | Masa galeri | Pilihan pose | Durasi video   | Warna khusus | Arsip ZIP |
| ----- | ----------- | ------------ | -------------- | ------------ | --------- |
| Basic | 30 hari     | 1            | Tidak tersedia | Tidak        | Tidak     |
| Plus  | 60 hari     | 1–2          | 20 detik       | Ya           | Ya        |
| Full  | 90 hari     | 1–4          | 45 detik       | Ya           | Ya        |

Semua paket menerima foto, ucapan, dan pesan suara hingga 60 detik. Nilai di atas mengikuti [data awal paket](database/seeders/PackageSeeder.php). Pengaturan yang tersimpan di dashboard menentukan fitur setiap acara.

Secara otomatis, acara berstatus draf hingga hari acara. Pada hari acara, tamu bisa mengirim momen. Setelahnya, galeri tetap bisa dibaca hingga masa akses berakhir. Jadwal mengikuti waktu Jakarta.

## Menjalankan aplikasi secara lokal

Aplikasi memakai Laravel 13, Fortify, Inertia 3, Vue 3.5, TypeScript, dan Tailwind CSS 4. Siapkan PHP 8.4 dengan PDO SQLite, GD dengan dukungan WebP, EXIF dan ZIP, Composer 2, Node.js 22, npm, serta FFmpeg. Pastikan `ffmpeg -version` dan `ffprobe -version` berhasil. Jika lokasi `ffprobe` berbeda, atur `FFPROBE_BINARY` di `.env`.

### Instalasi baru dengan SQLite

Jalankan dari direktori proyek pada salinan baru. Langkah ini membuat kunci aplikasi dan mengisi data awal. Pertahankan `.env` dan `APP_KEY` jika instalasi sudah ada.

```sh
cp .env.example .env
touch database/database.sqlite
composer install
php artisan key:generate
php artisan migrate --seed
php artisan storage:link
npm ci
npm run build
```

Jalankan perintah berikut di terminal terpisah.

```sh
php artisan serve
php artisan queue:work
php artisan schedule:work
```

Buka [beranda lokal](http://localhost:8000) atau [acara demo](http://localhost:8000/e/demo-wedding). Saat mengubah frontend, jalankan `npm run dev` di terminal lain. Build juga menghasilkan definisi rute Wayfinder.

- **Akun.** Seeder membuat acara demo di lingkungan lokal dan pengujian. Daftar melalui `/register`. Dengan `MAIL_MAILER=log`, tautan verifikasi dan reset muncul di log lokal setelah antrean diproses. Jaga kerahasiaan tautan tersebut.
- **Admin.** Seeder tidak membuat akun admin. Setelah memverifikasi email, jalankan `php artisan users:promote-admin alamat@example.test` dengan alamat akun yang dituju dan periksa kembali sebelum mengonfirmasi.
- **Media.** Lengkapi konfigurasi disk privat untuk unggahan tamu sesuai [contoh konfigurasi](.env.example) dan [konfigurasi disk](config/filesystems.php). Gunakan penyimpanan khusus pengembangan. Tes otomatis memakai penyimpanan simulasi.
- **Pembaruan galeri.** Tanpa koneksi realtime, galeri yang sedang dibuka memeriksa perubahan setiap 15 detik. Untuk menguji notifikasi langsung, isi pengaturan Reverb, aktifkan `BROADCAST_CONNECTION=reverb`, jalankan `php artisan reverb:start`, lalu mulai ulang Vite atau build ulang frontend.

### Database yang sudah ada

> **Perhatian** — Perubahan skema selama pengembangan digabung ke delapan [migrasi awal](database/migrations). Laravel melewati migrasi yang sudah tercatat. Menjalankan `php artisan migrate` saja bisa menyisakan kolom, indeks, atau tabel yang belum tersedia.

Bandingkan skema lama dengan hasil migrasi database kosong, termasuk tabel `media_deletions`. Cadangkan data dan uji penerapan selisih skema pada salinan terpisah. Gunakan `migrate:fresh` hanya untuk database pengembangan yang boleh dihapus. Menjalankan ulang seeder paket dapat menimpa pengaturan paket bawaan yang telah diubah.

## Pengembangan dan pengujian

- Validasi dan otorisasi permintaan berada di `app/Http/Requests`. Logika yang dipakai bersama ada di `app/Actions` dan `app/Support`. Pekerjaan antrean berada di `app/Jobs`, sedangkan perintah Artisan berada di `app/Console/Commands`.
- Gunakan `casts()`, `Attribute` dan atribut PHP yang didukung Laravel 13 untuk model. Ikuti preset Laravel Pint dan pola [starter kit Vue](https://laravel.com/php/docs/13.x/starter-kits).
- Gunakan `<script setup lang="ts">`. Di dalam `resources/js`, pisahkan halaman Inertia di `pages`, komponen di `components`, logika reaktif di `composables`, dan tipe bersama di `types`.
- Terapkan filter jenis dan izin baca sebelum paginasi. Saat berpindah tab, muat navigasi, jumlah, dan daftar terkait. Saat menyegarkan galeri, pastikan kiriman yang disembunyikan hilang dari tampilan tamu.

### Sebelum push

```sh
composer validate --strict
composer audit --locked
npm audit --audit-level=high
npm run build
composer ci:check
git diff --cached --check
```

`composer ci:check` menjalankan pemeriksaan format dan lint Vite Plus, `vue-tsc`, Pint, PHPStan dengan Larastan level 9, dan PHPUnit. Tes memakai kunci acak dan SQLite dalam memori. Jalankan `vendor/bin/phpunit --filter=WorkflowReviewTest` untuk fokus pada alur lintas fitur.

Tinjau `git status --short` dan `git diff --cached` sebelum commit. Ikuti pola riwayat repo seperti `feat(album): add photo previews`, `fix(auth): handle expired links`, atau `docs: update local setup`. Simpan kedua lockfile bersama perubahan dependensi. Jangan sertakan kredensial, log, database lokal, media tamu, atau hasil build. [GitHub Actions](.github/workflows/tests.yml) menjalankan pemeriksaan pada pull request dan push ke `main`.

### Perilaku saat acara ramai

- Setiap sesi tamu atau akun mendapat 10 percobaan kirim per menit per acara. Batas gabungan untuk satu alamat IP di acara yang sama adalah 600 percobaan per menit.
- Tampilan kisi dapat menyertakan hingga 15 pratinjau foto publik di halaman pertama. Cache pratinjau berlaku 10 menit. Pengambilan berkas asli dan media privat tetap melalui pemeriksaan akses.
- Secara bawaan, worker utama memproses foto, email, pratinjau, dan arsip. Untuk memisahkan konversi foto, isi `PHOTO_QUEUE=photos` dan jalankan `php artisan queue:work --queue=photos --sleep=1` sambil mempertahankan worker utama. Mulai ulang worker setelah mengubah kode atau konfigurasi.

## Pemeriksaan sebelum rilis

1. **Pemulihan data.** Cadangkan database, berkas publik, media privat, dan kunci aplikasi secara terpisah. Pulihkan salinan di lingkungan terisolasi dengan worker dan scheduler berhenti. Periksa jumlah acara, kiriman, sampel media, izin baca, dan isi ZIP. Periksa akun admin dari seeder lama, ganti kredensial dan cabut sesi bila pernah digunakan.
2. **Konfigurasi.** Gunakan HTTPS, `APP_ENV=production`, `APP_DEBUG=false`, `SESSION_SECURE_COOKIE=true`, kunci aplikasi yang sesuai, kredensial antispam produksi, dan SMTP. Isi variabel frontend sebelum build. Jalankan `php artisan app:check-deployment` setelah konfigurasi dimuat. Perintah ini memeriksa konfigurasi dan `ffprobe` secara lokal. Uji koneksi, pengiriman email, dan izin layanan secara terpisah.
3. **Akses media.** Batasi akses langsung ke penyimpanan privat. Periksa cache dan inventaris media lama sebelum memindahkannya. Uji akses tamu dan pemilik dalam dua sesi, termasuk setelah mencabut tautan atau menyembunyikan kiriman. Pastikan log aplikasi dan proksi menyamarkan token pemilik.
4. **Notifikasi.** Jika memakai Reverb, batasi origin ke host aplikasi, aktifkan TLS dan pembatasan laju pesan. Cocokkan `VITE_REVERB_*` dengan alamat publik. Jalankan layanan melalui pengelola proses.
5. **Antrean dan jadwal.** Gunakan antrean asinkron dengan `retry_after` lebih dari 600 detik. Awasi worker, jalankan `php artisan queue:restart` setelah rilis dan `php artisan schedule:run` setiap menit. Pantau `php artisan queue:failed`, penghapusan tertunda, dan ruang disk.
6. **Arsip dan retensi.** Web dan worker memerlukan cache serta direktori `storage/app/exports` bersama. Batas media per ekspor adalah 2 GiB atau lebih kecil sesuai ruang kosong. Tautan ZIP berlaku 15 menit. Scheduler membersihkan arsip berusia lebih dari satu jam. Tautan pemilik berlaku hingga 30 hari atau sampai galeri kedaluwarsa. Pembersihan media acara non-demo dijadwalkan tujuh hari setelah kedaluwarsa. Penghapusan yang gagal dicoba ulang setiap jam. Ucapan dan informasi acara tersimpan sampai dihapus.
7. **Uji staging.** Gunakan data sintetis. Uji QR, kamera, mikrofon, video dan unduhan di Android dan iOS. Periksa pengiriman serentak, pemulihan koneksi, antrean tertunda, moderasi, dan penolakan tautan lama sebelum memakai data tamu.

## Lisensi

[MIT](LICENSE)
