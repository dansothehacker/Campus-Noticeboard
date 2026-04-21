<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Access Denied — Campus Notice Board</title>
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
            align-items: center;
            justify-content: center;
            text-align: center;
            padding: 40px 20px;
        }
        .code {
            font-family: 'Playfair Display', serif;
            font-size: 6rem;
            color: #c8a951;
            line-height: 1;
        }
        h1 {
            font-family: 'Playfair Display', serif;
            font-size: 1.8rem;
            margin: 16px 0 10px;
        }
        p { color: #666; font-size: 1rem; max-width: 400px; }
        .btn {
            display: inline-block;
            margin-top: 28px;
            padding: 12px 28px;
            background: #1a1a2e;
            color: #c8a951;
            border-radius: 8px;
            font-weight: 600;
            text-decoration: none;
            font-size: 0.95rem;
        }
        .btn:hover { background: #2a2a4e; }
    </style>
</head>
<body>
    <div class="code">403</div>
    <h1>Access Denied</h1>
    <p>You don't have permission to view this page. Please log in with the correct account.</p>
    <a href="../index.php" class="btn">Go to Notice Board</a>
</body>
</html>
