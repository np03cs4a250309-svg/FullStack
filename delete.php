
<?php

require __DIR__ . '/connect.php';

$errors = [];
$deleted = false;

// Get resource ID.
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    exit('Invalid resource ID.');
}

// Find the selected resource.
$stmt = $pdo->prepare(
    'SELECT * FROM LearningResources
     WHERE resource_id = :id'
);

$stmt->execute(['id' => $id]);

$resource = $stmt->fetch();

if (!$resource) {
    exit('Learning resource not found.');
}

// Process delete confirmation.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    try {

        $delete = $pdo->prepare(
            'DELETE FROM LearningResources
             WHERE resource_id = :id'
        );

        $delete->execute(['id' => $id]);

        if (!empty($resource['image'])) {
            $path = __DIR__ . '/uploads/' . basename($resource['image']);
            if (is_file($path)) {
                unlink($path);
            }
        }

        // Mark deletion as successful.
        $deleted = true;

    } catch (PDOException $e) {

        error_log($e->getMessage());

        $errors[] = 'Unable to delete this resource. Please try again.';
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Delete Learning Resource</title>
</head>

<body>

    <?php if ($deleted): ?>

        <h1>Resource Deleted Successfully!</h1>

        <p>The learning resource has been removed from the database.</p>

        <a href="index.php">Back to Learning Resources</a>

    <?php else: ?>

        <h1>Delete Learning Resource</h1>

        <?php if (!empty($errors)): ?>

            <ul style="color: red;">

                <?php foreach ($errors as $error): ?>

                    <li>
                        <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
                    </li>

                <?php endforeach; ?>

            </ul>

        <?php endif; ?>

        <h3>Are you sure you want to delete this resource?</h3>

        <p>
            <strong>Title:</strong>
            <?= htmlspecialchars($resource['title'], ENT_QUOTES, 'UTF-8') ?>
        </p>

        <p>
            <strong>Description:</strong>
            <?= htmlspecialchars($resource['description'] ?? '', ENT_QUOTES, 'UTF-8') ?>
        </p>

        <form method="POST">

            <button type="submit">
                Yes, Delete Resource
            </button>

            <a href="index.php">Cancel</a>

        </form>

    <?php endif; ?>

</body>
</html>
