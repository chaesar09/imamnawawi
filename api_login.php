<?php
// Enable error logging
ini_set('display_errors', 0);
ini_set('log_errors', 1);
error_reporting(E_ALL);

ob_start();

header('Content-Type: application/json');

// Handle CORS explicitly (Redundancy for .htaccess)
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With, origin");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}


$response = ["status" => "error", "message" => "Terjadi kesalahan internal."];
$debug_log = "debug_login_sheets.log";

function write_log($msg) {
    global $debug_log;
    file_put_contents($debug_log, date('[Y-m-d H:i:s] ') . $msg . "\n", FILE_APPEND);
}

try {
    write_log("--- New Login Request (Sheets) ---");
    
    if (!file_exists('koneksi_sheets.php')) {
        throw new Exception("File koneksi_sheets.php tidak ditemukan.");
    }

    require 'koneksi_sheets.php';
    
    if (!$db) {
        throw new Exception("Koneksi Google Sheets gagal. Cek log server.");
    }
    write_log("Sheets initialized.");

    // Get Input
    $raw_input = file_get_contents("php://input");
    write_log("Raw Input: " . $raw_input);
    
    $data = json_decode($raw_input, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        throw new Exception("Invalid JSON received: " . json_last_error_msg());
    }

    $kode = $data['kode'] ?? '';
    if (empty($kode)) {
        throw new Exception("Kode kosong.");
    }

    write_log("Checking kode: " . $kode);

    // Fetch from 'siswa' sheet
    // Assumes 'siswa' sheet has columns: id, nama, kode_rahasia, role
    $rows = $db->select('siswa', ['kode_rahasia' => $kode]);

    if (!empty($rows)) {
        // Assuming unique kode_rahasia, take first match
        $row = $rows[0];
        write_log("User found: " . ($row['nama'] ?? 'Unknown'));
        $response = [
            "status" => "success", 
            "user" => [
                "id" => $row['id'] ?? '0',
                "nama" => $row['nama'] ?? '',
                "role" => $row['role'] ?? 'siswa',
                "kode_rahasia" => $kode
            ]
        ];
    } else {
        write_log("User not found for kode: " . $kode);
        $response = ["status" => "error", "message" => "Kode tidak ditemukan."];
    }

} catch (Exception $e) {
    write_log("EXCEPTION: " . $e->getMessage());
    $response = ["status" => "error", "message" => $e->getMessage()];
}

$buffer_contents = ob_get_clean();
if (!empty($buffer_contents)) {
    write_log("WARNING: Unexpected output cleared: " . trim($buffer_contents));
}

echo json_encode($response);
?>
