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

$debug_log = "debug_nilai_sheets.log";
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
        case 'get_all_siswa':
            $siswa = $db->select('siswa');
            // Sort by nama
            usort($siswa, function($a, $b) {
                return strcmp($a['nama'] ?? '', $b['nama'] ?? '');
            });
            echo json_encode(['status' => 'success', 'data' => $siswa]);
            break;

        case 'get_nilai_siswa':
            $id_siswa = $_GET['id_siswa'] ?? 0;
            if (empty($id_siswa)) {
                echo json_encode(['status' => 'error', 'message' => 'ID Siswa tidak valid.']);
                exit;
            }
            
            // 1. Fetch Nilai
            $all_nilai = $db->select('nilai', ['id_siswa' => $id_siswa]);
            
            // 2. Fetch Ujian (Dictionary for optimized lookup)
            $all_ujian = $db->select('ujian');
            $ujian_map = [];
            foreach ($all_ujian as $u) {
                $ujian_map[$u['id']] = $u;
            }
            
            // 3. Join
            $result_list = [];
            foreach ($all_nilai as $n) {
                $id_ujian = $n['id_ujian'] ?? 0;
                if (isset($ujian_map[$id_ujian])) {
                    $u = $ujian_map[$id_ujian];
                    $result_list[] = [
                        'id' => $n['id'],
                        'id_ujian' => $id_ujian,
                        'nama_ujian' => $u['nama_ujian'] ?? '',
                        'kuartal' => $u['kuartal'] ?? 1,
                        'nilai' => $n['nilai'] ?? ''
                    ];
                }
            }
            
            // 4. Sort (Kuartal ASC, Nama ASC)
            usort($result_list, function($a, $b) {
                if (($a['kuartal'] ?? 0) != ($b['kuartal'] ?? 0)) {
                    return ($a['kuartal'] ?? 0) - ($b['kuartal'] ?? 0);
                }
                return strcmp($a['nama_ujian'] ?? '', $b['nama_ujian'] ?? '');
            });
            
            echo json_encode(['status' => 'success', 'data' => $result_list]);
            break;

        case 'simpan_nilai':
            $input = json_decode(file_get_contents("php://input"), true);
            $id_siswa = $input['id_siswa'] ?? 0;
            $id_ujian = $input['id_ujian'] ?? 0;
            $nilai = $input['nilai'] ?? '';

            if (empty($id_siswa) || empty($id_ujian) || $nilai === '') {
                 echo json_encode(['status' => 'error', 'message' => 'Lengkapi data.']);
                 exit;
            }

            // Upsert Logic: Check if exists
            // select() only supports simple one-column filter.
            // We need to fetch 'nilai' by 'id_siswa' and check 'id_ujian' manually to find ROW INDEX.
            
            // Warning: GoogleSheetsDB select() returns data, not row indices.
            // getRowIndex() returns row index but only supports one column check.
            // We need multiple criteria support for getRowIndex or custom logic here.
            
            // Custom Logic:
            // Fetch all rows (optimized by filtering manually? No, helper is basic).
            // Let's improve the helper or just do it brute force here.
            // Brute force: match id_siswa AND id_ujian
            
            // We need the ACTUAL ROW INDEX to update.
            // The logic below is inefficient (O(N)) but fine for <1000 rows.
            
            // Re-fetch all to get indices... actually my db class select doesn't return indices.
            // So I have to use RAW read or specialized method.
            // Or I can use getRowIndex on 'id_siswa' repeatedly? No.
            
            // Better strategy: Add getRowsWithIndex(...) to DB class?
            // Or just scan manually here using a raw read if possible? 
            // I can't access private methods.
            
            // Hack: I will loop through `select` results but that doesn't give me row index.
            // I need to search correctly.
            
            // Let's assume I add `getRowIndexMulti` to DB class later? 
            // For now, I will use `getRowIndex` on `id_siswa`, IF it returned ALL matches.
            // But `getRowIndex` returns FIRST match.
            
            // Workaround: 
            // Since I cannot update my DB class inside this file, and I just finalized DB class...
            // Wait, I can't easily do composite key update without index support.
            
            // SOLUTION: Fetch ALL data, find the row index in memory (assuming sequential), then update.
            // BUT, `select` returns compacted array.
            
            // I will implement a "findRowIndexByCompositeKey" helper logic using raw access?
            // No, I can't.
            
            // I should have added `getRowIndex` with multiple criteria.
            // Let's rely on `id` if `nilai` table has `id`.
            // Does `nilai` table have `id`? Yes `id`, `id_siswa`, `id_ujian`, `nilai`.
            // But the client sends `id_siswa` and `id_ujian`.
            // I need to find the `id` of the row first!
            
            $all_nilai = $db->select('nilai');
            $targetId = null;
            
            foreach ($all_nilai as $n) {
                if (($n['id_siswa'] ?? '') == $id_siswa && ($n['id_ujian'] ?? '') == $id_ujian) {
                    $targetId = $n['id'];
                    break;
                }
            }
            
            if ($targetId) {
                // Update
                $db->update('nilai', 'id', $targetId, ['nilai' => $nilai]);
                echo json_encode(['status' => 'success', 'message' => 'Nilai diperbarui.']);
            } else {
                // Insert
                // Generate ID
                $maxId = 0;
                foreach ($all_nilai as $n) {
                    if (($n['id'] ?? 0) > $maxId) $maxId = $n['id'];
                }
                $newId = $maxId + 1;
                $db->insert('nilai', [
                    'id' => $newId,
                    'id_siswa' => $id_siswa, 
                    'id_ujian' => $id_ujian, 
                    'nilai' => $nilai
                ]);
                echo json_encode(['status' => 'success', 'message' => 'Nilai disimpan.']);
            }
            break;

        default:
            echo json_encode(['status' => 'error', 'message' => 'Aksi tidak valid.']);
            break;
    }

} catch (Exception $e) {
    write_log("ERROR: " . $e->getMessage());
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}

echo ob_get_clean();
?>
