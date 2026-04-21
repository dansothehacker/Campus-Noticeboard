<?php require 'db.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Campus Events</title>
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
            background: #1a1a2e;
            padding: 40px;
            text-align: center;
            border-bottom: 4px solid #c8a951;
        }

        .hero h2 {
            font-family: 'Playfair Display', serif;
            font-size: 2.2rem;
            color: #c8a951;
        }

        .hero p {
            margin-top: 8px;
            color: #f5f0e8;
            opacity: 0.8;
        }

        .container {
            max-width: 1000px;
            margin: 40px auto;
            padding: 0 20px;
        }

        .section-title {
            font-family: 'Playfair Display', serif;
            font-size: 1.5rem;
            margin-bottom: 24px;
            border-left: 4px solid #c8a951;
            padding-left: 12px;
        }

        .event-card {
            background: #fff;
            border-radius: 8px;
            margin-bottom: 20px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.07);
            overflow: hidden;
            display: flex;
            transition: transform 0.2s;
        }

        .event-card:hover { transform: translateY(-2px); }

        .event-date-box {
            background: #1a1a2e;
            color: #c8a951;
            padding: 20px;
            min-width: 90px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
        }

        .event-date-box .day {
            font-family: 'Playfair Display', serif;
            font-size: 2rem;
            line-height: 1;
        }

        .event-date-box .month {
            font-size: 0.85rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-top: 4px;
        }

        .event-body {
            padding: 20px 24px;
            flex: 1;
        }

        .event-body h3 {
            font-size: 1.15rem;
            font-weight: 700;
            margin-bottom: 8px;
        }

        .event-body p {
            color: #555;
            font-size: 0.93rem;
            line-height: 1.6;
            margin-bottom: 12px;
        }

        .event-meta {
            font-size: 0.83rem;
            color: #777;
            display: flex;
            flex-wrap: wrap;
            gap: 14px;
        }

        .rsvp-btn {
            display: inline-block;
            margin-top: 12px;
            background: #c8a951;
            color: #1a1a2e;
            padding: 8px 20px;
            border-radius: 4px;
            text-decoration: none;
            font-weight: 600;
            font-size: 0.9rem;
            transition: background 0.2s;
        }

        .rsvp-btn:hover { background: #b8943f; }

        .seats {
            display: inline-block;
            margin-top: 12px;
            margin-left: 12px;
            font-size: 0.85rem;
            color: #888;
        }

        .full {
            display: inline-block;
            margin-top: 12px;
            background: #ddd;
            color: #666;
            padding: 8px 20px;
            border-radius: 4px;
            font-size: 0.9rem;
        }

        .empty {
            text-align: center;
            padding: 60px;
            color: #888;
        }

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
        <a href="login.php">Login</a>
    </nav>
</header>

<div class="hero">
    <h2>Upcoming Events</h2>
    <p>Browse and RSVP to events happening on campus</p>
</div>

<div class="container">
    <h2 class="section-title">Events This Season</h2>

    <?php
    $stmt = $pdo->query("SELECT DISTINCT event_id, title, description, venue, event_date, start_time, end_time, capacity, rsvp_enabled, created_by, category, department, rsvp_count, seats_remaining FROM vw_upcoming_events");
    $events = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (count($events) === 0) {
        echo '<div class="empty"><p>No upcoming events at this time.</p></div>';
    } else {
        foreach ($events as $event) {
            $day   = date('d', strtotime($event['event_date']));
            $month = date('M', strtotime($event['event_date']));
            $start = date('g:i A', strtotime($event['start_time']));
            $end   = $event['end_time'] ? ' – ' . date('g:i A', strtotime($event['end_time'])) : '';
            $seats = (int)$event['seats_remaining'];
            $capacity = (int)$event['capacity'];

            echo '<div class="event-card">';
            echo '<div class="event-date-box">';
            echo '<span class="day">' . $day . '</span>';
            echo '<span class="month">' . $month . '</span>';
            echo '</div>';
            echo '<div class="event-body">';
            echo '<h3>' . htmlspecialchars($event['title']) . '</h3>';
            echo '<p>' . htmlspecialchars($event['description']) . '</p>';
            echo '<div class="event-meta">';
            echo '<span>📍 ' . htmlspecialchars($event['venue']) . '</span>';
            echo '<span>🕐 ' . $start . $end . '</span>';
            echo '<span>📁 ' . htmlspecialchars($event['category']) . '</span>';
            echo '<span>🏢 ' . htmlspecialchars($event['department']) . '</span>';
            echo '</div>';

            if ($event['rsvp_enabled']) {
                if ($capacity == 0 || $seats > 0) {
                    echo '<a href="rsvp.php?id=' . $event['event_id'] . '" class="rsvp-btn">RSVP Now</a>';
                    if ($capacity > 0) {
                        echo '<span class="seats">' . $seats . ' seats remaining</span>';
                    }
                } else {
                    echo '<span class="full">Event Full</span>';
                }
            }

            echo '</div></div>';
        }
    }
    ?>
</div>

<footer>
    <p>&copy; <?= date('Y') ?> University Campus Notice Board</p>
</footer>

</body>
</html>
