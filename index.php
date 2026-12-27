<?php
require __DIR__ . '/connect.php';

// Read query-string values safely (ignore arrays like ?q[]=x).
$search = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';
$filter = isset($_GET['filter']) && is_string($_GET['filter']) ? trim($_GET['filter']) : '';
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 10;

$where = [];
$params = [];

if ($search !== '') {
    // Escape LIKE wildcards so "%" and "_" are searched literally.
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
    <main class="page-layout list-page">
        <div>

    <h1>Learning Resources</h1>

    <!-- Add Resource Button -->
    <p>
        <a href="add.php">
            + Add New Resource
        </a>
    </p>

    <form class="search-form" method="get" action="index.php">
        <input type="search" name="q" placeholder="Search resources"
               value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>">

        <select name="filter">
            <option value="">All resource types</option>
            <?php foreach ($resourceTypes as $type): ?>
                <option value="<?= (int) $type['resource_type_id'] ?>"
                    <?= (string) $filter === (string) $type['resource_type_id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($type['type_name'], ENT_QUOTES, 'UTF-8') ?>
                </option>
            <?php endforeach; ?>
        </select>

        <button type="submit">Search</button>
        <a href="index.php">Reset</a>
    </form>

    <p><?= $totalRecords ?> resource<?= $totalRecords === 1 ? '' : 's' ?> found</p>

    <hr>

    <!-- Check whether resources exist -->
    <?php if (!$rows): ?>

        <p>No records found.</p>

    <?php else: ?>

        <!-- Display all resources -->
        <?php foreach ($rows as $row): ?>

            <article>
                <?php if (!empty($row['image'])): ?>
                    <img src="uploads/<?= rawurlencode($row['image']) ?>"
                         alt="" width="200">
                <?php endif; ?>

                <h3>
                    <?= htmlspecialchars($row['title'], ENT_QUOTES, 'UTF-8') ?>
                </h3>

                <p>
                    <strong>Type:</strong>
                    <?= htmlspecialchars($row['type_name'] ?? 'Unknown', ENT_QUOTES, 'UTF-8') ?>
                    |
                    <strong>Course:</strong>
                    <?= htmlspecialchars($row['course_title'] ?? 'None', ENT_QUOTES, 'UTF-8') ?>
                </p>

                <p>
                    <?= nl2br(htmlspecialchars($row['description'] ?? '', ENT_QUOTES, 'UTF-8')) ?>
                </p>

                <!-- Display resource URL (http/https only) -->
                <?php
                $scheme = strtolower((string) parse_url($row['resource_url'] ?? '', PHP_URL_SCHEME));
                ?>
                <?php if (!empty($row['resource_url']) && in_array($scheme, ['http', 'https'], true)): ?>

                    <p>
                        <strong>Resource URL:</strong>

                        <a
                            href="<?= htmlspecialchars($row['resource_url'], ENT_QUOTES, 'UTF-8') ?>"
                            target="_blank"
                            rel="noopener noreferrer"
                        >
                            Open Resource
                        </a>
                    </p>

                <?php endif; ?>

                <p>
                    <strong>Created:</strong>

                    <?= htmlspecialchars($row['created_at'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                </p>

                <!-- Edit and Delete links -->
                <p>

                    <a href="edit.php?id=<?= (int) $row['resource_id'] ?>">
                        Edit
                    </a>

                    |

                    <a href="delete.php?id=<?= (int) $row['resource_id'] ?>">
                        Delete
                    </a>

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
                echo '<a href="' . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . '"' . $current . '>' . $i . '</a>';
            }
            ?>
        </nav>
    <?php endif; ?>

        </div>
    </main>
</body>

</html>