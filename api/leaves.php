<?php
require 'config.php';

$method = $_SERVER['REQUEST_METHOD'];
$id     = $conn->real_escape_string($_GET['id'] ?? '');
$input  = json_decode(file_get_contents('php://input'), true) ?? [];

// ── GET ─────────────────────────────────────────────────────
if ($method === 'GET') {
    $res = $conn->query("SELECT * FROM leaves ORDER BY from_date DESC, created_at DESC");
    $rows = [];
    if ($res) {
        while ($r = $res->fetch_assoc()) {
            $rows[] = [
                'id'        => $r['id'],
                'empId'     => $r['emp_id']    ?? '',
                'empName'   => $r['emp_name']  ?? '',
                'fromDate'  => $r['from_date'] ?? '',
                'toDate'    => $r['to_date']   ?? '',
                'days'      => $r['days']      ?? '',
                'leaveType' => $r['leave_type']?? '',
                'reason'    => $r['reason']    ?? '',
                'status'    => $r['status']    ?? '',
                'addedBy'   => $r['added_by']  ?? '',
                'created_at'=> $r['created_at']?? '',
            ];
        }
    }
    echo json_encode($rows);
    exit;
}

// ── POST ────────────────────────────────────────────────────
if ($method === 'POST') {
    $newId    = genId('LV');
    $empId    = $conn->real_escape_string($input['empId']     ?? '');
    $empName  = $conn->real_escape_string($input['empName']   ?? '');
    $fromDate = $conn->real_escape_string($input['fromDate']  ?? '');
    $toDate   = $conn->real_escape_string($input['toDate']    ?? '');
    $days     = (int)($input['days']       ?? 1);
    $type     = $conn->real_escape_string($input['leaveType'] ?? 'Sick Leave');
    $reason   = $conn->real_escape_string($input['reason']    ?? '');
    $status   = $conn->real_escape_string($input['status']    ?? 'Approved');
    $addedBy  = $conn->real_escape_string($input['addedBy']   ?? '');

    if (!$empId || !$fromDate || !$toDate) jsonError(400, 'Employee and dates required');

    $ok = $conn->query("INSERT INTO leaves (id, emp_id, emp_name, from_date, to_date, days, leave_type, reason, status, added_by)
        VALUES ('$newId','$empId','$empName','$fromDate','$toDate',$days,'$type','$reason','$status','$addedBy')");

    if (!$ok) jsonError(500, $conn->error);
    echo json_encode(['id' => $newId, 'ok' => true]);
    exit;
}

// ── PUT ─────────────────────────────────────────────────────
if ($method === 'PUT') {
    if (!$id) jsonError(400, 'ID required');

    $empId    = $conn->real_escape_string($input['empId']     ?? '');
    $empName  = $conn->real_escape_string($input['empName']   ?? '');
    $fromDate = $conn->real_escape_string($input['fromDate']  ?? '');
    $toDate   = $conn->real_escape_string($input['toDate']    ?? '');
    $days     = (int)($input['days']       ?? 1);
    $type     = $conn->real_escape_string($input['leaveType'] ?? '');
    $reason   = $conn->real_escape_string($input['reason']    ?? '');
    $status   = $conn->real_escape_string($input['status']    ?? '');
    $addedBy  = $conn->real_escape_string($input['addedBy']   ?? '');

    $ok = $conn->query("UPDATE leaves SET
        emp_id='$empId', emp_name='$empName', from_date='$fromDate', to_date='$toDate',
        days=$days, leave_type='$type', reason='$reason', status='$status', added_by='$addedBy'
        WHERE id='$id'");

    if (!$ok) jsonError(500, $conn->error);
    echo json_encode(['ok' => true]);
    exit;
}

// ── DELETE ──────────────────────────────────────────────────
if ($method === 'DELETE') {
    if (!$id) jsonError(400, 'ID required');
    $conn->query("DELETE FROM leaves WHERE id='$id'");
    echo json_encode(['ok' => true]);
    exit;
}

jsonError(405, 'Method not allowed');
