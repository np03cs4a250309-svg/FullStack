<?php
require __DIR__ . '/session_config.php';
require __DIR__ . '/connect.php';
require __DIR__ . '/auth_check.php';

// Store validation errors.
$errors = [];

// Default form values.
$title = '';
$description = '';
$resource_url = '';
$image_url = '';
$course_id = '';
$resource_type_id = '';

// Get courses for dropdown.
$courses = $pdo->query(
    'SELECT course_id, title FROM Courses ORDER BY title'
)->fetchAll();

// Get resource types for dropdown.
$resourceTypes = $pdo->query(
    'SELECT resource_type_id, type_name
     FROM ResourceTypes
     ORDER BY type_name'
)->fetchAll();


// Check whether the form was submitted.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // If the upload is bigger than post_max_size, PHP discards $_POST and
    // $_FILES completely, so detect that before validating anything.
    if (empty($_POST) && empty($_FILES) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {

        $errors[] = 'The upload is too large for the server (try an image under 2 MB).';

    } else {

        // Collect submitted values.
        $title = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $resource_url = trim($_POST['resource_url'] ?? '');
        $image_url = trim($_POST['image_url'] ?? '');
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

        // Validate resource URL.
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

        // Validate image URL (optional, e.g. an Unsplash link).
        if ($image_url !== '') {
            if (
                mb_strlen($image_url) > 500 ||
                !filter_var($image_url, FILTER_VALIDATE_URL)
            ) {
                $errors[] = 'Please enter a valid image URL (maximum 500 characters).';
            } else {
                $imageScheme = strtolower((string) parse_url($image_url, PHP_URL_SCHEME));

                if (!in_array($imageScheme, ['http', 'https'], true)) {
                    $errors[] = 'Image URL must start with http:// or https://.';
                }
            }
        }

        // Validate course selection.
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
                    'SELECT course_id FROM Courses
                     WHERE course_id = :id'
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
                'SELECT resource_type_id FROM ResourceTypes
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

        // Use the provided image URL if no file was uploaded.
        if ($imageFile === null && $image_url !== '' && empty($errors)) {
            $imageFile = $image_url;
        }

        // Save the resource.
        if (empty($errors)) {
            try {
                $stmt = $pdo->prepare(
                    'INSERT INTO LearningResources
                    (
                        course_id,
                        resource_type_id,
                        title,
                        description,
                        resource_url,
                        image,
                        created_at
                    )
                    VALUES
                    (
                        :course_id,
                        :resource_type_id,
                        :title,
                        :description,
                        :resource_url,
                        :image,
                        CURRENT_DATE
                    )'
                );

                $stmt->execute([
                    'course_id' => $selectedCourse,
                    'resource_type_id' => $selectedType,
                    'title' => $title,
                    'description' => $description,
                    'resource_url' => $resource_url !== '' ? $resource_url : null,
                    'image' => $imageFile
                ]);

                // Redirect after successful insertion.
                header('Location: index.php');
                exit;

            } catch (PDOException $e) {
                if ($imagePath !== null && is_file($imagePath)) {
                    unlink($imagePath);
                }
                error_log($e->getMessage());

                $errors[] = 'Unable to save the resource. Please try again.';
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
    <title>Add Learning Resource</title>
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
                <li><a href="logout.php">Logout</a></li>
            </ul>
        </nav>
    </header>

    <main class="page-layout form-page">
        <div>

    <h1>Add Learning Resource</h1>

    <!-- Display validation errors. -->
    <?php if (!empty($errors)): ?>

        <ul style="color: red;">

            <?php foreach ($errors as $error): ?>

                <li><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></li>

            <?php endforeach; ?>

        </ul>

    <?php endif; ?>


    <!-- Add resource form. -->
    <form class="crud-form" method="POST" action="" enctype="multipart/form-data">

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

        <label for="image_url">Or Image URL (e.g. Unsplash link)</label><br>

        <input
            type="url"
            id="image_url"
            name="image_url"
            maxlength="500"
            value="<?= htmlspecialchars($image_url, ENT_QUOTES, 'UTF-8') ?>"
        >

        <br><br>

        <label for="file">Image (JPG, PNG or WEBP, maximum 2 MB)</label><br>
        <input type="file" id="file" name="file"
               accept="image/jpeg,image/png,image/webp">

        <br><br>

        <button type="submit">Add Resource</button>

        <a href="index.php">Cancel</a>

    </form>

        </div>
    </main>
</body>
</html>