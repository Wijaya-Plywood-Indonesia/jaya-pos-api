<?php

return [

    /*
    | Zona waktu untuk laporan ("hari ini", jam, tanggal di Excel).
    | Waktu transaksi di database tetap UTC. Isi REPORT_TIMEZONE di .env bila cafe
    | berada di zona lain: Asia/Jakarta (WIB), Asia/Makassar (WITA), Asia/Jayapura (WIT).
    */
    'report_timezone' => env('REPORT_TIMEZONE', 'Asia/Jakarta'),

    /*
    | Alamat email untuk pertanyaan pengguna dan permintaan hapus data.
    | Tampil di halaman Syarat dan Kebijakan Privasi. Isi JAYA_CONTACT_EMAIL di .env.
    */
    'contact_email' => env('JAYA_CONTACT_EMAIL', 'admin@example.com'),

    /*
    | Nomor WhatsApp untuk pertanyaan calon pelanggan, format internasional tanpa + atau spasi,
    | contoh 6281234567890. Kosongkan bila tidak ingin menampilkan tombol WhatsApp.
    */
    'whatsapp' => env('JAYA_WHATSAPP'),

    /*
    | Alamat unduh aplikasi kasir (Play Store atau link APK).
    | Kosong = tombol di halaman depan tampil "Segera hadir".
    */
    'app_download_url' => env('JAYA_APP_URL'),

    /*
    | Pembaruan aplikasi kasir (pop up "Perlu pembaruan" di app).
    | app_version     = versi terbaru yang sudah diunggah (sama dengan version: di pubspec.yaml, tanpa +angka).
    | app_min_version = versi terendah yang masih boleh dipakai. App lebih lama dari ini WAJIB update.
    | Kosong = tidak ada pop up.
    */
    'app_version' => env('JAYA_APP_VERSION'),
    'app_min_version' => env('JAYA_APP_MIN_VERSION'),
    'app_update_notes' => env('JAYA_APP_NOTES'),

    /*
    | Saklar fitur email: verifikasi pendaftaran dan lupa password dengan kode 6 angka.
    | false (bawaan) = pendaftaran langsung jalan seperti biasa, tanpa kode, tanpa email.
    | true = owner baru harus memasukkan kode verifikasi, dan halaman lupa password aktif.
    | Nyalakan hanya setelah pengiriman email (MAIL_*) di server sudah dicoba dan berhasil.
    | Isi JAYA_EMAIL_CODES=true di .env, lalu jalankan php artisan config:cache.
    */
    'email_codes' => env('JAYA_EMAIL_CODES', false),

    /*
    | Super admin wajib mengaktifkan autentikasi dua langkah (aplikasi authenticator).
    | Selama belum aktif, semua halaman panel dialihkan ke Profil. Matikan sementara dengan
    | JAYA_SUPERADMIN_MFA=false di .env hanya bila terkunci, lalu aktifkan lagi.
    */
    'superadmin_mfa_required' => env('JAYA_SUPERADMIN_MFA', true),

    /*
    | Lama catatan aktivitas disimpan (hari). Login gagal berisi email dan IP yang diketik orang,
    | jadi disimpan lebih singkat. Dibersihkan oleh perintah activity:prune (terjadwal harian).
    */
    'log_retention_days' => (int) env('JAYA_LOG_RETENTION_DAYS', 365),
    'log_retention_failed_days' => (int) env('JAYA_LOG_RETENTION_FAILED_DAYS', 30),

    /*
    | Versi Syarat dan Kebijakan Privasi yang disetujui owner saat daftar mandiri.
    | Isi dengan tanggal pembaruan dokumen (sekarang 5 Desember 2026, versi 1.4). Ubah bila dokumennya diubah.
    */
    'terms_version' => env('JAYA_TERMS_VERSION', '2026-12-05'),

    /*
    | Pengingat backup manual (unduh database dari hosting dan simpan di tempat terpisah).
    | Halaman Kesehatan Sistem memberi peringatan bila catatan terakhir lebih tua dari ini (hari).
    */
    'backup_warn_days' => (int) env('JAYA_BACKUP_WARN_DAYS', 7),

];
