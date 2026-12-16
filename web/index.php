<?php
declare(strict_types=1);

session_start([
    'cookie_httponly' => true,
    'cookie_samesite' => 'Strict',
    'use_strict_mode' => true,
    'cookie_secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
]);

$config = require '/etc/university-db.php';
$error = false;
$message = '';
$students = null;

if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function h(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirectToPage(): never
{
    header('Location: index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submittedToken = $_POST['csrf_token'] ?? '';

    if (!is_string($submittedToken) ||
        !hash_equals($_SESSION['csrf_token'], $submittedToken)) {
        http_response_code(400);
        exit('Invalid request token. Refresh the page and try again.');
    }

    $action = $_POST['action'] ?? '';

    if ($action === 'login') {
        $password = $_POST['password'] ?? '';
        $passwordHash = $config['admin_password_hash'] ?? '';

        if (is_string($password) && is_string($passwordHash) &&
            $passwordHash !== '' && password_verify($password, $passwordHash)) {
            session_regenerate_id(true);
            $_SESSION['admin_authenticated'] = true;
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            redirectToPage();
        }

        $_SESSION['flash_message'] = 'Invalid administrator password.';
        redirectToPage();
    }

    if ($action === 'logout') {
        $_SESSION = [];
        session_regenerate_id(true);
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        $_SESSION['flash_message'] = 'You have been logged out.';
        redirectToPage();
    }

    if (!($_SESSION['admin_authenticated'] ?? false)) {
        http_response_code(403);
        exit('Administrator login required.');
    }

    try {
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        $db = new mysqli(
            $config['host'],
            $config['user'],
            $config['password'],
            'university'
        );
        $db->set_charset('utf8mb4');

        if ($action === 'add') {
            $name = trim((string) ($_POST['name'] ?? ''));
            $email = trim((string) ($_POST['email'] ?? ''));
            $course = trim((string) ($_POST['course'] ?? ''));

            $nameLength = preg_match_all('/./us', $name);
            $courseLength = preg_match_all('/./us', $course);

            if ($name === '' || $nameLength === false || $nameLength > 100 ||
                $course === '' || $courseLength === false || $courseLength > 100 ||
                !filter_var($email, FILTER_VALIDATE_EMAIL) ||
                strlen($email) > 254) {
                $_SESSION['flash_message'] = 'Enter a valid name, email, and course. Name/course must be at most 100 characters.';
            } else {
                $statement = $db->prepare(
                    'INSERT INTO student (name, email, course) VALUES (?, ?, ?)'
                );
                $statement->bind_param('sss', $name, $email, $course);
                $statement->execute();
                $statement->close();
                $_SESSION['flash_message'] = 'Student added successfully.';
            }
        } elseif ($action === 'delete') {
            $id = filter_var($_POST['student_id'] ?? null, FILTER_VALIDATE_INT);

            if ($id === false || $id === null || $id < 1) {
                $_SESSION['flash_message'] = 'Invalid student ID.';
            } else {
                $statement = $db->prepare('DELETE FROM student WHERE id = ?');
                $statement->bind_param('i', $id);
                $statement->execute();
                $_SESSION['flash_message'] = $statement->affected_rows === 1
                    ? 'Student deleted successfully.'
                    : 'Student record was not found.';
                $statement->close();
            }
        } else {
            http_response_code(400);
            exit('Unknown action.');
        }

        $db->close();
    } catch (mysqli_sql_exception $exception) {
        error_log('Student directory write failed: ' . $exception->getCode());
        $_SESSION['flash_message'] = $exception->getCode() === 1062
            ? 'That email address is already registered.'
            : 'The request could not be completed. Check the application logs.';
    } catch (Throwable $exception) {
        error_log('Student directory request failed: ' . get_class($exception));
        $_SESSION['flash_message'] = 'The request could not be completed.';
    }

    redirectToPage();
}

$message = (string) ($_SESSION['flash_message'] ?? '');
unset($_SESSION['flash_message']);

$authenticated = (bool) ($_SESSION['admin_authenticated'] ?? false);

if ($authenticated) {
    try {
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
        input {
            box-sizing: border-box;
            width: 100%;
            max-width: 420px;
            padding: .65rem;
            margin: .25rem 0 1rem;
        }
        button {
            padding: .6rem .9rem;
            border: 0;
            border-radius: 5px;
            cursor: pointer;
        }
        .primary { background: #1d4ed8; color: white; }
        .danger { background: #b91c1c; color: white; }
        .notice { padding: .75rem; background: #eef2ff; border-radius: 5px; }
        .topbar { display: flex; justify-content: space-between; align-items: center; }
        form.inline { display: inline; }
        section { margin: 1.5rem 0; }
    </style>
</head>
<body>
<main>
    <h1>University Student Directory</h1>

    <?php if ($message !== ''): ?>
        <p class="notice"><?= h($message) ?></p>
    <?php endif; ?>

    <?php if (!$authenticated): ?>
        <h2>Administrator login</h2>
        <form method="post">
            <input type="hidden" name="csrf_token" value="<?= h($_SESSION['csrf_token']) ?>">
            <input type="hidden" name="action" value="login">
            <label for="password">Administrator password</label><br>
            <input id="password" type="password" name="password" required autocomplete="current-password">
            <br>
            <button class="primary" type="submit">Log in</button>
        </form>
    <?php else: ?>
        <div class="topbar">
            <p>Signed in as administrator</p>
            <form method="post" class="inline">
                <input type="hidden" name="csrf_token" value="<?= h($_SESSION['csrf_token']) ?>">
                <input type="hidden" name="action" value="logout">
                <button type="submit">Log out</button>
            </form>
        </div>

        <section>
            <h2>Add a student</h2>
            <form method="post">
                <input type="hidden" name="csrf_token" value="<?= h($_SESSION['csrf_token']) ?>">
                <input type="hidden" name="action" value="add">

                <label for="name">Name</label><br>
                <input id="name" name="name" maxlength="100" required><br>

                <label for="email">Email</label><br>
                <input id="email" name="email" type="email" maxlength="254" required><br>

                <label for="course">Course</label><br>
                <input id="course" name="course" maxlength="100" required><br>

                <button class="primary" type="submit">Add student</button>
            </form>
        </section>

        <section>
            <h2>Student records</h2>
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
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php while ($student = $students->fetch_assoc()): ?>
                            <tr>
                                <td><?= h((string) $student['id']) ?></td>
                                <td><?= h($student['name']) ?></td>
                                <td><?= h($student['email']) ?></td>
                                <td><?= h($student['course']) ?></td>
                                <td>
                                    <form method="post" class="inline"
                                          onsubmit="return confirm('Delete this student record?');">
                                        <input type="hidden" name="csrf_token" value="<?= h($_SESSION['csrf_token']) ?>">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="student_id" value="<?= h((string) $student['id']) ?>">
                                        <button class="danger" type="submit">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
    <?php endif; ?>
</main>
</body>
</html>
<?php
if (isset($db) && $db instanceof mysqli) {
    $db->close();
}
