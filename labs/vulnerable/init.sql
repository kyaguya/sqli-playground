CREATE DATABASE IF NOT EXISTS lab_vulnerable CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE lab_vulnerable;

CREATE TABLE IF NOT EXISTS members (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL,
    secret VARCHAR(255) NOT NULL
);

INSERT INTO members (name, email, secret) VALUES
    ('alice', 'alice@dummy.test', 'dummy-secret-alice'),
    ('bob', 'bob@dummy.test', 'dummy-secret-bob'),
    ('charlie', 'charlie@dummy.test', 'dummy-secret-charlie');
