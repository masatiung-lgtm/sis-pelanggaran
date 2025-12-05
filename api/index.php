<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

require_once '../config/database.php';
require_once '../app/controllers/ApiController.php';

$api = new ApiController();
$method = $_SERVER['REQUEST_METHOD'];
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$path = str_replace('/api', '', $path);

// Handle preflight requests
if ($method === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Get request data
$input = json_decode(file_get_contents('php://input'), true) ?? $_REQUEST;

// Route requests
switch ($path) {
    case '/auth/login':
        if ($method === 'POST') {
            $response = $api->authenticate($input);
            echo json_encode($response);
        } else {
            http_response_code(405);
            echo json_encode(['error' => 'Method not allowed']);
        }
        break;
        
    case '/siswa':
        if ($method === 'GET') {
            $response = $api->getSiswa($input);
            echo json_encode($response);
        } else {
            http_response_code(405);
            echo json_encode(['error' => 'Method not allowed']);
        }
        break;
        
    case '/pelanggaran':
        if ($method === 'POST') {
            $response = $api->addPelanggaran($input);
            echo json_encode($response);
        } else {
            http_response_code(405);
            echo json_encode(['error' => 'Method not allowed']);
        }
        break;
        
    case '/sync':
        if ($method === 'POST') {
            $response = $api->syncOfflineData($input);
            echo json_encode($response);
        } else {
            http_response_code(405);
            echo json_encode(['error' => 'Method not allowed']);
        }
        break;
        
    case '/whatsapp/test':
        if ($method === 'POST') {
            require_once '../app/libraries/WhatsAppAPI.php';
            $whatsapp = new WhatsAppAPI();
            $response = $whatsapp->sendMessage($input['phone'], $input['message']);
            echo json_encode($response);
        }
        break;
        
    default:
        http_response_code(404);
        echo json_encode(['error' => 'Endpoint not found']);
        break;
}