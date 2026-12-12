<?php
define("DB_PATH", __DIR__ . "/vdes.db");
define("VERIFY_TOKEN", "vdes_secret_2026");
define('PAGE_ACCESS_TOKEN', 'EAAVGfhloOo8BTPEi0bUqa7IlwAiTSqTcseEBCeO5RzZAQbhktbUePdZBa2H2vGxltYmG5GFW17ccEmjvcz3plIK8yoMq3rcXSZBmf9rW1cVQXZBUZBrwctZC1ZCz9ZCXgicZAdw0kk4UejfZConZAltZCTiUaP7qvGDYoAgeJMTQofd5b4jatZC3DGarhnKLo0jBVLy0ZBaEHrOQZDZD');
define("META_PAGE_TOKEN", PAGE_ACCESS_TOKEN);

function getDB() {
    $db = new PDO("sqlite:" . DB_PATH);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    return $db;
}

function sendMessengerText($psid, $text) {
    $url = "https://graph.facebook.com/v21.0/me/messages?access_token=" . urlencode(PAGE_ACCESS_TOKEN);
    $payload = json_encode([
        "recipient" => ["id" => (string)$psid],
        "message"   => ["text" => (string)$text]
    ]);
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ["Content-Type: application/json"]);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 15);
    $resp = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return ["code" => $code, "response" => $resp];
}
