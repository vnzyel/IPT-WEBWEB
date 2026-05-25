<?php
$pageTitle = '📅 Bookings';
require_once __DIR__ . '/header.php';

$alert = '';

// ── DELETE (POST + CSRF) ──────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    if (!csrf_verify()) { $alert = '<div class="alert alert-error">❌ Invalid request.</div>'; }
    else {
        $pdo->prepare('DELETE FROM bookings WHERE id=?')->execute([(int)$_POST['delete_id']]);
        $alert = '<div class="alert alert-success">✅ Booking deleted.</div>';
    }
}

// ── STATUS CHANGE (POST + CSRF) ───────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['status_id'], $_POST['new_status'])) {
    if (!csrf_verify()) { $alert = '<div class="alert alert-error">❌ Invalid request.</div>'; }
    else {
        $s = in_array($_POST['new_status'], ['pending','confirmed','cancelled']) ? $_POST['new_status'] : 'pending';
        $pdo->prepare('UPDATE bookings SET status=? WHERE id=?')->execute([$s, (int)$_POST['status_id']]);
        $alert = '<div class="alert alert-success">✅ Booking ' . ucfirst($s) . '.</div>';
    }
}

$filter = $_GET['filter'] ?? 'all';
if ($filter !== 'all' && in_array($filter, ['pending','confirmed','cancelled'])) {
    $stmt = $pdo->prepare("SELECT b.*,a.name as accom_name FROM bookings b LEFT JOIN accommodations a ON b.accommodation_id=a.id WHERE b.status=? ORDER BY b.created_at DESC");
    $stmt->execute([$filter]);
    $bookings = $stmt->fetchAll();
} else {
    $bookings = $pdo->query("SELECT b.*,a.name as accom_name FROM bookings b LEFT JOIN accommodations a ON b.accommodation_id=a.id ORDER BY b.created_at DESC")->fetchAll();
}

$viewBooking = null;
if (isset($_GET['view'])) {
    $s = $pdo->prepare('SELECT b.*,a.name as accom_name FROM bookings b LEFT JOIN accommodations a ON b.accommodation_id=a.id WHERE b.id=?');
    $s->execute([(int)$_GET['view']]);
    $viewBooking = $s->fetch();
}
?>
<?= $alert ?>
<div style="margin-bottom:18px;display:flex;gap:10px;flex-wrap:wrap">
  <?php foreach(['all'=>'All','pending'=>'Pending','confirmed'=>'Confirmed','cancelled'=>'Cancelled'] as $v=>$l): ?>
    <a href="?filter=<?= $v ?>" class="btn <?= $filter===$v?'btn-primary':'btn-teal' ?>"><?= $l ?></a>
  <?php endforeach ?>
</div>

<?php if($viewBooking): ?>
<div class="section" style="border-left:4px solid #0a3d62">
  <div class="section-header">
    <h3>📅 Booking: <?= htmlspecialchars($viewBooking['guest_name']) ?></h3>
    <a href="bookings.php" class="btn btn-danger btn-sm">✕ Close</a>
  </div>
  <table style="width:auto;margin-bottom:16px">
    <tr><td style="font-weight:600;padding-right:20px;color:#555">Guest</td><td><?= htmlspecialchars($viewBooking['guest_name']) ?></td></tr>
    <tr><td style="font-weight:600;color:#555">Email</td><td><a href="mailto:<?= htmlspecialchars($viewBooking['guest_email']) ?>"><?= htmlspecialchars($viewBooking['guest_email']) ?></a></td></tr>
    <tr><td style="font-weight:600;color:#555">Accommodation</td><td><?= htmlspecialchars($viewBooking['accom_name'] ?? 'N/A') ?></td></tr>
    <tr><td style="font-weight:600;color:#555">Check-in</td><td><?= date('F d, Y', strtotime($viewBooking['checkin_date'])) ?></td></tr>
    <tr><td style="font-weight:600;color:#555">Check-out</td><td><?= date('F d, Y', strtotime($viewBooking['checkout_date'])) ?></td></tr>
    <tr><td style="font-weight:600;color:#555">Nights</td><td><?= (new DateTime($viewBooking['checkin_date']))->diff(new DateTime($viewBooking['checkout_date']))->days ?> nights</td></tr>
    <tr><td style="font-weight:600;color:#555">Special Requests</td><td><?= htmlspecialchars($viewBooking['special_requests'] ?? 'None') ?></td></tr>
    <tr><td style="font-weight:600;color:#555">Submitted</td><td><?= date('F d, Y h:i A', strtotime($viewBooking['created_at'])) ?></td></tr>
    <tr><td style="font-weight:600;color:#555">Status</td><td>
      <?php if($viewBooking['status']==='pending'):?><span class="badge-pending">Pending</span>
      <?php elseif($viewBooking['status']==='confirmed'):?><span class="badge-ok">Confirmed</span>
      <?php else:?><span class="badge-grey">Cancelled</span><?php endif?>
    </td></tr>
  </table>
  <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:center">
    <a href="mailto:<?= htmlspecialchars($viewBooking['guest_email']) ?>?subject=Booking Confirmation" class="btn btn-primary">📧 Email Guest</a>
    <!-- Status change via POST + CSRF -->
    <form method="POST" style="display:inline">
      <?= csrf_field() ?>
      <input type="hidden" name="status_id" value="<?= $viewBooking['id'] ?>">
      <input type="hidden" name="new_status" value="confirmed">
      <button type="submit" class="btn btn-teal">✅ Confirm</button>
    </form>
    <form method="POST" style="display:inline"
      data-confirm
      data-icon="❌"
      data-title="Cancel Booking?"
      data-msg="Mark this booking as cancelled? The guest will not be automatically notified."
      data-ok="Yes, Cancel"
      data-safe="false">
      <?= csrf_field() ?>
      <input type="hidden" name="status_id" value="<?= $viewBooking['id'] ?>">
      <input type="hidden" name="new_status" value="cancelled">
      <button type="submit" class="btn btn-gold">❌ Cancel</button>
    </form>
    <form method="POST" style="display:inline"
      data-confirm
      data-icon="📅"
      data-title="Delete Booking?"
      data-msg="Permanently delete this booking from <?= htmlspecialchars(addslashes($viewBooking['guest_name'])) ?>? This cannot be undone."
      data-ok="Yes, Delete">
      <?= csrf_field() ?>
      <input type="hidden" name="delete_id" value="<?= $viewBooking['id'] ?>">
      <button type="submit" class="btn btn-danger">🗑️ Delete</button>
    </form>
  </div>
</div>
<?php endif ?>

<div class="section">
  <div class="section-header"><h3>Bookings (<?= count($bookings) ?>)</h3></div>
  <table>
    <thead><tr><th>Guest</th><th>Email</th><th>Accommodation</th><th>Check-in</th><th>Check-out</th><th>Status</th><th>Actions</th></tr></thead>
    <tbody>
      <?php foreach($bookings as $b): ?>
      <tr <?= $b['status']==='pending' ? 'style="font-weight:600"' : '' ?>>
        <td><?= htmlspecialchars($b['guest_name']) ?></td>
        <td><?= htmlspecialchars($b['guest_email']) ?></td>
        <td><?= htmlspecialchars($b['accom_name'] ?? '—') ?></td>
        <td><?= date('M d, Y', strtotime($b['checkin_date'])) ?></td>
        <td><?= date('M d, Y', strtotime($b['checkout_date'])) ?></td>
        <td>
          <?php if($b['status']==='pending'):?><span class="badge-pending">Pending</span>
          <?php elseif($b['status']==='confirmed'):?><span class="badge-ok">Confirmed</span>
          <?php else:?><span class="badge-grey">Cancelled</span><?php endif?>
        </td>
        <td style="white-space:nowrap">
          <a href="?view=<?= $b['id'] ?><?= $filter!=='all'?'&filter='.$filter:'' ?>" class="btn btn-teal btn-sm">👁️ View</a>
          <form method="POST" style="display:inline">
            <?= csrf_field() ?>
            <input type="hidden" name="status_id" value="<?= $b['id'] ?>">
            <input type="hidden" name="new_status" value="confirmed">
            <button type="submit" class="btn btn-primary btn-sm" title="Confirm">✅</button>
          </form>
          <form method="POST" style="display:inline">
            <?= csrf_field() ?>
            <input type="hidden" name="status_id" value="<?= $b['id'] ?>">
            <input type="hidden" name="new_status" value="cancelled">
            <button type="submit" class="btn btn-gold btn-sm" title="Cancel">❌</button>
          </form>
          <form method="POST" style="display:inline"
            data-confirm
            data-icon="🗑️"
            data-title="Delete Booking?"
            data-msg="Permanently delete this booking? This cannot be undone."
            data-ok="Yes, Delete">
            <?= csrf_field() ?>
            <input type="hidden" name="delete_id" value="<?= $b['id'] ?>">
            <button type="submit" class="btn btn-danger btn-sm" title="Delete">🗑️</button>
          </form>
        </td>
      </tr>
      <?php endforeach ?>
      <?php if(empty($bookings)):?><tr><td colspan="7" class="empty">No bookings yet.</td></tr><?php endif?>
    </tbody>
  </table>
</div>
</div></body></html>