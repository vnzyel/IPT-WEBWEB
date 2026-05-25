<?php
// ============================================================
//  CHANGE PASSWORD — admin/admin_users.php
// ============================================================

session_start();
require_once __DIR__ . '/../db.php';

$pdo = getDB();

// ── AUTH GUARD ────────────────────────────────────────────
if (!isset($_SESSION['admin_id'])) {
    header('Location: index.php');
    exit;
}

$currentAdminId = $_SESSION['admin_id'];
$success = '';
$error   = '';

// ── CHANGE PASSWORD ───────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $error = 'Invalid request. Please refresh and try again.';
    } else {
        $currentPw = $_POST['current_password'] ?? '';
        $newPw     = $_POST['new_password'] ?? '';
        $confirmPw = $_POST['confirm_password'] ?? '';

        if (empty($currentPw) || empty($newPw) || empty($confirmPw)) {
            $error = 'All fields are required.';
        } elseif (strlen($newPw) < 8) {
            $error = 'New password must be at least 8 characters.';
        } elseif ($newPw !== $confirmPw) {
            $error = 'New passwords do not match.';
        } else {
            $stmt = $pdo->prepare('SELECT * FROM admins WHERE id = ?');
            $stmt->execute([$currentAdminId]);
            $admin = $stmt->fetch();

            if (!$admin || !password_verify($currentPw, $admin['password'])) {
                $error = 'Current password is incorrect.';
            } else {
                $hashed = password_hash($newPw, PASSWORD_DEFAULT);
                $pdo->prepare('UPDATE admins SET password = ? WHERE id = ?')
                    ->execute([$hashed, $currentAdminId]);
                $success = 'Password updated successfully.';
            }
        }
    }
}

// Sidebar badge counts
$newMessages  = $pdo->query("SELECT COUNT(*) FROM contact_messages WHERE status='new'")->fetchColumn();
$newBookings  = $pdo->query("SELECT COUNT(*) FROM bookings WHERE status='pending'")->fetchColumn();
$newInquiries = $pdo->query("SELECT COUNT(*) FROM inquiries WHERE status='new'")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Change Password — Mercedes Tourism Connect</title>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<style>
  *, *::before, *::after { margin:0; padding:0; box-sizing:border-box; }
  :root {
    --bg:#f0f4f8; --sidebar:#0a3d62; --accent:#1a7fd4;
    --surface:#fff; --text:#1a1a2e; --muted:#64748b;
    --border:#e2e8f0; --radius:12px;
    --shadow:0 2px 12px rgba(0,0,0,0.07);
  }
  body { font-family:'DM Sans',sans-serif; background:var(--bg); color:var(--text); min-height:100vh; }

  /* SIDEBAR */
  .sidebar { position:fixed; top:0; left:0; width:220px; height:100vh; background:var(--sidebar); color:#fff; padding:28px 0; display:flex; flex-direction:column; overflow-y:auto; z-index:100; }
  .sidebar .brand { padding:0 24px 24px; font-size:1rem; font-weight:700; border-bottom:1px solid rgba(255,255,255,0.1); margin-bottom:8px; }
  .sidebar .brand small { font-weight:400; opacity:0.7; display:block; margin-top:2px; font-size:0.78rem; }
  .sidebar a { display:flex; align-items:center; justify-content:space-between; padding:11px 24px; color:rgba(255,255,255,0.75); text-decoration:none; font-size:0.88rem; transition:background 0.2s; }
  .sidebar a:hover, .sidebar a.active { background:rgba(255,255,255,0.12); color:#fff; }
  .sbadge { background:#e74c3c; color:#fff; border-radius:20px; font-size:0.7rem; padding:1px 7px; }
  .sidebar .logout { margin-top:auto; border-top:1px solid rgba(255,255,255,0.1); padding-top:8px; }
  .sidebar .logout a { color:#ff6b6b; }

  /* MAIN */
  .main { margin-left:220px; padding:40px; }
  .topbar { margin-bottom:32px; }
  .topbar h1 { font-size:1.5rem; font-weight:700; color:var(--sidebar); }
  .topbar p { color:var(--muted); font-size:0.875rem; margin-top:4px; }

  /* ALERTS */
  .alert { padding:13px 18px; border-radius:10px; margin-bottom:22px; font-size:0.9rem; display:flex; align-items:center; gap:10px; animation:slideDown 0.3s ease; max-width:460px; }
  @keyframes slideDown { from{opacity:0;transform:translateY(-8px)} to{opacity:1;transform:translateY(0)} }
  .alert-success { background:#f0fdf4; border:1px solid #86efac; color:#15803d; }
  .alert-error   { background:#fef2f2; border:1px solid #fca5a5; color:#b91c1c; }

  /* CARD */
  .card { background:var(--surface); border-radius:var(--radius); box-shadow:var(--shadow); max-width:460px; overflow:hidden; }
  .card-header { padding:22px 28px 18px; border-bottom:1px solid var(--border); }
  .card-header h2 { font-size:1rem; font-weight:600; color:var(--sidebar); }
  .card-body { padding:28px; }

  /* FORM */
  .form-group { display:flex; flex-direction:column; gap:6px; margin-bottom:18px; }
  label { font-size:0.78rem; font-weight:600; color:var(--muted); letter-spacing:0.4px; text-transform:uppercase; }
  input[type="password"] { width:100%; padding:11px 14px; border:1px solid var(--border); border-radius:8px; font-size:0.9rem; font-family:inherit; background:#f8fafc; color:var(--text); outline:none; transition:border-color 0.18s, box-shadow 0.18s; }
  input[type="password"]:focus { border-color:var(--accent); box-shadow:0 0 0 3px rgba(26,127,212,0.12); background:#fff; }
  .hint { font-size:0.75rem; color:var(--muted); }
  .btn { display:inline-flex; align-items:center; gap:6px; padding:11px 22px; border-radius:8px; font-size:0.88rem; font-weight:600; cursor:pointer; border:none; font-family:inherit; transition:all 0.18s; margin-top:8px; }
  .btn-primary { background:var(--accent); color:#fff; }
  .btn-primary:hover { background:#1565b8; }
</style>
</head>
<body>

<!-- SIDEBAR -->
<div class="sidebar">
  <div class="brand">🌊 Tourism Connect<br><small>Admin Panel</small></div>
  <a href="index.php">📊 Dashboard</a>
  <a href="destinations.php">🏝️ Destinations</a>
  <a href="accommodations.php">🏠 Accommodations</a>
  <a href="messages.php">✉️ Messages <?php if ($newMessages > 0): ?><span class="sbadge"><?= $newMessages ?></span><?php endif; ?></a>
  <a href="bookings.php">📅 Bookings <?php if ($newBookings > 0): ?><span class="sbadge"><?= $newBookings ?></span><?php endif; ?></a>
  <a href="inquiries.php">📩 Inquiries <?php if ($newInquiries > 0): ?><span class="sbadge"><?= $newInquiries ?></span><?php endif; ?></a>
  <a href="admin_users.php" class="active">🔑 Change Password</a>
  <div class="logout"><a href="index.php?logout">🚪 Logout (<?= htmlspecialchars($_SESSION['admin_user']) ?>)</a></div>
</div>

<!-- MAIN -->
<div class="main">
  <div class="topbar">
    <h1>🔑 Change Password</h1>
    <p>Update the password for <strong><?= htmlspecialchars($_SESSION['admin_user']) ?></strong></p>
  </div>

  <?php if ($success): ?>
    <div class="alert alert-success">✅ <?= $success ?></div>
  <?php endif; ?>
  <?php if ($error): ?>
    <div class="alert alert-error">⚠️ <?= htmlspecialchars($error) ?></div>
  <?php endif; ?>

  <div class="card">
    <div class="card-header">
      <h2>Update Password</h2>
    </div>
    <div class="card-body">
      <form method="POST">
        <?= csrf_field() ?>
        <div class="form-group">
          <label>Current Password</label>
          <input type="password" name="current_password" placeholder="Enter current password" required>
        </div>
        <div class="form-group">
          <label>New Password</label>
          <input type="password" name="new_password" placeholder="Min 8 characters" required>
          <span class="hint">Minimum 8 characters</span>
        </div>
        <div class="form-group">
          <label>Confirm New Password</label>
          <input type="password" name="confirm_password" placeholder="Repeat new password" required>
        </div>
        <button type="submit" class="btn btn-primary">🔑 Update Password</button>
      </form>
    </div>
  </div>
</div>

<script>
  document.querySelectorAll('.alert').forEach(el => {
    setTimeout(() => {
      el.style.transition = 'opacity 0.5s, transform 0.5s';
      el.style.opacity = '0';
      el.style.transform = 'translateY(-6px)';
      setTimeout(() => el.remove(), 500);
    }, 5000);
  });
</script>

</body>
</html>