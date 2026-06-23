<?php
session_start();
require_once __DIR__ . '/includes/connection.php';

// --- 1. Pagination Setup ---
$limit = 6; // 3 in a row, 2 rows per page
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

// --- 2. Filtering Logic ---
$filter_uni = $_GET['university'] ?? '';
$filter_loc = $_GET['location'] ?? '';
$sort_by = $_GET['sort'] ?? 'name_asc';

$base_query = "FROM colleges c LEFT JOIN universities u ON c.university_id = u.id WHERE c.is_approved = 1";
$params = [];

if ($filter_uni) { $base_query .= " AND c.university_id = ?"; $params[] = $filter_uni; }
if ($filter_loc) { $base_query .= " AND c.location = ?"; $params[] = $filter_loc; }

// Get total for pagination
$total_stmt = $pdo->prepare("SELECT COUNT(*) " . $base_query);
$total_stmt->execute($params);
$total_results = $total_stmt->fetchColumn();
$total_pages = ceil($total_results / $limit);

// Fetch Data
$data_stmt = $pdo->prepare("SELECT c.college_id AS id, c.name, c.location, c.address, c.website, u.name AS university_name " . $base_query);
$data_stmt->execute($params);
$colleges = $data_stmt->fetchAll(PDO::FETCH_ASSOC);

// --- 3. Merge Sort (Preprocessing before Limit) ---
function mergeSort(&$array, $key, $ascending = true) {
    if (count($array) <= 1) return;
    $mid = count($array) / 2;
    $left = array_slice($array, 0, $mid);
    $right = array_slice($array, $mid);
    mergeSort($left, $key, $ascending);
    mergeSort($right, $key, $ascending);
    $array = merge($left, $right, $key, $ascending);
}

function merge($left, $right, $key, $ascending) {
    $result = [];
    while (count($left) > 0 && count($right) > 0) {
        $valL = strtolower($left[0][$key]); $valR = strtolower($right[0][$key]);
        $condition = $ascending ? ($valL <= $valR) : ($valL >= $valR);
        if ($condition) { $result[] = array_shift($left); } 
        else { $result[] = array_shift($right); }
    }
    return array_merge($result, $left, $right);
}

// Apply Sort
if ($sort_by === 'name_asc') mergeSort($colleges, 'name', true);
elseif ($sort_by === 'name_desc') mergeSort($colleges, 'name', false);

// Manual Slicing for Pagination after Sorting
$display_colleges = array_slice($colleges, $offset, $limit);

// Options for dropdowns
$universities = $pdo->query("SELECT id, name FROM universities")->fetchAll();
$locations = $pdo->query("SELECT DISTINCT location FROM colleges WHERE is_approved = 1")->fetchAll();

include_once __DIR__ . '/includes/partials/header.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="resources/css/users/users_discover_colleges.css">

    <title>users discover colleges| GradFinder</title>
</head>
<body>
    

<div class="discover-layout">
    <aside class="sidebar-filters">
        <form method="GET" class="filter-card">
            <h3 class="filter-title"><i class="fa-solid fa-sliders"></i> Refine Search</h3>
            
            <div class="filter-group">
                <label>Affiliated University</label>
                <select name="university">
                    <option value="">All Institutions</option>
                    <?php foreach($universities as $u): ?>
                        <option value="<?= $u['id'] ?>" <?= $filter_uni == $u['id'] ? 'selected' : '' ?>><?= $u['name'] ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="filter-group">
                <label>Campus Location</label>
                <select name="location">
                    <option value="">--Select District--</option>
                    <?php foreach($locations as $l): ?>
                        <option value="<?= $l['location'] ?>" <?= $filter_loc == $l['location'] ? 'selected' : '' ?>><?= $l['location'] ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="filter-group">
                <label>Sort Ordering</label>
                <select name="sort">
                    <option value="name_asc" <?= $sort_by == 'name_asc' ? 'selected' : '' ?>>Alphabetical (A-Z)</option>
                    <option value="name_desc" <?= $sort_by == 'name_desc' ? 'selected' : '' ?>>Alphabetical (Z-A)</option>
                </select>
            </div>

            <button type="submit" class="btn-search">Update Results</button>
  <?php if(!empty($_GET)): ?>
                        <a href="user_discover_colleges.php" class="clear-link">Reset All</a>
                    <?php endif; ?>        </form>
    </aside>

    <main class="main-display">
        <div class="results-bar">
            <span>Found <strong><?= $total_results ?></strong> approved colleges</span>
        </div>

        <div class="college-grid">
            <?php foreach ($display_colleges as $c): ?>
                <div class="college-card">
                    <div class="card-header">
                        <span class="uni-tag"><?= htmlspecialchars($c['university_name']) ?></span>
                        <div class="college-avatar"><i class="fa-solid fa-graduation-cap"></i></div>
                    </div>
                   <div class="card-body">
    <h3><?= htmlspecialchars($c['name']) ?></h3>
    <p class="loc"><i class="fa-solid fa-location-dot"></i> <?= htmlspecialchars($c['location']) ?></p>
    <p class="address-hint" style="font-size: 0.85rem; color: #666;"><?= htmlspecialchars($c['address']) ?></p>
</div>
                    <div class="card-footer">
                        <a href="users_college_details.php?id=<?= $c['id'] ?>" class="btn-details">Explore Profile</a>
                    </div>
                </div>
                <?php if (empty($display_colleges)): ?>
    <div class="no-results">
        <i class="fa-solid fa-magnifying-glass"></i>
        <p>No colleges found matching your criteria.</p>
    </div>
<?php endif; ?>
            <?php endforeach; ?>
        </div>

        <?php if($total_pages > 1): ?>
        <div class="pagination">
            <?php for($i=1; $i<=$total_pages; $i++): ?>
                <a href="?page=<?= $i ?>&university=<?= $filter_uni ?>&location=<?= $filter_loc ?>&sort=<?= $sort_by ?>" 
                   class="pg-link <?= $page == $i ? 'active' : '' ?>"><?= $i ?></a>
            <?php endfor; ?>
        </div>
        <?php endif; ?>
    </main>
</div>
            </body>
            </html>
<?php include_once __DIR__ . '/includes/partials/footer.php'; ?>