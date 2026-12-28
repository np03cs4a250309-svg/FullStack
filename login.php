<?php

require __DIR__ . '/session_config.php';
require __DIR__ . '/connect.php';

$username = '';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $errors[] = 'Incorrect username or password.';
    } else {
        try {
            $statement = $pdo->prepare(
                'SELECT id, username, password FROM users
                 WHERE username = :username'
            );
            $statement->execute(['username' => $username]);
            $user = $statement->fetch();

            if (!$user || !password_verify($password, $user['password'])) {
                $errors[] = 'Incorrect username or password.';
            } else {
                session_regenerate_id(true);

                $_SESSION['user_id'] = (int) $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['flash_message'] = 'Login successful! Welcome, ' . $user['username'] . '.';

                header('Location: index.php');
                exit;
            }
        } catch (PDOException $e) {
            error_log($e->getMessage());
            $errors[] = 'Incorrect username or password.';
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
    <title>Login - LearnHub</title>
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
            <h1>Login</h1>

            <?php if (!empty($errors)): ?>
                <ul style="color: red;">
                    <?php foreach ($errors as $error): ?>
                        <li><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>

            <form class="crud-form" method="POST" action="login.php">
                <label for="username">Username:</label>
                <input type="text" id="username" name="username"
                       maxlength="50"
                       value="<?= htmlspecialchars($username, ENT_QUOTES, 'UTF-8') ?>"
                       required>

                <label for="password">Password:</label>
                <input type="password" id="password" name="password" required>

                <button type="submit">Login</button>
                <a href="register.php">Register</a>
            </form>
        </div>
    </main>
</body>
</html>