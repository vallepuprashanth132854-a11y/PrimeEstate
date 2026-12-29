<?php
require 'config/db.php';
require 'includes/functions.php';
$page_title = 'Sign Up';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = sanitize($conn, $_POST['name']);
    $email = sanitize($conn, $_POST['email']);
    $phone = sanitize($conn, $_POST['phone']);
    $password = $_POST['password'];
    $role = ($_POST['role'] ?? 'Customer') === 'Agent' ? 'Agent' : 'Customer';

    $check = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $check->bind_param("s", $email);
    $check->execute();
    if ($check->get_result()->num_rows > 0) {
        $error = "Email already registered. Please login.";
    } else {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("INSERT INTO users (name, email, phone, password, role) VALUES (?,?,?,?,?)");
        $stmt->bind_param("sssss", $name, $email, $phone, $hash, $role);
        if ($stmt->execute()) {
            $_SESSION['user_id'] = $stmt->insert_id;
            $_SESSION['user_name'] = $name;
            $_SESSION['is_admin'] = 0;
            $_SESSION['flash'] = ['type' => 'success', 'msg' => 'Welcome to PrimeEstate, ' . $name . '!'];
            header('Location: index.php');
            exit;
        } else {
            $error = "Something went wrong. Please try again.";
        }
    }
}
require 'includes/header.php';
?>
<div class="container mt-5 mb-5">
  <div class="row justify-content-center">
    <div class="col-md-5">
      <div class="card p-4">
        <h3 class="fw-bold mb-3 text-center">Create Your Account</h3>
        <?php if ($error): ?><div class="alert alert-danger"><?php echo $error; ?></div><?php endif; ?>
        <form method="POST">
          <div class="mb-3"><label class="form-label">Full Name</label><input type="text" name="name" class="form-control" required></div>
          <div class="mb-3"><label class="form-label">Email</label><input type="email" name="email" class="form-control" required></div>
          <div class="mb-3"><label class="form-label">Phone</label><input type="text" name="phone" class="form-control" required></div>
          <div class="mb-3"><label class="form-label">Password</label><input type="password" name="password" class="form-control" minlength="6" required></div>
          <div class="mb-3">
            <label class="form-label">I am a...</label>
            <div class="d-flex gap-3">
              <div class="form-check">
                <input class="form-check-input" type="radio" name="role" id="roleCustomer" value="Customer" checked>
                <label class="form-check-label" for="roleCustomer">Customer <small class="text-muted">(browsing to buy/rent)</small></label>
              </div>
              <div class="form-check">
                <input class="form-check-input" type="radio" name="role" id="roleAgent" value="Agent">
                <label class="form-check-label" for="roleAgent">Agent <small class="text-muted">(listing properties)</small></label>
              </div>
            </div>
          </div>
          <button type="submit" class="btn btn-primary-custom w-100">Sign Up</button>
        </form>
        <p class="text-center mt-3">Already have an account? <a href="login.php">Login</a></p>
      </div>
    </div>
  </div>
</div>
<?php require 'includes/footer.php'; ?>
