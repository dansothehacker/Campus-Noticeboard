
<?php
session_start();
require '../db.php';
require 'security.php'; 
csrf_verify();           

// Only admin or staff can access
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['admin', 'staff'])) {
    header('Location: ../login.php');
    exit;
}

$message = '';
$type    = '';

// Handle approve/reject actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $post_id   = (int)$_POST['post_id'];
    $post_type = $_POST['post_type'];
    $action    = $_POST['action'];
    $admin_id  = $_SESSION['user_id'];

    if ($post_type === 'notice') {
        $table  = 'notices';
        $id_col = 'notice_id';
    } else {
        $table  = 'events';
        $id_col = 'event_id';
    }

    if ($action === 'approve') {
        $pdo->prepare("UPDATE $table SET status = 'approved', reviewed_by = ?, reviewed_at = NOW() WHERE $id_col = ?")
            ->execute([$admin_id, $post_id]);
        $message = ucfirst($post_type) . ' approved successfully!';
        $type    = 'success';

    } elseif ($action === 'reject') {
        $reason = trim($_POST['reason'] ?? 'No reason provided.');
        $pdo->prepare("UPDATE $table SET status = 'rejected', rejection_reason = ?, reviewed_by = ?, reviewed_at = NOW() WHERE $id_col = ?")
            ->execute([$reason, $admin_id, $post_id]);
        $message = ucfirst($post_type) . ' rejected.';
        $type    = 'error';
    }

    // Log action
    $pdo->prepare("INSERT INTO audit_log (admin_id, action, target_type, target_id, ip_address) VALUES (?, ?, ?, ?, ?)")
        ->execute([$admin_id, $action . '_' . $post_type, $post_type, $post_id, $_SERVER['REMOTE_ADDR']]);
}

// Get pending posts
$pending = $pdo->query("SELECT * FROM vw_pending_posts")->fetchAll(PDO::FETCH_ASSOC);

// Get stats
$stats = [
    'notices'  => $pdo->query("SELECT COUNT(*) FROM notices WHERE status='approved'")->fetchColumn(),
    'events'   => $pdo->query("SELECT COUNT(*) FROM events  WHERE status='approved'")->fetchColumn(),
    'users'    => $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn(),
    'pending'  => count($pending),
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard — Campus Notice Board</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=Source+Sans+3:wght@400;600&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Source Sans 3', sans-serif;
            background: #f0ece2;
            color: #1a1a2e;
            min-height: 100vh;
        }

        header {
            background: #1a1a2e;
            color: #f5f0e8;
            padding: 20px 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        header h1 { font-family: 'Playfair Display', serif; font-size: 1.6rem; }

        nav a {
            color: #f5f0e8;
            text-decoration: none;
            margin-left: 20px;
            font-weight: 600;
            font-size: 0.9rem;
            opacity: 0.8;
        }

        nav a:hover { opacity: 1; }

        .container { max-width: 1100px; margin: 40px auto; padding: 0 20px; }

        .welcome {
            margin-bottom: 30px;
        }

        .welcome h2 {
            font-family: 'Playfair Display', serif;
            font-size: 1.7rem;
            margin-bottom: 4px;
        }

        .welcome p { color: #777; }

        /* Stats */
        .stats {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 16px;
            margin-bottom: 36px;
        }

        .stat-card {
            background: #fff;
            border-radius: 10px;
            padding: 24px;
            text-align: center;
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
            border-top: 4px solid #1a1a2e;
        }

        .stat-card.highlight { border-top-color: #c8a951; }

        .stat-card .number {
            font-family: 'Playfair Display', serif;
            font-size: 2.4rem;
            color: #1a1a2e;
            line-height: 1;
        }

        .stat-card .label {
            font-size: 0.82rem;
            color: #999;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-top: 6px;
        }

        /* Message */
        .message {
            padding: 14px 18px;
            border-radius: 6px;
            margin-bottom: 24px;
            font-weight: 600;
            font-size: 0.93rem;
        }

        .message.success { background: #eafaf1; color: #1e8449; border-left: 4px solid #1e8449; }
        .message.error   { background: #fdecea; color: #c0392b; border-left: 4px solid #c0392b; }

        /* Section title */
        .section-title {
            font-family: 'Playfair Display', serif;
            font-size: 1.3rem;
            margin-bottom: 20px;
            border-left: 4px solid #c8a951;
            padding-left: 12px;
        }

        /* Pending cards */
        .pending-card {
            background: #fff;
            border-radius: 10px;
            padding: 24px;
            margin-bottom: 16px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 20px;
        }

        .pending-info { flex: 1; }

        .pending-info .badge {
            display: inline-block;
            padding: 3px 12px;
            border-radius: 20px;
            font-size: 0.78rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 10px;
        }

        .badge.notice { background: #1a1a2e; color: #fff; }
        .badge.event  { background: #c8a951; color: #1a1a2e; }

        .pending-info h3 { font-size: 1.05rem; margin-bottom: 6px; }

        .pending-meta {
            font-size: 0.83rem;
            color: #888;
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            margin-top: 6px;
        }

        .actions { display: flex; flex-direction: column; gap: 8px; min-width: 160px; }

        .btn {
            padding: 9px 18px;
            border: none;
            border-radius: 6px;
            font-size: 0.88rem;
            font-weight: 700;
            font-family: inherit;
            cursor: pointer;
            transition: background 0.2s;
            text-align: center;
        }

        .btn-approve { background: #1e8449; color: #fff; }
        .btn-approve:hover { background: #176538; }

        .btn-reject { background: #fdecea; color: #c0392b; }
        .btn-reject:hover { background: #fad4d0; }

        .reject-form { display: none; margin-top: 8px; }
        .reject-form input {
            width: 100%;
            padding: 8px 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 0.85rem;
            font-family: inherit;
            margin-bottom: 6px;
        }

        .btn-confirm-reject { background: #c0392b; color: #fff; width: 100%; }
        .btn-confirm-reject:hover { background: #a93226; }

        .empty {
            text-align: center;
            padding: 50px;
            color: #aaa;
            background: #fff;
            border-radius: 10px;
        }

        /* Quick links */
        .quick-links {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
            margin-top: 36px;
        }

        .quick-link-card {
            background: #1a1a2e;
            color: #f5f0e8;
            border-radius: 10px;
            padding: 24px;
            text-decoration: none;
            transition: background 0.2s;
        }

        .quick-link-card:hover { background: #2d2d4e; }

        .quick-link-card h3 {
            font-family: 'Playfair Display', serif;
            font-size: 1.1rem;
            margin-bottom: 6px;
            color: #c8a951;
        }

        .quick-link-card p { font-size: 0.88rem; opacity: 0.7; }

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
    <h1>🎓 Admin Dashboard</h1>
    <nav>
        <a href="../index.php">Notice Board</a>
        <a href="../events.php">Events</a>
        <a href="post_notice.php">Post Notice</a>
        <a href="post_event.php">Post Event</a>
        <a href="../logout.php">Logout (<?= htmlspecialchars($_SESSION['full_name']) ?>)</a>
    </nav>
</header>

<div class="container">

    <div class="welcome">
        <h2>Welcome, <?= htmlspecialchars($_SESSION['full_name']) ?>!</h2>
        <p>Manage notices, events and approvals from here.</p>
    </div>

    <!-- Stats -->
    <div class="stats">
        <div class="stat-card">
            <div class="number"><?= $stats['notices'] ?></div>
            <div class="label">Active Notices</div>
        </div>
        <div class="stat-card">
            <div class="number"><?= $stats['events'] ?></div>
            <div class="label">Upcoming Events</div>
        </div>
        <div class="stat-card">
            <div class="number"><?= $stats['users'] ?></div>
            <div class="label">Registered Users</div>
        </div>
        <div class="stat-card highlight">
            <div class="number"><?= $stats['pending'] ?></div>
            <div class="label">Pending Approval</div>
        </div>
    </div>

    <?php if ($message): ?>
        <div class="message <?= $type ?>"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>

    <!-- Pending approvals -->
    <h2 class="section-title">Pending Approvals</h2>

    <?php if (empty($pending)): ?>
        <div class="empty">
            <p>🎉 No pending posts — you're all caught up!</p>
        </div>
    <?php else: ?>
        <?php foreach ($pending as $post): ?>
        <div class="pending-card">
            <div class="pending-info">
                <span class="badge <?= $post['post_type'] ?>"><?= $post['post_type'] ?></span>
                <h3><?= htmlspecialchars($post['title']) ?></h3>
                <div class="pending-meta">
                    <span>👤 <?= htmlspecialchars($post['submitted_by']) ?></span>
                    <span>✉️ <?= htmlspecialchars($post['submitted_by_email']) ?></span>
                    <span>📁 <?= htmlspecialchars($post['category']) ?></span>
                    <span>🏢 <?= htmlspecialchars($post['department']) ?></span>
                    <span>🗓 <?= date('d M Y', strtotime($post['created_at'])) ?></span>
                </div>
            </div>

            <div class="actions">
                <!-- Approve -->
                <form method="POST">
                    <?= csrf_field() ?>
                    <input type="hidden" name="post_id"   value="<?= $post['post_id'] ?>">
                    <input type="hidden" name="post_type" value="<?= $post['post_type'] ?>">
                    <input type="hidden" name="action"    value="approve">
                    <button type="submit" class="btn btn-approve">✅ Approve</button>
                </form>

                <!-- Reject -->
                <button class="btn btn-reject"
                        onclick="this.nextElementSibling.style.display='block'; this.style.display='none'">
                    ❌ Reject
                </button>
                <form method="POST" class="reject-form">
                    <input type="hidden" name="post_id"   value="<?= $post['post_id'] ?>">
                    <input type="hidden" name="post_type" value="<?= $post['post_type'] ?>">
                    <input type="hidden" name="action"    value="reject">
                    <input type="text"   name="reason"    placeholder="Reason for rejection...">
                    <button type="submit" class="btn btn-confirm-reject">Confirm Reject</button>
                </form>
            </div>
        </div>
        <?php endforeach; ?>
    <?php endif; ?>

    <!-- Quick links -->
    <div class="quick-links">
        <a href="post_notice.php" class="quick-link-card">
            <h3>📢 Post a Notice</h3>
            <p>Create and submit a new campus announcement</p>
        </a>
        <a href="post_event.php" class="quick-link-card">
            <h3>📅 Create an Event</h3>
            <p>Schedule a new campus event with RSVP</p>
        </a>
    </div>

</div>

<footer>
    <p>&copy; <?= date('Y') ?> University Campus Notice Board</p>
</footer>

</body>
</html>