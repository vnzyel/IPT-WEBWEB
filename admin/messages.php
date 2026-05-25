<?php
$pageTitle = '✉️ Messages';
require_once __DIR__ . '/header.php';

$alert = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    if (!csrf_verify()) { $alert = '<div class="alert alert-error">❌ Invalid request.</div>'; }
    else {
        $pdo->prepare('DELETE FROM contact_messages WHERE id=?')->execute([(int)$_POST['delete_id']]);
        $alert = '<div class="alert alert-success">✅ Message deleted.</div>';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['status_id'], $_POST['new_status'])) {
    if (!csrf_verify()) { $alert = '<div class="alert alert-error">❌ Invalid request.</div>'; }
    else {
        $s = in_array($_POST['new_status'], ['new','read','replied']) ? $_POST['new_status'] : 'read';
        $pdo->prepare('UPDATE contact_messages SET status=? WHERE id=?')->execute([$s, (int)$_POST['status_id']]);
        $alert = '<div class="alert alert-success">✅ Marked as ' . ucfirst($s) . '.</div>';
    }
}

$filter   = $_GET['filter'] ?? 'all';
$messages = $filter === 'new'
    ? $pdo->query("SELECT * FROM contact_messages WHERE status='new' ORDER BY created_at DESC")->fetchAll()
    : $pdo->query("SELECT * FROM contact_messages ORDER BY created_at DESC")->fetchAll();

$viewMsg = null;
if (isset($_GET['view'])) {
    $s = $pdo->prepare('SELECT * FROM contact_messages WHERE id=?');
    $s->execute([(int)$_GET['view']]);
    $viewMsg = $s->fetch();
    if ($viewMsg && $viewMsg['status'] === 'new') {
        $pdo->prepare('UPDATE contact_messages SET status="read" WHERE id=?')->execute([$viewMsg['id']]);
        $viewMsg['status'] = 'read';
    }
}
?>
<?= $alert ?>
<div style="margin-bottom:18px;display:flex;gap:10px">
  <a href="?filter=all" class="btn <?= $filter==='all'?'btn-primary':'btn-teal' ?>">All</a>
  <a href="?filter=new" class="btn <?= $filter==='new'?'btn-primary':'btn-teal' ?>">New Only</a>
</div>

<?php if($viewMsg): ?>
<div class="section" style="border-left:4px solid #0a3d62">
  <div class="section-header">
    <h3>📨 From: <?= htmlspecialchars($viewMsg['first_name'].' '.$viewMsg['last_name']) ?></h3>
    <a href="messages.php" class="btn btn-danger btn-sm">✕ Close</a>
  </div>
  <table style="width:auto;margin-bottom:16px">
    <tr><td style="font-weight:600;padding-right:20px;color:#555">Name</td><td><?= htmlspecialchars($viewMsg['first_name'].' '.$viewMsg['last_name']) ?></td></tr>
    <tr><td style="font-weight:600;color:#555">Email</td><td><a href="mailto:<?= htmlspecialchars($viewMsg['email']) ?>"><?= htmlspecialchars($viewMsg['email']) ?></a></td></tr>
    <tr><td style="font-weight:600;color:#555">Phone</td><td><?= htmlspecialchars($viewMsg['phone'] ?? 'N/A') ?></td></tr>
    <tr><td style="font-weight:600;color:#555">Subject</td><td><?= htmlspecialchars($viewMsg['subject'] ?? 'N/A') ?></td></tr>
    <tr><td style="font-weight:600;color:#555">Date</td><td><?= date('F d, Y h:i A', strtotime($viewMsg['created_at'])) ?></td></tr>
    <tr><td style="font-weight:600;color:#555">Status</td><td>
      <?php if($viewMsg['status']==='new'):?><span class="badge-new">New</span>
      <?php elseif($viewMsg['status']==='read'):?><span class="badge-pending">Read</span>
      <?php else:?><span class="badge-ok">Replied</span><?php endif?>
    </td></tr>
  </table>
  <div style="background:#f0f4f8;border-radius:8px;padding:16px;margin-bottom:16px;line-height:1.7">
    <?= nl2br(htmlspecialchars($viewMsg['message'])) ?>
  </div>
  <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:center">
    <a href="mailto:<?= htmlspecialchars($viewMsg['email']) ?>?subject=Re: <?= urlencode($viewMsg['subject'] ?? '') ?>" class="btn btn-primary">📧 Reply via Email</a>
    <form method="POST" style="display:inline">
      <?= csrf_field() ?>
      <input type="hidden" name="status_id" value="<?= $viewMsg['id'] ?>">
      <input type="hidden" name="new_status" value="replied">
      <button type="submit" class="btn btn-teal">✅ Mark Replied</button>
    </form>
    <form method="POST" style="display:inline"
      data-confirm
      data-icon="✉️"
      data-title="Delete Message?"
      data-msg="Permanently delete this message from <?= htmlspecialchars(addslashes($viewMsg['first_name'].' '.$viewMsg['last_name'])) ?>? This cannot be undone."
      data-ok="Yes, Delete">
      <?= csrf_field() ?>
      <input type="hidden" name="delete_id" value="<?= $viewMsg['id'] ?>">
      <button type="submit" class="btn btn-danger">🗑️ Delete</button>
    </form>
  </div>
</div>
<?php endif ?>

<div class="section">
  <div class="section-header"><h3>Contact Messages (<?= count($messages) ?>)</h3></div>
  <table>
    <thead><tr><th>Name</th><th>Email</th><th>Subject</th><th>Status</th><th>Date</th><th>Actions</th></tr></thead>
    <tbody>
      <?php foreach($messages as $m): ?>
      <tr <?= $m['status']==='new'?'style="font-weight:600"':'' ?>>
        <td><?= htmlspecialchars($m['first_name'].' '.$m['last_name']) ?></td>
        <td><?= htmlspecialchars($m['email']) ?></td>
        <td><?= htmlspecialchars($m['subject'] ?? '—') ?></td>
        <td>
          <?php if($m['status']==='new'):?><span class="badge-new">New</span>
          <?php elseif($m['status']==='read'):?><span class="badge-pending">Read</span>
          <?php else:?><span class="badge-ok">Replied</span><?php endif?>
        </td>
        <td style="font-size:.82rem;color:#888"><?= date('M d, Y', strtotime($m['created_at'])) ?></td>
        <td style="white-space:nowrap">
          <a href="?view=<?= $m['id'] ?>" class="btn btn-teal btn-sm">👁️ View</a>
          <form method="POST" style="display:inline">
            <?= csrf_field() ?>
            <input type="hidden" name="status_id" value="<?= $m['id'] ?>">
            <input type="hidden" name="new_status" value="replied">
            <button type="submit" class="btn btn-gold btn-sm" title="Mark replied">✅</button>
          </form>
          <form method="POST" style="display:inline"
            data-confirm
            data-icon="✉️"
            data-title="Delete Message?"
            data-msg="Permanently delete this message? This cannot be undone."
            data-ok="Yes, Delete">
            <?= csrf_field() ?>
            <input type="hidden" name="delete_id" value="<?= $m['id'] ?>">
            <button type="submit" class="btn btn-danger btn-sm" title="Delete">🗑️</button>
          </form>
        </td>
      </tr>
      <?php endforeach ?>
      <?php if(empty($messages)):?><tr><td colspan="6" class="empty">No messages yet.</td></tr><?php endif?>
    </tbody>
  </table>
</div>
</div></body></html>