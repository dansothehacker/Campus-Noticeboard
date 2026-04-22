<?php
// Force HTTPS — add this at the very top before anything else
if (empty($_SERVER['HTTPS']) || $_SERVER['HTTPS'] === 'off') {
    header('Location: https://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']);
    exit;
}

session_start();
require 'db.php'; 
require 'security.php';
csrf_verify(); // checks POST token automatically

$search   = trim($_GET['search'] ?? '');
$category = (int)($_GET['category'] ?? 0);

// Build query dynamically
$where = ["n.status = 'approved'", "(n.expires_at IS NULL OR n.expires_at > NOW())"];
$params = [];

if ($search !== '') {
    $where[]  = "(n.title LIKE ? OR n.body LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($category > 0) {
    $where[]  = "n.category_id = ?";
    $params[] = $category;
}

$sql = "SELECT n.*, u.full_name AS posted_by, c.name AS category, d.name AS department
        FROM notices n
        JOIN users u ON u.user_id = n.user_id
        JOIN categories c ON c.category_id = n.category_id
        JOIN departments d ON d.department_id = n.department_id
        WHERE " . implode(' AND ', $where) . "
        ORDER BY n.is_pinned DESC, n.pin_order ASC, n.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$notices = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Load categories for filter dropdown
$categories = $pdo->query("SELECT * FROM categories WHERE is_active = 1")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Campus Notice Board</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=Source+Sans+3:wght@400;600&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Source Sans 3', sans-serif;
            background: #f5f0e8;
            color: #1a1a2e;
        }

        header {
            background: #1a1a2e;
            color: #f5f0e8;
            padding: 20px 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        header h1 {
            font-family: 'Playfair Display', serif;
            font-size: 1.8rem;
            letter-spacing: 1px;
        }

        nav a {
            color: #f5f0e8;
            text-decoration: none;
            margin-left: 24px;
            font-weight: 600;
            font-size: 0.95rem;
            opacity: 0.85;
            transition: opacity 0.2s;
        }

        nav a:hover { opacity: 1; }

        .hero {
            background: #c8a951;
            padding: 40px;
            text-align: center;
        }

        .hero h2 {
            font-family: 'Playfair Display', serif;
            font-size: 2.2rem;
            color: #1a1a2e;
        }

        .hero p {
            margin-top: 8px;
            color: #1a1a2e;
            opacity: 0.8;
        }

        .container {
            max-width: 1000px;
            margin: 40px auto;
            padding: 0 20px;
        }

        /* Search & Filter bar */
        .search-bar {
            background: #fff;
            border-radius: 10px;
            padding: 20px 24px;
            margin-bottom: 30px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.07);
            display: flex;
            gap: 12px;
            align-items: center;
            flex-wrap: wrap;
        }

        .search-bar input[type="text"] {
            flex: 1;
            min-width: 200px;
            padding: 10px 16px;
            border: 2px solid #ddd;
            border-radius: 6px;
            font-size: 0.95rem;
            font-family: inherit;
            transition: border-color 0.2s;
        }

        .search-bar input[type="text"]:focus {
            outline: none;
            border-color: #c8a951;
        }

        .search-bar select {
            padding: 10px 14px;
            border: 2px solid #ddd;
            border-radius: 6px;
            font-size: 0.95rem;
            font-family: inherit;
            color: #1a1a2e;
            background: #fff;
            transition: border-color 0.2s;
        }

        .search-bar select:focus {
            outline: none;
            border-color: #c8a951;
        }

        .search-bar button {
            padding: 10px 24px;
            background: #1a1a2e;
            color: #c8a951;
            border: none;
            border-radius: 6px;
            font-size: 0.95rem;
            font-weight: 700;
            font-family: inherit;
            cursor: pointer;
            transition: background 0.2s;
        }

        .search-bar button:hover { background: #2d2d4e; }

        .clear-link {
            color: #999;
            font-size: 0.88rem;
            text-decoration: none;
        }

        .clear-link:hover { color: #c0392b; }

        .results-info {
            font-size: 0.88rem;
            color: #888;
            margin-bottom: 16px;
        }

        .results-info span { font-weight: 700; color: #1a1a2e; }

        .section-title {
            font-family: 'Playfair Display', serif;
            font-size: 1.5rem;
            margin-bottom: 20px;
            border-left: 4px solid #c8a951;
            padding-left: 12px;
        }

        .notice-card {
            background: #fff;
            border-radius: 8px;
            padding: 24px;
            margin-bottom: 16px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.07);
            border-left: 4px solid #1a1a2e;
            transition: transform 0.2s;
        }

        .notice-card.pinned {
            border-left-color: #c8a951;
            background: #fffdf5;
        }

        .notice-card:hover { transform: translateY(-2px); }

        .notice-card h3 {
            font-size: 1.1rem;
            font-weight: 700;
            margin-bottom: 8px;
        }

        /* Highlight search terms */
        .notice-card h3 mark,
        .notice-card p mark {
            background: #fff3a3;
            color: #1a1a2e;
            border-radius: 2px;
            padding: 0 2px;
        }

        .notice-card p {
            color: #555;
            font-size: 0.95rem;
            line-height: 1.6;
        }

        .notice-meta {
            margin-top: 12px;
            font-size: 0.82rem;
            color: #888;
            display: flex;
            gap: 16px;
            flex-wrap: wrap;
        }

        .badge {
            background: #1a1a2e;
            color: #fff;
            padding: 2px 10px;
            border-radius: 20px;
            font-size: 0.78rem;
        }

        .badge.pinned { background: #c8a951; color: #1a1a2e; }

        .empty {
            text-align: center;
            padding: 60px;
            color: #888;
            background: #fff;
            border-radius: 8px;
        }

        .empty p { margin-bottom: 12px; font-size: 1rem; }

        footer {
            text-align: center;
            padding: 24px;
            background: #1a1a2e;
            color: #f5f0e8;
            font-size: 0.85rem;
            margin-top: 60px;
        }
    </style>
</head>
<body>

<header>
    <h1>🎓 Campus Notice Board</h1>
    <nav>
        <a href="index.php">Notices</a>
        <a href="events.php">Events</a>
        <?php if (isset($_SESSION['user_id'])): ?>
            <a href="my_rsvps.php">My RSVPs</a>
            <?php if (in_array($_SESSION['role'], ['admin','staff'])): ?>
                <a href="admin/dashboard.php">Admin</a>
            <?php endif; ?>
            <a href="logout.php">Logout (<?= htmlspecialchars($_SESSION['full_name']) ?>)</a>
        <?php else: ?>
            <a href="login.php">Login</a>
        <?php endif; ?>
    </nav>
</header>

<div class="hero">
    <h2>University Announcements</h2>
    <p>Stay up to date with the latest notices from all departments</p>
</div>

<div class="container">

    <!-- Search & Filter -->
    <form method="GET" class="search-bar">
        <input type="text" name="search" placeholder="🔍 Search notices..."
               value="<?= htmlspecialchars($search) ?>">
        <select name="category">
            <option value="0">All Categories</option>
            <?php foreach ($categories as $cat): ?>
                <option value="<?= $cat['category_id'] ?>"
                    <?= $category === (int)$cat['category_id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($cat['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <button type="submit">Search</button>
        <?php if ($search || $category): ?>
            <a href="index.php" class="clear-link">✕ Clear</a>
        <?php endif; ?>
    </form>

    <h2 class="section-title">Latest Notices</h2>

    <?php if ($search || $category): ?>
        <p class="results-info">
            Showing <span><?= count($notices) ?></span> result(s)
            <?= $search ? ' for "<span>' . htmlspecialchars($search) . '</span>"' : '' ?>
            <?php if ($category): 
                $cat_name = array_filter($categories, fn($c) => $c['category_id'] == $category);
                $cat_name = reset($cat_name);
            ?>
                in <span><?= htmlspecialchars($cat_name['name']) ?></span>
            <?php endif; ?>
        </p>
    <?php endif; ?>

    <?php if (count($notices) === 0): ?>
        <div class="empty">
            <p>No notices found<?= $search ? ' for "' . htmlspecialchars($search) . '"' : '' ?>.</p>
            <a href="index.php">View all notices</a>
        </div>
    <?php else: ?>
        <?php foreach ($notices as $notice):
            $pinned = $notice['is_pinned'] ? 'pinned' : '';
            // Highlight search terms in title and body
            $title = htmlspecialchars($notice['title']);
            $body  = htmlspecialchars($notice['body']);
            if ($search !== '') {
                $safe = preg_quote(htmlspecialchars($search), '/');
                $title = preg_replace("/($safe)/i", '<mark>$1</mark>', $title);
                $body  = preg_replace("/($safe)/i", '<mark>$1</mark>', $body);
            }
        ?>
        <div class="notice-card <?= $pinned ?>">
            <?php if ($notice['is_pinned']): ?>
                <span class="badge pinned">📌 Pinned</span>
            <?php endif; ?>
            <h3><?= $title ?></h3>
            <p><?= $body ?></p>
            <div class="notice-meta">
                <span>📁 <?= htmlspecialchars($notice['category']) ?></span>
                <span>🏢 <?= htmlspecialchars($notice['department']) ?></span>
                <span>👤 <?= htmlspecialchars($notice['posted_by']) ?></span>
                <span>🗓 <?= date('d M Y', strtotime($notice['created_at'])) ?></span>
            </div>
        </div>
        <?php endforeach; ?>
    <?php endif; ?>

</div>

<footer>
    <p>&copy; <?= date('Y') ?> University Campus Notice Board</p>
</footer>

</body>
</html>
