<?php
$pageTitle = 'Post New Boarding House Listing - ZAMSTAY';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
require_once __DIR__ . '/config/uploads.php';

// Auth Guard: Only Owner or Admin can access
if (!isset($_SESSION['user']) || !in_array($_SESSION['user']['role'], ['owner', 'admin'])) {
    $_SESSION['error'] = 'Access restricted to property owners. Please register or log in as a Landlord.';
    header('Location: login.php');
    exit;
}

$error = null;
$success = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $university = trim($_POST['university'] ?? '');
    $location_address = trim($_POST['location_address'] ?? '');
    $price_per_month = (float)($_POST['price_per_month'] ?? 0);
    $deposit_amount = (float)($_POST['deposit_amount'] ?? 0);
    $room_types = trim($_POST['room_types'] ?? 'Single Room');
    $gender_preference = trim($_POST['gender_preference'] ?? 'Co-ed');
    $distance_to_campus = trim($_POST['distance_to_campus'] ?? '5 mins walk');
    
    // Process selected amenities array into comma-separated text
    $amenitiesArr = $_POST['amenities'] ?? [];
    $amenitiesStr = implode(', ', $amenitiesArr);
    $imageTotal = isset($_FILES['house_images']['name']) && is_array($_FILES['house_images']['name'])
        ? count(array_filter($_FILES['house_images']['name'])) : 0;

    if (empty($title) || empty($description) || empty($location_address) || $price_per_month <= 0 || $imageTotal > 5) {
        $error = $imageTotal > 5 ? 'Please upload no more than five property photos.' : 'Please complete all required fields including a valid price.';
    } else {
        try {
            $db = getDBConnection();
            $stmt = $db->prepare("
                INSERT INTO boarding_houses 
                (owner_id, title, description, university, location_address, price_per_month, deposit_amount, room_types, gender_preference, distance_to_campus, amenities, status, is_featured) 
                VALUES (:owner_id, :title, :desc, :uni, :addr, :price, :deposit, :room, :gender, :dist, :amenities, 'pending', 0)
            ");
            $stmt->execute([
                ':owner_id' => $_SESSION['user']['id'],
                ':title' => $title,
                ':desc' => $description,
                ':uni' => $university,
                ':addr' => $location_address,
                ':price' => $price_per_month,
                ':deposit' => $deposit_amount,
                ':room' => $room_types,
                ':gender' => $gender_preference,
                ':dist' => $distance_to_campus,
                ':amenities' => $amenitiesStr
            ]);

            $houseId = $db->lastInsertId();

            $uploadedImages = $_FILES['house_images'] ?? null;
            $imageCount = 0;
            if ($uploadedImages && is_array($uploadedImages['name'])) {
                foreach ($uploadedImages['name'] as $index => $name) {
                    $image = ['name' => $name, 'type' => $uploadedImages['type'][$index], 'tmp_name' => $uploadedImages['tmp_name'][$index], 'error' => $uploadedImages['error'][$index], 'size' => $uploadedImages['size'][$index]];
                    $imagePath = storeUpload($image, 'houses', ['image/jpeg', 'image/png', 'image/webp']);
                    if ($imagePath) {
                        $db->prepare('INSERT INTO house_images (house_id, image_url, is_primary) VALUES (:hid, :url, :primary)')
                            ->execute([':hid' => $houseId, ':url' => $imagePath, ':primary' => $imageCount === 0 ? 1 : 0]);
                        $imageCount++;
                    }
                }
            }
            if ($imageCount === 0) {
                $db->prepare("INSERT INTO house_images (house_id, image_url, is_primary) VALUES (:hid, 'assets/img/house_placeholder.jpg', 1)")->execute([':hid' => $houseId]);
            }

            $_SESSION['success'] = 'Listing submitted with your photos and is awaiting admin approval.';
            header('Location: house_details.php?id=' . $houseId);
            exit;
        } catch (Exception $e) {
            $error = 'Failed to save house listing: ' . $e->getMessage();
        }
    }
}
?>

<main class="main-content" style="max-width: 800px;">
    <div style="margin-bottom: 2rem;">
        <h1 style="font-size: 2rem; font-weight: 800; margin-bottom: 0.5rem;">List New Boarding House</h1>
        <p style="color: var(--text-secondary);">Publish your accommodation to thousands of university students in Zambia</p>
    </div>

    <?php if ($error): ?>
        <div class="alert alert-error">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line></svg>
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <div class="card" style="padding: 2rem;">
        <form action="add_house.php" method="POST" enctype="multipart/form-data" style="display: flex; flex-direction: column; gap: 1.5rem;">
            <div class="form-group">
                <label for="title" class="form-label">Boarding House Title *</label>
                <input type="text" id="title" name="title" class="form-input" placeholder="e.g. Great East Sunview Hostels" required>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                <div class="form-group">
                    <label for="university" class="form-label">Closest University *</label>
                    <select id="university" name="university" class="form-select" required>
                        <option value="University of Zambia (UNZA)">University of Zambia (UNZA)</option>
                        <option value="Copperbelt University (CBU)">Copperbelt University (CBU)</option>
                        <option value="Mulungushi University">Mulungushi University</option>
                        <option value="Levy Mwanawasa Medical University (LMMU)">Levy Mwanawasa Medical University (LMMU)</option>
                        <option value="Lusaka Apex Medical University">Lusaka Apex Medical University</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="distance_to_campus" class="form-label">Distance to Campus Gate</label>
                    <select id="distance_to_campus" name="distance_to_campus" class="form-select">
                        <option value="3 mins walk">3 mins walk</option>
                        <option value="5 mins walk">5 mins walk</option>
                        <option value="10 mins walk">10 mins walk</option>
                        <option value="15 mins walk">15 mins walk</option>
                        <option value="Short Bus Ride">Short Bus Ride / Shuttle</option>
                    </select>
                </div>
            </div>

            <div class="form-group">
                <label for="location_address" class="form-label">Full Address / Street Location *</label>
                <input type="text" id="location_address" name="location_address" class="form-input" placeholder="e.g. Plot 88 Kalingalinga Road, near UNZA East Gate, Lusaka" required>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 1rem;">
                <div class="form-group">
                    <label for="price_per_month" class="form-label">Monthly Rent (ZMW) *</label>
                    <input type="number" id="price_per_month" name="price_per_month" class="form-input" placeholder="2200" step="50" required>
                </div>

                <div class="form-group">
                    <label for="deposit_amount" class="form-label">Security Deposit (ZMW)</label>
                    <input type="number" id="deposit_amount" name="deposit_amount" class="form-input" placeholder="1000" step="50">
                </div>

                <div class="form-group">
                    <label for="gender_preference" class="form-label">Gender Restriction</label>
                    <select id="gender_preference" name="gender_preference" class="form-select">
                        <option value="Co-ed">Co-ed (Both)</option>
                        <option value="Female Only">Female Only</option>
                        <option value="Male Only">Male Only</option>
                    </select>
                </div>
            </div>

            <div class="form-group">
                <label for="room_types" class="form-label">Room Types Available</label>
                <input type="text" id="room_types" name="room_types" class="form-input" placeholder="e.g. Single Self-Contained, 2-Bedspace Shared" value="Single Room, 2-Bedspace Shared" required>
            </div>

            <div class="form-group">
                <label for="description" class="form-label">Property Description & Rules *</label>
                <textarea id="description" name="description" class="form-textarea" rows="4" placeholder="Describe room furnishings, study atmosphere, water supply hours, security features..." required></textarea>
            </div>

            <div class="form-group">
                <label for="house_images" class="form-label">Property Photos</label>
                <input type="file" id="house_images" name="house_images[]" class="form-input" accept="image/jpeg,image/png,image/webp" multiple>
                <small style="color: var(--text-muted);">Upload up to 5 JPG, PNG, or WebP photos (5 MB each). The first photo is the cover image.</small>
            </div>

            <div class="form-group">
                <label class="form-label">Select Amenities & Utilities Available</label>
                <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 0.75rem; background: var(--bg-input); padding: 1.25rem; border-radius: var(--radius-md); border: 1px solid var(--border-color);">
                    <label style="display:flex; align-items:center; gap:0.5rem; font-size:0.9rem; cursor:pointer;">
                        <input type="checkbox" name="amenities[]" value="Solar Power" checked> ⚡ Solar Power Backup
                    </label>
                    <label style="display:flex; align-items:center; gap:0.5rem; font-size:0.9rem; cursor:pointer;">
                        <input type="checkbox" name="amenities[]" value="WiFi Internet" checked> 🌐 High Speed WiFi
                    </label>
                    <label style="display:flex; align-items:center; gap:0.5rem; font-size:0.9rem; cursor:pointer;">
                        <input type="checkbox" name="amenities[]" value="24/7 Security" checked> 🛡️ 24/7 Guarded Gate
                    </label>
                    <label style="display:flex; align-items:center; gap:0.5rem; font-size:0.9rem; cursor:pointer;">
                        <input type="checkbox" name="amenities[]" value="Borehole Water" checked> 🚰 Continuous Borehole Water
                    </label>
                    <label style="display:flex; align-items:center; gap:0.5rem; font-size:0.9rem; cursor:pointer;">
                        <input type="checkbox" name="amenities[]" value="Hot Shower"> 🚿 Hot Water Shower
                    </label>
                    <label style="display:flex; align-items:center; gap:0.5rem; font-size:0.9rem; cursor:pointer;">
                        <input type="checkbox" name="amenities[]" value="Kitchen Access"> 🍳 Shared Kitchen
                    </label>
                    <label style="display:flex; align-items:center; gap:0.5rem; font-size:0.9rem; cursor:pointer;">
                        <input type="checkbox" name="amenities[]" value="Study Desk"> 📚 Personal Study Desk
                    </label>
                    <label style="display:flex; align-items:center; gap:0.5rem; font-size:0.9rem; cursor:pointer;">
                        <input type="checkbox" name="amenities[]" value="Laundry Area"> 🧺 Laundry Facilities
                    </label>
                </div>
            </div>

            <button type="submit" class="btn btn-primary" style="margin-top: 1rem; width: 100%;">
                Publish Boarding Listing
            </button>
        </form>
    </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
