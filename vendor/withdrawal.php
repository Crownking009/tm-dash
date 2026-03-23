<?php
$pageTitle = 'Withdrawals — Vendor Portal';
require_once __DIR__ . '/../includes/functions.php';
startSession();
requireVendorLogin();
$vendor = getCurrentVendor();
$db = getDB();
$minWithdrawal = (float)(getSetting('min_withdrawal') ?? 1000);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCsrf($_POST['csrf'] ?? '')) {
    $amount  = (float)($_POST['amount'] ?? 0);
    $bank    = sanitize($_POST['bank_name'] ?? $vendor['bank_name'] ?? '');
    $accNum  = sanitize($_POST['account_number'] ?? $vendor['bank_account_number'] ?? '');
    $accName = sanitize($_POST['account_name'] ?? $vendor['bank_account_name'] ?? '');

    if ($amount < $minWithdrawal) { setFlash('error', "Minimum withdrawal is " . formatMoney($minWithdrawal)); }
    elseif ($amount > $vendor['wallet_balance']) { setFlash('error', "Insufficient balance. Available: " . formatMoney($vendor['wallet_balance'])); }
    elseif (!$bank || !$accNum || !$accName) { setFlash('error', 'Bank details are required.'); }
    else {
        // Check for pending request
        $pend = $db->prepare("SELECT id FROM withdrawals WHERE vendor_id=? AND status='pending'");
        $pend->bind_param('i',$vendor['id']); $pend->execute();
        if ($pend->get_result()->num_rows > 0) { setFlash('error', 'You already have a pending withdrawal request.'); }
        else {
            $db->begin_transaction();
            try {
                $stmt = $db->prepare("INSERT INTO withdrawals (vendor_id,amount,bank_name,account_number,account_name) VALUES (?,?,?,?,?)");
                $stmt->bind_param('idsss', $vendor['id'], $amount, $bank, $accNum, $accName);
                $stmt->execute();
                $wId = $db->insert_id;
                // Deduct from wallet
                $db->prepare("UPDATE vendors SET wallet_balance=wallet_balance-? WHERE id=?")->bind_param('di',$amount,$vendor['id']);
                $db->prepare("UPDATE vendors SET wallet_balance=wallet_balance-? WHERE id=?")->execute();
                $upd = $db->prepare("UPDATE vendors SET wallet_balance=wallet_balance-? WHERE id=?");
                $upd->bind_param('di',$amount,$vendor['id']); $upd->execute();
                // Log transaction
                $desc = "Withdrawal request submitted";
                $tx = $db->prepare("INSERT INTO vendor_transactions (vendor_id,withdrawal_id,type,amount,description) VALUES (?,?,'debit',?,?)");
                $tx->bind_param('iiis',$vendor['id'],$wId,$amount,$desc); $tx->execute();
                // Save bank details to vendor
                $upd2 = $db->prepare("UPDATE vendors SET bank_name=?,bank_account_number=?,bank_account_name=? WHERE id=?");
                $upd2->bind_param('sssi',$bank,$accNum,$accName,$vendor['id']); $upd2->execute();
                // Notify admin
                sendNotification('admin', 1, 'Withdrawal Request', "{$vendor['name']} requested " . formatMoney($amount), 'payout', $wId);
                $db->commit();
                setFlash('success', 'Withdrawal request submitted! Admin will process within 1–2 business days.');
            } catch (Exception $e) {
                $db->rollback();
                setFlash('error', 'Request failed. Try again.');
            }
            $vendor = getCurrentVendor(); // Refresh
        }
    }
    header('Location: '.$_SERVER['PHP_SELF']); exit;
}

// History
$history = $db->prepare("SELECT * FROM withdrawals WHERE vendor_id=? ORDER BY requested_at DESC LIMIT 20");
$history->bind_param('i',$vendor['id']); $history->execute();
$history = $history->get_result()->fetch_all(MYSQLI_ASSOC);
require_once __DIR__ . '/includes/header.php';
?>

<?php showFlash(); ?>
<div class="grid-2">
  <!-- REQUEST FORM -->
  <div>
    <div class="card">
      <div class="card-header"><h3>💰 Request Withdrawal</h3></div>
      <div class="card-body">
        <div class="balance-display">
          <span>Available Balance</span>
          <strong><?= formatMoney($vendor['wallet_balance']) ?></strong>
        </div>
        <?php
          $pending = $db->prepare("SELECT * FROM withdrawals WHERE vendor_id=? AND status='pending'");
          $pending->bind_param('i',$vendor['id']); $pending->execute();
          $pendingReq = $pending->get_result()->fetch_assoc();
        ?>
        <?php if ($pendingReq): ?>
          <div class="flash flash-warning">⏳ You have a pending withdrawal of <?= formatMoney($pendingReq['amount']) ?> submitted <?= timeAgo($pendingReq['requested_at']) ?>. Please wait for it to be processed.</div>
        <?php elseif ($vendor['wallet_balance'] < $minWithdrawal): ?>
          <div class="flash flash-info">ℹ Minimum withdrawal is <?= formatMoney($minWithdrawal) ?>. Keep completing orders to reach the threshold.</div>
        <?php else: ?>
        <form method="POST" action="">
          <input type="hidden" name="csrf" value="<?= csrfToken() ?>">
          <div class="form-group">
            <label class="form-label">Withdrawal Amount (₦) *</label>
            <input type="number" name="amount" class="form-control" min="<?= $minWithdrawal ?>" max="<?= $vendor['wallet_balance'] ?>" step="100" placeholder="Enter amount" required>
            <div class="form-hint">Min: <?= formatMoney($minWithdrawal) ?> · Max: <?= formatMoney($vendor['wallet_balance']) ?></div>
          </div>
          <hr class="divider">
          <h4 style="margin-bottom:16px">Bank Details</h4>
          <div class="form-group">
            <label class="form-label">Bank Name *</label>
            <input type="text" name="bank_name" class="form-control" value="<?= htmlspecialchars($vendor['bank_name'] ?? '') ?>" placeholder="e.g. First Bank, GTBank, Access Bank" required>
          </div>
          <div class="form-group">
            <label class="form-label">Account Number *</label>
            <input type="text" name="account_number" class="form-control" value="<?= htmlspecialchars($vendor['bank_account_number'] ?? '') ?>" maxlength="10" pattern="[0-9]{10}" placeholder="10-digit NUBAN" required>
          </div>
          <div class="form-group">
            <label class="form-label">Account Name *</label>
            <input type="text" name="account_name" class="form-control" value="<?= htmlspecialchars($vendor['bank_account_name'] ?? '') ?>" placeholder="As it appears on your account" required>
          </div>
          <button type="submit" class="btn btn-primary btn-block btn-lg" onclick="showLoading(this)">Submit Withdrawal Request</button>
        </form>
        <?php endif; ?>
      </div>
    </div>
    <div class="card mt-3">
      <div class="card-body">
        <h4 style="margin-bottom:12px">ℹ Withdrawal Policy</h4>
        <ul style="font-size:13px;color:var(--gray-700);line-height:2;padding-left:16px">
          <li>Minimum withdrawal: <?= formatMoney($minWithdrawal) ?></li>
          <li>Processing time: 1–2 business days</li>
          <li>Admin manually pays to your bank account</li>
          <li>Only one pending request at a time</li>
          <li>Funds deducted immediately on request</li>
        </ul>
      </div>
    </div>
  </div>

  <!-- HISTORY -->
  <div>
    <h3 class="mb-2">Withdrawal History</h3>
    <?php if (empty($history)): ?>
      <div class="empty-state"><div class="icon">🏦</div><p>No withdrawals yet</p></div>
    <?php else: ?>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Date</th><th>Amount</th><th>Bank</th><th>Status</th><th>Note</th></tr></thead>
        <tbody>
        <?php foreach ($history as $w): ?>
        <tr>
          <td class="text-small"><?= formatDate($w['requested_at'],'d M Y') ?></td>
          <td style="font-weight:700"><?= formatMoney($w['amount']) ?></td>
          <td class="text-small"><?= htmlspecialchars($w['bank_name']) ?><br><span class="text-gray"><?= htmlspecialchars($w['account_number']) ?></span></td>
          <td>
            <?php $cls=['pending'=>'badge-pending','approved'=>'badge-blue','paid'=>'badge-green','rejected'=>'badge-red'][$w['status']]??'badge-gray'; ?>
            <span class="badge <?= $cls ?>"><?= ucfirst($w['status']) ?></span>
          </td>
          <td class="text-small text-gray"><?= $w['admin_note'] ? htmlspecialchars($w['admin_note']) : '—' ?></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
<style>
.balance-display{background:linear-gradient(135deg,var(--orange),#FFB84D);border-radius:var(--radius);padding:24px;text-align:center;color:var(--white);margin-bottom:24px}
.balance-display span{font-size:14px;opacity:.85;display:block;margin-bottom:8px}
.balance-display strong{font-family:var(--font-display);font-size:2rem;font-weight:800}
</style>
