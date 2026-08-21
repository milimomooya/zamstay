<?php
$pageTitle = 'ZAMSTAY | Safe & Verified Student Boarding Houses in Zambia';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';

// Fetch Featured Houses from DB
$db = getDBConnection();
$stmt = $db->query("
    SELECT h.*, u.full_name as owner_name, u.is_verified as owner_verified
    FROM boarding_houses h 
    JOIN users u ON h.owner_id = u.id 
    WHERE h.status = 'approved'
    ORDER BY h.is_featured DESC, h.created_at DESC 
    LIMIT 6
");
$featuredHouses = $stmt->fetchAll();
?>

<!-- Hero Section -->
<section class="hero" style="margin-top: 1rem;">
    <div style="max-width: 900px; margin: 0 auto; position: relative; z-index: 2;">
        <span class="role-tag role-student" style="font-size: 0.85rem; padding: 0.4rem 1rem; margin-bottom: 1.25rem; display: inline-block;">
            🇿🇲 Official Student Accommodation Finder
        </span>
        <h1 class="hero-title">Find Safe, Verified Boarding Houses in <span class="hero-highlight">Zambia</span></h1>
        <p class="hero-subtitle">
            Directly connect with trusted landlords near UNZA, CBU, Mulungushi, LMMU & Apex. Uninterrupted solar power, high security, and verified student ratings.
        </p>

        <!-- Quick Search Bar -->
        <form action="houses.php" method="GET" class="search-box">
            <div class="form-group">
                <label for="uni-select" class="form-label">University / Campus</label>
                <select id="uni-select" name="university" class="form-select">
                    <option value="">All Zambian Universities</option>
                    <option value="UNZA">UNZA - Great East & Ridgway</option>
                    <option value="CBU">Copperbelt University (CBU Kitwe)</option>
                    <option value="Mulungushi">Mulungushi University (Kabwe)</option>
                    <option value="LMMU">Levy Mwanawasa (LMMU)</option>
                    <option value="Apex">Lusaka Apex Medical</option>
                </select>
            </div>

            <div class="form-group">
                <label for="price-max" class="form-label">Max Price (ZMW / mo)</label>
                <select id="price-max" name="max_price" class="form-select">
                    <option value="">Any Price</option>
                    <option value="1500">Under K1,500</option>
                    <option value="2000">Under K2,000</option>
                    <option value="2500">Under K2,500</option>
                    <option value="3500">Under K3,500</option>
                </select>
            </div>

            <div class="form-group">
                <label for="gender-pref" class="form-label">Preference</label>
                <select id="gender-pref" name="gender" class="form-select">
                    <option value="">All Preferences</option>
                    <option value="Co-ed">Co-ed Hostels</option>
                    <option value="Female Only">Female Only</option>
                    <option value="Male Only">Male Only</option>
                </select>
            </div>

            <button type="submit" class="btn btn-primary" style="height: 48px; width: 100%;">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                Search
            </button>
        </form>
    </div>
</section>

<main class="main-content">
    <!-- Key Platform Metrics -->
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1.5rem; margin-bottom: 3.5rem;">
        <div class="card" style="padding: 1.5rem; text-align: center; border-color: var(--accent-emerald-glow);">
            <div style="font-size: 2.2rem; font-weight: 800; color: var(--accent-emerald);">100%</div>
            <div style="font-size: 0.9rem; color: var(--text-secondary);">Verified Landlords & Listings</div>
        </div>
        <div class="card" style="padding: 1.5rem; text-align: center; border-color: rgba(245, 158, 11, 0.2);">
            <div style="font-size: 2.2rem; font-weight: 800; color: var(--accent-amber);">2,400+</div>
            <div style="font-size: 0.9rem; color: var(--text-secondary);">Student Bedspaces Available</div>
        </div>
        <div class="card" style="padding: 1.5rem; text-align: center;">
            <div style="font-size: 2.2rem; font-weight: 800; color: #818cf8;">⚡ Solar Ready</div>
            <div style="font-size: 0.9rem; color: var(--text-secondary);">Backup Power Priority</div>
        </div>
        <div class="card" style="padding: 1.5rem; text-align: center;">
            <div style="font-size: 2.2rem; font-weight: 800; color: #38bdf8;">0% Commission</div>
            <div style="font-size: 0.9rem; color: var(--text-secondary);">Direct Landlord Contact</div>
        </div>
    </div>

    <!-- Featured Houses Section -->
    <div style="display: flex; justify-content: space-between; align-items: flex-end; margin-bottom: 1.5rem;">
        <div>
            <h2 style="font-size: 1.8rem; font-weight: 800;">Featured Boarding Houses</h2>
            <p style="color: var(--text-secondary); font-size: 0.95rem;">Top rated accommodation with verified safety & student amenities</p>
        </div>
        <a href="houses.php" class="btn btn-secondary btn-sm">Explore All Listings →</a>
    </div>

    <div class="grid" style="margin-bottom: 4rem;">
        <?php foreach ($featuredHouses as $house): ?>
            <div class="card house-card-item">
                <div class="card-img-wrapper">
                    <!-- SVG Visual Graphic Placeholder for HD Photo -->
                    <div style="width:100%; height:100%; background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%); display:flex; align-items:center; justify-content:center; position:relative;">
                        <svg width="60" height="60" viewBox="0 0 24 24" fill="none" stroke="rgba(16, 185, 129, 0.4)" stroke-width="1.5">
                            <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
                        </svg>
                        <span style="position:absolute; top:0.75rem; left:0.75rem; background:rgba(0,0,0,0.6); font-size:0.75rem; padding:0.2rem 0.5rem; border-radius:4px; border:1px solid var(--border-glass);">
                            <?= htmlspecialchars($house['distance_to_campus']) ?>
                        </span>
                    </div>

                    <div class="card-price-tag">
                        K<?= number_format($house['price_per_month']) ?> <span style="font-size:0.75rem; font-weight:400; color:var(--text-secondary);">/ mo</span>
                    </div>

                    <?php if ($house['is_featured']): ?>
                        <div class="card-badge">★ Featured</div>
                    <?php endif; ?>
                </div>

                <div class="card-body">
                    <div class="card-university">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><path d="M12 2a14.5 14.5 0 0 0 0 20 14.5 14.5 0 0 0 0-20"></path></svg>
                        <?= htmlspecialchars($house['university']) ?>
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
                        Owner: <strong style="color: var(--text-primary);"><?= htmlspecialchars($house['owner_name']) ?></strong>
                        <?php if ($house['owner_verified']): ?>
                            <span style="color: var(--accent-emerald);" title="Verified Landlord">✓</span>
                        <?php endif; ?>
                    </div>
                    <a href="house_details.php?id=<?= $house['id'] ?>" class="btn btn-primary btn-sm">View Details</a>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <!-- How It Works Section -->
    <div style="background: var(--bg-card); border: 1px solid var(--border-color); border-radius: var(--radius-lg); padding: 3rem 2rem; margin-bottom: 4rem;">
        <div style="text-align: center; max-width: 600px; margin: 0 auto 2.5rem;">
            <h2 style="font-size: 1.8rem; font-weight: 800; margin-bottom: 0.5rem;">How ZAMSTAY Works</h2>
            <p style="color: var(--text-secondary);">Seamlessly connecting students with safe housing in 3 simple steps</p>
        </div>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 2rem;">
            <div style="text-align: center;">
                <div style="width: 56px; height: 56px; background: rgba(16, 185, 129, 0.15); border: 1px solid var(--accent-emerald); color: var(--accent-emerald); border-radius: var(--radius-full); display: flex; align-items: center; justify-content: center; font-size: 1.4rem; font-weight: 800; margin: 0 auto 1rem;">1</div>
                <h3 style="font-size: 1.1rem; margin-bottom: 0.5rem;">Search Near Your Campus</h3>
                <p style="font-size: 0.88rem; color: var(--text-secondary);">Filter listings by your specific university, price range, solar backup status, and room type.</p>
            </div>
            <div style="text-align: center;">
                <div style="width: 56px; height: 56px; background: rgba(245, 158, 11, 0.15); border: 1px solid var(--accent-amber); color: var(--accent-amber); border-radius: var(--radius-full); display: flex; align-items: center; justify-content: center; font-size: 1.4rem; font-weight: 800; margin: 0 auto 1rem;">2</div>
                <h3 style="font-size: 1.1rem; margin-bottom: 0.5rem;">Request Booking Directly</h3>
                <p style="font-size: 0.88rem; color: var(--text-secondary);">Select your move-in date and room type to send an official booking request straight to the landlord.</p>
            </div>
            <div style="text-align: center;">
                <div style="width: 56px; height: 56px; background: rgba(99, 102, 241, 0.15); border: 1px solid #818cf8; color: #818cf8; border-radius: var(--radius-full); display: flex; align-items: center; justify-content: center; font-size: 1.4rem; font-weight: 800; margin: 0 auto 1rem;">3</div>
                <h3 style="font-size: 1.1rem; margin-bottom: 0.5rem;">Move-In & Rate Stay</h3>
                <p style="font-size: 0.88rem; color: var(--text-secondary);">Enjoy verified safe accommodation and share your experience with fellow students via reviews.</p>
            </div>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
