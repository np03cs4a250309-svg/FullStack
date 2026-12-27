<?php
require __DIR__ . '/auth_check.php';

$errors = [];
$username = '';
$usersFile = __DIR__ . '/users.json';

$users = [];
if (is_file($usersFile)) {
    $decoded = json_decode(file_get_contents($usersFile), true);
    if (is_array($decoded)) {
        $users = $decoded;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';

    if ($username === '' || mb_strlen($username) > 50) {
        $errors[] = 'Username is required (maximum 50 characters).';
    }

    if (isset($users[$username])) {
        $errors[] = 'That username is already registered.';
    }

    if (strlen($password) < 4) {
        $errors[] = 'Password must be at least 4 characters.';
    }

    if ($password !== $confirm) {
        $errors[] = 'Passwords do not match.';
    }

    if (empty($errors)) {
        $users[$username] = password_hash($password, PASSWORD_DEFAULT);

        file_put_contents(
            $usersFile,
            json_encode($users, JSON_PRETTY_PRINT),
            LOCK_EX
        );

        session_regenerate_id(true);
        $_SESSION['username']  = $username;
        $_SESSION['logged_in'] = true;

        setFlash('success', 'Registered and logged in as ' . $username . '.');
        header('Location: index.php');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="style.css">
    <title>Register</title>
</head>
<body>
    <header class="site-header">
        <div class="brand">
            <p><strong>Learning Resources</strong></p>
        </div>
        <nav class="main-nav">
            <ul>
                <li><a href="index.php">Home</a></li>
                <li><a href="index.php">Resources</a></li>
                <li><a href="add.php">Add resource</a></li>
                <li><a href="login.php">Login</a></li>
                <li><a href="register.php">Register</a></li>
            </ul>
        </nav>
    </header>

    <main class="page-layout form-page">
        <div>
            <h1>Register</h1>

            <?php if (!empty($errors)): ?>
                <ul style="color: red;">
                    <?php foreach ($errors as $error): ?>
                        <li><?= e($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>

            <form class="crud-form" method="POST" action="register.php">
                <label for="username">Username:</label>
                <input type="text" id="username" name="username"
                       maxlength="50" value="<?= e($username) ?>" required>

                <label for="password">Password (min 4 chars):</label>
                <input type="password" id="password" name="password" required>

                <label for="confirm_password">Confirm Password:</label>
                <input type="password" id="confirm_password" name="confirm_password" required>

                <button type="submit">Register</button>
                <a href="login.php">Already have an account? Login</a>
            </form>
        </div>
    </main>
</body>
</html>