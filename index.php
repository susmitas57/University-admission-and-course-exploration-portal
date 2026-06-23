<?php
session_start();
require_once __DIR__ . '/includes/connection.php';

// Redirect logged-in users to their dashboards
if (isset($_SESSION['user_id'])) {
    $role = $_SESSION['role'] ?? '';

    if ($role === 'student') {
        header("Location: student/student_dashboard.php");
        exit;
    } elseif ($role === 'admin') {
        header("Location: admin/admin_dashboard.php");
        exit;
    } elseif ($role === 'college') {
        header("Location: college/college_dashboard.php");
        exit;
    } else {
        // If role is unknown, force logout
        session_destroy();
        header("Location: auth/log_in_form.php");
        exit;
    }
}

/* =======================
   FEATURED COURSES
======================= */
$featured_courses = $pdo->query("
    SELECT 
        c.id,
        c.title,
        c.category,
        c.duration,
        c.credits,
        u.name AS university_name
    FROM courses c
    LEFT JOIN universities u ON c.university_id = u.id
    WHERE c.status = 'active'
    ORDER BY c.id DESC
    LIMIT 3
")->fetchAll(PDO::FETCH_ASSOC);

/* =======================
   FEATURED COLLEGES
======================= */
$featured_colleges = $pdo->query("
    SELECT 
        c.college_id AS id,
        c.name,
        c.location,
        c.description,
        u.name AS university_name
    FROM colleges c
    LEFT JOIN universities u ON c.university_id = u.id
    WHERE c.is_approved = 1
    ORDER BY c.college_id DESC
    LIMIT 3
")->fetchAll(PDO::FETCH_ASSOC);

// Include header
include_once __DIR__ . '/includes/partials/header.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="resources/css/index.css">
    <title>GradFinder | Find Your Perfect Path</title>
</head>
<body>

<header class="hero-section">
    <div class="hero-overlay">
        <h1>Find Your Perfect <span>Academic Path</span></h1>
        <p>Discover courses, compare colleges, and track your application journey in one place.</p>
    </div>
</header>

<main class="main-container">
    <div class="main-layout">

        <?php $is_logged_in = isset($_SESSION['user_id']); ?>

        <!-- =======================
             SIDEBAR – LATEST NOTICES
        ======================= -->
        <aside class="sidebar-box sticky">
            <div class="filter-card">
                <h3 class="filter-title">
                    <i class="fa-solid fa-bell"></i> Latest Notices
                </h3>

                <?php
                $latest_notices = $pdo->query("
                    SELECT n.id, n.title, n.priority, c.name AS college_name
                    FROM notices n
                    JOIN colleges c ON n.college_id = c.college_id
                    WHERE n.is_active = 1
                    ORDER BY n.priority = 'high' DESC, n.end_date ASC
                    LIMIT 5
                ")->fetchAll(PDO::FETCH_ASSOC);
                ?>

                <?php if ($latest_notices): ?>
                    <ul class="notice-list">
                        <?php foreach ($latest_notices as $notice): ?>
                            <li>
                                <a href="<?= $is_logged_in 
                                    ? 'student/notices/notice_details.php?id=' . $notice['id'] 
                                    : 'auth/log_in_form.php' ?>">
                                    <span class="notice-title">
                                        <?= htmlspecialchars($notice['title']) ?>
                                    </span>
                                    <span class="notice-college">
                                        <?= htmlspecialchars($notice['college_name']) ?>
                                    </span>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>

                    <a href="<?= $is_logged_in ? 'student/notices/all_notices.php' : 'auth/log_in_form.php' ?>"
                       class="btn-view-sm">
                        View All Notices
                    </a>
                <?php else: ?>
                    <p class="empty-state">No notices available</p>
                <?php endif; ?>
            </div>
        </aside>

        <!-- =======================
             MAIN CONTENT
        ======================= -->
        <section class="content-area">

            <!-- FEATURED COURSES -->
            <section class="section-block">
                <div class="section-header">
                    <h2><i class="fa-solid fa-graduation-cap"></i> Featured Courses</h2><br>
                    <div class="header-underline"></div>
                </div>

                <div class="card-grid">
                    <?php if ($featured_courses): ?>
                        <?php foreach ($featured_courses as $course): ?>
                            <div class="program-card">
                                <div class="card-badge">
                                    <?= htmlspecialchars($course['category']) ?>
                                </div>

                                <h3><?= htmlspecialchars($course['title']) ?></h3>

                                <p class="uni-name">
                                    <i class="fa-solid fa-university"></i>
                                    <?= htmlspecialchars($course['university_name'] ?? 'N/A') ?>
                                </p>

                                <div class="card-specs">
                                    <span>
                                        <i class="fa-regular fa-clock"></i>
                                        <?= htmlspecialchars($course['duration'] ?? 'N/A') ?>
                                    </span>
                                    <span>
                                        <i class="fa-solid fa-award"></i>
                                        <?= htmlspecialchars($course['credits'] ?? 'N/A') ?> Credits
                                    </span>
                                </div>

                                <a href="users_course_details.php?id=<?= $course['id'] ?>" class="btn-card">
                                    View Program
                                </a>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="empty-state">No featured courses available.</div>
                    <?php endif; ?>
                </div>

                <div class="center-btn">
                    <a href="explore_courses.php" class="btn-browse">
                        Explore All Courses <i class="fa-solid fa-arrow-right"></i>
                    </a>
                </div>
            </section>

            <!-- FEATURED COLLEGES -->
            <section class="section-block">
                <div class="section-header">
                    <h2><i class="fa-solid fa-building-columns"></i> Featured Colleges</h2><br>
                    <div class="header-underline"></div>
                </div>

                <div class="card-grid">
                    <?php if ($featured_colleges): ?>
                        <?php foreach ($featured_colleges as $college): ?>
                            <div class="college-card">
                                <h3><?= htmlspecialchars($college['name']) ?></h3>
<br>
                                <p class="uni-name">
                                    <i class="fa-solid fa-university"></i>
                                    <?= htmlspecialchars($college['university_name'] ?? 'N/A') ?>
                                </p>
                                <p class="location">
                                    <i class="fa-solid fa-location-dot"></i>
                                    <?= htmlspecialchars($college['location']) ?>
                                </p>

                                <a href="users_college_details.php?id=<?= $college['id'] ?>"
                                   class="btn-card-outline">
                                    View College Profile
                                </a>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="empty-state">No colleges listed yet.</div>
                    <?php endif; ?>
                </div>

                <div class="center-btn">
                    <a href="user_discover_colleges.php" class="btn-browse">
                        Discover More Colleges <i class="fa-solid fa-arrow-right"></i>
                    </a>
                </div>
            </section>

        </section>
    </div>
</main>

<?php include_once __DIR__ . '/includes/partials/footer.php'; ?>
</body>
</html>
