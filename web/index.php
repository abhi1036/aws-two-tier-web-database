<?php
declare(strict_types=1);

$error = false;

try {
    $config = require '/etc/university-db.php';

    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $db = new mysqli(
        $config['host'],
        $config['user'],
        $config['password'],
        'university'
    );
    $db->set_charset('utf8mb4');

    $students = $db->query(
        'SELECT id, name, email, course FROM student ORDER BY id'
    );
} catch (Throwable $exception) {
    error_log('University directory unavailable: ' . get_class($exception));
    http_response_code(503);
    $error = true;
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>University Student Directory</title>
    <style>
        body {
            font: 1rem system-ui, sans-serif;
            margin: 2rem;
            background: #f3f4f6;
            color: #172033;
        }
        main {
            max-width: 900px;
            margin: 0 auto;
            padding: 1.5rem;
            background: #fff;
            border-radius: 10px;
        }
        .table-wrapper { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; }
        th, td {
            text-align: left;
            padding: .85rem;
            border-bottom: 1px solid #dce3e8;
        }
        th { background: #1f2937; color: #fff; }
    </style>
</head>
<body>
<main>
    <h1>University Student Directory</h1>
    <?php if ($error): ?>
        <p>The student directory is temporarily unavailable.</p>
    <?php elseif ($students->num_rows === 0): ?>
        <p>No student records found.</p>
    <?php else: ?>
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Course</th>
                    </tr>
                </thead>
                <tbody>
                <?php while ($student = $students->fetch_assoc()): ?>
                    <tr>
                        <td><?= htmlspecialchars((string) $student['id'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($student['name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($student['email'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($student['course'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</main>
</body>
</html>
<?php
if (isset($db) && $db instanceof mysqli) {
    $db->close();
}
