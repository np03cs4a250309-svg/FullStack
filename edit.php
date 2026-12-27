<?php

require __DIR__ . '/connect.php';

$errors = [];

// Get resource ID from URL.
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    http_response_code(400);
    exit('Invalid resource ID.');
}

// Get existing resource.
$stmt = $pdo->prepare(
    'SELECT * FROM LearningResources WHERE resource_id = :id'
);

$stmt->execute(['id' => $id]);

$resource = $stmt->fetch();

if (!$resource) {
    http_response_code(404);
    exit('Learning resource not found.');
}

// Default form values.
$title = $resource['title'];
$description = $resource['description'] ?? '';
$resource_url = $resource['resource_url'] ?? '';
$course_id = $resource['course_id'] ?? '';
$resource_type_id = $resource['resource_type_id'];

// Get courses.
$courses = $pdo->query(
    'SELECT course_id, title FROM Courses ORDER BY title'
)->fetchAll();

// Get resource types.
$resourceTypes = $pdo->query(
    'SELECT resource_type_id, type_name
     FROM ResourceTypes ORDER BY type_name'
)->fetchAll();

// Process form submission.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // If the upload is bigger than post_max_size, PHP discards $_POST and
    // $_FILES completely, so detect that before validating anything.
    if (empty($_POST) && empty($_FILES) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {

        $errors[] = 'The upload is too large for the server (try an image under 2 MB).';

    } else {

        $title = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $resource_url = trim($_POST['resource_url'] ?? '');
        $course_id = $_POST['course_id'] ?? '';
        $resource_type_id = $_POST['resource_type_id'] ?? '';

        // Validate title.
        if ($title === '' || mb_strlen($title) > 150) {
            $errors[] = 'Title is required and must not exceed 150 characters.';
        }

        // Validate description.
        if (mb_strlen($description) > 65535) {
            $errors[] = 'Description is too long.';
        }

        // Validate URL.
        if ($resource_url !== '') {
            if (
                mb_strlen($resource_url) > 500 ||
                !filter_var($resource_url, FILTER_VALIDATE_URL)
            ) {
                $errors[] = 'Please enter a valid URL (maximum 500 characters).';
            } else {
                // Only allow http and https links (blocks javascript: etc.).
                $scheme = strtolower((string) parse_url($resource_url, PHP_URL_SCHEME));

                if (!in_array($scheme, ['http', 'https'], true)) {
                    $errors[] = 'URL must start with http:// or https://.';
                }
            }
        }

        // Validate course.
        $selectedCourse = null;

        if ($course_id !== '') {

            $selectedCourse = filter_var(
                $course_id,
                FILTER_VALIDATE_INT
            );

            if ($selectedCourse === false || $selectedCourse < 1) {

                $errors[] = 'Invalid course selected.';

            } else {

                $check = $pdo->prepare(
                    'SELECT course_id FROM Courses WHERE course_id = :id'
                );

                $check->execute(['id' => $selectedCourse]);

                if (!$check->fetch()) {
                    $errors[] = 'Selected course does not exist.';
                }
            }
        }

        // Validate resource type.
        $selectedType = filter_var(
            $resource_type_id,
            FILTER_VALIDATE_INT
        );

        if ($selectedType === false || $selectedType < 1) {

            $errors[] = 'Please select a resource type.';

        } else {

            $check = $pdo->prepare(
                'SELECT resource_type_id
                 FROM ResourceTypes
                 WHERE resource_type_id = :id'
            );

            $check->execute(['id' => $selectedType]);

            if (!$check->fetch()) {
                $errors[] = 'Selected resource type does not exist.';
            }
        }

        // Handle the optional image upload.
        $imageFile = null;
        $imagePath = null;

        if (empty($errors)) {
            $maxSize = 2 * 1024 * 1024;
            $allowed = [
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/webp' => 'webp',
            ];
            $file = $_FILES['file'] ?? null;

            if ($file !== null &&
                is_array($file) &&
                isset($file['error']) &&
                $file['error'] !== UPLOAD_ERR_NO_FILE
            ) {
                if (!isset($file['size'], $file['tmp_name']) ||
                    !is_int($file['size']) ||
                    !is_string($file['tmp_name'])
                ) {
                    $errors[] = 'The upload could not be read. Please try again.';
                } elseif ($file['error'] !== UPLOAD_ERR_OK) {
                    $errors[] = 'The upload failed. Please try again.';
                } elseif ($file['size'] > $maxSize) {
                    $errors[] = 'File is too large (maximum 2 MB).';
                } else {
                    $finfo = new finfo(FILEINFO_MIME_TYPE);
                    $mime = $finfo->file($file['tmp_name']);

                    if (!isset($allowed[$mime])) {
                        $errors[] = 'Only JPG, PNG or WEBP images are allowed.';
                    } else {
                        $imageFile = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
                        $imagePath = __DIR__ . '/uploads/' . $imageFile;

                        if (!is_dir(__DIR__ . '/uploads')) {
                            mkdir(__DIR__ . '/uploads', 0755, true);
                        }

                        if (!move_uploaded_file($file['tmp_name'], $imagePath)) {
                            $errors[] = 'The image could not be saved.';
                            $imageFile = null;
                            $imagePath = null;
                        }
                    }
                }
            }
        }

        // Update the resource.
        if (empty($errors)) {
            try {
                $update = $pdo->prepare(
                    'UPDATE LearningResources
                     SET
                        course_id = :course_id,
                        resource_type_id = :resource_type_id,
                        title = :title,
                        description = :description,
                        resource_url = :resource_url,
                        image = COALESCE(:image, image)
                     WHERE resource_id = :id'
                );

                $update->execute([
                    'course_id' => $selectedCourse,
                    'resource_type_id' => $selectedType,
                    'title' => $title,
                    'description' => $description,
                    'resource_url' => $resource_url !== '' ? $resource_url : null,
                    'image' => $imageFile,
                    'id' => $id
                ]);

                // Remove the old image only after the update succeeded.
                if ($imageFile !== null && !empty($resource['image'])) {
                    $oldPath = __DIR__ . '/uploads/' . basename($resource['image']);
                    if (is_file($oldPath)) {
                        unlink($oldPath);
                    }
                }

                // Redirect after successful update.
                header('Location: index.php');
                exit;

            } catch (PDOException $e) {
                if ($imagePath !== null && is_file($imagePath)) {
                    unlink($imagePath);
                }
                error_log($e->getMessage());

                $errors[] = 'Unable to update the resource. Please try again.';
            }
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
    <title>Edit Learning Resource</title>
</head>

<body>
    <main class="page-layout form-page">
        <div>

    <h1>Edit Learning Resource</h1>

    <?php if (!empty($errors)): ?>

        <ul style="color: red;">

            <?php foreach ($errors as $error): ?>

                <li>
                    <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
                </li>

            <?php endforeach; ?>

        </ul>

    <?php endif; ?>

    <form class="crud-form" method="POST" enctype="multipart/form-data">

        <label for="title">Resource Title:</label><br>

        <input
            type="text"
            id="title"
            name="title"
            maxlength="150"
            value="<?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?>"
            required
        >

        <br><br>

        <label for="description">Description:</label><br>

        <textarea
            id="description"
            name="description"
        ><?= htmlspecialchars($description, ENT_QUOTES, 'UTF-8') ?></textarea>

        <br><br>

        <label for="course_id">Select Course:</label><br>

        <select id="course_id" name="course_id">

            <option value="">No course selected</option>

            <?php foreach ($courses as $course): ?>

                <option
                    value="<?= (int) $course['course_id'] ?>"
                    <?= (string) $course_id === (string) $course['course_id']
                        ? 'selected' : '' ?>
                >
                    <?= htmlspecialchars($course['title'], ENT_QUOTES, 'UTF-8') ?>
                </option>

            <?php endforeach; ?>

        </select>

        <br><br>

        <label for="resource_type_id">Resource Type:</label><br>

        <select
            id="resource_type_id"
            name="resource_type_id"
            required
        >

            <option value="">Choose resource type</option>

            <?php foreach ($resourceTypes as $type): ?>

                <option
                    value="<?= (int) $type['resource_type_id'] ?>"
                    <?= (string) $resource_type_id === (string) $type['resource_type_id']
                        ? 'selected' : '' ?>
                >
                    <?= htmlspecialchars($type['type_name'], ENT_QUOTES, 'UTF-8') ?>
                </option>

            <?php endforeach; ?>

        </select>

        <br><br>

        <label for="resource_url">Resource URL:</label><br>

        <input
            type="url"
            id="resource_url"
            name="resource_url"
            maxlength="500"
            value="<?= htmlspecialchars($resource_url, ENT_QUOTES, 'UTF-8') ?>"
        >

        <br><br>

        <?php if (!empty($resource['image'])): ?>
            <p>Current image:</p>
            <img src="uploads/<?= rawurlencode($resource['image']) ?>" alt="" width="200">
            <br><br>
        <?php endif; ?>

        <label for="file">Replace image (JPG, PNG or WEBP, maximum 2 MB)</label><br>
        <input type="file" id="file" name="file"
               accept="image/jpeg,image/png,image/webp">

        <br><br>

        <button type="submit">Update Resource</button>

        <a href="index.php">Cancel</a>

    </form>

        </div>
    </main>
</body>
</html>