<?php
require_once 'config.php';
requireLogin();

// Install TCPDF: composer require tecnickcom/tcpdf
require_once 'vendor/autoload.php';

$tanggal_dari = $_GET['dari'] ?? date('Y-m-01');
$tanggal_sampai = $_GET['sampai'] ?? date('Y-m-d');

// Query data
$stmt = $pdo->prepare("
    SELECT t.*, p.nama_pelanggan
    FROM transaksi t
    JOIN pelanggan p ON t.id_pelanggan = p.id_pelanggan
    WHERE t.tanggal_transaksi BETWEEN ? AND ?
    ORDER BY t.tanggal_transaksi DESC
");
$stmt->execute([$tanggal_dari, $tanggal_sampai]);
$data = $stmt->fetchAll();

$total_omzet = array_sum(array_column($data, 'total_harga'));
$total_transaksi = count($data);

// Buat PDF
$pdf = new TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);

// Set document information
$pdf->SetCreator('Sistem Penjualan');
$pdf->SetAuthor('Sistem Penjualan');
$pdf->SetTitle('Laporan Transaksi Penjualan');

// Set margins
$pdf->SetMargins(15, 15, 15);
$pdf->SetHeaderMargin(5);
$pdf->SetFooterMargin(10);

// Set auto page breaks
$pdf->SetAutoPageBreak(TRUE, 15);

// Add a page
$pdf->AddPage();

// Logo dan Header (optional - jika ada logo)
// $pdf->Image('logo.png', 15, 10, 30, 0, 'PNG');

$pdf->SetFont('helvetica', 'B', 16);
$pdf->Cell(0, 10, 'LAPORAN TRANSAKSI PENJUALAN', 0, 1, 'C');

$pdf->SetFont('helvetica', '', 10);
$pdf->Cell(0, 5, 'Periode: ' . date('d F Y', strtotime($tanggal_dari)) . ' s/d ' . date('d F Y', strtotime($tanggal_sampai)), 0, 1, 'C');
$pdf->Ln(5);

// Ringkasan
$pdf->SetFillColor(230, 230, 230);
$pdf->SetFont('helvetica', 'B', 10);
$pdf->Cell(95, 7, 'Total Transaksi: ' . $total_transaksi, 1, 0, 'L', true);
$pdf->Cell(95, 7, 'Total Omzet: ' . formatRupiah($total_omzet), 1, 1, 'L', true);
$pdf->Ln(5);

// Tabel Header
$pdf->SetFillColor(68, 114, 196);
$pdf->SetTextColor(255, 255, 255);
$pdf->SetFont('helvetica', 'B', 9);

$pdf->Cell(10, 7, 'No', 1, 0, 'C', true);
$pdf->Cell(30, 7, 'ID Transaksi', 1, 0, 'C', true);
$pdf->Cell(25, 7, 'Tanggal', 1, 0, 'C', true);
$pdf->Cell(75, 7, 'Pelanggan', 1, 0, 'C', true);
$pdf->Cell(40, 7, 'Total Harga', 1, 1, 'C', true);

// Tabel Data
$pdf->SetTextColor(0, 0, 0);
$pdf->SetFont('helvetica', '', 8);

$no = 1;
$fill = false;

foreach ($data as $d) {
    $pdf->SetFillColor(245, 245, 245);
    
    $pdf->Cell(10, 6, $no++, 1, 0, 'C', $fill);
    $pdf->Cell(30, 6, '#TRX' . str_pad($d['id_transaksi'], 5, '0', STR_PAD_LEFT), 1, 0, 'C', $fill);
    $pdf->Cell(25, 6, date('d/m/Y', strtotime($d['tanggal_transaksi'])), 1, 0, 'C', $fill);
    $pdf->Cell(75, 6, $d['nama_pelanggan'], 1, 0, 'L', $fill);
    $pdf->Cell(40, 6, formatRupiah($d['total_harga']), 1, 1, 'R', $fill);
    
    $fill = !$fill;
}

// Total
$pdf->SetFont('helvetica', 'B', 9);
$pdf->SetFillColor(255, 255, 0);
$pdf->Cell(140, 7, 'TOTAL OMZET', 1, 0, 'R', true);
$pdf->Cell(40, 7, formatRupiah($total_omzet), 1, 1, 'R', true);

// Detail per hari (optional)
$pdf->Ln(5);
$pdf->SetFont('helvetica', 'B', 11);
$pdf->Cell(0, 7, 'Rekap Harian', 0, 1, 'L');

$stmt = $pdo->prepare("
    SELECT 
        tanggal_transaksi,
        COUNT(*) as jumlah_transaksi,
        SUM(total_harga) as total
    FROM transaksi
    WHERE tanggal_transaksi BETWEEN ? AND ?
    GROUP BY tanggal_transaksi
    ORDER BY tanggal_transaksi
");
$stmt->execute([$tanggal_dari, $tanggal_sampai]);
$rekap = $stmt->fetchAll();

$pdf->SetFont('helvetica', 'B', 9);
$pdf->SetFillColor(68, 114, 196);
$pdf->SetTextColor(255, 255, 255);
$pdf->Cell(60, 7, 'Tanggal', 1, 0, 'C', true);
$pdf->Cell(60, 7, 'Jumlah Transaksi', 1, 0, 'C', true);
$pdf->Cell(60, 7, 'Total Penjualan', 1, 1, 'C', true);

$pdf->SetTextColor(0, 0, 0);
$pdf->SetFont('helvetica', '', 8);
$fill = false;

foreach ($rekap as $r) {
    $pdf->SetFillColor(245, 245, 245);
    $pdf->Cell(60, 6, date('d F Y', strtotime($r['tanggal_transaksi'])), 1, 0, 'L', $fill);
    $pdf->Cell(60, 6, $r['jumlah_transaksi'] . ' transaksi', 1, 0, 'C', $fill);
    $pdf->Cell(60, 6, formatRupiah($r['total']), 1, 1, 'R', $fill);
    $fill = !$fill;
}

// Footer info
$pdf->Ln(10);
$pdf->SetFont('helvetica', 'I', 8);
$pdf->Cell(0, 5, 'Dicetak pada: ' . date('d F Y H:i:s'), 0, 1, 'L');
$pdf->Cell(0, 5, 'Dicetak oleh: ' . $_SESSION['nama_lengkap'], 0, 1, 'L');

// Output PDF
$filename = 'Laporan_Penjualan_' . date('Y-m-d') . '.pdf';
$pdf->Output($filename, 'I'); // I = inline, D = download
?>