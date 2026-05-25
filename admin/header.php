<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../db.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: index.php');
    exit;
}

// Generate CSRF token for this session
csrf_token();

$pdo = getDB();
$newMessages  = $pdo->query("SELECT COUNT(*) FROM contact_messages WHERE status='new'")->fetchColumn();
$newBookings  = $pdo->query("SELECT COUNT(*) FROM bookings WHERE status='pending'")->fetchColumn();
$newInquiries = $pdo->query("SELECT COUNT(*) FROM inquiries WHERE status='new'")->fetchColumn();
$currentPage  = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= $pageTitle ?? 'Admin' ?> — Mercedes Tourism Connect</title>
<style>
  *{margin:0;padding:0;box-sizing:border-box}
  body{font-family:'Segoe UI',sans-serif;background:#f0f4f8;color:#1a1a2e}
  .sidebar{position:fixed;top:0;left:0;width:220px;height:100vh;background:#0a3d62;color:#fff;padding:28px 0;display:flex;flex-direction:column;overflow-y:auto;z-index:100}
  .sidebar .brand{padding:0 24px 24px;font-size:1rem;font-weight:700;border-bottom:1px solid rgba(255,255,255,0.1);margin-bottom:8px}
  .sidebar .brand small{font-weight:400;opacity:.7;display:block;margin-top:2px}
  .sidebar a{display:flex;align-items:center;justify-content:space-between;padding:11px 24px;color:rgba(255,255,255,0.75);text-decoration:none;font-size:.88rem;transition:background .2s}
  .sidebar a:hover,.sidebar a.active{background:rgba(255,255,255,0.12);color:#fff}
  .sbadge{background:#e74c3c;color:#fff;border-radius:20px;font-size:.7rem;padding:1px 7px}
  .sidebar .logout{margin-top:auto;border-top:1px solid rgba(255,255,255,0.1);padding-top:8px}
  .sidebar .logout a{color:#ff6b6b}
  .main{margin-left:220px;padding:32px;min-height:100vh}
  .topbar{display:flex;justify-content:space-between;align-items:center;margin-bottom:28px}
  .topbar h1{font-size:1.5rem;color:#0a3d62}
  .topbar span{font-size:.85rem;color:#888}
  .section{background:#fff;border-radius:12px;padding:24px;box-shadow:0 2px 8px rgba(0,0,0,.07);margin-bottom:24px}
  .section-header{display:flex;justify-content:space-between;align-items:center;margin-bottom:18px;padding-bottom:12px;border-bottom:2px solid #f0f4f8}
  .section-header h3{font-size:1.1rem;color:#0a3d62}
  table{width:100%;border-collapse:collapse;font-size:.87rem}
  th{text-align:left;padding:10px 12px;background:#f0f4f8;color:#555;font-weight:600}
  td{padding:10px 12px;border-bottom:1px solid #f0f4f8;vertical-align:middle}
  tr:last-child td{border:none}
  tr:hover td{background:#fafbfc}
  .btn{display:inline-flex;align-items:center;gap:6px;padding:8px 16px;border-radius:8px;border:none;cursor:pointer;font-size:.85rem;font-weight:600;text-decoration:none;transition:opacity .2s}
  .btn:hover{opacity:.85}
  .btn-primary{background:#0a3d62;color:#fff}
  .btn-teal{background:#0c7a6b;color:#fff}
  .btn-gold{background:#e8a020;color:#082d48}
  .btn-danger{background:#e74c3c;color:#fff}
  .btn-sm{padding:5px 11px;font-size:.78rem}
  .badge-new{background:#e74c3c;color:#fff;border-radius:20px;font-size:.72rem;padding:2px 9px}
  .badge-pending{background:#f39c12;color:#fff;border-radius:20px;font-size:.72rem;padding:2px 9px}
  .badge-ok{background:#27ae60;color:#fff;border-radius:20px;font-size:.72rem;padding:2px 9px}
  .badge-grey{background:#aaa;color:#fff;border-radius:20px;font-size:.72rem;padding:2px 9px}
  .modal-bg{display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:999;align-items:center;justify-content:center}
  .modal-bg.open{display:flex}
  .modal-box{background:#fff;border-radius:16px;padding:32px;width:580px;max-width:95vw;max-height:90vh;overflow-y:auto;box-shadow:0 20px 60px rgba(0,0,0,.3)}
  .modal-box h3{color:#0a3d62;margin-bottom:20px;font-size:1.2rem}
  .form-group{margin-bottom:14px}
  .form-group label{display:block;font-size:.83rem;font-weight:600;color:#555;margin-bottom:5px}
  .form-group input,.form-group select,.form-group textarea{width:100%;padding:10px 12px;border:1px solid #ddd;border-radius:8px;font-size:.9rem;font-family:inherit}
  .form-group textarea{resize:vertical}
  .form-row{display:grid;grid-template-columns:1fr 1fr;gap:14px}
  .alert{padding:12px 16px;border-radius:8px;margin-bottom:16px;font-size:.88rem}
  .alert-success{background:#d4edda;color:#155724;border:1px solid #c3e6cb}
  .alert-error{background:#f8d7da;color:#721c24;border:1px solid #f5c6cb}
  .empty{text-align:center;padding:40px;color:#aaa;font-size:.9rem}

  /* ── CONFIRM MODAL ── */
  #confirm-overlay{
    display:none;position:fixed;inset:0;
    background:rgba(10,20,40,0.5);
    z-index:9999;
    align-items:center;justify-content:center;
    backdrop-filter:blur(3px);
  }
  #confirm-overlay.open{display:flex;animation:cfIn .18s ease}
  @keyframes cfIn{from{opacity:0}to{opacity:1}}
  #confirm-box{
    background:#fff;border-radius:16px;
    width:360px;max-width:calc(100vw - 32px);
    box-shadow:0 16px 48px rgba(0,0,0,.2);
    animation:cfPop .22s cubic-bezier(.34,1.56,.64,1);
    overflow:hidden;
  }
  @keyframes cfPop{from{transform:scale(.9) translateY(10px);opacity:0}to{transform:scale(1) translateY(0);opacity:1}}
  #confirm-icon{
    font-size:2.4rem;
    text-align:center;
    padding:28px 24px 12px;
  }
  #confirm-title{
    font-size:1.05rem;font-weight:700;color:#1a1a2e;
    text-align:center;padding:0 24px 6px;
  }
  #confirm-msg{
    font-size:.875rem;color:#64748b;
    text-align:center;padding:0 24px 24px;line-height:1.55;
  }
  #confirm-actions{
    display:flex;border-top:1px solid #e2e8f0;
  }
  #confirm-actions button{
    flex:1;padding:15px;border:none;cursor:pointer;
    font-size:.9rem;font-weight:600;font-family:inherit;
    transition:background .15s;
  }
  #confirm-cancel-btn{
    background:#f8fafc;color:#64748b;
    border-right:1px solid #e2e8f0;
    border-radius:0 0 0 16px;
  }
  #confirm-cancel-btn:hover{background:#f0f4f8}
  #confirm-ok-btn{
    background:#e74c3c;color:#fff;
    border-radius:0 0 16px 0;
  }
  #confirm-ok-btn:hover{background:#c0392b}
  #confirm-ok-btn.btn-safe{background:#0a3d62}
  #confirm-ok-btn.btn-safe:hover{background:#082d48}
</style>
</head>
<body>
<div class="sidebar">
  <div class="brand">🌊 Tourism Connect<br><small>Admin Panel</small></div>
  <a href="index.php"          <?=$currentPage==='index.php'?'class="active"':''?>>📊 Dashboard</a>
  <a href="destinations.php"   <?=$currentPage==='destinations.php'?'class="active"':''?>>🏝️ Destinations</a>
  <a href="accommodations.php" <?=$currentPage==='accommodations.php'?'class="active"':''?>>🏠 Accommodations</a>
  <a href="messages.php"       <?=$currentPage==='messages.php'?'class="active"':''?>>
    ✉️ Messages <?php if($newMessages>0):?><span class="sbadge"><?=$newMessages?></span><?php endif?>
  </a>
  <a href="bookings.php"       <?=$currentPage==='bookings.php'?'class="active"':''?>>
    📅 Bookings <?php if($newBookings>0):?><span class="sbadge"><?=$newBookings?></span><?php endif?>
  </a>
  <a href="inquiries.php"      <?=$currentPage==='inquiries.php'?'class="active"':''?>>
    📩 Inquiries <?php if($newInquiries>0):?><span class="sbadge"><?=$newInquiries?></span><?php endif?>
  </a>
  <a href="admin_users.php"      <?=$currentPage==='admin_users.php'?'class="active"':''?>>🔑 Change Password</a>
  <div class="logout"><a href="index.php?logout">🚪 Logout (<?=htmlspecialchars($_SESSION['admin_user'])?>)</a></div>
</div>
<div class="main">
  <div class="topbar">
    <h1><?=$pageTitle??'Dashboard'?></h1>
    <span>Logged in as <strong><?=htmlspecialchars($_SESSION['admin_user'])?></strong></span>
  </div>

<!-- ── CUSTOM CONFIRM MODAL ── -->
<div id="confirm-overlay">
  <div id="confirm-box">
    <div id="confirm-icon">🗑️</div>
    <div id="confirm-title">Are you sure?</div>
    <div id="confirm-msg">This action cannot be undone.</div>
    <div id="confirm-actions">
      <button id="confirm-cancel-btn" type="button">Cancel</button>
      <button id="confirm-ok-btn" type="button">Delete</button>
    </div>
  </div>
</div>

<script>
// ── Global confirm() replacement ──────────────────────────────
(function() {
  const overlay    = document.getElementById('confirm-overlay');
  const icon       = document.getElementById('confirm-icon');
  const title      = document.getElementById('confirm-title');
  const msg        = document.getElementById('confirm-msg');
  const cancelBtn  = document.getElementById('confirm-cancel-btn');
  const okBtn      = document.getElementById('confirm-ok-btn');

  let _resolve = null;

  function showConfirm(opts) {
    icon.textContent  = opts.icon  || '🗑️';
    title.textContent = opts.title || 'Are you sure?';
    msg.textContent   = opts.msg   || 'This action cannot be undone.';
    okBtn.textContent = opts.ok    || 'Delete';
    okBtn.className   = opts.safe  ? 'btn-safe' : '';
    overlay.classList.add('open');
    return new Promise(resolve => { _resolve = resolve; });
  }

  function close(result) {
    overlay.classList.remove('open');
    if (_resolve) { _resolve(result); _resolve = null; }
  }

  cancelBtn.addEventListener('click', () => close(false));
  okBtn.addEventListener('click',     () => close(true));
  overlay.addEventListener('click', e => { if (e.target === overlay) close(false); });
  document.addEventListener('keydown', e => { if (e.key === 'Escape') close(false); });

  // Intercept all data-confirm forms
  document.addEventListener('submit', async function(e) {
    const form = e.target;
    if (!form.hasAttribute('data-confirm')) return;
    e.preventDefault();
    const confirmed = await showConfirm({
      icon:  form.dataset.icon  || '🗑️',
      title: form.dataset.title || 'Are you sure?',
      msg:   form.dataset.msg   || 'This action cannot be undone.',
      ok:    form.dataset.ok    || 'Delete',
      safe:  form.dataset.safe  === 'true',
    });
    if (confirmed) form.submit();
  });

  // Expose globally for manual use
  window.adminConfirm = showConfirm;
})();
</script>