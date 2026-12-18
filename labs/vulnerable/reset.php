<?php
declare(strict_types=1);

function vulnerable_reset_data(PDO $pdo): void
{
    $pdo->exec('DROP TABLE IF EXISTS members');
    $pdo->exec(
        'CREATE TABLE members (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(100) NOT NULL,
            email VARCHAR(150) NOT NULL,
            secret VARCHAR(255) NOT NULL
        )'
    );
    $insert = $pdo->prepare('INSERT INTO members (name, email, secret) VALUES (?, ?, ?)');
    $insert->execute(['alice', 'alice@dummy.test', 'dummy-secret-alice']);
    $insert->execute(['bob', 'bob@dummy.test', 'dummy-secret-bob']);
    $insert->execute(['charlie', 'charlie@dummy.test', 'dummy-secret-charlie']);
}

$host = getenv('LAB_DB_HOST') ?: 'lab_vulnerable_db';
$port = getenv('LAB_DB_PORT') ?: '3306';
$name = getenv('LAB_DB_NAME') ?: 'lab_vulnerable';
$user = getenv('LAB_DB_USER') ?: 'lab_vuln_user';
$password = getenv('LAB_DB_PASSWORD') ?: 'lab_vulnerable_dummy_password';
$expectedToken = getenv('LAB_RESET_TOKEN') ?: '';

$pdo = new PDO(
    "mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4",
    $user,
    $password,
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);

if (PHP_SAPI === 'cli') {
    if (! in_array('--confirm-reset', $argv ?? [], true)) {
        fwrite(STDERR, "Refusing to reset without --confirm-reset.\n");
        exit(1);
    }
    vulnerable_reset_data($pdo);
    echo "Vulnerable lab dummy data reset.\n";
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

vulnerable_reset_data($pdo);
header('Location: /');
exit;
