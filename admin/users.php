<?php
require '../config/db.php';
require '../includes/functions.php';
requireAdmin();
$page_title = 'Manage Users';

if (isset($_GET['delete'])) {
    $del_id = (int)$_GET['delete'];
    if ($del_id === (int)$_SESSION['user_id']) {
        $_SESSION['flash'] = ['type' => 'danger', 'msg' => 'You cannot delete your own admin account.'];
    } else {
        $stmt = $conn->prepare("DELETE FROM users WHERE id = ? AND is_admin = 0");
        $stmt->bind_param("i", $del_id);
        $stmt->execute();
        $_SESSION['flash'] = ['type' => 'success', 'msg' => 'User deleted.'];
    }
    header('Location: users.php');
    exit;
}

$search = $_GET['search'] ?? '';
$roleFilter = $_GET['role'] ?? '';
$sql = "SELECT u.*, (SELECT COUNT(*) FROM properties p WHERE p.user_id = u.id) AS property_count
        FROM users u WHERE is_admin = 0";
$params = []; $types = '';
if ($search !== '') {
    $sql .= " AND (name LIKE ? OR email LIKE ?)";
    $like = '%' . $search . '%';
    $params[] = $like; $params[] = $like; $types .= 'ss';
}
if ($roleFilter === 'Agent' || $roleFilter === 'Customer') {
    $sql .= " AND role = ?";
    $params[] = $roleFilter; $types .= 's';
}
$sql .= " ORDER BY created_at DESC";
$stmt = $conn->prepare($sql);
if ($params) { $stmt->bind_param($types, ...$params); }
$stmt->execute();
$users = $stmt->get_result();

$agentCount = $conn->query("SELECT COUNT(*) c FROM users WHERE is_admin=0 AND role='Agent'")->fetch_assoc()['c'];
$customerCount = $conn->query("SELECT COUNT(*) c FROM users WHERE is_admin=0 AND role='Customer'")->fetch_assoc()['c'];

require 'includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center flex-wrap mb-3 gap-2">
  <h3 class="fw-bold mb-0">Manage Users</h3>
  <form method="GET" class="d-flex gap-2">
    <input type="text" name="search" class="form-control form-control-sm" placeholder="Search name or email..." value="<?php echo htmlspecialchars($search); ?>">
    <select name="role" class="form-select form-select-sm" onchange="this.form.submit()">
      <option value="">All Roles</option>
      <option value="Agent" <?php echo $roleFilter==='Agent'?'selected':''; ?>>Agents (<?php echo $agentCount; ?>)</option>
      <option value="Customer" <?php echo $roleFilter==='Customer'?'selected':''; ?>>Customers (<?php echo $customerCount; ?>)</option>
    </select>
    <button class="btn btn-primary-custom btn-sm" type="submit">Search</button>
    <a href="users.php" class="btn btn-outline-secondary btn-sm">Clear</a>
  </form>
</div>

<div class="card stat-card p-3">
  <div class="table-responsive">
    <table class="table align-middle">
      <thead>
        <tr><th>Name</th><th>Email</th><th>Phone</th><th>Role</th><th>Listings</th><th>Joined</th><th>Status</th><th>Actions</th></tr>
      </thead>
      <tbody>
        <?php if ($users->num_rows === 0): ?>
        <tr><td colspan="8" class="text-center text-muted py-4">No users found.</td></tr>
        <?php endif; ?>
        <?php while ($u = $users->fetch_assoc()): ?>
        <tr id="user-row-<?php echo $u['id']; ?>">
          <td><?php echo htmlspecialchars($u['name']); ?></td>
          <td><?php echo htmlspecialchars($u['email']); ?></td>
          <td><?php echo htmlspecialchars($u['phone']); ?></td>
          <td><span class="badge <?php echo $u['role']==='Agent' ? 'bg-primary' : 'bg-info text-dark'; ?>"><?php echo $u['role']; ?></span></td>
          <td><?php echo (int)$u['property_count']; ?></td>
          <td><?php echo date('M j, Y', strtotime($u['created_at'])); ?></td>
          <td>
            <span class="badge bg-<?php echo $u['status']==='Active'?'success':'secondary'; ?>" id="status-badge-<?php echo $u['id']; ?>"><?php echo $u['status']; ?></span>
          </td>
          <td>
            <button class="btn btn-outline-warning btn-sm toggle-status-btn" data-id="<?php echo $u['id']; ?>" data-status="<?php echo $u['status']; ?>">
              <?php echo $u['status']==='Active' ? '<i class="fa-solid fa-ban"></i> Block' : '<i class="fa-solid fa-check"></i> Unblock'; ?>
            </button>
            <a href="users.php?delete=<?php echo $u['id']; ?>" class="btn btn-outline-danger btn-sm" onclick="return confirm('Delete this user and all their properties? This cannot be undone.')"><i class="fa-solid fa-trash"></i></a>
          </td>
        </tr>
        <?php endwhile; ?>
      </tbody>
    </table>
  </div>
</div>

<script>
document.querySelectorAll('.toggle-status-btn').forEach(function (btn) {
  btn.addEventListener('click', function () {
    var id = this.getAttribute('data-id');
    var current = this.getAttribute('data-status');
    var newStatus = current === 'Active' ? 'Blocked' : 'Active';
    fetch('actions/toggle_user_status.php', {
      method: 'POST',
      headers: {'Content-Type': 'application/x-www-form-urlencoded'},
      body: 'user_id=' + id + '&status=' + newStatus
    }).then(r => r.json()).then(data => {
      if (data.status === 'ok') {
        var badge = document.getElementById('status-badge-' + id);
        badge.textContent = newStatus;
        badge.className = 'badge bg-' + (newStatus === 'Active' ? 'success' : 'secondary');
        btn.setAttribute('data-status', newStatus);
        btn.innerHTML = newStatus === 'Active' ? '<i class="fa-solid fa-ban"></i> Block' : '<i class="fa-solid fa-check"></i> Unblock';
      } else {
        alert('Failed to update user status.');
      }
    });
  });
});
</script>

<?php require 'includes/footer.php'; ?>
