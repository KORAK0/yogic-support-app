<?php
require 'config.php';

$method = $_SERVER['REQUEST_METHOD'];
$id     = $conn->real_escape_string($_GET['id'] ?? '');
$input  = json_decode(file_get_contents('php://input'), true) ?? [];

// ── GET ─────────────────────────────────────────────────────
if ($method === 'GET') {
    $res = $conn->query("SELECT * FROM issue_guide ORDER BY category, sub_category");
    $rows = [];
    if ($res) {
        while ($r = $res->fetch_assoc()) {
            $rows[] = [
                'id'             => $r['id'],
                'category'       => $r['category']        ?? '',
                'subCategory'    => $r['sub_category']    ?? '',
                'resolutionTime' => $r['resolution_time'] ?? '',
                'escalation'     => $r['escalation']      ?? '',
                'response'       => $r['response']        ?? '',
                'created_at'     => $r['created_at']      ?? '',
            ];
        }
    }
    echo json_encode($rows);
    exit;
}

// ── POST ────────────────────────────────────────────────────
if ($method === 'POST') {
    $newId   = genId('IG');
    $cat     = $conn->real_escape_string($input['category']       ?? '');
    $sub     = $conn->real_escape_string($input['subCategory']    ?? '');
    $rt      = $conn->real_escape_string($input['resolutionTime'] ?? '');
    $esc     = $conn->real_escape_string($input['escalation']     ?? 'No');
    $resp    = $conn->real_escape_string($input['response']       ?? '');

    if (!$cat || !$resp) jsonError(400, 'Category and response required');

    $ok = $conn->query("INSERT INTO issue_guide (id, category, sub_category, resolution_time, escalation, response)
        VALUES ('$newId','$cat','$sub','$rt','$esc','$resp')");

    if (!$ok) jsonError(500, $conn->error);
    echo json_encode(['id' => $newId, 'ok' => true]);
    exit;
}

// ── PUT ─────────────────────────────────────────────────────
if ($method === 'PUT') {
    if (!$id) jsonError(400, 'ID required');

    $cat  = $conn->real_escape_string($input['category']       ?? '');
    $sub  = $conn->real_escape_string($input['subCategory']    ?? '');
    $rt   = $conn->real_escape_string($input['resolutionTime'] ?? '');
    $esc  = $conn->real_escape_string($input['escalation']     ?? '');
    $resp = $conn->real_escape_string($input['response']       ?? '');

    $ok = $conn->query("UPDATE issue_guide SET
        category='$cat', sub_category='$sub', resolution_time='$rt', escalation='$esc', response='$resp'
        WHERE id='$id'");

    if (!$ok) jsonError(500, $conn->error);
    echo json_encode(['ok' => true]);
    exit;
}

// ── DELETE ──────────────────────────────────────────────────
if ($method === 'DELETE') {
    if (!$id) jsonError(400, 'ID required');
    $conn->query("DELETE FROM issue_guide WHERE id='$id'");
    echo json_encode(['ok' => true]);
    exit;
}

jsonError(405, 'Method not allowed');
