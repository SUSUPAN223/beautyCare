<?php require BASE_PATH . '/views/layouts/header.php'; ?>
<section class="card" role="alert" aria-labelledby="forbiddenTitle">
    <p class="exec-eyebrow">AKSES TERBATAS</p>
    <h1 id="forbiddenTitle">Halaman tidak tersedia</h1>
    <p>Akun ini tidak memiliki izin untuk membuka halaman tersebut.</p>
    <a class="btn" href="<?= e(BASE_URL) ?>/">Kembali ke halaman utama</a>
</section>
<?php require BASE_PATH . '/views/layouts/footer.php'; ?>