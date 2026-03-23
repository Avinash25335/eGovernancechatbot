-- E-Governance Chatbot Database Schema

CREATE DATABASE IF NOT EXISTS egov_chatbot;
USE egov_chatbot;

-- Users table
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    mobile VARCHAR(15) NOT NULL,
    is_verified TINYINT(1) DEFAULT 0,
    verification_token VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Services table
CREATE TABLE IF NOT EXISTS services (
    id INT AUTO_INCREMENT PRIMARY KEY,
    service_name VARCHAR(100) NOT NULL,
    description TEXT NOT NULL,
    keywords TEXT NOT NULL, -- Comma-separated keywords for matching
    category VARCHAR(50) DEFAULT 'General'
);

-- Chat history table
CREATE TABLE IF NOT EXISTS chat_history (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    message TEXT NOT NULL,
    bot_reply TEXT NOT NULL,
    datetime TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Initial Services Data
INSERT INTO services (service_name, description, keywords, category) VALUES
('Aadhaar Enrollment', 'To apply for a new Aadhaar card, visit the nearest Aadhaar Kendra with proof of identity and address. You can book an appointment online at uidai.gov.in.', 'aadhaar, addhar, aadhar card, new aadhaar, enrollment', 'Identity'),
('PAN Card Application', 'Apply for a new PAN card or request changes via NSDL or UTIITSL websites. Form 49A is for Indian citizens.', 'pan, pan card, new pan, apply pan, income tax', 'Finance'),
('Driving License', 'Apply for a Learner\'s License first on the Sarathi Parivahan portal. After a month, you can apply for a Permanent Driving License.', 'driving license, dl, learner license, rc, vehicle', 'Transport'),
('Passport Services', 'Apply for a fresh passport or reissue via the Passport Seva portal. You need to schedule an appointment at a PSK/POPSK.', 'passport, fresh passport, reissue passport, psk', 'Travel'),
('Old Age Pension', 'Financial assistance for senior citizens. Apply at the local Jan Seva Kendra or via the state government Social Welfare portal.', 'pension, old age, senior citizen, scheme', 'Social Welfare'),
('Student Scholarship', 'Various scholarships like Pre-Matric and Post-Matric are available. Register on the National Scholarship Portal (NSP).', 'scholarship, student, grant, education', 'Education'),
('Voter ID', 'Apply for a new Voter ID card or correction in existing one through the NVSP portal.', 'voter id, election card, epic, vote', 'Election'),
('Complaint Registration', 'Lodge your complaints regarding any government service on the CPGRAMS portal for central services or state-specific portals.', 'complaint, grievance, lodge complaint, issue', 'Support');
