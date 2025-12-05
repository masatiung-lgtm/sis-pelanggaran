<?php
require_once '../config/database.php';
require_once '../vendor/autoload.php'; // Untuk PDF

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Dompdf\Dompdf;
use Dompdf\Options;

class ExportController {
    private $conn;

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    // Export ke Excel
    public function exportExcel($data, $filename = 'laporan.xlsx') {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        
        // Header
        $sheet->setCellValue('A1', 'No');
        $sheet->setCellValue('B1', 'NIS');
        $sheet->setCellValue('C1', 'Nama Siswa');
        $sheet->setCellValue('D1', 'Kelas');
        $sheet->setCellValue('E1', 'Jenis Pelanggaran');
        $sheet->setCellValue('F1', 'Poin');
        $sheet->setCellValue('G1', 'Tanggal');
        $sheet->setCellValue('H1', 'Keterangan');
        
        // Data
        $row = 2;
        $no = 1;
        foreach ($data as $item) {
            $sheet->setCellValue('A' . $row, $no++);
            $sheet->setCellValue('B' . $row, $item['nis']);
            $sheet->setCellValue('C' . $row, $item['nama_siswa']);
            $sheet->setCellValue('D' . $row, $item['kelas']);
            $sheet->setCellValue('E' . $row, $item['jenis_pelanggaran']);
            $sheet->setCellValue('F' . $row, $item['poin']);
            $sheet->setCellValue('G' . $row, $item['tanggal']);
            $sheet->setCellValue('H' . $row, $item['keterangan']);
            $row++;
        }
        
        // Auto size columns
        foreach (range('A', 'H') as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }
        
        // Save to file
        $writer = new Xlsx($spreadsheet);
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        $writer->save('php://output');
        exit;
    }

    // Export ke PDF
    public function exportPDF($data, $title = 'Laporan Pelanggaran') {
        $options = new Options();
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isRemoteEnabled', true);
        
        $dompdf = new Dompdf($options);
        
        $html = '<!DOCTYPE html>
        <html>
        <head>
            <title>' . $title . '</title>
            <style>
                body { font-family: Arial, sans-serif; }
                h1 { text-align: center; color: #333; }
                table { width: 100%; border-collapse: collapse; margin-top: 20px; }
                th { background-color: #4CAF50; color: white; padding: 10px; text-align: left; }
                td { padding: 8px; border-bottom: 1px solid #ddd; }
                tr:nth-child(even) { background-color: #f2f2f2; }
            </style>
        </head>
        <body>
            <h1>' . $title . '</h1>
            <table>
                <thead>
                    <tr>
                        <th>No</th>
                        <th>NIS</th>
                        <th>Nama Siswa</th>
                        <th>Kelas</th>
                        <th>Pelanggaran</th>
                        <th>Poin</th>
                        <th>Tanggal</th>
                    </tr>
                </thead>
                <tbody>';
        
        $no = 1;
        foreach ($data as $item) {
            $html .= '<tr>
                <td>' . $no++ . '</td>
                <td>' . $item['nis'] . '</td>
                <td>' . $item['nama_siswa'] . '</td>
                <td>' . $item['kelas'] . '</td>
                <td>' . $item['jenis_pelanggaran'] . '</td>
                <td>' . $item['poin'] . '</td>
                <td>' . $item['tanggal'] . '</td>
            </tr>';
        }
        
        $html .= '</tbody>
            </table>
            <p style="text-align: right; margin-top: 50px;">Tanggal Cetak: ' . date('d/m/Y H:i:s') . '</p>
        </body>
        </html>';
        
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();
        
        $dompdf->stream($title . '.pdf', ['Attachment' => true]);
        exit;
    }

    // Print HTML
    public function printHTML($data, $title = 'Laporan Pelanggaran') {
        $html = '<!DOCTYPE html>
        <html>
        <head>
            <title>' . $title . '</title>
            <style>
                body { font-family: Arial, sans-serif; }
                h1 { text-align: center; color: #333; }
                table { width: 100%; border-collapse: collapse; margin-top: 20px; }
                th { background-color: #4CAF50; color: white; padding: 10px; text-align: left; }
                td { padding: 8px; border-bottom: 1px solid #ddd; }
                tr:nth-child(even) { background-color: #f2f2f2; }
                @media print {
                    .no-print { display: none; }
                    button { display: none; }
                }
            </style>
        </head>
        <body>
            <div class="no-print" style="text-align: center; margin-bottom: 20px;">
                <button onclick="window.print()">Cetak</button>
                <button onclick="window.close()">Tutup</button>
            </div>
            <h1>' . $title . '</h1>
            <table>
                <thead>
                    <tr>
                        <th>No</th>
                        <th>NIS</th>
                        <th>Nama Siswa</th>
                        <th>Kelas</th>
                        <th>Pelanggaran</th>
                        <th>Poin</th>
                        <th>Tanggal</th>
                    </tr>
                </thead>
                <tbody>';
        
        $no = 1;
        foreach ($data as $item) {
            $html .= '<tr>
                <td>' . $no++ . '</td>
                <td>' . $item['nis'] . '</td>
                <td>' . $item['nama_siswa'] . '</td>
                <td>' . $item['kelas'] . '</td>
                <td>' . $item['jenis_pelanggaran'] . '</td>
                <td>' . $item['poin'] . '</td>
                <td>' . $item['tanggal'] . '</td>
            </tr>';
        }
        
        $html .= '</tbody>
            </table>
            <p style="text-align: right; margin-top: 50px;">Tanggal Cetak: ' . date('d/m/Y H:i:s') . '</p>
            
            <script>
                window.onload = function() {
                    window.print();
                }
            </script>
        </body>
        </html>';
        
        echo $html;
        exit;
    }

    // Get data for export
    public function getDataForExport($start_date = null, $end_date = null) {
        $query = "SELECT p.*, s.nis, s.nama_siswa, s.kelas, jp.jenis_pelanggaran, jp.poin 
                  FROM pelanggaran p 
                  JOIN siswa s ON p.siswa_id = s.id 
                  JOIN jenis_pelanggaran jp ON p.jenis_pelanggaran_id = jp.id 
                  WHERE 1=1";
        
        $params = [];
        
        if ($start_date) {
            $query .= " AND DATE(p.tanggal) >= :start_date";
            $params[':start_date'] = $start_date;
        }
        
        if ($end_date) {
            $query .= " AND DATE(p.tanggal) <= :end_date";
            $params[':end_date'] = $end_date;
        }
        
        $query .= " ORDER BY p.tanggal DESC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>