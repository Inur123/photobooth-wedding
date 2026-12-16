<script setup lang="ts">
import PolicyLayout from '@/layouts/PolicyLayout.vue';

const sections = [
    {
        number: '01',
        title: 'Data yang kami kumpulkan',
        paragraphs: [
            'Kami menggunakan data berikut untuk mengelola akun, menyiapkan halaman acara, dan menampilkan kiriman tamu.',
        ],
        bullets: [
            'Untuk akun penyelenggara, kami menyimpan nama, alamat email, status verifikasi, dan kata sandi dalam bentuk yang terlindungi.',
            'Untuk halaman acara, kami menyimpan judul, tanggal, lokasi, deskripsi, foto sampul, dan tema pilihan penyelenggara.',
            'Setiap tamu perlu mengisi nama panggilan. Kami menyimpannya bersama pilihan privasi, foto, video, pesan suara, atau ucapan yang dikirim.',
        ],
    },
    {
        number: '02',
        title: 'Izin kamera dan mikrofon',
        paragraphs: [
            'Saat Anda memilih untuk mengambil foto atau merekam video dan suara, perangkat akan meminta izin untuk menggunakan kamera atau mikrofon.',
            'Foto diambil atau rekaman dimulai saat Anda menekan tombolnya. Kami baru menerima berkas setelah Anda memilih “Titipkan momen”.',
        ],
    },
    {
        number: '03',
        title: 'Cara kami menyimpan kiriman',
        paragraphs: [
            'Kami menyimpan foto, video, pesan suara, dan ucapan untuk galeri acara yang Anda pilih. Kami menambahkan bingkai pada foto dan menyesuaikan ukuran berkas agar galeri lebih cepat dibuka.',
            'Kami memeriksa izin akses setiap kali seseorang membuka atau mengunduh kiriman.',
        ],
    },
    {
        number: '04',
        title: 'Siapa yang bisa melihat kiriman',
        paragraphs: [
            'Di galeri publik, tamu dapat memilih untuk membagikan kiriman kepada semua tamu atau mengirimnya secara privat. Di galeri privat, semua kiriman otomatis bersifat privat.',
        ],
        bullets: [
            'Pemilik acara dan admin dapat melihat kiriman privat. Siapa pun yang memegang tautan pemilik yang masih berlaku juga dapat melihat kiriman privat yang disetujui.',
            'Tautan pemilik berlaku hingga 30 hari atau sampai galeri berakhir, mana yang lebih dulu. Pemilik dapat menggantinya untuk mencabut akses dari tautan lama.',
            'Pemilik acara dapat mengubah privasi galeri, menyembunyikan kiriman, atau menghapusnya. Halaman undangan dan foto sampul tetap terlihat oleh siapa pun yang membuka tautan acara.',
        ],
    },
    {
        number: '05',
        title: 'Penggunaan alamat email',
        paragraphs: [
            'Kami menggunakan alamat email penyelenggara untuk verifikasi akun dan pengaturan ulang kata sandi. Kami tidak menjual, menyewakan, atau membagikan daftar email kepada pihak lain untuk iklan.',
        ],
    },
    {
        number: '06',
        title: 'Masa simpan dan penghapusan data',
        paragraphs: [
            'Pemilik acara dapat menghapus kiriman melalui dasbor. Untuk menghapus seluruh acara beserta isinya, hubungi admin.',
            'Akses galeri dan unduhan berakhir sesuai masa aktif paket. Tujuh hari kemudian, kami menjadwalkan penghapusan foto, video, dan rekaman suara tamu. Ucapan tertulis dan informasi acara tetap tersimpan sampai dihapus.',
        ],
    },
];
</script>

<template>
    <PolicyLayout
        title="Kebijakan Privasi"
        intro="Pelajari cara kami menyimpan data dan siapa saja yang bisa melihat foto, video, pesan suara, serta ucapan dalam album Anda."
        :sections="sections"
    />
</template>
