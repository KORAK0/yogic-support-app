<?php
require 'config.php';

$method = $_SERVER['REQUEST_METHOD'];
$input  = json_decode(file_get_contents('php://input'), true) ?? [];

// ── GET ─────────────────────────────────────────────────────
if ($method === 'GET') {
    // Ensure a row exists
    $conn->query("INSERT IGNORE INTO frp_id (id, value, updated_by, frp_user, frp_pass) VALUES (1,'','','','')");
    $res = $conn->query("SELECT * FROM frp_id WHERE id=1 LIMIT 1");
    if (!$res || $res->num_rows === 0) {
        echo json_encode(['frpUser' => '', 'frpPass' => '', 'updatedBy' => '']);
        exit;
    }
    $r = $res->fetch_assoc();
    echo json_encode([
        'frpUser'   => $r['frp_user']    ?? '',
        'frpPass'   => $r['frp_pass']    ?? '',
        'value'     => $r['value']       ?? '',
        'updatedBy' => $r['updated_by']  ?? '',
        'updatedAt' => $r['updated_at']  ?? '',
    ]);
    exit;
}

// ── PUT ─────────────────────────────────────────────────────
if ($method === 'PUT') {
    $frpUser   = $conn->real_escape_string($input['frpUser']   ?? '');
    $frpPass   = $conn->real_escape_string($input['frpPass']   ?? '');
    $value     = $conn->real_escape_string($input['value']     ?? $frpUser);
    $updatedBy = $conn->real_escape_string($input['updatedBy'] ?? '');

    $conn->query("INSERT INTO frp_id (id, value, updated_by, frp_user, frp_pass, updated_at)
        VALUES (1,'$value','$updatedBy','$frpUser','$frpPass',NOW())
        ON DUPLICATE KEY UPDATE
            value='$value', updated_by='$updatedBy',
            frp_user='$frpUser', frp_pass='$frpPass', updated_at=NOW()");

    echo json_encode(['ok' => true]);
    exit;
}

jsonError(405, 'Method not allowed');
