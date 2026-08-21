<?php
$pageTitle = 'Explore Boarding Houses - ZAMSTAY';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';

// Get query filters
$uniFilter = trim($_GET['university'] ?? '');
$maxPrice = trim($_GET['max_price'] ?? '');
$genderFilter = trim($_GET['gender'] ?? '');
$searchKeyword = trim($_GET['q'] ?? '');

$db = getDBConnection();
$sql = "
    SELECT h.*, u.full_name as owner_name, u.is_verified as owner_verified
    FROM boarding_houses h
    JOIN users u ON h.owner_id = u.id
    WHERE h.status = 'approved'
";
$params = [];

if (!empty($uniFilter)) {
    $sql .= " AND h.university LIKE :uni";
    $params[':uni'] = '%' . $uniFilter . '%';
}

if (!empty($maxPrice)) {
    $sql .= " AND h.price_per_month <= :max_price";
    $params[':max_price'] = (float)$maxPrice;
}

if (!empty($genderFilter)) {
    $sql .= " AND h.gender_preference = :gender";
    $params[':gender'] = $genderFilter;
}

if (!empty($searchKeyword)) {
    $sql .= " AND (h.title LIKE :q OR h.location_address LIKE :q OR h.amenities LIKE :q)";
    $params[':q'] = '%' . $searchKeyword . '%';
}

$sql .= " ORDER BY h.is_featured DESC, h.created_at DESC";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$houses = $stmt->fetchAll();
?>

<main class="main-content">
    <div style="margin-bottom: 2rem;">
        <h1 style="font-size: 2rem; font-weight: 800; margin-bottom: 0.5rem;">Student Boarding Houses</h1>
        <p style="color: var(--text-secondary);">Browse verified student accommodation across Zambia</p>
    </div>

    <!-- Filter Sidebar & Catalog Layout -->
    <div style="display: grid; grid-template-columns: 280px 1fr; gap: 2rem;">
        
        <!-- Filter Panel -->
        <aside class="card" style="padding: 1.5rem; height: fit-content;">
            <div style="font-weight: 700; font-size: 1.1rem; margin-bottom: 1.25rem; display: flex; align-items: center; gap: 0.5rem;">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"></polygon></svg>
                Filter Accommodation
            </div>

            <form action="houses.php" method="GET" style="display: flex; flex-direction: column; gap: 1.25rem;">
                <div class="form-group">
                    <label for="q" class="form-label">Search Keyword</label>
                    <input type="text" id="q" name="q" class="form-input" placeholder="e.g. Kalingalinga, Solar, WiFi" value="<?= htmlspecialchars($searchKeyword) ?>">
                </div>

                <div class="form-group">
                    <label for="liveSearchInput" class="form-label">Instant Live Filter</label>
                    <input type="text" id="liveSearchInput" class="form-input" placeholder="Type to filter view...">
                </div>

                <div class="form-group">
                    <label for="university" class="form-label">University</label>
                    <select id="university" name="university" class="form-select">
                        <option value="">All Universities</option>
                        <option value="UNZA" <?= $uniFilter === 'UNZA' ? 'selected' : '' ?>>UNZA (Lusaka)</option>
                        <option value="CBU" <?= $uniFilter === 'CBU' ? 'selected' : '' ?>>Copperbelt University (CBU)</option>
                        <option value="Mulungushi" <?= $uniFilter === 'Mulungushi' ? 'selected' : '' ?>>Mulungushi University</option>
                        <option value="LMMU" <?= $uniFilter === 'LMMU' ? 'selected' : '' ?>>Levy Mwanawasa (LMMU)</option>
                        <option value="Apex" <?= $uniFilter === 'Apex' ? 'selected' : '' ?>>Lusaka Apex Medical</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="max_price" class="form-label">Maximum Monthly Budget</label>
                    <select id="max_price" name="max_price" class="form-select">
                        <option value="">Any Budget</option>
                        <option value="1500" <?= $maxPrice === '1500' ? 'selected' : '' ?>>Max K1,500 / month</option>
                        <option value="2000" <?= $maxPrice === '2000' ? 'selected' : '' ?>>Max K2,000 / month</option>
                        <option value="2500" <?= $maxPrice === '2500' ? 'selected' : '' ?>>Max K2,500 / month</option>
                        <option value="3500" <?= $maxPrice === '3500' ? 'selected' : '' ?>>Max K3,500 / month</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="gender" class="form-label">Gender Preference</label>
                    <select id="gender" name="gender" class="form-select">
                        <option value="">All Options</option>
                        <option value="Co-ed" <?= $genderFilter === 'Co-ed' ? 'selected' : '' ?>>Co-ed Hostels</option>
                        <option value="Female Only" <?= $genderFilter === 'Female Only' ? 'selected' : '' ?>>Female Only</option>
                        <option value="Male Only" <?= $genderFilter === 'Male Only' ? 'selected' : '' ?>>Male Only</option>
                    </select>
                </div>

                <button type="submit" class="btn btn-primary" style="width: 100%;">Apply Filters</button>
                <a href="houses.php" class="btn btn-secondary btn-sm" style="text-align: center;">Reset Filters</a>
            </form>
        </aside>

        <!-- Houses Grid View -->
        <div>
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.25rem;">
                <div style="font-size: 0.95rem; color: var(--text-secondary);">
                    Showing <strong style="color: var(--text-primary);"><?= count($houses) ?></strong> available boarding houses
                </div>
            </div>

            <?php if (empty($houses)): ?>
                <div class="card" style="padding: 3rem; text-align: center;">
                    <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="var(--text-muted)" stroke-width="1.5" style="margin-bottom: 1rem;"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                    <h3 style="font-size: 1.2rem; margin-bottom: 0.5rem;">No Boarding Houses Found</h3>
                    <p style="color: var(--text-secondary); font-size: 0.9rem; margin-bottom: 1.5rem;">Try adjusting your university filter or price budget range.</p>
                    <a href="houses.php" class="btn btn-primary btn-sm">Clear All Search Filters</a>
                </div>
            <?php else: ?>
                <div class="grid">
                    <?php foreach ($houses as $house): ?>
                        <div class="card house-card-item">
                            <div class="card-img-wrapper">
                                <div style="width:100%; height:100%; background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%); display:flex; align-items:center; justify-content:center; position:relative;">
                                    <svg width="50" height="50" viewBox="0 0 24 24" fill="none" stroke="rgba(16, 185, 129, 0.4)" stroke-width="1.5">
                                        <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
                                    </svg>
                                    <span style="position:absolute; top:0.75rem; left:0.75rem; background:rgba(0,0,0,0.6); font-size:0.75rem; padding:0.2rem 0.5rem; border-radius:4px; border:1px solid var(--border-glass);">
                                        🚶 <?= htmlspecialchars($house['distance_to_campus']) ?>
                                    </span>
                                </div>

                                <div class="card-price-tag">
                                    K<?= number_format($house['price_per_month']) ?> <span style="font-size:0.75rem; font-weight:400; color:var(--text-secondary);">/ mo</span>
                                </div>

                                <div class="card-badge">
                                    <?= htmlspecialchars($house['gender_preference']) ?>
                                </div>
                            </div>

                            <div class="card-body">
                                <div class="card-university">
                                    🎓 <?= htmlspecialchars($house['university']) ?>
                                </div>

                                <h3 class="card-title">
                                    <a href="house_details.php?id=<?= $house['id'] ?>"><?= htmlspecialchars($house['title']) ?></a>
                                </h3>

                                <p class="card-address">📍 <?= htmlspecialchars($house['location_address']) ?></p>

                                <div class="card-amenities">
                                    <?php 
                                    $amenitiesList = array_map('trim', explode(',', $house['amenities'] ?? ''));
                                    foreach (array_slice($amenitiesList, 0, 3) as $amenity): 
                                        if (!empty($amenity)):
                                    ?>
                                        <span class="tag">✓ <?= htmlspecialchars($amenity) ?></span>
                                    <?php 
                                        endif;
                                    endforeach; 
                                    ?>
                                </div>
                            </div>

                            <div class="card-footer">
                                <div style="font-size: 0.8rem; color: var(--text-secondary);">
                                    Landlord: <strong style="color: var(--text-primary);"><?= htmlspecialchars($house['owner_name']) ?></strong>
                                    <?php if ($house['owner_verified']): ?>
                                        <span style="color: var(--accent-emerald);" title="Verified Landlord">✓</span>
                                    <?php endif; ?>
                                </div>
                                <a href="house_details.php?id=<?= $house['id'] ?>" class="btn btn-primary btn-sm">Inspect House</a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
