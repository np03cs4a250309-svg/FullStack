<?php
require __DIR__ . '/auth_check.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: login.php');
    exit;
}

$username = trim($_POST['username'] ?? '');
$password = trim($_POST['password'] ?? '');
$errors = [];

if ($username === '' || mb_strlen($username) > 50) {
    $errors[] = 'Username is required (maximum 50 characters).';
}

if ($password === '') {
    $errors[] = 'Password is required.';
}

$usersFile = __DIR__ . '/users.json';
$users = [];

if (is_file($usersFile)) {
    $decoded = json_decode(file_get_contents($usersFile), true);
    if (is_array($decoded)) {
        $users = $decoded;
    }
}

if (empty($errors)) {
    if (
        !isset($users[$username]) ||
        !password_verify($password, $users[$username])
    ) {
        $errors[] = 'Invalid username or password.';
    }
}

if (!empty($errors)) {
    $_SESSION['login_errors'] = $errors;
    $_SESSION['login_username'] = $username;
    header('Location: login.php');
    exit;
}

session_regenerate_id(true);

$_SESSION['username']  = $username;
$_SESSION['logged_in'] = true;

setFlash('success', 'Welcome, ' . $username . '!');

header('Location: index.php');
exit;