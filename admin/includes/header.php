<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo isset($page_title) ? $page_title . ' - Admin - PrimeEstate' : 'Admin - PrimeEstate'; ?></title>
<link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.3/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
<link href="../assets/css/style.css" rel="stylesheet">
<style>
  body { background: #f5f7fa; }
  .admin-sidebar {
    position: fixed; top: 0; left: 0; bottom: 0; width: 240px;
    background: #12233f; color: #fff; padding-top: 1.5rem; overflow-y: auto;
  }
  .admin-sidebar .brand { padding: 0 1.25rem 1.5rem; font-weight: 700; font-size: 1.25rem; }
  .admin-sidebar .brand span { color: #ffb703; }
  .admin-sidebar a {
    display: block; padding: 0.75rem 1.25rem; color: #b8c4d9; text-decoration: none; font-size: 0.95rem;
  }
  .admin-sidebar a:hover, .admin-sidebar a.active { background: rgba(255,255,255,0.08); color: #fff; border-left: 3px solid #ff6b35; }
  .admin-content { margin-left: 240px; padding: 2rem; }
  @media (max-width: 768px) {
    .admin-sidebar { position: static; width: 100%; height: auto; }
    .admin-content { margin-left: 0; }
  }
  .stat-card { border-radius: 12px; border: none; box-shadow: 0 2px 10px rgba(0,0,0,0.06); }
</style>
</head>
<body>

<div class="admin-sidebar">
  <div class="brand"><i class="fa-solid fa-city"></i> Prime<span>Estate</span> <div class="small text-secondary fw-normal">Admin Panel</div></div>
  <a href="index.php" class="<?php echo basename($_SERVER['PHP_SELF'])=='index.php'?'active':''; ?>"><i class="fa-solid fa-gauge-high me-2"></i> Dashboard</a>
  <a href="properties.php" class="<?php echo basename($_SERVER['PHP_SELF'])=='properties.php'?'active':''; ?>"><i class="fa-solid fa-building me-2"></i> Properties</a>
  <a href="users.php" class="<?php echo basename($_SERVER['PHP_SELF'])=='users.php'?'active':''; ?>"><i class="fa-solid fa-users me-2"></i> Users</a>
  <a href="inquiries.php" class="<?php echo basename($_SERVER['PHP_SELF'])=='inquiries.php'?'active':''; ?>"><i class="fa-solid fa-envelope-open-text me-2"></i> Inquiries</a>
  <hr class="border-secondary mx-3">
  <a href="../index.php"><i class="fa-solid fa-arrow-left me-2"></i> Back to Site</a>
  <a href="../logout.php"><i class="fa-solid fa-right-from-bracket me-2"></i> Logout</a>
</div>

<div class="admin-content">
  <?php if (isset($_SESSION['flash'])): ?>
    <div class="alert alert-<?php echo $_SESSION['flash']['type']; ?> alert-dismissible fade show" role="alert">
      <?php echo $_SESSION['flash']['msg']; unset($_SESSION['flash']); ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
  <?php endif; ?>
