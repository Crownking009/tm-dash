<?php
$pageTitle = 'Payouts — Admin Panel';
require_once __DIR__ . '/../includes/functions.php';
startSession();
requireAdminLogin();
$db = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCsrf($_POST['csrf'] ?? '')) {
    $wId    = (int)($_POST['withdrawal_id'] ?? 0);
    $action = sanitize($_POST['action'] ?? '');
    $note   = sanitize($_POST['admin_note'] ?? '');
    $w = $db->prepare("SELECT * FROM withdrawals WHERE id=?");
    $w->bind_param('i',$wId); $w->execute();
    $withdrawal = $w->get_result()->fetch_assoc();
    if ($withdrawal && $withdrawal['status'] === 'pending') {
        if ($action === 'approve') {
            $stmt = $db->prepare("UPDATE withdrawals SET status='approved', admin_note=?, processed_by=?, processed_at=NOW() WHERE id=?");
            $stmt->bind_param('sii',$note,$_SESSION['admin_id'],$wId); $stmt->execute();
            sendNotification('vendor',$withdrawal['vendor_id'],'Withdrawal Approved','Your withdrawal of '.formatMoney($withdrawal['amount']).' has been approved and will be processed shortly.','payout',$wId);
            setFlash('success','Withdrawal approved.');
        } elseif ($action === 'paid') {
            $stmt = $db->prepare("UPDATE withdrawals SET status='paid', admin_note=?, processed_by=?, processed_at=NOW() WHERE id=?");
            $stmt->bind_param('sii',$note,$_SESSION['admin_id'],$wId); $stmt->execute();
            $desc = "Withdrawal paid";
            $tx = $db->prepare("INSERT INTO vendor_transactions (vendor_id,withdrawal_id,type,amount,description) VALUES (?,'debit',?,?)");
            $tx2 = $db->prepare("INSERT INTO vendor_transactions (vendor_id,withdrawal_id,type,amount,description) VALUES (?,?,'debit',?,?)");
            $tx2->bind_param('iids',$withdrawal['vendor_id'],$wId,$withdrawal['amount'],$desc); $tx2->execute();
            sendNotification('vendor',$withdrawal['vendor_id'],'💸 Payment Sent!','Your withdrawal of '.formatMoney($withdrawal['amount']).' has been paid to your bank account.','payout',$wId);
            setFlash('success','Marked as paid.');
        } elseif ($action === 'reject') {
            $stmt = $db->prepare("UPDATE withdrawals SET status='rejected', admin_note=?, processed_by=?, processed_at=NOW() WHERE id=?");
            $stmt->bind_param('sii',$note,$_SESSION['admin_id'],$wId); $stmt->execute();
            // Refund wallet
            $db->prepare("UPDATE vendors SET wallet_balance=wallet_balance+? WHERE id=?")->bind_param('di',$withdrawal['amount'],$withdrawal['vendor_id']);
            $refund = $db->prepare("UPDATE vendors SET wallet_balance=wallet_balance+? WHERE id=?");
            $refund->bind_param('di',$withdrawal['amount'],$withdrawal['vendor_id']); $refund->execute();
            sendNotification('vendor',$withdrawal['vendor_id'],'Withdrawal Rejected','Your withdrawal of '.formatMoney($withdrawal['amount']).' was rejected. Reason: '.$note.'. Funds have been returned to your wallet.','payout',$wId);
            setFlash('info','Withdrawal rejected. Funds refunded.');
        }
    }
    header('Location: '.$_SERVER['PHP_SELF']); exit;
}

$filter = sanitize($_GET['filter'] ?? 'pending');
$page = max(1,(int)($_GET['page']??1)); $perPage=20; $offset=($page-1)*$perPage;
$whereMap = ['pending'=>"w.status='pending'",'all'=>'1=1','approved'=>"w.status='approved'",'paid'=>"w.status='paid'",'rejected'=>"w.status='rejected'"];
$where = $whereMap[$filter] ?? $whereMap['pending'];
$total = $db->query("SELECT COUNT(*) FROM withdrawals w WHERE $where")->fetch_row()[0];
$totalPages = ceil($total/$perPage);
$withdrawals = $db->query("SELECT w.*, v.name as vendor_name, v.email as vendor_email FROM withdrawals w JOIN vendors v ON w.vendor_id=v.id WHERE $where ORDER BY w.requested_at DESC LIMIT $perPage OFFSET $offset")->fetch_all(MYSQLI_ASSOC);

require_once __DIR__ . '/includes/header.php';
?>
<?php showFlash(); ?>

<div class="filter-tabs mb-3">
  <?php foreach (['pending'=>'Pending','approved'=>'Approved','paid'=>'Paid','all'=>'All'] as $k=>$l): ?>
  <a href="?filter=<?= $k ?>" class="filter-tab <?= $filter===$k?'active':'' ?>"><?= $l ?><?= $k==='pending'&&$total>0?" ($total)":'' ?></a>
  <?php endforeach; ?>
</div>

<?php if (empty($withdrawals)): ?>
  <div class="empty-state"><div class="icon">💸</div><h3>No <?= $filter ?> payouts</h3></div>
<?php else: ?>
<div class="table-wrap">
  <table>
    <thead><tr><th>Date</th><th>Vendor</th><th>Amount</th><th>Bank Details</th><th>Status</th><th>Note</th><th>Actions</th></tr></thead>
    <tbody>
    <?php foreach ($withdrawals as $w): ?>
    <tr>
      <td class="text-small"><?= formatDate($w['requested_at'],'d M Y') ?></td>
      <td><strong><?= htmlspecialchars($w['vendor_name']) ?></strong><br><span class="text-gray text-xs"><?= htmlspecialchars($w['vendor_email']) ?></span></td>
      <td style="font-weight:800;font-size:1.1rem"><?= formatMoney($w['amount']) ?></td>
      <td class="text-small"><?= htmlspecialchars($w['bank_name']) ?><br><strong><?= htmlspecialchars($w['account_number']) ?></strong><br><?= htmlspecialchars($w['account_name']) ?></td>
      <td><?php $cls=['pending'=>'badge-pending','approved'=>'badge-blue','paid'=>'badge-green','rejected'=>'badge-red'][$w['status']]??'badge-gray'; ?><span class="badge <?= $cls ?>"><?= ucfirst($w['status']) ?></span></td>
      <td class="text-small text-gray"><?= $w['admin_note'] ? htmlspecialchars($w['admin_note']) : '—' ?></td>
      <td>
        <?php if ($w['status'] === 'pending'): ?>
        <button onclick="openPayoutModal(<?= $w['id'] ?>, '<?= htmlspecialchars($w['vendor_name']) ?>', '<?= formatMoney($w['amount']) ?>')" class="btn btn-primary btn-sm">Process</button>
        <?php endif; ?>
        <?php if ($w['status'] === 'approved'): ?>
        <form method="POST" style="display:inline">
          <input type="hidden" name="csrf" value="<?= csrfToken() ?>">
          <input type="hidden" name="withdrawal_id" value="<?= $w['id'] ?>">
          <input type="hidden" name="action" value="paid">
          <button type="submit" class="btn btn-success btn-sm" onclick="return confirm('Mark as paid?')">✓ Mark Paid</button>
        </form>
        <?php endif; ?>
      </td>
    </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php if ($totalPages > 1): ?>
<div class="pagination">
  <?php if ($page>1): ?><a href="?filter=<?= $filter ?>&page=<?=$page-1?>">←</a><?php endif; ?>
  <?php for($i=max(1,$page-2);$i<=min($totalPages,$page+2);$i++): ?><?php if($i===$page): ?><span class="active"><?=$i?></span><?php else: ?><a href="?filter=<?= $filter ?>&page=<?=$i?>"><?=$i?></a><?php endif; ?><?php endfor; ?>
  <?php if ($page<$totalPages): ?><a href="?filter=<?= $filter ?>&page=<?=$page+1?>">→</a><?php endif; ?>
</div>
<?php endif; ?>
<?php endif; ?>

<!-- PROCESS PAYOUT MODAL -->
<div class="modal-backdrop" id="payout-modal">
  <div class="modal">
    <div class="modal-header"><h3>Process Withdrawal</h3><button class="modal-close">✕</button></div>
    <div class="modal-body">
      <p id="payout-modal-desc"></p>
      <form method="POST" id="payout-form">
        <input type="hidden" name="csrf" value="<?= csrfToken() ?>">
        <input type="hidden" name="withdrawal_id" id="payout-wid">
        <div class="form-group mt-2">
          <label class="form-label">Admin Note (optional)</label>
          <input type="text" name="admin_note" class="form-control" placeholder="e.g. Processed via GTBank transfer">
        </div>
      </form>
    </div>
    <div class="modal-footer">
      <button onclick="closeModal('payout-modal')" class="btn btn-secondary">Cancel</button>
      <button onclick="submitPayout('reject')" class="btn btn-danger">Reject</button>
      <button onclick="submitPayout('paid')" class="btn btn-success">✓ Mark as Paid</button>
    </div>
  </div>
</div>

<style>
.filter-tabs{display:flex;gap:8px;flex-wrap:wrap}
.filter-tab{padding:8px 16px;border-radius:100px;border:2px solid var(--gray-100);background:var(--white);font-size:13px;font-weight:600;text-decoration:none;color:var(--dark);transition:var(--transition)}
.filter-tab:hover,.filter-tab.active{background:var(--orange);border-color:var(--orange);color:var(--white)}
</style>
<script>
function openPayoutModal(wId, vendor, amount) {
  document.getElementById('payout-wid').value = wId;
  document.getElementById('payout-modal-desc').textContent = `Process withdrawal of ${amount} for ${vendor}`;
  openModal('payout-modal');
}
function submitPayout(action) {
  const form = document.getElementById('payout-form');
  const hidden = document.createElement('input');
  hidden.type = 'hidden'; hidden.name = 'action'; hidden.value = action;
  form.appendChild(hidden);
  form.submit();
}
</script>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
