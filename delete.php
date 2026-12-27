<?php
require __DIR__ . '/connect.php';
require __DIR__ . '/auth_check.php';
requireLogin();

$errors = [];

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    http_response_code(400);
    exit('Invalid resource ID.');
}

$stmt = $pdo->prepare('SELECT * FROM LearningResources WHERE resource_id = :id');
$stmt->execute(['id' => $id]);
$resource = $stmt->fetch();

if (!$resource) {
    http_response_code(404);
    exit('Learning resource not found.');
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';

    if (!hash_equals($_SESSION['csrf_token'], $token)) {
        $errors[] = 'Invalid request. Please reload the page and try again.';
    } else {
        try {
            $delete = $pdo->prepare('DELETE FROM LearningResources WHERE resource_id = :id');
            $delete->execute(['id' => $id]);

            if (!empty($resource['image'])) {
                $path = __DIR__ . '/uploads/' . basename($resource['image']);
                if (is_file($path)) {
                    unlink($path);
                }
            }

            setFlash('success', 'Learning resource deleted successfully.');
            header('Location: index.php');
            exit;
        } catch (PDOException $e) {
            error_log($e->getMessage());
            $errors[] = 'Unable to delete this resource. Please try again.';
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
    <title>Delete Learning Resource</title>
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
                <li><a href="logout.php">Logout</a></li>
            </ul>
        </nav>
    </header>

    <main class="page-layout form-page">
        <div>
            <h1>Delete Learning Resource</h1>

            <?php if (!empty($errors)): ?>
                <ul style="color: red;">
                    <?php foreach ($errors as $error): ?>
                        <li><?= e($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>

            <h3>Are you sure you want to delete this resource?</h3>

            <p><strong>Title:</strong> <?= e($resource['title']) ?></p>
            <p><strong>Description:</strong> <?= e($resource['description'] ?? '') ?></p>

            <form class="crud-form" method="POST">
                <input type="hidden" name="csrf_token"
                       value="<?= e($_SESSION['csrf_token']) ?>">
                <button type="submit">Yes, Delete Resource</button>
                <a href="index.php">Cancel</a>
            </form>
        </div>
    </main>
</body>
</html>