<?php
require 'config/db.php';
require 'includes/functions.php';

$id = (int)($_GET['id'] ?? 0);
$stmt = $conn->prepare("SELECT p.*, u.name AS owner_name, u.phone AS owner_phone, u.email AS owner_email, u.role AS owner_role FROM properties p JOIN users u ON p.user_id = u.id WHERE p.id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$p = $stmt->get_result()->fetch_assoc();

if (!$p) {
    header('Location: listings.php');
    exit;
}

// increment view count (once per session per property)
if (!isset($_SESSION['viewed_' . $id])) {
    $conn->query("UPDATE properties SET views = views + 1 WHERE id = " . $id);
    $_SESSION['viewed_' . $id] = true;
    $p['views']++;
}
trackRecentlyViewed($id);

// fetch gallery images (fallback to cover image if no gallery rows)
$imgStmt = $conn->prepare("SELECT image FROM property_images WHERE property_id = ? ORDER BY sort_order ASC, id ASC");
$imgStmt->bind_param("i", $id);
$imgStmt->execute();
$galleryResult = $imgStmt->get_result();
$gallery = [];
while ($row = $galleryResult->fetch_assoc()) { $gallery[] = $row['image']; }
if (empty($gallery)) { $gallery[] = $p['image']; }

$page_title = $p['title'];

// handle inquiry form
$inquiry_sent = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_inquiry'])) {
    $name = sanitize($conn, $_POST['name']);
    $email = sanitize($conn, $_POST['email']);
    $phone = sanitize($conn, $_POST['phone']);
    $message = sanitize($conn, $_POST['message']);
    $stmt2 = $conn->prepare("INSERT INTO inquiries (property_id, name, email, phone, message) VALUES (?,?,?,?,?)");
    $stmt2->bind_param("issss", $id, $name, $email, $phone, $message);
    $stmt2->execute();
    $inquiry_sent = true;
}

$similarProperties = getSimilarProperties($conn, $p, 4);
$recentlyViewed = getRecentlyViewed($conn, $id, 4);
$priceTrend = getPriceTrend($conn, $p);

require 'includes/header.php';
?>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.css">

<div class="container mt-4">

  <!-- Breadcrumb -->
  <nav aria-label="breadcrumb">
    <ol class="breadcrumb">
      <li class="breadcrumb-item"><a href="index.php">Home</a></li>
      <li class="breadcrumb-item"><a href="listings.php?city=<?php echo urlencode($p['city']); ?>"><?php echo htmlspecialchars($p['city']); ?></a></li>
      <li class="breadcrumb-item"><a href="listings.php?property_type=<?php echo urlencode($p['property_type']); ?>"><?php echo htmlspecialchars($p['property_type']); ?></a></li>
      <li class="breadcrumb-item active" aria-current="page"><?php echo htmlspecialchars($p['title']); ?></li>
    </ol>
  </nav>


  <!-- Image gallery -->
  <div id="propGallery" class="carousel slide mb-3 rounded overflow-hidden" data-bs-ride="false">
    <div class="carousel-inner rounded" style="height:450px;background:#000;">
      <?php foreach ($gallery as $i => $img): ?>
      <div class="carousel-item <?php echo $i === 0 ? 'active' : ''; ?>" style="height:450px;">
        <img src="<?php echo htmlspecialchars(propertyImageSrc($img)); ?>" onerror="this.src='https://images.unsplash.com/photo-1568605114967-8130f3a36994?w=900'" class="d-block w-100 h-100" style="object-fit:cover;" alt="">
      </div>
      <?php endforeach; ?>
    </div>
    <?php if (count($gallery) > 1): ?>
    <button class="carousel-control-prev" type="button" data-bs-target="#propGallery" data-bs-slide="prev">
      <span class="carousel-control-prev-icon"></span>
    </button>
    <button class="carousel-control-next" type="button" data-bs-target="#propGallery" data-bs-slide="next">
      <span class="carousel-control-next-icon"></span>
    </button>
    <div class="carousel-indicators">
      <?php foreach ($gallery as $i => $img): ?>
      <button type="button" data-bs-target="#propGallery" data-bs-slide-to="<?php echo $i; ?>" class="<?php echo $i === 0 ? 'active' : ''; ?>"></button>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>
  <?php if (count($gallery) > 1): ?>
  <div class="d-flex gap-2 mb-4 flex-wrap">
    <?php foreach ($gallery as $i => $img): ?>
    <img src="<?php echo htmlspecialchars(propertyImageSrc($img)); ?>" onerror="this.src='https://images.unsplash.com/photo-1568605114967-8130f3a36994?w=200'"
         data-bs-target="#propGallery" data-bs-slide-to="<?php echo $i; ?>"
         style="width:70px;height:70px;object-fit:cover;border-radius:8px;cursor:pointer;border:2px solid <?php echo $i===0 ? '#ff6b35' : 'transparent'; ?>;" class="thumb-select" alt="">
    <?php endforeach; ?>
  </div>
  <?php endif; ?>

  <div class="row">
    <div class="col-lg-8">
      <div class="d-flex justify-content-between align-items-start flex-wrap">
        <div>
          <span class="badge badge-listing mb-2"><?php echo $p['listing_type']; ?></span>
          <span class="badge badge-type mb-2"><?php echo $p['property_type']; ?></span>
          <?php if ($p['status'] !== 'Active'): ?><span class="badge bg-secondary mb-2"><?php echo $p['status']; ?></span><?php endif; ?>
        </div>
        <small class="text-muted"><i class="fa-solid fa-eye"></i> <?php echo (int)$p['views']; ?> views</small>
      </div>
      <h2 class="fw-bold"><?php echo htmlspecialchars($p['title']); ?></h2>
      <p class="text-muted"><i class="fa-solid fa-location-dot"></i> <?php echo htmlspecialchars($p['address']); ?></p>
      <h3 class="property-price">
        <?php echo formatPrice($p['price']); ?>
        <?php if ($priceTrend): ?>
          <?php if ($priceTrend['diff_percent'] > 5): ?>
            <span class="badge bg-warning text-dark align-middle" style="font-size:12px;" title="Based on <?php echo $priceTrend['sample_size']; ?> comparable <?php echo strtolower($p['property_type']); ?> listings in <?php echo htmlspecialchars($p['city']); ?>">
              <i class="fa-solid fa-arrow-trend-up"></i> <?php echo abs($priceTrend['diff_percent']); ?>% above average
            </span>
          <?php elseif ($priceTrend['diff_percent'] < -5): ?>
            <span class="badge bg-success align-middle" style="font-size:12px;" title="Based on <?php echo $priceTrend['sample_size']; ?> comparable <?php echo strtolower($p['property_type']); ?> listings in <?php echo htmlspecialchars($p['city']); ?>">
              <i class="fa-solid fa-arrow-trend-down"></i> <?php echo abs($priceTrend['diff_percent']); ?>% below average
            </span>
          <?php else: ?>
            <span class="badge bg-secondary align-middle" style="font-size:12px;" title="Based on <?php echo $priceTrend['sample_size']; ?> comparable <?php echo strtolower($p['property_type']); ?> listings in <?php echo htmlspecialchars($p['city']); ?>">
              <i class="fa-solid fa-equals"></i> Priced near market average
            </span>
          <?php endif; ?>
        <?php endif; ?>
      </h3>
      <?php if ($priceTrend): ?>
      <p class="text-muted small mb-3">
        ₹<?php echo number_format($priceTrend['current_rate']); ?>/sqft here vs. ₹<?php echo number_format($priceTrend['avg_rate']); ?>/sqft average
        for <?php echo $p['property_type']; ?> listings in <?php echo htmlspecialchars($p['city']); ?> (<?php echo $priceTrend['sample_size']; ?> comparable listings)
      </p>
      <?php endif; ?>

      <div class="row text-center my-4">
        <div class="col-3"><i class="fa-solid fa-bed fa-lg"></i><p class="mb-0"><?php echo $p['bedrooms']; ?> Beds</p></div>
        <div class="col-3"><i class="fa-solid fa-bath fa-lg"></i><p class="mb-0"><?php echo $p['bathrooms']; ?> Baths</p></div>
        <div class="col-3"><i class="fa-solid fa-ruler-combined fa-lg"></i><p class="mb-0"><?php echo $p['area_sqft']; ?> sqft</p></div>
        <div class="col-3"><i class="fa-solid fa-city fa-lg"></i><p class="mb-0"><?php echo htmlspecialchars($p['city']); ?></p></div>
      </div>

      <h5 class="fw-bold">Description</h5>
      <p><?php echo nl2br(htmlspecialchars($p['description'])); ?></p>

      <?php if ($p['listing_type'] === 'Sale'): ?>
      <div class="card p-3 mt-4 mb-4" style="background:#f5f7fa;">
        <h5 class="fw-bold mb-3"><i class="fa-solid fa-calculator text-muted"></i> EMI Calculator</h5>
        <div class="row g-3">
          <div class="col-md-4">
            <label class="form-label small">Loan Amount (₹)</label>
            <input type="number" id="emiPrincipal" class="form-control" value="<?php echo (int)round($p['price'] * 0.8); ?>" step="10000">
            <small class="text-muted">Default: 80% of price</small>
          </div>
          <div class="col-md-4">
            <label class="form-label small">Interest Rate (% p.a.)</label>
            <input type="number" id="emiRate" class="form-control" value="8.5" step="0.1">
          </div>
          <div class="col-md-4">
            <label class="form-label small">Tenure (years)</label>
            <input type="number" id="emiTenure" class="form-control" value="20" step="1">
          </div>
        </div>
        <div class="row text-center mt-3 pt-3 border-top">
          <div class="col-md-4">
            <p class="mb-0 text-muted small">Monthly EMI</p>
            <h5 class="fw-bold property-price" id="emiResult">₹0</h5>
          </div>
          <div class="col-md-4">
            <p class="mb-0 text-muted small">Total Interest Payable</p>
            <h5 class="fw-bold" id="emiInterest">₹0</h5>
          </div>
          <div class="col-md-4">
            <p class="mb-0 text-muted small">Total Payment</p>
            <h5 class="fw-bold" id="emiTotal">₹0</h5>
          </div>
        </div>
        <small class="text-muted mt-2 d-block">Indicative only — actual EMI depends on your lender's terms and eligibility.</small>
      </div>
      <?php endif; ?>

      <?php if (!empty($p['latitude']) && !empty($p['longitude'])): ?>
      <h5 class="fw-bold mt-4">Location</h5>
      <div id="propertyMap" style="height:320px;border-radius:10px;"></div>
      <a class="btn btn-outline-primary btn-sm mt-2" target="_blank"
         href="https://www.google.com/maps/dir/?api=1&destination=<?php echo $p['latitude']; ?>,<?php echo $p['longitude']; ?>">
        <i class="fa-solid fa-diamond-turn-right"></i> Get Directions
      </a>
      <?php endif; ?>
    </div>

    <div class="col-lg-4">
      <div class="card p-3 mb-3">
        <h6 class="fw-bold">Listed By</h6>
        <p class="mb-1">
          <?php echo htmlspecialchars($p['owner_name']); ?>
          <span class="badge <?php echo $p['owner_role'] === 'Agent' ? 'bg-primary' : 'bg-secondary'; ?>" style="font-size:10px;vertical-align:middle;">
            <?php echo $p['owner_role'] === 'Agent' ? 'Verified Agent' : 'Owner'; ?>
          </span>
        </p>
        <p class="mb-1"><i class="fa-solid fa-phone"></i> <?php echo htmlspecialchars($p['owner_phone']); ?></p>
        <p class="mb-0"><i class="fa-solid fa-envelope"></i> <?php echo htmlspecialchars($p['owner_email']); ?></p>
      </div>

      <div class="card p-3">
        <h6 class="fw-bold">Interested in this property?</h6>
        <?php if ($inquiry_sent): ?>
          <div class="alert alert-success">Your inquiry has been sent!</div>
        <?php else: ?>
        <form method="POST">
          <div class="mb-2"><input type="text" name="name" class="form-control" placeholder="Your Name" required></div>
          <div class="mb-2"><input type="email" name="email" class="form-control" placeholder="Your Email" required></div>
          <div class="mb-2"><input type="text" name="phone" class="form-control" placeholder="Your Phone"></div>
          <div class="mb-2"><textarea name="message" class="form-control" rows="3" placeholder="I'm interested in this property...">I'm interested in this property, please contact me.</textarea></div>
          <button type="submit" name="send_inquiry" class="btn btn-primary-custom w-100">Send Inquiry</button>
        </form>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <?php if (!empty($similarProperties)): ?>
  <div class="mt-5">
    <h5 class="fw-bold mb-3"><i class="fa-solid fa-layer-group text-muted"></i> Similar Properties</h5>
    <div class="row g-3">
      <?php foreach ($similarProperties as $sp) { echo renderPropertyCardMini($sp); } ?>
    </div>
  </div>
  <?php endif; ?>

  <?php if (!empty($recentlyViewed)): ?>
  <div class="mt-5 mb-4">
    <h5 class="fw-bold mb-3"><i class="fa-solid fa-clock-rotate-left text-muted"></i> Recently Viewed</h5>
    <div class="row g-3">
      <?php foreach ($recentlyViewed as $rv) { echo renderPropertyCardMini($rv); } ?>
    </div>
  </div>
  <?php endif; ?>
</div>

<?php if (!empty($p['latitude']) && !empty($p['longitude'])): ?>
<script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.js"></script>
<script>
var pMap = L.map('propertyMap').setView([<?php echo $p['latitude']; ?>, <?php echo $p['longitude']; ?>], 15);
L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
  attribution: '&copy; OpenStreetMap contributors'
}).addTo(pMap);
L.marker([<?php echo $p['latitude']; ?>, <?php echo $p['longitude']; ?>]).addTo(pMap)
  .bindPopup(<?php echo json_encode($p['title']); ?>);
</script>
<?php endif; ?>

<script>
document.querySelectorAll('.thumb-select').forEach(function(t) {
  t.addEventListener('click', function() {
    document.querySelectorAll('.thumb-select').forEach(function(x){ x.style.border = '2px solid transparent'; });
    this.style.border = '2px solid #ff6b35';
  });
});

// EMI Calculator
function formatINR(num) {
  return '₹' + Math.round(num).toLocaleString('en-IN');
}
function calculateEMI() {
  var pEl = document.getElementById('emiPrincipal');
  if (!pEl) return; // widget not shown (e.g. Rent listing)
  var P = parseFloat(pEl.value) || 0;
  var annualRate = parseFloat(document.getElementById('emiRate').value) || 0;
  var years = parseFloat(document.getElementById('emiTenure').value) || 0;
  var r = annualRate / 12 / 100;
  var n = years * 12;

  var emi = 0;
  if (P > 0 && r > 0 && n > 0) {
    emi = (P * r * Math.pow(1 + r, n)) / (Math.pow(1 + r, n) - 1);
  } else if (P > 0 && n > 0) {
    emi = P / n; // 0% interest edge case
  }
  var totalPayment = emi * n;
  var totalInterest = totalPayment - P;

  document.getElementById('emiResult').textContent = formatINR(emi);
  document.getElementById('emiInterest').textContent = formatINR(totalInterest > 0 ? totalInterest : 0);
  document.getElementById('emiTotal').textContent = formatINR(totalPayment > 0 ? totalPayment : 0);
}
['emiPrincipal', 'emiRate', 'emiTenure'].forEach(function (id) {
  var el = document.getElementById(id);
  if (el) el.addEventListener('input', calculateEMI);
});
calculateEMI();
</script>

<?php require 'includes/footer.php'; ?>
