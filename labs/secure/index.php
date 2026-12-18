<?php
declare(strict_types=1);

/*
 * SECURE EDUCATIONAL LAB
 * Demonstrates least-privilege, input validation, prepared statements,
 * parameter binding, and generic error handling.
 */

$host = getenv('LAB_DB_HOST') ?: 'lab_secure_db';
$port = getenv('LAB_DB_PORT') ?: '3306';
$name = getenv('LAB_DB_NAME') ?: 'lab_secure';
$user = getenv('LAB_DB_USER') ?: 'lab_secure_app';
$password = getenv('LAB_DB_PASSWORD') ?: 'lab_secure_dummy_app_password';

$rawInput = isset($_GET['name']) ? (string) $_GET['name'] : '';
$input = trim($rawInput);
$validationError = null;
$rows = [];
$error = null;

if ($input !== '' && ! preg_match('/^[A-Za-z0-9 _-]{1,50}$/', $input)) {
    $validationError = 'Name may only contain letters, numbers, spaces, underscores, and hyphens.';
    $input = '';
}

if ($input !== '') {
    try {
        $pdo = new PDO(
            "mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4",
            $user,
            $password,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]
        );

        $stmt = $pdo->prepare('SELECT id, name, email, role FROM members WHERE name = :name');
        $stmt->bindValue(':name', $input, PDO::PARAM_STR);
        $stmt->execute();
        $rows = $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log('Secure lab database error: '.$e->getMessage());
        $error = 'A database error occurred. Please try again.';
    }
}

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Secure SQLi Lab (Dummy Data Only)</title>
    <style>
        body { font-family: system-ui, sans-serif; background: #0b1220; color: #e2e8f0; margin: 0; padding: 2rem; }
        main { max-width: 860px; margin: 0 auto; }
        .banner { background: #064e3b; border: 1px solid #22c55e; padding: 1rem; border-radius: 8px; margin-bottom: 1.5rem; }
        .card { background: #111f33; border: 1px solid #1f3554; border-radius: 8px; padding: 1.25rem; margin-bottom: 1rem; }
        input[type=text], input[type=password] { width: 70%; padding: 0.55rem; background: #0b1627; color: #e2e8f0; border: 1px solid #1f3554; border-radius: 6px; }
        button { padding: 0.55rem 1rem; background: #22c55e; color: #052e16; border: 0; border-radius: 6px; font-weight: 600; cursor: pointer; }
        code, pre { background: #081120; color: #86efac; padding: 0.75rem; border-radius: 6px; display: block; overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; margin-top: 1rem; }
        th, td { text-align: left; padding: 0.6rem; border-bottom: 1px solid #1f3554; }
        .muted { color: #94a3b8; }
        .error { color: #fca5a5; }
    </style>
</head>
<body>
<main>
    <div class="banner">
        <strong>Secure educational lab.</strong>
        This service uses PDO prepared statements, bound parameters, strict input validation,
        generic error responses, and a SELECT-only database account on an isolated dummy database.
    </div>

    <div class="card">
        <h1>Member Lookup</h1>
        <p class="muted">Try the same payloads used in the vulnerable lab. They are treated as data, rejected by validation, or simply return no rows.</p>
        <form method="GET" action="/">
            <label for="name">Name</label><br>
            <input id="name" type="text" name="name" value="<?= htmlspecialchars($rawInput, ENT_QUOTES, 'UTF-8') ?>" placeholder="alice" maxlength="50">
            <button type="submit">Search</button>
        </form>

        <h2>Safe Query Pattern</h2>
        <pre>SELECT id, name, email, role FROM members WHERE name = :name</pre>

        <?php if ($validationError !== null): ?>
            <p class="error"><?= htmlspecialchars($validationError, ENT_QUOTES, 'UTF-8') ?></p>
        <?php elseif ($error !== null): ?>
            <p class="error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
        <?php elseif ($rows !== []): ?>
            <table>
                <thead><tr><th>ID</th><th>Name</th><th>Email</th><th>Role</th></tr></thead>
                <tbody>
                <?php foreach ($rows as $row): ?>
                    <tr>
                        <td><?= htmlspecialchars((string) $row['id'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars((string) $row['name'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars((string) $row['email'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars((string) $row['role'], ENT_QUOTES, 'UTF-8') ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php elseif ($input !== ''): ?>
            <p class="muted">No rows returned.</p>
        <?php endif; ?>
    </div>

    <div class="card">
        <h2>Controlled Reset</h2>
        <p class="muted">Resets the dummy table using a dedicated restricted reset account. Requires the lab reset token.</p>
        <form method="POST" action="/reset.php">
            <label for="reset_token">Reset token</label>
            <input id="reset_token" type="password" name="reset_token" autocomplete="off">
            <button type="submit">Reset Dummy Data</button>
        </form>
    </div>
</main>
</body>
</html>
