<?php
require 'config/db.php';
require 'includes/functions.php';
$page_title = 'Properties';

$where = ["status='Active'"];
$params = []; $types = '';

if (!empty($_GET['listing_type'])) { $where[] = "listing_type = ?"; $params[] = $_GET['listing_type']; $types .= 's'; }
if (!empty($_GET['property_type'])) { $where[] = "property_type = ?"; $params[] = $_GET['property_type']; $types .= 's'; }
if (!empty($_GET['city'])) { $where[] = "(city LIKE ? OR locality LIKE ?)"; $like = '%' . $_GET['city'] . '%'; $params[] = $like; $params[] = $like; $types .= 'ss'; }
if (!empty($_GET['min_price'])) { $where[] = "price >= ?"; $params[] = $_GET['min_price']; $types .= 'd'; }
if (!empty($_GET['max_price'])) { $where[] = "price <= ?"; $params[] = $_GET['max_price']; $types .= 'd'; }
if (!empty($_GET['bedrooms'])) { $where[] = "bedrooms >= ?"; $params[] = $_GET['bedrooms']; $types .= 'i'; }

$sortOptions = [
    'newest' => 'created_at DESC',
    'price_low' => 'price ASC',
    'price_high' => 'price DESC',
    'most_viewed' => 'views DESC',
];
$sort = $_GET['sort'] ?? 'newest';
if (!array_key_exists($sort, $sortOptions)) { $sort = 'newest'; }

$sql = "SELECT * FROM properties WHERE " . implode(' AND ', $where) . " ORDER BY " . $sortOptions[$sort];
$stmt = $conn->prepare($sql);
if ($params) { $stmt->bind_param($types, ...$params); }
$stmt->execute();
$result = $stmt->get_result();
$count = $result->num_rows;

$cityList = getCityList($conn);

require 'includes/header.php';
?>

<div class="container mt-4">

  <!-- Breadcrumb -->
  <nav aria-label="breadcrumb">
    <ol class="breadcrumb">
      <li class="breadcrumb-item"><a href="index.php">Home</a></li>
      <?php if (!empty($_GET['city'])): ?>
        <li class="breadcrumb-item active" aria-current="page"><?php echo htmlspecialchars($_GET['city']); ?></li>
      <?php else: ?>
        <li class="breadcrumb-item active" aria-current="page">All Properties</li>
      <?php endif; ?>
    </ol>
  </nav>

  <datalist id="cityDatalist">
    <?php foreach ($cityList as $c): ?>
    <option value="<?php echo htmlspecialchars($c); ?>">
    <?php endforeach; ?>
  </datalist>

  <div class="row">
    <div class="col-lg-3 mb-4">
      <div class="card p-3">
        <h5 class="fw-bold mb-3">Filter Properties</h5>
        <form method="GET">
          <div class="mb-3">
            <label class="form-label">Looking to</label>
            <select name="listing_type" class="form-select">
              <option value="">Any</option>
              <option value="Sale" <?php if(($_GET['listing_type']??'')=='Sale') echo 'selected'; ?>>Buy</option>
              <option value="Rent" <?php if(($_GET['listing_type']??'')=='Rent') echo 'selected'; ?>>Rent</option>
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label">Property Type</label>
            <select name="property_type" class="form-select">
              <option value="">Any</option>
              <?php foreach (['Apartment','Villa','Independent House','Plot','Commercial'] as $t): ?>
              <option value="<?php echo $t; ?>" <?php if(($_GET['property_type']??'')==$t) echo 'selected'; ?>><?php echo $t; ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label">City / Locality</label>
            <input type="text" name="city" class="form-control" list="cityDatalist" placeholder="Start typing a city..." value="<?php echo htmlspecialchars($_GET['city'] ?? ''); ?>">
          </div>
          <div class="mb-3">
            <label class="form-label">Min Price</label>
            <input type="number" name="min_price" class="form-control" value="<?php echo htmlspecialchars($_GET['min_price'] ?? ''); ?>">
          </div>
          <div class="mb-3">
            <label class="form-label">Max Price</label>
            <input type="number" name="max_price" class="form-control" value="<?php echo htmlspecialchars($_GET['max_price'] ?? ''); ?>">
          </div>
          <div class="mb-3">
            <label class="form-label">Min Bedrooms</label>
            <select name="bedrooms" class="form-select">
              <option value="">Any</option>
              <?php for($i=1;$i<=5;$i++): ?>
              <option value="<?php echo $i; ?>" <?php if(($_GET['bedrooms']??'')==$i) echo 'selected'; ?>><?php echo $i; ?>+ BHK</option>
              <?php endfor; ?>
            </select>
          </div>
          <button class="btn btn-primary-custom w-100" type="submit">Apply Filters</button>
          <a href="listings.php" class="btn btn-outline-secondary w-100 mt-2">Clear</a>
        </form>
      </div>
    </div>

    <div class="col-lg-9">
      <div class="d-flex justify-content-between align-items-center flex-wrap mb-3 gap-2">
        <h4 class="fw-bold mb-0"><?php echo $count; ?> Properties Found</h4>
        <div class="d-flex align-items-center gap-2">
          <div class="btn-group btn-group-sm" role="group" aria-label="View toggle">
            <button type="button" id="gridViewBtn" class="btn btn-outline-secondary active"><i class="fa-solid fa-grip"></i></button>
            <button type="button" id="listViewBtn" class="btn btn-outline-secondary"><i class="fa-solid fa-list"></i></button>
          </div>
          <form method="GET" class="d-flex align-items-center gap-2" id="sortForm">
            <?php foreach (['listing_type','property_type','city','min_price','max_price','bedrooms'] as $f): if (!empty($_GET[$f])): ?>
            <input type="hidden" name="<?php echo $f; ?>" value="<?php echo htmlspecialchars($_GET[$f]); ?>">
            <?php endif; endforeach; ?>
            <select name="sort" class="form-select form-select-sm" style="width:auto;" onchange="document.getElementById('sortForm').submit()">
              <option value="newest" <?php echo $sort==='newest'?'selected':''; ?>>Newest First</option>
              <option value="price_low" <?php echo $sort==='price_low'?'selected':''; ?>>Price: Low to High</option>
              <option value="price_high" <?php echo $sort==='price_high'?'selected':''; ?>>Price: High to Low</option>
              <option value="most_viewed" <?php echo $sort==='most_viewed'?'selected':''; ?>>Most Viewed</option>
            </select>
          </form>
        </div>
      </div>
      <div class="row g-4" id="resultsContainer">
        <?php if ($count === 0): ?>
          <p class="text-muted">No properties match your search. Try adjusting filters.</p>
        <?php endif; ?>
        <?php while ($p = $result->fetch_assoc()): ?>
        <div class="col-md-6 result-col">
          <div class="card property-card position-relative">
            <?php if (isLoggedIn()):
              $fav = isFavorite($conn, $_SESSION['user_id'], $p['id']); ?>
            <button class="fav-btn <?php echo $fav ? 'active' : ''; ?>" onclick="toggleFav(<?php echo $p['id']; ?>, this)">
              <i class="fa-<?php echo $fav ? 'solid' : 'regular'; ?> fa-heart"></i>
            </button>
            <?php endif; ?>
            <img src="<?php echo htmlspecialchars(propertyImageSrc($p['image'])); ?>" onerror="this.src='https://images.unsplash.com/photo-1568605114967-8130f3a36994?w=500'" alt="">
            <div class="card-body">
              <span class="badge badge-listing mb-2"><?php echo $p['listing_type']; ?></span>
              <span class="badge badge-type mb-2"><?php echo $p['property_type']; ?></span>
              <h5 class="card-title"><?php echo htmlspecialchars($p['title']); ?></h5>
              <p class="text-muted mb-1"><i class="fa-solid fa-location-dot"></i> <?php echo htmlspecialchars($p['locality'] . ', ' . $p['city']); ?></p>
              <p class="mb-1"><small><?php echo $p['bedrooms']; ?> Bed | <?php echo $p['bathrooms']; ?> Bath | <?php echo $p['area_sqft']; ?> sqft</small></p>
              <p class="property-price mb-2"><?php echo formatPrice($p['price']); ?></p>
              <div class="d-flex gap-2">
                <a href="property.php?id=<?php echo $p['id']; ?>" class="btn btn-outline-primary btn-sm flex-fill">View Details</a>
                <button class="btn btn-outline-secondary btn-sm compare-btn" data-id="<?php echo $p['id']; ?>" title="Add to compare"><i class="fa-solid fa-scale-balanced"></i></button>
              </div>
            </div>
          </div>
        </div>
        <?php endwhile; ?>
      </div>
    </div>
  </div>
</div>

<!-- Floating compare bar -->
<div id="compareBar" class="d-none" style="position:fixed;bottom:0;left:0;right:0;background:#12233f;color:#fff;padding:12px 20px;z-index:1050;box-shadow:0 -4px 12px rgba(0,0,0,0.2);">
  <div class="container d-flex align-items-center justify-content-between flex-wrap gap-2">
    <div id="compareItems" class="d-flex gap-2 align-items-center flex-wrap"></div>
    <div class="d-flex gap-2">
      <button class="btn btn-outline-light btn-sm" onclick="clearCompare()">Clear</button>
      <a href="#" id="compareNowBtn" class="btn btn-primary-custom btn-sm">Compare Now</a>
    </div>
  </div>
</div>

<script>
function toggleFav(id, btn) {
  fetch('actions/toggle_favorite.php', {
    method: 'POST',
    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
    body: 'property_id=' + id
  }).then(r => r.json()).then(data => {
    if (data.status === 'added') {
      btn.classList.add('active');
      btn.innerHTML = '<i class="fa-solid fa-heart"></i>';
    } else if (data.status === 'removed') {
      btn.classList.remove('active');
      btn.innerHTML = '<i class="fa-regular fa-heart"></i>';
    } else if (data.status === 'login_required') {
      window.location = 'login.php';
    }
  });
}

// Grid / List view toggle
var gridBtn = document.getElementById('gridViewBtn');
var listBtn = document.getElementById('listViewBtn');
var container = document.getElementById('resultsContainer');

function applyView(mode) {
  if (mode === 'list') {
    container.classList.add('list-view');
    listBtn.classList.add('active');
    gridBtn.classList.remove('active');
  } else {
    container.classList.remove('list-view');
    gridBtn.classList.add('active');
    listBtn.classList.remove('active');
  }
  localStorage.setItem('pe_view_mode', mode);
}
gridBtn.addEventListener('click', function () { applyView('grid'); });
listBtn.addEventListener('click', function () { applyView('list'); });
applyView(localStorage.getItem('pe_view_mode') || 'grid');

// Compare feature (client-side, localStorage based so it works for guests too)
var MAX_COMPARE = 3;

function getCompareList() {
  try { return JSON.parse(localStorage.getItem('pe_compare') || '[]'); } catch (e) { return []; }
}
function saveCompareList(list) {
  localStorage.setItem('pe_compare', JSON.stringify(list));
  renderCompareBar();
  syncCompareButtons();
}
function clearCompare() { saveCompareList([]); }

function renderCompareBar() {
  var list = getCompareList();
  var bar = document.getElementById('compareBar');
  var itemsEl = document.getElementById('compareItems');
  if (list.length === 0) { bar.classList.add('d-none'); return; }
  bar.classList.remove('d-none');
  itemsEl.innerHTML = 'Comparing (' + list.length + '/' + MAX_COMPARE + '): ' + list.map(function(id){
    return '<span class="badge bg-light text-dark me-1">#' + id + '</span>';
  }).join('');
  document.getElementById('compareNowBtn').href = 'compare.php?ids=' + list.join(',');
}

function syncCompareButtons() {
  var list = getCompareList();
  document.querySelectorAll('.compare-btn').forEach(function (btn) {
    var id = parseInt(btn.getAttribute('data-id'), 10);
    if (list.indexOf(id) !== -1) {
      btn.classList.add('btn-secondary', 'text-white');
      btn.classList.remove('btn-outline-secondary');
    } else {
      btn.classList.remove('btn-secondary', 'text-white');
      btn.classList.add('btn-outline-secondary');
    }
  });
}

document.querySelectorAll('.compare-btn').forEach(function (btn) {
  btn.addEventListener('click', function () {
    var id = parseInt(this.getAttribute('data-id'), 10);
    var list = getCompareList();
    var idx = list.indexOf(id);
    if (idx !== -1) {
      list.splice(idx, 1);
    } else {
      if (list.length >= MAX_COMPARE) {
        alert('You can compare up to ' + MAX_COMPARE + ' properties at a time.');
        return;
      }
      list.push(id);
    }
    saveCompareList(list);
  });
});

renderCompareBar();
syncCompareButtons();
</script>

<?php require 'includes/footer.php'; ?>
