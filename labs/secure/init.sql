CREATE DATABASE IF NOT EXISTS lab_secure CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE lab_secure;

CREATE TABLE IF NOT EXISTS members (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(255) NOT NULL,
    role VARCHAR(30) NOT NULL DEFAULT 'member'
);

INSERT INTO members (name, email, role) VALUES
    ('admin', 'admin@dummy.test', 'admin'),
    ('alice', 'alice@dummy.test', 'member'),
    ('bob', 'bob@dummy.test', 'member'),
    ('charlie', 'charlie@dummy.test', 'member');

-- Least-privilege application account: SELECT only, no secret columns exposed.
CREATE USER IF NOT EXISTS 'lab_secure_app'@'%' IDENTIFIED BY 'lab_secure_dummy_app_password';
GRANT SELECT ON lab_secure.members TO 'lab_secure_app'@'%';
FLUSH PRIVILEGES;
