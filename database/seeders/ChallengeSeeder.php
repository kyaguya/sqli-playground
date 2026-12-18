<?php

namespace Database\Seeders;

use App\Models\Challenge;
use App\Services\FlagHasher;
use Illuminate\Database\Seeder;

class ChallengeSeeder extends Seeder
{
    public function run(): void
    {
        $hasher = app(FlagHasher::class);

        $challenges = [
            [
                'title' => 'SQL Fundamentals',
                'slug' => 'sql-fundamentals',
                'category' => 'SQL Basics',
                'difficulty' => 'beginner',
                'points' => 10,
                'flag' => 'flag{sql_fundamentals_101}',
                'description' => 'Learn how SELECT statements, WHERE clauses, and projections work by analyzing a safe sample query against a pretend members table.',
                'learning_objectives' => "Understand the structure of a SELECT statement.\nIdentify tables, columns, and filtering conditions.\nExplain why input handling matters even for read-only queries.",
                'instructions' => "A sample members table contains columns: id, name, email, role.\nThe application runs this query:\n\nSELECT id, name, email FROM members WHERE name = 'alice';\n\nWhich SQL keyword restricts the rows returned?\nSubmit the flag: flag{sql_fundamentals_101}",
                'educational_explanation' => 'SQL queries are built from clauses such as SELECT, FROM, and WHERE. The WHERE clause filters rows before they are returned. Understanding every clause is the first step toward recognizing when user input can alter query structure.',
                'defensive_explanation' => 'Even simple lookup queries must treat user input as data, never as SQL syntax. Parameterized queries keep the query structure separate from user-controlled values.',
                'remediation_guidance' => 'Use bound parameters for all user-supplied values. Review every query that concatenates or interpolates input, including read-only SELECT statements.',
                'is_active' => true,
                'hints' => [
                    'Look at the word immediately before the column condition.',
                    'The answer is the three-letter filtering keyword that comes after the table name.',
                ],
            ],
            [
                'title' => 'Understanding SQL Injection',
                'slug' => 'understanding-sql-injection',
                'category' => 'SQL Injection',
                'difficulty' => 'beginner',
                'points' => 20,
                'flag' => 'flag{understanding_sqli_202}',
                'description' => 'Inspect an intentionally unsafe login query and identify the classic boolean-based SQL injection payload that bypasses it.',
                'learning_objectives' => "Explain how unsanitized input changes SQL query logic.\nRecognize the classic OR 1=1 tautology.\nDescribe the impact of authentication bypass.",
                'instructions' => "Consider this intentionally vulnerable educational query:\n\nSELECT id FROM users WHERE email = 'USER_INPUT' AND password = 'USER_PASSWORD';\n\nWhat classic payload in the email field makes the WHERE condition always true?\nSubmit the flag: flag{understanding_sqli_202}",
                'educational_explanation' => "When input is concatenated into SQL, a value like ' OR '1'='1 can close the string and inject a condition that is always true. The database then returns rows without checking the password, which can bypass authentication.",
                'defensive_explanation' => 'Authentication should compare a verified password hash server-side, never embed a password in SQL. Parameterized queries prevent injected fragments from changing query logic.',
                'remediation_guidance' => 'Use prepared statements with bound parameters for every query. Store password hashes with password_hash() or Hash::make() and verify them with password_verify() or Hash::check().',
                'is_active' => true,
                'hints' => [
                    'Close the quoted string first with a single quote.',
                    'Append a condition that is always true, such as OR 1=1.',
                ],
            ],
            [
                'title' => 'Query Analysis',
                'slug' => 'query-analysis',
                'category' => 'SQL Injection',
                'difficulty' => 'intermediate',
                'points' => 30,
                'flag' => 'flag{query_analysis_303}',
                'description' => 'Audit a list of queries and choose the only one that is safe against SQL injection.',
                'learning_objectives' => "Distinguish concatenated SQL from parameterized queries.\nIdentify safe PDO usage with placeholders.\nExplain the principle of separating code from data.",
                'instructions' => "Review these PHP PDO snippets:\n\nA) \$pdo->query(\"SELECT * FROM members WHERE name = '\$name'\");\nB) \$pdo->prepare('SELECT * FROM members WHERE name = ?'); \$stmt->execute([\$name]);\nC) \$pdo->exec('DELETE FROM members WHERE id = '.\$_GET['id']);\nD) \$pdo->query(\"SELECT * FROM members WHERE role = '\".\$_GET['role'].\"'\");\n\nWhich letter shows the safe prepared-statement approach?\nSubmit the flag: flag{query_analysis_303}",
                'educational_explanation' => 'Prepared statements send the query template and parameters separately. The database treats parameters as values even when they contain quotes or SQL keywords, so the query structure cannot be changed by input.',
                'defensive_explanation' => 'Prefer prepared statements with placeholders for every user-controlled value. Avoid dynamic table or column names unless validated against an allowlist.',
                'remediation_guidance' => 'Replace query string concatenation with PDO prepare/execute or your framework query builder bindings. Add code review checks for raw SQL interpolation.',
                'is_active' => true,
                'hints' => [
                    'Look for a query template that contains a ? placeholder.',
                    'The safe snippet uses prepare() followed by execute() with a parameter array.',
                ],
            ],
            [
                'title' => 'Prepared Statements',
                'slug' => 'prepared-statements',
                'category' => 'Defense',
                'difficulty' => 'intermediate',
                'points' => 40,
                'flag' => 'flag{prepared_statements_404}',
                'description' => 'Practice explaining and applying PDO prepared statements with named placeholders to protect a search feature.',
                'learning_objectives' => "Write a PDO prepared statement with named placeholders.\nBind user input to placeholders.\nExplain how prepared statements mitigate SQL injection.",
                'instructions' => "A search feature accepts an email address. The safe pattern uses prepare(), a named placeholder such as :email, and execute(['email' => \$email]).\n\nWhat must never be interpolated directly into the SQL string? (Answer with the flag)\nSubmit the flag: flag{prepared_statements_404}",
                'educational_explanation' => 'With named placeholders, the SQL string is fixed before user input is supplied. PDO binds the value separately, so the database parser never reinterprets input as SQL syntax.',
                'defensive_explanation' => 'Use prepared statements consistently across all database access. Combine them with least-privilege database accounts so even a flaw has limited impact.',
                'remediation_guidance' => 'Standardize on parameterized queries and enforce them in code review and static analysis. Never fall back to string interpolation for convenience.',
                'is_active' => true,
                'hints' => [
                    'Think about the difference between SQL code and data values.',
                    'User input belongs in execute() parameters, not in the SQL string.',
                ],
            ],
            [
                'title' => 'SQLi Remediation',
                'slug' => 'sqli-remediation',
                'category' => 'Defense',
                'difficulty' => 'advanced',
                'points' => 50,
                'flag' => 'flag{sqli_remediation_505}',
                'description' => 'Build a remediation checklist for a vulnerable query and identify the most reliable primary control.',
                'learning_objectives' => "Prioritize parameterization as the primary SQLi control.\nCombine preventive and detective controls.\nExplain least privilege and input validation in context.",
                'instructions' => "A legacy report shows a concatenated SQL query reachable from a public parameter.\nWhich remediation is the most reliable primary fix: escaping quotes manually, hiding error messages, or rewriting the query with bound parameters?\nSubmit the flag: flag{sqli_remediation_505}",
                'educational_explanation' => 'Manual escaping is error-prone and depends on character sets and database quirks. Bound parameters are the robust primary control because the query structure is fixed and input is always treated as data.',
                'defensive_explanation' => 'Layer defenses: parameterized queries, input validation and allowlists where appropriate, least-privilege database users, generic error messages, logging and monitoring, and regular security testing.',
                'remediation_guidance' => 'Rewrite every concatenated query with bound parameters, remove verbose database errors from responses, restrict database permissions, and add regression tests that attempt injection payloads.',
                'is_active' => true,
                'hints' => [
                    'Escaping is fragile; think about structural separation of code and data.',
                    'The primary fix is rewriting the query with bound parameters.',
                ],
            ],
        ];

        foreach ($challenges as $data) {
            $hints = $data['hints'];
            $flag = $data['flag'];
            unset($data['hints'], $data['flag']);

            $challenge = Challenge::query()->firstOrNew(['slug' => $data['slug']]);
            $challenge->fill($data);
            $challenge->flag_hash = $hasher->hash($flag);
            $challenge->save();

            if ($challenge->wasRecentlyCreated || $challenge->hints()->count() === 0) {
                $challenge->hints()->delete();
                foreach ($hints as $index => $hint) {
                    $challenge->hints()->create([
                        'content' => $hint,
                        'position' => $index + 1,
                    ]);
                }
            }
        }
    }
}
