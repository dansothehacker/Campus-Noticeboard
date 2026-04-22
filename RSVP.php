
<?php
session_start();
require 'db.php';
require 'security.php'; 
csrf_verify();          

// Must be logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$event_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$user_id  = $_SESSION['user_id'];
$message  = '';
$type     = '';

// Get event details
$stmt = $pdo->prepare("SELECT * FROM events WHERE event_id = ? AND status = 'approved'");
$stmt->execute([$event_id]);
$event = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$event) {
    header('Location: events.php');
    exit;
}

// Check if already RSVP'd
$stmt = $pdo->prepare("SELECT * FROM rsvps WHERE user_id = ? AND event_id = ?");
$stmt->execute([$user_id, $event_id]);
$existing_rsvp = $stmt->fetch(PDO::FETCH_ASSOC);

// Handle RSVP or cancellation
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {

        if ($_POST['action'] === 'rsvp' && !$existing_rsvp) {
            // Check capacity
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM rsvps WHERE event_id = ? AND cancelled = 0");
            $stmt->execute([$event_id]);
            $count = $stmt->fetchColumn();

            if ($event['capacity'] > 0 && $count >= $event['capacity']) {
                $message = 'Sorry, this event is fully booked.';
                $type    = 'error';
            } else {
                $pdo->prepare("INSERT INTO rsvps (user_id, event_id) VALUES (?, ?)")
                    ->execute([$user_id, $event_id]);
                $message = 'You have successfully RSVP\'d for this event!';
                $type    = 'success';
                // Refresh RSVP status
                $stmt = $pdo->prepare("SELECT * FROM rsvps WHERE user_id = ? AND event_id = ?");
                $stmt->execute([$user_id, $event_id]);
                $existing_rsvp = $stmt->fetch(PDO::FETCH_ASSOC);
            }

        } elseif ($_POST['action'] === 'cancel' && $existing_rsvp) {
            $pdo->prepare("UPDATE rsvps SET cancelled = 1, cancelled_at = NOW() WHERE user_id = ? AND event_id = ?")
                ->execute([$user_id, $event_id]);
            $message = 'Your RSVP has been cancelled.';
            $type    = 'info';
            $existing_rsvp['cancelled'] = 1;
        }
    }
}

// Get current RSVP count
$stmt = $pdo->prepare("SELECT COUNT(*) FROM rsvps WHERE event_id = ? AND cancelled = 0");
$stmt->execute([$event_id]);
$rsvp_count = $stmt->fetchColumn();
$seats_left = $event['capacity'] > 0 ? $event['capacity'] - $rsvp_count : null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>RSVP — <?= htmlspecialchars($event['title']) ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=Source+Sans+3:wght@400;600&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Source Sans 3', sans-serif;
            background: #f5f0e8;
            color: #1a1a2e;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        header {
            background: #1a1a2e;
            color: #f5f0e8;
            padding: 20px 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        header h1 { font-family: 'Playfair Display', serif; font-size: 1.8rem; }

        nav a {
            color: #f5f0e8;
            text-decoration: none;
            margin-left: 24px;
            font-weight: 600;
            font-size: 0.95rem;
            opacity: 0.85;
        }

        nav a:hover { opacity: 1; }

        .container {
            max-width: 700px;
            margin: 50px auto;
            padding: 0 20px;
            flex: 1;
        }

        .back-link {
            display: inline-block;
            margin-bottom: 24px;
            color: #1a1a2e;
            text-decoration: none;
            font-weight: 600;
            font-size: 0.9rem;
        }

        .back-link:hover { text-decoration: underline; }

        .event-card {
            background: #fff;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
        }

        .event-header {
            background: #1a1a2e;
            color: #fff;
            padding: 32px;
        }

        .event-header .date-tag {
            background: #c8a951;
            color: #1a1a2e;
            display: inline-block;
            padding: 4px 14px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 700;
            margin-bottom: 14px;
        }

        .event-header h2 {
            font-family: 'Playfair Display', serif;
            font-size: 1.8rem;
            margin-bottom: 8px;
        }

        .event-header p { opacity: 0.75; font-size: 0.95rem; }

        .event-details {
            padding: 28px 32px;
            border-bottom: 1px solid #eee;
        }

        .detail-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
        }

        .detail-item label {
            display: block;
            font-size: 0.78rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #999;
            margin-bottom: 4px;
        }

        .detail-item span {
            font-size: 0.97rem;
            font-weight: 600;
            color: #1a1a2e;
        }

        .rsvp-section {
            padding: 28px 32px;
        }

        .rsvp-section h3 {
            font-family: 'Playfair Display', serif;
            font-size: 1.2rem;
            margin-bottom: 16px;
        }

        .message {
            padding: 14px 18px;
            border-radius: 6px;
            margin-bottom: 20px;
            font-size: 0.93rem;
            font-weight: 600;
        }

        .message.success { background: #eafaf1; color: #1e8449; border-left: 4px solid #1e8449; }
        .message.error   { background: #fdecea; color: #c0392b; border-left: 4px solid #c0392b; }
        .message.info    { background: #eaf4fb; color: #1a6fa0; border-left: 4px solid #1a6fa0; }

        .seats-bar {
            background: #eee;
            border-radius: 20px;
            height: 8px;
            margin-bottom: 20px;
            overflow: hidden;
        }

        .seats-fill {
            background: #c8a951;
            height: 100%;
            border-radius: 20px;
        }

        .seats-label {
            font-size: 0.88rem;
            color: #777;
            margin-bottom: 20px;
        }

        .btn {
            padding: 14px 32px;
            border: none;
            border-radius: 6px;
            font-size: 1rem;
            font-weight: 700;
            font-family: inherit;
            cursor: pointer;
            transition: background 0.2s;
        }

        .btn-rsvp {
            background: #c8a951;
            color: #1a1a2e;
        }

        .btn-rsvp:hover { background: #b8943f; }

        .btn-cancel {
            background: #eee;
            color: #555;
        }

        .btn-cancel:hover { background: #ddd; }

        .already-rsvpd {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: #eafaf1;
            color: #1e8449;
            padding: 12px 20px;
            border-radius: 6px;
            font-weight: 600;
            margin-bottom: 16px;
        }

        footer {
            text-align: center;
            padding: 24px;
            background: #1a1a2e;
            color: #f5f0e8;
            font-size: 0.85rem;
            margin-top: 40px;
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
            <a href="logout.php">Logout (<?= htmlspecialchars($_SESSION['full_name']) ?>)</a>
        <?php else: ?>
            <a href="login.php">Login</a>
        <?php endif; ?>
    </nav>
</header>

<div class="container">
    <a href="events.php" class="back-link">← Back to Events</a>

    <div class="event-card">
        <div class="event-header">
            <div class="date-tag">
                <?= date('l, d F Y', strtotime($event['event_date'])) ?>
            </div>
            <h2><?= htmlspecialchars($event['title']) ?></h2>
            <p><?= htmlspecialchars($event['description']) ?></p>
        </div>

        <div class="event-details">
            <div class="detail-grid">
                <div class="detail-item">
                    <label>📍 Venue</label>
                    <span><?= htmlspecialchars($event['venue']) ?></span>
                </div>
                <div class="detail-item">
                    <label>🕐 Time</label>
                    <span>
                        <?= date('g:i A', strtotime($event['start_time'])) ?>
                        <?= $event['end_time'] ? ' – ' . date('g:i A', strtotime($event['end_time'])) : '' ?>
                    </span>
                </div>
                <div class="detail-item">
                    <label>👥 Capacity</label>
                    <span><?= $event['capacity'] > 0 ? $event['capacity'] . ' seats' : 'Unlimited' ?></span>
                </div>
                <div class="detail-item">
                    <label>✅ RSVPs</label>
                    <span><?= $rsvp_count ?> registered</span>
                </div>
            </div>
        </div>

        <div class="rsvp-section">
            <h3>Your RSVP</h3>

            <?php if ($message): ?>
                <div class="message <?= $type ?>"><?= htmlspecialchars($message) ?></div>
            <?php endif; ?>

            <?php if ($seats_left !== null): ?>
                <?php $pct = min(100, ($rsvp_count / $event['capacity']) * 100) ?>
                <div class="seats-bar">
                    <div class="seats-fill" style="width:<?= $pct ?>%"></div>
                </div>
                <div class="seats-label"><?= $seats_left ?> seats remaining out of <?= $event['capacity'] ?></div>
            <?php endif; ?>

            <?php if ($existing_rsvp && !$existing_rsvp['cancelled']): ?>
                <div class="already-rsvpd">✅ You are registered for this event!</div>
                <form method="POST">
                    <input type="hidden" name="action" value="cancel">
                    <button type="submit" class="btn btn-cancel">Cancel my RSVP</button>
                </form>

            <?php elseif ($event['rsvp_enabled'] && ($event['capacity'] == 0 || $seats_left > 0)): ?>
                <p style="margin-bottom:16px; color:#555;">
                    Confirm your attendance by clicking the button below.
                </p>
                <form method="POST">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="rsvp">
                    <button type="submit" class="btn btn-rsvp">✅ Confirm RSVP</button>
                </form>

            <?php else: ?>
                <p style="color:#c0392b; font-weight:600;">This event is fully booked.</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<footer>
    <p>&copy; <?= date('Y') ?> University Campus Notice Board</p>
</footer>

</body>
</html>