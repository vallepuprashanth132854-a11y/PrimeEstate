<?php
require 'config/db.php';
require 'includes/functions.php';
requireLogin();
$page_title = 'My Dashboard';

if (isset($_GET['delete'])) {
    $del_id = (int)$_GET['delete'];
    $stmt = $conn->prepare("DELETE FROM properties WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $del_id, $_SESSION['user_id']);
    $stmt->execute();
    $_SESSION['flash'] = ['type' => 'success', 'msg' => 'Property removed.'];
    header('Location: dashboard.php');
    exit;
}

$stmt = $conn->prepare("SELECT * FROM properties WHERE user_id = ? ORDER BY created_at DESC");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$myProps = $stmt->get_result();

require 'includes/header.php';
?>
<div class="container mt-4 mb-5">
  <h3 class="fw-bold mb-4">Welcome, <?php echo htmlspecialchars($_SESSION['user_name']); ?></h3>

  <div class="d-flex justify-content-between align-items-center mb-3">
    <h5 class="fw-bold">My Posted Properties</h5>
    <a href="post-property.php" class="btn btn-primary-custom"><i class="fa-solid fa-plus"></i> Post New Property</a>
  </div>

  <div class="row g-4">
    <?php if ($myProps->num_rows === 0): ?>
      <p class="text-muted">You haven't posted any properties yet.</p>
    <?php endif; ?>
    <?php while ($p = $myProps->fetch_assoc()): ?>
    <div class="col-md-4">
      <div class="card property-card">
        <img src="<?php echo htmlspecialchars(propertyImageSrc($p['image'])); ?>" onerror="this.src='https://images.unsplash.com/photo-1568605114967-8130f3a36994?w=500'" alt="">
        <div class="card-body">
          <h5 class="card-title"><?php echo htmlspecialchars($p['title']); ?></h5>
          <p class="property-price"><?php echo formatPrice($p['price']); ?></p>
          <span class="badge bg-secondary mb-2"><?php echo $p['status']; ?></span>
          <span class="text-muted small ms-2"><i class="fa-solid fa-eye"></i> <?php echo (int)$p['views']; ?> views</span>
          <div class="d-flex gap-2 mt-2">
            <a href="property.php?id=<?php echo $p['id']; ?>" class="btn btn-outline-primary btn-sm flex-fill">View</a>
            <a href="edit-property.php?id=<?php echo $p['id']; ?>" class="btn btn-outline-secondary btn-sm flex-fill">Edit</a>
            <a href="dashboard.php?delete=<?php echo $p['id']; ?>" class="btn btn-outline-danger btn-sm flex-fill" onclick="return confirm('Delete this property?')">Delete</a>
          </div>
        </div>
      </div>
    </div>
    <?php endwhile; ?>
  </div>
</div>
<?php require 'includes/footer.php'; ?>
