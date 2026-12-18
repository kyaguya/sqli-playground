<?php
declare(strict_types=1);

function secure_reset_data(PDO $pdo): void
{
    $pdo->exec('DROP TABLE IF EXISTS members');
    $pdo->exec(
        'CREATE TABLE members (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(100) NOT NULL,
            email VARCHAR(255) NOT NULL,
            role VARCHAR(30) NOT NULL DEFAULT "member"
        )'
    );
    $insert = $pdo->prepare('INSERT INTO members (name, email, role) VALUES (?, ?, ?)');
    $insert->execute(['admin', 'admin@dummy.test', 'admin']);
    $insert->execute(['alice', 'alice@dummy.test', 'member']);
    $insert->execute(['bob', 'bob@dummy.test', 'member']);
    $insert->execute(['charlie', 'charlie@dummy.test', 'member']);
}

$host = getenv('LAB_DB_HOST') ?: 'lab_secure_db';
$port = getenv('LAB_DB_PORT') ?: '3306';
$name = getenv('LAB_DB_NAME') ?: 'lab_secure';
$resetUser = getenv('LAB_RESET_DB_USER') ?: 'lab_secure_admin';
$resetPassword = getenv('LAB_RESET_DB_PASSWORD') ?: 'lab_secure_dummy_admin_password';
$expectedToken = getenv('LAB_RESET_TOKEN') ?: '';

$pdo = new PDO(
    "mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4",
    $resetUser,
    $resetPassword,
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);

if (PHP_SAPI === 'cli') {
    if (! in_array('--confirm-reset', $argv ?? [], true)) {
        fwrite(STDERR, "Refusing to reset without --confirm-reset.\n");
        exit(1);
    }
    secure_reset_data($pdo);
    echo "Secure lab dummy data reset.\n";
    exit(0);
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(405);
    exit('POST required.');
}

$providedToken = isset($_POST['reset_token']) ? (string) $_POST['reset_token'] : '';
if ($expectedToken === '' || ! hash_equals($expectedToken, $providedToken)) {
    http_response_code(403);
    exit('Forbidden.');
}

secure_reset_data($pdo);
header('Location: /');
exit;
