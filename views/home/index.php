<?php
$title = 'Home';

$products = (new \App\Models\Product($pdo))->allActive(8);

$totalProducts = (int) $pdo->query("
    SELECT COUNT(*) FROM products 
    WHERE is_active = 1 
    AND (expired_date IS NULL OR expired_date >= CURDATE())
")->fetchColumn();

require BASE_PATH . '/views/layouts/header.php';
?>

<section class="hero-section home-hero">
    <div class="hero-copy">
        <span class="hero-badge"><span class="hero-badge-mark">✦</span> The art of everyday care</span>

        <h1 class="hero-title">
            A softer ritual.<br><span>A brighter you.</span>
        </h1>

        <p class="hero-desc">
            Discover thoughtful skincare made to nourish your skin, elevate your routine,
            and bring out the glow that is already yours.
        </p>

        <div class="hero-actions">
            <a class="btn hero-btn" href="#catalog">Explore the collection <span aria-hidden="true">→</span></a>
            <a class="btn btn-outline hero-btn-outline" href="#about">Our philosophy</a>
        </div>
        <div class="hero-note"><span class="hero-note-line"></span><span>Carefully chosen. Beautifully simple.</span></div>
    </div>

    <div class="hero-media">
        <div class="hero-image-wrap">
            <img src="<?= e(BASE_URL) ?>/assets/img/1.jpg" alt="Skincare essentials from Beauty Care">
            <div class="hero-image-caption"><span>YOUR DAILY MOMENT</span><strong>Make time for you.</strong></div>
        </div>
        <div class="hero-orbit hero-orbit-one" aria-hidden="true"></div>
        <div class="hero-orbit hero-orbit-two" aria-hidden="true"></div>
    </div>
</section>

<section class="benefits-section home-benefits" aria-label="Our promises">
    <div class="benefit-card">
        <div class="benefit-icon" aria-hidden="true">✧</div>
        <h3>100% Natural</h3>
        <p>All our products are made from natural and organic ingredients</p>
    </div>

    <div class="benefit-card">
        <div class="benefit-icon" aria-hidden="true">◌</div>
        <h3>Dermatologist Tested</h3>
        <p>Clinically tested and approved by skin care professionals</p>
    </div>

    <div class="benefit-card">
        <div class="benefit-icon" aria-hidden="true">♡</div>
        <h3>Cruelty Free</h3>
        <p>We never test on animals and support ethical practices</p>
    </div>

    <div class="benefit-card">
        <div class="benefit-icon" aria-hidden="true">✦</div>
        <h3>Visible Results</h3>
        <p>See noticeable improvements in just 2-4 weeks</p>
    </div>
</section>

<section id="about" class="about-section home-about">
    <div class="about-container">
        <div class="about-copy">
            <span class="hero-badge">A little about us</span>

            <h2>Thoughtful care, made for <em>your everyday.</em></h2>

            <p>
                Beauty Care menghadirkan koleksi skincare pilihan yang dirancang untuk
                membantu merawat, menutrisi, dan menjaga kesehatan kulit setiap hari.
                Dengan bahan-bahan alami yang dipilih secara hati-hati, setiap produk
                dibuat agar nyaman digunakan dan cocok untuk melengkapi rutinitas
                perawatan kulitmu.
            </p>

            <p>
                Kami percaya bahwa kulit sehat dimulai dari perawatan yang lembut,
                aman, dan konsisten. Karena itu, produk Beauty Care diformulasikan
                untuk membantu menampilkan kilau alami kulit, menjaga kelembapan,
                serta membuat kulit tampak lebih segar, bersih, dan bercahaya.
            </p>

            <div class="about-actions" style="margin-bottom: 20px;">
                <a class="btn hero-btn" href="#catalog">Explore Products</a>
            </div>
        </div>

        <div class="about-card card">
            <span class="about-card-kicker">THE BEAUTY CARE PROMISE</span>
            <h3>Good skin days<br>start with good care.</h3>

            <ul>
                <li>Made with selected natural ingredients</li>
                <li>Gentle formula for daily skincare routine</li>
                <li>Designed to nourish and protect your skin</li>
                <li>Suitable for customers who love soft and glowing skin</li>
            </ul>
        </div>
    </div>
</section>

<section id="catalog" class="products-home home-products">
    <div class="section-intro">
        <span class="hero-badge">A considered collection</span>
        <h2>Find your everyday essential.</h2>
        <p>Explore skincare favorites chosen to make your routine feel a little more special.</p>
    </div>

    <div class="products-grid">
        <?php foreach ($products as $product): ?>
            <article class="card product-card">
                <?php if ($product['image']): ?>
                    <img
                        class="product-thumb"
                        src="<?= e(BASE_URL) ?>/uploads/products/<?= e($product['image']) ?>"
                        alt="<?= e($product['name']) ?>"
                        loading="lazy" decoding="async" width="320" height="240"
                    >
                <?php else: ?>
                    <img
                        class="product-thumb"
                        src="<?= e(BASE_URL) ?>/assets/img/1.jpg"
                        alt="<?= e($product['name']) ?>"
                        loading="lazy" decoding="async"
                    >
                <?php endif; ?>

                <h3><?= e($product['name']) ?></h3>
                <p class="product-brand"><?= e($product['brand_name']) ?></p>
                <p class="product-desc"><?= e(mb_strimwidth(strip_tags($product['description']), 0, 90, '...')) ?></p>
                <strong class="product-price"><?= rupiah($product['price']) ?></strong>

                <div class="product-action">
                    <a class="btn btn-outline product-link" href="<?= e(BASE_URL) ?>/product?slug=<?= e($product['slug']) ?>">
                        Detail
                    </a>
                </div>
            </article>
        <?php endforeach; ?>
    </div>

    <div class="show-all-wrap">
        <a class="btn" href="<?= e(BASE_URL) ?>/products">Show All Products</a>
    </div>
</section>

<?php require BASE_PATH . '/views/layouts/footer.php'; ?>