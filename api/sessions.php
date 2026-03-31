<?php
require 'config.php';

$method = $_SERVER['REQUEST_METHOD'];
$empId  = $conn->real_escape_string($_GET['empId'] ?? '');
$date   = $conn->real_escape_string($_GET['date']  ?? '');

// ── GET ─────────────────────────────────────────────────────
if ($method === 'GET') {
    $where = [];
    if ($empId) $where[] = "emp_id='$empId'";
    if ($date)  $where[] = "DATE(login_time)='$date'";
    $whereClause = $where ? 'WHERE ' . implode(' AND ', $where) : '';

    $res = $conn->query("SELECT * FROM sessions $whereClause ORDER BY login_time DESC LIMIT 500");
    $rows = [];
    if ($res) {
        while ($r = $res->fetch_assoc()) {
            $rows[] = [
                'id'          => $r['id'],
                'empId'       => $r['emp_id']       ?? '',
                'empName'     => $r['emp_name']     ?? '',
                'empUsername' => $r['emp_username'] ?? '',
                'role'        => $r['role']         ?? '',
                'loginTime'   => $r['login_time']   ?? '',
                'logoutTime'  => $r['logout_time']  ?? null,
            ];
        }
    }
    echo json_encode($rows);
    exit;
}

jsonError(405, 'Method not allowed');
