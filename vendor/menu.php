<?php
$pageTitle = 'Menu Manager — Vendor Portal';
require_once __DIR__ . '/../includes/functions.php';
startSession();
requireVendorLogin();
$vendor = getCurrentVendor();
$db = getDB();

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCsrf($_POST['csrf'] ?? '')) {
    $action = $_POST['action'] ?? '';

    if ($action === 'add_category') {
        $name = sanitize($_POST['cat_name'] ?? '');
        if ($name) {
            $stmt = $db->prepare("INSERT INTO vendor_menu_categories (vendor_id, name) VALUES (?,?)");
            $stmt->bind_param('is', $vendor['id'], $name);
            $stmt->execute();
            setFlash('success', 'Category added.');
        }
    } elseif ($action === 'delete_category') {
        $catId = (int)($_POST['cat_id'] ?? 0);
        $stmt = $db->prepare("DELETE FROM vendor_menu_categories WHERE id=? AND vendor_id=?");
        $stmt->bind_param('ii', $catId, $vendor['id']);
        $stmt->execute();
        setFlash('success', 'Category deleted.');
    } elseif ($action === 'add_item' || $action === 'edit_item') {
        $itemId       = (int)($_POST['item_id'] ?? 0);
        $name         = sanitize($_POST['item_name'] ?? '');
        $desc         = sanitize($_POST['item_desc'] ?? '');
        $price        = (float)($_POST['item_price'] ?? 0);
        $discPrice    = (float)($_POST['item_discount'] ?? 0);
        $catId        = (int)($_POST['item_cat'] ?? 0) ?: null;
        $fcatId       = (int)($_POST['item_fcat'] ?? 0) ?: null;
        $prepTime     = (int)($_POST['item_prep'] ?? 15);
        $isSpicy      = isset($_POST['is_spicy']) ? 1 : 0;
        $isVeg        = isset($_POST['is_veg']) ? 1 : 0;
        $isFeatured   = isset($_POST['is_featured']) ? 1 : 0;
        $isAvail      = isset($_POST['is_available']) ? 1 : 0;

        if (!$name || $price <= 0) { setFlash('error', 'Name and price are required.'); } else {
            $imagePath = null;
            if (!empty($_FILES['item_image']['name'])) {
                $upload = uploadImage($_FILES['item_image'], 'foods');
                if (isset($upload['error'])) { setFlash('error', $upload['error']); header('Location: '.$_SERVER['PHP_SELF']); exit; }
                $imagePath = $upload['filename'];
            }
            if ($action === 'add_item') {
                $stmt = $db->prepare("INSERT INTO menu_items (vendor_id,menu_cat_id,category_id,name,description,price,discount_price,image,prep_time,is_spicy,is_vegetarian,is_featured,is_available) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)");
                $stmt->bind_param('iiissddsiiiii', $vendor['id'],$catId,$fcatId,$name,$desc,$price,$discPrice,$imagePath,$prepTime,$isSpicy,$isVeg,$isFeatured,$isAvail);
                $stmt->execute();
                setFlash('success', 'Item added successfully.');
            } else {
                $check = $db->prepare("SELECT id,image FROM menu_items WHERE id=? AND vendor_id=?");
                $check->bind_param('ii',$itemId,$vendor['id']); $check->execute();
                $existing = $check->get_result()->fetch_assoc();
                if (!$existing) { setFlash('error','Item not found.'); } else {
                    if (!$imagePath) $imagePath = $existing['image'];
                    $stmt = $db->prepare("UPDATE menu_items SET menu_cat_id=?,category_id=?,name=?,description=?,price=?,discount_price=?,image=?,prep_time=?,is_spicy=?,is_vegetarian=?,is_featured=?,is_available=? WHERE id=? AND vendor_id=?");
                    $stmt->bind_param('iissddsiiiiiii', $catId,$fcatId,$name,$desc,$price,$discPrice,$imagePath,$prepTime,$isSpicy,$isVeg,$isFeatured,$isAvail,$itemId,$vendor['id']);
                    $stmt->execute();
                    setFlash('success', 'Item updated.');
                }
            }
        }
    } elseif ($action === 'delete_item') {
        $itemId = (int)($_POST['item_id'] ?? 0);
        $check = $db->prepare("SELECT image FROM menu_items WHERE id=? AND vendor_id=?");
        $check->bind_param('ii',$itemId,$vendor['id']); $check->execute();
        $item = $check->get_result()->fetch_assoc();
        if ($item) {
            if ($item['image']) deleteImage($item['image']);
            $db->prepare("DELETE FROM menu_items WHERE id=? AND vendor_id=?")->bind_param('ii',$itemId,$vendor['id']);
            $db->prepare("DELETE FROM menu_items WHERE id=? AND vendor_id=?")->execute();
            $stmt = $db->prepare("DELETE FROM menu_items WHERE id=? AND vendor_id=?");
            $stmt->bind_param('ii',$itemId,$vendor['id']); $stmt->execute();
            setFlash('success','Item deleted.');
        }
    } elseif ($action === 'toggle_availability') {
        $itemId = (int)($_POST['item_id'] ?? 0);
        $stmt = $db->prepare("UPDATE menu_items SET is_available = 1 - is_available WHERE id=? AND vendor_id=?");
        $stmt->bind_param('ii',$itemId,$vendor['id']); $stmt->execute();
        echo json_encode(['success'=>true]); exit;
    }
    header('Location: '.$_SERVER['PHP_SELF']); exit;
}

$menuCats  = getVendorMenuCategories($vendor['id']);
$allItems  = getVendorMenuItems($vendor['id']);
$foodCats  = $db->query("SELECT * FROM food_categories WHERE status='active' ORDER BY sort_order")->fetch_all(MYSQLI_ASSOC);
require_once __DIR__ . '/includes/header.php';
?>
<?php showFlash(); ?>

<div class="menu-manager-layout">
  <!-- CATEGORIES -->
  <div>
    <div class="flex-between mb-2">
      <h3>Menu Categories</h3>
      <button onclick="openModal('add-cat-modal')" class="btn btn-primary btn-sm">+ Add Category</button>
    </div>
    <div class="cat-list">
      <?php if (empty($menuCats)): ?>
        <p class="text-gray text-small">No categories yet. Add one to organise your menu.</p>
      <?php else: ?>
        <?php foreach ($menuCats as $cat): ?>
        <div class="cat-item">
          <span><?= htmlspecialchars($cat['name']) ?></span>
          <form method="POST" style="display:inline" onsubmit="return confirm('Delete category?')">
            <input type="hidden" name="csrf" value="<?= csrfToken() ?>">
            <input type="hidden" name="action" value="delete_category">
            <input type="hidden" name="cat_id" value="<?= $cat['id'] ?>">
            <button type="submit" class="btn btn-sm btn-danger">✕</button>
          </form>
        </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>

    <hr class="divider">

    <!-- STATS -->
    <div class="menu-stat-card">
      <div class="menu-stat"><strong><?= count($allItems) ?></strong><span>Total Items</span></div>
      <div class="menu-stat"><strong><?= count(array_filter($allItems,fn($i)=>$i['is_available'])) ?></strong><span>Available</span></div>
      <div class="menu-stat"><strong><?= count(array_filter($allItems,fn($i)=>!$i['is_available'])) ?></strong><span>Unavailable</span></div>
    </div>
  </div>

  <!-- ITEMS TABLE -->
  <div>
    <div class="flex-between mb-2">
      <h3>Menu Items (<?= count($allItems) ?>)</h3>
      <button onclick="openItemModal()" class="btn btn-primary">+ Add Item</button>
    </div>
    <?php if (empty($allItems)): ?>
      <div class="empty-state"><div class="icon">🍽️</div><h3>No menu items</h3><p>Add your first item to get started.</p></div>
    <?php else: ?>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Item</th><th>Category</th><th>Price</th><th>Status</th><th>Available</th><th>Actions</th></tr></thead>
        <tbody>
        <?php foreach ($allItems as $item): ?>
        <tr>
          <td>
            <div style="display:flex;align-items:center;gap:10px">
              <img src="<?= imgUrl($item['image'],'food') ?>" style="width:40px;height:40px;border-radius:8px;object-fit:cover" alt="">
              <div><div style="font-weight:600"><?= htmlspecialchars($item['name']) ?></div>
              <?php if ($item['is_spicy']): ?><span style="font-size:10px">🌶</span><?php endif; ?>
              <?php if ($item['is_vegetarian']): ?><span style="font-size:10px">🌿</span><?php endif; ?></div>
            </div>
          </td>
          <td class="text-small text-gray"><?= $item['menu_cat_id'] ? ($menuCats[array_search($item['menu_cat_id'],array_column($menuCats,'id'))]['name']??'—') : '—' ?></td>
          <td>
            <div style="font-weight:700;color:var(--orange)"><?= formatMoney($item['discount_price']>0?$item['discount_price']:$item['price']) ?></div>
            <?php if ($item['discount_price']>0): ?><div style="font-size:11px;color:var(--gray-500);text-decoration:line-through"><?= formatMoney($item['price']) ?></div><?php endif; ?>
          </td>
          <td><span class="badge <?= $item['status']==='active'?'badge-green':'badge-red' ?>"><?= ucfirst($item['status']) ?></span></td>
          <td>
            <label class="toggle-switch">
              <input type="checkbox" <?= $item['is_available']?'checked':'' ?> onchange="toggleAvailability(<?= $item['id'] ?>,this)">
              <span class="toggle-slider"></span>
            </label>
          </td>
          <td>
            <button onclick="openItemModal(<?= htmlspecialchars(json_encode($item)) ?>)" class="btn btn-secondary btn-sm">Edit</button>
            <form method="POST" style="display:inline" onsubmit="return confirm('Delete this item?')">
              <input type="hidden" name="csrf" value="<?= csrfToken() ?>">
              <input type="hidden" name="action" value="delete_item">
              <input type="hidden" name="item_id" value="<?= $item['id'] ?>">
              <button type="submit" class="btn btn-danger btn-sm">Delete</button>
            </form>
          </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>
  </div>
</div>

<!-- ADD CATEGORY MODAL -->
<div class="modal-backdrop" id="add-cat-modal">
  <div class="modal">
    <div class="modal-header"><h3>Add Menu Category</h3><button class="modal-close">✕</button></div>
    <form method="POST" action="">
      <div class="modal-body">
        <input type="hidden" name="csrf" value="<?= csrfToken() ?>">
        <input type="hidden" name="action" value="add_category">
        <div class="form-group">
          <label class="form-label">Category Name *</label>
          <input type="text" name="cat_name" class="form-control" required placeholder="e.g. Rice Dishes, Drinks, Specials">
        </div>
      </div>
      <div class="modal-footer"><button type="button" onclick="closeModal('add-cat-modal')" class="btn btn-secondary">Cancel</button><button type="submit" class="btn btn-primary">Add Category</button></div>
    </form>
  </div>
</div>

<!-- ADD/EDIT ITEM MODAL -->
<div class="modal-backdrop" id="item-modal">
  <div class="modal" style="max-width:680px">
    <div class="modal-header"><h3 id="item-modal-title">Add Menu Item</h3><button class="modal-close">✕</button></div>
    <form method="POST" action="" enctype="multipart/form-data" id="item-form">
      <div class="modal-body">
        <input type="hidden" name="csrf" value="<?= csrfToken() ?>">
        <input type="hidden" name="action" id="item-action" value="add_item">
        <input type="hidden" name="item_id" id="item-id" value="">
        <div class="grid-2">
          <div class="form-group" style="grid-column:1/-1">
            <label class="form-label">Item Name *</label>
            <input type="text" name="item_name" id="f-name" class="form-control" required placeholder="e.g. Jollof Rice with Chicken">
          </div>
          <div class="form-group" style="grid-column:1/-1">
            <label class="form-label">Description</label>
            <textarea name="item_desc" id="f-desc" class="form-control" rows="2" placeholder="Describe the dish..."></textarea>
          </div>
          <div class="form-group">
            <label class="form-label">Price (₦) *</label>
            <input type="number" name="item_price" id="f-price" class="form-control" required min="0" step="50" placeholder="e.g. 2500">
          </div>
          <div class="form-group">
            <label class="form-label">Discount Price (₦)</label>
            <input type="number" name="item_discount" id="f-discount" class="form-control" min="0" step="50" placeholder="Leave empty for no discount">
          </div>
          <div class="form-group">
            <label class="form-label">Menu Category</label>
            <select name="item_cat" id="f-cat" class="form-control">
              <option value="">No Category</option>
              <?php foreach ($menuCats as $c): ?><option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['name']) ?></option><?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Food Category (Global)</label>
            <select name="item_fcat" id="f-fcat" class="form-control">
              <option value="">Select Category</option>
              <?php foreach ($foodCats as $fc): ?><option value="<?= $fc['id'] ?>"><?= $fc['icon'] ?> <?= htmlspecialchars($fc['name']) ?></option><?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Prep Time (minutes)</label>
            <input type="number" name="item_prep" id="f-prep" class="form-control" min="1" max="120" value="15">
          </div>
          <div class="form-group">
            <label class="form-label">Item Photo</label>
            <input type="file" name="item_image" accept="image/*" data-preview="item-preview" class="form-control">
            <img id="item-preview" style="display:none;margin-top:8px;width:100%;max-height:120px;object-fit:cover;border-radius:8px" alt="">
          </div>
        </div>
        <div style="display:flex;gap:20px;flex-wrap:wrap">
          <label style="display:flex;align-items:center;gap:8px;cursor:pointer;font-size:14px"><input type="checkbox" name="is_available" id="f-avail" value="1" checked> Available</label>
          <label style="display:flex;align-items:center;gap:8px;cursor:pointer;font-size:14px"><input type="checkbox" name="is_spicy" id="f-spicy" value="1"> 🌶 Spicy</label>
          <label style="display:flex;align-items:center;gap:8px;cursor:pointer;font-size:14px"><input type="checkbox" name="is_veg" id="f-veg" value="1"> 🌿 Vegetarian</label>
          <label style="display:flex;align-items:center;gap:8px;cursor:pointer;font-size:14px"><input type="checkbox" name="is_featured" id="f-featured" value="1"> 🔥 Featured</label>
        </div>
      </div>
      <div class="modal-footer"><button type="button" onclick="closeModal('item-modal')" class="btn btn-secondary">Cancel</button><button type="submit" class="btn btn-primary" id="item-submit-btn">Add Item</button></div>
    </form>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
<style>
.menu-manager-layout{display:grid;grid-template-columns:240px 1fr;gap:32px;align-items:start}
.cat-list{display:flex;flex-direction:column;gap:6px;margin-bottom:16px}
.cat-item{display:flex;align-items:center;justify-content:space-between;background:var(--white);padding:10px 14px;border-radius:var(--radius-sm);box-shadow:0 1px 4px rgba(0,0,0,.06);font-size:14px;font-weight:600}
.menu-stat-card{display:flex;gap:0;border:1px solid var(--gray-100);border-radius:var(--radius-sm);overflow:hidden}
.menu-stat{flex:1;text-align:center;padding:16px 8px;border-right:1px solid var(--gray-100)}
.menu-stat:last-child{border-right:none}
.menu-stat strong{display:block;font-family:var(--font-display);font-size:1.3rem;font-weight:800}
.menu-stat span{font-size:11px;color:var(--gray-500);text-transform:uppercase;letter-spacing:.04em}
/* Toggle switch */
.toggle-switch{position:relative;display:inline-block;width:40px;height:22px}
.toggle-switch input{opacity:0;width:0;height:0}
.toggle-slider{position:absolute;cursor:pointer;inset:0;background:var(--gray-300);border-radius:100px;transition:var(--transition)}
.toggle-slider::before{content:'';position:absolute;height:16px;width:16px;left:3px;bottom:3px;background:var(--white);border-radius:50%;transition:var(--transition)}
input:checked + .toggle-slider{background:var(--green)}
input:checked + .toggle-slider::before{transform:translateX(18px)}
@media(max-width:900px){.menu-manager-layout{grid-template-columns:1fr}}
</style>
<script>
function openItemModal(item) {
  document.getElementById('item-modal-title').textContent = item ? 'Edit Item' : 'Add Menu Item';
  document.getElementById('item-action').value = item ? 'edit_item' : 'add_item';
  document.getElementById('item-submit-btn').textContent = item ? 'Save Changes' : 'Add Item';
  document.getElementById('item-id').value = item ? item.id : '';
  document.getElementById('f-name').value = item ? item.name : '';
  document.getElementById('f-desc').value = item ? item.description : '';
  document.getElementById('f-price').value = item ? item.price : '';
  document.getElementById('f-discount').value = item ? (item.discount_price||'') : '';
  document.getElementById('f-cat').value = item ? (item.menu_cat_id||'') : '';
  document.getElementById('f-fcat').value = item ? (item.category_id||'') : '';
  document.getElementById('f-prep').value = item ? item.prep_time : 15;
  document.getElementById('f-avail').checked = item ? !!parseInt(item.is_available) : true;
  document.getElementById('f-spicy').checked = item ? !!parseInt(item.is_spicy) : false;
  document.getElementById('f-veg').checked = item ? !!parseInt(item.is_vegetarian) : false;
  document.getElementById('f-featured').checked = item ? !!parseInt(item.is_featured) : false;
  if (item && item.image) { const prev = document.getElementById('item-preview'); prev.src = window.SITE_URL+'/uploads/'+item.image; prev.style.display='block'; }
  else { document.getElementById('item-preview').style.display='none'; }
  openModal('item-modal');
}
function toggleAvailability(itemId, checkbox) {
  fetch(window.SITE_URL+'/vendor/ajax/toggle_item.php',{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:`csrf=${window.CSRF_TOKEN}&item_id=${itemId}`})
  .then(r=>r.json()).then(d=>{ if(!d.success){checkbox.checked=!checkbox.checked;showToast('Error','error');} });
}
</script>
