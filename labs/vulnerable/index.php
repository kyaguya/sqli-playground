<?php
declare(strict_types=1);

/*
 * INTENTIONALLY VULNERABLE EDUCATIONAL LAB
 * This page concatenates user input directly into SQL.
 * It runs only against the isolated dummy lab_vulnerable database.
 */

$host = getenv('LAB_DB_HOST') ?: 'lab_vulnerable_db';
$port = getenv('LAB_DB_PORT') ?: '3306';
$name = getenv('LAB_DB_NAME') ?: 'lab_vulnerable';
$user = getenv('LAB_DB_USER') ?: 'lab_vuln_user';
$password = getenv('LAB_DB_PASSWORD') ?: 'lab_vulnerable_dummy_password';

$input = isset($_GET['name']) ? (string) $_GET['name'] : '';
$rows = [];
$query = '';
$error = null;

try {
    $pdo = new PDO(
        "mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4",
        $user,
        $password,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );

    if ($input !== '') {
        // INTENTIONALLY VULNERABLE: string concatenation of user input.
        $query = "SELECT id, name, email, secret FROM members WHERE name = '{$input}'";
        $rows = $pdo->query($query)->fetchAll(PDO::FETCH_ASSOC);
    }
} catch (PDOException $e) {
    $error = 'Database error in the intentionally vulnerable lab.';
}

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Vulnerable SQLi Lab (Dummy Data Only)</title>
    <style>
        body { font-family: system-ui, sans-serif; background: #0b1220; color: #e2e8f0; margin: 0; padding: 2rem; }
        main { max-width: 860px; margin: 0 auto; }
        .banner { background: #7f1d1d; border: 1px solid #ef4444; padding: 1rem; border-radius: 8px; margin-bottom: 1.5rem; }
        .card { background: #111f33; border: 1px solid #1f3554; border-radius: 8px; padding: 1.25rem; margin-bottom: 1rem; }
        input[type=text] { width: 70%; padding: 0.55rem; background: #0b1627; color: #e2e8f0; border: 1px solid #1f3554; border-radius: 6px; }
        button { padding: 0.55rem 1rem; background: #22c55e; color: #052e16; border: 0; border-radius: 6px; font-weight: 600; cursor: pointer; }
        code, pre { background: #081120; color: #86efac; padding: 0.75rem; border-radius: 6px; display: block; overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; margin-top: 1rem; }
        th, td { text-align: left; padding: 0.6rem; border-bottom: 1px solid #1f3554; }
        .muted { color: #94a3b8; }
    </style>
</head>
<body>
<main>
    <div class="banner">
        <strong>Intentionally vulnerable educational lab.</strong>
        This service uses a dummy database on an internal Docker network with no public port mapping.
        Never reuse this pattern or its credentials outside this isolated lab.
    </div>

    <div class="card">
        <h1>Member Lookup</h1>
        <p class="muted">Try the name <code>alice</code>. Then inspect how the SQL query is assembled and try a harmless boolean payload such as <code>' OR '1'='1</code>.</p>
        <form method="GET" action="/">
            <label for="name">Name</label><br>
            <input id="name" type="text" name="name" value="<?= htmlspecialchars($input, ENT_QUOTES, 'UTF-8') ?>" placeholder="alice">
            <button type="submit">Search</button>
        </form>

        <?php if ($query !== ''): ?>
            <h2>Executed Query</h2>
            <pre><?= htmlspecialchars($query, ENT_QUOTES, 'UTF-8') ?></pre>
        <?php endif; ?>

        <?php if ($error !== null): ?>
            <p><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
        <?php elseif ($rows !== []): ?>
            <table>
                <thead><tr><th>ID</th><th>Name</th><th>Email</th><th>Dummy Secret</th></tr></thead>
                <tbody>
                <?php foreach ($rows as $row): ?>
                    <tr>
                        <td><?= htmlspecialchars((string) $row['id'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars((string) $row['name'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars((string) $row['email'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars((string) $row['secret'], ENT_QUOTES, 'UTF-8') ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php elseif ($input !== ''): ?>
            <p class="muted">No rows returned.</p>
        <?php endif; ?>
    </div>

    <div class="card">
        <h2>Remediation</h2>
        <p class="muted">The secure lab shows the same lookup using PDO prepared statements with bound parameters and input validation.</p>
    </div>

    <div class="card">
        <h2>Controlled Reset</h2>
        <p class="muted">Resets the dummy table to its initial three rows. Requires the lab reset token.</p>
        <form method="POST" action="/reset.php">
            <label for="reset_token">Reset token</label>
            <input id="reset_token" type="password" name="reset_token" autocomplete="off">
            <button type="submit">Reset Dummy Data</button>
        </form>
    </div>
</main>
</body>
</html>
