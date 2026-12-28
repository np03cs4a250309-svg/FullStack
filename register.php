<?php

require __DIR__ . '/session_config.php';
require __DIR__ . '/connect.php';

$username = '';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $errors[] = 'Please fill in all fields.';
    } elseif (mb_strlen($username) > 50) {
        $errors[] = 'Username must not exceed 50 characters.';
    } else {
        try {
            $check = $pdo->prepare(
                'SELECT id FROM users WHERE username = :username'
            );
            $check->execute(['username' => $username]);

            if ($check->fetch()) {
                $errors[] = 'That username is already taken.';
            } else {
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

                $insert = $pdo->prepare(
                    'INSERT INTO users (username, password)
                     VALUES (:username, :password)'
                );
                $insert->execute([
                    'username' => $username,
                    'password' => $hashedPassword
                ]);

                header('Location: login.php');
                exit;
            }
        } catch (PDOException $e) {
            error_log($e->getMessage());
            $errors[] = 'Unable to register. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="style.css">
    <title>Register - LearnHub</title>
</head>
<body>
    <header class="site-header">
        <div class="brand">
            <h1>LearnHub</h1>
            <p>Your place for learning resources</p>
        </div>
        <nav class="main-nav">
            <ul>
                <li><a href="index.php">Home</a></li>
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
                        <li><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>

            <form class="crud-form" method="POST" action="register.php">
                <label for="username">Username:</label>
                <input type="text" id="username" name="username"
                       maxlength="50"
                       value="<?= htmlspecialchars($username, ENT_QUOTES, 'UTF-8') ?>"
                       required>

                <label for="password">Password:</label>
                <input type="password" id="password" name="password" required>

                <button type="submit">Register</button>
                <a href="login.php">Already have an account? Login</a>
            </form>
        </div>
    </main>
</body>
</html>
