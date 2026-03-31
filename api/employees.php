<?php
require 'config.php';

$method = $_SERVER['REQUEST_METHOD'];
$id     = $conn->real_escape_string($_GET['id'] ?? '');
$input  = json_decode(file_get_contents('php://input'), true) ?? [];

// ── GET ─────────────────────────────────────────────────────
if ($method === 'GET') {
    $sql = "SELECT id, name, username, password, role, dept, phone, email, joined, active, photo
            FROM employees ORDER BY name";
    echo json_encode(fetchAll($conn, $sql));
    exit;
}

// ── POST (create) ───────────────────────────────────────────
if ($method === 'POST') {
    $newId    = genId('EMP');
    $name     = $conn->real_escape_string($input['name']     ?? '');
    $username = $conn->real_escape_string($input['username'] ?? '');
    $password = $conn->real_escape_string($input['password'] ?? '');
    $dept     = $conn->real_escape_string($input['dept']     ?? '');
    $role     = $conn->real_escape_string($input['role']     ?? 'employee');
    $phone    = $conn->real_escape_string($input['phone']    ?? '');
    $email    = $conn->real_escape_string($input['email']    ?? '');
    $joined   = $conn->real_escape_string($input['joined']   ?? date('Y-m-d'));
    $active   = ($input['active'] ?? true) ? 1 : 0;
    $photo    = $conn->real_escape_string($input['photo']    ?? '');

    if (!$name || !$username || !$password) {
        jsonError(400, 'Name, username and password are required');
    }

    // Check username uniqueness
    $chk = $conn->query("SELECT id FROM employees WHERE username='$username' LIMIT 1");
    if ($chk->num_rows > 0) {
        jsonError(409, 'Username already exists');
    }

    $ok = $conn->query("INSERT INTO employees
        (id, name, username, password, role, dept, phone, email, joined, active, photo)
        VALUES ('$newId','$name','$username','$password','$role','$dept','$phone','$email','$joined',$active,'$photo')");

    if (!$ok) jsonError(500, $conn->error);
    echo json_encode(['id' => $newId, 'ok' => true]);
    exit;
}

// ── PUT (update) ────────────────────────────────────────────
if ($method === 'PUT') {
    if (!$id) jsonError(400, 'ID required');

    $name     = $conn->real_escape_string($input['name']     ?? '');
    $username = $conn->real_escape_string($input['username'] ?? '');
    $password = $conn->real_escape_string($input['password'] ?? '');
    $dept     = $conn->real_escape_string($input['dept']     ?? '');
    $role     = $conn->real_escape_string($input['role']     ?? 'employee');
    $phone    = $conn->real_escape_string($input['phone']    ?? '');
    $email    = $conn->real_escape_string($input['email']    ?? '');
    $joined   = $conn->real_escape_string($input['joined']   ?? '');
    $active   = ($input['active'] ?? true) ? 1 : 0;
    $photo    = $conn->real_escape_string($input['photo']    ?? '');

    if (!$name || !$username || !$password) {
        jsonError(400, 'Name, username and password are required');
    }

    // Check username uniqueness (exclude current)
    $chk = $conn->query("SELECT id FROM employees WHERE username='$username' AND id!='$id' LIMIT 1");
    if ($chk->num_rows > 0) {
        jsonError(409, 'Username already taken');
    }

    $ok = $conn->query("UPDATE employees SET
        name='$name', username='$username', password='$password',
        role='$role', dept='$dept', phone='$phone', email='$email',
        joined='$joined', active=$active, photo='$photo'
        WHERE id='$id'");

    if (!$ok) jsonError(500, $conn->error);
    echo json_encode(['ok' => true]);
    exit;
}

// ── DELETE ──────────────────────────────────────────────────
if ($method === 'DELETE') {
    if (!$id) jsonError(400, 'ID required');
    $conn->query("UPDATE employees SET active=0 WHERE id='$id'");
    echo json_encode(['ok' => true]);
    exit;
}

jsonError(405, 'Method not allowed');
