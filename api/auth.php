<?php
require 'config.php';

$action = $_GET['action'] ?? '';
$input  = json_decode(file_get_contents('php://input'), true) ?? [];

// ── LOGIN ──────────────────────────────────────────────────
if ($action === 'login') {
    $username = $conn->real_escape_string(trim($input['username'] ?? ''));
    $password = $input['password'] ?? '';

    if (!$username || !$password) {
        jsonError(400, 'Username and password required');
    }

    $res = $conn->query("SELECT * FROM employees WHERE username='$username' AND active=1 LIMIT 1");
    if ($res->num_rows === 0) {
        jsonError(401, 'Invalid username or password');
    }

    $emp = $res->fetch_assoc();

    // Plain-text password comparison (stored as-is per setup.sql)
    if ($emp['password'] !== $password) {
        jsonError(401, 'Invalid username or password');
    }

    // Create session
    $sid         = 'SID' . genId();
    $empId       = $conn->real_escape_string($emp['id']);
    $empName     = $conn->real_escape_string($emp['name']);
    $empUsername = $conn->real_escape_string($emp['username']);
    $role        = $conn->real_escape_string($emp['role']);

    $conn->query("INSERT INTO sessions (id, emp_id, emp_name, emp_username, role)
                  VALUES ('$sid','$empId','$empName','$empUsername','$role')");

    echo json_encode([
        'sessionId' => $sid,
        'loginDate' => date('Y-m-d'),
        'employee'  => [
            'id'       => $emp['id'],
            'name'     => $emp['name'],
            'username' => $emp['username'],
            'role'     => $emp['role'],
            'dept'     => $emp['dept'] ?? '',
            'phone'    => $emp['phone'] ?? '',
            'email'    => $emp['email'] ?? '',
            'photo'    => $emp['photo'] ?? '',
        ],
    ]);
    exit;
}

// ── LOGOUT ─────────────────────────────────────────────────
if ($action === 'logout') {
    $sid = $conn->real_escape_string($input['sessionId'] ?? '');
    if ($sid) {
        $conn->query("UPDATE sessions SET logout_time=NOW() WHERE id='$sid' AND logout_time IS NULL");
    }
    echo json_encode(['ok' => true]);
    exit;
}

jsonError(400, 'Unknown action');
