-- =====================================================================
-- WKU International Online Admission Management System
-- Database Schema Script (MySQL 8.0+)
-- Course: CPS3962 - Software Engineering
-- =====================================================================

DROP DATABASE IF EXISTS wku_admission;
CREATE DATABASE wku_admission
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;
USE wku_admission;

-- =====================================================================
-- 1. USERS  (students, admission officers, administrators)
-- =====================================================================
CREATE TABLE Users (
    user_id        INT AUTO_INCREMENT PRIMARY KEY,
    name           VARCHAR(120) NOT NULL,
    email          VARCHAR(120) NOT NULL UNIQUE,
    password_hash  VARCHAR(255) NOT NULL,
    role           ENUM('STUDENT','OFFICER','ADMIN') NOT NULL,
    phone          VARCHAR(30),
    nationality    VARCHAR(80),
    date_of_birth  DATE,
    is_active      BOOLEAN DEFAULT TRUE,
    created_at     DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at     DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_users_role  (role),
    INDEX idx_users_email (email)
) ENGINE=InnoDB;

-- =====================================================================
-- 2. PROGRAMS  (academic programs offered)
-- =====================================================================
CREATE TABLE Programs (
    program_id     INT AUTO_INCREMENT PRIMARY KEY,
    program_name   VARCHAR(150) NOT NULL,
    program_level  ENUM('UNDERGRADUATE','GRADUATE') NOT NULL,
    department     VARCHAR(120),
    duration_years DECIMAL(3,1),
    tuition_usd    DECIMAL(10,2),
    deadline       DATE,
    description    TEXT,
    is_active      BOOLEAN DEFAULT TRUE
) ENGINE=InnoDB;

-- =====================================================================
-- 3. APPLICATIONS
-- =====================================================================
CREATE TABLE Applications (
    application_id  INT AUTO_INCREMENT PRIMARY KEY,
    user_id         INT NOT NULL,
    program_id      INT NOT NULL,
    status          ENUM(
                       'DRAFT','SUBMITTED','UNDER_REVIEW',
                       'DOCUMENTS_REQUIRED','APPROVED','REJECTED','ENROLLED'
                    ) DEFAULT 'DRAFT',
    submission_date DATETIME,
    decision_date   DATETIME,
    personal_stmt   TEXT,
    gpa             DECIMAL(3,2),
    english_score   VARCHAR(40),
    created_at      DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_app_user    FOREIGN KEY (user_id)    REFERENCES Users(user_id)    ON DELETE CASCADE,
    CONSTRAINT fk_app_program FOREIGN KEY (program_id) REFERENCES Programs(program_id),
    INDEX idx_app_status (status)
) ENGINE=InnoDB;

-- =====================================================================
-- 4. DOCUMENTS  (passport, transcripts, English certificates, etc.)
-- =====================================================================
CREATE TABLE Documents (
    document_id    INT AUTO_INCREMENT PRIMARY KEY,
    application_id INT NOT NULL,
    file_name      VARCHAR(255) NOT NULL,
    file_path      VARCHAR(500) NOT NULL,
    type           ENUM(
                      'PASSPORT','TRANSCRIPT','ENGLISH_CERT',
                      'RECOMMENDATION','PERSONAL_STMT','FINANCIAL','OTHER'
                   ) NOT NULL,
    status         ENUM('PENDING','VERIFIED','REJECTED') DEFAULT 'PENDING',
    rejection_note VARCHAR(500),
    uploaded_at    DATETIME DEFAULT CURRENT_TIMESTAMP,
    verified_at    DATETIME,
    CONSTRAINT fk_doc_app FOREIGN KEY (application_id) REFERENCES Applications(application_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =====================================================================
-- 5. REVIEWS  (officer remarks on applications)
-- =====================================================================
CREATE TABLE Reviews (
    review_id      INT AUTO_INCREMENT PRIMARY KEY,
    application_id INT NOT NULL,
    officer_id     INT NOT NULL,
    decision       ENUM('PENDING','APPROVE','REJECT','REQUEST_DOCS') DEFAULT 'PENDING',
    remarks        TEXT,
    reviewed_at    DATETIME DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_rev_app     FOREIGN KEY (application_id) REFERENCES Applications(application_id) ON DELETE CASCADE,
    CONSTRAINT fk_rev_officer FOREIGN KEY (officer_id)     REFERENCES Users(user_id)
) ENGINE=InnoDB;

-- =====================================================================
-- 6. NOTIFICATIONS
-- =====================================================================
CREATE TABLE Notifications (
    notification_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id         INT NOT NULL,
    title           VARCHAR(150) NOT NULL,
    message         TEXT NOT NULL,
    is_read         BOOLEAN DEFAULT FALSE,
    sent_at         DATETIME DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_notif_user FOREIGN KEY (user_id) REFERENCES Users(user_id) ON DELETE CASCADE,
    INDEX idx_notif_user_read (user_id, is_read)
) ENGINE=InnoDB;

-- =====================================================================
-- 7. PAYMENTS  (application fees)
-- =====================================================================
CREATE TABLE Payments (
    payment_id     INT AUTO_INCREMENT PRIMARY KEY,
    application_id INT NOT NULL,
    amount         DECIMAL(10,2) NOT NULL,
    currency       VARCHAR(10) DEFAULT 'USD',
    method         ENUM('CREDIT_CARD','BANK_TRANSFER','ALIPAY','WECHAT') NOT NULL,
    status         ENUM('PENDING','PAID','FAILED','REFUNDED') DEFAULT 'PENDING',
    transaction_id VARCHAR(120),
    paid_at        DATETIME,
    CONSTRAINT fk_pay_app FOREIGN KEY (application_id) REFERENCES Applications(application_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =====================================================================
-- 8. OFFER_LETTERS
-- =====================================================================
CREATE TABLE OfferLetters (
    offer_id       INT AUTO_INCREMENT PRIMARY KEY,
    application_id INT NOT NULL UNIQUE,
    file_path      VARCHAR(500) NOT NULL,
    issued_at      DATETIME DEFAULT CURRENT_TIMESTAMP,
    accepted       BOOLEAN DEFAULT FALSE,
    accepted_at    DATETIME,
    CONSTRAINT fk_offer_app FOREIGN KEY (application_id) REFERENCES Applications(application_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =====================================================================
-- 9. ANNOUNCEMENTS (admin-broadcast notices shown on dashboards)
-- =====================================================================
CREATE TABLE Announcements (
    announcement_id INT AUTO_INCREMENT PRIMARY KEY,
    title           VARCHAR(200) NOT NULL,
    content         TEXT NOT NULL,
    audience        ENUM('ALL','STUDENT','OFFICER') DEFAULT 'ALL',
    published_at    DATETIME DEFAULT CURRENT_TIMESTAMP,
    is_active       BOOLEAN DEFAULT TRUE
) ENGINE=InnoDB;

-- =====================================================================
-- SEED DATA
-- =====================================================================
INSERT INTO Users (name, email, password_hash, role, nationality) VALUES
('Alice Chen',     'alice@stu.wku.edu.cn',  'hash_demo_1', 'STUDENT', 'China'),
('Mohammed Ali',   'mohammed@stu.wku.edu.cn','hash_demo_2', 'STUDENT', 'UAE'),
('Maria Garcia',   'maria@stu.wku.edu.cn',   'hash_demo_3', 'STUDENT', 'Spain'),
('Dr. James Wong', 'jwong@wku.edu.cn',       'hash_demo_4', 'OFFICER', 'China'),
('Linda Park',     'lpark@wku.edu.cn',       'hash_demo_5', 'OFFICER', 'Korea'),
('Admin Root',     'admin@wku.edu.cn',       'hash_demo_6', 'ADMIN',   'China');

INSERT INTO Programs (program_name, program_level, department, duration_years, tuition_usd, deadline, description) VALUES
('B.S. Computer Science',         'UNDERGRADUATE','Computer Science',4.0, 14000, '2026-08-15','Four-year program with focus on AI and software engineering.'),
('B.B.A. International Business', 'UNDERGRADUATE','Business',        4.0, 14000, '2026-08-15','Global business management curriculum.'),
('M.S. Data Science',             'GRADUATE',     'Computer Science',2.0, 18000, '2026-07-01','Graduate program in data science and analytics.'),
('B.A. English',                  'UNDERGRADUATE','Humanities',      4.0, 13500, '2026-08-15','English language and literature program.');

INSERT INTO Applications (user_id, program_id, status, submission_date, gpa, english_score, personal_stmt) VALUES
(1, 1, 'UNDER_REVIEW',       '2026-03-12 10:21:00', 3.85, 'IELTS 7.0', 'I am passionate about AI...'),
(2, 2, 'DOCUMENTS_REQUIRED', '2026-03-15 14:05:00', 3.60, 'TOEFL 95',  'I want to study international business...'),
(3, 4, 'APPROVED',           '2026-02-20 09:30:00', 3.92, 'IELTS 7.5', 'Literature has always inspired me...');

INSERT INTO Documents (application_id, file_name, file_path, type, status) VALUES
(1, 'alice_passport.pdf',   '/uploads/1/passport.pdf',   'PASSPORT',    'VERIFIED'),
(1, 'alice_transcript.pdf', '/uploads/1/transcript.pdf', 'TRANSCRIPT',  'VERIFIED'),
(1, 'alice_ielts.pdf',      '/uploads/1/ielts.pdf',      'ENGLISH_CERT','PENDING'),
(2, 'mohammed_passport.pdf','/uploads/2/passport.pdf',   'PASSPORT',    'VERIFIED'),
(2, 'mohammed_toefl.pdf',   '/uploads/2/toefl.pdf',      'ENGLISH_CERT','REJECTED'),
(3, 'maria_passport.pdf',   '/uploads/3/passport.pdf',   'PASSPORT',    'VERIFIED'),
(3, 'maria_transcript.pdf', '/uploads/3/transcript.pdf', 'TRANSCRIPT',  'VERIFIED'),
(3, 'maria_ielts.pdf',      '/uploads/3/ielts.pdf',      'ENGLISH_CERT','VERIFIED');

INSERT INTO Reviews (application_id, officer_id, decision, remarks) VALUES
(1, 4, 'PENDING',      'Waiting for English certificate verification.'),
(2, 5, 'REQUEST_DOCS', 'TOEFL certificate not legible. Please re-upload.'),
(3, 4, 'APPROVE',      'Excellent profile. Offer letter issued.');

INSERT INTO Notifications (user_id, title, message) VALUES
(1, 'Application Update',  'Your application is under review.'),
(2, 'Document Required',   'Please re-upload your TOEFL certificate.'),
(3, 'Congratulations!',    'Your application has been approved. Offer letter attached.');

INSERT INTO Payments (application_id, amount, method, status, transaction_id, paid_at) VALUES
(1, 100.00, 'ALIPAY',       'PAID', 'TXN-20260312-001', '2026-03-12 10:30:00'),
(2, 100.00, 'CREDIT_CARD',  'PAID', 'TXN-20260315-002', '2026-03-15 14:20:00'),
(3, 100.00, 'BANK_TRANSFER','PAID', 'TXN-20260220-003', '2026-02-20 09:45:00');

INSERT INTO OfferLetters (application_id, file_path, accepted, accepted_at) VALUES
(3, '/offers/3/offer_letter.pdf', TRUE, '2026-03-01 12:00:00');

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

-- =====================================================================
-- ANALYTICAL VIEWS
-- =====================================================================
CREATE OR REPLACE VIEW v_application_summary AS
SELECT a.application_id,
       u.name        AS student_name,
       u.nationality,
       p.program_name,
       a.status,
       a.submission_date,
       a.gpa,
       a.english_score
FROM Applications a
JOIN Users    u ON a.user_id    = u.user_id
JOIN Programs p ON a.program_id = p.program_id;

CREATE OR REPLACE VIEW v_admission_stats AS
SELECT p.program_name,
       COUNT(a.application_id)                                    AS total_apps,
       SUM(a.status = 'APPROVED')                                 AS approved,
       SUM(a.status = 'REJECTED')                                 AS rejected,
       SUM(a.status IN ('SUBMITTED','UNDER_REVIEW'))              AS pending
FROM Programs p
LEFT JOIN Applications a ON a.program_id = p.program_id
GROUP BY p.program_name;

-- End of script
