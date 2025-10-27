<?php
require_once 'config.php';
requireLogin();

// Install PhpSpreadsheet: composer require phpoffice/phpspreadsheet
require 'vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

$tanggal_dari = $_GET['dari'] ?? date('Y-m-01');
$tanggal_sampai = $_GET['sampai'] ?? date('Y-m-d');

// Query data
$stmt = $pdo->prepare("
    SELECT 
        t.id_transaksi,
        t.tanggal_transaksi,
        p.nama_pelanggan,
        t.total_harga,
        GROUP_CONCAT(CONCAT(pr.nama_produk, ' (', dt.jumlah, ')') SEPARATOR ', ') as produk_detail
    FROM transaksi t
    JOIN pelanggan p ON t.id_pelanggan = p.id_pelanggan
    LEFT JOIN detail_transaksi dt ON t.id_transaksi = dt.id_transaksi
    LEFT JOIN produk pr ON dt.id_produk = pr.id_produk
    WHERE t.tanggal_transaksi BETWEEN ? AND ?
    GROUP BY t.id_transaksi
    ORDER BY t.tanggal_transaksi DESC
");
$stmt->execute([$tanggal_dari, $tanggal_sampai]);
$data = $stmt->fetchAll();

// Buat spreadsheet
$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();

// Header
$sheet->setCellValue('A1', 'LAPORAN TRANSAKSI PENJUALAN');
$sheet->setCellValue('A2', 'Periode: ' . date('d/m/Y', strtotime($tanggal_dari)) . ' s/d ' . date('d/m/Y', strtotime($tanggal_sampai)));

// Merge header
$sheet->mergeCells('A1:E1');
$sheet->mergeCells('A2:E2');

// Style header
$headerStyle = [
    'font' => ['bold' => true, 'size' => 14],
    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER]
];
$sheet->getStyle('A1:A2')->applyFromArray($headerStyle);

// Kolom header tabel
$sheet->setCellValue('A4', 'No');
$sheet->setCellValue('B4', 'ID Transaksi');
$sheet->setCellValue('C4', 'Tanggal');
$sheet->setCellValue('D4', 'Pelanggan');
$sheet->setCellValue('E4', 'Detail Produk');
$sheet->setCellValue('F4', 'Total Harga');

// Style kolom header
$tableHeaderStyle = [
    'font' => ['bold' => true],
    'fill' => [
        'fillType' => Fill::FILL_SOLID,
        'startColor' => ['rgb' => '4472C4']
    ],
    'font' => ['color' => ['rgb' => 'FFFFFF']],
    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
    'borders' => [
        'allBorders' => ['borderStyle' => Border::BORDER_THIN]
    ]
];
$sheet->getStyle('A4:F4')->applyFromArray($tableHeaderStyle);

// Isi data
$row = 5;
$no = 1;
$total_omzet = 0;

foreach ($data as $d) {
    $sheet->setCellValue('A' . $row, $no++);
    $sheet->setCellValue('B' . $row, '#TRX' . str_pad($d['id_transaksi'], 5, '0', STR_PAD_LEFT));
    $sheet->setCellValue('C' . $row, date('d/m/Y', strtotime($d['tanggal_transaksi'])));
    $sheet->setCellValue('D' . $row, $d['nama_pelanggan']);
    $sheet->setCellValue('E' . $row, $d['produk_detail']);
    $sheet->setCellValue('F' . $row, $d['total_harga']);
    
    $total_omzet += $d['total_harga'];
    $row++;
}

// Total
$sheet->setCellValue('E' . $row, 'TOTAL OMZET');
$sheet->setCellValue('F' . $row, $total_omzet);

// Style total
$totalStyle = [
    'font' => ['bold' => true],
    'fill' => [
        'fillType' => Fill::FILL_SOLID,
        'startColor' => ['rgb' => 'FFFF00']
    ]
];
$sheet->getStyle('E' . $row . ':F' . $row)->applyFromArray($totalStyle);

// Border untuk semua data
$sheet->getStyle('A4:F' . $row)->applyFromArray([
    'borders' => [
        'allBorders' => ['borderStyle' => Border::BORDER_THIN]
    ]
]);

// Format number untuk harga
$sheet->getStyle('F5:F' . $row)->getNumberFormat()->setFormatCode('#,##0');

// Auto size columns
foreach (range('A', 'F') as $col) {
    $sheet->getColumnDimension($col)->setAutoSize(true);
}

// Download file
$filename = 'Laporan_Penjualan_' . date('Y-m-d') . '.xlsx';

header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment;filename="' . $filename . '"');
header('Cache-Control: max-age=0');

$writer = new Xlsx($spreadsheet);
$writer->save('php://output');
exit;