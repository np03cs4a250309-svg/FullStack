<?php
require __DIR__ . '/session.php';

$errors = [];
$username = '';

// If already logged in, go to profile.
if (isLoggedIn()) {
    header('Location: profile.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');

    if ($username === '' || mb_strlen($username) > 50) {
        $errors[] = 'Username is required and must not exceed 50 characters.';
    }

    if (empty($errors)) {
        // New session ID after login.
        session_regenerate_id(true);

        $_SESSION['username']  = $username;
        $_SESSION['logged_in'] = true;

        setFlash('success', 'Welcome, ' . $username . '!');

        header('Location: profile.php');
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
    <title>Login</title>
</head>

<body>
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

            <form class="crud-form" method="POST" action="login.php">

                <label for="username">Username:</label><br>

                <input
                    type="text"
                    id="username"
                    name="username"
                    maxlength="50"
                    value="<?= e($username) ?>"
                    required
                >

                <br><br>

                <button type="submit">Log In</button>

                <a href="index.php">Back to Resources</a>

            </form>

        </div>
    </main>
</body>

</html>