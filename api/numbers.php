<?php
require 'config.php';

$method = $_SERVER['REQUEST_METHOD'];
$id     = $conn->real_escape_string($_GET['id'] ?? '');
$input  = json_decode(file_get_contents('php://input'), true) ?? [];

// ── GET ─────────────────────────────────────────────────────
if ($method === 'GET') {
    $res = $conn->query("SELECT * FROM number_pool ORDER BY number");
    $rows = [];
    if ($res) {
        while ($r = $res->fetch_assoc()) {
            $rows[] = [
                'id'         => $r['id'],
                'number'     => $r['number']  ?? '',
                'label'      => $r['label']   ?? '',
                'created_at' => $r['created_at'] ?? '',
            ];
        }
    }
    echo json_encode($rows);
    exit;
}

// ── POST ────────────────────────────────────────────────────
if ($method === 'POST') {
    $newId  = genId('NUM');
    $number = $conn->real_escape_string($input['number'] ?? '');
    $label  = $conn->real_escape_string($input['label']  ?? '');

    if (!$number) jsonError(400, 'Number is required');

    $ok = $conn->query("INSERT INTO number_pool (id, number, label) VALUES ('$newId','$number','$label')");
    if (!$ok) jsonError(500, $conn->error);
    echo json_encode(['id' => $newId, 'ok' => true]);
    exit;
}

// ── DELETE ──────────────────────────────────────────────────
if ($method === 'DELETE') {
    if (!$id) jsonError(400, 'ID required');
    $conn->query("DELETE FROM number_pool WHERE id='$id'");
    echo json_encode(['ok' => true]);
    exit;
}

jsonError(405, 'Method not allowed');
