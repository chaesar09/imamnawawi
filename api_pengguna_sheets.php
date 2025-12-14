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

ini_set('display_errors', 0);
ini_set('log_errors', 1);
error_reporting(E_ALL);

ob_start();

$debug_log = "debug_pengguna_sheets.log";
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

    $action = $_POST['action'] ?? '';
    
    if ($action === 'add_user') {
        $nama = $_POST['nama'] ?? '';
        $kode_rahasia = $_POST['kode_rahasia'] ?? '';
        $role = $_POST['role'] ?? '';

        if (empty($nama) || empty($kode_rahasia) || empty($role)) {
            echo json_encode(['status' => 'error', 'message' => 'Semua field wajib diisi.']);
            exit;
        }

        if (!in_array($role, ['siswa', 'guru'])) {
            echo json_encode(['status' => 'error', 'message' => 'Role tidak valid.']);
            exit;
        }

        // Check if kode_rahasia exists
        $rows = $db->select('siswa', ['kode_rahasia' => $kode_rahasia]);
        if (!empty($rows)) {
            echo json_encode(['status' => 'error', 'message' => 'Kode Rahasia sudah digunakan.']);
            exit;
        }

        // Generate ID
        $all_users = $db->select('siswa');
        $maxId = 0;
        foreach ($all_users as $u) {
            if (($u['id'] ?? 0) > $maxId) $maxId = $u['id'];
        }
        $newId = $maxId + 1;

        $db->insert('siswa', [
            'id' => $newId,
            'nama' => $nama,
            'kode_rahasia' => $kode_rahasia,
            'role' => $role
        ]);
        
        echo json_encode(['status' => 'success', 'message' => 'Pengguna baru berhasil ditambahkan.']);

    } elseif ($action === 'update_profile') {
        $id = $_POST['id'] ?? 0;
        $nama = $_POST['nama'] ?? '';
        $kode_rahasia = $_POST['kode_rahasia'] ?? '';

        if (empty($id) || empty($nama)) {
            echo json_encode(['status' => 'error', 'message' => 'ID dan Nama wajib diisi.']);
            exit;
        }

        // If changing kode_rahasia, check uniqueness
        if (!empty($kode_rahasia)) {
            // Scan all users to check if any OTHER user has this kode
            // Since select(condition) returns all matches, if we find match with Diff ID -> error.
            $matches = $db->select('siswa', ['kode_rahasia' => $kode_rahasia]);
            
            foreach ($matches as $m) {
                if (($m['id'] ?? 0) != $id) {
                    echo json_encode(['status' => 'error', 'message' => 'Kode Rahasia sudah digunakan pengguna lain.']);
                    exit;
                }
            }
        }
        
        // Prepare Update Data
        $updateData = ['nama' => $nama];
        if (!empty($kode_rahasia)) {
            $updateData['kode_rahasia'] = $kode_rahasia;
        }
        
        $db->update('siswa', 'id', $id, $updateData);
        echo json_encode(['status' => 'success', 'message' => 'Profil berhasil diperbarui.']);
        
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Aksi tidak valid.']);
    }

} catch (Exception $e) {
    write_log("ERROR: " . $e->getMessage());
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}

$buffer = ob_get_clean();
if ($buffer) write_log("Buffer: " . $buffer);
echo $buffer;
?>
