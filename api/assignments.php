<?php
require 'config.php';

$method = $_SERVER['REQUEST_METHOD'];
$date   = $conn->real_escape_string($_GET['date'] ?? '');
$input  = json_decode(file_get_contents('php://input'), true) ?? [];

// ── GET ─────────────────────────────────────────────────────
if ($method === 'GET') {
    $where = $date ? "WHERE date='$date'" : '';
    $res   = $conn->query("SELECT * FROM number_assignments $where ORDER BY created_at ASC");
    $rows  = [];
    if ($res) {
        while ($r = $res->fetch_assoc()) {
            $rows[] = [
                'id'         => $r['id'],
                'empId'      => $r['emp_id']     ?? '',
                'empName'    => $r['emp_name']   ?? '',
                'numberId'   => $r['number_id']  ?? '',
                'number'     => $r['number_val'] ?? '',
                'label'      => $r['label']      ?? '',
                'date'       => $r['date']       ?? '',
                'created_at' => $r['created_at'] ?? '',
            ];
        }
    }
    echo json_encode($rows);
    exit;
}

// ── POST ────────────────────────────────────────────────────
if ($method === 'POST') {
    $newId    = genId('NA');
    $empId    = $conn->real_escape_string($input['empId']    ?? '');
    $empName  = $conn->real_escape_string($input['empName']  ?? '');
    $numberId = $conn->real_escape_string($input['numberId'] ?? '');
    $number   = $conn->real_escape_string($input['number']   ?? '');
    $label    = $conn->real_escape_string($input['label']    ?? '');
    $dt       = $conn->real_escape_string($input['date']     ?? date('Y-m-d'));

    if (!$empId || !$numberId) jsonError(400, 'Employee and number required');

    // Upsert: replace existing assignment for this employee on this date
    $ok = $conn->query("INSERT INTO number_assignments (id, emp_id, emp_name, number_id, number_val, label, date)
        VALUES ('$newId','$empId','$empName','$numberId','$number','$label','$dt')
        ON DUPLICATE KEY UPDATE
            id='$newId', number_id='$numberId', number_val='$number', label='$label'");

    if (!$ok) jsonError(500, $conn->error);
    echo json_encode(['id' => $newId, 'ok' => true]);
    exit;
}

jsonError(405, 'Method not allowed');
