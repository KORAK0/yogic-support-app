<?php
require 'config.php';

$method = $_SERVER['REQUEST_METHOD'];
$id     = $conn->real_escape_string($_GET['id'] ?? '');
$input  = json_decode(file_get_contents('php://input'), true) ?? [];

// ── GET ─────────────────────────────────────────────────────
if ($method === 'GET') {
    $res = $conn->query("SELECT * FROM inactive_cases ORDER BY inactive_date DESC, created_at DESC");
    $rows = [];
    if ($res) {
        while ($r = $res->fetch_assoc()) {
            $rows[] = [
                'id'          => $r['id'],
                'code'        => $r['code']         ?? '',
                'imei1'       => $r['imei1']        ?? '',
                'imei2'       => $r['imei2']        ?? '',
                'installDate' => $r['install_date'] ?? '',
                'reason'      => $r['reason']       ?? '',
                'inactiveBy'  => $r['inactive_by']  ?? '',
                'inactiveDate'=> $r['inactive_date'] ?? '',
                'created_at'  => $r['created_at']   ?? '',
            ];
        }
    }
    echo json_encode($rows);
    exit;
}

// ── POST ────────────────────────────────────────────────────
if ($method === 'POST') {
    $newId   = genId('IC');
    $code    = $conn->real_escape_string($input['code']        ?? '');
    $imei1   = $conn->real_escape_string($input['imei1']       ?? '');
    $imei2   = $conn->real_escape_string($input['imei2']       ?? '');
    $inst    = $conn->real_escape_string($input['installDate'] ?? '');
    $reason  = $conn->real_escape_string($input['reason']      ?? '');
    $by      = $conn->real_escape_string($input['inactiveBy']  ?? '');
    $dt      = $conn->real_escape_string($input['inactiveDate']?? date('Y-m-d'));

    if (!$code || !$reason) jsonError(400, 'Code and reason required');

    $ok = $conn->query("INSERT INTO inactive_cases (id, code, imei1, imei2, install_date, reason, inactive_by, inactive_date)
        VALUES ('$newId','$code','$imei1','$imei2','$inst','$reason','$by','$dt')");

    if (!$ok) jsonError(500, $conn->error);
    echo json_encode(['id' => $newId, 'ok' => true]);
    exit;
}

// ── PUT ─────────────────────────────────────────────────────
if ($method === 'PUT') {
    if (!$id) jsonError(400, 'ID required');

    $code   = $conn->real_escape_string($input['code']        ?? '');
    $imei1  = $conn->real_escape_string($input['imei1']       ?? '');
    $imei2  = $conn->real_escape_string($input['imei2']       ?? '');
    $inst   = $conn->real_escape_string($input['installDate'] ?? '');
    $reason = $conn->real_escape_string($input['reason']      ?? '');
    $by     = $conn->real_escape_string($input['inactiveBy']  ?? '');
    $dt     = $conn->real_escape_string($input['inactiveDate']?? '');

    $ok = $conn->query("UPDATE inactive_cases SET
        code='$code', imei1='$imei1', imei2='$imei2', install_date='$inst',
        reason='$reason', inactive_by='$by', inactive_date='$dt'
        WHERE id='$id'");

    if (!$ok) jsonError(500, $conn->error);
    echo json_encode(['ok' => true]);
    exit;
}

// ── DELETE ──────────────────────────────────────────────────
if ($method === 'DELETE') {
    if (!$id) jsonError(400, 'ID required');
    $conn->query("DELETE FROM inactive_cases WHERE id='$id'");
    echo json_encode(['ok' => true]);
    exit;
}

jsonError(405, 'Method not allowed');
