<?php
// ============================================================
//  ADMIN — Destinations CRUD
// ============================================================
$pageTitle = '🏝️ Destinations';
require_once __DIR__ . '/header.php';

$alert = '';

// ── DELETE ───────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    if (!csrf_verify()) {
        $alert = '<div class="alert alert-error">❌ Invalid request.</div>';
    } else {
        $pdo->prepare('DELETE FROM destinations WHERE id=?')->execute([(int)$_POST['delete_id']]);
        $alert = '<div class="alert alert-success">✅ Destination deleted.</div>';
    }
}

// ── ADD / EDIT ───────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save'])) {
    if (!csrf_verify()) {
        $alert = '<div class="alert alert-error">❌ Invalid request.</div>';
    } else {
        $id         = (int)($_POST['id'] ?? 0);
        $name       = clean($_POST['name']        ?? '');
        $type       = clean($_POST['type']        ?? '');
        $img        = clean($_POST['img']         ?? '');
        $desc       = clean($_POST['description'] ?? '');
        $full       = clean($_POST['full_desc']   ?? '');
        $rating     = max(1, min(5, (int)($_POST['rating'] ?? 5)));
        $lat        = (float)($_POST['lat']       ?? 0);
        $lng        = (float)($_POST['lng']       ?? 0);
        $tags       = json_encode(array_map('trim', explode(',', $_POST['tags']       ?? '')));
        $activities = json_encode(array_map('trim', explode(',', $_POST['activities'] ?? '')));

        if ($id > 0) {
            $pdo->prepare('
                UPDATE destinations
                SET name=?,type=?,img=?,description=?,full_desc=?,rating=?,tags=?,activities=?,lat=?,lng=?
                WHERE id=?
            ')->execute([$name,$type,$img,$desc,$full,$rating,$tags,$activities,$lat,$lng,$id]);
            $alert = '<div class="alert alert-success">✅ Destination updated.</div>';
        } else {
            $pdo->prepare('
                INSERT INTO destinations (name,type,img,description,full_desc,rating,tags,activities,lat,lng)
                VALUES (?,?,?,?,?,?,?,?,?,?)
            ')->execute([$name,$type,$img,$desc,$full,$rating,$tags,$activities,$lat,$lng]);
            $alert = '<div class="alert alert-success">✅ Destination added.</div>';
        }
    }
}

// ── FETCH ALL ────────────────────────────────────────────────
$destinations = $pdo->query('SELECT * FROM destinations ORDER BY id')->fetchAll();

// ── FETCH EDIT ITEM ──────────────────────────────────────────
$editItem = null;
if (isset($_GET['edit'])) {
    $s = $pdo->prepare('SELECT * FROM destinations WHERE id=?');
    $s->execute([(int)$_GET['edit']]);
    $editItem = $s->fetch();
}
?>

<?= $alert ?>

<div class="section">
  <div class="section-header">
    <h3>All Destinations (<?= count($destinations) ?>)</h3>
    <button class="btn btn-primary" onclick="openModal()">+ Add Destination</button>
  </div>

  <table>
    <thead>
      <tr>
        <th>#</th>
        <th>Name</th>
        <th>Type</th>
        <th>Rating</th>
        <th>Lat / Lng</th>
        <th>Actions</th>
      </tr>
    </thead>
    <tbody>
      <?php if (empty($destinations)): ?>
        <tr><td colspan="6" class="empty">No destinations yet.</td></tr>
      <?php else: ?>
        <?php foreach ($destinations as $d): ?>
        <tr>
          <td style="color:#888;font-size:.85rem;"><?= $d['id'] ?></td>
          <td>
            <strong><?= htmlspecialchars($d['name']) ?></strong><br>
            <small style="color:#888;"><?= htmlspecialchars(substr($d['description'], 0, 60)) ?>...</small>
          </td>
          <td>
            <span class="badge-ok"><?= ucfirst(htmlspecialchars($d['type'])) ?></span>
          </td>
          <td>
            <?php
              $stars = (int)$d['rating'];
              echo str_repeat('⭐', $stars) . str_repeat('☆', 5 - $stars);
            ?>
          </td>
          <td style="font-size:.8rem;color:#888;"><?= $d['lat'] ?>, <?= $d['lng'] ?></td>
          <td style="white-space:nowrap;">
            <a href="?edit=<?= $d['id'] ?>" class="btn btn-gold btn-sm">✏️ Edit</a>
            <form method="POST" style="display:inline;"
              data-confirm
              data-icon="🏝️"
              data-title="Delete Destination?"
              data-msg="Delete &quot;<?= htmlspecialchars(addslashes($d['name'])) ?>&quot;? This cannot be undone."
              data-ok="Yes, Delete">
              <?= csrf_field() ?>
              <input type="hidden" name="delete_id" value="<?= $d['id'] ?>">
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
    <h3><?= $editItem ? '✏️ Edit Destination' : '➕ Add Destination' ?></h3>

    <form method="POST">
      <?= csrf_field() ?>
      <input type="hidden" name="save" value="1">
      <input type="hidden" name="id" value="<?= (int)($editItem['id'] ?? 0) ?>">

      <!-- Name & Type -->
      <div class="form-row">
        <div class="form-group">
          <label>Name <span style="color:red">*</span></label>
          <input type="text" name="name" value="<?= htmlspecialchars($editItem['name'] ?? '') ?>" required maxlength="120" placeholder="e.g. Calaguas Islands">
        </div>
        <div class="form-group">
          <label>Type <span style="color:red">*</span></label>
          <select name="type" required>
            <option value="">-- Select --</option>
            <?php foreach (['island','beach','waterfall','mountain'] as $t): ?>
              <option value="<?= $t ?>" <?= ($editItem['type'] ?? '') === $t ? 'selected' : '' ?>>
                <?= ucfirst($t) ?>
              </option>
            <?php endforeach ?>
          </select>
        </div>
      </div>

      <!-- Image URL -->
      <div class="form-group">
        <label>Image <small style="color:#888;">(filename e.g. apuao_grande.jpg, or full URL)</small></label>
        <input type="text" name="img" value="<?= htmlspecialchars($editItem['img'] ?? '') ?>" maxlength="500" placeholder="apuao_grande.jpg">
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

      <!-- Tags & Activities -->
      <div class="form-row">
        <div class="form-group">
          <label>Tags <small style="color:#888;">(comma-separated)</small></label>
          <input type="text" name="tags"
            value="<?= htmlspecialchars(implode(', ', json_decode($editItem['tags'] ?? '[]', true) ?: [])) ?>"
            placeholder="Snorkeling, Camping" maxlength="300">
        </div>
        <div class="form-group">
          <label>Activities <small style="color:#888;">(comma-separated)</small></label>
          <input type="text" name="activities"
            value="<?= htmlspecialchars(implode(', ', json_decode($editItem['activities'] ?? '[]', true) ?: [])) ?>"
            placeholder="Swimming, Hiking" maxlength="500">
        </div>
      </div>

      <!-- Rating -->
      <div class="form-group">
        <label>Rating (1–5 stars)</label>
        <select name="rating">
          <?php for ($i = 5; $i >= 1; $i--): ?>
            <option value="<?= $i ?>" <?= (int)($editItem['rating'] ?? 5) === $i ? 'selected' : '' ?>>
              <?= $i ?> <?= str_repeat('⭐', $i) ?>
            </option>
          <?php endfor ?>
        </select>
      </div>

      <!-- Coordinates -->
      <div class="form-row">
        <div class="form-group">
          <label>Latitude</label>
          <input type="text" name="lat" value="<?= $editItem['lat'] ?? '' ?>" placeholder="14.3247">
        </div>
        <div class="form-group">
          <label>Longitude</label>
          <input type="text" name="lng" value="<?= $editItem['lng'] ?? '' ?>" placeholder="122.9264">
        </div>
      </div>

      <div style="display:flex;gap:10px;margin-top:8px;">
        <button type="submit" class="btn btn-primary">
          <?= $editItem ? '💾 Update Destination' : '➕ Add Destination' ?>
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
  window.location.href = 'destinations.php';
}
document.getElementById('modal').addEventListener('click', function(e) {
  if (e.target === this) closeModal();
});
</script>