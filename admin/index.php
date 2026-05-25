<?php
// ============================================================
//  ADMIN DASHBOARD — admin/index.php
// ============================================================

session_start();
require_once __DIR__ . '/../db.php';

$pdo = getDB();

// ── LOGOUT ────────────────────────────────────────────────
if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: index.php');
    exit;
}

// ── BRUTE FORCE PROTECTION ────────────────────────────────
$maxAttempts  = 5;
$lockDuration = 300;
$attempts     = $_SESSION['login_attempts'] ?? 0;
$lastFail     = $_SESSION['login_last_fail'] ?? 0;
$locked       = $attempts >= $maxAttempts && (time() - $lastFail) < $lockDuration;
$lockRemaining = $locked ? ($lockDuration - (time() - $lastFail)) : 0;

// ── LOGIN ─────────────────────────────────────────────────
$loginError = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {

    if (!csrf_verify()) {
        $loginError = 'Invalid request. Please refresh and try again.';
    } elseif ($locked) {
        $loginError = 'Too many failed attempts. Try again in ' . ceil($lockRemaining / 60) . ' minute(s).';
    } else {
        if ($attempts >= $maxAttempts && (time() - $lastFail) >= $lockDuration) {
            $_SESSION['login_attempts'] = 0;
            $attempts = 0;
        }

        $username = clean($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        $stmt = $pdo->prepare('SELECT * FROM admins WHERE username = ?');
        $stmt->execute([$username]);
        $admin = $stmt->fetch();

        if ($admin && password_verify($password, $admin['password'])) {
            $_SESSION['login_attempts'] = 0;
            session_regenerate_id(true);
            $_SESSION['admin_id']   = $admin['id'];
            $_SESSION['admin_user'] = $admin['username'];
            header('Location: index.php');
            exit;
        } else {
            sleep(1);
            $_SESSION['login_attempts'] = $attempts + 1;
            $_SESSION['login_last_fail'] = time();
            $loginError = 'Invalid username or password.';
            if ($_SESSION['login_attempts'] >= $maxAttempts) {
                $loginError = 'Too many failed attempts. Account locked for 5 minutes.';
            }
        }
    }
}

// ── AUTH GUARD ────────────────────────────────────────────
$loggedIn = isset($_SESSION['admin_id']);

// ── COUNTS FOR DASHBOARD ──────────────────────────────────
if ($loggedIn) {
    $counts = [];
    foreach (['destinations', 'accommodations', 'contact_messages', 'bookings', 'inquiries'] as $table) {
        $counts[$table] = $pdo->query("SELECT COUNT(*) FROM $table")->fetchColumn();
    }
    $newMessages  = $pdo->query("SELECT COUNT(*) FROM contact_messages WHERE status='new'")->fetchColumn();
    $newBookings  = $pdo->query("SELECT COUNT(*) FROM bookings WHERE status='pending'")->fetchColumn();
    $newInquiries = $pdo->query("SELECT COUNT(*) FROM inquiries WHERE status='new'")->fetchColumn();
    $recentMessages  = $pdo->query("SELECT * FROM contact_messages ORDER BY created_at DESC LIMIT 5")->fetchAll();
    $recentInquiries = $pdo->query("SELECT * FROM inquiries ORDER BY created_at DESC LIMIT 5")->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin — Mercedes Tourism Connect</title>
<style>
  * { margin:0; padding:0; box-sizing:border-box; }
  body { font-family:'Segoe UI',sans-serif; background:#f0f4f8; color:#1a1a2e; }
  .login-wrap { display:flex; align-items:center; justify-content:center; min-height:100vh; background:#0a3d62; }
  .login-box { background:#fff; border-radius:16px; padding:48px 40px; width:360px; box-shadow:0 20px 60px rgba(0,0,0,0.3); }
  .login-box h2 { font-size:1.6rem; color:#0a3d62; margin-bottom:6px; }
  .login-box p { color:#888; font-size:0.88rem; margin-bottom:28px; }
  .login-box input { width:100%; padding:12px 14px; border:1px solid #ddd; border-radius:8px; margin-bottom:14px; font-size:0.95rem; }
  .login-box button { width:100%; padding:13px; background:#0a3d62; color:#fff; border:none; border-radius:8px; font-size:1rem; cursor:pointer; }
  .login-box button:disabled { opacity:.5; cursor:not-allowed; }
  .login-box .err { color:#e74c3c; font-size:0.85rem; margin-bottom:12px; background:#fdecea; padding:10px 12px; border-radius:6px; }
  .sidebar { position:fixed; top:0; left:0; width:220px; height:100vh; background:#0a3d62; color:#fff; padding:28px 0; display:flex; flex-direction:column; overflow-y:auto; }
  .sidebar .brand { padding:0 24px 24px; font-size:1rem; font-weight:700; border-bottom:1px solid rgba(255,255,255,0.1); margin-bottom:8px; }
  .sidebar .brand small { font-weight:400; opacity:0.7; display:block; margin-top:2px; }
  .sidebar a { display:flex; align-items:center; justify-content:space-between; padding:11px 24px; color:rgba(255,255,255,0.75); text-decoration:none; font-size:0.88rem; transition:background 0.2s; }
  .sidebar a:hover, .sidebar a.active { background:rgba(255,255,255,0.12); color:#fff; }
  .sbadge { background:#e74c3c; color:#fff; border-radius:20px; font-size:0.7rem; padding:1px 7px; }
  .sidebar .logout { margin-top:auto; border-top:1px solid rgba(255,255,255,0.1); padding-top:8px; }
  .sidebar .logout a { color:#ff6b6b; }
  .main { margin-left:220px; padding:32px; }
  .topbar { display:flex; justify-content:space-between; align-items:center; margin-bottom:28px; }
  .topbar h1 { font-size:1.5rem; color:#0a3d62; }
  .topbar span { font-size:0.85rem; color:#888; }
  .stat-grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(180px,1fr)); gap:20px; margin-bottom:32px; }
  .stat-card { background:#fff; border-radius:12px; padding:24px; box-shadow:0 2px 8px rgba(0,0,0,0.07); }
  .stat-card .num { font-size:2rem; font-weight:700; color:#0a3d62; }
  .stat-card .lbl { font-size:0.82rem; color:#888; margin-top:4px; }
  .stat-card .badge { display:inline-block; background:#e74c3c; color:#fff; border-radius:20px; font-size:0.72rem; padding:2px 8px; margin-top:6px; }
  .stat-card a.view-link { display:inline-block; margin-top:10px; font-size:0.78rem; color:#0a3d62; font-weight:600; text-decoration:none; opacity:.8; }
  .stat-card a.view-link:hover { opacity:1; text-decoration:underline; }
  .section { background:#fff; border-radius:12px; padding:24px; box-shadow:0 2px 8px rgba(0,0,0,0.07); margin-bottom:24px; }
  .section h3 { font-size:1.1rem; color:#0a3d62; margin-bottom:16px; border-bottom:2px solid #f0f4f8; padding-bottom:10px; }
  table { width:100%; border-collapse:collapse; font-size:0.88rem; }
  th { text-align:left; padding:10px 12px; background:#f0f4f8; color:#555; font-weight:600; }
  td { padding:10px 12px; border-bottom:1px solid #f0f4f8; vertical-align:top; }
  tr:last-child td { border:none; }
  .badge-new     { background:#e74c3c; color:#fff; border-radius:20px; font-size:0.72rem; padding:2px 8px; }
  .badge-pending { background:#f39c12; color:#fff; border-radius:20px; font-size:0.72rem; padding:2px 8px; }
  .badge-ok      { background:#27ae60; color:#fff; border-radius:20px; font-size:0.72rem; padding:2px 8px; }
</style>
</head>
<body>

<?php if (!$loggedIn): ?>
<div class="login-wrap">
  <div class="login-box">
    <h2>🌊 Admin Login</h2>
    <p>Mercedes Tourism Connect</p>
    <?php if (!empty($loginError)): ?>
      <div class="err"><?= htmlspecialchars($loginError) ?></div>
    <?php endif; ?>
    <form method="POST">
      <?= csrf_field() ?>
      <input type="text" name="username" placeholder="Username" required <?= $locked ? 'disabled' : '' ?>>
      <input type="password" name="password" placeholder="Password" required <?= $locked ? 'disabled' : '' ?>>
      <button type="submit" name="login" <?= $locked ? 'disabled' : '' ?>>Sign In →</button>
    </form>
  </div>
</div>

<?php else: ?>
<div class="sidebar">
  <div class="brand">🌊 Tourism Connect<br><small>Admin Panel</small></div>
  <a href="index.php" class="active">📊 Dashboard</a>
  <a href="destinations.php">🏝️ Destinations</a>
  <a href="accommodations.php">🏠 Accommodations</a>
  <a href="messages.php">✉️ Messages <?php if ($newMessages > 0): ?><span class="sbadge"><?= $newMessages ?></span><?php endif; ?></a>
  <a href="bookings.php">📅 Bookings <?php if ($newBookings > 0): ?><span class="sbadge"><?= $newBookings ?></span><?php endif; ?></a>
  <a href="inquiries.php">📩 Inquiries <?php if ($newInquiries > 0): ?><span class="sbadge"><?= $newInquiries ?></span><?php endif; ?></a>
  <a href="admin_users.php">🔑 Change Password</a>
  <div class="logout"><a href="?logout">🚪 Logout (<?= htmlspecialchars($_SESSION['admin_user']) ?>)</a></div>
</div>

<div class="main">
  <div class="topbar">
    <h1>Dashboard</h1>
    <span>Logged in as <strong><?= htmlspecialchars($_SESSION['admin_user']) ?></strong></span>
  </div>

  <div class="stat-grid">
    <div class="stat-card">
      <div class="num"><?= $counts['destinations'] ?></div>
      <div class="lbl">Destinations</div>
    </div>
    <div class="stat-card">
      <div class="num"><?= $counts['accommodations'] ?></div>
      <div class="lbl">Accommodations</div>
    </div>
    <div class="stat-card">
      <div class="num"><?= $counts['contact_messages'] ?></div>
      <div class="lbl">Contact Messages</div>
      <?php if ($newMessages > 0): ?><span class="badge"><?= $newMessages ?> new</span><?php endif; ?>
    </div>
    <div class="stat-card">
      <div class="num"><?= $counts['bookings'] ?></div>
      <div class="lbl">Bookings</div>
      <?php if ($newBookings > 0): ?><span class="badge"><?= $newBookings ?> pending</span><?php endif; ?>
      <a href="bookings.php" class="view-link">📅 View Bookings →</a>
    </div>
    <div class="stat-card">
      <div class="num"><?= $counts['inquiries'] ?></div>
      <div class="lbl">Inquiries</div>
      <?php if ($newInquiries > 0): ?><span class="badge"><?= $newInquiries ?> new</span><?php endif; ?>
    </div>
  </div>

  <div class="section">
    <h3>✉️ Recent Contact Messages</h3>
    <table>
      <thead><tr><th>Name</th><th>Email</th><th>Subject</th><th>Status</th><th>Date</th></tr></thead>
      <tbody>
        <?php foreach ($recentMessages as $m): ?>
        <tr>
          <td><?= htmlspecialchars($m['first_name'] . ' ' . $m['last_name']) ?></td>
          <td><?= htmlspecialchars($m['email']) ?></td>
          <td><?= htmlspecialchars($m['subject']) ?></td>
          <td><?php if ($m['status'] === 'new'): ?><span class="badge-new">New</span><?php else: ?><span class="badge-ok"><?= ucfirst($m['status']) ?></span><?php endif; ?></td>
          <td><?= date('M d, Y', strtotime($m['created_at'])) ?></td>
        </tr>
        <?php endforeach; ?>
        <?php if (empty($recentMessages)): ?><tr><td colspan="5" style="text-align:center;color:#aaa;padding:24px;">No messages yet.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>

  <div class="section">
    <h3>📩 Recent Destination Inquiries</h3>
    <table>
      <thead><tr><th>Name</th><th>Email</th><th>Subject</th><th>Status</th><th>Date</th></tr></thead>
      <tbody>
        <?php foreach ($recentInquiries as $i): ?>
        <tr>
          <td><?= htmlspecialchars($i['sender_name']) ?></td>
          <td><?= htmlspecialchars($i['sender_email']) ?></td>
          <td><?= htmlspecialchars($i['subject']) ?></td>
          <td><?php if ($i['status'] === 'new'): ?><span class="badge-new">New</span><?php else: ?><span class="badge-ok"><?= ucfirst($i['status']) ?></span><?php endif; ?></td>
          <td><?= date('M d, Y', strtotime($i['created_at'])) ?></td>
        </tr>
        <?php endforeach; ?>
        <?php if (empty($recentInquiries)): ?><tr><td colspan="5" style="text-align:center;color:#aaa;padding:24px;">No inquiries yet.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endif; ?>
</body>
</html>