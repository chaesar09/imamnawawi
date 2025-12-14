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

// Enable error logging
ini_set('display_errors', 0);
ini_set('log_errors', 1);
error_reporting(E_ALL);

ob_start();

$debug_log = "debug_ujian_sheets.log";
function write_log($msg) {
    global $debug_log;
    file_put_contents($debug_log, date('[Y-m-d H:i:s] ') . $msg . "\n", FILE_APPEND);
}

try {
    if (!file_exists('koneksi_sheets.php')) {
        throw new Exception("File koneksi_sheets.php tidak ditemukan.");
    }
    require 'koneksi_sheets.php';

    if (!$db) {
        throw new Exception("Koneksi Google Sheets gagal.");
    }

    $action = $_REQUEST['action'] ?? '';
    write_log("Action: " . $action);

    switch ($action) {
        case 'get_all':
        case 'list':
            // 'ujian' sheet columns: id, nama_ujian, kuartal, url_form, icon, warna_bg, warna_icon
            $ujian_list = $db->select('ujian');
            
            // Sort by id? Sheets returns in order of rows usually.
            // If we want to ensure ID sort, we can sort here.
            usort($ujian_list, function($a, $b) {
                return ($a['id'] ?? 0) - ($b['id'] ?? 0);
            });
            
            echo json_encode(['status' => 'success', 'data' => $ujian_list]);
            break;

        case 'add':
            $nama = $_POST['nama_ujian'] ?? '';
            $kuartal = $_POST['kuartal'] ?? 1;
            $url = $_POST['url_form'] ?? '';
            $icon = $_POST['icon'] ?? '📝';
            $warna_bg = $_POST['warna_bg'] ?? '#f1f1f1';
            $warna_icon = $_POST['warna_icon'] ?? '#000000';

            if (empty($nama) || empty($url)) {
                echo json_encode(['status' => 'error', 'message' => 'Nama ujian dan URL tidak boleh kosong.']);
                exit;
            }

            // Generate ID? MySQL does AUTO_INCREMENT. Sheets doesn't.
            // We must find the Max ID + 1.
            $all = $db->select('ujian');
            $maxId = 0;
            foreach ($all as $u) {
                if (isset($u['id']) && $u['id'] > $maxId) $maxId = $u['id'];
            }
            $newId = $maxId + 1;

            $newData = [
                'id' => $newId,
                'nama_ujian' => $nama,
                'kuartal' => $kuartal,
                'url_form' => $url,
                'icon' => $icon,
                'warna_bg' => $warna_bg,
                'warna_icon' => $warna_icon
            ];

            $db->insert('ujian', $newData);
            echo json_encode(['status' => 'success', 'message' => 'Menu ujian berhasil ditambahkan.', 'id' => $newId]);
            break;

        case 'delete':
            $id = $_POST['id'] ?? 0;
            if (empty($id)) {
                echo json_encode(['status' => 'error', 'message' => 'ID tidak valid.']);
                exit;
            }

            $db->delete('ujian', 'id', $id);
            echo json_encode(['status' => 'success', 'message' => 'Menu ujian berhasil dihapus.']);
            break;

        case 'update':
            $id = $_POST['id'] ?? 0;
            $nama = $_POST['nama_ujian'] ?? '';
            $kuartal = $_POST['kuartal'] ?? 1;
            $url = $_POST['url_form'] ?? '';
            // Note: icon/colors not in original update, preserving original behavior
            
            if (empty($id) || empty($nama) || empty($url)) {
                echo json_encode(['status' => 'error', 'message' => 'ID, Nama, dan URL tidak boleh kosong.']);
                exit;
            }

            $updateData = [
                'nama_ujian' => $nama,
                'kuartal' => $kuartal,
                'url_form' => $url
            ];

            $db->update('ujian', 'id', $id, $updateData);
            echo json_encode(['status' => 'success', 'message' => 'Menu ujian berhasil diperbarui.']);
            break;

        default:
            echo json_encode(['status' => 'error', 'message' => 'Aksi tidak valid.']);
            break;
    }

} catch (Exception $e) {
    write_log("ERROR: " . $e->getMessage());
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}

$buffer = ob_get_clean();
if ($buffer) write_log("Buffer: " . $buffer);
echo $buffer;
?>
