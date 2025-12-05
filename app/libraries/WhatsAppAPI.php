<?php
// app/libraries/WhatsAppAPI.php

class WhatsAppAPI {
    private $api_key;
    private $api_url;
    private $provider;
    private $sender_name;
    
    public function __construct($provider = 'fonnte') {
        $this->provider = $provider;
        $this->loadConfig();
    }
    
    private function loadConfig() {
        // Load from database or config file
        $config = include __DIR__ . '/../../config/whatsapp.php';
        $db = $this->getDBConnection();
        
        // Get settings from database
        $result = $db->query("SELECT * FROM settings WHERE category = 'whatsapp'");
        $settings = [];
        while ($row = $result->fetch_assoc()) {
            $settings[$row['key']] = $row['value'];
        }
        
        $this->api_key = $settings['api_key'] ?? '';
        $this->api_url = $settings['api_url'] ?? WhatsAppConfig::PROVIDERS[$this->provider]['api_url'];
        $this->sender_name = $settings['sender_name'] ?? 'Madrasah Aliyah';
    }
    
    public function sendMessage($phone, $message, $type = 'text') {
        $phone = $this->formatPhoneNumber($phone);
        
        if (empty($phone) || empty($message)) {
            return ['success' => false, 'error' => 'Phone or message empty'];
        }
        
        switch ($this->provider) {
            case 'fonnte':
                return $this->sendViaFonnte($phone, $message);
            case 'woowa':
                return $this->sendViaWoowa($phone, $message);
            case 'whatsapp_cloud':
                return $this->sendViaWhatsAppCloud($phone, $message, $type);
            case 'zenziva':
                return $this->sendViaZenziva($phone, $message);
            default:
                return $this->sendViaFonnte($phone, $message);
        }
    }
    
    private function sendViaFonnte($phone, $message) {
        $data = [
            'target' => $phone,
            'message' => $message,
            'countryCode' => '62',
            'delay' => '2'
        ];
        
        $headers = [
            'Authorization: ' . $this->api_key
        ];
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $this->api_url);
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        
        $response = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        $result = json_decode($response, true);
        
        if ($http_code == 200 && isset($result['status']) && $result['status']) {
            $this->logMessage($phone, $message, 'sent', $result);
            return ['success' => true, 'message_id' => $result['id'] ?? '', 'data' => $result];
        } else {
            $this->logMessage($phone, $message, 'failed', $result);
            return ['success' => false, 'error' => $result['message'] ?? 'Unknown error', 'data' => $result];
        }
    }
    
    private function sendViaWoowa($phone, $message) {
        $data = [
            'device_id' => $this->api_key,
            'number' => $phone,
            'message' => $message,
            'type' => 'chat'
        ];
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $this->api_url);
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json'
        ]);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        
        $response = curl_exec($ch);
        curl_close($ch);
        
        $result = json_decode($response, true);
        
        if (isset($result['status']) && $result['status'] == 'sent') {
            $this->logMessage($phone, $message, 'sent', $result);
            return ['success' => true, 'message_id' => $result['id'] ?? '', 'data' => $result];
        } else {
            $this->logMessage($phone, $message, 'failed', $result);
            return ['success' => false, 'error' => $result['message'] ?? 'Unknown error', 'data' => $result];
        }
    }
    
    public function sendTemplate($phone, $template_name, $variables = []) {
        $template = WhatsAppConfig::TEMPLATES[$template_name] ?? null;
        
        if (!$template) {
            return ['success' => false, 'error' => 'Template not found'];
        }
        
        $message = $template['text'];
        
        // Replace variables
        foreach ($variables as $key => $value) {
            $message = str_replace('{' . $key . '}', $value, $message);
        }
        
        return $this->sendMessage($phone, $message);
    }
    
    public function sendBulk($recipients, $message) {
        $results = [];
        
        foreach ($recipients as $recipient) {
            $result = $this->sendMessage($recipient['phone'], $message);
            $results[] = [
                'phone' => $recipient['phone'],
                'name' => $recipient['name'] ?? '',
                'success' => $result['success'],
                'message_id' => $result['message_id'] ?? '',
                'error' => $result['error'] ?? ''
            ];
            
            // Delay between messages to avoid rate limit
            usleep(500000); // 0.5 second
        }
        
        return $results;
    }
    
    public function checkStatus($message_id) {
        // Implementasi pengecekan status pesan
        $db = $this->getDBConnection();
        $result = $db->query("SELECT status FROM whatsapp_logs WHERE message_id = '$message_id'");
        
        if ($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            return ['status' => $row['status']];
        }
        
        return ['status' => 'unknown'];
    }
    
    private function formatPhoneNumber($phone) {
        // Remove non-numeric characters
        $phone = preg_replace('/\D/', '', $phone);
        
        // If starts with 0, replace with 62
        if (substr($phone, 0, 1) == '0') {
            $phone = '62' . substr($phone, 1);
        }
        
        // If doesn't start with country code, add 62
        if (substr($phone, 0, 2) != '62') {
            $phone = '62' . $phone;
        }
        
        return $phone;
    }
    
    private function logMessage($phone, $message, $status, $response = []) {
        $db = $this->getDBConnection();
        
        $phone = $db->real_escape_string($phone);
        $message = $db->real_escape_string($message);
        $status = $db->real_escape_string($status);
        $response_json = json_encode($response);
        $message_id = $response['id'] ?? '';
        
        $sql = "INSERT INTO whatsapp_logs (phone, message, status, response, message_id, created_at) 
                VALUES ('$phone', '$message', '$status', '$response_json', '$message_id', NOW())";
        
        $db->query($sql);
    }
    
    private function getDBConnection() {
        static $conn = null;
        
        if ($conn === null) {
            $conn = new mysqli("localhost", "root", "", "db_point_pelanggaran");
            
            if ($conn->connect_error) {
                die("Database connection failed: " . $conn->connect_error);
            }
        }
        
        return $conn;
    }
}