<?php
$title = 'Stock Movement';
require_admin();
$adminWorkspace = str_starts_with($_GET['url'] ?? '', '/head-admin') ? '/head-admin' : '/admin';
$stockRoute = $adminWorkspace === '/head-admin' ? '/product-stock' : '/products/stock';

$productId = (int) ($_GET['id'] ?? 0);

$productStmt = $pdo->prepare('SELECT id,name,stock FROM products WHERE id = ? LIMIT 1');
$productStmt->execute([$productId]);
$product = $productStmt->fetch();

if (!$product) {
    die('Produk tidak ditemukan.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $type = $_POST['movement_type'] ?? 'adjustment';
    if (!in_array($type, ['in', 'out', 'adjustment'], true)) {
        flash('error', 'Jenis perubahan stok tidak valid.');
        redirect($adminWorkspace . $stockRoute . '?id=' . $productId);
    }
    $qty = max(1, (int) ($_POST['qty'] ?? 0));
    $note = trim($_POST['note'] ?? '');

    if (is_head_admin()) {
        $pdo->beginTransaction();
        try {
            $locked = $pdo->prepare('SELECT stock FROM products WHERE id=? FOR UPDATE');
            $locked->execute([$productId]);
            if (!$locked->fetch()) throw new RuntimeException('Produk tidak ditemukan.');
            if ($type === 'in') {
                $pdo->prepare('UPDATE products SET stock=stock+? WHERE id=?')->execute([$qty, $productId]);
            } elseif ($type === 'out') {
                $pdo->prepare('UPDATE products SET stock=GREATEST(stock-?,0) WHERE id=?')->execute([$qty, $productId]);
            } else {
                $pdo->prepare('UPDATE products SET stock=? WHERE id=?')->execute([$qty, $productId]);
            }
            $pdo->prepare('INSERT INTO stock_movements(product_id,movement_type,qty,note,created_by) VALUES(?,?,?,?,?)')
                ->execute([$productId, $type, $qty, $note, current_user_id()]);
            $pdo->commit();
            admin_log('Pergerakan stok produk', ['product_id'=>$productId,'product_name'=>$product['name'],'movement_type'=>$type,'qty'=>$qty,'note'=>$note]);
            flash('success', 'Pergerakan stok langsung disimpan.');
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }
    } else {
        $stmt = $pdo->prepare("INSERT INTO product_change_requests(product_id,request_type,payload,requested_by) VALUES(?,'stock',?,?)");
        $stmt->execute([$productId, json_encode(['movement_type'=>$type,'qty'=>$qty,'note'=>$note], JSON_THROW_ON_ERROR), current_user_id()]);
        admin_log('Mengajukan perubahan stok', ['request_id'=>(int)$pdo->lastInsertId(),'product_id'=>$productId,'movement_type'=>$type,'qty'=>$qty]);
        flash('success', 'Pengajuan perubahan stok dikirim dan menunggu persetujuan Head Admin.');
    }
    redirect($adminWorkspace . $stockRoute . '?id=' . $productId);
}

$pendingRequests = [];
if (!is_head_admin()) {
    $pendingStmt = $pdo->prepare("SELECT id,request_type,payload,status,created_at FROM product_change_requests WHERE product_id=? AND requested_by=? AND request_type='stock' AND status='pending' ORDER BY id DESC LIMIT 10");
    $pendingStmt->execute([$productId, current_user_id()]);
    $pendingRequests = $pendingStmt->fetchAll();
}
$movementPage=max(1,(int)($_GET['movement_page']??1));$movementLimit=25;
$movementCount=$pdo->prepare('SELECT COUNT(*) FROM stock_movements WHERE product_id=?');$movementCount->execute([$productId]);$movementTotal=(int)$movementCount->fetchColumn();$movementPages=max(1,(int)ceil($movementTotal/$movementLimit));
$movementsStmt = $pdo->prepare('SELECT sm.id,sm.movement_type,sm.qty,sm.note,sm.created_at,u.name AS actor FROM stock_movements sm LEFT JOIN users u ON u.id=sm.created_by WHERE sm.product_id = ? ORDER BY sm.id DESC LIMIT ? OFFSET ?');
$movementsStmt->bindValue(1,$productId,PDO::PARAM_INT);$movementsStmt->bindValue(2,$movementLimit,PDO::PARAM_INT);$movementsStmt->bindValue(3,($movementPage-1)*$movementLimit,PDO::PARAM_INT);$movementsStmt->execute();
$movements = $movementsStmt->fetchAll();

require BASE_PATH . '/views/layouts/' . ($adminWorkspace === '/head-admin' ? 'head_admin_header.php' : 'admin_header.php');
?>
<h1>Stock Movement - <?= e($product['name']) ?></h1>
<?php if ($pendingRequests): ?><div class="card"><h2>Pengajuan menunggu persetujuan</h2><ul><?php foreach($pendingRequests as $request): $requestData=json_decode($request['payload'],true)?:[]; ?><li><?= e(ucfirst($requestData['movement_type']??'')) ?> <?= (int)($requestData['qty']??0) ?> unit — <?= e($request['created_at']) ?></li><?php endforeach; ?></ul></div><?php endif; ?>

<div class="grid two-cols">
    <form method="post" class="card form-grid">
        <?= csrf_input() ?>
        <label>Tipe
            <select name="movement_type">
                <option value="in">Stock In</option>
                <option value="out">Stock Out</option>
                <option value="adjustment">Adjustment</option>
            </select>
        </label>

        <label>Qty
            <input type="number" name="qty" min="1" required>
        </label>

        <label>Catatan
            <textarea name="note"></textarea>
        </label>

        <button class="btn">Simpan</button>
    </form>

    <div class="card">
        <table class="table">
            <thead>
                <tr>
                    <th>Tipe</th>
                    <th>Qty</th>
                    <th>Catatan</th>
                    <th>Tanggal</th>
                    <th>Oleh</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($movements as $movement): ?>
                    <tr>
                        <td><?= e($movement['movement_type']) ?></td>
                        <td><?= (int)$movement['qty'] ?></td>
                        <td><?= e($movement['note']) ?></td>
                        <td><?= e($movement['created_at']) ?></td>
                        <td><?= e($movement['actor'] ?? 'Tidak diketahui') ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php
$stockQuery=$_GET;
unset($stockQuery['url'],$stockQuery['movement_page'],$stockQuery['page']);
pagination_links($movementPage,$movementPages,$adminWorkspace.$stockRoute,array_merge($stockQuery,['id'=>$productId]),'movement_page');
?>

<?php require BASE_PATH . '/views/layouts/' . ($adminWorkspace === '/head-admin' ? 'head_admin_footer.php' : 'admin_footer.php'); ?>