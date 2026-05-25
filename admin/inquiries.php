<?php
$pageTitle = '📩 Inquiries';
require_once __DIR__ . '/header.php';

$alert = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    if (!csrf_verify()) { $alert = '<div class="alert alert-error">❌ Invalid request.</div>'; }
    else {
        $pdo->prepare('DELETE FROM inquiries WHERE id=?')->execute([(int)$_POST['delete_id']]);
        $alert = '<div class="alert alert-success">✅ Inquiry deleted.</div>';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['status_id'], $_POST['new_status'])) {
    if (!csrf_verify()) { $alert = '<div class="alert alert-error">❌ Invalid request.</div>'; }
    else {
        $s = in_array($_POST['new_status'], ['new','read','replied']) ? $_POST['new_status'] : 'read';
        $pdo->prepare('UPDATE inquiries SET status=? WHERE id=?')->execute([$s, (int)$_POST['status_id']]);
        $alert = '<div class="alert alert-success">✅ Marked as ' . ucfirst($s) . '.</div>';
    }
}

$filter    = $_GET['filter'] ?? 'all';
$inquiries = $filter === 'new'
    ? $pdo->query("SELECT i.*,d.name as dest_name FROM inquiries i LEFT JOIN destinations d ON i.destination_id=d.id WHERE i.status='new' ORDER BY i.created_at DESC")->fetchAll()
    : $pdo->query("SELECT i.*,d.name as dest_name FROM inquiries i LEFT JOIN destinations d ON i.destination_id=d.id ORDER BY i.created_at DESC")->fetchAll();

$viewInq = null;
if (isset($_GET['view'])) {
    $s = $pdo->prepare('SELECT i.*,d.name as dest_name FROM inquiries i LEFT JOIN destinations d ON i.destination_id=d.id WHERE i.id=?');
    $s->execute([(int)$_GET['view']]);
    $viewInq = $s->fetch();
    if ($viewInq && $viewInq['status'] === 'new') {
        $pdo->prepare('UPDATE inquiries SET status="read" WHERE id=?')->execute([$viewInq['id']]);
        $viewInq['status'] = 'read';
    }
}
?>
<?= $alert ?>
<div style="margin-bottom:18px;display:flex;gap:10px">
  <a href="?filter=all" class="btn <?= $filter==='all'?'btn-primary':'btn-teal' ?>">All</a>
  <a href="?filter=new" class="btn <?= $filter==='new'?'btn-primary':'btn-teal' ?>">New Only</a>
</div>

<?php if($viewInq): ?>
<div class="section" style="border-left:4px solid #0c7a6b">
  <div class="section-header">
    <h3>📩 From: <?= htmlspecialchars($viewInq['sender_name']) ?></h3>
    <a href="inquiries.php" class="btn btn-danger btn-sm">✕ Close</a>
  </div>
  <table style="width:auto;margin-bottom:16px">
    <tr><td style="font-weight:600;padding-right:20px;color:#555">Name</td><td><?= htmlspecialchars($viewInq['sender_name']) ?></td></tr>
    <tr><td style="font-weight:600;color:#555">Email</td><td><a href="mailto:<?= htmlspecialchars($viewInq['sender_email']) ?>"><?= htmlspecialchars($viewInq['sender_email']) ?></a></td></tr>
    <tr><td style="font-weight:600;color:#555">Subject</td><td><?= htmlspecialchars($viewInq['subject']) ?></td></tr>
    <tr><td style="font-weight:600;color:#555">Destination</td><td><?= htmlspecialchars($viewInq['dest_name'] ?? 'N/A') ?></td></tr>
    <tr><td style="font-weight:600;color:#555">Date</td><td><?= date('F d, Y h:i A', strtotime($viewInq['created_at'])) ?></td></tr>
    <tr><td style="font-weight:600;color:#555">Status</td><td>
      <?php if($viewInq['status']==='new'):?><span class="badge-new">New</span>
      <?php elseif($viewInq['status']==='read'):?><span class="badge-pending">Read</span>
      <?php else:?><span class="badge-ok">Replied</span><?php endif?>
    </td></tr>
  </table>
  <div style="background:#f0f4f8;border-radius:8px;padding:16px;margin-bottom:16px;line-height:1.7">
    <?= nl2br(htmlspecialchars($viewInq['message'])) ?>
  </div>
  <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:center">
    <a href="mailto:<?= htmlspecialchars($viewInq['sender_email']) ?>?subject=Re: <?= urlencode($viewInq['subject'] ?? '') ?>" class="btn btn-primary">📧 Reply via Email</a>
    <form method="POST" style="display:inline">
      <?= csrf_field() ?>
      <input type="hidden" name="status_id" value="<?= $viewInq['id'] ?>">
      <input type="hidden" name="new_status" value="replied">
      <button type="submit" class="btn btn-teal">✅ Mark Replied</button>
    </form>
    <form method="POST" style="display:inline"
      data-confirm
      data-icon="📩"
      data-title="Delete Inquiry?"
      data-msg="Permanently delete this inquiry from <?= htmlspecialchars(addslashes($viewInq['sender_name'])) ?>? This cannot be undone."
      data-ok="Yes, Delete">
      <?= csrf_field() ?>
      <input type="hidden" name="delete_id" value="<?= $viewInq['id'] ?>">
      <button type="submit" class="btn btn-danger">🗑️ Delete</button>
    </form>
  </div>
</div>
<?php endif ?>

<div class="section">
  <div class="section-header"><h3>Destination Inquiries (<?= count($inquiries) ?>)</h3></div>
  <table>
    <thead><tr><th>Name</th><th>Email</th><th>Subject</th><th>Destination</th><th>Status</th><th>Date</th><th>Actions</th></tr></thead>
    <tbody>
      <?php foreach($inquiries as $i): ?>
      <tr <?= $i['status']==='new'?'style="font-weight:600"':'' ?>>
        <td><?= htmlspecialchars($i['sender_name']) ?></td>
        <td><?= htmlspecialchars($i['sender_email']) ?></td>
        <td><?= htmlspecialchars($i['subject']) ?></td>
        <td><?= htmlspecialchars($i['dest_name'] ?? '—') ?></td>
        <td>
          <?php if($i['status']==='new'):?><span class="badge-new">New</span>
          <?php elseif($i['status']==='read'):?><span class="badge-pending">Read</span>
          <?php else:?><span class="badge-ok">Replied</span><?php endif?>
        </td>
        <td style="font-size:.82rem;color:#888"><?= date('M d, Y', strtotime($i['created_at'])) ?></td>
        <td style="white-space:nowrap">
          <a href="?view=<?= $i['id'] ?>" class="btn btn-teal btn-sm">👁️ View</a>
          <form method="POST" style="display:inline">
            <?= csrf_field() ?>
            <input type="hidden" name="status_id" value="<?= $i['id'] ?>">
            <input type="hidden" name="new_status" value="replied">
            <button type="submit" class="btn btn-gold btn-sm" title="Mark replied">✅</button>
          </form>
          <form method="POST" style="display:inline"
            data-confirm
            data-icon="📩"
            data-title="Delete Inquiry?"
            data-msg="Permanently delete this inquiry? This cannot be undone."
            data-ok="Yes, Delete">
            <?= csrf_field() ?>
            <input type="hidden" name="delete_id" value="<?= $i['id'] ?>">
            <button type="submit" class="btn btn-danger btn-sm" title="Delete">🗑️</button>
          </form>
        </td>
      </tr>
      <?php endforeach ?>
      <?php if(empty($inquiries)):?><tr><td colspan="7" class="empty">No inquiries yet.</td></tr><?php endif?>
    </tbody>
  </table>
</div>
</div></body></html>