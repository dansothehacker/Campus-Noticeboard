
<?php
session_start();
require '../db.php';
require 'security.php'; 
csrf_verify();           


if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['admin', 'staff'])) {
    header('Location: ../login.php');
    exit;
}

$message = '';
$type    = '';

// Load categories and departments
$categories  = $pdo->query("SELECT * FROM categories  WHERE is_active = 1")->fetchAll(PDO::FETCH_ASSOC);
$departments = $pdo->query("SELECT * FROM departments WHERE is_active = 1")->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title       = trim($_POST['title']);
    $body        = trim($_POST['body']);
    $category_id = (int)$_POST['category_id'];
    $dept_id     = (int)$_POST['department_id'];
    $is_pinned   = isset($_POST['is_pinned']) ? 1 : 0;
    $expires_at  = !empty($_POST['expires_at']) ? $_POST['expires_at'] : null;

    if (empty($title) || empty($body)) {
        $message = 'Title and body are required.';
        $type    = 'error';
    } else {
        $status = $_SESSION['role'] === 'admin' ? 'approved' : 'pending';
        $reviewed_by = $_SESSION['role'] === 'admin' ? $_SESSION['user_id'] : null;
        $reviewed_at = $_SESSION['role'] === 'admin' ? date('Y-m-d H:i:s') : null;

        $pdo->prepare("
            INSERT INTO notices (user_id, category_id, department_id, title, body,
                                 is_pinned, expires_at, status, reviewed_by, reviewed_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ")->execute([
            $_SESSION['user_id'], $category_id, $dept_id,
            $title, $body, $is_pinned, $expires_at,
            $status, $reviewed_by, $reviewed_at
        ]);

        $message = $status === 'approved'
            ? 'Notice posted and published successfully!'
            : 'Notice submitted and awaiting approval.';
        $type = 'success';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Post Notice — Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=Source+Sans+3:wght@400;600&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Source Sans 3', sans-serif; background: #f0ece2; color: #1a1a2e; }

        header {
            background: #1a1a2e; color: #f5f0e8;
            padding: 20px 40px;
            display: flex; justify-content: space-between; align-items: center;
        }
        header h1 { font-family: 'Playfair Display', serif; font-size: 1.6rem; }
        nav a { color: #f5f0e8; text-decoration: none; margin-left: 20px; font-weight: 600; font-size: 0.9rem; opacity: 0.8; }
        nav a:hover { opacity: 1; }

        .container { max-width: 700px; margin: 40px auto; padding: 0 20px; }

        .back-link { display: inline-block; margin-bottom: 24px; color: #1a1a2e; text-decoration: none; font-weight: 600; }
        .back-link:hover { text-decoration: underline; }

        .form-card { background: #fff; border-radius: 12px; padding: 40px; box-shadow: 0 4px 20px rgba(0,0,0,0.07); }

        .form-card h2 { font-family: 'Playfair Display', serif; font-size: 1.6rem; margin-bottom: 6px; }
        .form-card p  { color: #888; font-size: 0.9rem; margin-bottom: 30px; }

        .form-group { margin-bottom: 22px; }

        label {
            display: block; font-weight: 600; font-size: 0.85rem;
            text-transform: uppercase; letter-spacing: 0.5px;
            color: #1a1a2e; margin-bottom: 7px;
        }

        input[type="text"], input[type="datetime-local"],
        select, textarea {
            width: 100%; padding: 12px 14px;
            border: 2px solid #ddd; border-radius: 6px;
            font-size: 0.95rem; font-family: inherit;
            color: #1a1a2e; background: #fff;
            transition: border-color 0.2s;
        }

        input:focus, select:focus, textarea:focus {
            outline: none; border-color: #c8a951;
        }

        textarea { resize: vertical; min-height: 140px; }

        .two-col { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }

        .checkbox-group { display: flex; align-items: center; gap: 10px; }
        .checkbox-group input { width: auto; }
        .checkbox-group label { margin: 0; text-transform: none; font-size: 0.93rem; }

        .message { padding: 14px 18px; border-radius: 6px; margin-bottom: 20px; font-weight: 600; font-size: 0.93rem; }
        .message.success { background: #eafaf1; color: #1e8449; border-left: 4px solid #1e8449; }
        .message.error   { background: #fdecea; color: #c0392b; border-left: 4px solid #c0392b; }

        .btn {
            width: 100%; padding: 14px; background: #1a1a2e; color: #c8a951;
            border: none; border-radius: 6px; font-size: 1rem;
            font-weight: 700; font-family: inherit; cursor: pointer; transition: background 0.2s;
        }
        .btn:hover { background: #2d2d4e; }

        footer { text-align: center; padding: 24px; background: #1a1a2e; color: #f5f0e8; font-size: 0.85rem; margin-top: 60px; }
    </style>
</head>
<body>

<header>
    <h1>🎓 Admin Dashboard</h1>
    <nav>
        <a href="dashboard.php">Dashboard</a>
        <a href="../index.php">Notice Board</a>
        <a href="../logout.php">Logout</a>
    </nav>
</header>

<div class="container">
    <a href="dashboard.php" class="back-link">← Back to Dashboard</a>

    <div class="form-card">
        <h2>📢 Post a Notice</h2>
        <p>Fill in the details below to publish a campus announcement</p>

        <?php if ($message): ?>
            <div class="message <?= $type ?>"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>

        <form method="POST">
            <?= csrf_field() ?>
            <div class="form-group">
                <label>Notice Title</label>
                <input type="text" name="title" placeholder="e.g. Library closure this Friday" required
                       value="<?= isset($_POST['title']) ? htmlspecialchars($_POST['title']) : '' ?>">
            </div>

            <div class="form-group">
                <label>Body / Content</label>
                <textarea name="body" placeholder="Write the full notice here..." required><?= isset($_POST['body']) ? htmlspecialchars($_POST['body']) : '' ?></textarea>
            </div>

            <div class="two-col">
                <div class="form-group">
                    <label>Category</label>
                    <select name="category_id" required>
                        <option value="">— Select category —</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= $cat['category_id'] ?>"><?= htmlspecialchars($cat['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Department</label>
                    <select name="department_id" required>
                        <option value="">— Select department —</option>
                        <?php foreach ($departments as $dept): ?>
                            <option value="<?= $dept['department_id'] ?>"><?= htmlspecialchars($dept['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="form-group">
                <label>Expiry Date (optional)</label>
                <input type="datetime-local" name="expires_at">
            </div>

            <div class="form-group">
                <div class="checkbox-group">
                    <input type="checkbox" id="is_pinned" name="is_pinned" value="1">
                    <label for="is_pinned">📌 Pin this notice to the top of the board</label>
                </div>
            </div>

            <button type="submit" class="btn">📢 Publish Notice</button>
        </form>
    </div>
</div>

<footer><p>&copy; <?= date('Y') ?> University Campus Notice Board</p></footer>
</body>
</html>