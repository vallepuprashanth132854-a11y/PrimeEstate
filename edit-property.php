<?php
require 'config/db.php';
require 'includes/functions.php';
requireLogin();
$page_title = 'Edit Property';
$error = '';

$id = (int)($_GET['id'] ?? 0);
$stmt = $conn->prepare("SELECT * FROM properties WHERE id = ? AND user_id = ?");
$stmt->bind_param("ii", $id, $_SESSION['user_id']);
$stmt->execute();
$p = $stmt->get_result()->fetch_assoc();

if (!$p) {
    $_SESSION['flash'] = ['type' => 'danger', 'msg' => 'Property not found or you do not have permission to edit it.'];
    header('Location: dashboard.php');
    exit;
}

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
    $status = sanitize($conn, $_POST['status']);
    $latitude = !empty($_POST['latitude']) ? (float)$_POST['latitude'] : null;
    $longitude = !empty($_POST['longitude']) ? (float)$_POST['longitude'] : null;

    // handle any newly uploaded images
    $newFiles = [];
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
                if ($saved) $newFiles[] = $saved;
            }
        }
    }

    $stmt2 = $conn->prepare("UPDATE properties SET title=?, description=?, property_type=?, listing_type=?, price=?, area_sqft=?, bedrooms=?, bathrooms=?, city=?, locality=?, address=?, latitude=?, longitude=?, status=? WHERE id=? AND user_id=?");
    $stmt2->bind_param("ssssdiiisssddsii", $title, $description, $property_type, $listing_type, $price, $area_sqft, $bedrooms, $bathrooms, $city, $locality, $address, $latitude, $longitude, $status, $id, $_SESSION['user_id']);
    $stmt2->execute();

    if (!empty($newFiles)) {
        $maxOrder = $conn->query("SELECT COALESCE(MAX(sort_order), -1) AS m FROM property_images WHERE property_id = $id")->fetch_assoc()['m'];
        $imgStmt = $conn->prepare("INSERT INTO property_images (property_id, image, sort_order) VALUES (?, ?, ?)");
        foreach ($newFiles as $fname) {
            $maxOrder++;
            $imgStmt->bind_param("isi", $id, $fname, $maxOrder);
            $imgStmt->execute();
        }
        // if property had no cover image yet, set first new upload as cover
        if ($p['image'] === 'default.jpg') {
            $conn->query("UPDATE properties SET image = '" . $conn->real_escape_string($newFiles[0]) . "' WHERE id = $id");
        }
    }

    $_SESSION['flash'] = ['type' => 'success', 'msg' => 'Property updated successfully!'];
    header('Location: dashboard.php');
    exit;
}

// existing gallery images
$imgStmt = $conn->prepare("SELECT id, image FROM property_images WHERE property_id = ? ORDER BY sort_order ASC, id ASC");
$imgStmt->bind_param("i", $id);
$imgStmt->execute();
$existingImages = $imgStmt->get_result();

require 'includes/header.php';
?>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.css">
<div class="container mt-5 mb-5">
  <div class="row justify-content-center">
    <div class="col-md-9">
      <div class="card p-4">
        <h3 class="fw-bold mb-3">Edit Property</h3>
        <?php if ($error): ?><div class="alert alert-danger"><?php echo $error; ?></div><?php endif; ?>
        <form method="POST" enctype="multipart/form-data">
          <div class="mb-3"><label class="form-label">Property Title</label><input type="text" name="title" class="form-control" value="<?php echo htmlspecialchars($p['title']); ?>" required></div>
          <div class="mb-3"><label class="form-label">Description</label><textarea name="description" class="form-control" rows="4" required><?php echo htmlspecialchars($p['description']); ?></textarea></div>
          <div class="row">
            <div class="col-md-4 mb-3">
              <label class="form-label">Property Type</label>
              <select name="property_type" class="form-select" required>
                <?php foreach (['Apartment','Villa','Independent House','Plot','Commercial'] as $t): ?>
                <option value="<?php echo $t; ?>" <?php echo $p['property_type']===$t?'selected':''; ?>><?php echo $t; ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-4 mb-3">
              <label class="form-label">Listing Type</label>
              <select name="listing_type" class="form-select" required>
                <option value="Sale" <?php echo $p['listing_type']==='Sale'?'selected':''; ?>>Sale</option>
                <option value="Rent" <?php echo $p['listing_type']==='Rent'?'selected':''; ?>>Rent</option>
              </select>
            </div>
            <div class="col-md-4 mb-3">
              <label class="form-label">Status</label>
              <select name="status" class="form-select" required>
                <?php foreach (['Active','Sold','Inactive'] as $st): ?>
                <option value="<?php echo $st; ?>" <?php echo $p['status']===$st?'selected':''; ?>><?php echo $st; ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
          <div class="row">
            <div class="col-md-6 mb-3"><label class="form-label">Price (₹)</label><input type="number" name="price" class="form-control" value="<?php echo $p['price']; ?>" required></div>
            <div class="col-md-6 mb-3"><label class="form-label">Area (sqft)</label><input type="number" name="area_sqft" class="form-control" value="<?php echo $p['area_sqft']; ?>" required></div>
          </div>
          <div class="row">
            <div class="col-md-6 mb-3"><label class="form-label">Bedrooms</label><input type="number" name="bedrooms" class="form-control" value="<?php echo $p['bedrooms']; ?>"></div>
            <div class="col-md-6 mb-3"><label class="form-label">Bathrooms</label><input type="number" name="bathrooms" class="form-control" value="<?php echo $p['bathrooms']; ?>"></div>
          </div>
          <div class="row">
            <div class="col-md-6 mb-3"><label class="form-label">City</label><input type="text" name="city" class="form-control" value="<?php echo htmlspecialchars($p['city']); ?>" required></div>
            <div class="col-md-6 mb-3"><label class="form-label">Locality</label><input type="text" name="locality" class="form-control" value="<?php echo htmlspecialchars($p['locality']); ?>"></div>
          </div>
          <div class="mb-3"><label class="form-label">Full Address</label><input type="text" name="address" class="form-control" value="<?php echo htmlspecialchars($p['address']); ?>" required></div>

          <div class="mb-3">
            <label class="form-label">Property Location <small class="text-muted">(click map to update marker)</small></label>
            <div id="locationMap" style="height:320px;border-radius:10px;"></div>
            <input type="hidden" name="latitude" id="latitudeInput" value="<?php echo $p['latitude']; ?>">
            <input type="hidden" name="longitude" id="longitudeInput" value="<?php echo $p['longitude']; ?>">
            <small class="text-muted" id="coordsDisplay"><?php echo ($p['latitude'] && $p['longitude']) ? 'Selected: '.$p['latitude'].', '.$p['longitude'] : 'No location selected yet.'; ?></small>
          </div>

          <div class="mb-3">
            <label class="form-label">Current Photos</label>
            <div class="d-flex flex-wrap gap-2" id="existingImages">
              <?php if ($existingImages->num_rows === 0): ?>
                <p class="text-muted small">No photos uploaded yet.</p>
              <?php endif; ?>
              <?php while ($img = $existingImages->fetch_assoc()): ?>
              <div class="position-relative" id="img-wrap-<?php echo $img['id']; ?>">
                <img src="<?php echo htmlspecialchars(propertyImageSrc($img['image'])); ?>" style="width:90px;height:90px;object-fit:cover;border-radius:8px;" alt="">
                <button type="button" class="btn btn-danger btn-sm position-absolute top-0 end-0 p-0" style="width:22px;height:22px;line-height:1;border-radius:50%;" onclick="deleteImage(<?php echo $img['id']; ?>)">&times;</button>
              </div>
              <?php endwhile; ?>
            </div>
          </div>

          <div class="mb-3">
            <label class="form-label">Add More Photos</label>
            <input type="file" name="images[]" class="form-control" accept="image/*" multiple>
          </div>

          <button type="submit" class="btn btn-primary-custom w-100">Save Changes</button>
        </form>
      </div>
    </div>
  </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.js"></script>
<script>
var initialLat = <?php echo $p['latitude'] ? $p['latitude'] : 22.3039; ?>;
var initialLng = <?php echo $p['longitude'] ? $p['longitude'] : 70.8022; ?>;
var map = L.map('locationMap').setView([initialLat, initialLng], <?php echo ($p['latitude'] && $p['longitude']) ? 15 : 12; ?>);
L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
  attribution: '&copy; OpenStreetMap contributors'
}).addTo(map);

var marker = <?php echo ($p['latitude'] && $p['longitude']) ? "L.marker([$p[latitude], $p[longitude]]).addTo(map)" : 'null'; ?>;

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

function deleteImage(imgId) {
  if (!confirm('Remove this photo?')) return;
  fetch('actions/delete_image.php', {
    method: 'POST',
    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
    body: 'image_id=' + imgId
  }).then(r => r.json()).then(data => {
    if (data.status === 'deleted') {
      document.getElementById('img-wrap-' + imgId).remove();
    } else {
      alert('Could not delete image.');
    }
  });
}
</script>
<?php require 'includes/footer.php'; ?>
