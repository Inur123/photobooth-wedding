<script setup lang="ts">
import PolicyLayout from '@/layouts/PolicyLayout.vue';

const sections = [
    {
        number: '01',
        title: 'Layanan titip.moment',
        paragraphs: [
            'Penyelenggara dapat membuat halaman acara dan buku tamu digital di titip.moment. Tamu cukup memindai kode QR atau membuka tautan acara tanpa mengunduh aplikasi tambahan.',
            'Layanan ini sepenuhnya daring. Kami tidak menyediakan kamera, mesin cetak foto, kertas foto, atau kru di lokasi acara.',
        ],
    },
    {
        number: '02',
        title: 'Akun dan verifikasi email',
        paragraphs: [
            'Pendaftaran akun di titip.moment hanya diperuntukkan bagi penyelenggara acara (pengantin, panitia acara, atau event organizer). Tamu undangan tidak memerlukan akun untuk mengirim foto, video, pesan suara, maupun ucapan.',
            'Penyelenggara wajib mendaftarkan alamat email aktif dan memverifikasinya melalui tautan yang kami kirim sebelum mengakses dasbor untuk mengelola acara.',
            'Penyelenggara bertanggung jawab penuh menjaga kerahasiaan kata sandi akun serta seluruh aktivitas pengelolaan acara yang dilakukan melalui akun tersebut.',
        ],
    },
    {
        number: '03',
        title: 'Pilihan paket dan masa aktif galeri',
        paragraphs: [
            'Fitur dan masa aktif galeri mengikuti paket yang dipilih penyelenggara.',
        ],
        bullets: [
            'Paket Basic mencakup foto satu pose, pesan suara, ucapan tertulis, dan galeri aktif selama 30 hari kalender.',
            'Paket Plus mencakup dua tata letak foto dengan satu atau dua pose, pilihan warna acara dan bingkai, video hingga 20 detik, unduhan arsip, dan galeri aktif selama 60 hari kalender.',
            'Paket Full mencakup empat tata letak foto dengan satu hingga empat pose, pilihan warna acara dan bingkai, video hingga 45 detik, unduhan arsip, dan galeri aktif selama 90 hari kalender.',
        ],
    },
    {
        number: '04',
        title: 'Hak atas konten dan moderasi',
        paragraphs: [
            'Hak cipta atas foto, video, rekaman suara, dan ucapan tetap berada pada pemilik acara atau tamu yang memegang hak tersebut. Dengan mengirimkan konten, Anda memberi titip.moment izin terbatas untuk mengolah, menyesuaikan ukuran, menyimpan, dan menampilkan konten di galeri acara sesuai pengaturan privasi.',
            'Penyelenggara dapat mengatur galeri sebagai publik atau privat serta menyembunyikan atau menghapus kiriman tamu melalui dasbor. Konten yang melanggar hukum, mengandung unsur pornografi, perjudian, ujaran kebencian, atau pelanggaran hak cipta dilarang keras dan dapat dihapus oleh administrator sistem.',
        ],
    },
    {
        number: '05',
        title: 'Masa simpan dan unduhan arsip',
        paragraphs: [
            'Masa aktif galeri mengikuti paket acara. Untuk paket yang mendukung ZIP, siapkan dan unduh arsip sebelum galeri berakhir. Setiap arsip dibatasi hingga 2 GB. Tautan unduh berlaku 15 menit selama akses dan isi galeri belum berubah.',
            'Penghapusan berkas media tamu dijadwalkan setelah tujuh hari sejak masa aktif galeri berakhir. Penghapusan acara oleh admin juga memicu penghapusan media. Ucapan dan data acara tetap tersimpan sampai dihapus.',
        ],
    },
    {
        number: '06',
        title: 'Ketersediaan layanan dan batas tanggung jawab',
        paragraphs: [
            'Kualitas tangkapan kamera, kejernihan mikrofon, serta kecepatan unggah saat acara berlangsung bergantung pada perangkat ponsel masing-masing tamu dan kondisi jaringan internet (seluler/Wi-Fi) di lokasi acara.',
            'Kami berupaya menjaga agar layanan tetap tersedia. Kami tidak bertanggung jawab atas gangguan koneksi di lokasi acara atau pembatalan acara di luar kendali kami.',
        ],
    },
];
</script>

<template>
    <PolicyLayout
        title="Ketentuan Layanan"
        intro="Ketentuan ini berlaku bagi penyelenggara acara dan tamu yang menggunakan photobooth serta album titip.moment."
        :sections="sections"
    />
</template>
