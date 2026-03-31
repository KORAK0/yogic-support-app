-- =====================================================
-- Yogic Software Support Tracker - Database Setup
-- Run this in phpMyAdmin ONCE to set up everything
-- =====================================================

CREATE DATABASE IF NOT EXISTS yogic_support CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE yogic_support;

-- EMPLOYEES
CREATE TABLE IF NOT EXISTS employees (
  id VARCHAR(10) PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  username VARCHAR(50) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role ENUM('master','hr','employee') DEFAULT 'employee',
  dept VARCHAR(100),
  phone VARCHAR(20),
  email VARCHAR(100),
  joined DATE,
  active TINYINT(1) DEFAULT 1,
  photo LONGTEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Default master admin: username=admin, password=Admin@123
INSERT IGNORE INTO employees (id, name, username, password, role, dept, joined, active)
VALUES ('EMP001', 'Admin', 'admin', 'Admin@123', 'master', 'Management', CURDATE(), 1);

-- SESSIONS (login/logout tracking)
CREATE TABLE IF NOT EXISTS sessions (
  id VARCHAR(20) PRIMARY KEY,
  emp_id VARCHAR(10),
  emp_name VARCHAR(100),
  emp_username VARCHAR(50),
  role VARCHAR(20),
  login_time DATETIME DEFAULT CURRENT_TIMESTAMP,
  logout_time DATETIME NULL,
  FOREIGN KEY (emp_id) REFERENCES employees(id) ON DELETE CASCADE
);

-- TASKS
CREATE TABLE IF NOT EXISTS tasks (
  id VARCHAR(20) PRIMARY KEY,
  ticket_id VARCHAR(30),
  date DATE,
  time TIME,
  channel VARCHAR(30),
  customer VARCHAR(100),
  category VARCHAR(100),
  description TEXT,
  priority VARCHAR(20),
  status VARCHAR(30),
  assigned_to VARCHAR(100),
  first_response TIME,
  resolution_time TIME,
  sla_met VARCHAR(10),
  escalated VARCHAR(5),
  csat VARCHAR(2),
  notes TEXT,
  created_by_id VARCHAR(10),
  created_by_name VARCHAR(100),
  pending_delete TINYINT(1) DEFAULT 0,
  delete_requested_by VARCHAR(100),
  delete_requested_at DATETIME NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- INACTIVE CASES
CREATE TABLE IF NOT EXISTS inactive_cases (
  id VARCHAR(20) PRIMARY KEY,
  code VARCHAR(100),
  imei1 VARCHAR(50),
  imei2 VARCHAR(50),
  install_date DATE,
  reason TEXT,
  inactive_by VARCHAR(100),
  inactive_date DATE,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- LEAVES
CREATE TABLE IF NOT EXISTS leaves (
  id VARCHAR(20) PRIMARY KEY,
  emp_id VARCHAR(10),
  emp_name VARCHAR(100),
  from_date DATE,
  to_date DATE,
  days INT,
  leave_type VARCHAR(50),
  reason TEXT,
  status VARCHAR(20) DEFAULT 'Approved',
  added_by VARCHAR(100),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ISSUE GUIDE
CREATE TABLE IF NOT EXISTS issue_guide (
  id VARCHAR(20) PRIMARY KEY,
  category VARCHAR(100),
  sub_category VARCHAR(100),
  resolution_time VARCHAR(50),
  escalation VARCHAR(20),
  response TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- NUMBER POOL
CREATE TABLE IF NOT EXISTS number_pool (
  id VARCHAR(20) PRIMARY KEY,
  number VARCHAR(20),
  label VARCHAR(100),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- NUMBER ASSIGNMENTS (daily)
CREATE TABLE IF NOT EXISTS number_assignments (
  id VARCHAR(20) PRIMARY KEY,
  emp_id VARCHAR(10),
  emp_name VARCHAR(100),
  number_id VARCHAR(20),
  number_val VARCHAR(20),
  label VARCHAR(100),
  date DATE,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY unique_emp_date (emp_id, date)
);

-- FRP ID (single row)
CREATE TABLE IF NOT EXISTS frp_id (
  id INT PRIMARY KEY DEFAULT 1,
  value VARCHAR(100),
  updated_by VARCHAR(100),
  updated_at DATETIME
);
INSERT IGNORE INTO frp_id (id, value, updated_by) VALUES (1, '', '');

-- =====================================================
-- UPDATE: Run these if already set up
-- =====================================================

-- CUSTOMER DATABASE (auto-fill from previous tickets)
CREATE TABLE IF NOT EXISTS customers (
  id VARCHAR(20) PRIMARY KEY,
  name VARCHAR(100),
  phone VARCHAR(20),
  email VARCHAR(100),
  address TEXT,
  rating TINYINT DEFAULT 0,
  rating_note TEXT,
  ticket_count INT DEFAULT 0,
  last_ticket DATE,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_phone (phone),
  INDEX idx_name (name)
);

-- NOTIFICATIONS (task assignments, messages)
CREATE TABLE IF NOT EXISTS notifications (
  id VARCHAR(20) PRIMARY KEY,
  emp_id VARCHAR(10),
  emp_name VARCHAR(100),
  title VARCHAR(200),
  message TEXT,
  type VARCHAR(30) DEFAULT 'info',
  is_read TINYINT(1) DEFAULT 0,
  created_by VARCHAR(100),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- FRP: add separate id and password columns
ALTER TABLE frp_id 
  ADD COLUMN IF NOT EXISTS frp_user VARCHAR(100) DEFAULT '',
  ADD COLUMN IF NOT EXISTS frp_pass VARCHAR(100) DEFAULT '';

-- TASKS: add customer_id, rating, assigned_notification columns  
ALTER TABLE tasks
  ADD COLUMN IF NOT EXISTS customer_id VARCHAR(20) DEFAULT '',
  ADD COLUMN IF NOT EXISTS customer_rating TINYINT DEFAULT 0,
  ADD COLUMN IF NOT EXISTS customer_rating_note TEXT,
  ADD COLUMN IF NOT EXISTS assigned_to_id VARCHAR(10) DEFAULT '',
  ADD COLUMN IF NOT EXISTS first_response_at DATETIME NULL,
  ADD COLUMN IF NOT EXISTS resolved_at DATETIME NULL,
  ADD COLUMN IF NOT EXISTS handle_time_mins INT DEFAULT 0;
