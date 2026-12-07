<?php
$title = 'Riwayat Penjualan';
require_head_admin();

$year = isset($_GET['year']) ? (int)$_GET['year'] : 0;
$month = isset($_GET['month']) ? (int)$_GET['month'] : 0;
$day = isset($_GET['day']) ? (int)$_GET['day'] : 0;

$year = ($year >= 2000 && $year <= 2100) ? $year : 0;
$month = ($month >= 1 && $month <= 12) ? $month : 0;
$day = ($day >= 1 && $day <= 31) ? $day : 0;

if (!$year) { $month = 0; $day = 0; }
if (!$month) $day = 0;
if ($year && $month && $day && !checkdate($month, $day, $year)) $day = 0;

$limit = 25;
$orders = [];
$folders = [];
$monthlyTotals = [];
$selectedDate = '';

if (!$year) {
    $stmt = $pdo->query("SELECT YEAR(created_at) AS period, COUNT(*) AS order_count, COALESCE(SUM(total),0) AS revenue FROM orders WHERE payment_status='paid' GROUP BY YEAR(created_at) ORDER BY period DESC");
    $folders = $stmt->fetchAll();
} elseif (!$month) {
    $stmt = $pdo->prepare("SELECT MONTH(created_at) AS period, COUNT(*) AS order_count, COALESCE(SUM(total),0) AS revenue FROM orders WHERE payment_status='paid' AND YEAR(created_at)=? GROUP BY MONTH(created_at) ORDER BY period DESC");
    $stmt->execute([$year]);
    $folders = $stmt->fetchAll();

    $chart = $pdo->prepare("SELECT MONTH(created_at) AS month, COALESCE(SUM(total),0) AS revenue FROM orders WHERE payment_status='paid' AND YEAR(created_at)=? GROUP BY MONTH(created_at) ORDER BY month");
    $chart->execute([$year]);
    foreach ($chart->fetchAll() as $row) {
        $monthlyTotals[(int)$row['month']] = (float)$row['revenue'];
    }
} elseif (!$day) {
    $start = sprintf('%04d-%02d-01', $year, $month);
    $end = (new DateTimeImmutable($start))->modify('+1 month')->format('Y-m-d');
    
    $stmt = $pdo->prepare("SELECT DATE(created_at) AS period, COUNT(*) AS order_count, COALESCE(SUM(total),0) AS revenue FROM orders WHERE payment_status='paid' AND created_at>=? AND created_at<? GROUP BY DATE(created_at) ORDER BY period DESC");
    $stmt->execute([$start, $end]);
    $folders = $stmt->fetchAll();
} else {
    $selectedDate = sprintf('%04d-%02d-%02d', $year, $month, $day);
    if (checkdate($month, $day, $year)) {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE payment_status='paid' AND created_at>=? AND created_at<?");
        $stmt->execute([$selectedDate . ' 00:00:00', (new DateTimeImmutable($selectedDate))->modify('+1 day')->format('Y-m-d 00:00:00')]);
        $total = (int)$stmt->fetchColumn();

        $pages = max(1, (int)ceil($total / $limit));
        $page = min(max(1, (int)($_GET['page'] ?? 1)), $pages);

        $stmt = $pdo->prepare("SELECT o.id, o.order_code, o.recipient_name_snapshot, o.payment_method, o.total, o.created_at, o.order_status FROM orders o WHERE o.payment_status='paid' AND o.created_at>=? AND o.created_at<? ORDER BY o.created_at DESC, o.id DESC LIMIT ? OFFSET ?");
        $stmt->bindValue(1, $selectedDate . ' 00:00:00');
        $stmt->bindValue(2, (new DateTimeImmutable($selectedDate))->modify('+1 day')->format('Y-m-d 00:00:00'));
        $stmt->bindValue(3, $limit, PDO::PARAM_INT);
        $stmt->bindValue(4, ($page - 1) * $limit, PDO::PARAM_INT);
        $stmt->execute();
        $orders = $stmt->fetchAll();
    }
}

// Menyiapkan Query String untuk Tombol Ekspor
$exportQueryParams = http_build_query(array_filter([
    'year' => $year ?: null,
    'month' => $month ?: null,
    'day' => $day ?: null
]));

require BASE_PATH . '/views/layouts/head_admin_header.php';
?>
<div class="exec-page-heading d-flex justify-content-between align-items-center">
    <div>
        <p class="exec-eyebrow">PESANAN DENGAN PEMBAYARAN TERKONFIRMASI</p>
        <h1>Riwayat Penjualan</h1>
        <p class="exec-muted">Telusuri transaksi berdasarkan tahun, bulan, lalu tanggal.</p>
    </div>
    <!-- Tombol Ekspor CSV dan PDF (Menggunakan Route /head-admin/reports-export) -->
    <div class="exec-export-buttons" style="display: flex; gap: 8px;">
        <a href="<?= e(BASE_URL) ?>/head-admin/reports-export?format=csv&<?= $exportQueryParams ?>" class="btn btn-success btn-sm">
            <i class="fa-solid fa-file-excel"></i> Ekspor CSV / Excel
        </a>
        <a href="<?= e(BASE_URL) ?>/head-admin/reports-export?format=pdf&<?= $exportQueryParams ?>" target="_blank" class="btn btn-danger btn-sm">
            <i class="fa-solid fa-file-pdf"></i> Ekspor PDF / Cetak
        </a>
    </div>
</div>

<nav class="exec-breadcrumb" aria-label="Lokasi riwayat">
    <a href="<?= e(BASE_URL) ?>/head-admin/reports">Semua tahun</a>
    <?php if ($year): ?> <span>›</span> <a href="<?= e(BASE_URL) ?>/head-admin/reports?year=<?= $year ?>"><?= $year ?></a><?php endif; ?>
    <?php if ($month): ?> <span>›</span> <a href="<?= e(BASE_URL) ?>/head-admin/reports?year=<?= $year ?>&amp;month=<?= $month ?>"><?= e(date('F', mktime(0,0,0,$month,1))) ?></a><?php endif; ?>
    <?php if ($day): ?> <span>›</span> <strong><?= (int)$day ?> <?= e(date('F Y', mktime(0,0,0,$month,1,$year))) ?></strong><?php endif; ?>
</nav>

<?php if ($year && $month && $day): ?>
    <section class="exec-panel">
        <div class="exec-panel-heading">
            <div>
                <span class="exec-section-icon"><i class="fa-solid fa-receipt"></i></span>
                <div>
                    <h2>Order tanggal <?= e(date('d F Y', strtotime($selectedDate))) ?></h2>
                    <p>Tekan tombol mata untuk melihat rincian order.</p>
                </div>
            </div>
            <span class="exec-count"><?= isset($total) ? number_format($total) : '0' ?> order</span>
        </div>
        <div class="exec-order-list">
            <?php foreach ($orders as $order): ?>
                <article class="exec-order-row">
                    <div class="exec-order-icon"><i class="fa-solid fa-bag-shopping"></i></div>
                    <div class="exec-order-main">
                        <strong><?= e($order['order_code']) ?></strong>
                        <span><?= e($order['recipient_name_snapshot']) ?> · <?= e(date('H:i', strtotime($order['created_at']))) ?></span>
                    </div>
                    <div class="exec-order-total">
                        <strong><?= rupiah($order['total']) ?></strong>
                        <small><?= e(ucwords(str_replace('_',' ',$order['payment_method']))) ?></small>
                    </div>
                    <button class="exec-icon-button" type="button" aria-label="Lihat detail order <?= e($order['order_code']) ?>" data-order-id="<?= (int)$order['id'] ?>">
                        <i class="fa-solid fa-eye"></i>
                    </button>
                </article>
            <?php endforeach; ?>
            <?php if (!$orders): ?>
                <p class="exec-empty">Tidak ada pesanan terbayar pada tanggal ini.</p>
            <?php endif; ?>
        </div>
        <?php if (isset($pages)) pagination_links($page, $pages, '/head-admin/reports', ['year'=>$year,'month'=>$month,'day'=>$day]); ?>
    </section>

    <dialog class="exec-modal" id="orderDetailModal">
        <div class="exec-modal-head">
            <h2>Detail Order</h2>
            <button class="exec-icon-button" type="button" data-close-modal aria-label="Tutup"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <div class="exec-modal-body" id="orderDetailContent">
            <p class="exec-muted">Memuat detail...</p>
        </div>
    </dialog>

    <script>
    (()=>{
        const modal = document.getElementById('orderDetailModal'),
              body = document.getElementById('orderDetailContent');
        document.querySelectorAll('[data-order-id]').forEach(button => button.addEventListener('click', async () => {
            body.innerHTML = '<p class="exec-muted">Memuat detail...</p>';
            modal.showModal();
            try {
                const response = await fetch('<?= e(BASE_URL) ?>/head-admin/order-detail?id=' + encodeURIComponent(button.dataset.orderId), {
                    headers: {'X-Requested-With': 'XMLHttpRequest'}
                });
                if (!response.ok) throw new Error('Detail order tidak dapat dimuat.');
                body.innerHTML = await response.text();
            } catch (error) {
                body.textContent = error.message;
            }
        }));
        modal.querySelector('[data-close-modal]').addEventListener('click', () => modal.close());
        modal.addEventListener('click', event => { if (event.target === modal) modal.close(); });
    })();
    </script>
<?php else: ?>
    <?php if ($year && !$month): ?>
        <section class="exec-panel">
            <div class="exec-panel-heading">
                <div>
                    <span class="exec-section-icon"><i class="fa-solid fa-chart-column"></i></span>
                    <div>
                        <h2>Omzet bulanan · <?= $year ?></h2>
                        <p>Total penjualan terbayar per bulan.</p>
                    </div>
                </div>
            </div>
            <div class="exec-chart" role="img" aria-label="Diagram batang omzet per bulan">
                <?php 
                $chartMax = max(1, ...array_values($monthlyTotals ?: [0])); 
                for ($m = 1; $m <= 12; $m++):
                    $value = $monthlyTotals[$m] ?? 0;
                    $height = max(3, (int)round($value / $chartMax * 100)); 
                ?>
                    <div class="exec-chart-col">
                        <span class="exec-chart-value"><?= e(rupiah($value)) ?></span>
                        <div class="exec-chart-track">
                            <div class="exec-chart-bar" style="height: <?= $height ?>%;"></div>
                        </div>
                        <small><?= e(date('M', mktime(0,0,0,$m,1))) ?></small>
                    </div>
                <?php endfor; ?>
            </div>
        </section>
    <?php endif; ?>

    <section class="exec-folder-grid">
        <?php foreach ($folders as $folder): 
            $cleanPeriod = str_replace('\\', '', $folder['period']);
            $value = $cleanPeriod; 
            
            $next = $year ? ('/head-admin/reports?year='.$year.'&month='.(int)$value) : ('/head-admin/reports?year='.(int)$value); 
            $label = $year ? date('F', mktime(0,0,0,(int)$value,1)) : (string)$value; 
            
            if ($year && $month) {
                $label = date('d F Y', strtotime($value));
                $next = '/head-admin/reports?year='.$year.'&month='.$month.'&day='.date('j', strtotime($value)); 
            }
        ?>
            <a class="exec-folder" href="<?= e(BASE_URL . $next) ?>">
                <span class="exec-folder-icon"><i class="fa-solid fa-folder"></i></span>
                <span class="exec-folder-name"><?= e($label) ?></span>
                <span class="exec-folder-meta"><?= number_format((int)$folder['order_count']) ?> order · <?= rupiah($folder['revenue']) ?></span>
                <i class="fa-solid fa-chevron-right exec-folder-arrow"></i>
            </a>
        <?php endforeach; ?>
        <?php if (!$folders): ?>
            <div class="exec-panel exec-empty">Belum ada riwayat penjualan pada periode ini.</div>
        <?php endif; ?>
    </section>
<?php endif; ?>

<?php require BASE_PATH . '/views/layouts/head_admin_footer.php'; ?>