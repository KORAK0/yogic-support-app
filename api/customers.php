<?php
require 'config.php';

$method = $_SERVER['REQUEST_METHOD'];
$id     = $conn->real_escape_string($_GET['id']     ?? '');
$search = $conn->real_escape_string($_GET['search'] ?? '');
$input  = json_decode(file_get_contents('php://input'), true) ?? [];

// ── GET ─────────────────────────────────────────────────────
if ($method === 'GET') {
    // Search mode (for customer autofill)
    if ($search !== '') {
        // Escape LIKE metacharacters to prevent wildcard injection
        $likeSearch = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search);
        $likeSearch = $conn->real_escape_string($likeSearch);
        $res = $conn->query("SELECT * FROM customers
            WHERE (name LIKE '%$likeSearch%' OR phone LIKE '%$likeSearch%')
            ORDER BY ticket_count DESC LIMIT 10");
        $rows = [];
        if ($res) while ($r = $res->fetch_assoc()) $rows[] = $r;
        echo json_encode($rows);
        exit;
    }

    // List all customers
    $res = $conn->query("SELECT * FROM customers ORDER BY ticket_count DESC, name ASC");
    $rows = [];
    if ($res) while ($r = $res->fetch_assoc()) $rows[] = $r;
    echo json_encode($rows);
    exit;
}

// ── DELETE (soft delete — just remove record) ────────────────
if ($method === 'DELETE') {
    if (!$id) jsonError(400, 'ID required');
    $conn->query("DELETE FROM customers WHERE id='$id'");
    echo json_encode(['ok' => true]);
    exit;
}

jsonError(405, 'Method not allowed');
