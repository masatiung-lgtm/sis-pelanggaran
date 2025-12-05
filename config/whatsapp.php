<?php
// config/whatsapp.php

class WhatsAppConfig {
    // Konfigurasi untuk berbagai provider
    const PROVIDERS = [
        'fonnte' => [
            'name' => 'Fonnte',
            'api_url' => 'https://api.fonnte.com/send',
            'method' => 'POST'
        ],
        'woowa' => [
            'name' => 'Woowa',
            'api_url' => 'https://api.woowa.id/v1/messages',
            'method' => 'POST'
        ],
        'whatsapp_cloud' => [
            'name' => 'WhatsApp Cloud API',
            'api_url' => 'https://graph.facebook.com/v17.0/{phone_number_id}/messages',
            'method' => 'POST'
        ],
        'zenziva' => [
            'name' => 'Zenziva',
            'api_url' => 'https://console.zenziva.net/wareguler/api/sendWA/',
            'method' => 'POST'
        ]
    ];
    
    // Template pesan
    const TEMPLATES = [
        'pelanggaran' => [
            'id' => 'pelanggaran_notification',
            'text' => "Assalamu'alaikum Wr. Wb.

Kami informasikan bahwa Ananda *{nama_siswa}* kelas *{kelas}*
telah melakukan pelanggaran: 
*{jenis_pelanggaran}*

Point: *{point}*
Total point saat ini: *{total_point}*

Dimohon kepada orang tua untuk memberikan pembinaan.

Terima kasih.",
            'variables' => ['nama_siswa', 'kelas', 'jenis_pelanggaran', 'point', 'total_point']
        ],
        'surat_panggilan' => [
            'id' => 'surat_panggilan',
            'text' => "Assalamu'alaikum Wr. Wb.

Dengan hormat, kami mengundang Bapak/Ibu orang tua/wali dari:
*{nama_siswa}* (Kelas: {kelas})

Untuk hadir pada:
📅 Tanggal: {tanggal}
🕐 Waktu: {waktu}
📍 Tempat: {tempat}
📋 Agenda: {agenda}

Total point pelanggaran: *{total_point}*

Harap konfirmasi kehadiran.
Terima kasih.",
            'variables' => ['nama_siswa', 'kelas', 'tanggal', 'waktu', 'tempat', 'agenda', 'total_point']
        ],
        'peringatan_point' => [
            'id' => 'peringatan_point',
            'text' => "Assalamu'alaikum Wr. Wb.

*PERINGATAN PENTING*
Ananda *{nama_siswa}* (Kelas: {kelas}) telah mencapai *{total_point}* point pelanggaran.

Status: *{status}*

Tindakan: {tindakan}

Segera hubungi sekolah untuk pembinaan lebih lanjut.

Terima kasih.",
            'variables' => ['nama_siswa', 'kelas', 'total_point', 'status', 'tindakan']
        ]
    ];
}