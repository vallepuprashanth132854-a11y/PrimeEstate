<?php
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit;
    }
}

function sanitize($conn, $data) {
    return htmlspecialchars($conn->real_escape_string(trim($data)));
}

function formatPrice($price) {
    $price = (float)$price;
    if ($price >= 10000000) {
        return '₹' . number_format($price / 10000000, 2) . ' Cr';
    } elseif ($price >= 100000) {
        return '₹' . number_format($price / 100000, 2) . ' Lac';
    } else {
        return '₹' . number_format($price, 0);
    }
}

function isFavorite($conn, $user_id, $property_id) {
    $stmt = $conn->prepare("SELECT id FROM favorites WHERE user_id = ? AND property_id = ?");
    $stmt->bind_param("ii", $user_id, $property_id);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->num_rows > 0;
}

function isAdmin() {
    return isset($_SESSION['is_admin']) && $_SESSION['is_admin'] == 1;
}

function requireAdmin() {
    if (!isLoggedIn()) {
        header('Location: ../login.php');
        exit;
    }
    if (!isAdmin()) {
        header('Location: ../index.php');
        exit;
    }
}

// Handles one uploaded image file; returns generated filename or null on failure/empty
function handleImageUpload($file, $uploadDir = 'assets/uploads/properties/') {
    if (!isset($file) || $file['error'] !== 0 || $file['size'] == 0) {
        return null;
    }
    $allowed = ['jpg', 'jpeg', 'png', 'webp'];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowed)) {
        return null;
    }
    // basic image validation (rejects renamed non-images)
    if (@getimagesize($file['tmp_name']) === false) {
        return null;
    }
    $filename = uniqid('prop_', true) . '.' . $ext;
    if (move_uploaded_file($file['tmp_name'], $uploadDir . $filename)) {
        return $filename;
    }
    return null;
}

function timeAgo($datetime) {
    $diff = time() - strtotime($datetime);
    if ($diff < 60) return 'just now';
    if ($diff < 3600) return floor($diff / 60) . 'm ago';
    if ($diff < 86400) return floor($diff / 3600) . 'h ago';
    if ($diff < 2592000) return floor($diff / 86400) . 'd ago';
    return date('M j, Y', strtotime($datetime));
}

// Tracks a property id in the session's recently-viewed list (most recent first, capped)
function trackRecentlyViewed($propertyId, $max = 8) {
    if (!isset($_SESSION['recently_viewed']) || !is_array($_SESSION['recently_viewed'])) {
        $_SESSION['recently_viewed'] = [];
    }
    $list = $_SESSION['recently_viewed'];
    $list = array_diff($list, [$propertyId]); // remove if already present
    array_unshift($list, $propertyId);        // add to front
    $_SESSION['recently_viewed'] = array_slice($list, 0, $max);
}

// Fetches recently viewed properties (excluding one id if given), preserving recency order
function getRecentlyViewed($conn, $excludeId = 0, $limit = 4) {
    if (empty($_SESSION['recently_viewed'])) return [];
    $ids = array_filter($_SESSION['recently_viewed'], function ($id) use ($excludeId) {
        return (int)$id !== (int)$excludeId;
    });
    $ids = array_slice($ids, 0, $limit);
    if (empty($ids)) return [];
    $idList = implode(',', array_map('intval', $ids));
    $result = $conn->query("SELECT * FROM properties WHERE id IN ($idList) AND status='Active'");
    $rows = [];
    while ($row = $result->fetch_assoc()) { $rows[$row['id']] = $row; }
    // re-order to match recency
    $ordered = [];
    foreach ($ids as $id) {
        if (isset($rows[$id])) $ordered[] = $rows[$id];
    }
    return $ordered;
}

// Similar properties: same city or same property type, excluding the current listing
function getSimilarProperties($conn, $property, $limit = 4) {
    $stmt = $conn->prepare("SELECT *,
            (CASE WHEN city = ? THEN 2 ELSE 0 END + CASE WHEN property_type = ? THEN 1 ELSE 0 END) AS relevance
        FROM properties
        WHERE id != ? AND status = 'Active' AND (city = ? OR property_type = ?)
        ORDER BY relevance DESC, created_at DESC
        LIMIT ?");
    $stmt->bind_param("ssissi", $property['city'], $property['property_type'], $property['id'], $property['city'], $property['property_type'], $limit);
    $stmt->execute();
    $result = $stmt->get_result();
    $rows = [];
    while ($row = $result->fetch_assoc()) { $rows[] = $row; }
    return $rows;
}

// Distinct list of cities currently listed (for autocomplete)
function getCityList($conn) {
    $result = $conn->query("SELECT DISTINCT city FROM properties WHERE status='Active' ORDER BY city ASC");
    $cities = [];
    while ($row = $result->fetch_assoc()) { $cities[] = $row['city']; }
    return $cities;
}

// Resolves a stored image value to a usable <img src>.
// Supports both locally uploaded filenames (assets/uploads/properties/<file>)
// and full external URLs (e.g. real reference photos used in sample data).
// $prefix lets pages in subfolders (like admin/) point back to the root.
function propertyImageSrc($image, $prefix = '') {
    if (empty($image)) {
        return $prefix . 'assets/uploads/properties/default.jpg';
    }
    if (preg_match('#^https?://#i', $image)) {
        return $image;
    }
    return $prefix . 'assets/uploads/properties/' . $image;
}

// Compares a property's price/sqft against similar active listings (same city + type).
// Returns null if there isn't enough comparable data to be meaningful.
function getPriceTrend($conn, $property) {
    if (empty($property['area_sqft']) || $property['area_sqft'] <= 0) return null;

    $stmt = $conn->prepare("SELECT price, area_sqft FROM properties
        WHERE city = ? AND property_type = ? AND status = 'Active' AND id != ? AND area_sqft > 0");
    $stmt->bind_param("ssi", $property['city'], $property['property_type'], $property['id']);
    $stmt->execute();
    $result = $stmt->get_result();

    $rates = [];
    while ($row = $result->fetch_assoc()) {
        $rates[] = $row['price'] / $row['area_sqft'];
    }
    if (count($rates) < 2) return null; // not enough comparables to be meaningful

    $avgRate = array_sum($rates) / count($rates);
    $currentRate = $property['price'] / $property['area_sqft'];
    $diffPercent = (($currentRate - $avgRate) / $avgRate) * 100;

    return [
        'diff_percent' => round($diffPercent, 1),
        'avg_rate' => round($avgRate),
        'current_rate' => round($currentRate),
        'sample_size' => count($rates),
    ];
}

// Compact property card used by Similar Properties / Recently Viewed widgets
function renderPropertyCardMini($p) {
    $img = htmlspecialchars(propertyImageSrc($p['image']));
    $title = htmlspecialchars($p['title']);
    $loc = htmlspecialchars($p['locality'] . ', ' . $p['city']);
    $price = formatPrice($p['price']);
    ob_start();
    ?>
    <div class="col-6 col-md-3">
      <div class="card property-card h-100">
        <img src="<?php echo $img; ?>" onerror="this.src='https://images.unsplash.com/photo-1568605114967-8130f3a36994?w=400'" alt="" style="height:140px;">
        <div class="card-body p-2">
          <span class="badge badge-listing" style="font-size:10px;"><?php echo $p['listing_type']; ?></span>
          <h6 class="card-title mt-1 mb-1" style="font-size:0.9rem;"><?php echo $title; ?></h6>
          <p class="text-muted mb-1" style="font-size:0.75rem;"><i class="fa-solid fa-location-dot"></i> <?php echo $loc; ?></p>
          <p class="property-price mb-2" style="font-size:1rem;"><?php echo $price; ?></p>
          <a href="property.php?id=<?php echo $p['id']; ?>" class="btn btn-outline-primary btn-sm w-100">View</a>
        </div>
      </div>
    </div>
    <?php
    return ob_get_clean();
}
