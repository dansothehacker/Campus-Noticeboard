
<?php
session_start();
require 'db.php';
require 'security.php'; 
csrf_verify();         
$error   = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name']);
    $email     = trim($_POST['email']);
    $password  = $_POST['password'];
    $confirm   = $_POST['confirm_password'];

    // Basic validation
    if (empty($full_name) || empty($email) || empty($password)) {
        $error = 'All fields are required.';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters.';
    } else {
        // Check if email already exists
        $stmt = $pdo->prepare("SELECT user_id FROM users WHERE email = ?");
        $stmt->execute([$email]);

        if ($stmt->fetch()) {
            $error = 'An account with this email already exists.';
        } else {
            // Create the account
            $hash = password_hash($password, PASSWORD_BCRYPT);
            $stmt = $pdo->prepare("
                INSERT INTO users (full_name, email, password_hash, role, is_verified, is_active)
                VALUES (?, ?, ?, 'student', 1, 1)
            ");
            $stmt->execute([$full_name, $email, $hash]);

            $success = 'Account created successfully! You can now log in.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register — Campus Notice Board</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=Source+Sans+3:wght@400;600&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Source Sans 3', sans-serif;
            background: #1a1a2e;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        header {
            background: #111120;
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
        }

        nav a:hover { opacity: 1; }

        .register-wrapper {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 60px 20px;
        }

        .register-box {
            background: #f5f0e8;
            border-radius: 12px;
            padding: 48px 40px;
            width: 100%;
            max-width: 440px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.4);
        }

        .register-box h2 {
            font-family: 'Playfair Display', serif;
            font-size: 1.9rem;
            color: #1a1a2e;
            margin-bottom: 6px;
        }

        .register-box p {
            color: #777;
            font-size: 0.92rem;
            margin-bottom: 32px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        label {
            display: block;
            font-weight: 600;
            font-size: 0.88rem;
            color: #1a1a2e;
            margin-bottom: 6px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        input[type="text"],
        input[type="email"],
        input[type="password"] {
            width: 100%;
            padding: 12px 14px;
            border: 2px solid #ddd;
            border-radius: 6px;
            font-size: 0.95rem;
            font-family: inherit;
            background: #fff;
            color: #1a1a2e;
            transition: border-color 0.2s;
        }

        input:focus {
            outline: none;
            border-color: #c8a951;
        }

        .error {
            background: #fdecea;
            color: #c0392b;
            padding: 12px 16px;
            border-radius: 6px;
            font-size: 0.9rem;
            margin-bottom: 20px;
            border-left: 4px solid #c0392b;
        }

        .success {
            background: #eafaf1;
            color: #1e8449;
            padding: 12px 16px;
            border-radius: 6px;
            font-size: 0.9rem;
            margin-bottom: 20px;
            border-left: 4px solid #1e8449;
        }

        .btn {
            width: 100%;
            padding: 14px;
            background: #1a1a2e;
            color: #c8a951;
            border: none;
            border-radius: 6px;
            font-size: 1rem;
            font-weight: 700;
            font-family: inherit;
            cursor: pointer;
            transition: background 0.2s;
            letter-spacing: 0.5px;
        }

        .btn:hover { background: #2d2d4e; }

        .login-link {
            text-align: center;
            margin-top: 20px;
            font-size: 0.9rem;
            color: #777;
        }

        .login-link a {
            color: #1a1a2e;
            font-weight: 700;
            text-decoration: none;
        }

        .login-link a:hover { text-decoration: underline; }

        footer {
            text-align: center;
            padding: 20px;
            color: #f5f0e8;
            font-size: 0.85rem;
            opacity: 0.5;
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

<div class="register-wrapper">
    <div class="register-box">
        <h2>Create Account</h2>
        <p>Register to access campus events and notices</p>

        <?php if ($error): ?>
            <div class="error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="success">
                <?= htmlspecialchars($success) ?>
                <br><a href="login.php" style="color:#1e8449;font-weight:700;">Click here to login →</a>
            </div>
        <?php endif; ?>

        <?php if (!$success): ?>
        <form method="POST">
            <?= csrf_field() ?>
            <div class="form-group">
                <label for="full_name">Full Name</label>
                <input type="text" id="full_name" name="full_name"
                       placeholder="e.g. Danai Mwangi" required
                       value="<?= isset($_POST['full_name']) ? htmlspecialchars($_POST['full_name']) : '' ?>">
            </div>
            <div class="form-group">
                <label for="email">Email Address</label>
                <input type="email" id="email" name="email"
                       placeholder="you@university.ac" required
                       value="<?= isset($_POST['email']) ? htmlspecialchars($_POST['email']) : '' ?>">
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password"
                       placeholder="At least 6 characters" required>
            </div>
            <div class="form-group">
                <label for="confirm_password">Confirm Password</label>
                <input type="password" id="confirm_password" name="confirm_password"
                       placeholder="Repeat your password" required>
            </div>
            <button type="submit" class="btn">Create Account</button>
        </form>
        <?php endif; ?>

        <div class="login-link">
            Already have an account? <a href="login.php">Sign in here</a>
        </div>
    </div>
</div>

<footer>
    <p>&copy; <?= date('Y') ?> University Campus Notice Board</p>
</footer>

</body>
</html>