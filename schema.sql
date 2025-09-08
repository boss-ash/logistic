-- MySQL schema + seed data for the PHP Logistics Dashboard
-- Import this file in phpMyAdmin (or mysql CLI) before opening index.php

CREATE DATABASE IF NOT EXISTS logistics_db
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
USE logistics_db;

-- Weekly orders
DROP TABLE IF EXISTS orders_weekly;
CREATE TABLE orders_weekly (
  id INT AUTO_INCREMENT PRIMARY KEY,
  day_of_week TINYINT NOT NULL, -- 1=Mon .. 7=Sun
  day_label VARCHAR(10) NOT NULL,
  order_count INT NOT NULL
);
INSERT INTO orders_weekly (day_of_week, day_label, order_count) VALUES
(1,'Mon',15),(2,'Tue',20),(3,'Wed',18),(4,'Thu',25),(5,'Fri',30),(6,'Sat',22),(7,'Sun',28);

-- Warehouses
DROP TABLE IF EXISTS warehouses;
CREATE TABLE warehouses (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  capacity_used_percent INT NOT NULL
);
INSERT INTO warehouses (name, capacity_used_percent) VALUES
('Warehouse A',80),('Warehouse B',55),('Warehouse C',70);

-- Packages overview (counts should sum to Total Packages below)
DROP TABLE IF EXISTS packages;
CREATE TABLE packages (
  id INT AUTO_INCREMENT PRIMARY KEY,
  status ENUM('Delivered','Pending','In Transit') NOT NULL,
  count INT NOT NULL
);
-- Make Delivered 65%, Pending 20%, In Transit 15% of 41,180 total
INSERT INTO packages (status, count) VALUES
('Delivered', 26767),
('Pending',   8236),
('In Transit',6177);

-- Shipments
DROP TABLE IF EXISTS shipments;
CREATE TABLE shipments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(20) NOT NULL,
  route_from VARCHAR(100) NOT NULL,
  route_to VARCHAR(100) NOT NULL,
  status ENUM('In Transit','Delivered','Pending') NOT NULL,
  eta_text VARCHAR(100) NOT NULL,
  active TINYINT(1) NOT NULL DEFAULT 1
);
INSERT INTO shipments (code, route_from, route_to, status, eta_text, active) VALUES
('SHP-001234','Manila','Cebu',        'In Transit','ETA: 2 hours',1),
('SHP-001235','Quezon City','Davao',  'Delivered', 'Completed',   1),
('SHP-001236','Makati','Iloilo',      'Pending',   'Scheduled',   1);

-- Warehouse headline stats
DROP TABLE IF EXISTS warehouse_stats;
CREATE TABLE warehouse_stats (
  id INT PRIMARY KEY,
  capacity_used_overall INT NOT NULL,
  items_in_stock INT NOT NULL,
  order_accuracy DECIMAL(5,2) NOT NULL
);
INSERT INTO warehouse_stats (id, capacity_used_overall, items_in_stock, order_accuracy) VALUES
(1,85,1247,98.5);

-- Procurement activities
DROP TABLE IF EXISTS procurement_activities;
CREATE TABLE procurement_activities (
  id INT AUTO_INCREMENT PRIMARY KEY,
  icon VARCHAR(10) NOT NULL,
  title VARCHAR(200) NOT NULL,
  subtitle VARCHAR(200) NOT NULL,
  time_ago VARCHAR(50) NOT NULL
);
INSERT INTO procurement_activities (icon, title, subtitle, time_ago) VALUES
('✅','PO-2024-0156 Approved','Office supplies - ₱2,450','2 hours ago'),
('📧','Quote Request Sent','IT Equipment - 3 suppliers','1 day ago'),
('🔄','Contract Renewal Due','Cleaning Services Contract','3 days ago');

-- Asset categories
DROP TABLE IF EXISTS asset_categories;
CREATE TABLE asset_categories (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  count INT NOT NULL,
  value_text VARCHAR(50) NOT NULL
);
INSERT INTO asset_categories (name, count, value_text) VALUES
('IT Equipment',245,'₱2.1M'),
('Office Furniture',156,'₱850K'),
('Vehicles',12,'₱5.2M'),
('Machinery',89,'₱12.5M');

-- Document stats
DROP TABLE IF EXISTS document_stats;
CREATE TABLE document_stats (
  id INT PRIMARY KEY,
  total_docs INT NOT NULL,
  added_this_month INT NOT NULL,
  storage_used_text VARCHAR(50) NOT NULL
);
INSERT INTO document_stats (id, total_docs, added_this_month, storage_used_text) VALUES
(1,3456,145,'2.3GB');

-- Recently accessed documents
DROP TABLE IF EXISTS documents_recent;
CREATE TABLE documents_recent (
  id INT AUTO_INCREMENT PRIMARY KEY,
  icon VARCHAR(10) NOT NULL,
  name VARCHAR(200) NOT NULL,
  modified_text VARCHAR(100) NOT NULL,
  size_text VARCHAR(50) NOT NULL
);
INSERT INTO documents_recent (icon, name, modified_text, size_text) VALUES
('📄','Q4 Financial Report.pdf','2 hours ago','2.4MB'),
('📊','Inventory Analysis.xlsx','yesterday','856KB'),
('📝','Policy Update Draft.docx','3 days ago','124KB');
