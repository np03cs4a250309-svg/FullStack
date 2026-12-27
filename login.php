<?php
require __DIR__ . '/auth_check.php';

if (isLoggedIn()) {
    header('Location: index.php');
    exit;
}

$errors = $_SESSION['login_errors'] ?? [];
$username = $_SESSION['login_username'] ?? '';
unset($_SESSION['login_errors'], $_SESSION['login_username']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="style.css">
    <title>Login</title>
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
            <h1>Login</h1>

            <?php if (!empty($errors)): ?>
                <ul style="color: red;">
                    <?php foreach ($errors as $error): ?>
                        <li><?= e($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>

            <form class="crud-form" method="POST" action="login_check.php">
                <label for="username">Username:</label>
                <input type="text" id="username" name="username"
                       maxlength="50" value="<?= e($username) ?>" required>

                <label for="password">Password:</label>
                <input type="password" id="password" name="password" required>

                <button type="submit">Log In</button>
                <a href="register.php">Register</a>
                <a href="index.php">Back to Resources</a>
            </form>
        </div>
    </main>
</body>
</html>