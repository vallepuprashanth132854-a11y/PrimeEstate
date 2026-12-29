<?php
require 'config/db.php';
require 'includes/functions.php';
$page_title = 'Home';
require 'includes/header.php';

// stats
$total = $conn->query("SELECT COUNT(*) c FROM properties")->fetch_assoc()['c'];
$cities = $conn->query("SELECT COUNT(DISTINCT city) c FROM properties")->fetch_assoc()['c'];

// featured properties
$featured = $conn->query("SELECT * FROM properties WHERE status='Active' ORDER BY created_at DESC LIMIT 6");

$cityList = getCityList($conn);
$recentlyViewed = getRecentlyViewed($conn, 0, 4);
?>

<section class="hero text-center">
  <div class="container">
    <h1 class="display-5 fw-bold">Find Your Dream Property with PrimeEstate</h1>
    <p class="lead">Buy, Sell or Rent Properties Across India — Apartments, Villas, Plots &amp; Commercial Spaces</p>

    <div class="search-box mt-4 mx-auto" style="max-width:900px;">
      <form action="listings.php" method="GET" class="row g-2 text-dark">
        <div class="col-md-3">
          <select name="listing_type" class="form-select">
            <option value="">Buy / Rent</option>
            <option value="Sale">Buy</option>
            <option value="Rent">Rent</option>
          </select>
        </div>
        <div class="col-md-3">
          <select name="property_type" class="form-select">
            <option value="">Property Type</option>
            <option value="Apartment">Apartment</option>
            <option value="Villa">Villa</option>
            <option value="Independent House">Independent House</option>
            <option value="Plot">Plot</option>
            <option value="Commercial">Commercial</option>
          </select>
        </div>
        <div class="col-md-4">
          <input type="text" name="city" class="form-control" list="heroCityDatalist" placeholder="City or Locality (e.g. Rajkot)">
          <datalist id="heroCityDatalist">
            <?php foreach ($cityList as $c): ?>
            <option value="<?php echo htmlspecialchars($c); ?>">
            <?php endforeach; ?>
          </datalist>
        </div>
        <div class="col-md-2">
          <button class="btn btn-primary-custom w-100" type="submit"><i class="fa-solid fa-search"></i> Search</button>
        </div>
      </form>
    </div>
  </div>
</section>

<div class="container">
  <div class="row text-center my-5 stat-box">
    <div class="col-md-3 col-6"><h2><?php echo $total; ?>+</h2><p>Properties Listed</p></div>
    <div class="col-md-3 col-6"><h2><?php echo $cities; ?>+</h2><p>Cities Covered</p></div>
    <div class="col-md-3 col-6"><h2>500+</h2><p>Verified Agents</p></div>
    <div class="col-md-3 col-6"><h2>10K+</h2><p>Happy Customers</p></div>
  </div>

  <h3 class="fw-bold mb-4">Featured Properties</h3>
  <div class="row g-4">
    <?php while ($p = $featured->fetch_assoc()): ?>
    <div class="col-md-4">
      <div class="card property-card position-relative">
        <img src="<?php echo htmlspecialchars(propertyImageSrc($p['image'])); ?>" onerror="this.src='https://images.unsplash.com/photo-1568605114967-8130f3a36994?w=500'" alt="<?php echo htmlspecialchars($p['title']); ?>">
        <div class="card-body">
          <span class="badge badge-listing mb-2"><?php echo $p['listing_type']; ?></span>
          <span class="badge badge-type mb-2"><?php echo $p['property_type']; ?></span>
          <h5 class="card-title"><?php echo htmlspecialchars($p['title']); ?></h5>
          <p class="text-muted mb-1"><i class="fa-solid fa-location-dot"></i> <?php echo htmlspecialchars($p['locality'] . ', ' . $p['city']); ?></p>
          <p class="property-price mb-2"><?php echo formatPrice($p['price']); ?></p>
          <a href="property.php?id=<?php echo $p['id']; ?>" class="btn btn-outline-primary btn-sm w-100">View Details</a>
        </div>
      </div>
    </div>
    <?php endwhile; ?>
  </div>

  <div class="text-center mt-4 mb-5">
    <a href="listings.php" class="btn btn-primary-custom px-4">View All Properties</a>
  </div>

  <?php if (!empty($recentlyViewed)): ?>
  <div class="mb-5">
    <h5 class="fw-bold mb-3"><i class="fa-solid fa-clock-rotate-left text-muted"></i> Recently Viewed</h5>
    <div class="row g-3">
      <?php foreach ($recentlyViewed as $rv) { echo renderPropertyCardMini($rv); } ?>
    </div>
  </div>
  <?php endif; ?>
</div>

<?php require 'includes/footer.php'; ?>
