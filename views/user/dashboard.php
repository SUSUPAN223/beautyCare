<?php
$title = 'User Dashboard';
require_login();
require BASE_PATH . '/views/layouts/header.php';
?>
<h1>Halo, <?= e(current_user()['name']) ?></h1>
<p class="user-dashboard-intro">Selamat datang di akun Skinny Care. Kelola pesanan dan informasi akunmu dari sini.</p>
<section class="user-dashboard-grid" aria-label="Menu akun">
    <a class="user-dashboard-card" href="<?= e(BASE_URL) ?>/user/orders">
        <span class="user-dashboard-icon"><i class="fa-solid fa-bag-shopping" aria-hidden="true"></i></span>
        <span><strong>Pesanan Saya</strong><small>Lihat status dan riwayat pesanan</small></span>
        <i class="fa-solid fa-chevron-right user-dashboard-arrow" aria-hidden="true"></i>
    </a>
    <a class="user-dashboard-card" href="<?= e(BASE_URL) ?>/user/addresses">
        <span class="user-dashboard-icon"><i class="fa-solid fa-location-dot" aria-hidden="true"></i></span>
        <span><strong>Kelola Alamat</strong><small>Atur alamat untuk pengiriman</small></span>
        <i class="fa-solid fa-chevron-right user-dashboard-arrow" aria-hidden="true"></i>
    </a>
</section>
<section class="user-dashboard-account">
    <div><strong>Pengaturan akun</strong><p>Keluar dari akun ini setelah selesai berbelanja.</p></div>
    <form method="post" action="<?= e(BASE_URL) ?>/logout"><?= csrf_input() ?><button class="user-logout-button" type="submit"><i class="fa-solid fa-arrow-right-from-bracket" aria-hidden="true"></i> Keluar dari akun</button></form>
</section>
<?php require BASE_PATH . '/views/layouts/footer.php'; ?>