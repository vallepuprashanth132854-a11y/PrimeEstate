<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo isset($page_title) ? $page_title . ' - PrimeEstate' : 'PrimeEstate - Find Your Dream Property'; ?></title>
<link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.3/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
<link href="assets/css/style.css" rel="stylesheet">
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark sticky-top">
  <div class="container">
    <a class="navbar-brand fw-bold" href="index.php"><i class="fa-solid fa-city"></i> Prime<span class="text-warning">Estate</span></a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navMenu">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="navMenu">
      <ul class="navbar-nav me-auto mb-2 mb-lg-0 ms-3">
        <li class="nav-item"><a class="nav-link" href="index.php">Home</a></li>
        <li class="nav-item"><a class="nav-link" href="listings.php?listing_type=Sale">Buy</a></li>
        <li class="nav-item"><a class="nav-link" href="listings.php?listing_type=Rent">Rent</a></li>
        <li class="nav-item"><a class="nav-link" href="listings.php">All Properties</a></li>
        <li class="nav-item"><a class="nav-link" href="affordability.php"><i class="fa-solid fa-calculator"></i> Loan Eligibility</a></li>
      </ul>
      <ul class="navbar-nav">
        <?php if (isset($_SESSION['user_id'])): ?>
          <li class="nav-item"><a class="nav-link" href="post-property.php"><i class="fa-solid fa-plus"></i> Post Property</a></li>
          <li class="nav-item"><a class="nav-link" href="favorites.php"><i class="fa-solid fa-heart"></i> Favorites</a></li>
          <li class="nav-item dropdown">
            <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown"><i class="fa-solid fa-user"></i> <?php echo explode(' ', $_SESSION['user_name'])[0]; ?></a>
            <ul class="dropdown-menu dropdown-menu-end">
              <li><a class="dropdown-item" href="dashboard.php">My Dashboard</a></li>
              <?php if (isAdmin()): ?>
              <li><a class="dropdown-item" href="admin/index.php"><i class="fa-solid fa-shield-halved"></i> Admin Panel</a></li>
              <?php endif; ?>
              <li><a class="dropdown-item" href="logout.php">Logout</a></li>
            </ul>
          </li>
        <?php else: ?>
          <li class="nav-item"><a class="nav-link" href="login.php">Login</a></li>
          <li class="nav-item"><a class="btn btn-warning ms-2 px-3" href="register.php">Sign Up</a></li>
        <?php endif; ?>
      </ul>
    </div>
  </div>
</nav>

<?php if (isset($_SESSION['flash'])): ?>
  <div class="container mt-3">
    <div class="alert alert-<?php echo $_SESSION['flash']['type']; ?> alert-dismissible fade show" role="alert">
      <?php echo $_SESSION['flash']['msg']; unset($_SESSION['flash']); ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
  </div>
<?php endif; ?>
