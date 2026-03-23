<?php
$pageTitle = 'Locations — Admin Panel';
require_once __DIR__ . '/../includes/functions.php';
startSession();
requireAdminLogin();
$db = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCsrf($_POST['csrf'] ?? '')) {
    $action = $_POST['action'] ?? '';
    if ($action === 'add') {
        $lga  = sanitize($_POST['lga'] ?? '');
        $town = sanitize($_POST['town'] ?? '');
        if ($lga && $town) {
            $stmt = $db->prepare("INSERT IGNORE INTO locations (lga,town) VALUES (?,?)");
            $stmt->bind_param('ss',$lga,$town); $stmt->execute();
            setFlash('success','Location added.');
        }
    } elseif ($action === 'delete') {
        $id = (int)($_POST['loc_id'] ?? 0);
        $d = $db->prepare("DELETE FROM locations WHERE id=?"); $d->bind_param('i',$id); $d->execute();
        setFlash('info','Location removed.');
    } elseif ($action === 'toggle') {
        $id = (int)($_POST['loc_id'] ?? 0);
        $t = $db->prepare("UPDATE locations SET status=IF(status='active','inactive','active') WHERE id=?");
        $t->bind_param('i',$id); $t->execute();
        setFlash('success','Status toggled.');
    }
    header('Location: '.$_SERVER['PHP_SELF']); exit;
}

$lgas = $db->query("SELECT lga, COUNT(*) as town_count, SUM(status='active') as active FROM locations GROUP BY lga ORDER BY lga")->fetch_all(MYSQLI_ASSOC);
$search = sanitize($_GET['q'] ?? '');
$where = $search ? "WHERE lga LIKE '%$search%' OR town LIKE '%$search%'" : '';
$locations = $db->query("SELECT * FROM locations $where ORDER BY lga,town")->fetch_all(MYSQLI_ASSOC);
require_once __DIR__ . '/includes/header.php';
?>
<?php showFlash(); ?>
<div class="grid-2">
  <!-- ADD FORM -->
  <div>
    <div class="card mb-3">
      <div class="card-header"><h3>Add Location</h3></div>
      <div class="card-body">
        <form method="POST">
          <input type="hidden" name="csrf" value="<?= csrfToken() ?>">
          <input type="hidden" name="action" value="add">
          <div class="form-group"><label class="form-label">LGA Name</label><input type="text" name="lga" class="form-control" required placeholder="e.g. Sagamu" list="lga-list"><datalist id="lga-list"><?php foreach($lgas as $l): ?><option value="<?= htmlspecialchars($l['lga']) ?>"><?php endforeach; ?></datalist></div>
          <div class="form-group"><label class="form-label">Town Name</label><input type="text" name="town" class="form-control" required placeholder="e.g. Sagamu Central"></div>
          <button type="submit" class="btn btn-primary btn-block">Add Location</button>
        </form>
      </div>
    </div>
    <!-- LGA Summary -->
    <div class="card">
      <div class="card-header"><h3>LGA Summary (<?= count($lgas) ?> LGAs)</h3></div>
      <div style="max-height:400px;overflow-y:auto">
        <table>
          <thead><tr><th>LGA</th><th>Towns</th><th>Active</th></tr></thead>
          <tbody>
          <?php foreach ($lgas as $l): ?>
          <tr><td style="font-weight:600"><?= htmlspecialchars($l['lga']) ?></td><td><?= $l['town_count'] ?></td><td><span class="badge badge-green"><?= $l['active'] ?></span></td></tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
  <!-- LOCATIONS TABLE -->
  <div>
    <div class="flex-between mb-2">
      <h3>All Towns (<?= count($locations) ?>)</h3>
      <form method="GET"><input type="text" name="q" class="form-control" value="<?= htmlspecialchars($search) ?>" placeholder="Search..." style="width:200px"><button type="submit" class="btn btn-secondary btn-sm" style="margin-left:8px">Search</button></form>
    </div>
    <div class="table-wrap" style="max-height:600px;overflow-y:auto">
      <table>
        <thead><tr><th>LGA</th><th>Town</th><th>Status</th><th>Actions</th></tr></thead>
        <tbody>
        <?php foreach ($locations as $loc): ?>
        <tr>
          <td class="text-small text-gray"><?= htmlspecialchars($loc['lga']) ?></td>
          <td style="font-weight:600"><?= htmlspecialchars($loc['town']) ?></td>
          <td><span class="badge <?= $loc['status']==='active'?'badge-green':'badge-red' ?>"><?= ucfirst($loc['status']) ?></span></td>
          <td>
            <form method="POST" style="display:inline"><input type="hidden" name="csrf" value="<?= csrfToken() ?>"><input type="hidden" name="action" value="toggle"><input type="hidden" name="loc_id" value="<?= $loc['id'] ?>"><button class="btn btn-secondary btn-sm" style="padding:3px 8px"><?= $loc['status']==='active'?'Disable':'Enable' ?></button></form>
            <form method="POST" style="display:inline" onsubmit="return confirm('Delete?')"><input type="hidden" name="csrf" value="<?= csrfToken() ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="loc_id" value="<?= $loc['id'] ?>"><button class="btn btn-danger btn-sm" style="padding:3px 8px">✕</button></form>
          </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
