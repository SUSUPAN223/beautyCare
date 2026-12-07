<?php
require_head_admin();

$year   = isset($_GET['year']) ? (int)$_GET['year'] : 0;
$month  = isset($_GET['month']) ? (int)$_GET['month'] : 0;
$day    = isset($_GET['day']) ? (int)$_GET['day'] : 0;
$format = strtolower($_GET['format'] ?? 'csv');

// Validasi rentang tanggal
$year  = ($year >= 2000 && $year <= 2100) ? $year : 0;
$month = ($month >= 1 && $month <= 12) ? $month : 0;
$day   = ($day >= 1 && $day <= 31) ? $day : 0;

$where  = ["o.payment_status = 'paid'"];
$params = [];

if ($year) {
    $where[]  = "YEAR(o.created_at) = ?";
    $params[] = $year;
}
if ($month) {
    $where[]  = "MONTH(o.created_at) = ?";
    $params[] = $month;
}
if ($day) {
    $where[]  = "DAY(o.created_at) = ?";
    $params[] = $day;
}

$whereSql = implode(' AND ', $where);
$sql = "SELECT o.order_code, o.recipient_name_snapshot, o.payment_method, o.total, o.order_status, o.created_at 
        FROM orders o
        WHERE {$whereSql} 
        ORDER BY o.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

// ------------------------------------------
// 1. PROSES EKSPOR CSV / EXCEL
// ------------------------------------------
if ($format === 'csv') {
    while (ob_get_level()) { @ob_end_clean(); }
    
    $filename = "Laporan_Penjualan_" . date('Ymd_His') . ".csv";
    
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Pragma: no-cache');
    header('Expires: 0');

    $output = fopen('php://output', 'w');
    fputs($output, "\xEF\xBB\xBF"); // BOM UTF-8 untuk Excel

    fputcsv($output, ['Kode Order', 'Nama Penerima', 'Metode Pembayaran', 'Status Order', 'Tanggal Transaksi', 'Total (Rp)']);

    foreach ($rows as $row) {
        fputcsv($output, [
            $row['order_code'],
            $row['recipient_name_snapshot'] ?? '-',
            ucwords(str_replace('_', ' ', $row['payment_method'] ?? '-')),
            ucwords(str_replace('_', ' ', $row['order_status'] ?? '-')),
            $row['created_at'],
            $row['total']
        ]);
    }
    
    fclose($output);
    exit;
}

// ------------------------------------------
// 2. PROSES EKSPOR PDF / CETAK
// ------------------------------------------
if ($format === 'pdf') {
    while (ob_get_level()) { @ob_end_clean(); }
    
    $totalRevenue = array_sum(array_column($rows, 'total'));
    $periodeText  = $year ? ($day ? "$day/$month/$year" : ($month ? "Bulan $month Tahun $year" : "Tahun $year")) : "Semua Tahun";
    ?>
    <!DOCTYPE html>
    <html lang="id">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Laporan Penjualan - beautyCare</title>
        <style>
            body { font-family: Arial, sans-serif; font-size: 12px; margin: 24px; color: #222; }
            .header { text-align: center; margin-bottom: 20px; border-bottom: 2px solid #222; padding-bottom: 12px; }
            .header h2 { margin: 0 0 6px 0; font-size: 18px; text-transform: uppercase; }
            .header p { margin: 0; color: #555; font-size: 13px; }
            table { width: 100%; border-collapse: collapse; margin-top: 15px; }
            table, th, td { border: 1px solid #bbb; }
            th { background: #f2f2f2; padding: 8px; text-align: left; font-weight: 600; }
            td { padding: 8px; }
            .text-right { text-align: right; }
            .summary { margin-top: 20px; text-align: right; font-size: 13px; font-weight: bold; background: #f9f9f9; padding: 10px; border: 1px solid #ddd; }
            .no-print { margin-bottom: 16px; padding: 10px; background: #e9ecef; border-radius: 6px; display: flex; justify-content: space-between; align-items: center; }
            .btn-print { padding: 8px 16px; background: #0d6efd; color: #fff; border: none; border-radius: 4px; cursor: pointer; font-size: 13px; font-weight: 600; }
            @media print { .no-print { display: none !important; } }
        </style>
    </head>
    <body>
        <div class="no-print">
            <span>Klik tombol di kanan jika jendela cetak/PDF tidak muncul otomatis:</span>
            <button type="button" onclick="window.print()" class="btn-print">Cetak / Simpan PDF</button>
        </div>

        <div class="header">
            <h2>Laporan Riwayat Penjualan</h2>
            <p>Periode Transaksi: <?= e($periodeText) ?></p>
        </div>

        <table>
            <thead>
                <tr>
                    <th style="width: 5%;">No.</th>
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
                    <td><?= e($row['recipient_name_snapshot'] ?? '-') ?></td>
                    <td><?= e(ucwords(str_replace('_',' ',$row['payment_method'] ?? '-'))) ?></td>
                    <td><?= date('d/m/Y H:i', strtotime($row['created_at'])) ?></td>
                    <td class="text-right"><?= rupiah($row['total']) ?></td>
                </tr>
                <?php endforeach; ?>
                <?php if (!$rows): ?>
                <tr><td colspan="6" style="text-align: center; padding: 20px;">Tidak ada transaksi terbayar pada periode ini.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>

        <div class="summary">
            Total Transaksi: <?= count($rows) ?> Order &nbsp;|&nbsp; Total Omzet: <?= rupiah($totalRevenue) ?>
        </div>

        <script>
            window.addEventListener('load', function() {
                setTimeout(function() { window.print(); }, 300);
            });
        </script>
    </body>
    </html>
    <?php
    exit;
}

redirect('/head-admin/reports');