-- Database: expertedu_cms

-- Drop database if exists and create a new one
DROP DATABASE IF EXISTS expertedu_cms;
CREATE DATABASE expertedu_cms CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE expertedu_cms;

-- Table: admins
CREATE TABLE admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    last_login DATETIME DEFAULT NULL,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table: content_sections
CREATE TABLE content_sections (
    id INT AUTO_INCREMENT PRIMARY KEY,
    section_key VARCHAR(100) NOT NULL UNIQUE,
    section_name VARCHAR(100) NOT NULL,
    content_text LONGTEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    updated_by INT,
    FOREIGN KEY (updated_by) REFERENCES admins(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table: images
CREATE TABLE images (
    id INT AUTO_INCREMENT PRIMARY KEY,
    location_key VARCHAR(100) NOT NULL,
    file_name VARCHAR(255) NOT NULL,
    file_path VARCHAR(512) NOT NULL,
    file_size INT NOT NULL,
    file_type VARCHAR(50) NOT NULL,
    alt_text VARCHAR(255) DEFAULT '',
    uploaded_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (uploaded_by) REFERENCES admins(id) ON DELETE SET NULL,
    INDEX (location_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table: content_history
CREATE TABLE content_history (
    id INT AUTO_INCREMENT PRIMARY KEY,
    section_id INT NOT NULL,
    content_text LONGTEXT,
    changed_by INT,
    changed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (section_id) REFERENCES content_sections(id) ON DELETE CASCADE,
    FOREIGN KEY (changed_by) REFERENCES admins(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table: activity_logs
CREATE TABLE activity_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    admin_id INT,
    action_type VARCHAR(50) NOT NULL,
    entity_type VARCHAR(50) NOT NULL,
    entity_id INT,
    description TEXT,
    ip_address VARCHAR(45),
    user_agent TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (admin_id) REFERENCES admins(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table: settings
CREATE TABLE settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(100) NOT NULL UNIQUE,
    setting_value TEXT,
    setting_group VARCHAR(50) DEFAULT 'general',
    is_public BOOLEAN DEFAULT FALSE,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    updated_by INT,
    FOREIGN KEY (updated_by) REFERENCES admins(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Insert default admin user (password: admin123 - change this after first login)
-- Default password hash is for 'admin123'
INSERT INTO admins (username, password_hash, full_name, email) VALUES 
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Administrator', 'admin@expertedu.com');

-- Insert initial content sections
INSERT INTO content_sections (section_key, section_name, content_text) VALUES
('home_hero_title', 'Home Hero Title', 'Welcome to Expert Educational Consultancy'),
('home_hero_subtitle', 'Home Hero Subtitle', 'AI-Powered, Data-Driven Medical Admission Guidance Since 1995'),
('about_intro', 'About Introduction', 'About our company and mission statement...'),
('services_intro', 'Services Introduction', 'Overview of our services...'),
('contact_info', 'Contact Information', 'Address, phone, email, and other contact details...');

-- Insert initial settings
INSERT INTO settings (setting_key, setting_value, setting_group, is_public) VALUES
('site_title', 'Expert Educational Consultancy', 'general', TRUE),
('site_description', 'AI-Powered, Data-Driven Medical Admission Consultancy Since 1995', 'general', TRUE),
('contact_email', 'info@expertedu.com', 'contact', TRUE),
('contact_phone', '+91 XXXXXXXXXX', 'contact', TRUE),
('contact_address', '123 Education Street, New Delhi, India', 'contact', TRUE);
