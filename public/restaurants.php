<?php
require_once __DIR__ . '/../includes/functions.php';
startSession();
$db = getDB();
$q = sanitize($_GET['q'] ?? '');
$category = sanitize($_GET['category'] ?? '');
$lga = sanitize($_GET['lga'] ?? '');
$sort = sanitize($_GET['sort'] ?? 'featured');
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 12;
$offset = ($page - 1) * $perPage;

// Build query
$where = ["v.status = 'active'"];
$params = []; $types = '';
if ($q) { $where[] = "(v.name LIKE ? OR v.description LIKE ?)"; $like = "%$q%"; $params[] = $like; $params[] = $like; $types .= 'ss'; }
if ($lga) { $where[] = "v.lga = ?"; $params[] = $lga; $types .= 's'; }
if ($category) {
    $where[] = "EXISTS (SELECT 1 FROM menu_items mi JOIN food_categories fc ON mi.category_id=fc.id WHERE mi.vendor_id=v.id AND fc.slug=?)";
    $params[] = $category; $types .= 's';
}
$townFilter = $lga ?: ($_SESSION['customer_lga'] ?? null);
if (!$lga && isset($_SESSION['customer_town'])) {
    $t = $_SESSION['customer_town'];
    $where[] = "(v.coverage_areas LIKE ? OR v.town = ?)";
    $params[] = "%\"$t\"%"; $params[] = $t; $types .= 'ss';
}
$whereStr = implode(' AND ', $where);
$orderBy = $sort === 'rating' ? 'v.rating DESC' : ($sort === 'delivery' ? 'v.delivery_fee ASC' : 'v.is_featured DESC, v.rating DESC');

// Count
$countSql = "SELECT COUNT(*) FROM vendors v WHERE $whereStr";
$countStmt = $db->prepare($countSql);
if (!empty($params)) $countStmt->bind_param($types, ...$params);
$countStmt->execute();
$totalVendors = $countStmt->get_result()->fetch_row()[0];
$totalPages = ceil($totalVendors / $perPage);

// Fetch
$sql = "SELECT v.* FROM vendors v WHERE $whereStr ORDER BY $orderBy LIMIT ? OFFSET ?";
$allParams = $params; $allParams[] = $perPage; $allParams[] = $offset;
$allTypes = $types . 'ii';
$stmt = $db->prepare($sql);
if (!empty($allParams)) $stmt->bind_param($allTypes, ...$allParams);
$stmt->execute();
$vendors = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$lgas = getAllLGAs();
$pageTitle = ($q ? "\"$q\" — " : '') . 'Restaurants — TM-Dash';
require_once __DIR__ . '/../includes/header_public.php';
?>
<section style="background:var(--gray-100);padding:32px 0">
  <div class="container">
    <div class="page-hero">
      <h1>🏪 <?= $q ? "Results for \"" . htmlspecialchars($q) . "\"" : 'All Restaurants' ?></h1>
      <?php if ($totalVendors > 0): ?><p class="text-gray"><?= $totalVendors ?> restaurant<?= $totalVendors != 1 ? 's' : '' ?> found<?= isset($_SESSION['customer_town']) ? ' near ' . htmlspecialchars($_SESSION['customer_town']) : ' in Ogun State' ?></p><?php endif; ?>
    </div>
  </div>
</section>

<section class="section" style="padding-top:32px">
  <div class="container">
    <div class="restaurant-page-layout">

      <!-- FILTERS SIDEBAR -->
      <aside class="filters-sidebar">
        <div class="filter-card">
          <h3 class="filter-title">🔍 Filter</h3>

          <form method="GET" action="">
            <?php if($q): ?><input type="hidden" name="q" value="<?= htmlspecialchars($q) ?>"><?php endif; ?>
            <div class="form-group">
              <label class="form-label">Sort By</label>
              <select name="sort" class="form-control" onchange="this.form.submit()">
                <option value="featured" <?= $sort==='featured'?'selected':'' ?>>Featured First</option>
                <option value="rating" <?= $sort==='rating'?'selected':'' ?>>Highest Rated</option>
                <option value="delivery" <?= $sort==='delivery'?'selected':'' ?>>Lowest Delivery Fee</option>
              </select>
            </div>
            <div class="form-group">
              <label class="form-label">Area (LGA)</label>
              <select name="lga" class="form-control" onchange="this.form.submit()">
                <option value="">All of Ogun State</option>
                <?php foreach ($lgas as $l): ?>
                <option value="<?= htmlspecialchars($l['lga']) ?>" <?= $lga===$l['lga']?'selected':'' ?>><?= htmlspecialchars($l['lga']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </form>

          <?php if ($q || $lga || $category): ?>
          <a href="<?= SITE_URL ?>/public/restaurants.php" class="btn btn-secondary btn-sm btn-block mt-2">Clear Filters</a>
          <?php endif; ?>
        </div>
      </aside>

      <!-- RESULTS -->
      <div class="restaurants-results">
        <?php if (empty($vendors)): ?>
          <div class="empty-state">
            <div class="icon">🏪</div>
            <h3>No restaurants found</h3>
            <p>Try adjusting your location or search term.</p>
            <a href="<?= SITE_URL ?>/public/restaurants.php" class="btn btn-primary mt-2">Show All</a>
          </div>
        <?php else: ?>
          <div class="restaurants-grid">
            <?php foreach ($vendors as $v): include __DIR__ . '/partials/restaurant_card.php'; endforeach; ?>
          </div>

          <!-- PAGINATION -->
          <?php if ($totalPages > 1): ?>
          <div class="pagination">
            <?php if ($page > 1): ?>
              <a href="?page=<?= $page-1 ?>&q=<?= urlencode($q) ?>&lga=<?= urlencode($lga) ?>&sort=<?= $sort ?>">←</a>
            <?php endif; ?>
            <?php for ($i = max(1,$page-2); $i <= min($totalPages,$page+2); $i++): ?>
              <?php if ($i === $page): ?>
                <span class="active"><?= $i ?></span>
              <?php else: ?>
                <a href="?page=<?= $i ?>&q=<?= urlencode($q) ?>&lga=<?= urlencode($lga) ?>&sort=<?= $sort ?>"><?= $i ?></a>
              <?php endif; ?>
            <?php endfor; ?>
            <?php if ($page < $totalPages): ?>
              <a href="?page=<?= $page+1 ?>&q=<?= urlencode($q) ?>&lga=<?= urlencode($lga) ?>&sort=<?= $sort ?>">→</a>
            <?php endif; ?>
          </div>
          <?php endif; ?>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/../includes/footer_public.php'; ?>
<style>
.page-hero h1{margin-bottom:6px}.page-hero p{font-size:14px}
.restaurant-page-layout{display:grid;grid-template-columns:240px 1fr;gap:32px;align-items:start}
.filters-sidebar{position:sticky;top:90px}
.filter-card{background:var(--white);border-radius:var(--radius);box-shadow:var(--shadow);padding:24px}
.filter-title{margin-bottom:20px;font-size:1rem}
@media(max-width:900px){.restaurant-page-layout{grid-template-columns:1fr}.filters-sidebar{position:static}}
</style>
