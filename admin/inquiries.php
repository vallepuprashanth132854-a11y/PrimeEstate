<?php
require '../config/db.php';
require '../includes/functions.php';
requireAdmin();
$page_title = 'Inquiries';

if (isset($_GET['delete'])) {
    $del_id = (int)$_GET['delete'];
    $stmt = $conn->prepare("DELETE FROM inquiries WHERE id = ?");
    $stmt->bind_param("i", $del_id);
    $stmt->execute();
    $_SESSION['flash'] = ['type' => 'success', 'msg' => 'Inquiry deleted.'];
    header('Location: inquiries.php');
    exit;
}

$inquiries = $conn->query("SELECT i.*, p.title, p.id AS property_id FROM inquiries i JOIN properties p ON i.property_id = p.id ORDER BY i.created_at DESC");

require 'includes/header.php';
?>
<h3 class="fw-bold mb-4">Property Inquiries</h3>

<div class="card stat-card p-3">
  <div class="table-responsive">
    <table class="table align-middle">
      <thead>
        <tr><th>Property</th><th>From</th><th>Contact</th><th>Message</th><th>Received</th><th></th></tr>
      </thead>
      <tbody>
        <?php if ($inquiries->num_rows === 0): ?>
        <tr><td colspan="6" class="text-center text-muted py-4">No inquiries yet.</td></tr>
        <?php endif; ?>
        <?php while ($iq = $inquiries->fetch_assoc()): ?>
        <tr>
          <td><a href="../property.php?id=<?php echo $iq['property_id']; ?>" target="_blank"><?php echo htmlspecialchars($iq['title']); ?></a></td>
          <td><?php echo htmlspecialchars($iq['name']); ?></td>
          <td>
            <div class="small"><?php echo htmlspecialchars($iq['email']); ?></div>
            <div class="small text-muted"><?php echo htmlspecialchars($iq['phone']); ?></div>
          </td>
          <td style="max-width:280px;"><?php echo htmlspecialchars($iq['message']); ?></td>
          <td class="small text-muted"><?php echo timeAgo($iq['created_at']); ?></td>
          <td><a href="inquiries.php?delete=<?php echo $iq['id']; ?>" class="btn btn-outline-danger btn-sm" onclick="return confirm('Delete this inquiry?')"><i class="fa-solid fa-trash"></i></a></td>
        </tr>
        <?php endwhile; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require 'includes/footer.php'; ?>
