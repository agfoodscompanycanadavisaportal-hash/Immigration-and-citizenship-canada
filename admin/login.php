<?php
/**
 * IRCC Portal - Admin Login Page
 * Handles authentication for the admin panel.
 */

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

// Already logged in? Redirect.
$existing = auth_get();
if ($existing) {
    if ($existing['role'] === 'admin') {
        header('Location: /admin/index.php');
        exit;
    }
}

$error = '';
$expired = isset($_GET['expired']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!$email || !$password) {
        $error = 'Please enter your email and password.';
    } else {
        $result = auth_login($email, $password);
        if ($result) {
            if ($result['role'] === 'admin') {
                header('Location: /admin/index.php');
                exit;
            } else {
                // If a normal user tries to login to admin portal
                auth_logout();
                $error = 'Access denied. You do not have administrator privileges.';
            }
        } else {
            $error = 'Invalid email address or password. Please try again.';
        }
    }
}

$pageTitle = 'Admin Login — IRCC Canada';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Login - IRCC Management</title>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap">
  <style>
    body { font-family: 'Inter', sans-serif; background: #0f172a; color: #1f2937; min-height: 100vh; display: flex; align-items: center; justify-content: center; margin: 0; }
    .login-card { background: #fff; padding: 40px; border-radius: 12px; box-shadow: 0 10px 25px rgba(0,0,0,0.5); width: 100%; max-width: 400px; }
    .logo { text-align: center; margin-bottom: 30px; }
    .logo h1 { font-size: 1.5rem; color: #0f172a; margin: 0; }
    .logo p { color: #64748b; font-size: 0.9rem; margin-top: 5px; }
    .form-group { margin-bottom: 20px; }
    .form-group label { display: block; font-size: 0.85rem; font-weight: 600; color: #374151; margin-bottom: 8px; }
    .form-group input { width: 100%; padding: 12px; border: 1px solid #e2e8f0; border-radius: 8px; font-size: 1rem; box-sizing: border-box; }
    .form-group input:focus { outline: none; border-color: #c8102e; box-shadow: 0 0 0 3px rgba(200,16,46,.1); }
    .btn { display: block; width: 100%; padding: 12px; background: #c8102e; color: #fff; border: none; border-radius: 8px; font-size: 1rem; font-weight: 600; cursor: pointer; transition: background 0.2s; }
    .btn:hover { background: #990c22; }
    .alert { padding: 12px; border-radius: 8px; margin-bottom: 20px; font-size: 0.9rem; }
    .alert-error { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; }
    .alert-yellow { background: #fef9c3; border: 1px solid #fef08a; color: #854d0e; }
  </style>
</head>
<body>

<div class="login-card">
    <div class="logo">
        <h1>IRCC Admin</h1>
        <p>Sign in to the management panel</p>
    </div>

    <?php if ($expired): ?>
      <div class="alert alert-yellow">Your session has expired. Please sign in again.</div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST" action="/admin/login.php">
        <div class="form-group">
            <label for="email">Admin Email</label>
            <input type="email" id="email" name="email" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required autofocus>
        </div>
        <div class="form-group">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" required>
        </div>
        <button type="submit" class="btn">Sign In to Admin Panel</button>
    </form>
    
    <div style="text-align: center; margin-top: 20px;">
        <a href="/" style="color: #64748b; text-decoration: none; font-size: 0.85rem;">&larr; Return to Website</a>
    </div>
</div>

</body>
</html>
