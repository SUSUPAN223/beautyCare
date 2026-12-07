<?php
// app/Controllers/ReportController.php

class ReportController {
    
    public function index() {
        $filterType = $_GET['filter_type'] ?? 'all';
        $startDate  = $_GET['start_date'] ?? '';
        $endDate    = $_GET['end_date'] ?? '';

        // Tentukan rentang tanggal berdasarkan filter_type
        $today = date('Y-m-d');
        
        switch ($filterType) {
            case 'today':
                $startDate = $today;
                $endDate   = $today;
                break;
            case 'weekly':
                $startDate = date('Y-m-d', strtotime('-7 days'));
                $endDate   = $today;
                break;
            case 'monthly':
                $startDate = date('Y-m-01'); // Awal bulan ini
                $endDate   = date('Y-m-t');  // Akhir bulan ini
                break;
            case 'custom':
                // Menggunakan $startDate dan $endDate dari input user
                break;
            default:
                // All / Tanpa filter tanggal
                $startDate = '';
                $endDate   = '';
                break;
        }

        // Ambil data dari database menggunakan PDO/MySQLi
        $reports = $this->getSalesReportData($startDate, $endDate);
        
        // Hitung Ringkasan KPI
        $totalRevenue = array_sum(array_column($reports, 'total_price'));
        $totalOrders  = count($reports);

        require_once __DIR__ . '/../../views/admin/reports.php';
    }

    private function getSalesReportData($startDate, $endDate) {
        $db = Database::getInstance()->getConnection(); // Sesuaikan dengan helper DB projek Anda
        
        $sql = "SELECT o.id, o.order_number, o.created_at, u.name as customer_name, 
                       o.total_price, o.status, o.payment_status 
                FROM orders o 
                JOIN users u ON o.user_id = u.id 
                WHERE 1=1";
        
        $params = [];
        
        if (!empty($startDate) && !empty($endDate)) {
            $sql .= " AND DATE(o.created_at) BETWEEN :start_date AND :end_date";
            $params[':start_date'] = $startDate;
            $params[':end_date']   = $endDate;
        }

        $sql .= " ORDER BY o.created_at DESC";

        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}