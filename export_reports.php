<?php
session_start();
require_once 'db.php';
require_once 'tcpdf/tcpdf.php';

// Check if user is logged in
if (!isset($_SESSION['role'])) {
    die('Unauthorized access');
}

$period = $_GET['period'] ?? 'monthly';

date_default_timezone_set('Asia/Manila');

// Create new PDF document
$pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);

// Set document information
$pdf->SetCreator('Inventory Management System');
$pdf->SetAuthor('Admin');
$pdf->SetTitle('Inventory Report - ' . ucfirst($period));
$pdf->SetSubject('Inventory Analytics Report');

// Set default header data
$pdf->SetHeaderData('', 0, 'Inventory Management System', "Report Period: " . ucfirst($period) . "\nGenerated: " . date('F d, Y h:i A'));

// Set header and footer fonts
$pdf->setHeaderFont(Array(PDF_FONT_NAME_MAIN, '', PDF_FONT_SIZE_MAIN));
$pdf->setFooterFont(Array(PDF_FONT_NAME_DATA, '', PDF_FONT_SIZE_DATA));

// Set default monospaced font
$pdf->SetDefaultMonospacedFont(PDF_FONT_MONOSPACED);

// Set margins
$pdf->SetMargins(15, 27, 15);
$pdf->SetHeaderMargin(5);
$pdf->SetFooterMargin(10);

// Set auto page breaks
$pdf->SetAutoPageBreak(TRUE, 15);

// Set image scale factor
$pdf->setImageScale(PDF_IMAGE_SCALE_RATIO);

// Add a page
$pdf->AddPage();

// Set font
$pdf->SetFont('helvetica', '', 10);

// Fetch analytics data
$data = fetchAnalyticsData($conn, $period);

// Generate PDF content
generatePDFContent($pdf, $data, $period);

// Close and output PDF document
$pdf->Output('inventory_report_' . $period . '_' . date('Y-m-d') . '.pdf', 'D');

// Functions to fetch and format data
function fetchAnalyticsData($conn, $period) {
    $dateRange = getDateRangeForPeriod($period);
    
    $data = [
        'summary' => getAnalyticsSummary($conn, $period, $dateRange),
        'stockDistribution' => getStockDistribution($conn, $period, $dateRange),
        'topStocked' => getTopStockedItems($conn, $period, $dateRange),
        'frequentlyDispensed' => getFrequentlyDispensed($conn, $period, $dateRange),
        'categoryStock' => getCategoryStock($conn, $period, $dateRange),
        'lowStock' => getLowStockItems($conn),
        'expired' => getExpiredItems($conn),
        'nearExpiry' => getNearExpiryItems($conn)
    ];
    
    return $data;
}

function getDateRangeForPeriod($period) {
    $now = new DateTime();
    
    switch ($period) {
        case 'weekly':
            $start = clone $now;
            $start->modify('sunday this week');
            $end = clone $start;
            $end->modify('+6 days');
            break;
            
        case 'monthly':
            $start = new DateTime('first day of this month');
            $end = new DateTime('last day of this month');
            break;
            
        case 'quarterly':
            $currentMonth = (int)$now->format('n');
            $quarterStart = floor(($currentMonth - 1) / 3) * 3 + 1;
            $start = new DateTime($now->format('Y') . '-' . $quarterStart . '-01');
            $end = clone $start;
            $end->modify('+3 months -1 day');
            break;
            
        case 'halfyear':
            $currentMonth = (int)$now->format('n');
            $halfStart = $currentMonth <= 6 ? 1 : 7;
            $start = new DateTime($now->format('Y') . '-' . $halfStart . '-01');
            $end = clone $start;
            $end->modify('+6 months -1 day');
            break;
            
        case 'yearly':
            $start = new DateTime($now->format('Y') . '-01-01');
            $end = new DateTime($now->format('Y') . '-12-31');
            break;
            
        default:
            $start = $now;
            $end = $now;
    }
    
    return [
        'start' => $start->format('Y-m-d'),
        'end' => $end->format('Y-m-d')
    ];
}

function getAnalyticsSummary($conn, $period, $dateRange) {
    $stmt = $conn->prepare("SELECT SUM(quantity) as total FROM products WHERE archived = 0 AND created_at BETWEEN ? AND ?");
    $stmt->execute([$dateRange['start'], $dateRange['end']]);
    $totalItems = $stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;
    
    $stmt = $conn->prepare("SELECT SUM(quantity) as total FROM stock_transactions WHERE transaction_type = 'stock-in' AND transaction_date BETWEEN ? AND ?");
    $stmt->execute([$dateRange['start'], $dateRange['end']]);
    $stockReceived = $stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;
    
    $stmt = $conn->prepare("SELECT SUM(quantity) as total FROM stock_transactions WHERE transaction_type = 'stock-out' AND transaction_date BETWEEN ? AND ?");
    $stmt->execute([$dateRange['start'], $dateRange['end']]);
    $stockDispensed = $stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;
    
    $stmt = $conn->prepare("SELECT SUM(quantity) as total FROM products WHERE archived = 0 AND expiration_date IS NOT NULL AND expiration_date BETWEEN ? AND ?");
    $stmt->execute([$dateRange['start'], $dateRange['end']]);
    $expiredItems = $stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;
    
    return [
        'totalItems' => (int)$totalItems,
        'stockReceived' => (int)$stockReceived,
        'stockDispensed' => (int)$stockDispensed,
        'expiredItems' => (int)$expiredItems
    ];
}

function getStockDistribution($conn, $period, $dateRange) {
    $stmt = $conn->prepare("SELECT category, SUM(quantity) as total FROM products WHERE archived = 0 AND created_at BETWEEN ? AND ? GROUP BY category");
    $stmt->execute([$dateRange['start'], $dateRange['end']]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getTopStockedItems($conn, $period, $dateRange) {
    $stmt = $conn->prepare("SELECT product_name, quantity, category FROM products WHERE archived = 0 AND quantity > 0 AND created_at BETWEEN ? AND ? ORDER BY quantity DESC LIMIT 10");
    $stmt->execute([$dateRange['start'], $dateRange['end']]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getFrequentlyDispensed($conn, $period, $dateRange) {
    $stmt = $conn->prepare("SELECT p.product_name, p.category, SUM(st.quantity) as total FROM stock_transactions st JOIN products p ON st.product_id = p.id WHERE st.transaction_type = 'stock-out' AND st.transaction_date BETWEEN ? AND ? GROUP BY st.product_id, p.product_name, p.category ORDER BY total DESC LIMIT 10");
    $stmt->execute([$dateRange['start'], $dateRange['end']]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getCategoryStock($conn, $period, $dateRange) {
    $stmt = $conn->prepare("SELECT category, SUM(quantity) as total FROM products WHERE archived = 0 GROUP BY category");
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getLowStockItems($conn) {
    $stmt = $conn->prepare("SELECT product_name, quantity, category, storage_location FROM products WHERE archived = 0 AND quantity > 0 AND quantity <= 10 AND (expiration_date IS NULL OR expiration_date >= CURDATE()) ORDER BY quantity ASC");
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getExpiredItems($conn) {
    $stmt = $conn->prepare("SELECT product_name, quantity, category, expiration_date FROM products WHERE archived = 0 AND expiration_date IS NOT NULL AND expiration_date < CURDATE() ORDER BY expiration_date ASC");
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getNearExpiryItems($conn) {
    $stmt = $conn->prepare("SELECT product_name, quantity, category, expiration_date, DATEDIFF(expiration_date, CURDATE()) as days_left FROM products WHERE archived = 0 AND expiration_date IS NOT NULL AND expiration_date >= CURDATE() AND DATEDIFF(expiration_date, CURDATE()) <= 30 ORDER BY days_left ASC");
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function generatePDFContent($pdf, $data, $period) {
    // Title
    $pdf->SetFont('helvetica', 'B', 16);
    $pdf->Cell(0, 10, 'Inventory Analytics Report', 0, 1, 'C');
    $pdf->SetFont('helvetica', '', 10);
    $pdf->Cell(0, 5, 'Period: ' . ucfirst($period), 0, 1, 'C');
    $pdf->Ln(5);
    
    // Summary Section
    $pdf->SetFont('helvetica', 'B', 14);
    $pdf->SetFillColor(59, 130, 246);
    $pdf->SetTextColor(255, 255, 255);
    $pdf->Cell(0, 8, 'Summary Statistics', 0, 1, 'L', true);
    $pdf->SetTextColor(0, 0, 0);
    $pdf->SetFont('helvetica', '', 10);
    $pdf->Ln(2);
    
    // Summary table
    $summaryHtml = '
    <table border="1" cellpadding="5" style="border-collapse: collapse; width: 100%;">
        <tr style="background-color: #f3f4f6; font-weight: bold;">
            <th width="50%">Metric</th>
            <th width="50%" align="center">Value</th>
        </tr>
        <tr>
            <td>Total Items</td>
            <td align="center">' . number_format($data['summary']['totalItems']) . '</td>
        </tr>
        <tr>
            <td>Stock Received</td>
            <td align="center">' . number_format($data['summary']['stockReceived']) . '</td>
        </tr>
        <tr>
            <td>Stock Dispensed</td>
            <td align="center">' . number_format($data['summary']['stockDispensed']) . '</td>
        </tr>
        <tr>
            <td>Expired Items</td>
            <td align="center">' . number_format($data['summary']['expiredItems']) . '</td>
        </tr>
    </table>';
    
    $pdf->writeHTML($summaryHtml, true, false, true, false, '');
    $pdf->Ln(8);
    
    // Stock Distribution by Category
    $pdf->SetFont('helvetica', 'B', 14);
    $pdf->SetFillColor(59, 130, 246);
    $pdf->SetTextColor(255, 255, 255);
    $pdf->Cell(0, 8, 'Stock Distribution by Category', 0, 1, 'L', true);
    $pdf->SetTextColor(0, 0, 0);
    $pdf->SetFont('helvetica', '', 10);
    $pdf->Ln(2);
    
    if (!empty($data['stockDistribution'])) {
        $distHtml = '<table border="1" cellpadding="5" style="border-collapse: collapse; width: 100%;">
            <tr style="background-color: #f3f4f6; font-weight: bold;">
                <th width="50%">Category</th>
                <th width="50%" align="center">Quantity</th>
            </tr>';
        
        foreach ($data['stockDistribution'] as $item) {
            $distHtml .= '<tr>
                <td>' . htmlspecialchars($item['category']) . '</td>
                <td align="center">' . number_format($item['total']) . '</td>
            </tr>';
        }
        
        $distHtml .= '</table>';
        $pdf->writeHTML($distHtml, true, false, true, false, '');
    }
    $pdf->Ln(8);
    
    // Top 10 Stocked Items
    $pdf->SetFont('helvetica', 'B', 14);
    $pdf->SetFillColor(59, 130, 246);
    $pdf->SetTextColor(255, 255, 255);
    $pdf->Cell(0, 8, 'Top 10 Most Stocked Items', 0, 1, 'L', true);
    $pdf->SetTextColor(0, 0, 0);
    $pdf->SetFont('helvetica', '', 10);
    $pdf->Ln(2);
    
    if (!empty($data['topStocked'])) {
        $topHtml = '<table border="1" cellpadding="5" style="border-collapse: collapse; width: 100%;">
            <tr style="background-color: #f3f4f6; font-weight: bold;">
                <th width="10%" align="center">#</th>
                <th width="50%">Product Name</th>
                <th width="20%">Category</th>
                <th width="20%" align="center">Quantity</th>
            </tr>';
        
        $counter = 1;
        foreach ($data['topStocked'] as $item) {
            $topHtml .= '<tr>
                <td align="center">' . $counter++ . '</td>
                <td>' . htmlspecialchars($item['product_name']) . '</td>
                <td>' . htmlspecialchars($item['category']) . '</td>
                <td align="center">' . number_format($item['quantity']) . '</td>
            </tr>';
        }
        
        $topHtml .= '</table>';
        $pdf->writeHTML($topHtml, true, false, true, false, '');
    }
    
    // Add new page for more data
    $pdf->AddPage();
    
    // Frequently Dispensed Items
    $pdf->SetFont('helvetica', 'B', 14);
    $pdf->SetFillColor(59, 130, 246);
    $pdf->SetTextColor(255, 255, 255);
    $pdf->Cell(0, 8, 'Top 10 Frequently Dispensed Items', 0, 1, 'L', true);
    $pdf->SetTextColor(0, 0, 0);
    $pdf->SetFont('helvetica', '', 10);
    $pdf->Ln(2);
    
    if (!empty($data['frequentlyDispensed'])) {
        $dispHtml = '<table border="1" cellpadding="5" style="border-collapse: collapse; width: 100%;">
            <tr style="background-color: #f3f4f6; font-weight: bold;">
                <th width="10%" align="center">#</th>
                <th width="50%">Product Name</th>
                <th width="20%">Category</th>
                <th width="20%" align="center">Total Dispensed</th>
            </tr>';
        
        $counter = 1;
        foreach ($data['frequentlyDispensed'] as $item) {
            $dispHtml .= '<tr>
                <td align="center">' . $counter++ . '</td>
                <td>' . htmlspecialchars($item['product_name']) . '</td>
                <td>' . htmlspecialchars($item['category']) . '</td>
                <td align="center">' . number_format($item['total']) . '</td>
            </tr>';
        }
        
        $dispHtml .= '</table>';
        $pdf->writeHTML($dispHtml, true, false, true, false, '');
    }
    $pdf->Ln(8);
    
    // Low Stock Items
    $pdf->SetFont('helvetica', 'B', 14);
    $pdf->SetFillColor(251, 146, 60);
    $pdf->SetTextColor(255, 255, 255);
    $pdf->Cell(0, 8, 'Low Stock Items (≤10 units)', 0, 1, 'L', true);
    $pdf->SetTextColor(0, 0, 0);
    $pdf->SetFont('helvetica', '', 10);
    $pdf->Ln(2);
    
    if (!empty($data['lowStock'])) {
        $lowHtml = '<table border="1" cellpadding="5" style="border-collapse: collapse; width: 100%;">
            <tr style="background-color: #f3f4f6; font-weight: bold;">
                <th width="40%">Product Name</th>
                <th width="20%">Category</th>
                <th width="15%" align="center">Quantity</th>
                <th width="25%">Location</th>
            </tr>';
        
        foreach ($data['lowStock'] as $item) {
            $lowHtml .= '<tr>
                <td>' . htmlspecialchars($item['product_name']) . '</td>
                <td>' . htmlspecialchars($item['category']) . '</td>
                <td align="center" style="color: #f97316; font-weight: bold;">' . $item['quantity'] . '</td>
                <td>' . htmlspecialchars($item['storage_location']) . '</td>
            </tr>';
        }
        
        $lowHtml .= '</table>';
        $pdf->writeHTML($lowHtml, true, false, true, false, '');
    } else {
        $pdf->Cell(0, 8, 'No low stock items', 0, 1, 'L');
    }
    $pdf->Ln(8);
    
    // Expired Items
    $pdf->SetFont('helvetica', 'B', 14);
    $pdf->SetFillColor(239, 68, 68);
    $pdf->SetTextColor(255, 255, 255);
    $pdf->Cell(0, 8, 'Expired Items', 0, 1, 'L', true);
    $pdf->SetTextColor(0, 0, 0);
    $pdf->SetFont('helvetica', '', 10);
    $pdf->Ln(2);
    
    if (!empty($data['expired'])) {
        $expHtml = '<table border="1" cellpadding="5" style="border-collapse: collapse; width: 100%;">
            <tr style="background-color: #f3f4f6; font-weight: bold;">
                <th width="40%">Product Name</th>
                <th width="20%">Category</th>
                <th width="15%" align="center">Quantity</th>
                <th width="25%" align="center">Expiry Date</th>
            </tr>';
        
        foreach ($data['expired'] as $item) {
            $expHtml .= '<tr>
                <td>' . htmlspecialchars($item['product_name']) . '</td>
                <td>' . htmlspecialchars($item['category']) . '</td>
                <td align="center">' . $item['quantity'] . '</td>
                <td align="center" style="color: #dc2626; font-weight: bold;">' . date('M d, Y', strtotime($item['expiration_date'])) . '</td>
            </tr>';
        }
        
        $expHtml .= '</table>';
        $pdf->writeHTML($expHtml, true, false, true, false, '');
    } else {
        $pdf->Cell(0, 8, 'No expired items', 0, 1, 'L');
    }
    $pdf->Ln(8);
    
    // Near Expiry Items
    $pdf->SetFont('helvetica', 'B', 14);
    $pdf->SetFillColor(234, 179, 8);
    $pdf->SetTextColor(255, 255, 255);
    $pdf->Cell(0, 8, 'Items Expiring Within 30 Days', 0, 1, 'L', true);
    $pdf->SetTextColor(0, 0, 0);
    $pdf->SetFont('helvetica', '', 10);
    $pdf->Ln(2);
    
    if (!empty($data['nearExpiry'])) {
        $nearHtml = '<table border="1" cellpadding="5" style="border-collapse: collapse; width: 100%;">
            <tr style="background-color: #f3f4f6; font-weight: bold;">
                <th width="35%">Product Name</th>
                <th width="18%">Category</th>
                <th width="12%" align="center">Quantity</th>
                <th width="20%" align="center">Expiry Date</th>
                <th width="15%" align="center">Days Left</th>
            </tr>';
        
        foreach ($data['nearExpiry'] as $item) {
            $nearHtml .= '<tr>
                <td>' . htmlspecialchars($item['product_name']) . '</td>
                <td>' . htmlspecialchars($item['category']) . '</td>
                <td align="center">' . $item['quantity'] . '</td>
                <td align="center">' . date('M d, Y', strtotime($item['expiration_date'])) . '</td>
                <td align="center" style="color: #ca8a04; font-weight: bold;">' . $item['days_left'] . '</td>
            </tr>';
        }
        
        $nearHtml .= '</table>';
        $pdf->writeHTML($nearHtml, true, false, true, false, '');
    } else {
        $pdf->Cell(0, 8, 'No items expiring within 30 days', 0, 1, 'L');
    }
    
    // Footer note
    $pdf->Ln(10);
    $pdf->SetFont('helvetica', 'I', 8);
    $pdf->SetTextColor(128, 128, 128);
    $pdf->Cell(0, 5, 'This report was automatically generated by the Inventory Management System', 0, 1, 'C');
}
?>