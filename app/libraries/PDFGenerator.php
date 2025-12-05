<?php
// app/libraries/PDFGenerator.php

require_once ROOT_PATH . '/vendor/autoload.php';

use Dompdf\Dompdf;
use Dompdf\Options;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\PngWriter;
use Endroid\QrCode\Color\Color;
use Endroid\QrCode\Encoding\Encoding;

class PDFGenerator {
    private $dompdf;
    private $qrWriter;
    private $kopSurat;
    
    public function __construct() {
        $options = new Options();
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isRemoteEnabled', true);
        $options->set('defaultFont', 'Arial');
        $options->set('chroot', ROOT_PATH);
        
        $this->dompdf = new Dompdf($options);
        $this->qrWriter = new PngWriter();
        
        // Load kop surat template
        $this->kopSurat = $this->getKopSurat();
    }
    
    public function generateSuratPanggilan($data) {
        $html = $this->getSuratPanggilanTemplate($data);
        $filename = 'Surat_Panggilan_' . $data['nomor_surat'] . '.pdf';
        
        return $this->generatePDF($html, $filename);
    }
    
    public function generateSuratSkorsing($data) {
        $html = $this->getSuratSkorsingTemplate($data);
        $filename = 'Surat_Skorsing_' . $data['nomor_surat'] . '.pdf';
        
        return $this->generatePDF($html, $filename);
    }
    
    public function generateRiwayatPelanggaran($data) {
        $html = $this->getRiwayatPelanggaranTemplate($data);
        $filename = 'Riwayat_Pelanggaran_' . $data['nis'] . '.pdf';
        
        return $this->generatePDF($html, $filename);
    }
    
    private function generatePDF($html, $filename) {
        $this->dompdf->loadHtml($html);
        $this->dompdf->setPaper('A4', 'portrait');
        $this->dompdf->render();
        
        // Output PDF
        $output = $this->dompdf->output();
        
        // Save to file
        $filepath = ROOT_PATH . '/uploads/surat/' . $filename;
        file_put_contents($filepath, $output);
        
        return [
            'filename' => $filename,
            'path' => $filepath,
            'size' => strlen($output),
            'url' => BASE_URL . '/uploads/surat/' . $filename
        ];
    }
    
    private function getKopSurat() {
        return '
        <div style="text-align: center; margin-bottom: 30px; border-bottom: 3px solid #2c7a5a; padding-bottom: 20px;">
            <table style="width: 100%;">
                <tr>
                    <td style="width: 20%; text-align: left; vertical-align: top;">
                        <img src="' . ROOT_PATH . '/public/img/logo.png" style="width: 80px;">
                    </td>
                    <td style="text-align: center;">
                        <h1 style="color: #2c7a5a; margin: 0; font-size: 24px;">MADRASAH ALIYAH NEGERI</h1>
                        <h3 style="color: #333; margin: 5px 0; font-size: 16px;">Terakreditasi A</h3>
                        <p style="margin: 2px 0; font-size: 12px; color: #666;">
                            Alamat: Jl. Pendidikan No. 123, Kota Contoh - Telp. (021) 1234567
                        </p>
                        <p style="margin: 2px 0; font-size: 12px; color: #666;">
                            Email: admin@man.sch.id - Website: www.man.sch.id
                        </p>
                    </td>
                    <td style="width: 20%; text-align: right; vertical-align: top;">
                        <div style="border: 1px solid #ddd; padding: 5px; display: inline-block;">
                            <small>Kode Pos: 12345</small>
                        </div>
                    </td>
                </tr>
            </table>
        </div>';
    }
    
    private function getSuratPanggilanTemplate($data) {
        // Generate QR Code
        $qrCode = $this->generateQRCode($data['nomor_surat']);
        
        $html = '
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="UTF-8">
            <title>Surat Panggilan Orang Tua</title>
            <style>
                body { 
                    font-family: Arial, sans-serif; 
                    margin: 40px; 
                    font-size: 12px;
                    line-height: 1.6;
                }
                .content { margin-top: 20px; }
                .data-siswa { 
                    margin: 20px 0; 
                    border-collapse: collapse;
                    width: 100%;
                }
                .data-siswa td { 
                    padding: 8px; 
                    border: 1px solid #ddd; 
                }
                .data-siswa td:first-child { 
                    width: 30%; 
                    background: #f5f5f5; 
                    font-weight: bold;
                }
                .ttd-section { 
                    margin-top: 50px; 
                }
                .ttd { 
                    width: 300px; 
                    float: right; 
                    text-align: center; 
                }
                .ttd-img { 
                    height: 80px; 
                    margin-bottom: 10px; 
                }
                .qr-code { 
                    float: left; 
                    width: 150px; 
                    text-align: center;
                }
                .qr-code img {
                    width: 100px;
                    height: 100px;
                }
                .clear { clear: both; }
                .nomor-surat { 
                    text-align: right; 
                    margin-bottom: 30px; 
                }
                .footer { 
                    margin-top: 50px; 
                    font-size: 10px; 
                    color: #666; 
                    text-align: center;
                }
                .watermark {
                    position: absolute;
                    opacity: 0.1;
                    font-size: 80px;
                    transform: rotate(-45deg);
                    top: 300px;
                    left: 100px;
                    color: #2c7a5a;
                }
            </style>
        </head>
        <body>
            ' . $this->kopSurat . '
            
            <div class="watermark">SURAT PEMANGGILAN</div>
            
            <div class="nomor-surat">
                <p style="margin: 0;">Nomor: ' . $data['nomor_surat'] . '</p>
                <p style="margin: 0;">Kepada Yth: Orang Tua/Wali Siswa</p>
                <p style="margin: 0;">Di Tempat</p>
            </div>
            
            <div class="content">
                <h2 style="text-align: center; color: #2c7a5a; margin-bottom: 20px;">SURAT PEMANGGILAN ORANG TUA/WALI SISWA</h2>
                
                <p>Dengan hormat,</p>
                <p>Sehubungan dengan pelanggaran tata tertib yang dilakukan oleh siswa berikut:</p>
                
                <table class="data-siswa">
                    <tr>
                        <td>Nama Siswa</td>
                        <td>' . $data['siswa_nama'] . '</td>
                    </tr>
                    <tr>
                        <td>NIS/NISN</td>
                        <td>' . $data['siswa_nis'] . ' / ' . ($data['siswa_nisn'] ?? '-') . '</td>
                    </tr>
                    <tr>
                        <td>Kelas</td>
                        <td>' . $data['kelas'] . '</td>
                    </tr>
                    <tr>
                        <td>Total Point Pelanggaran</td>
                        <td>' . $data['total_point'] . ' Point</td>
                    </tr>
                    <tr>
                        <td>Orang Tua/Wali</td>
                        <td>' . $data['orang_tua'] . '</td>
                    </tr>
                </table>
                
                <p>Maka kami mengharapkan kehadiran Bapak/Ibu pada:</p>
                
                <table style="margin-left: 30px;">
                    <tr>
                        <td>Hari/Tanggal</td>
                        <td>: ' . $data['hari_tanggal'] . '</td>
                    </tr>
                    <tr>
                        <td>Pukul</td>
                        <td>: ' . $data['jam'] . ' WIB</td>
                    </tr>
                    <tr>
                        <td>Tempat</td>
                        <td>: ' . $data['tempat'] . '</td>
                    </tr>
                    <tr>
                        <td>Agenda</td>
                        <td>: ' . $data['agenda'] . '</td>
                    </tr>
                </table>
                
                <p style="margin-top: 20px;">
                    Demikian surat panggilan ini kami sampaikan. Atas perhatian dan kehadiran Bapak/Ibu, kami ucapkan terima kasih.
                </p>
            </div>
            
            <div class="ttd-section">
                <div class="qr-code">
                    <img src="' . $qrCode . '" alt="QR Code">
                    <p>Scan untuk validasi</p>
                </div>
                
                <div class="ttd">
                    <p>Kepala Madrasah,</p>
                    <img src="' . ROOT_PATH . '/uploads/signatures/kepala_madrasah.png" 
                         class="ttd-img" alt="Tanda Tangan">
                    <p><strong>' . $data['kepala_madrasah'] . '</strong></p>
                    <p>NIP. ' . $data['nip_kepala'] . '</p>
                </div>
                
                <div class="clear"></div>
            </div>
            
            <div class="footer">
                <p><em>Surat ini dicetak otomatis oleh Sistem Informasi Point Pelanggaran Siswa - ' . date('d/m/Y H:i:s') . '</em></p>
            </div>
        </body>
        </html>';
        
        return $html;
    }
    
    private function generateQRCode($data) {
        $qrCode = QrCode::create($data)
            ->setEncoding(new Encoding('UTF-8'))
            ->setSize(300)
            ->setMargin(10)
            ->setForegroundColor(new Color(0, 0, 0))
            ->setBackgroundColor(new Color(255, 255, 255));
        
        $result = $this->qrWriter->write($qrCode);
        
        // Save QR code to file
        $filename = 'qr_' . md5($data) . '.png';
        $filepath = ROOT_PATH . '/uploads/qrcodes/' . $filename;
        
        // Create directory if not exists
        if (!is_dir(dirname($filepath))) {
            mkdir(dirname($filepath), 0755, true);
        }
        
        $result->saveToFile($filepath);
        
        return $filepath;
    }
    
    public function generateMultiplePDF($templates, $output_filename) {
        // Generate multiple PDFs and merge them
        $pdfs = [];
        
        foreach ($templates as $template) {
            $pdf = $this->generatePDF($template['html'], $template['filename']);
            $pdfs[] = $pdf['path'];
        }
        
        // Merge PDFs (requires additional library like PDFtk or TCPDF)
        // For now, return first PDF
        return $pdfs[0] ?? null;
    }
}