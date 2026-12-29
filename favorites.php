<?php
require 'config/db.php';
require 'includes/functions.php';
requireLogin();
$page_title = 'My Favorites';

$stmt = $conn->prepare("SELECT p.* FROM properties p JOIN favorites f ON p.id = f.property_id WHERE f.user_id = ? ORDER BY f.created_at DESC");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$favs = $stmt->get_result();

require 'includes/header.php';
?>
<div class="container mt-4 mb-5">
  <h3 class="fw-bold mb-4"><i class="fa-solid fa-heart text-danger"></i> My Favorite Properties</h3>
  <div class="row g-4">
    <?php if ($favs->num_rows === 0): ?>
      <p class="text-muted">No favorites yet. Browse <a href="listings.php">properties</a> and tap the heart icon to save them.</p>
    <?php endif; ?>
    <?php while ($p = $favs->fetch_assoc()): ?>
    <div class="col-md-4">
      <div class="card property-card position-relative">
        <button class="fav-btn active" onclick="toggleFav(<?php echo $p['id']; ?>, this)">
          <i class="fa-solid fa-heart"></i>
        </button>
        <img src="<?php echo htmlspecialchars(propertyImageSrc($p['image'])); ?>" onerror="this.src='https://images.unsplash.com/photo-1568605114967-8130f3a36994?w=500'" alt="">
        <div class="card-body">
          <h5 class="card-title"><?php echo htmlspecialchars($p['title']); ?></h5>
          <p class="text-muted mb-1"><i class="fa-solid fa-location-dot"></i> <?php echo htmlspecialchars($p['locality'] . ', ' . $p['city']); ?></p>
          <p class="property-price mb-2"><?php echo formatPrice($p['price']); ?></p>
          <a href="property.php?id=<?php echo $p['id']; ?>" class="btn btn-outline-primary btn-sm w-100">View Details</a>
        </div>
      </div>
    </div>
    <?php endwhile; ?>
  </div>
</div>
<script>
function toggleFav(id, btn) {
  fetch('actions/toggle_favorite.php', {
    method: 'POST',
    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
    body: 'property_id=' + id
  }).then(r => r.json()).then(data => {
    if (data.status === 'removed') { btn.closest('.col-md-4').remove(); }
  });
}
</script>
<?php require 'includes/footer.php'; ?>
