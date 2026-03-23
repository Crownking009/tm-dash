<?php
$pageTitle = 'Ads & Featured — Admin Panel';
require_once __DIR__ . '/../includes/functions.php';
startSession();
requireAdminLogin();
$db = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCsrf($_POST['csrf'] ?? '')) {
    $action = sanitize($_POST['action'] ?? '');
    if ($action === 'update_status') {
        $id = (int)($_POST['ad_id'] ?? 0);
        $status = sanitize($_POST['status'] ?? '');
        if (in_array($status, ['pending','active','expired','rejected'])) {
            $s = $db->prepare("UPDATE ads SET status=? WHERE id=?"); $s->bind_param('si',$status,$id); $s->execute();
            setFlash('success','Ad status updated.');
        }
    } elseif ($action === 'add_ad') {
        $vendorId = (int)($_POST['vendor_id'] ?? 0);
        $type     = sanitize($_POST['type'] ?? '');
        $title    = sanitize($_POST['title'] ?? '');
        $link     = sanitize($_POST['link'] ?? '');
        $start    = sanitize($_POST['start_date'] ?? '');
        $end      = sanitize($_POST['end_date'] ?? '');
        $paid     = (float)($_POST['amount_paid'] ?? 0);
        $imagePath = null;
        if (!empty($_FILES['ad_image']['name'])) {
            $up = uploadImage($_FILES['ad_image'], 'banners');
            if (!isset($up['error'])) $imagePath = $up['filename'];
            else { setFlash('error', $up['error']); header('Location: '.$_SERVER['PHP_SELF']); exit; }
        }
        $stmt = $db->prepare("INSERT INTO ads (vendor_id,type,image,title,link,start_date,end_date,amount_paid,status) VALUES (?,?,?,?,?,?,?,'active',?)");
        // Fix param order
        $stmt2 = $db->prepare("INSERT INTO ads (vendor_id,type,image,title,link,start_date,end_date,amount_paid,status) VALUES (?,?,?,?,?,?,?,?,'active')");
        $stmt2->bind_param('issssssd',$vendorId,$type,$imagePath,$title,$link,$start,$end,$paid);
        if ($stmt2->execute()) setFlash('success','Ad created.'); else setFlash('error','Failed.');
    } elseif ($action === 'delete_ad') {
        $id = (int)($_POST['ad_id'] ?? 0);
        $ad = $db->query("SELECT image FROM ads WHERE id=$id")->fetch_assoc();
        if ($ad && $ad['image']) deleteImage($ad['image']);
        $d = $db->prepare("DELETE FROM ads WHERE id=?"); $d->bind_param('i',$id); $d->execute();
        setFlash('info','Ad deleted.');
    }
    header('Location: '.$_SERVER['PHP_SELF']); exit;
}

$ads = $db->query("SELECT a.*, v.name as vendor_name FROM ads a LEFT JOIN vendors v ON a.vendor_id=v.id ORDER BY a.created_at DESC")->fetch_all(MYSQLI_ASSOC);
$vendors = $db->query("SELECT id, name FROM vendors WHERE status='active' ORDER BY name")->fetch_all(MYSQLI_ASSOC);
require_once __DIR__ . '/includes/header.php';
?>
<?php showFlash(); ?>
<div class="flex-between mb-3">
  <h3>Ads & Featured Listings (<?= count($ads) ?>)</h3>
  <button onclick="openModal('add-ad-modal')" class="btn btn-primary">+ Create Ad</button>
</div>

<div class="table-wrap">
  <table>
    <thead><tr><th>Vendor</th><th>Type</th><th>Title</th><th>Period</th><th>Amount</th><th>Views/Clicks</th><th>Status</th><th>Actions</th></tr></thead>
    <tbody>
    <?php foreach ($ads as $ad): ?>
    <tr>
      <td style="font-weight:600"><?= htmlspecialchars($ad['vendor_name']??'—') ?></td>
      <td><span class="badge badge-blue text-xs"><?= str_replace('_',' ',ucfirst($ad['type'])) ?></span></td>
      <td><?= htmlspecialchars($ad['title']??'—') ?></td>
      <td class="text-small text-gray"><?= $ad['start_date']?formatDate($ad['start_date'],'d M'):'—' ?> – <?= $ad['end_date']?formatDate($ad['end_date'],'d M'):'—' ?></td>
      <td><?= $ad['amount_paid'] > 0 ? formatMoney($ad['amount_paid']) : 'Free' ?></td>
      <td class="text-small"><?= $ad['views'] ?> / <?= $ad['clicks'] ?></td>
      <td>
        <select onchange="updateAdStatus(<?= $ad['id'] ?>, this.value)" class="form-control" style="width:auto;padding:4px 8px;font-size:12px">
          <?php foreach (['pending','active','expired','rejected'] as $s): ?><option value="<?= $s ?>" <?= $ad['status']===$s?'selected':'' ?>><?= ucfirst($s) ?></option><?php endforeach; ?>
        </select>
      </td>
      <td>
        <form method="POST" style="display:inline" onsubmit="return confirm('Delete ad?')">
          <input type="hidden" name="csrf" value="<?= csrfToken() ?>">
          <input type="hidden" name="action" value="delete_ad">
          <input type="hidden" name="ad_id" value="<?= $ad['id'] ?>">
          <button type="submit" class="btn btn-danger btn-sm">Delete</button>
        </form>
      </td>
    </tr>
    <?php endforeach; ?>
    <?php if (empty($ads)): ?><tr><td colspan="8" style="text-align:center;padding:40px;color:var(--gray-500)">No ads yet</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>

<!-- ADD AD MODAL -->
<div class="modal-backdrop" id="add-ad-modal">
  <div class="modal" style="max-width:580px">
    <div class="modal-header"><h3>Create Ad / Featured Listing</h3><button class="modal-close">✕</button></div>
    <form method="POST" enctype="multipart/form-data">
      <div class="modal-body">
        <input type="hidden" name="csrf" value="<?= csrfToken() ?>">
        <input type="hidden" name="action" value="add_ad">
        <div class="form-group"><label class="form-label">Vendor *</label><select name="vendor_id" class="form-control" required><option value="">Select vendor</option><?php foreach ($vendors as $v): ?><option value="<?= $v['id'] ?>"><?= htmlspecialchars($v['name']) ?></option><?php endforeach; ?></select></div>
        <div class="form-group"><label class="form-label">Ad Type *</label><select name="type" class="form-control" required><option value="homepage_banner">Homepage Banner</option><option value="featured_restaurant">Featured Restaurant</option><option value="top_listing">Top Listing</option><option value="category_banner">Category Banner</option></select></div>
        <div class="form-group"><label class="form-label">Title</label><input type="text" name="title" class="form-control" placeholder="Ad headline"></div>
        <div class="form-group"><label class="form-label">Link URL</label><input type="url" name="link" class="form-control" placeholder="https://..."></div>
        <div class="grid-2">
          <div class="form-group"><label class="form-label">Start Date</label><input type="date" name="start_date" class="form-control"></div>
          <div class="form-group"><label class="form-label">End Date</label><input type="date" name="end_date" class="form-control"></div>
        </div>
        <div class="form-group"><label class="form-label">Amount Paid (₦)</label><input type="number" name="amount_paid" class="form-control" min="0" step="100" value="0"></div>
        <div class="form-group"><label class="form-label">Ad Image</label><input type="file" name="ad_image" accept="image/*" data-preview="ad-preview" class="form-control"><img id="ad-preview" style="display:none;margin-top:8px;width:100%;max-height:120px;object-fit:cover;border-radius:8px" alt=""></div>
      </div>
      <div class="modal-footer"><button type="button" onclick="closeModal('add-ad-modal')" class="btn btn-secondary">Cancel</button><button type="submit" class="btn btn-primary">Create Ad</button></div>
    </form>
  </div>
</div>
<script>
function updateAdStatus(adId, status) {
  fetch(window.SITE_URL+'/admin/ajax/update_ad.php',{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:`csrf=${window.CSRF_TOKEN}&ad_id=${adId}&status=${status}`})
  .then(r=>r.json()).then(d=>{ if(d.success)showToast('Status updated','success'); else showToast('Error','error'); });
}
</script>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
