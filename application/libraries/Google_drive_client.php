<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Google_drive_client
 * Klien Google Drive API v3 & OAuth 2.0 pure PHP (berbasis cURL, tanpa library vendor besar).
 * Mendukung enkripsi token, auto-refresh access token, manajemen folder terstruktur,
 * serta upload binary langsung dari buffer memori agar tidak membebani penyimpanan disk VPS.
 */
class Google_drive_client {

    private static $token_cache = [];
    private static $folder_cache = [];

    private function _derive_cipher_key() {
        $CI = get_instance();
        $cfg_key = '';
        if ($CI && isset($CI->config)) {
            $cfg_key = (string)$CI->config->item('encryption_key');
        }
        $db_name = ($CI && isset($CI->db) && isset($CI->db->database)) ? (string)$CI->db->database : 'db_absensi';
        $seed = $cfg_key !== '' ? $cfg_key : ('sdmis-gdrive-key|' . $db_name);
        return hash('sha256', $seed, true);
    }

    /**
     * Enkripsi token sensitif (refresh_token / client_secret) sebelum disimpan ke DB.
     */
    public function encrypt_secret($plain) {
        $plain = (string)$plain;
        if ($plain === '') {
            return '';
        }
        if (!function_exists('openssl_encrypt')) {
            return base64_encode($plain);
        }
        $key = $this->_derive_cipher_key();
        $iv  = random_bytes(16);
        $enc = openssl_encrypt($plain, 'AES-256-CBC', $key, OPENSSL_RAW_DATA, $iv);
        if ($enc === false) {
            return base64_encode($plain);
        }
        $mac = hash_hmac('sha256', $iv . $enc, $key, true);
        return 'v1:' . base64_encode($mac . $iv . $enc);
    }

    /**
     * Dekripsi token dari DB secara aman.
     */
    public function decrypt_secret($stored) {
        $stored = (string)$stored;
        if ($stored === '') {
            return '';
        }
        if (strpos($stored, 'v1:') !== 0) {
            // Kompatibel bila nilai disimpan plain atau base64 sederhana
            return $stored;
        }
        if (!function_exists('openssl_decrypt')) {
            return '';
        }
        $raw = base64_decode(substr($stored, 3), true);
        if ($raw === false || strlen($raw) <= 48) {
            return '';
        }
        $key = $this->_derive_cipher_key();
        $mac = substr($raw, 0, 32);
        $iv  = substr($raw, 32, 16);
        $enc = substr($raw, 48);
        $calc_mac = hash_hmac('sha256', $iv . $enc, $key, true);
        if (!hash_equals($mac, $calc_mac)) {
            return '';
        }
        $dec = openssl_decrypt($enc, 'AES-256-CBC', $key, OPENSSL_RAW_DATA, $iv);
        return $dec === false ? '' : $dec;
    }

    /**
     * Membentuk URL otorisasi OAuth 2.0 Google untuk menghubungkan akun Drive sekolah/masjid.
     */
    public function build_auth_url($client_id, $redirect_uri, $state = '') {
        $params = [
            'client_id'              => trim($client_id),
            'redirect_uri'           => $redirect_uri,
            'response_type'          => 'code',
            'scope'                  => 'https://www.googleapis.com/auth/drive.file https://www.googleapis.com/auth/userinfo.email',
            'access_type'            => 'offline',
            'include_granted_scopes' => 'true',
            'prompt'                 => 'consent',
            'state'                  => $state
        ];
        return 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query($params);
    }

    /**
     * Menukar authorization code menjadi access_token + refresh_token & email akun Google.
     */
    public function exchange_code($client_id, $client_secret, $code, $redirect_uri) {
        $resp = $this->_http_request('POST', 'https://oauth2.googleapis.com/token', [
            'Content-Type: application/x-www-form-urlencoded'
        ], http_build_query([
            'code'          => $code,
            'client_id'     => trim($client_id),
            'client_secret' => trim($client_secret),
            'redirect_uri'  => $redirect_uri,
            'grant_type'    => 'authorization_code'
        ]));

        if (!$resp['ok']) {
            return $resp;
        }

        $json = $resp['json'];
        if (empty($json['access_token'])) {
            return ['ok' => false, 'message' => isset($json['error_description']) ? $json['error_description'] : 'Token OAuth gagal diperoleh.'];
        }

        $email = '';
        $info = $this->_http_request('GET', 'https://www.googleapis.com/oauth2/v2/userinfo', [
            'Authorization: Bearer ' . $json['access_token']
        ]);
        if ($info['ok'] && !empty($info['json']['email'])) {
            $email = $info['json']['email'];
        }

        return [
            'ok'            => true,
            'access_token'  => $json['access_token'],
            'refresh_token' => isset($json['refresh_token']) ? $json['refresh_token'] : '',
            'expires_in'    => isset($json['expires_in']) ? (int)$json['expires_in'] : 3600,
            'email'         => $email
        ];
    }

    /**
     * Mengambil access_token baru menggunakan refresh_token tersimpan (dengan cache per request).
     */
    public function refresh_access_token($client_id, $client_secret, $refresh_token) {
        $client_id     = trim((string)$client_id);
        $client_secret = trim((string)$client_secret);
        $refresh_token = trim((string)$refresh_token);

        if ($client_id === '' || $client_secret === '' || $refresh_token === '') {
            return ['ok' => false, 'message' => 'Kredensial Google Drive OAuth belum lengkap.'];
        }

        $cache_key = md5($client_id . '|' . $refresh_token);
        if (isset(self::$token_cache[$cache_key]) && self::$token_cache[$cache_key]['exp'] > (time() + 30)) {
            return ['ok' => true, 'access_token' => self::$token_cache[$cache_key]['token']];
        }

        $resp = $this->_http_request('POST', 'https://oauth2.googleapis.com/token', [
            'Content-Type: application/x-www-form-urlencoded'
        ], http_build_query([
            'client_id'     => $client_id,
            'client_secret' => $client_secret,
            'refresh_token' => $refresh_token,
            'grant_type'    => 'refresh_token'
        ]));

        if (!$resp['ok'] || empty($resp['json']['access_token'])) {
            $err = isset($resp['json']['error_description']) ? $resp['json']['error_description'] : $resp['message'];
            return ['ok' => false, 'message' => 'Gagal refresh token Google Drive: ' . $err];
        }

        $ttl = isset($resp['json']['expires_in']) ? (int)$resp['json']['expires_in'] : 3500;
        self::$token_cache[$cache_key] = [
            'token' => $resp['json']['access_token'],
            'exp'   => time() + max(60, $ttl)
        ];

        return ['ok' => true, 'access_token' => $resp['json']['access_token']];
    }

    /**
     * Mencari atau membuat subfolder pada Google Drive di bawah $parent_id.
     */
    public function ensure_folder($access_token, $folder_name, $parent_id = 'root') {
        $folder_name = trim((string)$folder_name);
        $parent_id   = trim((string)$parent_id) !== '' ? trim((string)$parent_id) : 'root';
        if ($folder_name === '') {
            return ['ok' => false, 'message' => 'Nama folder Google Drive kosong.'];
        }

        $ckey = md5($parent_id . '|' . $folder_name);
        if (isset(self::$folder_cache[$ckey])) {
            return ['ok' => true, 'folder_id' => self::$folder_cache[$ckey]];
        }

        $safe_name = str_replace("'", "\\'", $folder_name);
        $safe_par  = str_replace("'", "\\'", $parent_id);
        $q = "name = '{$safe_name}' and mimeType = 'application/vnd.google-apps.folder' and '{$safe_par}' in parents and trashed = false";
        $search_url = 'https://www.googleapis.com/drive/v3/files?' . http_build_query([
            'q'      => $q,
            'fields' => 'files(id,name)',
            'spaces' => 'drive'
        ]);

        $sr = $this->_http_request('GET', $search_url, [
            'Authorization: Bearer ' . $access_token
        ]);
        if ($sr['ok'] && !empty($sr['json']['files'][0]['id'])) {
            self::$folder_cache[$ckey] = $sr['json']['files'][0]['id'];
            return ['ok' => true, 'folder_id' => $sr['json']['files'][0]['id']];
        }

        // Buat folder baru
        $meta = [
            'name'     => $folder_name,
            'mimeType' => 'application/vnd.google-apps.folder',
            'parents'  => [$parent_id]
        ];
        $cr = $this->_http_request('POST', 'https://www.googleapis.com/drive/v3/files?fields=id,name', [
            'Authorization: Bearer ' . $access_token,
            'Content-Type: application/json; charset=UTF-8'
        ], json_encode($meta));

        if (!$cr['ok'] || empty($cr['json']['id'])) {
            return ['ok' => false, 'message' => 'Gagal membuat folder Drive (' . $folder_name . '): ' . $cr['message']];
        }

        self::$folder_cache[$ckey] = $cr['json']['id'];
        return ['ok' => true, 'folder_id' => $cr['json']['id']];
    }

    /**
     * Memastikan rantai subfolder (misal ['2026-12', '2026-12-16_Masjid']) tersedia berurutan.
     */
    public function ensure_folder_path($access_token, array $segments, $root_folder_id = 'root') {
        $current = trim((string)$root_folder_id) !== '' ? trim((string)$root_folder_id) : 'root';
        foreach ($segments as $seg) {
            $seg = trim((string)$seg);
            if ($seg === '') {
                continue;
            }
            $res = $this->ensure_folder($access_token, $seg, $current);
            if (!$res['ok']) {
                return $res;
            }
            $current = $res['folder_id'];
        }
        return ['ok' => true, 'folder_id' => $current];
    }

    /**
     * Upload binary langsung dari memori PHP ke Google Drive API v3 (uploadType=multipart).
     * Tidak ada file yang disimpan di disk VPS/hosting.
     */
    public function upload_binary($access_token, $binary_data, $filename, $mime_type = 'image/jpeg', $parent_folder_id = 'root', $make_public_view = true) {
        if ($binary_data === '' || $binary_data === null) {
            return ['ok' => false, 'message' => 'Data file gambar kosong.'];
        }

        $boundary = 'sdmis_gd_' . bin2hex(random_bytes(10));
        $metadata = json_encode([
            'name'    => $filename,
            'parents' => [$parent_folder_id ?: 'root']
        ]);

        $body  = "--{$boundary}\r\n";
        $body .= "Content-Type: application/json; charset=UTF-8\r\n\r\n";
        $body .= $metadata . "\r\n";
        $body .= "--{$boundary}\r\n";
        $body .= "Content-Type: {$mime_type}\r\n\r\n";
        $body .= $binary_data . "\r\n";
        $body .= "--{$boundary}--";

        $url = 'https://www.googleapis.com/upload/drive/v3/files?uploadType=multipart&fields=id,name,webViewLink,webContentLink,thumbnailLink';
        $res = $this->_http_request('POST', $url, [
            'Authorization: Bearer ' . $access_token,
            'Content-Type: multipart/related; boundary=' . $boundary,
            'Content-Length: ' . strlen($body)
        ], $body, 45);

        if (!$res['ok'] || empty($res['json']['id'])) {
            return ['ok' => false, 'message' => 'Upload ke Google Drive gagal: ' . $res['message']];
        }

        $file_id = $res['json']['id'];

        // Set agar link bukti foto dapat dibuka oleh Admin/Kepala/Bendahara SDMIS via browser
        if ($make_public_view) {
            $perm_url = 'https://www.googleapis.com/drive/v3/files/' . rawurlencode($file_id) . '/permissions';
            $this->_http_request('POST', $perm_url, [
                'Authorization: Bearer ' . $access_token,
                'Content-Type: application/json; charset=UTF-8'
            ], json_encode(['role' => 'reader', 'type' => 'anyone']), 15);
        }

        $view_link = !empty($res['json']['webViewLink'])
            ? $res['json']['webViewLink']
            : ('https://drive.google.com/file/d/' . $file_id . '/view');

        return [
            'ok'               => true,
            'file_id'          => $file_id,
            'web_view_link'    => $view_link,
            'web_content_link' => isset($res['json']['webContentLink']) ? $res['json']['webContentLink'] : '',
            'thumbnail_link'   => isset($res['json']['thumbnailLink']) ? $res['json']['thumbnailLink'] : ('https://drive.google.com/thumbnail?id=' . $file_id . '&sz=w400')
        ];
    }

    /**
     * Menguji koneksi OAuth 2.0 + informasi kapasitas Google Drive.
     */
    public function test_connection($setting_row) {
        $cid   = isset($setting_row['gdrive_client_id']) ? $setting_row['gdrive_client_id'] : '';
        $csec  = $this->decrypt_secret(isset($setting_row['gdrive_client_secret']) ? $setting_row['gdrive_client_secret'] : '');
        $rtok  = $this->decrypt_secret(isset($setting_row['gdrive_refresh_token']) ? $setting_row['gdrive_refresh_token'] : '');

        $tok = $this->refresh_access_token($cid, $csec, $rtok);
        if (!$tok['ok']) {
            return $tok;
        }

        $about = $this->_http_request('GET', 'https://www.googleapis.com/drive/v3/about?fields=user,storageQuota', [
            'Authorization: Bearer ' . $tok['access_token']
        ]);
        if (!$about['ok']) {
            return $about;
        }

        $quota = isset($about['json']['storageQuota']) ? $about['json']['storageQuota'] : [];
        $user  = isset($about['json']['user']) ? $about['json']['user'] : [];

        // Pastikan folder root juga ada
        $root_name = !empty($setting_row['gdrive_root_folder_name']) ? $setting_row['gdrive_root_folder_name'] : 'Arsip_Tugas_SDMIS';
        $root_id   = !empty($setting_row['gdrive_root_folder_id']) ? $setting_row['gdrive_root_folder_id'] : '';
        if ($root_id === '') {
            $rf = $this->ensure_folder($tok['access_token'], $root_name, 'root');
            if ($rf['ok']) {
                $root_id = $rf['folder_id'];
            }
        }

        return [
            'ok'             => true,
            'access_token'   => $tok['access_token'],
            'email'          => isset($user['emailAddress']) ? $user['emailAddress'] : '',
            'display_name'   => isset($user['displayName']) ? $user['displayName'] : '',
            'usage_bytes'    => isset($quota['usage']) ? (int)$quota['usage'] : 0,
            'limit_bytes'    => isset($quota['limit']) ? (int)$quota['limit'] : 0,
            'root_folder_id' => $root_id
        ];
    }

    private function _http_request($method, $url, array $headers = [], $body = null, $timeout = 25) {
        if (!function_exists('curl_init')) {
            return ['ok' => false, 'status' => 0, 'message' => 'Ekstensi PHP cURL tidak aktif pada server.', 'json' => []];
        }

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, $timeout);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
        if (!empty($headers)) {
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        }
        if ($body !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
        }

        $raw  = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $cerr = curl_error($ch);
        curl_close($ch);

        if ($raw === false) {
            return ['ok' => false, 'status' => 0, 'message' => 'Koneksi jaringan ke Google gagal: ' . $cerr, 'json' => []];
        }

        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            $decoded = [];
        }

        if ($code < 200 || $code >= 300) {
            $msg = '';
            if (isset($decoded['error']['message'])) {
                $msg = $decoded['error']['message'];
            } elseif (isset($decoded['error_description'])) {
                $msg = $decoded['error_description'];
            } else {
                $msg = 'HTTP ' . $code;
            }
            return ['ok' => false, 'status' => $code, 'message' => $msg, 'json' => $decoded];
        }

        return ['ok' => true, 'status' => $code, 'message' => 'OK', 'json' => $decoded];
    }
}
