<?php
require 'config/db.php';
require 'includes/functions.php';
requireLogin();
$page_title = 'Post Property';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = sanitize($conn, $_POST['title']);
    $description = sanitize($conn, $_POST['description']);
    $property_type = sanitize($conn, $_POST['property_type']);
    $listing_type = sanitize($conn, $_POST['listing_type']);
    $price = (float)$_POST['price'];
    $area_sqft = (int)$_POST['area_sqft'];
    $bedrooms = (int)$_POST['bedrooms'];
    $bathrooms = (int)$_POST['bathrooms'];
    $city = sanitize($conn, $_POST['city']);
    $locality = sanitize($conn, $_POST['locality']);
    $address = sanitize($conn, $_POST['address']);
    $latitude = !empty($_POST['latitude']) ? (float)$_POST['latitude'] : null;
    $longitude = !empty($_POST['longitude']) ? (float)$_POST['longitude'] : null;

    // Handle multiple image uploads
    $uploadedFiles = [];
    if (!empty($_FILES['images']['name'][0])) {
        $count = count($_FILES['images']['name']);
        for ($i = 0; $i < $count; $i++) {
            if ($_FILES['images']['error'][$i] === 0) {
                $singleFile = [
                    'name' => $_FILES['images']['name'][$i],
                    'tmp_name' => $_FILES['images']['tmp_name'][$i],
                    'error' => $_FILES['images']['error'][$i],
                    'size' => $_FILES['images']['size'][$i],
                ];
                $saved = handleImageUpload($singleFile);
                if ($saved) $uploadedFiles[] = $saved;
            }
        }
    }
    $coverImage = $uploadedFiles[0] ?? 'default.jpg';

    if (empty($title) || empty($city) || empty($address)) {
        $error = "Please fill in all required fields.";
    } else {
        $stmt = $conn->prepare("INSERT INTO properties (user_id, title, description, property_type, listing_type, price, area_sqft, bedrooms, bathrooms, city, locality, address, latitude, longitude, image) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
        $stmt->bind_param("issssdiiisssdds", $_SESSION['user_id'], $title, $description, $property_type, $listing_type, $price, $area_sqft, $bedrooms, $bathrooms, $city, $locality, $address, $latitude, $longitude, $coverImage);
        if ($stmt->execute()) {
            $propertyId = $stmt->insert_id;
            if (!empty($uploadedFiles)) {
                $imgStmt = $conn->prepare("INSERT INTO property_images (property_id, image, sort_order) VALUES (?, ?, ?)");
                foreach ($uploadedFiles as $idx => $fname) {
                    $imgStmt->bind_param("isi", $propertyId, $fname, $idx);
                    $imgStmt->execute();
                }
            }
            $_SESSION['flash'] = ['type' => 'success', 'msg' => 'Property posted successfully!'];
            header('Location: dashboard.php');
            exit;
        } else {
            $error = "Failed to post property. Please try again.";
        }
    }
}
require 'includes/header.php';
?>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.css">
<div class="container mt-5 mb-5">
  <div class="row justify-content-center">
    <div class="col-md-9">
      <div class="card p-4">
        <h3 class="fw-bold mb-3">Post Your Property</h3>
        <?php if ($error): ?><div class="alert alert-danger"><?php echo $error; ?></div><?php endif; ?>
        <form method="POST" enctype="multipart/form-data">
          <div class="mb-3"><label class="form-label">Property Title</label><input type="text" name="title" class="form-control" required></div>
          <div class="mb-3"><label class="form-label">Description</label><textarea name="description" class="form-control" rows="4" required></textarea></div>
          <div class="row">
            <div class="col-md-6 mb-3">
              <label class="form-label">Property Type</label>
              <select name="property_type" class="form-select" required>
                <?php foreach (['Apartment','Villa','Independent House','Plot','Commercial'] as $t): ?>
                <option value="<?php echo $t; ?>"><?php echo $t; ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-6 mb-3">
              <label class="form-label">Listing Type</label>
              <select name="listing_type" class="form-select" required>
                <option value="Sale">Sale</option>
                <option value="Rent">Rent</option>
              </select>
            </div>
          </div>
          <div class="row">
            <div class="col-md-4 mb-3"><label class="form-label">Price (₹)</label><input type="number" name="price" class="form-control" required></div>
            <div class="col-md-4 mb-3"><label class="form-label">Area (sqft)</label><input type="number" name="area_sqft" class="form-control" required></div>
            <div class="col-md-4 mb-3"></div>
          </div>
          <div class="row">
            <div class="col-md-6 mb-3"><label class="form-label">Bedrooms</label><input type="number" name="bedrooms" class="form-control" value="0"></div>
            <div class="col-md-6 mb-3"><label class="form-label">Bathrooms</label><input type="number" name="bathrooms" class="form-control" value="0"></div>
          </div>
          <div class="row">
            <div class="col-md-6 mb-3"><label class="form-label">City</label><input type="text" name="city" id="cityInput" class="form-control" required></div>
            <div class="col-md-6 mb-3"><label class="form-label">Locality</label><input type="text" name="locality" class="form-control"></div>
          </div>
          <div class="mb-3"><label class="form-label">Full Address</label><input type="text" name="address" class="form-control" required></div>

          <div class="mb-3">
            <label class="form-label">Pin Property Location on Map <small class="text-muted">(click on the map to set the marker)</small></label>
            <div id="locationMap" style="height:320px;border-radius:10px;"></div>
            <input type="hidden" name="latitude" id="latitudeInput">
            <input type="hidden" name="longitude" id="longitudeInput">
            <small class="text-muted" id="coordsDisplay">No location selected yet.</small>
          </div>

          <div class="mb-3">
            <label class="form-label">Property Images <small class="text-muted">(select up to 8 photos — first image becomes the cover photo)</small></label>
            <input type="file" name="images[]" id="imagesInput" class="form-control" accept="image/*" multiple>
            <div id="imagePreview" class="d-flex flex-wrap gap-2 mt-2"></div>
          </div>

          <button type="submit" class="btn btn-primary-custom w-100">Post Property</button>
        </form>
      </div>
    </div>
  </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.js"></script>
<script>
// Default center: Rajkot, Gujarat
var map = L.map('locationMap').setView([22.3039, 70.8022], 12);
L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
  attribution: '&copy; OpenStreetMap contributors'
}).addTo(map);

var marker = null;
map.on('click', function (e) {
  var lat = e.latlng.lat.toFixed(7);
  var lng = e.latlng.lng.toFixed(7);
  document.getElementById('latitudeInput').value = lat;
  document.getElementById('longitudeInput').value = lng;
  document.getElementById('coordsDisplay').innerText = 'Selected: ' + lat + ', ' + lng;
  if (marker) {
    marker.setLatLng(e.latlng);
  } else {
    marker = L.marker(e.latlng).addTo(map);
  }
});

// image preview
document.getElementById('imagesInput').addEventListener('change', function (e) {
  var preview = document.getElementById('imagePreview');
  preview.innerHTML = '';
  var files = Array.from(e.target.files).slice(0, 8);
  files.forEach(function (file, idx) {
    var reader = new FileReader();
    reader.onload = function (ev) {
      var wrap = document.createElement('div');
      wrap.style.position = 'relative';
      var img = document.createElement('img');
      img.src = ev.target.result;
      img.style.width = '90px';
      img.style.height = '90px';
      img.style.objectFit = 'cover';
      img.style.borderRadius = '8px';
      img.style.border = idx === 0 ? '3px solid #ff6b35' : '1px solid #ddd';
      wrap.appendChild(img);
      if (idx === 0) {
        var badge = document.createElement('span');
        badge.innerText = 'Cover';
        badge.style.cssText = 'position:absolute;bottom:2px;left:2px;background:#ff6b35;color:#fff;font-size:10px;padding:1px 6px;border-radius:4px;';
        wrap.appendChild(badge);
      }
      preview.appendChild(wrap);
    };
    reader.readAsDataURL(file);
  });
});
</script>
<?php require 'includes/footer.php'; ?>
