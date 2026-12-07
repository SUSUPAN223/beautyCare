<?php
require_head_admin();

$year   = isset($_GET['year']) ? (int)$_GET['year'] : 0;
$month  = isset($_GET['month']) ? (int)$_GET['month'] : 0;
$day    = isset($_GET['day']) ? (int)$_GET['day'] : 0;
$format = $_GET['format'] ?? 'csv';

$where  = ["payment_status = 'paid'"];
$params = [];

if ($year) {
    $where[]  = "YEAR(created_at) = ?";
    $params[] = $year;
}
if ($month) {
    $where[]  = "MONTH(created_at) = ?";
    $params[] = $month;
}
if ($day) {
    $where[]  = "DAY(created_at) = ?";
    $params[] = $day;
}

$whereSql = implode(' AND ', $where);
$sql = "SELECT order_code, recipient_name_snapshot, payment_method, total, order_status, created_at 
        FROM orders 
        WHERE {$whereSql} 
        ORDER BY created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

if ($format === 'csv') {
    $filename = "Laporan_Penjualan_" . date('Ymd_His') . ".csv";
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');

    $output = fopen('php://output', 'w');
    fputs($output, "\xEF\xBB\xBF");

    fputcsv($output, ['Kode Order', 'Nama Penerima', 'Metode Pembayaran', 'Status Order', 'Tanggal Transaksi', 'Total (Rp)']);

    foreach ($rows as $row) {
        fputcsv($output, [
            $row['order_code'],
            $row['recipient_name_snapshot'],
            ucwords(str_replace('_', ' ', $row['payment_method'])),
            ucwords(str_replace('_', ' ', $row['order_status'])),
            $row['created_at'],
            $row['total']
        ]);
    }
    fclose($output);
    exit;
}

if ($format === 'pdf') {
    $totalRevenue = array_sum(array_column($rows, 'total'));
    ?>
    <!DOCTYPE html>
    <html lang="id">
    <head>
        <meta charset="UTF-8">
        <title>Laporan Penjualan - beautyCare</title>
        <style>
            body { font-family: Arial, sans-serif; font-size: 12px; margin: 20px; }
            h2, p { margin: 4px 0; text-align: center; }
            .header { margin-bottom: 20px; border-bottom: 2px solid #333; padding-bottom: 10px; }
            table { width: 100%; border-collapse: collapse; margin-top: 15px; }
            table, th, td { border: 1px solid #ccc; }
            th { background: #f4f4f4; padding: 8px; text-align: left; }
            td { padding: 6px 8px; }
            .text-right { text-align: right; }
            .summary { margin-top: 15px; text-align: right; font-size: 13px; font-weight: bold; }
            @media print { .no-print { display: none; } }
        </style>
    </head>
    <body>
        <div class="no-print" style="margin-bottom: 15px;">
            <button onclick="window.print()" style="padding: 8px 16px; background: #007bff; color: white; border: none; cursor: pointer; border-radius: 4px;">Cetak / Simpan PDF</button>
        </div>
        <div class="header">
            <h2>LAPORAN RIWAYAT PENJUALAN BEAUTYCARE</h2>
            <p>Periode: <?= $year ? ($day ? "$day/$month/$year" : ($month ? "Bulan $month Tahun $year" : "Tahun $year")) : "Semua Tahun" ?></p>
        </div>
        <table>
            <thead>
                <tr>
                    <th>No.</th>
                    <th>Kode Order</th>
                    <th>Penerima</th>
                    <th>Metode Pembayaran</th>
                    <th>Tanggal</th>
                    <th class="text-right">Total</th>
                </tr>
            </thead>
            <tbody>
                <?php $no = 1; foreach ($rows as $row): ?>
                <tr>
                    <td><?= $no++ ?></td>
                    <td>#<?= e($row['order_code']) ?></td>
                    <td><?= e($row['recipient_name_snapshot']) ?></td>
                    <td><?= e(ucwords(str_replace('_',' ',$row['payment_method']))) ?></td>
                    <td><?= date('d/m/Y H:i', strtotime($row['created_at'])) ?></td>
                    <td class="text-right"><?= rupiah($row['total']) ?></td>
                </tr>
                <?php endforeach; ?>
                <?php if (!$rows): ?>
                <tr><td colspan="6" style="text-align: center;">Tidak ada transaksi terbayar pada periode ini.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
        <div class="summary">
            Total Transaksi: <?= count($rows) ?> Order | Total Omzet: <?= rupiah($totalRevenue) ?>
        </div>
        <script>window.onload = function() { window.print(); }</script>
    </body>
    </html>
    <?php
    exit;
}