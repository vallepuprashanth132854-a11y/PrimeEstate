<?php
require '../config/db.php';
require '../includes/functions.php';
requireAdmin();
$page_title = 'Dashboard';

$totalProps = $conn->query("SELECT COUNT(*) c FROM properties")->fetch_assoc()['c'];
$activeProps = $conn->query("SELECT COUNT(*) c FROM properties WHERE status='Active'")->fetch_assoc()['c'];
$soldProps = $conn->query("SELECT COUNT(*) c FROM properties WHERE status='Sold'")->fetch_assoc()['c'];
$totalUsers = $conn->query("SELECT COUNT(*) c FROM users WHERE is_admin=0")->fetch_assoc()['c'];
$totalInquiries = $conn->query("SELECT COUNT(*) c FROM inquiries")->fetch_assoc()['c'];
$totalViews = $conn->query("SELECT COALESCE(SUM(views),0) c FROM properties")->fetch_assoc()['c'];

$recentProps = $conn->query("SELECT p.*, u.name AS owner_name FROM properties p JOIN users u ON p.user_id = u.id ORDER BY p.created_at DESC LIMIT 5");
$recentInquiries = $conn->query("SELECT i.*, p.title FROM inquiries i JOIN properties p ON i.property_id = p.id ORDER BY i.created_at DESC LIMIT 5");

require 'includes/header.php';
?>
<h3 class="fw-bold mb-4">Admin Dashboard</h3>

<div class="row g-3 mb-4">
  <div class="col-md-2 col-6">
    <div class="card stat-card p-3 text-center">
      <i class="fa-solid fa-building fa-lg text-primary mb-2"></i>
      <h4 class="fw-bold mb-0"><?php echo $totalProps; ?></h4>
      <small class="text-muted">Total Properties</small>
    </div>
  </div>
  <div class="col-md-2 col-6">
    <div class="card stat-card p-3 text-center">
      <i class="fa-solid fa-circle-check fa-lg text-success mb-2"></i>
      <h4 class="fw-bold mb-0"><?php echo $activeProps; ?></h4>
      <small class="text-muted">Active Listings</small>
    </div>
  </div>
  <div class="col-md-2 col-6">
    <div class="card stat-card p-3 text-center">
      <i class="fa-solid fa-handshake fa-lg text-warning mb-2"></i>
      <h4 class="fw-bold mb-0"><?php echo $soldProps; ?></h4>
      <small class="text-muted">Sold</small>
    </div>
  </div>
  <div class="col-md-2 col-6">
    <div class="card stat-card p-3 text-center">
      <i class="fa-solid fa-users fa-lg text-info mb-2"></i>
      <h4 class="fw-bold mb-0"><?php echo $totalUsers; ?></h4>
      <small class="text-muted">Registered Users</small>
    </div>
  </div>
  <div class="col-md-2 col-6">
    <div class="card stat-card p-3 text-center">
      <i class="fa-solid fa-envelope fa-lg text-danger mb-2"></i>
      <h4 class="fw-bold mb-0"><?php echo $totalInquiries; ?></h4>
      <small class="text-muted">Inquiries</small>
    </div>
  </div>
  <div class="col-md-2 col-6">
    <div class="card stat-card p-3 text-center">
      <i class="fa-solid fa-eye fa-lg text-secondary mb-2"></i>
      <h4 class="fw-bold mb-0"><?php echo $totalViews; ?></h4>
      <small class="text-muted">Total Views</small>
    </div>
  </div>
</div>

<div class="row g-4">
  <div class="col-lg-7">
    <div class="card stat-card p-3">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h6 class="fw-bold mb-0">Recently Posted Properties</h6>
        <a href="properties.php" class="small">View All</a>
      </div>
      <div class="table-responsive">
        <table class="table table-sm align-middle">
          <thead><tr><th>Title</th><th>Owner</th><th>Price</th><th>Status</th></tr></thead>
          <tbody>
          <?php while ($r = $recentProps->fetch_assoc()): ?>
            <tr>
              <td><a href="../property.php?id=<?php echo $r['id']; ?>" target="_blank"><?php echo htmlspecialchars($r['title']); ?></a></td>
              <td><?php echo htmlspecialchars($r['owner_name']); ?></td>
              <td><?php echo formatPrice($r['price']); ?></td>
              <td><span class="badge bg-<?php echo $r['status']==='Active'?'success':($r['status']==='Sold'?'warning':'secondary'); ?>"><?php echo $r['status']; ?></span></td>
            </tr>
          <?php endwhile; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="col-lg-5">
    <div class="card stat-card p-3">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h6 class="fw-bold mb-0">Recent Inquiries</h6>
        <a href="inquiries.php" class="small">View All</a>
      </div>
      <?php if ($recentInquiries->num_rows === 0): ?>
        <p class="text-muted small">No inquiries yet.</p>
      <?php endif; ?>
      <?php while ($iq = $recentInquiries->fetch_assoc()): ?>
        <div class="border-bottom pb-2 mb-2">
          <p class="mb-0 small"><strong><?php echo htmlspecialchars($iq['name']); ?></strong> asked about <em><?php echo htmlspecialchars($iq['title']); ?></em></p>
          <p class="mb-0 text-muted small"><?php echo timeAgo($iq['created_at']); ?></p>
        </div>
      <?php endwhile; ?>
    </div>
  </div>
</div>

<?php require 'includes/footer.php'; ?>
