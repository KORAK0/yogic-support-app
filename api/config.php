<?php
// ── Database Configuration ─────────────────────────────────
$host = 'localhost';
$db   = 'yogic_support';
$user = 'root';
$pass = '';

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    http_response_code(500);
    die(json_encode(['error' => 'Database connection failed: ' . $conn->connect_error]));
}
$conn->set_charset('utf8mb4');

// ── CORS & Response Headers ────────────────────────────────
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

// ── Helpers ────────────────────────────────────────────────
function genId(string $prefix = ''): string {
    return $prefix . strtoupper(substr(uniqid('', true), -10));
}

// Convert a single DB row (snake_case) to camelCase keys
function toCamel(array $row): array {
    $out = [];
    foreach ($row as $k => $v) {
        $camel = lcfirst(str_replace('_', '', ucwords($k, '_')));
        $out[$camel] = $v;
    }
    return $out;
}

// Fetch all rows as camelCase
function fetchAll(mysqli $conn, string $sql): array {
    $res = $conn->query($sql);
    if (!$res) return [];
    $rows = [];
    while ($row = $res->fetch_assoc()) {
        $rows[] = toCamel($row);
    }
    return $rows;
}

// Return JSON error response
function jsonError(int $code, string $msg): void {
    http_response_code($code);
    echo json_encode(['error' => $msg]);
    exit;
}
