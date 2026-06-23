<?php
session_start();
require_once __DIR__ . '/includes/connection.php';

$searchTerm = trim($_GET['q'] ?? '');
$searchWildcard = "%$searchTerm%";

$courses = [];
$college_courses = [];
$matched_colleges = [];

if ($searchTerm) {
    // --- 1. Search Colleges Directly (NEW) ---
    $stmt = $pdo->prepare("
        SELECT college_id, name, location, website 
        FROM colleges 
        WHERE is_approved = 1 AND name LIKE :q
        LIMIT 5
    ");
    $stmt->execute(['q' => $searchWildcard]);
    $matched_colleges = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // --- 2. Search Active Courses (Left Column) ---
    $stmt = $pdo->prepare("
        SELECT c.id, c.title, c.code, c.category, c.duration, c.credits, 
               u.name AS university_name
        FROM courses c
        LEFT JOIN universities u ON c.university_id = u.id
        WHERE c.status = 'active'
          AND (c.title LIKE :q1 OR c.code LIKE :q2 OR c.category LIKE :q3)
        ORDER BY c.id DESC
    ");
    $stmt->execute(['q1' => $searchWildcard, 'q2' => $searchWildcard, 'q3' => $searchWildcard]);
    $courses = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // --- 3. Search College-Specific Programs (Right Column) ---
    $stmt = $pdo->prepare("
        SELECT cc.id, cc.college_id, cc.course_id, cc.fee, 
               COALESCE(cc.duration, c.duration) AS duration,
               c.title AS course_title, c.category AS course_category,
               col.name AS college_name
        FROM college_courses cc
        LEFT JOIN courses c ON cc.course_id = c.id
        LEFT JOIN colleges col ON cc.college_id = col.college_id
        WHERE cc.status = 'active'
          AND (c.title LIKE :q4 OR c.code LIKE :q5 OR col.name LIKE :q6)
        ORDER BY cc.id DESC
    ");
    $stmt->execute(['q4' => $searchWildcard, 'q5' => $searchWildcard, 'q6' => $searchWildcard]);
    $college_courses = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

include_once __DIR__ . '/includes/partials/header.php';
?>

<link rel="stylesheet" href="resources/css/users/users_search_browse.css">
<style>
    /* New styling for the College Matching section */
    .college-match-banner {
        grid-column: 1 / -1; /* Spans across both columns */
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 20px;
        margin-bottom: 30px;
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
    }
    .college-match-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
        gap: 15px;
        margin-top: 15px;
    }
    .college-info-card {
        display: flex;
        align-items: center;
        padding: 15px;
        border: 1px solid #edf2f7;
        border-radius: 8px;
        text-decoration: none;
        color: inherit;
        transition: transform 0.2s, border-color 0.2s;
    }
    .college-info-card:hover {
        transform: translateY(-3px);
        border-color: #4f46e5;
    }
    .college-icon {
        width: 50px;
        height: 50px;
        background: #eef2ff;
        color: #4f46e5;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 50%;
        font-size: 1.5rem;
        margin-right: 15px;
    }
</style>

<main class="search-container">
    <header class="search-results-header">
        <h1><i class="fa-solid fa-magnifying-glass"></i> Search Results</h1>
        <p>Showing findings for: <span>"<?= htmlspecialchars($searchTerm) ?>"</span></p>
        <div class="header-accent"></div>
    </header>

    <div class="dual-search-layout">
        
        <?php if (!empty($matched_colleges)): ?>
            <section class="college-match-banner">
                <div class="column-title">
                    <i class="fa-solid fa-school-flag"></i>
                    <h2>Matching Institutions</h2>
                </div>
                <div class="college-match-grid">
                    <?php foreach ($matched_colleges as $col): ?>
                        <a href="users_college_details.php?id=<?= $col['college_id'] ?>" class="college-info-card">
                            <div class="college-icon">
                                <i class="fa-solid fa-building-columns"></i>
                            </div>
                            <div class="college-details">
                                <h4 style="margin:0;"><?= htmlspecialchars($col['name']) ?></h4>
                                <small style="color:#64748b;"><i class="fa-solid fa-location-dot"></i> <?= htmlspecialchars($col['location']) ?></small>
                                <div style="color: #4f46e5; font-size: 0.8rem; font-weight: 600; margin-top: 5px;">View College Profile →</div>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>

        <section class="results-column">
            <div class="column-title">
                <i class="fa-solid fa-graduation-cap"></i>
                <h2>Degree Programs</h2>
            </div>
            <div class="results-list">
                <?php if ($courses): foreach ($courses as $course): ?>
                    <div class="search-item-card">
                        <div class="card-body">
                            <span class="category-tag"><?= htmlspecialchars($course['category']) ?></span>
                            <h3><?= htmlspecialchars($course['title']) ?></h3>
                            <p class="sub-text">
                                <i class="fa-solid fa-building-columns"></i>
                                <?= htmlspecialchars($course['university_name']) ?>
                            </p>
                        </div>
                        <div class="card-action">
                            <span class="duration-text"><i class="fa-regular fa-calendar"></i> <?= $course['duration'] ?></span>
                            <a href="users_course_details.php?id=<?= $course['id'] ?>" class="btn-view">Explore Program</a>
                        </div>
                    </div>
                <?php endforeach; else: ?>
                    <div class="empty-notif">No general degree programs found.</div>
                <?php endif; ?>
            </div>
        </section>

        <section class="results-column">
            <div class="column-title">
                <i class="fa-solid fa-building-user"></i>
                <h2>College-Specific Seats</h2>
            </div>
            <div class="results-list">
                <?php if ($college_courses): foreach ($college_courses as $cc): ?>
                    <div class="search-item-card seat-card">
                        <div class="card-body">
                            <span class="category-tag amber"><?= htmlspecialchars($cc['course_category']) ?></span>
                            <h3><?= htmlspecialchars($cc['course_title']) ?></h3>
                            <p class="sub-text">
                                <i class="fa-solid fa-school"></i>
                                <?= htmlspecialchars($cc['college_name']) ?>
                            </p>
                        </div>
                        <div class="card-action">
                            <span class="fee-text">₹<?= number_format($cc['fee']) ?>/yr</span>
                            <a href="users_course_details.php?id=<?= $cc['course_id'] ?>" class="btn-emerald">View Seat</a>
                        </div>
                    </div>
                <?php endforeach; else: ?>
                    <div class="empty-notif">No specific college seats found.</div>
                <?php endif; ?>
            </div>
        </section>

    </div>
</main>

<?php include_once __DIR__ . '/includes/partials/footer.php'; ?>