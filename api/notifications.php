<?php
require 'config.php';

$method  = $_SERVER['REQUEST_METHOD'];
$id      = $conn->real_escape_string($_GET['id']      ?? '');
$empId   = $conn->real_escape_string($_GET['empId']   ?? '');
$markAll = isset($_GET['markAll']);
$input   = json_decode(file_get_contents('php://input'), true) ?? [];

// ── GET ─────────────────────────────────────────────────────
if ($method === 'GET') {
    if (!$empId) {
        echo json_encode([]);
        exit;
    }
    $res = $conn->query("SELECT * FROM notifications WHERE emp_id='$empId' ORDER BY created_at DESC LIMIT 50");
    $rows = [];
    if ($res) {
        while ($r = $res->fetch_assoc()) {
            $rows[] = [
                'id'         => $r['id'],
                'empId'      => $r['emp_id']     ?? '',
                'empName'    => $r['emp_name']   ?? '',
                'title'      => $r['title']      ?? '',
                'message'    => $r['message']    ?? '',
                'type'       => $r['type']       ?? 'info',
                'is_read'    => (int)($r['is_read'] ?? 0),
                'isRead'     => (bool)($r['is_read'] ?? 0),
                'createdBy'  => $r['created_by'] ?? '',
                'created_by' => $r['created_by'] ?? '',
                'created_at' => $r['created_at'] ?? '',
                'taskId'     => $r['task_id']    ?? '',
                'task_id'    => $r['task_id']    ?? '',
                'linkType'   => $r['link_type']  ?? '',
            ];
        }
    }
    echo json_encode($rows);
    exit;
}

// ── POST (create) ────────────────────────────────────────────
if ($method === 'POST') {
    $newId   = genId('NTF');
    $eId     = $conn->real_escape_string($input['empId']     ?? '');
    $eNm     = $conn->real_escape_string($input['empName']   ?? '');
    $title   = $conn->real_escape_string($input['title']     ?? '');
    $msg     = $conn->real_escape_string($input['message']   ?? '');
    $type    = $conn->real_escape_string($input['type']      ?? 'info');
    $cBy     = $conn->real_escape_string($input['createdBy'] ?? '');
    $taskId  = $conn->real_escape_string($input['taskId']    ?? '');
    $lType   = $conn->real_escape_string($input['linkType']  ?? '');

    $ok = $conn->query("INSERT INTO notifications (id, emp_id, emp_name, title, message, type, created_by, task_id, link_type)
        VALUES ('$newId','$eId','$eNm','$title','$msg','$type','$cBy','$taskId','$lType')");

    if (!$ok) jsonError(500, $conn->error);
    echo json_encode(['id' => $newId, 'ok' => true]);
    exit;
}

// ── PUT (mark read) ─────────────────────────────────────────
if ($method === 'PUT') {
    if ($markAll && $empId) {
        $conn->query("UPDATE notifications SET is_read=1 WHERE emp_id='$empId'");
        echo json_encode(['ok' => true]);
        exit;
    }
    if ($id) {
        $conn->query("UPDATE notifications SET is_read=1 WHERE id='$id'");
        echo json_encode(['ok' => true]);
        exit;
    }
    jsonError(400, 'ID or markAll+empId required');
}

// ── DELETE ──────────────────────────────────────────────────
if ($method === 'DELETE') {
    if (!$id) jsonError(400, 'ID required');
    $conn->query("DELETE FROM notifications WHERE id='$id'");
    echo json_encode(['ok' => true]);
    exit;
}

jsonError(405, 'Method not allowed');
