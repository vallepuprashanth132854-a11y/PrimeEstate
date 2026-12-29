<?php
require 'config/db.php';
require 'includes/functions.php';
$page_title = 'Login';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = sanitize($conn, $_POST['email']);
    $password = $_POST['password'];

    $stmt = $conn->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();

    if ($user && password_verify($password, $user['password'])) {
        if ($user['status'] === 'Blocked') {
            $error = "Your account has been blocked. Contact support.";
        } else {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['is_admin'] = (int)$user['is_admin'];
            header('Location: ' . ($user['is_admin'] ? 'admin/index.php' : 'index.php'));
            exit;
        }
    } else {
        $error = "Invalid email or password.";
    }
}
require 'includes/header.php';
?>
<div class="container mt-5 mb-5">
  <div class="row justify-content-center">
    <div class="col-md-5">
      <div class="card p-4">
        <h3 class="fw-bold mb-3 text-center">Login to PrimeEstate</h3>
        <?php if ($error): ?><div class="alert alert-danger"><?php echo $error; ?></div><?php endif; ?>
        <form method="POST">
          <div class="mb-3"><label class="form-label">Email</label><input type="email" name="email" class="form-control" required></div>
          <div class="mb-3"><label class="form-label">Password</label><input type="password" name="password" class="form-control" required></div>
          <button type="submit" class="btn btn-primary-custom w-100">Login</button>
        </form>
        <p class="text-center mt-3">New to PrimeEstate? <a href="register.php">Create an account</a></p>
      </div>
    </div>
  </div>
</div>
<?php require 'includes/footer.php'; ?>
