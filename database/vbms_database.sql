CREATE DATABASE IF NOT EXISTS vbms_database;
USE vbms_database;

CREATE TABLE `groups` (
    group_id INT AUTO_INCREMENT PRIMARY KEY,
    group_name VARCHAR(150) NOT NULL,
    location VARCHAR(200),
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    group_id INT,
    full_name VARCHAR(150),
    username VARCHAR(100) UNIQUE,
    phone VARCHAR(30),
    email VARCHAR(150),
    password_hash VARCHAR(255),
    role ENUM('member','admin','treasurer') DEFAULT 'member',
    status ENUM('active','inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (group_id) REFERENCES `groups`(group_id)
);

CREATE TABLE savings (
    savings_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    group_id INT,
    amount DECIMAL(10,2),
    savings_date DATE,
    recorded_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id),
    FOREIGN KEY (group_id) REFERENCES `groups`(group_id)
);

CREATE TABLE loans (
    loan_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    group_id INT,
    principal DECIMAL(10,2),
    interest_rate DECIMAL(5,2),
    loan_term INT,
    disbursement_date DATE,
    status ENUM('active','paid') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id),
    FOREIGN KEY (group_id) REFERENCES `groups`(group_id)
);

CREATE TABLE repayments (
    repayment_id INT AUTO_INCREMENT PRIMARY KEY,
    loan_id INT,
    user_id INT,
    amount DECIMAL(10,2),
    payment_date DATE,
    recorded_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (loan_id) REFERENCES loans(loan_id),
    FOREIGN KEY (user_id) REFERENCES users(user_id)
);

CREATE TABLE reminders (
    reminder_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    reminder_type ENUM('saving','loan'),
    message TEXT,
    reminder_date DATE,
    status ENUM('pending','sent') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id)
);

CREATE TABLE activity_logs (
    log_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    activity VARCHAR(255),
    log_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO `groups` (group_name, location, description) VALUES
('Chongwe Unity Bankers','Chongwe, Lusaka','Small traders and farmers group'),
('Petauke Women Savers','Petauke, Eastern','Women community lenders'),
('Mufulira Youth Finance','Mufulira, Copperbelt','Youth development savings group');

INSERT INTO users (group_id,full_name,username,phone,email,password_hash,role) VALUES
(1,'Martha Kalunga','mkalunga','0978123456','martha@vbms.zm','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','admin'),
(1,'John Tembo','jtembo','0967345678','john@vbms.zm','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','member'),
(1,'Agnes Mwila','amwila','0956123456','agnes@vbms.zm','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','treasurer'),
(2,'Betty Chanda','bchanda','0972987654','betty@vbms.zm','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','admin'),
(2,'Patrick Phiri','pphiri','0962345678','patrick@vbms.zm','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','member'),
(3,'Peter Banda','pbanda','0974567890','peter@vbms.zm','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','admin'),
(3,'Lucy Sampa','lsampa','0969876543','lucy@vbms.zm','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','member');

INSERT INTO savings (user_id,group_id,amount,savings_date,recorded_by) VALUES
(2,1,200,'2025-01-05',1),
(2,1,150,'2025-02-10',1),
(3,1,300,'2025-01-15',1),
(5,2,250,'2025-01-06',4),
(7,3,180,'2025-02-12',6);

INSERT INTO loans (user_id,group_id,principal,interest_rate,loan_term,disbursement_date,status) VALUES
(2,1,800,10,6,'2025-02-01','active'),
(5,2,600,8,5,'2025-01-15','paid'),
(7,3,500,12,4,'2025-02-20','active');

INSERT INTO repayments (loan_id,user_id,amount,payment_date,recorded_by) VALUES
(1,2,200,'2025-02-20',1),
(1,2,150,'2025-03-10',1),
(2,5,300,'2025-02-10',4),
(2,5,300,'2025-03-05',4),
(3,7,120,'2025-03-01',6);

INSERT INTO reminders (user_id,reminder_type,message,reminder_date) VALUES
(2,'loan','Your loan payment is due soon.','2025-03-30'),
(5,'loan','Your loan is fully paid.','2025-03-05'),
(7,'saving','Please remember your monthly savings.','2025-03-25');

INSERT INTO activity_logs (user_id,activity) VALUES
(1,'Added new member John Tembo'),
(4,'Recorded saving for Patrick Phiri'),
(6,'Approved loan for Lucy Sampa');
