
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

$user_id = $_SESSION['user_id'];

// Handle cancellation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel_rsvp'])) {
    $event_id = (int)$_POST['event_id'];
    $pdo->prepare("UPDATE rsvps SET cancelled = 1, cancelled_at = NOW() WHERE user_id = ? AND event_id = ?")
        ->execute([$user_id, $event_id]);
    // Redirect to avoid form resubmission on refresh
    header('Location: my_rsvps.php');
    exit;
}

// Get upcoming RSVPs
$upcoming = $pdo->prepare("
    SELECT e.event_id, e.title, e.description, e.venue,
           e.event_date, e.start_time, e.end_time,
           r.rsvpd_at, r.cancelled, r.cancelled_at,
           c.name AS category, d.name AS department
    FROM rsvps r
    JOIN events e ON e.event_id = r.event_id
    JOIN categories c ON c.category_id = e.category_id
    JOIN departments d ON d.department_id = e.department_id
    WHERE r.user_id = ?
    AND e.event_date >= CURDATE()
    ORDER BY e.event_date ASC
");
$upcoming->execute([$user_id]);
$upcoming_rsvps = $upcoming->fetchAll(PDO::FETCH_ASSOC);

// Get past RSVPs
$past = $pdo->prepare("
    SELECT e.event_id, e.title, e.description, e.venue,
           e.event_date, e.start_time, e.end_time,
           r.rsvpd_at, r.cancelled, r.cancelled_at,
           c.name AS category, d.name AS department
    FROM rsvps r
    JOIN events e ON e.event_id = r.event_id
    JOIN categories c ON c.category_id = e.category_id
    JOIN departments d ON d.department_id = e.department_id
    WHERE r.user_id = ?
    AND e.event_date < CURDATE()
    ORDER BY e.event_date DESC
");
$past->execute([$user_id]);
$past_rsvps = $past->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My RSVPs — Campus Notice Board</title>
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

        .hero {
            background: #1a1a2e;
            border-bottom: 4px solid #c8a951;
            padding: 36px 40px;
            text-align: center;
        }

        .hero h2 {
            font-family: 'Playfair Display', serif;
            font-size: 2rem;
            color: #c8a951;
        }

        .hero p { color: #f5f0e8; opacity: 0.75; margin-top: 6px; }

        .container {
            max-width: 900px;
            margin: 40px auto;
            padding: 0 20px;
            flex: 1;
        }

        .section-title {
            font-family: 'Playfair Display', serif;
            font-size: 1.4rem;
            margin-bottom: 20px;
            border-left: 4px solid #c8a951;
            padding-left: 12px;
        }

        .section-title.past { border-left-color: #bbb; }

        .rsvp-card {
            background: #fff;
            border-radius: 10px;
            margin-bottom: 16px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.07);
            overflow: hidden;
            display: flex;
        }

        .rsvp-card.cancelled { opacity: 0.6; }

        .date-box {
            background: #1a1a2e;
            color: #c8a951;
            padding: 20px 16px;
            min-width: 80px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
        }

        .date-box.past-date { background: #888; color: #fff; }

        .date-box .day {
            font-family: 'Playfair Display', serif;
            font-size: 1.9rem;
            line-height: 1;
        }

        .date-box .month {
            font-size: 0.8rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-top: 4px;
        }

        .rsvp-body {
            padding: 18px 22px;
            flex: 1;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 16px;
        }

        .rsvp-info h3 { font-size: 1.05rem; font-weight: 700; margin-bottom: 6px; }

        .rsvp-meta {
            font-size: 0.83rem;
            color: #888;
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            margin-top: 6px;
        }

        .status-badge {
            display: inline-block;
            padding: 3px 12px;
            border-radius: 20px;
            font-size: 0.78rem;
            font-weight: 700;
        }

        .status-badge.confirmed { background: #eafaf1; color: #1e8449; }
        .status-badge.cancelled { background: #fdecea; color: #c0392b; }
        .status-badge.past      { background: #eee;    color: #666; }

        .rsvp-actions { display: flex; flex-direction: column; align-items: flex-end; gap: 8px; }

        .btn-cancel {
            padding: 8px 16px;
            background: #fdecea;
            color: #c0392b;
            border: none;
            border-radius: 6px;
            font-size: 0.85rem;
            font-weight: 700;
            font-family: inherit;
            cursor: pointer;
            transition: background 0.2s;
        }

        .btn-cancel:hover { background: #fad4d0; }

        .btn-view {
            padding: 8px 16px;
            background: #c8a951;
            color: #1a1a2e;
            border-radius: 6px;
            font-size: 0.85rem;
            font-weight: 700;
            text-decoration: none;
            transition: background 0.2s;
        }

        .btn-view:hover { background: #b8943f; }

        .rsvpd-at {
            font-size: 0.78rem;
            color: #bbb;
        }

        .empty {
            text-align: center;
            padding: 40px;
            color: #aaa;
            background: #fff;
            border-radius: 10px;
            margin-bottom: 16px;
        }

        .empty a {
            display: inline-block;
            margin-top: 12px;
            padding: 10px 24px;
            background: #c8a951;
            color: #1a1a2e;
            border-radius: 6px;
            font-weight: 700;
            text-decoration: none;
        }

        .empty a:hover { background: #b8943f; }

        .divider { margin: 36px 0; border: none; border-top: 2px dashed #ddd; }

        /* Cancellation confirmation modal */
        .modal-overlay {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0,0,0,0.45);
            z-index: 100;
            align-items: center;
            justify-content: center;
        }

        .modal-overlay.active { display: flex; }

        .modal {
            background: #fff;
            border-radius: 12px;
            padding: 32px 28px;
            max-width: 420px;
            width: 90%;
            text-align: center;
            box-shadow: 0 8px 32px rgba(0,0,0,0.18);
        }

        .modal h3 {
            font-family: 'Playfair Display', serif;
            font-size: 1.3rem;
            margin-bottom: 10px;
            color: #1a1a2e;
        }

        .modal p { color: #555; font-size: 0.95rem; margin-bottom: 24px; }

        .modal-actions { display: flex; gap: 12px; justify-content: center; }

        .modal-actions .btn-confirm {
            padding: 10px 24px;
            background: #c0392b;
            color: #fff;
            border: none;
            border-radius: 6px;
            font-weight: 700;
            font-family: inherit;
            font-size: 0.9rem;
            cursor: pointer;
        }

        .modal-actions .btn-confirm:hover { background: #a93226; }

        .modal-actions .btn-back {
            padding: 10px 24px;
            background: #f0ebe0;
            color: #1a1a2e;
            border: none;
            border-radius: 6px;
            font-weight: 700;
            font-family: inherit;
            font-size: 0.9rem;
            cursor: pointer;
        }

        .modal-actions .btn-back:hover { background: #e0d9cc; }

        footer {
            text-align: center;
            padding: 24px;
            background: #1a1a2e;
            color: #f5f0e8;
            font-size: 0.85rem;
            margin-top: 40px;
        }

        @media (max-width: 600px) {
            header { flex-direction: column; gap: 12px; text-align: center; padding: 16px 20px; }
            nav a { margin-left: 12px; }
            .rsvp-body { flex-direction: column; align-items: flex-start; }
            .rsvp-actions { flex-direction: row; width: 100%; justify-content: flex-start; }
            .hero { padding: 24px 20px; }
        }
    </style>
</head>
<body>

<header>
    <h1>🎓 Campus Notice Board</h1>
        <nav>
            <a href="index.php">Notices</a>
            <a href="events.php">Events</a>
            <a href="my_rsvps.php">My RSVPs</a>
            <?php if (in_array($_SESSION['role'], ['admin','staff'])): ?>
                <a href="admin/dashboard.php">Admin</a>
            <?php endif; ?>
            <a href="logout.php">Logout (<?= htmlspecialchars($_SESSION['full_name']) ?>)</a>
        </nav>
    </header>
</header>

<div class="hero">
    <h2>My RSVPs</h2>
    <p>All events you have registered for</p>
</div>

<div class="container">

    <!-- Upcoming RSVPs -->
    <h2 class="section-title">Upcoming Events</h2>

    <?php if (empty($upcoming_rsvps)): ?>
        <div class="empty">
            <p>You have no upcoming RSVPs.</p>
            <a href="events.php">Browse Events</a>
        </div>
    <?php else: ?>
        <?php foreach ($upcoming_rsvps as $r):
            $date     = new DateTime($r['event_date']);
            $day      = $date->format('j');
            $month    = $date->format('M');
            $time     = date('g:i A', strtotime($r['start_time']));
            $time    .= $r['end_time'] ? ' – ' . date('g:i A', strtotime($r['end_time'])) : '';
            $isCancelled = (bool)$r['cancelled'];
        ?>
        <div class="rsvp-card <?= $isCancelled ? 'cancelled' : '' ?>">
            <div class="date-box">
                <span class="day"><?= $day ?></span>
                <span class="month"><?= $month ?></span>
            </div>
            <div class="rsvp-body">
                <div class="rsvp-info">
                    <h3><?= htmlspecialchars($r['title']) ?></h3>
                    <div class="rsvp-meta">
                        <span>📍 <?= htmlspecialchars($r['venue']) ?></span>
                        <span>🕐 <?= $time ?></span>
                        <span>🏷️ <?= htmlspecialchars($r['category']) ?></span>
                        <span>🏛️ <?= htmlspecialchars($r['department']) ?></span>
                    </div>
                    <div style="margin-top: 10px;">
                        <?php if ($isCancelled): ?>
                            <span class="status-badge cancelled">Cancelled</span>
                            <span class="rsvpd-at" style="margin-left: 8px;">
                                Cancelled <?= date('d M Y', strtotime($r['cancelled_at'])) ?>
                            </span>
                        <?php else: ?>
                            <span class="status-badge confirmed">Confirmed</span>
                            <span class="rsvpd-at" style="margin-left: 8px;">
                                RSVP'd <?= date('d M Y', strtotime($r['rsvpd_at'])) ?>
                            </span>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="rsvp-actions">
                    <a href="event.php?id=<?= $r['event_id'] ?>" class="btn-view">View Event</a>
                    <?php if (!$isCancelled): ?>
                        <button
                            class="btn-cancel"
                            onclick="confirmCancel(<?= $r['event_id'] ?>, '<?= htmlspecialchars(addslashes($r['title'])) ?>')"
                        >Cancel RSVP</button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    <?php endif; ?>

    <hr class="divider">

    <!-- Past RSVPs -->
    <h2 class="section-title past">Past Events</h2>

    <?php if (empty($past_rsvps)): ?>
        <div class="empty">
            <p>No past events to show.</p>
        </div>
    <?php else: ?>
        <?php foreach ($past_rsvps as $r):
            $date    = new DateTime($r['event_date']);
            $day     = $date->format('j');
            $month   = $date->format('M');
            $time    = date('g:i A', strtotime($r['start_time']));
            $time   .= $r['end_time'] ? ' – ' . date('g:i A', strtotime($r['end_time'])) : '';
            $isCancelled = (bool)$r['cancelled'];
        ?>
        <div class="rsvp-card <?= $isCancelled ? 'cancelled' : '' ?>">
            <div class="date-box past-date">
                <span class="day"><?= $day ?></span>
                <span class="month"><?= $month ?></span>
            </div>
            <div class="rsvp-body">
                <div class="rsvp-info">
                    <h3><?= htmlspecialchars($r['title']) ?></h3>
                    <div class="rsvp-meta">
                        <span>📍 <?= htmlspecialchars($r['venue']) ?></span>
                        <span>🕐 <?= $time ?></span>
                        <span>🏷️ <?= htmlspecialchars($r['category']) ?></span>
                        <span>🏛️ <?= htmlspecialchars($r['department']) ?></span>
                    </div>
                    <div style="margin-top: 10px;">
                        <?php if ($isCancelled): ?>
                            <span class="status-badge cancelled">Cancelled</span>
                        <?php else: ?>
                            <span class="status-badge past">Attended</span>
                            <span class="rsvpd-at" style="margin-left: 8px;">
                                RSVP'd <?= date('d M Y', strtotime($r['rsvpd_at'])) ?>
                            </span>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="rsvp-actions">
                    <a href="event.php?id=<?= $r['event_id'] ?>" class="btn-view">View Event</a>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    <?php endif; ?>

</div>

<!-- Cancellation confirmation modal -->
<div class="modal-overlay" id="cancelModal">
    <div class="modal">
        <h3>Cancel RSVP?</h3>
        <p id="modalEventName"></p>
        <form method="POST" action="my_rsvps.php">
            <?= csrf_field() ?>
            <input type="hidden" name="cancel_rsvp" value="1">
            <input type="hidden" name="event_id" id="modalEventId">
            <div class="modal-actions">
                <button type="button" class="btn-back" onclick="closeModal()">Go Back</button>
                <button type="submit" class="btn-confirm">Yes, Cancel</button>
            </div>
        </form>
    </div>
</div>

<footer>
    &copy; <?= date('Y') ?> University Campus Notice Board &mdash; All rights reserved.
</footer>

<script>
    function confirmCancel(eventId, eventTitle) {
        document.getElementById('modalEventId').value   = eventId;
        document.getElementById('modalEventName').textContent =
            'Are you sure you want to cancel your RSVP for "' + eventTitle + '"?';
        document.getElementById('cancelModal').classList.add('active');
    }

    function closeModal() {
        document.getElementById('cancelModal').classList.remove('active');
    }

    // Close modal when clicking outside
    document.getElementById('cancelModal').addEventListener('click', function(e) {
        if (e.target === this) closeModal();
    });
</script>

</body>
</html>
