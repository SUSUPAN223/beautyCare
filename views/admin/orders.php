<?php
$title = 'Riwayat Pesanan';
require_admin();

$workspace = str_starts_with($_GET['url'] ?? '', '/head-admin') ? '/head-admin/orders' : '/admin/orders';
$invoiceSearch = mb_substr(trim($_GET['invoice'] ?? ''), 0, 80);
$year=(int)($_GET['year']??0);$month=(int)($_GET['month']??0);$day=(int)($_GET['day']??0);$today=($_GET['today']??'')==='1';
$year=($year>=2000&&$year<=2100)?$year:0;$month=($month>=1&&$month<=12)?$month:0;$day=($day>=1&&$day<=31)?$day:0;if(!$year){$month=0;$day=0;}if(!$month)$day=0;if($year&&$month&&$day&&!checkdate($month,$day,$year))$day=0;
$showOrderResults = $invoiceSearch !== '' || $today || ($year && $month && $day);
if ($invoiceSearch !== '') { $year = $month = $day = 0; $today = false; }
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 10;
$offset = ($page - 1) * $limit;

$where = ' WHERE 1=1 ';
$params = [];
if ($invoiceSearch !== '') { $where .= ' AND o.order_code LIKE ?'; $params[] = '%' . $invoiceSearch . '%'; }
if ($invoiceSearch === '') {
    if($today){$where.=' AND o.created_at>=CURRENT_DATE AND o.created_at<CURRENT_DATE + INTERVAL 1 DAY';}
    elseif($year&&$month&&$day){$start=sprintf('%04d-%02d-%02d',$year,$month,$day);$where.=' AND o.created_at>=? AND o.created_at<?';$params[]=$start.' 00:00:00';$params[]=(new DateTimeImmutable($start))->modify('+1 day')->format('Y-m-d 00:00:00');}
    elseif($year&&$month){$start=sprintf('%04d-%02d-01',$year,$month);$where.=' AND o.created_at>=? AND o.created_at<?';$params[]=$start;$params[]=(new DateTimeImmutable($start))->modify('+1 month')->format('Y-m-d');}
    elseif($year){$where.=' AND o.created_at>=? AND o.created_at<?';$params[]=$year.'-01-01';$params[]=($year+1).'-01-01';}
}

$countStmt = $pdo->prepare("SELECT COUNT(*) total FROM orders o $where");
$countStmt->execute($params);
$total = (int) $countStmt->fetch()['total'];
$totalPages = max(1, (int) ceil($total / $limit));
$page = min($page, $totalPages);
$offset = ($page - 1) * $limit;

$stmt = $pdo->prepare("
    SELECT o.id,o.order_code,o.total,o.shipping_cost,o.tracking_number,o.courier,o.order_status,o.payment_status,o.created_at,u.name AS user_name
    FROM orders o
    JOIN users u ON u.id = o.user_id
    $where
    ORDER BY o.created_at DESC,o.id DESC
    LIMIT ? OFFSET ?
");
$bindIndex=1;foreach($params as $value)$stmt->bindValue($bindIndex++,$value);$stmt->bindValue($bindIndex++,$limit,PDO::PARAM_INT);$stmt->bindValue($bindIndex,$offset,PDO::PARAM_INT);$stmt->execute();
$orders = $stmt->fetchAll();

require BASE_PATH . '/views/layouts/' . (str_starts_with($_GET['url'] ?? '', '/head-admin') ? 'head_admin_header.php' : 'admin_header.php');
?>

<h1>Riwayat Pesanan</h1>

<div class="order-history-actions"><a class="btn" href="<?= e(BASE_URL.$workspace) ?>?today=1"><i class="fa-solid fa-calendar-day"></i> Riwayat pesanan hari ini</a><a class="order-history-reset" href="<?= e(BASE_URL.$workspace) ?>">Semua periode</a></div>
<?php if($invoiceSearch===''&&!$today&&!$year): $periods=$pdo->query('SELECT YEAR(created_at) year,COUNT(*) total FROM orders GROUP BY YEAR(created_at) ORDER BY year DESC')->fetchAll(); ?><section class="card period-section"><h3>Pilih tahun</h3><div class="period-cards"><?php foreach($periods as $period): ?><a class="card" href="<?= e(BASE_URL.$workspace) ?>?year=<?= (int)$period['year'] ?>"><strong><?= (int)$period['year'] ?></strong><small><?= (int)$period['total'] ?> pesanan</small></a><?php endforeach; ?><?php if(!$periods): ?><p>Belum ada riwayat pesanan.</p><?php endif; ?></div></section><?php endif; ?>
<?php if($invoiceSearch===''&&$year&&!$month): $stmt=$pdo->prepare('SELECT MONTH(created_at) period,COUNT(*) total FROM orders WHERE created_at>=? AND created_at<? GROUP BY MONTH(created_at) ORDER BY period DESC');$stmt->execute([$year.'-01-01',($year+1).'-01-01']);$periods=$stmt->fetchAll(); ?><section class="card period-section"><h3><?= $year ?> · Pilih bulan</h3><div class="period-cards"><?php foreach($periods as $period): ?><a class="card" href="<?= e(BASE_URL.$workspace) ?>?year=<?= $year ?>&amp;month=<?= (int)$period['period'] ?>"><strong><?= e(date('F',mktime(0,0,0,(int)$period['period'],1))) ?></strong><small><?= (int)$period['total'] ?> pesanan</small></a><?php endforeach; ?><?php if(!$periods): ?><p>Tidak ada pesanan pada tahun ini.</p><?php endif; ?></div></section><?php endif; ?>
<?php if($invoiceSearch===''&&$year&&$month&&!$day): $start=sprintf('%04d-%02d-01',$year,$month);$stmt=$pdo->prepare('SELECT DATE(created_at) period,COUNT(*) total FROM orders WHERE created_at>=? AND created_at<? GROUP BY DATE(created_at) ORDER BY period DESC');$stmt->execute([$start,(new DateTimeImmutable($start))->modify('+1 month')->format('Y-m-d')]);$periods=$stmt->fetchAll(); ?><section class="card period-section"><h3><?= e(date('F Y',strtotime($start))) ?> · Pilih tanggal</h3><div class="period-cards"><?php foreach($periods as $period): ?><a class="card" href="<?= e(BASE_URL.$workspace) ?>?year=<?= $year ?>&amp;month=<?= $month ?>&amp;day=<?= (int)date('j',strtotime($period['period'])) ?>"><strong><?= e(date('d M Y',strtotime($period['period']))) ?></strong><small><?= (int)$period['total'] ?> pesanan</small></a><?php endforeach; ?><?php if(!$periods): ?><p>Tidak ada pesanan pada bulan ini.</p><?php endif; ?></div></section><?php endif; ?>

<form method="get" class="invoice-search-form" action="<?= e(BASE_URL.$workspace) ?>">
    <label for="orderInvoiceSearch">Cari berdasarkan invoice</label>
    <div class="invoice-search-controls"><input id="orderInvoiceSearch" type="search" name="invoice" value="<?= e($invoiceSearch) ?>" placeholder="Contoh: INV-2026..."><button class="btn" type="submit"><i class="fa-solid fa-magnifying-glass"></i> Cari</button><?php if($invoiceSearch!==''): ?><a class="invoice-search-clear" href="<?= e(BASE_URL.$workspace) ?><?= $year?'?year='.$year.($month?'&month='.$month:'').($day?'&day='.$day:''):($today?'?today=1':'') ?>">Hapus pencarian</a><?php endif; ?></div>
</form>

<?php if($showOrderResults): ?><div class="admin-table-wrap"><table class="table admin-table">
    <thead>
        <tr>
            <th>Invoice</th>
            <th>User</th>
            <th>Ongkir</th>
            <th>Total</th>
            <th>Resi</th>
            <th>Order Status</th>
            <th>Payment</th>
            <th>Aksi</th>
        </tr>
    </thead>

    <tbody>
        <?php foreach ($orders as $order): ?>
            <tr>
                <td><?= e($order['order_code']) ?></td>
                <td><?= e($order['user_name']) ?></td>
                <td><?= rupiah($order['shipping_cost'] ?? 0) ?></td>
                <td><?= rupiah($order['total']) ?></td>
                <td>
                    <?php if (!empty($order['tracking_number'])): ?>
                        <span style="font-family:monospace;font-size:13px;"><?= e($order['tracking_number']) ?></span>
                        <?php if (!empty($order['courier'])): ?>
                            <br><small style="color:#64748b;"><?= e(strtoupper($order['courier'])) ?></small>
                        <?php endif; ?>
                    <?php else: ?>
                        <em style="color:#94a3b8;">Belum ada resi</em>
                    <?php endif; ?>
                </td>
                <td><?= order_status_badge($order['order_status']) ?></td>
                <td><?= order_status_badge($order['payment_status']) ?></td>
                <td>
<a href="<?= e(BASE_URL) ?>/<?= is_head_admin()&&str_starts_with($_GET['url']??'','/head-admin')?'head-admin/order-detail-admin':'admin/order-detail' ?>?id=<?= (int)$order['id'] ?>">
                        Detail
                    </a>
                </td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table></div>

<?php pagination_links($page, $totalPages, $workspace, ['invoice'=>$invoiceSearch?:null,'year'=>$year?:null,'month'=>$month?:null,'day'=>$day?:null,'today'=>$today?'1':null]); ?>
<?php elseif($year&&$month): ?><p class="card">Pilih tanggal untuk melihat pesanan pada hari tersebut.</p><?php elseif($year): ?><p class="card">Pilih bulan untuk melihat riwayat pesanan.</p><?php else: ?><p class="order-explorer-hint">Pilih tahun untuk menelusuri riwayat, atau gunakan pencarian invoice untuk akses cepat.</p><?php endif; ?>

<?php require BASE_PATH . '/views/layouts/' . (str_starts_with($_GET['url'] ?? '', '/head-admin') ? 'head_admin_footer.php' : 'admin_footer.php'); ?>