<?php
$pageTitle = 'Boarding House Details - ZAMSTAY';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';

$houseId = (int)($_GET['id'] ?? 0);
$db = getDBConnection();

// Fetch House Details + Owner Info
$stmt = $db->prepare("
    SELECT h.*, u.full_name as owner_name, u.email as owner_email, u.phone as owner_phone, u.is_verified as owner_verified
    FROM boarding_houses h
    JOIN users u ON h.owner_id = u.id
    WHERE h.id = :id
    LIMIT 1
");
$stmt->execute([':id' => $houseId]);
$house = $stmt->fetch();

if (!$house) {
    echo "<main class='main-content'><div class='alert alert-error'>Boarding house listing not found. <a href='houses.php'>Return to search catalog</a>.</div></main>";
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

$imageStmt = $db->prepare('SELECT image_url FROM house_images WHERE house_id = :house_id ORDER BY is_primary DESC, id ASC');
$imageStmt->execute([':house_id' => $houseId]);
$houseImages = $imageStmt->fetchAll();

// Increment views count
$db->prepare("UPDATE boarding_houses SET views_count = views_count + 1 WHERE id = :id")->execute([':id' => $houseId]);

// Fetch Reviews for this House
$revStmt = $db->prepare("
    SELECT r.*, u.full_name as student_name, u.is_verified as student_verified
    FROM reviews r
    JOIN users u ON r.student_id = u.id
    WHERE r.house_id = :hid AND r.status = 'published'
    ORDER BY r.created_at DESC
");
$revStmt->execute([':hid' => $houseId]);
$reviews = $revStmt->fetchAll();

// Calculate Average Rating
$avgRating = 0;
if (count($reviews) > 0) {
    $sum = array_sum(array_column($reviews, 'rating'));
    $avgRating = round($sum / count($reviews), 1);
}

// Handle Form Submissions (Booking Request, Review Submission, Report Listing)
$actionMsg = null;
$actionError = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_SESSION['user'])) {
        $actionError = 'Please log in to perform this action.';
    } else {
        $actionType = $_POST['action_type'] ?? '';
        $userId = $_SESSION['user']['id'];

        if ($actionType === 'request_booking') {
            $roomType = trim($_POST['room_type'] ?? 'Single Room');
            $moveInDate = trim($_POST['move_in_date'] ?? date('Y-m-d'));
            $notes = trim($_POST['notes'] ?? '');

            $bookStmt = $db->prepare("INSERT INTO bookings (house_id, student_id, room_type, move_in_date, status, notes) VALUES (:hid, :sid, :room, :mdate, 'pending', :notes)");
            $bookStmt->execute([
                ':hid' => $houseId,
                ':sid' => $userId,
                ':room' => $roomType,
                ':mdate' => $moveInDate,
                ':notes' => $notes
            ]);
            $actionMsg = 'Your booking request has been sent to the property owner! Check your dashboard for status updates.';
        } elseif ($actionType === 'submit_review') {
            $rating = (int)($_POST['rating'] ?? 5);
            $comment = trim($_POST['comment'] ?? '');

            if ($rating >= 1 && $rating <= 5 && !empty($comment)) {
                $revIns = $db->prepare("INSERT INTO reviews (house_id, student_id, rating, comment, status) VALUES (:hid, :sid, :rating, :comment, 'published')");
                $revIns->execute([
                    ':hid' => $houseId,
                    ':sid' => $userId,
                    ':rating' => $rating,
                    ':comment' => $comment
                ]);
                $actionMsg = 'Thank you! Your review has been published.';
                // Refresh reviews
                $revStmt->execute([':hid' => $houseId]);
                $reviews = $revStmt->fetchAll();
            } else {
                $actionError = 'Please provide a valid rating (1-5) and review comment.';
            }
        } elseif ($actionType === 'submit_report') {
            $reason = trim($_POST['reason'] ?? 'Listing Concern');
            $details = trim($_POST['details'] ?? '');

            $repIns = $db->prepare("INSERT INTO reports (reporter_id, target_type, target_id, reason, details, status) VALUES (:uid, 'house', :hid, :reason, :details, 'pending')");
            $repIns->execute([
                ':uid' => $userId,
                ':hid' => $houseId,
                ':reason' => $reason,
                ':details' => $details
            ]);
            $actionMsg = 'Report submitted. Our administrative team will review this listing.';
        }
    }
}
?>

<main class="main-content">
    <?php if ($actionMsg): ?>
        <div class="alert alert-success">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"></polyline></svg>
            <?= htmlspecialchars($actionMsg) ?>
        </div>
    <?php endif; ?>

    <?php if ($actionError): ?>
        <div class="alert alert-error">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line></svg>
            <?= htmlspecialchars($actionError) ?>
        </div>
    <?php endif; ?>

    <!-- Breadcrumb -->
    <div style="margin-bottom: 1.5rem; font-size: 0.88rem; color: var(--text-muted);">
        <a href="index.php">Home</a> &gt; <a href="houses.php">Boarding Houses</a> &gt; <span style="color: var(--text-primary);"><?= htmlspecialchars($house['title']) ?></span>
    </div>

    <!-- Main Detail Grid -->
    <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 2rem; margin-bottom: 3rem;">
        
        <!-- Left Side: Main Showcase & Specs -->
        <div>
            <!-- Main Hero Image Box -->
            <div style="position: relative; height: 380px; width: 100%; border-radius: var(--radius-lg); overflow: hidden; background: linear-gradient(135deg, #1f293d 0%, #0f172a 100%); display: flex; align-items: center; justify-content: center; border: 1px solid var(--border-glass); margin-bottom: 1.5rem;">
                <?php if (!empty($houseImages) && $houseImages[0]['image_url'] !== 'assets/img/house_placeholder.jpg'): ?>
                    <img src="<?= htmlspecialchars($houseImages[0]['image_url']) ?>" alt="<?= htmlspecialchars($house['title']) ?>" style="width: 100%; height: 100%; object-fit: cover;">
                <?php else: ?>
                    <svg width="90" height="90" viewBox="0 0 24 24" fill="none" stroke="rgba(16, 185, 129, 0.5)" stroke-width="1.5"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path><polyline points="9 22 9 12 15 12 15 22"></polyline></svg>
                <?php endif; ?>

                <div style="position: absolute; top: 1rem; left: 1rem; display: flex; gap: 0.5rem;">
                    <span class="status-badge badge-approved">✓ Verified Listing</span>
                    <span class="role-tag role-student"><?= htmlspecialchars($house['gender_preference']) ?></span>
                </div>

                <div style="position: absolute; bottom: 1rem; right: 1rem; background: rgba(0,0,0,0.7); backdrop-filter: blur(8px); padding: 0.4rem 0.8rem; border-radius: var(--radius-sm); font-size: 0.8rem; color: var(--text-secondary);">
                    👁 <?= number_format($house['views_count']) ?> views
                </div>
            </div>

            <!-- Title & University Header -->
            <div style="margin-bottom: 1.5rem;">
                <div style="font-weight: 700; color: var(--accent-amber); font-size: 0.9rem; margin-bottom: 0.25rem;">
                    🎓 <?= htmlspecialchars($house['university']) ?> (<?= htmlspecialchars($house['distance_to_campus']) ?>)
                </div>
                <h1 style="font-size: 2.2rem; font-weight: 800; line-height: 1.2; margin-bottom: 0.5rem;">
                    <?= htmlspecialchars($house['title']) ?>
                </h1>
                <p style="color: var(--text-secondary); font-size: 0.95rem;">📍 <?= htmlspecialchars($house['location_address']) ?></p>
            </div>

            <!-- Description -->
            <div class="card" style="padding: 1.5rem; margin-bottom: 2rem;">
                <h3 style="font-size: 1.1rem; font-weight: 700; margin-bottom: 0.75rem;">About this Boarding Accommodation</h3>
                <p style="color: var(--text-secondary); line-height: 1.7; font-size: 0.95rem; white-space: pre-line;">
                    <?= htmlspecialchars($house['description']) ?>
                </p>
            </div>

            <!-- Amenities & Features Grid -->
            <div class="card" style="padding: 1.5rem; margin-bottom: 2rem;">
                <h3 style="font-size: 1.1rem; font-weight: 700; margin-bottom: 1rem;">Amenities & Student Utilities</h3>
                <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 1rem;">
                    <?php 
                    $amenities = array_map('trim', explode(',', $house['amenities'] ?? ''));
                    foreach ($amenities as $item):
                        if (!empty($item)):
                    ?>
                        <div style="display: flex; align-items: center; gap: 0.6rem; background: var(--bg-input); padding: 0.6rem 0.85rem; border-radius: var(--radius-md); font-size: 0.9rem;">
                            <span style="color: var(--accent-emerald); font-weight: 700;">✓</span>
                            <span><?= htmlspecialchars($item) ?></span>
                        </div>
                    <?php 
                        endif;
                    endforeach; 
                    ?>
                </div>
            </div>

            <!-- Student Reviews Section -->
            <div class="card" style="padding: 1.5rem;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem;">
                    <div>
                        <h3 style="font-size: 1.2rem; font-weight: 700;">Student Reviews & Ratings</h3>
                        <div style="display: flex; align-items: center; gap: 0.5rem; margin-top: 0.25rem;">
                            <span style="font-size: 1.4rem; font-weight: 800; color: var(--accent-amber);">★ <?= $avgRating ?></span>
                            <span style="color: var(--text-muted); font-size: 0.85rem;">(<?= count($reviews) ?> student reviews)</span>
                        </div>
                    </div>

                    <?php if (isset($_SESSION['user']) && $_SESSION['user']['role'] === 'student'): ?>
                        <button type="button" class="btn btn-secondary btn-sm" data-modal-target="reviewModal">Write a Review</button>
                    <?php endif; ?>
                </div>

                <?php if (empty($reviews)): ?>
                    <p style="color: var(--text-muted); font-size: 0.9rem;">No reviews yet for this boarding house. Be the first student to leave a review!</p>
                <?php else: ?>
                    <div style="display: flex; flex-direction: column; gap: 1rem;">
                        <?php foreach ($reviews as $rev): ?>
                            <div style="background: var(--bg-input); padding: 1rem; border-radius: var(--radius-md); border: 1px solid var(--border-color);">
                                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem;">
                                    <div style="font-weight: 700; font-size: 0.95rem;">
                                        <?= htmlspecialchars($rev['student_name']) ?>
                                        <span style="color: var(--accent-amber); margin-left: 0.5rem;">★ <?= $rev['rating'] ?>/5</span>
                                    </div>
                                    <span style="font-size: 0.75rem; color: var(--text-muted);"><?= date('M d, Y', strtotime($rev['created_at'])) ?></span>
                                </div>
                                <p style="color: var(--text-secondary); font-size: 0.9rem;"><?= htmlspecialchars($rev['comment']) ?></p>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Right Side Sidebar: Price Card & Booking Actions -->
        <aside>
            <div class="card" style="padding: 1.75rem; position: sticky; top: 90px; border-color: var(--accent-emerald-glow);">
                <div style="margin-bottom: 1.5rem; text-align: center; border-bottom: 1px solid var(--border-color); padding-bottom: 1.25rem;">
                    <div style="font-size: 0.85rem; color: var(--text-secondary); text-transform: uppercase; font-weight: 600;">Monthly Rent</div>
                    <div style="font-size: 2.4rem; font-weight: 800; color: var(--accent-emerald);">
                        K<?= number_format($house['price_per_month']) ?>
                    </div>
                    <div style="font-size: 0.85rem; color: var(--text-muted); margin-top: 0.25rem;">
                        Security Deposit: <strong>K<?= number_format($house['deposit_amount']) ?></strong>
                    </div>
                </div>

                <div style="display: flex; flex-direction: column; gap: 0.75rem; margin-bottom: 1.5rem; font-size: 0.88rem;">
                    <div style="display: flex; justify-content: space-between;">
                        <span style="color: var(--text-secondary);">Room Types:</span>
                        <span style="font-weight: 600;"><?= htmlspecialchars($house['room_types']) ?></span>
                    </div>
                    <div style="display: flex; justify-content: space-between;">
                        <span style="color: var(--text-secondary);">Campus Walk:</span>
                        <span style="font-weight: 600;"><?= htmlspecialchars($house['distance_to_campus']) ?></span>
                    </div>
                    <div style="display: flex; justify-content: space-between;">
                        <span style="color: var(--text-secondary);">Gender:</span>
                        <span style="font-weight: 600; color: var(--accent-amber);"><?= htmlspecialchars($house['gender_preference']) ?></span>
                    </div>
                </div>

                <!-- Landlord Info Box -->
                <div style="background: var(--bg-input); padding: 1rem; border-radius: var(--radius-md); margin-bottom: 1.5rem; border: 1px solid var(--border-color);">
                    <div style="font-size: 0.75rem; color: var(--text-muted); text-transform: uppercase; font-weight: 700; margin-bottom: 0.35rem;">Property Owner</div>
                    <div style="font-weight: 700; font-size: 0.95rem; margin-bottom: 0.2rem;">
                        <?= htmlspecialchars($house['owner_name']) ?>
                        <?php if ($house['owner_verified']): ?>
                            <span style="color: var(--accent-emerald); font-size: 0.85rem;" title="Verified Landlord">✓ Verified</span>
                        <?php endif; ?>
                    </div>
                    <div style="font-size: 0.85rem; color: var(--text-secondary);">📞 <?= htmlspecialchars($house['owner_phone']) ?></div>
                </div>

                <!-- CTA Actions -->
                <?php if (isset($_SESSION['user'])): ?>
                    <?php if ($_SESSION['user']['role'] === 'student'): ?>
                        <button type="button" class="btn btn-primary" style="width: 100%; margin-bottom: 0.75rem;" data-modal-target="bookingModal">
                            Request Booking Now
                        </button>
                    <?php else: ?>
                        <button type="button" class="btn btn-secondary" style="width: 100%; margin-bottom: 0.75rem;" disabled>
                            Logged in as <?= ucfirst($_SESSION['user']['role']) ?>
                        </button>
                    <?php endif; ?>
                <?php else: ?>
                    <a href="login.php" class="btn btn-primary" style="width: 100%; margin-bottom: 0.75rem;">
                        Sign In to Request Booking
                    </a>
                <?php endif; ?>

                <button type="button" class="btn btn-danger btn-sm" style="width: 100%;" data-modal-target="reportModal">
                    🚩 Report Listing
                </button>
            </div>
        </aside>
    </div>
</main>

<!-- BOOKING REQUEST MODAL -->
<div class="modal-overlay" id="bookingModal">
    <div class="modal-card">
        <div class="modal-header">
            <h3 style="font-size: 1.1rem; font-weight: 700;">Request Booking</h3>
            <button class="close-btn" data-modal-close>&times;</button>
        </div>
        <div class="modal-body">
            <form action="house_details.php?id=<?= $houseId ?>" method="POST" style="display: flex; flex-direction: column; gap: 1.25rem;">
                <input type="hidden" name="action_type" value="request_booking">
                
                <div class="form-group">
                    <label for="room_type" class="form-label">Preferred Room Type</label>
                    <select id="room_type" name="room_type" class="form-select" required>
                        <?php 
                        $types = array_map('trim', explode(',', $house['room_types']));
                        foreach ($types as $t):
                        ?>
                            <option value="<?= htmlspecialchars($t) ?>"><?= htmlspecialchars($t) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="move_in_date" class="form-label">Expected Move-in Date</label>
                    <input type="date" id="move_in_date" name="move_in_date" class="form-input" value="<?= date('Y-m-d', strtotime('+7 days')) ?>" required>
                </div>

                <div class="form-group">
                    <label for="notes" class="form-label">Message / Special Request to Owner</label>
                    <textarea id="notes" name="notes" class="form-textarea" rows="3" placeholder="e.g. Inquiring if ground floor or quiet study desk room is available..."></textarea>
                </div>

                <button type="submit" class="btn btn-primary" style="width: 100%;">Submit Booking Request</button>
            </form>
        </div>
    </div>
</div>

<!-- REVIEW MODAL -->
<div class="modal-overlay" id="reviewModal">
    <div class="modal-card">
        <div class="modal-header">
            <h3 style="font-size: 1.1rem; font-weight: 700;">Write a Review</h3>
            <button class="close-btn" data-modal-close>&times;</button>
        </div>
        <div class="modal-body">
            <form action="house_details.php?id=<?= $houseId ?>" method="POST" style="display: flex; flex-direction: column; gap: 1.25rem;">
                <input type="hidden" name="action_type" value="submit_review">
                
                <div class="form-group">
                    <label class="form-label">Rating (1 to 5 Stars)</label>
                    <select name="rating" class="form-select" required>
                        <option value="5">★★★★★ 5 Stars - Excellent Boarding House</option>
                        <option value="4">★★★★☆ 4 Stars - Very Good</option>
                        <option value="3">★★★☆☆ 3 Stars - Average</option>
                        <option value="2">★★☆☆☆ 2 Stars - Below Expectations</option>
                        <option value="1">★☆☆☆☆ 1 Star - Poor Condition</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="comment" class="form-label">Your Honest Review</label>
                    <textarea id="comment" name="comment" class="form-textarea" rows="4" placeholder="Mention solar power reliability, water access, security, landlord responsiveness..." required></textarea>
                </div>

                <button type="submit" class="btn btn-primary" style="width: 100%;">Publish Review</button>
            </form>
        </div>
    </div>
</div>

<!-- REPORT MODAL -->
<div class="modal-overlay" id="reportModal">
    <div class="modal-card">
        <div class="modal-header">
            <h3 style="font-size: 1.1rem; font-weight: 700; color: #f43f5e;">Report Listing</h3>
            <button class="close-btn" data-modal-close>&times;</button>
        </div>
        <div class="modal-body">
            <form action="house_details.php?id=<?= $houseId ?>" method="POST" style="display: flex; flex-direction: column; gap: 1.25rem;">
                <input type="hidden" name="action_type" value="submit_report">
                
                <div class="form-group">
                    <label for="reason" class="form-label">Reason for Reporting</label>
                    <select id="reason" name="reason" class="form-select" required>
                        <option value="Inaccurate Price or Photos">Inaccurate Price or Photos</option>
                        <option value="Unverified / Fraudulent Landlord">Unverified / Fraudulent Landlord</option>
                        <option value="Unsafe Conditions / Water Issues">Unsafe Conditions / Water Issues</option>
                        <option value="Other Policy Violation">Other Policy Violation</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="details" class="form-label">Additional Report Details</label>
                    <textarea id="details" name="details" class="form-textarea" rows="3" placeholder="Provide details to assist administrative inspection..." required></textarea>
                </div>

                <button type="submit" class="btn btn-danger" style="width: 100%;">Submit Report to Admin</button>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
