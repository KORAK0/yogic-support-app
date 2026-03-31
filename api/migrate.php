<?php
require 'config.php';

// Run migrations silently – add any missing columns / tables
$migrations = [
    // Add customer_phone and customer_email to tasks
    "ALTER TABLE tasks ADD COLUMN IF NOT EXISTS customer_phone VARCHAR(30) DEFAULT ''",
    "ALTER TABLE tasks ADD COLUMN IF NOT EXISTS customer_email VARCHAR(100) DEFAULT ''",

    // Add task_id column to notifications for linking
    "ALTER TABLE notifications ADD COLUMN IF NOT EXISTS task_id VARCHAR(20) DEFAULT ''",
    "ALTER TABLE notifications ADD COLUMN IF NOT EXISTS link_type VARCHAR(30) DEFAULT ''",

    // Assigned tasks table
    "CREATE TABLE IF NOT EXISTS assigned_tasks (
        id VARCHAR(20) PRIMARY KEY,
        title VARCHAR(200),
        description TEXT,
        priority VARCHAR(20) DEFAULT 'Normal',
        status VARCHAR(30) DEFAULT 'Pending',
        assigned_to_id VARCHAR(10),
        assigned_to_name VARCHAR(100),
        assigned_by VARCHAR(100),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )",

    // Ensure frp_id extra columns exist (may already be there)
    "ALTER TABLE frp_id ADD COLUMN IF NOT EXISTS frp_user VARCHAR(100) DEFAULT ''",
    "ALTER TABLE frp_id ADD COLUMN IF NOT EXISTS frp_pass VARCHAR(100) DEFAULT ''",

    // Ensure tasks extra columns exist
    "ALTER TABLE tasks ADD COLUMN IF NOT EXISTS customer_id VARCHAR(20) DEFAULT ''",
    "ALTER TABLE tasks ADD COLUMN IF NOT EXISTS customer_rating TINYINT DEFAULT 0",
    "ALTER TABLE tasks ADD COLUMN IF NOT EXISTS customer_rating_note TEXT",
    "ALTER TABLE tasks ADD COLUMN IF NOT EXISTS assigned_to_id VARCHAR(10) DEFAULT ''",
    "ALTER TABLE tasks ADD COLUMN IF NOT EXISTS first_response_at DATETIME NULL",
    "ALTER TABLE tasks ADD COLUMN IF NOT EXISTS resolved_at DATETIME NULL",
    "ALTER TABLE tasks ADD COLUMN IF NOT EXISTS handle_time_mins INT DEFAULT 0",
];

$results = [];
foreach ($migrations as $sql) {
    $ok = $conn->query($sql);
    $results[] = $ok ? 'ok' : $conn->error;
}

echo json_encode(['migrations' => $results]);
