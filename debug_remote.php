<?php
// Handle CORS
header("Access-Control-Allow-Origin: *");
header("Content-Type: text/plain");

echo "Server Check:\n";
echo "PHP Version: " . phpversion() . "\n";
echo "Current Directory: " . getcwd() . "\n";

echo "\nChecking require 'koneksi_sheets.php'...\n";

if (!file_exists('koneksi_sheets.php')) {
    echo "ERROR: File 'koneksi_sheets.php' NOT FOUND in this directory.\n";
    echo "Please upload it.\n";
} else {
    echo "OK: 'koneksi_sheets.php' found.\n";
    try {
        require 'koneksi_sheets.php';
        echo "OK: 'koneksi_sheets.php' included successfully.\n";
        
        if (isset($db)) {
            echo "OK: GoogleSheetsDB initialized.\n";
        } else {
            echo "ERROR: \$db variable not found after include.\n";
        }
    } catch (Throwable $e) {
        echo "ERROR loading koneksi_sheets.php: " . $e->getMessage() . "\n";
    }
}

echo "\nChecking 'google_sheets_db.php'...\n";
if (!file_exists('google_sheets_db.php')) {
    echo "ERROR: 'google_sheets_db.php' NOT FOUND.\n";
} else {
    echo "OK: 'google_sheets_db.php' found.\n";
}

echo "\nCheck completed.";
?>
