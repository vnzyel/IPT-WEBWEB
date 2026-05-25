<?php
$pageTitle = '🏠 Accommodations';
require_once __DIR__ . '/header.php';

$alert = '';

// ── DELETE ───────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    if (!csrf_verify()) { $alert = '<div class="alert alert-error">❌ Invalid request.</div>'; }
    else {
        $pdo->prepare('DELETE FROM accommodations WHERE id=?')->execute([(int)$_POST['delete_id']]);
        $alert = '<div class="alert alert-success">✅ Accommodation deleted.</div>';
    }
}

// ── ADD / EDIT ───────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save'])) {
    if (!csrf_verify()) { $alert = '<div class="alert alert-error">❌ Invalid request.</div>'; }
    else {
        $id        = (int)($_POST['id']          ?? 0);
        $name      = clean($_POST['name']        ?? '');
        $type      = clean($_POST['type']        ?? '');
        $img       = clean($_POST['img']         ?? '');
        $desc      = clean($_POST['description'] ?? '');
        $full      = clean($_POST['full_desc']   ?? '');
        $price     = (float)($_POST['price']     ?? 0);
        $lat       = (float)($_POST['lat']       ?? 0);
        $lng       = (float)($_POST['lng']       ?? 0);
        $amenities = json_encode(array_map('trim', explode(',', $_POST['amenities'] ?? '')));

        if ($id > 0) {
            $pdo->prepare('UPDATE accommodations SET name=?,type=?,img=?,description=?,full_desc=?,price=?,amenities=?,lat=?,lng=? WHERE id=?')
                ->execute([$name,$type,$img,$desc,$full,$price,$amenities,$lat,$lng,$id]);
            $alert = '<div class="alert alert-success">✅ Accommodation updated.</div>';
        } else {
            $pdo->prepare('INSERT INTO accommodations (name,type,img,description,full_desc,price,amenities,lat,lng) VALUES (?,?,?,?,?,?,?,?,?)')
                ->execute([$name,$type,$img,$desc,$full,$price,$amenities,$lat,$lng]);
            $alert = '<div class="alert alert-success">✅ Accommodation added.</div>';
        }
    }
}

$accommodations = $pdo->query('SELECT * FROM accommodations ORDER BY id')->fetchAll();

$editItem = null;
if (isset($_GET['edit'])) {
    $s = $pdo->prepare('SELECT * FROM accommodations WHERE id=?');
    $s->execute([(int)$_GET['edit']]);
    $editItem = $s->fetch();
}
?>

<?= $alert ?>

<div class="section">
  <div class="section-header">
    <h3>All Accommodations (<?= count($accommodations) ?>)</h3>
    <button class="btn btn-primary" onclick="openModal()">+ Add Accommodation</button>
  </div>

  <table>
    <thead>
      <tr>
        <th>#</th>
        <th>Name</th>
        <th>Type</th>
        <th>Price/Night</th>
        <th>Lat / Lng</th>
        <th>Actions</th>
      </tr>
    </thead>
    <tbody>
      <?php if (empty($accommodations)): ?>
        <tr><td colspan="6" class="empty">No accommodations yet.</td></tr>
      <?php else: ?>
        <?php foreach ($accommodations as $a): ?>
        <tr>
          <td style="color:#888;font-size:.85rem;"><?= $a['id'] ?></td>
          <td>
            <strong><?= htmlspecialchars($a['name']) ?></strong><br>
            <small style="color:#888;"><?= htmlspecialchars(substr($a['description'], 0, 60)) ?>...</small>
          </td>
          <td><span class="badge-ok"><?= ucfirst(htmlspecialchars($a['type'])) ?></span></td>
          <td><strong style="color:#0a3d62;">₱<?= number_format($a['price'], 2) ?></strong></td>
          <td style="font-size:.8rem;color:#888;"><?= $a['lat'] ?>, <?= $a['lng'] ?></td>
          <td style="white-space:nowrap;">
            <a href="?edit=<?= $a['id'] ?>" class="btn btn-gold btn-sm">✏️ Edit</a>
            <form method="POST" style="display:inline;"
              data-confirm
              data-icon="🏠"
              data-title="Delete Accommodation?"
              data-msg="Delete &quot;<?= htmlspecialchars(addslashes($a['name'])) ?>&quot;? This cannot be undone."
              data-ok="Yes, Delete">
              <?= csrf_field() ?>
              <input type="hidden" name="delete_id" value="<?= $a['id'] ?>">
              <button type="submit" class="btn btn-danger btn-sm">🗑️ Delete</button>
            </form>
          </td>
        </tr>
        <?php endforeach ?>
      <?php endif ?>
    </tbody>
  </table>
</div>

<!-- ── ADD / EDIT MODAL ────────────────────────────────────── -->
<div class="modal-bg <?= $editItem ? 'open' : '' ?>" id="modal">
  <div class="modal-box" style="max-width:680px;">
    <h3><?= $editItem ? '✏️ Edit Accommodation' : '➕ Add Accommodation' ?></h3>

    <form method="POST">
      <?= csrf_field() ?>
      <input type="hidden" name="save" value="1">
      <input type="hidden" name="id" value="<?= (int)($editItem['id'] ?? 0) ?>">

      <!-- Name & Type -->
      <div class="form-row">
        <div class="form-group">
          <label>Name <span style="color:red">*</span></label>
          <input type="text" name="name" value="<?= htmlspecialchars($editItem['name'] ?? '') ?>" required maxlength="120" placeholder="e.g. Palms Farm Resort">
        </div>
        <div class="form-group">
          <label>Type <span style="color:red">*</span></label>
          <select name="type" required>
            <option value="">-- Select --</option>
            <?php foreach (['resort','inn','homestay'] as $t): ?>
              <option value="<?= $t ?>" <?= ($editItem['type'] ?? '') === $t ? 'selected' : '' ?>>
                <?= ucfirst($t) ?>
              </option>
            <?php endforeach ?>
          </select>
        </div>
      </div>

      <!-- Price & Image -->
      <div class="form-row">
        <div class="form-group">
          <label>Price per Night (₱) <span style="color:red">*</span></label>
          <input type="number" name="price" step="0.01" min="0" value="<?= $editItem['price'] ?? '' ?>" required placeholder="1500">
        </div>
        <div class="form-group">
          <label>Image <small style="color:#888;">(filename or URL)</small></label>
          <input type="text" name="img" value="<?= htmlspecialchars($editItem['img'] ?? '') ?>" maxlength="500" placeholder="palms_farm.jpg">
        </div>
      </div>

      <!-- Short Description -->
      <div class="form-group">
        <label>Short Description <span style="color:red">*</span></label>
        <textarea name="description" rows="2" required maxlength="300"><?= htmlspecialchars($editItem['description'] ?? '') ?></textarea>
      </div>

      <!-- Full Description -->
      <div class="form-group">
        <label>Full Description</label>
        <textarea name="full_desc" rows="3" maxlength="2000"><?= htmlspecialchars($editItem['full_desc'] ?? '') ?></textarea>
      </div>

      <!-- Amenities -->
      <div class="form-group">
        <label>Amenities <small style="color:#888;">(comma-separated)</small></label>
        <input type="text" name="amenities"
          value="<?= htmlspecialchars(implode(', ', json_decode($editItem['amenities'] ?? '[]', true) ?: [])) ?>"
          placeholder="Wi-Fi, Pool, Breakfast" maxlength="500">
      </div>

      <!-- Coordinates -->
      <div class="form-row">
        <div class="form-group">
          <label>Latitude</label>
          <input type="text" name="lat" value="<?= $editItem['lat'] ?? '' ?>" placeholder="14.1090">
        </div>
        <div class="form-group">
          <label>Longitude</label>
          <input type="text" name="lng" value="<?= $editItem['lng'] ?? '' ?>" placeholder="122.8730">
        </div>
      </div>

      <div style="display:flex;gap:10px;margin-top:8px;">
        <button type="submit" class="btn btn-primary">
          <?= $editItem ? '💾 Update Accommodation' : '➕ Add Accommodation' ?>
        </button>
        <button type="button" class="btn btn-danger" onclick="closeModal()">Cancel</button>
      </div>
    </form>
  </div>
</div>

<script>
function openModal()  { document.getElementById('modal').classList.add('open'); }
function closeModal() {
  document.getElementById('modal').classList.remove('open');
  window.location.href = 'accommodations.php';
}
document.getElementById('modal').addEventListener('click', function(e) {
  if (e.target === this) closeModal();
});
</script>