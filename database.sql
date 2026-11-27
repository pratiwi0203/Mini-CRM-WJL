CREATE DATABASE IF NOT EXISTS mini_crm_wjl CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE mini_crm_wjl;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS followups;
DROP TABLE IF EXISTS leads;
DROP TABLE IF EXISTS contacts;
DROP TABLE IF EXISTS users;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(120) NULL,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('Admin','Sales') NOT NULL DEFAULT 'Sales',
    phone VARCHAR(30) NULL,
    account_status ENUM('Aktif','Nonaktif') NOT NULL DEFAULT 'Aktif',
    last_login DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE contacts (
    contact_id INT AUTO_INCREMENT PRIMARY KEY,
    contact_code VARCHAR(30) NOT NULL UNIQUE,
    contact_type ENUM('Individual','Company') NOT NULL DEFAULT 'Company',
    company_name VARCHAR(150) NOT NULL,
    contact_person VARCHAR(100) NULL,
    job_title VARCHAR(80) NULL,
    email VARCHAR(120) NULL,
    phone VARCHAR(30) NULL,
    whatsapp VARCHAR(30) NULL,
    address TEXT NULL,
    city VARCHAR(80) NULL,
    province VARCHAR(80) NULL,
    postal_code VARCHAR(20) NULL,
    country VARCHAR(80) DEFAULT 'Indonesia',
    website VARCHAR(150) NULL,
    industry VARCHAR(80) DEFAULT 'Packaging',
    source VARCHAR(80) NULL,
    lifecycle_status ENUM('Prospect','Customer') NOT NULL DEFAULT 'Prospect',
    assigned_sales_id INT NULL,
    notes TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (assigned_sales_id) REFERENCES users(user_id) ON DELETE SET NULL
);

CREATE TABLE leads (
    lead_id INT AUTO_INCREMENT PRIMARY KEY,
    lead_code VARCHAR(30) NOT NULL UNIQUE,
    contact_id INT NOT NULL,
    lead_title VARCHAR(150) NOT NULL,
    product_or_service VARCHAR(120) NULL,
    requirement TEXT NULL,
    lead_source VARCHAR(80) NULL,
    estimated_value DECIMAL(15,2) DEFAULT 0,
    priority ENUM('Low','Medium','High') NOT NULL DEFAULT 'Medium',
    pipeline_status ENUM('New','Contacted','Qualified','Won','Lost') NOT NULL DEFAULT 'New',
    assigned_sales_id INT NULL,
    expected_close_date DATE NULL,
    lost_reason TEXT NULL,
    closed_at DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (contact_id) REFERENCES contacts(contact_id) ON DELETE CASCADE,
    FOREIGN KEY (assigned_sales_id) REFERENCES users(user_id) ON DELETE SET NULL
);

CREATE TABLE followups (
    followup_id INT AUTO_INCREMENT PRIMARY KEY,
    lead_id INT NOT NULL,
    activity_datetime DATETIME NOT NULL,
    channel ENUM('Phone','WhatsApp','Email','Meeting') NOT NULL DEFAULT 'Phone',
    activity_summary TEXT NOT NULL,
    followup_result TEXT NULL,
    next_action TEXT NULL,
    next_followup_at DATETIME NULL,
    created_by INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (lead_id) REFERENCES leads(lead_id) ON DELETE CASCADE,
    FOREIGN KEY (created_by) REFERENCES users(user_id) ON DELETE SET NULL
);

INSERT INTO users (full_name, username, email, password_hash, role, phone, account_status)
VALUES ('Administrator WJL', 'admin', 'admin@wjlpackaging.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Admin', '081234567890', 'Aktif');