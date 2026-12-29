<?php
require '../config/db.php';
require '../includes/functions.php';
requireAdmin();
$page_title = 'Manage Properties';

// handle delete
if (isset($_GET['delete'])) {
    $del_id = (int)$_GET['delete'];
    // clean up uploaded images from disk (skip external reference URLs)
    $imgs = $conn->query("SELECT image FROM property_images WHERE property_id = $del_id");
    while ($row = $imgs->fetch_assoc()) {
        if (preg_match('#^https?://#i', $row['image'])) continue;
        $path = '../assets/uploads/properties/' . $row['image'];
        if ($row['image'] !== 'default.jpg' && file_exists($path)) @unlink($path);
    }
    $coverRow = $conn->query("SELECT image FROM properties WHERE id = $del_id")->fetch_assoc();
    if ($coverRow && $coverRow['image'] !== 'default.jpg' && !preg_match('#^https?://#i', $coverRow['image'])) {
        $path = '../assets/uploads/properties/' . $coverRow['image'];
        if (file_exists($path)) @unlink($path);
    }
    $stmt = $conn->prepare("DELETE FROM properties WHERE id = ?");
    $stmt->bind_param("i", $del_id);
    $stmt->execute();
    $_SESSION['flash'] = ['type' => 'success', 'msg' => 'Property deleted by admin.'];
    header('Location: properties.php');
    exit;
}

// filters
$where = ["1=1"];
$params = []; $types = '';
if (!empty($_GET['status'])) { $where[] = "p.status = ?"; $params[] = $_GET['status']; $types .= 's'; }
if (!empty($_GET['search'])) {
    $where[] = "(p.title LIKE ? OR p.city LIKE ? OR u.name LIKE ?)";
    $like = '%' . $_GET['search'] . '%';
    $params[] = $like; $params[] = $like; $params[] = $like; $types .= 'sss';
}

$sql = "SELECT p.*, u.name AS owner_name, u.email AS owner_email FROM properties p JOIN users u ON p.user_id = u.id WHERE " . implode(' AND ', $where) . " ORDER BY p.created_at DESC";
$stmt = $conn->prepare($sql);
if ($params) { $stmt->bind_param($types, ...$params); }
$stmt->execute();
$result = $stmt->get_result();

require 'includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center flex-wrap mb-4 gap-2">
  <h3 class="fw-bold mb-0">Manage Properties</h3>
  <form method="GET" class="d-flex gap-2">
    <input type="text" name="search" class="form-control form-control-sm" placeholder="Search title, city, owner..." value="<?php echo htmlspecialchars($_GET['search'] ?? ''); ?>">
    <select name="status" class="form-select form-select-sm">
      <option value="">All Status</option>
      <?php foreach (['Active','Sold','Inactive'] as $st): ?>
      <option value="<?php echo $st; ?>" <?php echo (($_GET['status']??'')===$st)?'selected':''; ?>><?php echo $st; ?></option>
      <?php endforeach; ?>
    </select>
    <button class="btn btn-primary-custom btn-sm" type="submit">Filter</button>
    <a href="properties.php" class="btn btn-outline-secondary btn-sm">Clear</a>
  </form>
</div>

<div class="card stat-card p-3">
  <div class="table-responsive">
    <table class="table align-middle">
      <thead>
        <tr>
          <th>Property</th><th>Owner</th><th>Type</th><th>Price</th><th>City</th><th>Views</th><th>Status</th><th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php if ($result->num_rows === 0): ?>
        <tr><td colspan="8" class="text-center text-muted py-4">No properties found.</td></tr>
        <?php endif; ?>
        <?php while ($p = $result->fetch_assoc()): ?>
        <tr id="row-<?php echo $p['id']; ?>">
          <td>
            <div class="d-flex align-items-center gap-2">
              <img src="<?php echo htmlspecialchars(propertyImageSrc($p['image'], '../')); ?>" onerror="this.src='https://images.unsplash.com/photo-1568605114967-8130f3a36994?w=100'" style="width:48px;height:48px;object-fit:cover;border-radius:6px;">
              <a href="../property.php?id=<?php echo $p['id']; ?>" target="_blank" class="text-decoration-none"><?php echo htmlspecialchars($p['title']); ?></a>
            </div>
          </td>
          <td>
            <div><?php echo htmlspecialchars($p['owner_name']); ?></div>
            <small class="text-muted"><?php echo htmlspecialchars($p['owner_email']); ?></small>
          </td>
          <td><?php echo $p['property_type']; ?> <span class="text-muted">/ <?php echo $p['listing_type']; ?></span></td>
          <td><?php echo formatPrice($p['price']); ?></td>
          <td><?php echo htmlspecialchars($p['city']); ?></td>
          <td><?php echo (int)$p['views']; ?></td>
          <td>
            <select class="form-select form-select-sm status-select" data-id="<?php echo $p['id']; ?>" style="width:auto;">
              <?php foreach (['Active','Sold','Inactive'] as $st): ?>
              <option value="<?php echo $st; ?>" <?php echo $p['status']===$st?'selected':''; ?>><?php echo $st; ?></option>
              <?php endforeach; ?>
            </select>
          </td>
          <td>
            <a href="edit-property.php?id=<?php echo $p['id']; ?>" class="btn btn-outline-secondary btn-sm"><i class="fa-solid fa-pen"></i></a>
            <a href="properties.php?delete=<?php echo $p['id']; ?>" class="btn btn-outline-danger btn-sm" onclick="return confirm('Permanently delete this property? This cannot be undone.')"><i class="fa-solid fa-trash"></i></a>
          </td>
        </tr>
        <?php endwhile; ?>
      </tbody>
    </table>
  </div>
</div>

<script>
document.querySelectorAll('.status-select').forEach(function (sel) {
  sel.addEventListener('change', function () {
    var id = this.getAttribute('data-id');
    var status = this.value;
    fetch('actions/update_property_status.php', {
      method: 'POST',
      headers: {'Content-Type': 'application/x-www-form-urlencoded'},
      body: 'property_id=' + id + '&status=' + encodeURIComponent(status)
    }).then(r => r.json()).then(data => {
      if (data.status !== 'ok') { alert('Failed to update status.'); }
    });
  });
});
</script>

<?php require 'includes/footer.php'; ?>
