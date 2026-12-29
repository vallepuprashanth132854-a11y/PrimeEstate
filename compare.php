<?php
require 'config/db.php';
require 'includes/functions.php';
$page_title = 'Compare Properties';

$ids = array_filter(array_map('intval', explode(',', $_GET['ids'] ?? '')));
$ids = array_slice(array_unique($ids), 0, 3);

$properties = [];
if (!empty($ids)) {
    $idList = implode(',', $ids);
    $result = $conn->query("SELECT * FROM properties WHERE id IN ($idList)");
    while ($row = $result->fetch_assoc()) { $properties[$row['id']] = $row; }
    // preserve the order the user picked them in
    $ordered = [];
    foreach ($ids as $pid) { if (isset($properties[$pid])) $ordered[] = $properties[$pid]; }
    $properties = $ordered;
}

require 'includes/header.php';
?>
<div class="container mt-4 mb-5">
  <h3 class="fw-bold mb-4"><i class="fa-solid fa-scale-balanced"></i> Compare Properties</h3>

  <?php if (empty($properties)): ?>
    <div class="alert alert-info">
      No properties selected to compare. Go to <a href="listings.php">Properties</a> and tap "Compare" on up to 3 listings.
    </div>
  <?php else: ?>
  <div class="table-responsive">
    <table class="table table-bordered bg-white align-middle">
      <thead>
        <tr>
          <th style="width:160px;">Property</th>
          <?php foreach ($properties as $p): ?>
          <th style="min-width:220px;">
            <img src="<?php echo htmlspecialchars(propertyImageSrc($p['image'])); ?>" onerror="this.src='https://images.unsplash.com/photo-1568605114967-8130f3a36994?w=400'" style="width:100%;height:130px;object-fit:cover;border-radius:8px;" class="mb-2" alt="">
            <div class="fw-bold"><?php echo htmlspecialchars($p['title']); ?></div>
            <a href="property.php?id=<?php echo $p['id']; ?>" class="btn btn-primary-custom btn-sm mt-2 w-100">View Details</a>
          </th>
          <?php endforeach; ?>
        </tr>
      </thead>
      <tbody>
        <tr><th>Price</th><?php foreach ($properties as $p): ?><td class="property-price"><?php echo formatPrice($p['price']); ?></td><?php endforeach; ?></tr>
        <tr><th>Listing Type</th><?php foreach ($properties as $p): ?><td><?php echo $p['listing_type']; ?></td><?php endforeach; ?></tr>
        <tr><th>Property Type</th><?php foreach ($properties as $p): ?><td><?php echo $p['property_type']; ?></td><?php endforeach; ?></tr>
        <tr><th>Area</th><?php foreach ($properties as $p): ?><td><?php echo $p['area_sqft']; ?> sqft</td><?php endforeach; ?></tr>
        <tr><th>Bedrooms</th><?php foreach ($properties as $p): ?><td><?php echo $p['bedrooms']; ?></td><?php endforeach; ?></tr>
        <tr><th>Bathrooms</th><?php foreach ($properties as $p): ?><td><?php echo $p['bathrooms']; ?></td><?php endforeach; ?></tr>
        <tr><th>City</th><?php foreach ($properties as $p): ?><td><?php echo htmlspecialchars($p['city']); ?></td><?php endforeach; ?></tr>
        <tr><th>Locality</th><?php foreach ($properties as $p): ?><td><?php echo htmlspecialchars($p['locality']); ?></td><?php endforeach; ?></tr>
        <tr><th>Price / sqft</th><?php foreach ($properties as $p): ?><td><?php echo $p['area_sqft'] > 0 ? '₹' . number_format($p['price'] / $p['area_sqft'], 0) : '—'; ?></td><?php endforeach; ?></tr>
        <tr><th>Status</th><?php foreach ($properties as $p): ?><td><span class="badge bg-<?php echo $p['status']==='Active'?'success':'secondary'; ?>"><?php echo $p['status']; ?></span></td><?php endforeach; ?></tr>
        <tr><th>Views</th><?php foreach ($properties as $p): ?><td><?php echo (int)$p['views']; ?></td><?php endforeach; ?></tr>
      </tbody>
    </table>
  </div>
  <a href="listings.php" class="btn btn-outline-secondary"><i class="fa-solid fa-arrow-left"></i> Back to Properties</a>
  <?php endif; ?>
</div>
<?php require 'includes/footer.php'; ?>
