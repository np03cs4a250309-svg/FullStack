<?php
require __DIR__ . '/connect.php';
require __DIR__ . '/auth_check.php';

// Read query-string values safely (ignore arrays like ?q[]=x).
$search = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';
$filter = isset($_GET['filter']) && is_string($_GET['filter']) ? trim($_GET['filter']) : '';
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 10;

$where = [];
$params = [];

if ($search !== '') {
    $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search);
    $where[] = 'l.title LIKE :search';
    $params['search'] = '%' . $escaped . '%';
}

if ($filter !== '') {
    $filterId = filter_var($filter, FILTER_VALIDATE_INT);
    if ($filterId !== false && $filterId > 0) {
        $where[] = 'l.resource_type_id = :filter';
        $params['filter'] = $filterId;
    }
}

$whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';
$fromSql = ' FROM LearningResources l
             LEFT JOIN Courses c ON c.course_id = l.course_id
             LEFT JOIN ResourceTypes t ON t.resource_type_id = l.resource_type_id';

$count = $pdo->prepare('SELECT COUNT(*)' . $fromSql . $whereSql);
$count->execute($params);
$totalRecords = (int) $count->fetchColumn();
$totalPages = max(1, (int) ceil($totalRecords / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$sql = 'SELECT l.resource_id, l.title, l.description, l.resource_url,
               l.created_at, l.image,
               c.title AS course_title,
               t.type_name'
     . $fromSql . $whereSql
     . ' ORDER BY l.resource_id DESC LIMIT :limit OFFSET :offset';

$stmt = $pdo->prepare($sql);
foreach ($params as $key => $value) {
    $stmt->bindValue(':' . $key, $value);
}
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$rows = $stmt->fetchAll();

$resourceTypes = $pdo->query(
    'SELECT resource_type_id, type_name FROM ResourceTypes ORDER BY type_name'
)->fetchAll();

$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="style.css">
    <title>Learning Resources</title>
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

                <?php if (isLoggedIn()): ?>
                    <li><a href="logout.php">Logout</a></li>
                <?php else: ?>
                    <li><a href="login.php">Login</a></li>
                    <li><a href="register.php">Register</a></li>
                <?php endif; ?>
            </ul>
        </nav>
    </header>

    <main class="page-layout list-page">
        <div>
            <h1>Learning Resources</h1>

            <?php if (isLoggedIn()): ?>
                <p>Logged in as <strong><?= e($_SESSION['username']) ?></strong></p>
            <?php endif; ?>

            <?php if ($flash !== null): ?>
                <p style="color: <?= $flash['type'] === 'error' ? 'red' : 'green' ?>;">
                    <?= e($flash['message']) ?>
                </p>
            <?php endif; ?>

            <p><a href="add.php">+ Add New Resource</a></p>

            <form class="search-form" method="get" action="index.php">
                <input type="search" name="q" placeholder="Search resources"
                       value="<?= e($search) ?>">

                <select name="filter">
                    <option value="">All resource types</option>
                    <?php foreach ($resourceTypes as $type): ?>
                        <option value="<?= (int) $type['resource_type_id'] ?>"
                            <?= (string) $filter === (string) $type['resource_type_id'] ? 'selected' : '' ?>>
                            <?= e($type['type_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <button type="submit">Search</button>
                <a href="index.php">Reset</a>
            </form>

            <p><?= $totalRecords ?> resource<?= $totalRecords === 1 ? '' : 's' ?> found</p>
            <hr>

            <?php if (!$rows): ?>
                <p>No records found.</p>
            <?php else: ?>
                <?php foreach ($rows as $row): ?>
                    <article>
                        <?php if (!empty($row['image'])): ?>
                            <img src="uploads/<?= rawurlencode($row['image']) ?>" alt="" width="200">
                        <?php endif; ?>

                        <h3><?= e($row['title']) ?></h3>

                        <p>
                            <strong>Type:</strong> <?= e($row['type_name'] ?? 'Unknown') ?>
                            | <strong>Course:</strong> <?= e($row['course_title'] ?? 'None') ?>
                        </p>

                        <p><?= nl2br(e($row['description'] ?? '')) ?></p>

                        <?php $scheme = strtolower((string) parse_url($row['resource_url'] ?? '', PHP_URL_SCHEME)); ?>
                        <?php if (!empty($row['resource_url']) && in_array($scheme, ['http', 'https'], true)): ?>
                            <p>
                                <strong>Resource URL:</strong>
                                <a href="<?= e($row['resource_url']) ?>" target="_blank" rel="noopener noreferrer">
                                    Open Resource
                                </a>
                            </p>
                        <?php endif; ?>

                        <p><strong>Created:</strong> <?= e($row['created_at'] ?? '') ?></p>

                        <p>
                            <?php if (isLoggedIn()): ?>
                                <a href="edit.php?id=<?= (int) $row['resource_id'] ?>">Edit</a>
                                |
                                <a href="delete.php?id=<?= (int) $row['resource_id'] ?>">Delete</a>
                            <?php else: ?>
                                <a href="login.php">Login to edit or delete</a>
                            <?php endif; ?>
                        </p>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>

            <?php if ($totalPages > 1): ?>
                <nav class="pagination">
                    <?php
                    for ($i = 1; $i <= $totalPages; $i++) {
                        $linkParams = ['page' => $i];
                        if ($search !== '') {
                            $linkParams['q'] = $search;
                        }
                        if ($filter !== '') {
                            $linkParams['filter'] = $filter;
                        }
                        $url = 'index.php?' . http_build_query($linkParams);
                        $current = $i === $page ? ' aria-current="page" class="active"' : '';
                        echo '<a href="' . e($url) . '"' . $current . '>' . $i . '</a>';
                    }
                    ?>
                </nav>
            <?php endif; ?>
        </div>
    </main>
</body>
</html>