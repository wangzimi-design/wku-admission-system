-- =====================================================================
-- Migration: add Announcements table
-- Run this if you already imported wku_admission.sql earlier.
-- =====================================================================
USE wku_admission;

CREATE TABLE IF NOT EXISTS Announcements (
    announcement_id INT AUTO_INCREMENT PRIMARY KEY,
    title           VARCHAR(200) NOT NULL,
    content         TEXT NOT NULL,
    audience        ENUM('ALL','STUDENT','OFFICER') DEFAULT 'ALL',
    published_at    DATETIME DEFAULT CURRENT_TIMESTAMP,
    is_active       BOOLEAN DEFAULT TRUE
) ENGINE=InnoDB;

INSERT INTO Announcements (title, content, audience) VALUES
('Fall 2026 Application Now Open',
 'Applications for Fall 2026 intake are now open. The deadline for undergraduate programs is August 15, 2026.',
 'STUDENT'),
('Document Verification Guidelines Updated',
 'Please ensure all uploaded transcripts are official and bear the institution seal. Self-prepared documents will be rejected.',
 'STUDENT'),
('Review SLA Reminder',
 'All officers are reminded to clear pending reviews within 5 business days of submission.',
 'OFFICER'),
('Welcome to the New WKU Admission Portal',
 'Our new online admission system is live. We hope you enjoy the streamlined experience.',
 'ALL');
