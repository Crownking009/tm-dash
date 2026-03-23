<?php
// Partial: Menu Item Card (horizontal layout)
// Expected: $item array
$price = $item['discount_price'] > 0 ? $item['discount_price'] : $item['price'];
$hasDiscount = $item['discount_price'] > 0;
?>
<div class="menu-item-card" id="menu-item-<?= $item['id'] ?>">
  <div class="mi-info">
    <div class="mi-tags">
      <?php if ($item['is_vegetarian']): ?><span class="mi-tag veg">🌿 Veg</span><?php endif; ?>
      <?php if ($item['is_spicy']): ?><span class="mi-tag spicy">🌶 Spicy</span><?php endif; ?>
      <?php if ($item['is_featured']): ?><span class="mi-tag featured">🔥 Popular</span><?php endif; ?>
    </div>
    <h4 class="mi-name"><?= htmlspecialchars($item['name']) ?></h4>
    <?php if ($item['description']): ?>
      <p class="mi-desc"><?= htmlspecialchars($item['description']) ?></p>
    <?php endif; ?>
    <div class="mi-footer">
      <div class="mi-price-wrap">
        <span class="mi-price"><?= formatMoney($price) ?></span>
        <?php if ($hasDiscount): ?><span class="mi-old-price"><?= formatMoney($item['price']) ?></span><?php endif; ?>
      </div>
      <?php if ($item['prep_time'] > 0): ?><span class="mi-prep text-gray text-xs">⏱ ~<?= $item['prep_time'] ?> min</span><?php endif; ?>
    </div>
  </div>
  <div class="mi-img-wrap">
    <img src="<?= imgUrl($item['image'], 'food') ?>" alt="<?= htmlspecialchars($item['name']) ?>" loading="lazy">
    <?php if ($item['is_available']): ?>
      <button class="mi-add-btn" onclick="addToCart(<?= $item['id'] ?>, this)" title="Add to cart">+</button>
    <?php else: ?>
      <div class="mi-unavailable">Unavailable</div>
    <?php endif; ?>
  </div>
</div>
<style>
.menu-item-card{display:flex;gap:16px;background:var(--white);border-radius:var(--radius);padding:16px;box-shadow:0 2px 8px rgba(0,0,0,.05);transition:var(--transition);border:1px solid var(--gray-100)}
.menu-item-card:hover{box-shadow:var(--shadow);border-color:var(--orange-light)}
.mi-info{flex:1;min-width:0}
.mi-tags{display:flex;gap:6px;margin-bottom:6px;flex-wrap:wrap}
.mi-tag{font-size:10px;font-weight:700;padding:2px 8px;border-radius:100px}
.mi-tag.veg{background:#DCFCE7;color:#15803D}
.mi-tag.spicy{background:#FEE2E2;color:#B91C1C}
.mi-tag.featured{background:var(--orange-light);color:var(--orange-dark)}
.mi-name{font-size:1rem;font-weight:700;margin-bottom:4px}
.mi-desc{font-size:13px;color:var(--gray-500);display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;margin-bottom:10px}
.mi-footer{display:flex;align-items:center;gap:12px;flex-wrap:wrap}
.mi-price{font-family:var(--font-display);font-weight:800;color:var(--orange);font-size:1.05rem}
.mi-old-price{font-size:12px;color:var(--gray-500);text-decoration:line-through}
.mi-img-wrap{flex-shrink:0;width:110px;height:90px;border-radius:12px;overflow:hidden;position:relative}
.mi-img-wrap img{width:100%;height:100%;object-fit:cover}
.mi-add-btn{position:absolute;bottom:6px;right:6px;width:30px;height:30px;background:var(--orange);color:var(--white);border:none;border-radius:50%;font-size:18px;cursor:pointer;display:flex;align-items:center;justify-content:center;box-shadow:0 2px 8px rgba(0,0,0,.2);transition:var(--transition)}
.mi-add-btn:hover{background:var(--orange-dark);transform:scale(1.1)}
.mi-unavailable{position:absolute;inset:0;background:rgba(0,0,0,.4);color:var(--white);display:flex;align-items:center;justify-content:center;font-size:11px;font-weight:700}
</style>
