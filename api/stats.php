<?php
require 'config.php';

$method = $_SERVER['REQUEST_METHOD'];
$date   = $conn->real_escape_string($_GET['date']  ?? '');
$empId  = $conn->real_escape_string($_GET['empId'] ?? '');

// ── GET ─────────────────────────────────────────────────────
if ($method === 'GET') {
    $where = [];
    if ($date)  $where[] = "date='$date'";
    if ($empId) $where[] = "(created_by_id='$empId' OR assigned_to_id='$empId')";
    $whereClause = $where ? 'WHERE ' . implode(' AND ', $where) : '';

    $res = $conn->query("SELECT status, sla_met, csat, pending_delete, channel, priority FROM tasks $whereClause");
    $tasks = [];
    if ($res) while ($r = $res->fetch_assoc()) $tasks[] = $r;

    $total    = count($tasks);
    $resolved = 0; $inProgress = 0; $escalated = 0; $open = 0;
    $slaMet   = 0; $slaBreach  = 0; $csatSum = 0; $csatCount = 0;
    $pendingDelete = 0;
    $phone = 0; $chat = 0; $email = 0; $whatsapp = 0; $social = 0; $walkin = 0;
    $critical = 0; $high = 0; $medium = 0; $low = 0;

    foreach ($tasks as $t) {
        $st = $t['status'] ?? '';
        if ($st === 'Resolved')    $resolved++;
        if ($st === 'In Progress') $inProgress++;
        if ($st === 'Escalated')   $escalated++;
        if ($st === 'Open')        $open++;

        $sla = $t['sla_met'] ?? '';
        if ($sla === 'Yes') $slaMet++;
        if ($sla === 'No')  $slaBreach++;

        $csat = $t['csat'] ?? '';
        if (is_numeric($csat) && $csat > 0) {
            $csatSum += (int)$csat;
            $csatCount++;
        }

        if (!empty($t['pending_delete'])) $pendingDelete++;

        $ch = $t['channel'] ?? '';
        if ($ch === 'Phone')        $phone++;
        elseif ($ch === 'Chat')     $chat++;
        elseif ($ch === 'Email')    $email++;
        elseif ($ch === 'WhatsApp') $whatsapp++;
        elseif ($ch === 'Social Media') $social++;
        elseif ($ch === 'Walk-in')  $walkin++;

        $pri = $t['priority'] ?? '';
        if ($pri === 'Critical') $critical++;
        elseif ($pri === 'High') $high++;
        elseif ($pri === 'Medium') $medium++;
        elseif ($pri === 'Low')  $low++;
    }

    $avgCsat = $csatCount > 0 ? round($csatSum / $csatCount, 1) : 0;

    // Inactive cases count
    $icRes = $conn->query("SELECT COUNT(*) AS cnt FROM inactive_cases");
    $inactiveCases = $icRes ? (int)$icRes->fetch_assoc()['cnt'] : 0;

    // Total employees (non-master)
    $empRes = $conn->query("SELECT COUNT(*) AS cnt FROM employees WHERE role!='master' AND active=1");
    $totalEmployees = $empRes ? (int)$empRes->fetch_assoc()['cnt'] : 0;

    echo json_encode([
        'total'          => $total,
        'resolved'       => $resolved,
        'inProgress'     => $inProgress,
        'escalated'      => $escalated,
        'open'           => $open,
        'slaMet'         => $slaMet,
        'slaBreach'      => $slaBreach,
        'avgCsat'        => $avgCsat,
        'pendingDelete'  => $pendingDelete,
        'inactiveCases'  => $inactiveCases,
        'totalEmployees' => $totalEmployees,
        'phone'          => $phone,
        'chat'           => $chat,
        'email'          => $email,
        'whatsapp'       => $whatsapp,
        'social'         => $social,
        'walkin'         => $walkin,
        'critical'       => $critical,
        'high'           => $high,
        'medium'         => $medium,
        'low'            => $low,
    ]);
    exit;
}

jsonError(405, 'Method not allowed');
