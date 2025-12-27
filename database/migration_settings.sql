-- Migration for Site Settings

CREATE TABLE IF NOT EXISTS site_settings (
    setting_key VARCHAR(100) PRIMARY KEY,
    setting_value TEXT,
    setting_label VARCHAR(255) NOT NULL,
    setting_group VARCHAR(50) DEFAULT 'general',
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Initial Settings
INSERT INTO site_settings (setting_key, setting_value, setting_label, setting_group) VALUES 
('site_name', 'Global Learning Platform', 'Site Name', 'general'),
('site_description', 'Empowering learners worldwide with quality education from expert instructors.', 'Site Description', 'general'),
('maintenance_mode', '0', 'Maintenance Mode', 'general'),
('contact_email', 'support@learningplatform.com', 'Contact Email', 'contact'),
('social_facebook', '#', 'Facebook URL', 'social'),
('social_twitter', '#', 'Twitter URL', 'social'),
('social_linkedin', '#', 'LinkedIn URL', 'social'),
('social_instagram', '#', 'Instagram URL', 'social');
