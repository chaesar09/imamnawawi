<?php
header('Content-Type: application/json');
// Handle CORS explicitly
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With, origin");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require 'koneksi_sheets.php';

// Disable error display to prevent HTML in JSON
ini_set('display_errors', 0);
ini_set('log_errors', 1);
error_reporting(E_ALL);

$action = $_GET['action'] ?? $_POST['action'] ?? '';

try {
    if (!$db) {
        throw new Exception("Koneksi Google Sheets gagal.");
    }

    if ($action == 'get_setting') {
        $setting_id = $_GET['setting_id'] ?? '';
        if (empty($setting_id)) {
            echo json_encode(['status' => 'error', 'message' => 'Setting ID missing']);
            exit;
        }

        $params = ['pengaturan_id' => $setting_id];
        $rows = $db->select('pengaturan', $params);

        if (!empty($rows)) {
            echo json_encode(['status' => 'success', 'data' => ['pengaturan_value' => $rows[0]['pengaturan_value']]]);
        } else {
            // Default value if not found
             echo json_encode(['status' => 'success', 'data' => ['pengaturan_value' => '']]);
        }

    } elseif ($action == 'save_setting') { // Assuming logic based on POST
        // Note: The original generic implementation might have been different.
        // Based on index.html usage:
        /*
        body: JSON.stringify({
            setting_id: "jadwal_ujian_tanggal",
            setting_value: tanggal
        })
        */ 
        // AND it uses fetch(API_PENGATURAN_URL, { method: "POST", headers: json ... })
        // PHP needs to read php://input for JSON body if not form-data.
        
        $input = json_decode(file_get_contents('php://input'), true);
        if ($input) {
            $setting_id = $input['setting_id'] ?? '';
            $setting_value = $input['setting_value'] ?? '';
        } else {
             $setting_id = $_POST['setting_id'] ?? '';
             $setting_value = $_POST['setting_value'] ?? '';
        }

        if (empty($setting_id)) {
             echo json_encode(['status' => 'error', 'message' => 'ID missing']);
             exit;
        }

        // Upsert Logic
        // check if exists
        $exists = $db->select('pengaturan', ['pengaturan_id' => $setting_id]);
        
        if (!empty($exists)) {
            $db->update('pengaturan', 'pengaturan_id', $setting_id, ['pengaturan_value' => $setting_value]);
        } else {
            $db->insert('pengaturan', ['pengaturan_id' => $setting_id, 'pengaturan_value' => $setting_value]);
        }
        
        echo json_encode(['status' => 'success', 'message' => 'Pengaturan disimpan.']);

    } else {
         echo json_encode(['status' => 'error', 'message' => 'Invalid action']);
    }

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>
