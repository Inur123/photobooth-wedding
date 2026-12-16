# Persiapan upgrade acara dan media

Panduan ini berlaku untuk SQLite dengan 17 migration dari versi `befb358`. Semua langkah di server menunggu persetujuan deploy. Aktivasi scheduler dilakukan terpisah setelah memeriksa retensi media.

## Database

1. Catat versi aplikasi, jumlah acara dan kiriman. Buat cadangan SQLite yang konsisten dengan SQLite Backup API atau `.backup`, di luar direktori publik. Uji salinannya dengan `PRAGMA integrity_check` dan `PRAGMA foreign_key_check`. Cadangan SQLite tidak mencakup berkas lokal atau objek R2.
2. Pastikan `php artisan migrate:status` hanya menampilkan `2026_12_16_000001_upgrade_event_and_media_schema` sebagai pending untuk versi ini. Bila ada perbedaan, periksa dahulu riwayat migration. Sembilan migration lama tidak lagi ada di kode baru. Biarkan catatannya di database.
3. Saat deploy disetujui, gunakan `php artisan migrate --force`. Bandingkan jumlah baris, periksa integritas dan pastikan tidak ada migration tertunda. Hindari reset, seeding dan rollback massal. Jika kode perlu dikembalikan, pertahankan struktur tambahan dan data baru.

Migration menambahkan dua kolom nullable di `events`, indeks `contributions_event_date_index` dan tabel `media_deletions` dengan pasangan unik `disk` dan `path`. Di SQLite, perubahan berada dalam satu transaksi. Instalasi baru sudah memiliki struktur ini. Metode `down()` sengaja mempertahankannya.

Catatan privat tetap di `notes`. Kolom `welcome_message` dan `owner_token_expires_at` mulai kosong. Token lama tetap tersimpan tetapi tidak memberi akses. Saat admin atau pemilik membuka detail acara dengan galeri yang masih tersedia, aplikasi menerbitkan tautan baru untuk 30 hari. Akses tetap dibatasi masa galeri.

## Konfigurasi dan proses

Periksa nilai efektif tanpa mencetak rahasia. Pertahankan `.env` aktif, termasuk `APP_KEY` dan kredensial. Tambahkan hanya kunci yang belum ada. Tinjau nilai lama yang bertentangan secara terpisah dan hindari duplikasi kunci.

| Bagian   | Yang perlu dipastikan                                                                                                                                                                                                                                                                                                                                                                                  |
| -------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| Aplikasi | `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL` memakai HTTPS, `APP_TIMEZONE=Asia/Jakarta`, `SESSION_SECURE_COOKIE=true`.                                                                                                                                                                                                                                                                           |
| Rekaman  | Sediakan `ffprobe` dari paket FFmpeg. Pastikan CLI dan PHP-FPM dapat menjalankannya. Gunakan `FFPROBE_BINARY=/usr/bin/ffprobe` jika lokasi itu sudah diverifikasi. Cek pula GD dengan WebP, ZIP dan PDO SQLite.                                                                                                                                                                                        |
| Antrean  | `QUEUE_CONNECTION=database`, `CACHE_STORE=database`, `DB_QUEUE_RETRY_AFTER=660`. Job ZIP memiliki batas 600 detik. Periksa PCNTL pada PHP CLI dan beri worker waktu berhenti lebih dari 600 detik sebelum systemd menghentikannya paksa. Biarkan `PHOTO_QUEUE` tidak disetel selama worker hanya melayani antrean bawaan.                                                                              |
| Reverb   | `BROADCAST_CONNECTION=reverb`. Gunakan nama host aplikasi tanpa skema pada `REVERB_ALLOWED_ORIGINS` dan `REVERB_HOST`, `REVERB_SCHEME=https`, `REVERB_PORT=443`, `REVERB_APP_RATE_LIMITING_ENABLED=true`. Pertahankan listener internal di `127.0.0.1:8080` dan proxy Nginx untuk `/app` serta `/apps`.                                                                                                |
| Frontend | Sebelum build, cocokkan `VITE_REVERB_APP_KEY`, `VITE_REVERB_HOST`, `VITE_REVERB_PORT`, `VITE_REVERB_SCHEME` dan `VITE_TURNSTILE_SITE_KEY` dengan konfigurasi publik. Gunakan kunci Turnstile produksi. Jangan taruh secret pada variabel `VITE_*`.                                                                                                                                                     |
| Media    | Pertahankan `FILESYSTEM_DISK=r2`, endpoint HTTPS, bucket dan kredensial. Kode baru memakai akses privat dan tidak membaca `CLOUDFLARE_R2_URL`. Periksa terpisah apakah domain publik lama masih dapat menyajikan objek privat secara langsung. Uji baca, tulis dan hapus dengan objek uji di staging.                                                                                                  |
| Izin     | Pastikan pengguna web dan worker bisa menulis ke `storage`, `bootstrap/cache`, direktori `database` dan file SQLite. Batasi pembacaan `.env` dan cache konfigurasi ke pengguna yang memerlukannya. Siapkan `storage/app/exports` khusus ZIP sebelum ekspor pertama, misalnya `ubuntu:www-data` dengan mode `2770`. Uji apakah PHP-FPM bisa membaca ZIP dari worker dan scheduler bisa membersihkannya. |

Kedua lockfile berubah sejak `befb358`. Ikuti prosedur pembaruan dependensi proyek. Sesudah build dan pembaruan cache konfigurasi, jalankan `php artisan app:check-deployment` dan `php artisan schedule:list`. Pemeriksaan konfigurasi tidak menguji koneksi eksternal. Verifikasi worker, WebSocket, unggahan, unduhan ZIP dan akses privat secara terpisah.

## Scheduler

| Waktu WIB              | Tugas                   | Dampak                                                                                                                                                                                                                                                      |
| ---------------------- | ----------------------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Setiap hari 00.01      | `events:sync-statuses`  | Membuka dan menutup acara otomatis. Kedaluwarsa berlaku juga pada status manual. Untuk acara non-demo yang kedaluwarsa lebih dari tujuh hari, proses ini mengosongkan referensi media lalu mencoba menghapus file dan thumbnail setelah transaksi berhasil. |
| Tiap jam pada menit 00 | `media:retry-deletions` | Mencoba lagi penghapusan dalam `media_deletions`. Tugas memakai kunci cache untuk mencegah eksekusi bersamaan.                                                                                                                                              |
| Tiap 15 menit          | `archive:cleanup`       | Menghapus file dan direktori berumur lebih dari satu jam di `storage/app/exports`. Tautan ZIP siap unduh berlaku 15 menit.                                                                                                                                  |

Sebelum aktivasi, tinjau hasil kueri baca-saja berikut pada SQLite setelah migration. Gunakan waktu WIB seperti yang tersimpan di database. Jika ada kandidat, periksa masa retensi dan cadangan medianya. Jumlah dapat berubah sampai jadwal berikutnya.

```sql
SELECT COUNT(DISTINCT e.id) AS acara, COUNT(*) AS kiriman
FROM events e JOIN contributions c ON c.event_id = e.id
WHERE e.is_demo = 0
  AND e.expires_at < datetime('now', '+7 hours', '-7 days')
  AND (c.file_path IS NOT NULL OR c.thumbnail_path IS NOT NULL);

SELECT disk, COUNT(*) AS tertunda FROM media_deletions GROUP BY disk;
```

Pastikan hanya ada satu pemicu, tanpa duplikasi cron, timer systemd atau `schedule:work`. Setelah aktivasi disetujui, sesuaikan contoh crontab pengguna worker berikut dengan direktori proyek dan lokasi PHP yang sudah diverifikasi.

```cron
* * * * * cd /path/to/photobooth-wedding && /usr/bin/php artisan schedule:run >> storage/logs/scheduler.log 2>&1
```

Siapkan rotasi log. Periksa log cron, log scheduler dan log Laravel pada waktu tugas jatuh tempo. `schedule:list` hanya menampilkan pendaftaran. Hindari menjalankan `schedule:run` atau `events:sync-statuses` di production untuk sekadar mengecek status karena keduanya dapat memicu penghapusan.
