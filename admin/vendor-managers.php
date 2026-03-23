<?php
$pageTitle = 'Vendor Managers — Admin Panel';
require_once __DIR__ . '/../includes/functions.php';
startSession();
requireAdminLogin();
$db = getDB();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCsrf($_POST['csrf'] ?? '')) {
    $action = $_POST['action'] ?? '';
    if ($action === 'add') {
        $name  = sanitize($_POST['name'] ?? '');
        $email = filter_var(trim($_POST['email'] ?? ''), FILTER_SANITIZE_EMAIL);
        $phone = sanitize($_POST['phone'] ?? '');
        $pass  = $_POST['password'] ?? '';
        $lgas  = isset($_POST['assigned_lgas']) ? json_encode(array_map('sanitize', $_POST['assigned_lgas'])) : '[]';
        if (!$name || !$email || strlen($pass) < 6) { $errors[] = 'Name, email and password (6+ chars) required.'; }
        else {
            $check = $db->prepare("SELECT id FROM vendor_managers WHERE email=?");
            $check->bind_param('s',$email); $check->execute();
            if ($check->get_result()->num_rows > 0) { $errors[] = 'Email already used.'; }
            else {
                $hash = hashPassword($pass);
                $stmt = $db->prepare("INSERT INTO vendor_managers (name,email,phone,password,assigned_lgas,created_by) VALUES (?,?,?,?,?,?)");
                $stmt->bind_param('sssssi',$name,$email,$phone,$hash,$lgas,$_SESSION['admin_id']);
                if ($stmt->execute()) { setFlash('success','Vendor manager created.'); header('Location: '.$_SERVER['PHP_SELF']); exit; }
                else { $errors[] = 'Creation failed.'; }
            }
        }
    } elseif ($action === 'delete') {
        $id = (int)($_POST['vm_id'] ?? 0);
        $db->prepare("DELETE FROM vendor_managers WHERE id=?")->bind_param('i',$id);
        $d = $db->prepare("DELETE FROM vendor_managers WHERE id=?"); $d->bind_param('i',$id); $d->execute();
        setFlash('info','Vendor manager removed.'); header('Location: '.$_SERVER['PHP_SELF']); exit;
    } elseif ($action === 'toggle') {
        $id = (int)($_POST['vm_id'] ?? 0);
        $t = $db->prepare("UPDATE vendor_managers SET status = IF(status='active','inactive','active') WHERE id=?");
        $t->bind_param('i',$id); $t->execute();
        setFlash('success','Status updated.'); header('Location: '.$_SERVER['PHP_SELF']); exit;
    }
}
$managers = $db->query("SELECT vm.*, COUNT(v.id) as vendor_count FROM vendor_managers vm LEFT JOIN vendors v ON v.managed_by=vm.id GROUP BY vm.id ORDER BY vm.created_at DESC")->fetch_all(MYSQLI_ASSOC);
$allLgas = getAllLGAs();
require_once __DIR__ . '/includes/header.php';
?>
<?php showFlash(); ?>
<?php if ($errors): ?><div class="flash flash-error"><?= implode('<br>',array_map('htmlspecialchars',$errors)) ?></div><?php endif; ?>
<div class="flex-between mb-3">
  <h3>Vendor Managers (<?= count($managers) ?>)</h3>
  <button onclick="openModal('add-vm-modal')" class="btn btn-primary">+ Add Manager</button>
</div>
<div class="table-wrap">
  <table>
    <thead><tr><th>Name</th><th>Email</th><th>Phone</th><th>Assigned LGAs</th><th>Vendors</th><th>Status</th><th>Actions</th></tr></thead>
    <tbody>
    <?php foreach ($managers as $vm): ?>
    <tr>
      <td style="font-weight:600"><?= htmlspecialchars($vm['name']) ?></td>
      <td class="text-small"><?= htmlspecialchars($vm['email']) ?></td>
      <td class="text-small"><?= htmlspecialchars($vm['phone']??'—') ?></td>
      <td class="text-small"><?php $lgas=json_decode($vm['assigned_lgas']??'[]',true); echo $lgas ? implode(', ',array_slice($lgas,0,3)).(count($lgas)>3?'...':'') : 'All LGAs'; ?></td>
      <td style="text-align:center"><?= $vm['vendor_count'] ?></td>
      <td><span class="badge <?= $vm['status']==='active'?'badge-green':'badge-red' ?>"><?= ucfirst($vm['status']) ?></span></td>
      <td>
        <form method="POST" style="display:inline"><input type="hidden" name="csrf" value="<?= csrfToken() ?>"><input type="hidden" name="action" value="toggle"><input type="hidden" name="vm_id" value="<?= $vm['id'] ?>"><button type="submit" class="btn btn-secondary btn-sm"><?= $vm['status']==='active'?'Disable':'Enable' ?></button></form>
        <form method="POST" style="display:inline" onsubmit="return confirm('Delete this manager?')"><input type="hidden" name="csrf" value="<?= csrfToken() ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="vm_id" value="<?= $vm['id'] ?>"><button type="submit" class="btn btn-danger btn-sm">Delete</button></form>
      </td>
    </tr>
    <?php endforeach; ?>
    <?php if (empty($managers)): ?><tr><td colspan="7" style="text-align:center;padding:40px;color:var(--gray-500)">No vendor managers yet</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>
<!-- ADD MODAL -->
<div class="modal-backdrop" id="add-vm-modal">
  <div class="modal">
    <div class="modal-header"><h3>Add Vendor Manager</h3><button class="modal-close">✕</button></div>
    <form method="POST">
      <div class="modal-body">
        <input type="hidden" name="csrf" value="<?= csrfToken() ?>">
        <input type="hidden" name="action" value="add">
        <div class="form-group"><label class="form-label">Full Name *</label><input type="text" name="name" class="form-control" required></div>
        <div class="form-group"><label class="form-label">Email *</label><input type="email" name="email" class="form-control" required></div>
        <div class="form-group"><label class="form-label">Phone</label><input type="tel" name="phone" class="form-control"></div>
        <div class="form-group"><label class="form-label">Password *</label><input type="password" name="password" class="form-control" required minlength="6"></div>
        <div class="form-group">
          <label class="form-label">Assigned LGAs (leave unchecked for all)</label>
          <div style="display:flex;flex-wrap:wrap;gap:8px;max-height:180px;overflow-y:auto;border:2px solid var(--gray-100);border-radius:var(--radius-sm);padding:12px">
            <?php foreach ($allLgas as $l): ?>
            <label style="display:flex;align-items:center;gap:4px;font-size:13px;cursor:pointer">
              <input type="checkbox" name="assigned_lgas[]" value="<?= htmlspecialchars($l['lga']) ?>"> <?= htmlspecialchars($l['lga']) ?>
            </label>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
      <div class="modal-footer"><button type="button" onclick="closeModal('add-vm-modal')" class="btn btn-secondary">Cancel</button><button type="submit" class="btn btn-primary">Create Manager</button></div>
    </form>
  </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
