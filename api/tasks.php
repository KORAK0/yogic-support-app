<?php
require 'config.php';

$method  = $_SERVER['REQUEST_METHOD'];
$id      = $conn->real_escape_string($_GET['id']     ?? '');
$type    = $conn->real_escape_string($_GET['type']   ?? '');
$action  = $conn->real_escape_string($_GET['action'] ?? '');
$unified = isset($_GET['unified']);
$empId  = $conn->real_escape_string($_GET['empId']  ?? '');
$date   = $conn->real_escape_string($_GET['date']   ?? '');
$input  = json_decode(file_get_contents('php://input'), true) ?? [];

// ── Helper: map tasks DB row → camelCase array ───────────────
function taskRow(array $r): array {
    return [
        'id'                => $r['id'],
        'ticketId'          => $r['ticket_id']          ?? '',
        'date'              => $r['date']                ?? '',
        'time'              => $r['time']                ?? '',
        'channel'           => $r['channel']             ?? '',
        'customer'          => $r['customer']            ?? '',
        'category'          => $r['category']            ?? '',
        'description'       => $r['description']         ?? '',
        'priority'          => $r['priority']            ?? '',
        'status'            => $r['status']              ?? '',
        'assignedTo'        => $r['assigned_to']         ?? '',
        'assignedToId'      => $r['assigned_to_id']      ?? '',
        'firstResponse'     => $r['first_response']      ?? '',
        'resolutionTime'    => $r['resolution_time']     ?? '',
        'slaMet'            => $r['sla_met']             ?? '',
        'escalated'         => $r['escalated']           ?? '',
        'csat'              => $r['csat']                ?? '',
        'notes'             => $r['notes']               ?? '',
        'createdById'       => $r['created_by_id']       ?? '',
        'createdByName'     => $r['created_by_name']     ?? '',
        'pendingDelete'     => (bool)($r['pending_delete'] ?? 0),
        'deleteRequestedBy' => $r['delete_requested_by'] ?? '',
        'deleteRequestedAt' => $r['delete_requested_at'] ?? '',
        'customerId'        => $r['customer_id']         ?? '',
        'customerRating'    => $r['customer_rating']     ?? 0,
        'customerRatingNote'=> $r['customer_rating_note']?? '',
        'customerPhone'     => $r['customer_phone']      ?? '',
        'customerEmail'     => $r['customer_email']      ?? '',
        'created_at'        => $r['created_at']          ?? '',
    ];
}

// ── Helper: map assigned_tasks row → array ───────────────────
function assignedRow(array $r): array {
    return [
        'id'             => $r['id'],
        'title'          => $r['title']            ?? '',
        'description'    => $r['description']      ?? '',
        'priority'       => $r['priority']         ?? 'Normal',
        'status'         => $r['status']           ?? 'Pending',
        'assignedToId'   => $r['assigned_to_id']   ?? '',
        'assignedToName' => $r['assigned_to_name'] ?? '',
        'assignedBy'     => $r['assigned_by']      ?? '',
        'created_at'     => $r['created_at']       ?? '',
    ];
}

// ── Upsert / update customer record ─────────────────────────
function upsertCustomer(mysqli $conn, array $input, string $taskDate): string {
    $name   = $conn->real_escape_string($input['customer']       ?? '');
    $phone  = $conn->real_escape_string($input['customerPhone']  ?? '');
    $email  = $conn->real_escape_string($input['customerEmail']  ?? '');
    $rating = (int)($input['customerRating']     ?? 0);
    $note   = $conn->real_escape_string($input['customerRatingNote'] ?? '');

    if (!$name) return '';

    // Try to find existing customer by phone (if given) or name
    $existing = null;
    if ($phone) {
        $res = $conn->query("SELECT id, phone, rating, rating_note, name, email
            FROM customers WHERE phone='$phone' LIMIT 1");
        if ($res && $res->num_rows > 0) $existing = $res->fetch_assoc();
    }
    if (!$existing) {
        $res2 = $conn->query("SELECT id, phone, rating, rating_note, name, email
            FROM customers WHERE name='$name' LIMIT 1");
        if ($res2 && $res2->num_rows > 0) $existing = $res2->fetch_assoc();
    }

    $dt = $conn->real_escape_string($taskDate ?: date('Y-m-d'));

    if ($existing) {
        $cid = $existing['id'];
        $newRating = $rating ?: $existing['rating'];
        $newNote   = $note   ?: $existing['rating_note'];
        $newPhone  = $phone  ?: $existing['phone'];
        $newEmail  = $email  ?: $existing['email'];
        $conn->query("UPDATE customers SET
            name='$name', phone='$newPhone', email='$newEmail',
            rating=$newRating, rating_note='$newNote',
            ticket_count = ticket_count + 1,
            last_ticket = '$dt'
            WHERE id='$cid'");
    } else {
        $cid = genId('CST');
        $conn->query("INSERT INTO customers (id, name, phone, email, rating, rating_note, ticket_count, last_ticket)
            VALUES ('$cid','$name','$phone','$email',$rating,'$note',1,'$dt')");
    }
    return $cid;
}

// ────────────────────────────────────────────────────────────
// GET
// ────────────────────────────────────────────────────────────
if ($method === 'GET') {

    // ── Unified view (tickets + assigned tasks) ──────────────
    if ($unified) {
        $resFull = $empId
            ? $conn->query("SELECT * FROM tasks WHERE (created_by_id='$empId' OR assigned_to_id='$empId') ORDER BY date DESC, time DESC")
            : $conn->query("SELECT * FROM tasks ORDER BY date DESC, time DESC");
        $tickets = [];
        if ($resFull) {
            while ($r = $resFull->fetch_assoc()) $tickets[] = taskRow($r);
        }

        $aRes = $empId
            ? $conn->query("SELECT * FROM assigned_tasks WHERE assigned_to_id='$empId' ORDER BY created_at DESC")
            : $conn->query("SELECT * FROM assigned_tasks ORDER BY created_at DESC");
        $assigned = [];
        if ($aRes) {
            while ($r = $aRes->fetch_assoc()) $assigned[] = assignedRow($r);
        }

        echo json_encode(['tickets' => $tickets, 'assigned' => $assigned]);
        exit;
    }

    // ── All tickets (optionally filtered by date/empId) ──────
    $where = [];
    if ($date)  $where[] = "date='$date'";
    if ($empId) $where[] = "(created_by_id='$empId' OR assigned_to_id='$empId')";
    $whereClause = $where ? 'WHERE ' . implode(' AND ', $where) : '';

    $res = $conn->query("SELECT * FROM tasks $whereClause ORDER BY date DESC, time DESC, created_at DESC");
    $rows = [];
    if ($res) while ($r = $res->fetch_assoc()) $rows[] = taskRow($r);
    echo json_encode($rows);
    exit;
}

// ────────────────────────────────────────────────────────────
// POST
// ────────────────────────────────────────────────────────────
if ($method === 'POST') {

    // ── Request-delete action ────────────────────────────────
    if ($action === 'request-delete') {
        if (!$id) jsonError(400, 'ID required');
        $by = $conn->real_escape_string($input['requestedBy'] ?? '');
        $conn->query("UPDATE tasks SET pending_delete=1, delete_requested_by='$by', delete_requested_at=NOW() WHERE id='$id'");
        echo json_encode(['ok' => true]);
        exit;
    }

    // ── Reject-delete action ─────────────────────────────────
    if ($action === 'reject-delete') {
        if (!$id) jsonError(400, 'ID required');
        $conn->query("UPDATE tasks SET pending_delete=0, delete_requested_by='', delete_requested_at=NULL WHERE id='$id'");
        echo json_encode(['ok' => true]);
        exit;
    }

    // ── Create assigned task ─────────────────────────────────
    if ($type === 'assigned') {
        $newId  = genId('AST');
        $title  = $conn->real_escape_string($input['title']          ?? '');
        $desc   = $conn->real_escape_string($input['description']    ?? '');
        $pri    = $conn->real_escape_string($input['priority']       ?? 'Normal');
        $aToId  = $conn->real_escape_string($input['assignedToId']   ?? '');
        $aToNm  = $conn->real_escape_string($input['assignedToName'] ?? '');
        $aBy    = $conn->real_escape_string($input['assignedBy']     ?? '');

        $ok = $conn->query("INSERT INTO assigned_tasks (id, title, description, priority, status, assigned_to_id, assigned_to_name, assigned_by)
            VALUES ('$newId','$title','$desc','$pri','Pending','$aToId','$aToNm','$aBy')");

        if (!$ok) jsonError(500, $conn->error);
        echo json_encode(['id' => $newId, 'ok' => true]);
        exit;
    }

    // ── Create new ticket ────────────────────────────────────
    $newId     = genId('TKT');
    $ticketId  = $conn->real_escape_string($input['ticketId']         ?? '');
    $dt        = $conn->real_escape_string($input['date']             ?? date('Y-m-d'));
    $tm        = $conn->real_escape_string($input['time']             ?? date('H:i'));
    $channel   = $conn->real_escape_string($input['channel']          ?? '');
    $customer  = $conn->real_escape_string($input['customer']         ?? '');
    $category  = $conn->real_escape_string($input['category']         ?? '');
    $desc      = $conn->real_escape_string($input['description']      ?? '');
    $priority  = $conn->real_escape_string($input['priority']         ?? 'Medium');
    $status    = $conn->real_escape_string($input['status']           ?? 'Open');
    $assignTo  = $conn->real_escape_string($input['assignedTo']       ?? '');
    $assignToId= $conn->real_escape_string($input['assignedToId']     ?? '');
    $fr        = $conn->real_escape_string($input['firstResponse']    ?? '');
    $rt        = $conn->real_escape_string($input['resolutionTime']   ?? '');
    $sla       = $conn->real_escape_string($input['slaMet']           ?? '');
    $esc       = $conn->real_escape_string($input['escalated']        ?? 'No');
    $csat      = $conn->real_escape_string($input['csat']             ?? '');
    $notes     = $conn->real_escape_string($input['notes']            ?? '');
    $cById     = $conn->real_escape_string($input['createdById']      ?? '');
    $cByNm     = $conn->real_escape_string($input['createdByName']    ?? '');
    $custPhone = $conn->real_escape_string($input['customerPhone']    ?? '');
    $custEmail = $conn->real_escape_string($input['customerEmail']    ?? '');
    $custRating= (int)($input['customerRating']     ?? 0);
    $custNote  = $conn->real_escape_string($input['customerRatingNote'] ?? '');

    if (!$customer) jsonError(400, 'Customer name required');

    $custId = upsertCustomer($conn, $input, $dt);
    $custIdE = $conn->real_escape_string($custId);

    $ok = $conn->query("INSERT INTO tasks
        (id, ticket_id, date, time, channel, customer, category, description, priority, status,
         assigned_to, assigned_to_id, first_response, resolution_time, sla_met, escalated,
         csat, notes, created_by_id, created_by_name, customer_id, customer_rating,
         customer_rating_note, customer_phone, customer_email)
        VALUES
        ('$newId','$ticketId','$dt','$tm','$channel','$customer','$category','$desc','$priority','$status',
         '$assignTo','$assignToId','$fr','$rt','$sla','$esc',
         '$csat','$notes','$cById','$cByNm','$custIdE',$custRating,
         '$custNote','$custPhone','$custEmail')");

    if (!$ok) jsonError(500, $conn->error);
    echo json_encode(['id' => $newId, 'ok' => true]);
    exit;
}

// ────────────────────────────────────────────────────────────
// PUT (update)
// ────────────────────────────────────────────────────────────
if ($method === 'PUT') {
    if (!$id) jsonError(400, 'ID required');

    // Update assigned task status
    if ($type === 'assigned') {
        $status = $conn->real_escape_string($input['status'] ?? '');
        $conn->query("UPDATE assigned_tasks SET status='$status' WHERE id='$id'");
        echo json_encode(['ok' => true]);
        exit;
    }

    // Update full ticket
    $ticketId  = $conn->real_escape_string($input['ticketId']         ?? '');
    $dt        = $conn->real_escape_string($input['date']             ?? '');
    $tm        = $conn->real_escape_string($input['time']             ?? '');
    $channel   = $conn->real_escape_string($input['channel']          ?? '');
    $customer  = $conn->real_escape_string($input['customer']         ?? '');
    $category  = $conn->real_escape_string($input['category']         ?? '');
    $desc      = $conn->real_escape_string($input['description']      ?? '');
    $priority  = $conn->real_escape_string($input['priority']         ?? '');
    $status    = $conn->real_escape_string($input['status']           ?? '');
    $assignTo  = $conn->real_escape_string($input['assignedTo']       ?? '');
    $assignToId= $conn->real_escape_string($input['assignedToId']     ?? '');
    $fr        = $conn->real_escape_string($input['firstResponse']    ?? '');
    $rt        = $conn->real_escape_string($input['resolutionTime']   ?? '');
    $sla       = $conn->real_escape_string($input['slaMet']           ?? '');
    $esc       = $conn->real_escape_string($input['escalated']        ?? '');
    $csat      = $conn->real_escape_string($input['csat']             ?? '');
    $notes     = $conn->real_escape_string($input['notes']            ?? '');
    $custPhone = $conn->real_escape_string($input['customerPhone']    ?? '');
    $custEmail = $conn->real_escape_string($input['customerEmail']    ?? '');
    $custRating= (int)($input['customerRating']     ?? 0);
    $custNote  = $conn->real_escape_string($input['customerRatingNote'] ?? '');

    $ok = $conn->query("UPDATE tasks SET
        ticket_id='$ticketId', date='$dt', time='$tm', channel='$channel',
        customer='$customer', category='$category', description='$desc',
        priority='$priority', status='$status', assigned_to='$assignTo',
        assigned_to_id='$assignToId', first_response='$fr', resolution_time='$rt',
        sla_met='$sla', escalated='$esc', csat='$csat', notes='$notes',
        customer_rating=$custRating, customer_rating_note='$custNote',
        customer_phone='$custPhone', customer_email='$custEmail'
        WHERE id='$id'");

    if (!$ok) jsonError(500, $conn->error);
    echo json_encode(['ok' => true]);
    exit;
}

// ────────────────────────────────────────────────────────────
// DELETE
// ────────────────────────────────────────────────────────────
if ($method === 'DELETE') {
    if (!$id) jsonError(400, 'ID required');
    $conn->query("DELETE FROM tasks WHERE id='$id'");
    echo json_encode(['ok' => true]);
    exit;
}

jsonError(405, 'Method not allowed');
