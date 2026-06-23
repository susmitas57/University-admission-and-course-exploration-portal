<?php
session_start();
require_once __DIR__ . '/includes/connection.php';

$limit = 9;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

$categories = $pdo->query("SELECT DISTINCT category FROM courses WHERE status='active'")->fetchAll(PDO::FETCH_COLUMN);
$universities = $pdo->query("SELECT id, name FROM universities ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
$levels = ['Bachelor', 'Masters'];

$where = ["c.status = 'active'"];
$params = [];

/* Filters */
if (!empty($_GET['category'])) {
    $where[] = "c.category = :category";
    $params[':category'] = $_GET['category'];
}
if (!empty($_GET['university'])) {
    $where[] = "c.university_id = :university";
    $params[':university'] = $_GET['university'];
}
if (!empty($_GET['level'])) {
    $where[] = "c.level = :level";
    $params[':level'] = $_GET['level'];
}

$whereSQL = implode(' AND ', $where);

/* Sorting */
$sortKey = $_GET['sort_by'] ?? 'title';
$allowedSort = ['title', 'credits']; // allow only these keys

if (!in_array($sortKey, $allowedSort)) {
    $sortKey = 'title';
}

/* Count query */
$countStmt = $pdo->prepare("SELECT COUNT(*) FROM courses c WHERE $whereSQL");
$countStmt->execute($params);
$total_courses = $countStmt->fetchColumn();
$total_pages = ceil($total_courses / $limit);

/* Main query with ORDER BY */
$stmt = $pdo->prepare("
    SELECT c.id, c.title, c.category, c.duration, c.credits, c.level, u.name AS university_name
    FROM courses c
    LEFT JOIN universities u ON c.university_id = u.id
    WHERE $whereSQL
    ORDER BY c.$sortKey ASC
    LIMIT {$limit} OFFSET {$offset}
");

$stmt->execute($params);
$courses = $stmt->fetchAll(PDO::FETCH_ASSOC);

include_once __DIR__ . '/includes/partials/header.php';
?>




<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Explore Programs | GradFinder</title>
    <link rel="stylesheet" href="resources/css/users/users_explore_courses.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>

<main class="explore-container">
    <div class="main-layout">
        
        <aside class="left-sidebar">
            <div class="sidebar-box filter-card">
                <h3><i class="fa-solid fa-sliders"></i> Refine Search</h3>
                <form method="GET" action="explore_courses.php">

                    <div class="filter-item">
                        <label>Sort Results By</label>
                        <select name="sort_by">
                            <option value="title" <?= $sortKey == 'title' ? 'selected' : '' ?>>Alphabetical (A-Z)</option>
                            <option value="credits" <?= $sortKey == 'credits' ? 'selected' : '' ?>>Credits (Low to High)</option>
                        </select>
                    </div>

                    <div class="filter-item">
                        <label>Category</label>
                        <select name="category">
                            <option value="">All Categories</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= htmlspecialchars($cat) ?>" <?= ($_GET['category'] ?? '') == $cat ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($cat) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="filter-item">
                        <label>University</label>
                        <select name="university">
                            <option value="">All Institutions</option>
                            <?php foreach ($universities as $u): ?>
                                <option value="<?= $u['id'] ?>" <?= ($_GET['university'] ?? '') == $u['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($u['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- New Level Filter -->
                    <div class="filter-item">
                        <label>Level</label>
                        <select name="level">
                            <option value="">All Levels</option>
                            <?php foreach ($levels as $lvl): ?>
                                <option value="<?= $lvl ?>" <?= ($_GET['level'] ?? '') == $lvl ? 'selected' : '' ?>>
                                    <?= $lvl ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <button type="submit" class="btn-search">Apply Filters</button>
                    <a href="explore_courses.php" class="clear-link">Reset</a>
                </form>
            </div>
        </aside>

        <section class="center-content">
            <div class="center-header">
                <h2>Program Catalog</h2>
                <p>Sorted by <strong><?= ucfirst($sortKey) ?></strong></p>
                <div class="header-underline"></div>
            </div>

            <div class="course-grid">
                <?php if($courses): ?>
                    <?php foreach ($courses as $course): ?>
                    <div class="course-card">
                        <div class="card-top">
                            <span class="category-tag"><?= htmlspecialchars($course['category']) ?></span>
                        </div>
                        <h4><?= htmlspecialchars($course['title']) ?></h4>
                        <p class="uni-text"><i class="fa-solid fa-building-columns"></i> <?= htmlspecialchars($course['university_name']) ?></p>
                        
                        <div class="card-footer">
                            <span class="credits-info"><i class="fa-solid fa-graduation-cap"></i> <?= $course['credits'] ?> Credits</span>
                            <a href="users_course_details.php?id=<?= $course['id'] ?>" class="btn-view-sm">View Details</a>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="no-results">No programs found matching your filters.</div>
                <?php endif; ?>
            </div>

            <?php if($total_pages > 1): ?>
            <div class="pagination">
                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                    <a href="?page=<?= $i ?>&category=<?= urlencode($_GET['category'] ?? '') ?>&university=<?= urlencode($_GET['university'] ?? '') ?>&level=<?= urlencode($_GET['level'] ?? '') ?>&sort_by=<?= $sortKey ?>"
                       class="<?= $page == $i ? 'active' : '' ?>"><?= $i ?></a>
                <?php endfor; ?>
            </div>
            <?php endif; ?>
        </section>
    </div>
</main>

<?php include_once __DIR__ . '/includes/partials/footer.php'; ?>
</body>
</html>
