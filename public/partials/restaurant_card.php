<?php
// Partial: Restaurant Card
// Expected var: $v (vendor array)
$isOpen = isVendorOpen($v);
$rating = number_format($v['rating'], 1);
$logo = imgUrl($v['logo'], 'logo');
$banner = imgUrl($v['banner'], 'restaurant');
?>
<a href="<?= SITE_URL ?>/public/restaurant.php?id=<?= $v['id'] ?>" class="restaurant-card">
  <img src="<?= $banner ?>" alt="<?= htmlspecialchars($v['name']) ?>" class="banner" loading="lazy">
  <?php if ($v['is_featured']): ?>
    <div style="position:absolute;top:10px;left:10px">
      <span class="badge badge-orange">⭐ Featured</span>
    </div>
  <?php endif; ?>
  <div class="info" style="position:relative">
    <div class="logo-row">
      <img src="<?= $logo ?>" alt="Logo" class="logo">
      <div>
        <div class="r-name"><?= htmlspecialchars($v['name']) ?></div>
        <span class="open-tag <?= $isOpen ? 'open' : 'closed' ?>">
          <?= $isOpen ? '● Open' : '● Closed' ?>
        </span>
      </div>
    </div>
    <div class="meta">
      <?php if ($v['rating'] > 0): ?>
        <span>⭐ <?= $rating ?> (<?= $v['total_reviews'] ?>)</span>
      <?php endif; ?>
      <?php if ($v['delivery_time_min'] > 0): ?>
        <span>⏱ <?= $v['delivery_time_min'] ?>-<?= $v['delivery_time_max'] ?> min</span>
      <?php endif; ?>
      <span><?= $v['free_delivery'] ? '🆓 Free Delivery' : '🚗 ' . formatMoney($v['delivery_fee']) ?></span>
    </div>
    <?php if ($v['town']): ?>
      <div style="font-size:12px;color:var(--gray-500);margin-top:6px">📍 <?= htmlspecialchars($v['town']) ?>, <?= htmlspecialchars($v['lga']) ?></div>
    <?php endif; ?>
  </div>
</a>
<style>
.restaurant-card { position: relative; }
</style>
