<?php
$title = 'Persetujuan Perubahan Produk';
require_head_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $requestId = (int)($_POST['request_id'] ?? 0);
    $decision = $_POST['decision'] ?? '';
    $reviewNote = mb_substr(trim((string)($_POST['review_note'] ?? '')), 0, 500);

    if ($requestId < 1 || !in_array($decision, ['approve', 'reject'], true)) {
        flash('error', 'Keputusan pengajuan tidak valid.');
        redirect('/head-admin/product-requests');
    }

    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare('SELECT id,product_id,request_type,payload,status,requested_by FROM product_change_requests WHERE id=? FOR UPDATE');
        $stmt->execute([$requestId]);
        $request = $stmt->fetch();
        if (!$request || $request['status'] !== 'pending') throw new RuntimeException('Pengajuan tidak ditemukan atau sudah ditinjau.');
        $payload = json_decode($request['payload'], true, 512, JSON_THROW_ON_ERROR);

        if ($decision === 'approve') {
            $productCheck = $pdo->prepare('SELECT id FROM products WHERE id=? FOR UPDATE');
            $productCheck->execute([(int)$request['product_id']]);
            if (!$productCheck->fetch()) throw new RuntimeException('Produk pengajuan sudah tidak tersedia.');
            if ($request['request_type'] === 'stock') {
                $type = $payload['movement_type'] ?? '';
                $qty = (int)($payload['qty'] ?? 0);
                if (!in_array($type, ['in', 'out', 'adjustment'], true) || $qty < 1) throw new RuntimeException('Data pengajuan stok tidak valid.');
                $productStmt = $pdo->prepare('SELECT id,name FROM products WHERE id=?');
                $productStmt->execute([(int)$request['product_id']]);
                $product = $productStmt->fetch();
                if (!$product) throw new RuntimeException('Produk pengajuan sudah tidak tersedia.');
                if ($type === 'in') $pdo->prepare('UPDATE products SET stock=stock+? WHERE id=?')->execute([$qty, $product['id']]);
                elseif ($type === 'out') $pdo->prepare('UPDATE products SET stock=GREATEST(stock-?,0) WHERE id=?')->execute([$qty, $product['id']]);
                else $pdo->prepare('UPDATE products SET stock=? WHERE id=?')->execute([$qty, $product['id']]);
                $pdo->prepare('INSERT INTO stock_movements(product_id,movement_type,qty,note,created_by) VALUES(?,?,?,?,?)')
                    ->execute([$product['id'], $type, $qty, (string)($payload['note'] ?? ''), (int)$request['requested_by']]);
                admin_log('Menyetujui pengajuan perubahan stok', ['request_id'=>$requestId,'product_id'=>(int)$product['id'],'movement_type'=>$type,'qty'=>$qty]);
            } elseif ($request['request_type'] === 'gallery_upload') {
                $images = $payload['images'] ?? [];
                if (!is_array($images) || !$images || count($images) > 10) throw new RuntimeException('Data pengajuan galeri tidak valid.');
                $insert = $pdo->prepare('INSERT INTO product_images(product_id,image,is_primary) VALUES(?,?,0)');
                foreach ($images as $image) {
                    if (!is_string($image) || $image === '' || strlen($image) > 255) throw new RuntimeException('Nama file galeri tidak valid.');
                    $insert->execute([(int)$request['product_id'], $image]);
                }
                admin_log('Menyetujui pengajuan upload gallery', ['request_id'=>$requestId,'product_id'=>(int)$request['product_id'],'count'=>count($images)]);
            } else {
                throw new RuntimeException('Jenis pengajuan tidak dikenal.');
            }
        }

        $status = $decision === 'approve' ? 'approved' : 'rejected';
        $pdo->prepare('UPDATE product_change_requests SET status=?,reviewed_by=?,review_note=?,reviewed_at=NOW() WHERE id=? AND status=\'pending\'')
            ->execute([$status, current_user_id(), $reviewNote !== '' ? $reviewNote : null, $requestId]);
        admin_log($decision === 'approve' ? 'Menyetujui pengajuan perubahan produk' : 'Menolak pengajuan perubahan produk', ['request_id'=>$requestId,'type'=>$request['request_type'],'note'=>$reviewNote]);
        $pdo->commit();
        if ($decision === 'reject' && $request['request_type'] === 'gallery_upload') {
            foreach (($payload['images'] ?? []) as $image) {
                if (is_string($image) && $image !== '' && !str_starts_with($image, 'http')) {
                    delete_file_if_exists(UPLOAD_PRODUCT_DIR . basename($image));
                }
            }
        }
        flash('success', $decision === 'approve' ? 'Pengajuan disetujui dan diterapkan.' : 'Pengajuan ditolak.');
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        if ($decision === 'reject' && isset($request['request_type']) && $request['request_type'] === 'gallery_upload' && isset($payload['images']) && is_array($payload['images'])) {
            $statusCheck = $pdo->prepare('SELECT status FROM product_change_requests WHERE id=?');
            $statusCheck->execute([$requestId]);
            if ($statusCheck->fetchColumn() === 'rejected') {
                foreach ($payload['images'] as $image) {
                    if (is_string($image) && $image !== '' && !str_starts_with($image, 'http')) {
                        delete_file_if_exists(UPLOAD_PRODUCT_DIR . basename($image));
                    }
                }
            }
        }
        error_log('Product change request review failed: '.$e->getMessage());
        flash('error', $e instanceof RuntimeException ? $e->getMessage() : 'Pengajuan gagal diproses.');
    }
    redirect('/head-admin/product-requests');
}

$filter = $_GET['status'] ?? 'pending';
if (!in_array($filter, ['pending', 'approved', 'rejected', 'all'], true)) $filter = 'pending';
$where = $filter === 'all' ? '' : 'WHERE r.status=?';
$count = $pdo->prepare("SELECT COUNT(*) FROM product_change_requests r $where");
$filter === 'all' ? $count->execute() : $count->execute([$filter]);
$total = (int)$count->fetchColumn();
$limit = 20;
$pages = max(1, (int)ceil($total / $limit));
$page = min(max(1, (int)($_GET['page'] ?? 1)), $pages);
$sql = "SELECT r.id,r.product_id,r.request_type,r.payload,r.status,r.review_note,r.created_at,u.name requester,p.name product_name FROM product_change_requests r LEFT JOIN users u ON u.id=r.requested_by LEFT JOIN products p ON p.id=r.product_id $where ORDER BY (r.status='pending') DESC,r.created_at DESC LIMIT ? OFFSET ?";
$stmt = $pdo->prepare($sql);
if ($filter !== 'all') $stmt->bindValue(1, $filter);
$stmt->bindValue($filter === 'all' ? 1 : 2, $limit, PDO::PARAM_INT);
$stmt->bindValue($filter === 'all' ? 2 : 3, ($page - 1) * $limit, PDO::PARAM_INT);
$stmt->execute();
$requests = $stmt->fetchAll();
require BASE_PATH.'/views/layouts/head_admin_header.php';
?>
<div class="exec-page-heading"><div><p class="exec-eyebrow">TINJAUAN HEAD ADMIN</p><h1>Persetujuan Perubahan</h1><p class="exec-muted">Tinjau pengajuan perubahan stok dan upload galeri dari Admin.</p></div></div>
<section class="exec-panel">
    <form method="get" action="<?= e(BASE_URL) ?>/head-admin/product-requests" class="exec-filter"><label for="requestStatus">Status pengajuan</label><select id="requestStatus" name="status"><option value="pending" <?= $filter==='pending'?'selected':'' ?>>Menunggu</option><option value="approved" <?= $filter==='approved'?'selected':'' ?>>Disetujui</option><option value="rejected" <?= $filter==='rejected'?'selected':'' ?>>Ditolak</option><option value="all" <?= $filter==='all'?'selected':'' ?>>Semua</option></select><button class="exec-primary-button" type="submit">Terapkan</button></form>
    <div class="exec-table-wrap"><table class="exec-data-table"><thead><tr><th>Waktu</th><th>Produk</th><th>Jenis pengajuan</th><th>Detail</th><th>Pengaju</th><th>Status / tindakan</th></tr></thead><tbody>
    <?php foreach ($requests as $item): $data=json_decode($item['payload'],true) ?: []; $images=is_array($data['images']??null)?$data['images']:[]; ?>
        <tr><td><?= e(date('d M Y H:i',strtotime($item['created_at']))) ?></td><td><strong><?= e($item['product_name']??'Produk tidak tersedia') ?></strong><small class="exec-table-sub">#<?= (int)$item['product_id'] ?></small></td>
        <td><?= $item['request_type']==='stock'?'Perubahan stok':'Upload galeri' ?></td>
        <td><?php if($item['request_type']==='stock'): ?><?= e(ucfirst((string)($data['movement_type']??''))) ?> <?= (int)($data['qty']??0) ?> unit<?php if(!empty($data['note'])): ?><small class="exec-table-sub"><?= e($data['note']) ?></small><?php endif; ?><?php else: ?><?= count($images) ?> gambar<?php foreach($images as $image): ?><?php if(is_string($image)): ?><a class="exec-table-sub" target="_blank" rel="noopener" href="<?= e(str_starts_with($image,'http')?$image:BASE_URL.'/uploads/products/'.$image) ?>">Lihat gambar</a><?php endif; ?><?php endforeach; ?><?php endif; ?></td>
        <td><?= e($item['requester']??'Akun dihapus') ?></td><td><?php if($item['status']==='pending'): ?><form method="post" class="exec-request-review"><?= csrf_input() ?><input type="hidden" name="request_id" value="<?= (int)$item['id'] ?>"><input name="review_note" maxlength="500" placeholder="Catatan (opsional)"><button class="exec-primary-button" name="decision" value="approve">Setujui</button><button class="exec-secondary-button" name="decision" value="reject">Tolak</button></form><?php else: ?><strong><?= e(ucfirst($item['status'])) ?></strong><?php if($item['review_note']): ?><small class="exec-table-sub"><?= e($item['review_note']) ?></small><?php endif; ?><?php endif; ?></td></tr>
    <?php endforeach; ?>
    <?php if(!$requests): ?><tr><td colspan="6" class="exec-table-empty">Tidak ada pengajuan pada status ini.</td></tr><?php endif; ?>
    </tbody></table></div>
    <?php pagination_links($page,$pages,'/head-admin/product-requests',['status'=>$filter]); ?>
</section>
<style>.exec-request-review{display:grid;grid-template-columns:minmax(100px,1fr) auto auto;gap:5px;min-width:240px}.exec-request-review input{min-width:0;height:34px;padding:0 8px;border:1px solid var(--border);border-radius:8px;font:10px 'Poppins',sans-serif}.exec-request-review button{min-height:34px;padding:0 9px;font-size:9px}@media(max-width:900px){.exec-request-review{grid-template-columns:1fr}.exec-request-review button{width:100%}}</style>
<?php require BASE_PATH.'/views/layouts/head_admin_footer.php'; ?>