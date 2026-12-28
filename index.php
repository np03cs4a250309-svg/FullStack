<?php
require __DIR__ . '/session_config.php';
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
    } else {
        $filter = '';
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
               c.image_url AS course_image_url,
               c.image_alt AS course_image_alt,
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
    <title>LearnHub - Student Learning Resource Platform</title>
</head>
<body>
    <header class="site-header">
        <div class="brand">
            <h1>LearnHub</h1>
            <p>Your place for learning resources</p>
        </div>
        <nav class="main-nav">
            <ul>
                <li><a href="#home">Home</a></li>
                <li><a href="#courses">Courses</a></li>
                <li><a href="#materials">Study Materials</a></li>
                <li><a href="#multimedia">Multimedia</a></li>
                <li><a href="#announcements">Announcements</a></li>
                <li><a href="add.php">Add Course</a></li>
                <li><a href="#contact">Contact</a></li>
                <?php if (isset($_SESSION['user_id'])): ?>
                    <li><a href="logout.php">Logout</a></li>
                <?php else: ?>
                    <li><a href="login.php">Login</a></li>
                    <li><a href="register.php">Register</a></li>
                <?php endif; ?>
            </ul>
        </nav>
    </header>

    <div class="page-layout">
        <main>
            <?php if (!empty($_SESSION['flash_message'])): ?>
                <p class="flash-message">
                    <?= htmlspecialchars($_SESSION['flash_message'], ENT_QUOTES, 'UTF-8') ?>
                </p>
                <?php unset($_SESSION['flash_message']); ?>
            <?php endif; ?>

            <?php if (isset($_SESSION['user_id'])): ?>
                <p class="welcome-message">
                    Logged in as <strong><?= htmlspecialchars($_SESSION['username'] ?? '', ENT_QUOTES, 'UTF-8') ?></strong>
                </p>
            <?php endif; ?>

            <section id="home" class="hero">
                <figure>
                    <img src="https://images.unsplash.com/photo-1481627834876-b7833e8f5570?w=1200&q=80"
                         alt="Rows of books on shelves in a quiet library">
                    <figcaption>Libraries and online resources help students learn at their own pace.</figcaption>
                </figure>
                <div class="hero-text">
                    <h2>Welcome to LearnHub</h2>
                    <p>LearnHub gives students easy access to courses, study materials, tutorials, videos and audio lessons in one organised place.</p>
                    <a class="button" href="#courses">Explore Courses</a>
                </div>
            </section>

            <section id="courses">
                <h2>Learning Resources</h2>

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

                <?php if (!$rows): ?>
                    <p>No records found.</p>
                <?php else: ?>
                    <div class="card-grid">
                        <?php foreach ($rows as $row): ?>
                            <article class="card">
                                <?php
                                // Decide which image to show:
                                // 1. Resource's own image (URL or uploaded file)
                                // 2. Fallback to the linked Course's image_url
                                // 3. Final fallback: default Unsplash image
                                if (!empty($row['image'])) {
                                    $imageSrc = preg_match('#^https?://#i', $row['image'])
                                        ? $row['image']
                                        : 'uploads/' . rawurlencode($row['image']);
                                } elseif (!empty($row['course_image_url'])) {
                                    $imageSrc = $row['course_image_url'];
                                } else {
                                    $imageSrc = 'https://images.unsplash.com/photo-1481627834876-b7833e8f5570?w=600&q=80';
                                }

                                $imageAlt = !empty($row['course_image_alt'])
                                    ? $row['course_image_alt']
                                    : $row['title'];
                                ?>

                                <img src="<?= htmlspecialchars($imageSrc, ENT_QUOTES, 'UTF-8') ?>"
                                     alt="<?= htmlspecialchars($imageAlt, ENT_QUOTES, 'UTF-8') ?>">

                                <h3><?= htmlspecialchars($row['title'], ENT_QUOTES, 'UTF-8') ?></h3>
                                <p><?= nl2br(htmlspecialchars($row['description'] ?? '', ENT_QUOTES, 'UTF-8')) ?></p>
                                <p>
                                    <strong>Type:</strong>
                                    <?= htmlspecialchars($row['type_name'] ?? 'Unknown', ENT_QUOTES, 'UTF-8') ?>
                                    |
                                    <strong>Course:</strong>
                                    <?= htmlspecialchars($row['course_title'] ?? 'None', ENT_QUOTES, 'UTF-8') ?>
                                </p>

                                <?php
                                $scheme = strtolower((string) parse_url($row['resource_url'] ?? '', PHP_URL_SCHEME));
                                ?>
                                <?php if (!empty($row['resource_url']) && in_array($scheme, ['http', 'https'], true)): ?>
                                    <p>
                                        <a href="<?= htmlspecialchars($row['resource_url'], ENT_QUOTES, 'UTF-8') ?>"
                                           target="_blank" rel="noopener noreferrer">Open Resource</a>
                                    </p>
                                <?php endif; ?>

                                <p>
                                    <strong>Created:</strong>
                                    <?= htmlspecialchars($row['created_at'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                                </p>
                                <p>
                                    <a href="edit.php?id=<?= (int) $row['resource_id'] ?>">Edit</a>
                                    |
                                    <a href="delete.php?id=<?= (int) $row['resource_id'] ?>">Delete</a>
                                </p>
                            </article>
                        <?php endforeach; ?>
                    </div>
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
            </section>

            <section id="materials">
                <h2>Study Materials</h2>
                <p>Download or open these resources to support your studies.</p>
                <div class="materials-list">
                    <article><h3>Lecture Notes</h3><p>Summaries of key topics from each module.</p><a href="https://openstax.org/" target="_blank" rel="noopener">Browse notes</a></article>
                    <article><h3>Practice Worksheets</h3><p>Exercises with answers to test your understanding.</p><a href="https://www.khanacademy.org/" target="_blank" rel="noopener">Open worksheets</a></article>
                    <article><h3>E-Books</h3><p>Free textbooks and reading lists.</p><a href="https://www.gutenberg.org/" target="_blank" rel="noopener">Read e-books</a></article>
                    <article><h3>Past Papers</h3><p>Previous exam questions for revision.</p><a href="#contact">Request papers</a></article>
                </div>
            </section>

            <section id="multimedia">
                <h2>Multimedia Lessons</h2>
                <article class="media-block">
                    <h3>Video Lesson</h3>
                    <video controls poster="https://images.unsplash.com/photo-1522202176988-66273c2fd55f?w=800&q=80">
                        <source src="https://www.w3schools.com/html/mov_bbb.mp4" type="video/mp4">
                    </video>
                    <p>Watch this sample video lesson.</p>
                </article>
                <article class="media-block">
                    <h3>Audio Lesson</h3>
                    <audio controls>
                        <source src="https://www.w3schools.com/html/horse.mp3" type="audio/mpeg">
                    </audio>
                </article>
                <figure class="gallery-figure">
                    <img src="https://images.unsplash.com/photo-1523240795612-9a054b0db644?w=900&q=80"
                         alt="Group of students studying together outdoors">
                    <figcaption>Group study sessions help students share ideas and learn together.</figcaption>
                </figure>
            </section>

            <section id="announcements">
                <h2>Announcements</h2>
                <article class="announcement"><h3>New Web Development Module</h3><p>A new module on responsive design is now available.</p></article>
                <article class="announcement"><h3>Revision Week</h3><p>Revision materials will be uploaded before the end of the month.</p></article>
                <article class="announcement"><h3>Library Hours Extended</h3><p>Online library access is now open 24 hours a day.</p></article>
            </section>
        </main>

        <aside class="sidebar">
            <section>
                <h2>Quick Links</h2>
                <ul>
                    <li><a href="https://developer.mozilla.org/" target="_blank" rel="noopener">MDN Web Docs</a></li>
                    <li><a href="https://www.w3schools.com/" target="_blank" rel="noopener">W3Schools</a></li>
                    <li><a href="https://www.khanacademy.org/" target="_blank" rel="noopener">Khan Academy</a></li>
                    <li><a href="https://www.coursera.org/" target="_blank" rel="noopener">Coursera</a></li>
                </ul>
            </section>
            <section>
                <h2>Study Tips</h2>
                <ol><li>Set a daily study schedule.</li><li>Take short breaks.</li><li>Review notes regularly.</li><li>Practise with past papers.</li></ol>
            </section>
            <section>
                <h2>Categories</h2>
                <ul><li>Technology</li><li>Mathematics</li><li>Science</li><li>Languages</li><li>Business</li></ul>
            </section>
        </aside>
    </div>

    <footer id="contact" class="site-footer">
        <div class="footer-grid">
            <section><h2>LearnHub</h2><p>Student learning resource platform.</p></section>
            <section><h2>Contact</h2><p>Email: learnhub@example.com</p></section>
            <section><h2>Follow</h2><p>LinkedIn | GitHub | YouTube</p></section>
        </div>
        <p class="copyright">&copy; <?= date('Y') ?> LearnHub</p>
    </footer>
</body>
</html>