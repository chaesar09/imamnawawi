<?php
// Simple Google Sheets DB Wrapper using Apps Script Web App
class GoogleSheetsDB {
    private $scriptUrl;

    public function __construct($scriptUrl) {
        $this->scriptUrl = $scriptUrl;
    }

    private function call($action, $params = []) {
        $payload = array_merge(['action' => $action], $params);
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $this->scriptUrl);
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        // Fix for XAMPP / Localhost SSL issues
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
        curl_setopt($ch, CURLOPT_TIMEOUT, 15); // Timeout after 15s to prevent "stuck" UI
        
        // Google Apps Script redirects to content, so follow location is needed
        
        $response = curl_exec($ch);
        $error = curl_error($ch);
        curl_close($ch);

        if ($error) {
            throw new Exception("Connection Error: " . $error);
        }

        $result = json_decode($response, true);
        if (!$result) {
            // Sometimes HTML error is returned
            throw new Exception("Invalid Response: " . substr($response, 0, 100));
        }

        if (isset($result['status']) && $result['status'] === 'error') {
            throw new Exception("Apps Script Error: " . ($result['message'] ?? 'Unknown'));
        }

        return $result;
    }

    public function select($sheetName, $conditions = []) {
        // App Script 'read' action supports 'filters'
        $params = [
            'sheet' => $sheetName,
            'filters' => $conditions
        ];
        $res = $this->call('read', $params);
        return $res['data'] ?? [];
    }

    public function insert($sheetName, $data) {
        $params = [
            'sheet' => $sheetName,
            'data' => $data
        ];
        return $this->call('insert', $params);
    }

    public function update($sheetName, $idColumn, $idValue, $data) {
        $params = [
            'sheet' => $sheetName,
            'id_column' => $idColumn,
            'id_value' => $idValue,
            'data' => $data
        ];
        return $this->call('update', $params);
    }

    public function delete($sheetName, $idColumn, $idValue) {
        $params = [
            'sheet' => $sheetName,
            'id_column' => $idColumn,
            'id_value' => $idValue
        ];
        return $this->call('delete', $params);
    }

    public function initSheet($sheetName, $headers) {
        $params = [
            'sheet' => $sheetName,
            'headers' => $headers
        ];
        try {
            $this->call('init', $params);
            return true;
        } catch (Exception $e) {
            return false;
        }
    }
}
// End of file
