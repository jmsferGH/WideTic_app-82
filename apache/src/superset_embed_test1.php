<?php
header('Content-Type: application/json');

$supersetUrl = 'http://15.235.101.53:8088'; // Or your Superset URL
$dashboardId = 'd6235429-c2f7-4457-b3f3-a7b4454e3c80'; // From Superset UI -> Embed dashboard

// 1. Login to get Access Token
$ch = curl_init("$supersetUrl/api/v1/security/login");
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
    CURLOPT_POSTFIELDS => json_encode([
        'username' => 'admin',
        'password' => 'SuperSetAdminPass#01',
        'provider' => 'db',
        'refresh' => true
    ])
]);
$loginRes = json_decode(curl_exec($ch), true);
$accessToken = $loginRes['access_token'];

// 2. Get CSRF Token (Required by Superset POST endpoints)
$cookieFile = tempnam(sys_get_temp_dir(), 'superset_cookie');
$ch = curl_init("$supersetUrl/api/v1/security/csrf_token/");
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_COOKIEJAR => $cookieFile,
    CURLOPT_HTTPHEADER => ["Authorization: Bearer $accessToken"]
]);
$csrfRes = json_decode(curl_exec($ch), true);
$csrfToken = $csrfRes['result'];

// 3. Request Guest Token
$ch = curl_init("$supersetUrl/api/v1/security/guest_token/");
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_COOKIEFILE => $cookieFile,
    CURLOPT_HTTPHEADER => [
        'Content-Type: application/json',
        "Authorization: Bearer $accessToken",
        "X-CSRFToken: $csrfToken"
    ],
    CURLOPT_POSTFIELDS => json_encode([
        'user' => [
            'username' => 'php_guest_user',
            'first_name' => 'Guest',
            'last_name' => 'User'
        ],
        'resources' => [
            ['type' => 'dashboard', 'id' => $dashboardId]
        ],
        'rls' => [] // Optional: Add Row-Level Security filters here
    ])
]);

$guestRes = json_decode(curl_exec($ch), true);
unlink($cookieFile);

echo json_encode(['token' => $guestRes['token']]);
