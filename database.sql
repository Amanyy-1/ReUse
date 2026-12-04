-- ============================================
-- إنشاء قاعدة البيانات
-- ============================================
CREATE DATABASE IF NOT EXISTS reuse_db
  CHARACTER SET utf8mb4          -- يدعم العربي والإيموجي
  COLLATE utf8mb4_unicode_ci;    -- قواعد المقارنة والترتيب

USE reuse_db;                  

-- ============================================
-- جدول المستخدمين
-- ============================================
CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,     
  name VARCHAR(100) NOT NULL,           
  email VARCHAR(150) NOT NULL UNIQUE,    
  password VARCHAR(255) NOT NULL,        
  phone VARCHAR(20),                    
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP  -- وقت إنشاء الحساب تلقائيًا
);

-- ============================================
-- جدول التصنيفات
-- ============================================
CREATE TABLE categories (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL UNIQUE     
);

-- ============================================
-- جدول المنتجات
-- ============================================
CREATE TABLE products (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,                  -- مين البائع (مربوط بجدول users)
  category_id INT NOT NULL,              -- التصنيف (مربوط بجدول categories)
  title VARCHAR(150) NOT NULL,          
  description TEXT,                      -- الوصف (اختياري)
  price DECIMAL(10,2) NOT NULL,          
  product_condition ENUM('like_new','good','fair','needs_repair')
    NOT NULL DEFAULT 'good',            
  image VARCHAR(255),                    
  status ENUM('available','sold')
    NOT NULL DEFAULT 'available',       
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

  -- الربط بين الجداول
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (category_id) REFERENCES categories(id)
);

-- ============================================
-- تصنيفات جاهزة
-- ============================================
INSERT INTO categories (name) VALUES
  ('ملابس'),
  ('أجهزة إلكترونية'),
  ('كتب'),
  ('أثاث'),
  ('أدوات منزلية'),
  ('ألعاب'),
  ('أخرى');