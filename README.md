# FasilKita

## Pembayaran Langganan (Midtrans Snap)

Tagihan paket berbayar (Dasar dan Pro) dibayar lewat payment gateway Midtrans Snap.

1. Daftar akun sandbox di https://dashboard.sandbox.midtrans.com, lalu buka **Settings → Access Keys**.
2. Isi `.env`:
   ```
   MIDTRANS_SERVER_KEY=SB-Mid-server-xxxx
   MIDTRANS_CLIENT_KEY=SB-Mid-client-xxxx
   MIDTRANS_SIGNATURE_KEY=isi_signature_secret_key
   MIDTRANS_IS_PRODUCTION=false
   ```
   lalu jalankan `php artisan config:clear` dan `php artisan migrate`.
3. Di dashboard Midtrans, isi **Payment Notification URL** dengan `https://<domain-anda>/midtrans/notifikasi`.

Alur: admin organisasi memilih paket di menu **Paket Langganan** → tagihan dibuat → **Bayar Sekarang** membuka popup Snap → setelah lunas, Midtrans memanggil `/midtrans/notifikasi` dan paket aktif otomatis selama 30 hari.

Saat dijalankan di `localhost`, Midtrans tidak bisa memanggil URL notifikasi. Setelah membayar, klik **Cek Status** (atau tutup popup) dan aplikasi akan menanyakan status langsung ke API Midtrans. Kalau key Midtrans dikosongkan, aplikasi kembali ke alur lama: tagihan dikonfirmasi manual oleh Super Admin.

## Pengujian

```
php artisan test
```

- `tests/Feature/BatasPaketLanggananTest.php`: batas pengguna aktif tiap paket (Gratis 25, Dasar 300, Pro tanpa batas) lewat tiga jalur (admin menambah anggota, pendaftaran mandiri, aktivasi ulang akun), plus batas ruangan dan alat, dan perubahan batas setelah upgrade lalu kedaluwarsa.
- `tests/Feature/PaymentGatewayMidtransTest.php`: alur pembayaran Midtrans (API di-mock, tanpa internet), termasuk verifikasi signature, nominal, notifikasi ganda, expire, dan cek status.

---

<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework.

In addition, [Laracasts](https://laracasts.com) contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

You can also watch bite-sized lessons with real-world projects on [Laravel Learn](https://laravel.com/learn), where you will be guided through building a Laravel application from scratch while learning PHP fundamentals.

## Agentic Development

Laravel's predictable structure and conventions make it ideal for AI coding agents like Claude Code, Cursor, and GitHub Copilot. Install [Laravel Boost](https://laravel.com/docs/ai) to supercharge your AI workflow:

```bash
composer require laravel/boost --dev

php artisan boost:install
```

Boost provides your agent 15+ tools and skills that help agents build Laravel applications while following best practices.

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
