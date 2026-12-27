<?php
require __DIR__ . '/session.php';

// No username? Send visitor to login.php.
requireLogin();

$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="style.css">
    <title>Profile</title>
</head>

<body>
    <main class="page-layout form-page">
        <div>

            <h1>Profile</h1>

            <?php if ($flash !== null): ?>
                <p style="color: green;"><?= e($flash['message']) ?></p>
            <?php endif; ?>

            <p>Welcome back, <strong><?= e($_SESSION['username']) ?></strong>!</p>

            <p>
                <a href="index.php">View Learning Resources</a>
                |
                <a href="logout.php">Logout</a>
            </p>

        </div>
    </main>
</body>

</html>