-- International National Online Voting System
-- Database: election_db

CREATE DATABASE IF NOT EXISTS election_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE election_db;

-- Regions
CREATE TABLE regions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    country_code VARCHAR(5) DEFAULT 'INT',
    name VARCHAR(100) NOT NULL,
    state_province VARCHAR(100),
    city VARCHAR(100),
    latitude DECIMAL(10,8),
    longitude DECIMAL(11,8),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Polling stations
CREATE TABLE polling_stations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    region_id INT,
    name VARCHAR(200) NOT NULL,
    address TEXT,
    latitude DECIMAL(10,8),
    longitude DECIMAL(11,8),
    capacity INT DEFAULT 500,
    is_active TINYINT(1) DEFAULT 1,
    FOREIGN KEY (region_id) REFERENCES regions(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Admin roles
CREATE TABLE admin_roles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    role_name VARCHAR(50) NOT NULL UNIQUE,
    permissions JSON,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Admins
CREATE TABLE admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    role_id INT NOT NULL,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(150) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    full_name VARCHAR(150) NOT NULL,
    region_id INT NULL,
    mfa_enabled TINYINT(1) DEFAULT 0,
    mfa_secret VARCHAR(100),
    is_active TINYINT(1) DEFAULT 1,
    last_login DATETIME,
    last_ip VARCHAR(45),
    failed_attempts INT DEFAULT 0,
    locked_until DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (role_id) REFERENCES admin_roles(id),
    FOREIGN KEY (region_id) REFERENCES regions(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Political parties
CREATE TABLE political_parties (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(200) NOT NULL,
    acronym VARCHAR(20),
    logo_path VARCHAR(255),
    color_hex VARCHAR(7) DEFAULT '#1e40af',
    manifesto TEXT,
    founded_year YEAR,
    website VARCHAR(255),
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Candidates
CREATE TABLE candidates (
    id INT AUTO_INCREMENT PRIMARY KEY,
    party_id INT,
    election_id INT DEFAULT 1,
    full_name VARCHAR(150) NOT NULL,
    photo_path VARCHAR(255),
    biography TEXT,
    vice_name VARCHAR(150),
    vice_bio TEXT,
    campaign_video_url VARCHAR(500),
    debate_highlights TEXT,
    position_title VARCHAR(100) DEFAULT 'President',
    region_id INT NULL,
    vote_count INT DEFAULT 0,
    is_active TINYINT(1) DEFAULT 1,
    sort_order INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (party_id) REFERENCES political_parties(id) ON DELETE SET NULL,
    FOREIGN KEY (region_id) REFERENCES regions(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Election settings
CREATE TABLE election_settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    election_name VARCHAR(255) NOT NULL,
    election_type VARCHAR(50) DEFAULT 'national',
    country_code VARCHAR(5) DEFAULT 'INT',
    start_datetime DATETIME NOT NULL,
    end_datetime DATETIME NOT NULL,
    registration_deadline DATETIME,
    min_voter_age INT DEFAULT 18,
    status ENUM('scheduled','active','paused','completed','suspended') DEFAULT 'scheduled',
    allow_online_voting TINYINT(1) DEFAULT 1,
    require_biometric TINYINT(1) DEFAULT 1,
    require_mfa TINYINT(1) DEFAULT 1,
    results_public TINYINT(1) DEFAULT 0,
    emergency_message TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Voters
CREATE TABLE voters (
    id INT AUTO_INCREMENT PRIMARY KEY,
    voter_uuid VARCHAR(36) NOT NULL UNIQUE,
    full_name VARCHAR(150) NOT NULL,
    national_id VARCHAR(50) NOT NULL UNIQUE,
    passport_number VARCHAR(50),
    voter_card_number VARCHAR(50) UNIQUE,
    date_of_birth DATE NOT NULL,
    gender ENUM('male','female','other','prefer_not_say') NOT NULL,
    nationality VARCHAR(100) NOT NULL,
    region_id INT,
    address TEXT,
    city VARCHAR(100),
    state_province VARCHAR(100),
    phone VARCHAR(20),
    email VARCHAR(150) NOT NULL UNIQUE,
    occupation VARCHAR(100),
    password_hash VARCHAR(255) NOT NULL,
    profile_photo VARCHAR(255),
    national_id_doc VARCHAR(255),
    digital_signature VARCHAR(255),
    email_verified TINYINT(1) DEFAULT 0,
    phone_verified TINYINT(1) DEFAULT 0,
    otp_code VARCHAR(10),
    otp_expires DATETIME,
    registration_status ENUM('pending','approved','rejected','suspended') DEFAULT 'pending',
    biometric_verified TINYINT(1) DEFAULT 0,
    face_verified TINYINT(1) DEFAULT 0,
    fraud_score DECIMAL(5,2) DEFAULT 0,
    fraud_flags JSON,
    has_voted TINYINT(1) DEFAULT 0,
    voted_at DATETIME NULL,
    vote_locked TINYINT(1) DEFAULT 0,
    preferred_language VARCHAR(10) DEFAULT 'en',
    remember_token VARCHAR(100),
    reset_token VARCHAR(100),
    reset_expires DATETIME,
    failed_login_attempts INT DEFAULT 0,
    locked_until DATETIME NULL,
    last_login DATETIME,
    last_ip VARCHAR(45),
    last_device_fingerprint VARCHAR(64),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (region_id) REFERENCES regions(id) ON DELETE SET NULL,
    INDEX idx_registration (registration_status),
    INDEX idx_voted (has_voted)
) ENGINE=InnoDB;

-- Biometric data (simulation)
CREATE TABLE biometric_data (
    id INT AUTO_INCREMENT PRIMARY KEY,
    voter_id INT NOT NULL,
    fingerprint_hash VARCHAR(255),
    face_template_hash VARCHAR(255),
    device_fingerprint VARCHAR(64),
    verification_method ENUM('fingerprint','face','both') DEFAULT 'both',
    verified_at DATETIME,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (voter_id) REFERENCES voters(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Votes
CREATE TABLE votes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    vote_uuid VARCHAR(36) NOT NULL UNIQUE,
    voter_id INT NOT NULL UNIQUE,
    candidate_id INT NOT NULL,
    election_id INT DEFAULT 1,
    encrypted_ballot TEXT NOT NULL,
    transaction_hash VARCHAR(64) NOT NULL,
    previous_hash VARCHAR(64),
    ip_address VARCHAR(45),
    device_fingerprint VARCHAR(64),
    region_id INT,
    receipt_code VARCHAR(32) NOT NULL UNIQUE,
    cast_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    verified TINYINT(1) DEFAULT 1,
    FOREIGN KEY (voter_id) REFERENCES voters(id),
    FOREIGN KEY (candidate_id) REFERENCES candidates(id),
    FOREIGN KEY (region_id) REFERENCES regions(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Election results cache
CREATE TABLE election_results (
    id INT AUTO_INCREMENT PRIMARY KEY,
    election_id INT DEFAULT 1,
    candidate_id INT NOT NULL,
    region_id INT NULL,
    vote_count INT DEFAULT 0,
    percentage DECIMAL(6,3) DEFAULT 0,
    last_updated TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (candidate_id) REFERENCES candidates(id) ON DELETE CASCADE,
    UNIQUE KEY unique_result (election_id, candidate_id, region_id)
) ENGINE=InnoDB;

-- Voter sessions
CREATE TABLE voter_sessions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    voter_id INT,
    admin_id INT NULL,
    session_token VARCHAR(128) NOT NULL,
    ip_address VARCHAR(45),
    user_agent TEXT,
    device_fingerprint VARCHAR(64),
    geo_country VARCHAR(100),
    geo_city VARCHAR(100),
    is_suspicious TINYINT(1) DEFAULT 0,
    expires_at DATETIME NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (voter_id) REFERENCES voters(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Audit logs
CREATE TABLE audit_logs (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    user_type ENUM('voter','admin','system','observer') DEFAULT 'system',
    user_id INT,
    action VARCHAR(100) NOT NULL,
    entity_type VARCHAR(50),
    entity_id INT,
    details JSON,
    ip_address VARCHAR(45),
    user_agent TEXT,
    severity ENUM('info','warning','critical') DEFAULT 'info',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_action (action),
    INDEX idx_created (created_at)
) ENGINE=InnoDB;

-- Security logs
CREATE TABLE security_logs (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    event_type VARCHAR(50) NOT NULL,
    ip_address VARCHAR(45),
    user_id INT,
    user_type VARCHAR(20),
    details JSON,
    blocked TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_event (event_type),
    INDEX idx_ip (ip_address)
) ENGINE=InnoDB;

-- Notifications
CREATE TABLE notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_type ENUM('voter','admin','all') DEFAULT 'voter',
    user_id INT NULL,
    title VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    type ENUM('info','success','warning','alert') DEFAULT 'info',
    is_read TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Announcements
CREATE TABLE announcements (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    content TEXT NOT NULL,
    priority ENUM('normal','high','emergency') DEFAULT 'normal',
    language VARCHAR(10) DEFAULT 'en',
    is_active TINYINT(1) DEFAULT 1,
    published_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    expires_at DATETIME NULL,
    created_by INT,
    FOREIGN KEY (created_by) REFERENCES admins(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Observer accounts
CREATE TABLE observer_accounts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    organization VARCHAR(200) NOT NULL,
    country VARCHAR(100),
    contact_name VARCHAR(150),
    email VARCHAR(150) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    access_level ENUM('read_only','full_observer') DEFAULT 'read_only',
    is_active TINYINT(1) DEFAULT 1,
    last_login DATETIME,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- News / CMS content
CREATE TABLE cms_content (
    id INT AUTO_INCREMENT PRIMARY KEY,
    slug VARCHAR(100) UNIQUE,
    title VARCHAR(255),
    body TEXT,
    category VARCHAR(50),
    language VARCHAR(10) DEFAULT 'en',
    is_published TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Rate limiting
CREATE TABLE rate_limits (
    id INT AUTO_INCREMENT PRIMARY KEY,
    identifier VARCHAR(100) NOT NULL,
    action_type VARCHAR(50) NOT NULL,
    attempt_count INT DEFAULT 1,
    window_start DATETIME NOT NULL,
    UNIQUE KEY unique_rate (identifier, action_type)
) ENGINE=InnoDB;

-- Blocked IPs
CREATE TABLE blocked_ips (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ip_address VARCHAR(45) NOT NULL UNIQUE,
    reason TEXT,
    blocked_until DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Login activity
CREATE TABLE login_activity (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    user_type ENUM('voter','admin') NOT NULL,
    user_id INT NOT NULL,
    ip_address VARCHAR(45),
    device_fingerprint VARCHAR(64),
    geo_location VARCHAR(200),
    status ENUM('success','failed','blocked','suspicious') DEFAULT 'success',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Seed data
INSERT INTO admin_roles (role_name, permissions, description) VALUES
('super_admin', '["all"]', 'Full system access'),
('election_commissioner', '["elections","candidates","voters","results","announcements"]', 'Election management'),
('regional_admin', '["voters","results","announcements"]', 'Regional administration'),
('moderator', '["voters","announcements"]', 'Content moderation'),
('security_officer', '["security","audit","monitoring"]', 'Cybersecurity monitoring');

INSERT INTO admins (role_id, username, email, password_hash, full_name) VALUES
(1, 'superadmin', 'admin@election.gov', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'System Administrator');

INSERT INTO regions (country_code, name, state_province, city, latitude, longitude) VALUES
('INT', 'National Capital', 'Central District', 'Capital City', 1.2864, 36.8172),
('INT', 'Northern Region', 'North State', 'North City', 4.0500, 38.5000),
('INT', 'Southern Region', 'South State', 'South City', -2.5000, 36.5000),
('INT', 'Eastern Region', 'East State', 'East City', 0.5000, 40.2000),
('INT', 'Western Region', 'West State', 'West City', 0.2000, 34.1000);

INSERT INTO political_parties (name, acronym, color_hex, manifesto) VALUES
('Unity Democratic Party', 'UDP', '#1e40af', 'Building a united nation through democratic reforms and economic growth.'),
('Progressive Alliance', 'PA', '#059669', 'Innovation, sustainability, and inclusive development for all citizens.'),
('National Reform Movement', 'NRM', '#dc2626', 'Security, tradition, and constitutional reform for national sovereignty.'),
('Green Future Coalition', 'GFC', '#16a34a', 'Environmental protection and renewable energy transition.');

INSERT INTO election_settings (election_name, election_type, start_datetime, end_datetime, registration_deadline, status, results_public) VALUES
('2026 International National General Election', 'national', '2026-05-29 08:00:00', '2026-06-15 20:00:00', '2026-05-28 23:59:59', 'active', 1);

INSERT INTO candidates (party_id, full_name, biography, vice_name, vice_bio, position_title, sort_order) VALUES
(1, 'Dr. Elena Vasquez', 'Former Minister of Foreign Affairs with 20 years of public service. Champion of international cooperation.', 'James Okonkwo', 'Economist and former central bank deputy governor.', 'President', 1),
(2, 'Marcus Chen', 'Tech entrepreneur turned policy maker. Advocate for digital transformation and education reform.', 'Sarah Mitchell', 'Human rights lawyer and UN advisor.', 'President', 2),
(3, 'General Ahmed Hassan', 'Retired military leader focused on national security and infrastructure.', 'Maria Santos', 'Former regional governor with agricultural expertise.', 'President', 3),
(4, 'Dr. Amara Okafor', 'Climate scientist and Nobel nominee. Leading voice in environmental policy.', 'David Park', 'Renewable energy pioneer and engineer.', 'President', 4);

INSERT INTO polling_stations (region_id, name, address, latitude, longitude) VALUES
(1, 'Capital Central Hall', '100 Government Plaza, Capital City', 1.2920, 36.8220),
(1, 'Capital West Voting Center', '22 Unity Road, Capital City', 1.2780, 36.7950),
(2, 'North Community Center', '45 Northern Ave, North City', 4.0550, 38.5100),
(2, 'North District Hall', '12 Highland St, North City', 4.0380, 38.4850),
(3, 'South Civic Auditorium', '78 Southern Blvd, South City', -2.4950, 36.5100),
(3, 'South Bay Station', '5 Harbor Way, South City', -2.5200, 36.4800),
(4, 'East Regional Center', '90 Sunrise Blvd, East City', 0.5100, 40.2150),
(5, 'West Parliament Hall', '3 Liberty Square, West City', 0.1950, 34.1150);

INSERT INTO announcements (title, content, priority, language) VALUES
('Election Day Information', 'Online voting is now open for registered and approved voters. Please verify your identity before casting your ballot.', 'high', 'en'),
('Security Advisory', 'Beware of phishing attempts. Official communications only come from @election.gov domains.', 'normal', 'en');

INSERT INTO cms_content (slug, title, body, category) VALUES
('election-news-1', 'Record Voter Registration Achieved', 'Over 2 million citizens have registered for the 2026 national election, setting a new participation record.', 'news'),
('election-news-2', 'International Observers Arrive', 'Election monitoring teams from 45 countries have been accredited to observe the voting process.', 'news');

INSERT INTO observer_accounts (organization, country, contact_name, email, password_hash) VALUES
('International Election Monitor', 'Switzerland', 'Hans Mueller', 'observer@election-monitor.org', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');

-- Default password for seeded accounts: password
