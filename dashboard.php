<?php
$pageTitle = 'Dashboard - ZAMSTAY';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';

if (!isset($_SESSION['user'])) {
    $_SESSION['error'] = 'Please log in to access your dashboard.';
    header('Location: login.php');
    exit;
}

$user = $_SESSION['user'];
$role = $user['role'];
$db = getDBConnection();

$msg = $_SESSION['success'] ?? null;
$err = $_SESSION['error'] ?? null;
unset($_SESSION['success'], $_SESSION['error']);

// Handle Admin & Owner Actions (Accept/Reject Bookings, Approve/Reject Houses, Approve Identity Verifications, Resolve Reports)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'update_booking_status') {
        $bookingId = (int)($_POST['booking_id'] ?? 0);
        $status = $_POST['status'] ?? 'pending'; // accepted / rejected
        $stmt = $db->prepare("UPDATE bookings SET status = :status WHERE id = :id");
        $stmt->execute([':status' => $status, ':id' => $bookingId]);
        $msg = 'Booking request status updated to ' . ucfirst($status) . '.';
    } elseif ($action === 'update_house_status' && $role === 'admin') {
        $houseId = (int)($_POST['house_id'] ?? 0);
        $status = $_POST['status'] ?? 'approved';
        $stmt = $db->prepare("UPDATE boarding_houses SET status = :status WHERE id = :id");
        $stmt->execute([':status' => $status, ':id' => $houseId]);
        $msg = 'Listing status updated to ' . ucfirst($status) . '.';
    } elseif ($action === 'verify_user' && $role === 'admin') {
        $reqId = (int)($_POST['request_id'] ?? 0);
        $targetUserId = (int)($_POST['user_id'] ?? 0);
        $status = $_POST['status'] ?? 'approved';
        
        $db->prepare("UPDATE verification_requests SET status = :status WHERE id = :id")->execute([':status' => $status, ':id' => $reqId]);
        if ($status === 'approved') {
            $db->prepare("UPDATE users SET is_verified = 1 WHERE id = :uid")->execute([':uid' => $targetUserId]);
        }
        $msg = 'User identity verification request updated.';
    } elseif ($action === 'submit_student_verification' && $role === 'student') {
        $docType = trim($_POST['document_type'] ?? 'Student ID');
        $db->prepare("INSERT INTO verification_requests (user_id, document_type, document_url, status) VALUES (:uid, :doc, 'uploads/docs/student_id.pdf', 'pending')")
           ->execute([':uid' => $user['id'], ':doc' => $docType]);
        $msg = 'Identity verification request submitted to ZAMSTAY Admin team!';
    } elseif ($action === 'resolve_report' && $role === 'admin') {
        $repId = (int)($_POST['report_id'] ?? 0);
        $db->prepare("UPDATE reports SET status = 'resolved' WHERE id = :id")->execute([':id' => $repId]);
        $msg = 'Report marked as resolved.';
    }
}

?>

<main class="main-content <?= $role === 'admin' ? 'admin-page' : '' ?>">
    <?php if ($msg): ?>
        <div class="alert alert-success">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"></polyline></svg>
            <?= htmlspecialchars($msg) ?>
        </div>
    <?php endif; ?>

    <?php if ($err): ?>
        <div class="alert alert-error">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line></svg>
            <?= htmlspecialchars($err) ?>
        </div>
    <?php endif; ?>

    <!-- User Greeting Banner -->
    <div class="card" style="padding: 1.75rem; margin-bottom: 2rem; border-color: var(--accent-emerald-glow); display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
        <div>
            <div style="display: flex; align-items: center; gap: 0.75rem; margin-bottom: 0.25rem;">
                <?php if (!empty($user['avatar'])): ?><img src="<?= htmlspecialchars($user['avatar']) ?>" alt="Profile photo" style="width: 48px; height: 48px; border-radius: 50%; object-fit: cover;"><?php endif; ?>
                <h1 style="font-size: 1.8rem; font-weight: 800;">Welcome, <?= htmlspecialchars($user['full_name']) ?></h1>
                <span class="role-tag role-<?= htmlspecialchars($role) ?>"><?= strtoupper(htmlspecialchars($role)) ?></span>
                <?php if ($user['is_verified']): ?>
                    <span class="status-badge badge-approved">✓ Verified</span>
                <?php endif; ?>
            </div>
            <p style="color: var(--text-secondary); font-size: 0.9rem;">
                <?= htmlspecialchars($user['email']) ?> • <?= htmlspecialchars($user['university'] ?? 'Zambia') ?>
            </p>
        </div>

        <?php if ($role === 'owner'): ?>
            <a href="add_house.php" class="btn btn-primary">+ Post New House Listing</a>
        <?php elseif ($role === 'student'): ?>
            <a href="houses.php" class="btn btn-primary">Find Accommodation</a>
        <?php endif; ?>
    </div>

    <!-- ROLE 1: STUDENT DASHBOARD VIEW -->
    <?php if ($role === 'student'): ?>
        <?php
        $myBookings = $db->prepare("
            SELECT b.*, h.title as house_title, h.university, h.location_address, h.price_per_month, u.full_name as owner_name, u.phone as owner_phone
            FROM bookings b
            JOIN boarding_houses h ON b.house_id = h.id
            JOIN users u ON h.owner_id = u.id
            WHERE b.student_id = :uid
            ORDER BY b.created_at DESC
        ");
        $myBookings->execute([':uid' => $user['id']]);
        $bookingsList = $myBookings->fetchAll();

        $myVerifications = $db->prepare("SELECT * FROM verification_requests WHERE user_id = :uid ORDER BY created_at DESC");
        $myVerifications->execute([':uid' => $user['id']]);
        $verifList = $myVerifications->fetchAll();
        ?>

        <h2 style="font-size: 1.4rem; font-weight: 800; margin-bottom: 1rem;">My Accommodation Bookings</h2>
        <?php if (empty($bookingsList)): ?>
            <div class="card" style="padding: 2.5rem; text-align: center; margin-bottom: 2.5rem;">
                <p style="color: var(--text-secondary); margin-bottom: 1rem;">You haven't requested any accommodation bookings yet.</p>
                <a href="houses.php" class="btn btn-primary btn-sm">Browse Available Boarding Houses</a>
            </div>
        <?php else: ?>
            <div class="table-container" style="margin-bottom: 2.5rem;">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Boarding House</th>
                            <th>Room Type</th>
                            <th>Move-In Date</th>
                            <th>Monthly Rent</th>
                            <th>Owner Contact</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($bookingsList as $b): ?>
                            <tr>
                                <td>
                                    <strong style="color: var(--text-primary);"><?= htmlspecialchars($b['house_title']) ?></strong>
                                    <div style="font-size: 0.8rem; color: var(--text-muted);"><?= htmlspecialchars($b['location_address']) ?></div>
                                </td>
                                <td><?= htmlspecialchars($b['room_type']) ?></td>
                                <td><?= date('M d, Y', strtotime($b['move_in_date'])) ?></td>
                                <td>K<?= number_format($b['price_per_month']) ?></td>
                                <td>
                                    <div><?= htmlspecialchars($b['owner_name']) ?></div>
                                    <div style="font-size:0.8rem; color:var(--accent-emerald);"><?= htmlspecialchars($b['owner_phone']) ?></div>
                                </td>
                                <td>
                                    <span class="status-badge badge-<?= htmlspecialchars($b['status']) ?>">
                                        <?= strtoupper(htmlspecialchars($b['status'])) ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

        <!-- Student Verification Panel -->
        <h2 style="font-size: 1.4rem; font-weight: 800; margin-bottom: 1rem;">Student Identity Verification Badge</h2>
        <div class="card" style="padding: 1.5rem;">
            <?php if ($user['is_verified']): ?>
                <div style="color: var(--accent-emerald); font-weight: 700;">✓ Your Student Identity is Verified by ZAMSTAY!</div>
            <?php else: ?>
                <p style="color: var(--text-secondary); font-size: 0.9rem; margin-bottom: 1rem;">
                    Submit your National Registration Card (NRC) or Student ID to get the trusted student verification checkmark on your booking requests.
                </p>
                <form action="dashboard.php" method="POST" style="display: flex; gap: 1rem; align-items: flex-end; max-width: 550px;">
                    <input type="hidden" name="action" value="submit_student_verification">
                    <div class="form-group" style="flex: 1;">
                        <label for="document_type" class="form-label">Document Type</label>
                        <select name="document_type" class="form-select" required>
                            <option value="Student ID Card">University Student ID Card</option>
                            <option value="National Registration Card (NRC)">National Registration Card (NRC)</option>
                            <option value="Acceptance Letter">University Acceptance Letter</option>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-primary btn-sm" style="height: 44px;">Request Verification</button>
                </form>
            <?php endif; ?>
        </div>

    <!-- ROLE 2: PROPERTY OWNER DASHBOARD VIEW -->
    <?php elseif ($role === 'owner'): ?>
        <?php
        // Owner listings
        $myHouses = $db->prepare("SELECT * FROM boarding_houses WHERE owner_id = :uid ORDER BY created_at DESC");
        $myHouses->execute([':uid' => $user['id']]);
        $houseList = $myHouses->fetchAll();

        // Incoming bookings
        $incBookings = $db->prepare("
            SELECT b.*, h.title as house_title, u.full_name as student_name, u.email as student_email, u.phone as student_phone, u.university as student_uni
            FROM bookings b
            JOIN boarding_houses h ON b.house_id = h.id
            JOIN users u ON b.student_id = u.id
            WHERE h.owner_id = :uid
            ORDER BY b.created_at DESC
        ");
        $incBookings->execute([':uid' => $user['id']]);
        $requests = $incBookings->fetchAll();
        ?>

        <!-- Performance Stats Bar -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1.5rem; margin-bottom: 2.5rem;">
            <div class="card" style="padding: 1.25rem; text-align: center;">
                <div style="font-size: 1.8rem; font-weight: 800; color: var(--accent-emerald);"><?= count($houseList) ?></div>
                <div style="font-size: 0.85rem; color: var(--text-secondary);">Total Listings</div>
            </div>
            <div class="card" style="padding: 1.25rem; text-align: center;">
                <div style="font-size: 1.8rem; font-weight: 800; color: var(--accent-amber);"><?= count($requests) ?></div>
                <div style="font-size: 0.85rem; color: var(--text-secondary);">Incoming Booking Requests</div>
            </div>
        </div>

        <h2 style="font-size: 1.4rem; font-weight: 800; margin-bottom: 1rem;">Incoming Student Booking Requests</h2>
        <?php if (empty($requests)): ?>
            <div class="card" style="padding: 2.5rem; text-align: center; margin-bottom: 2.5rem;">
                <p style="color: var(--text-secondary);">No student booking requests received yet.</p>
            </div>
        <?php else: ?>
            <div class="table-container" style="margin-bottom: 2.5rem;">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Student Applicant</th>
                            <th>Property Requested</th>
                            <th>Room Type</th>
                            <th>Move-In Date</th>
                            <th>Notes</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($requests as $r): ?>
                            <tr>
                                <td>
                                    <strong style="color: var(--text-primary);"><?= htmlspecialchars($r['student_name']) ?></strong>
                                    <div style="font-size: 0.8rem; color: var(--text-muted);"><?= htmlspecialchars($r['student_uni']) ?></div>
                                    <div style="font-size: 0.8rem; color: var(--accent-emerald);"><?= htmlspecialchars($r['student_phone']) ?></div>
                                </td>
                                <td><?= htmlspecialchars($r['house_title']) ?></td>
                                <td><?= htmlspecialchars($r['room_type']) ?></td>
                                <td><?= date('M d, Y', strtotime($r['move_in_date'])) ?></td>
                                <td><span style="font-size: 0.85rem; color: var(--text-secondary);"><?= htmlspecialchars($r['notes']) ?></span></td>
                                <td><span class="status-badge badge-<?= htmlspecialchars($r['status']) ?>"><?= strtoupper(htmlspecialchars($r['status'])) ?></span></td>
                                <td>
                                    <?php if ($r['status'] === 'pending'): ?>
                                        <div style="display: flex; gap: 0.4rem;">
                                            <form action="dashboard.php" method="POST">
                                                <input type="hidden" name="action" value="update_booking_status">
                                                <input type="hidden" name="booking_id" value="<?= $r['id'] ?>">
                                                <input type="hidden" name="status" value="accepted">
                                                <button type="submit" class="btn btn-primary btn-sm">Accept</button>
                                            </form>
                                            <form action="dashboard.php" method="POST">
                                                <input type="hidden" name="action" value="update_booking_status">
                                                <input type="hidden" name="booking_id" value="<?= $r['id'] ?>">
                                                <input type="hidden" name="status" value="rejected">
                                                <button type="submit" class="btn btn-danger btn-sm">Reject</button>
                                            </form>
                                        </div>
                                    <?php else: ?>
                                        <span style="font-size: 0.8rem; color: var(--text-muted);">Decided</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

        <h2 style="font-size: 1.4rem; font-weight: 800; margin-bottom: 1rem;">My Property Listings</h2>
        <div class="grid">
            <?php foreach ($houseList as $h): ?>
                <div class="card">
                    <div class="card-body">
                        <div style="display: flex; justify-content: space-between; align-items: flex-start;">
                            <span class="status-badge badge-<?= htmlspecialchars($h['status']) ?>"><?= strtoupper(htmlspecialchars($h['status'])) ?></span>
                            <span style="font-weight: 700; color: var(--accent-emerald);">K<?= number_format($h['price_per_month']) ?>/mo</span>
                        </div>
                        <h3 class="card-title" style="margin-top: 0.5rem;"><?= htmlspecialchars($h['title']) ?></h3>
                        <p class="card-address">📍 <?= htmlspecialchars($h['location_address']) ?></p>
                        <div style="font-size: 0.8rem; color: var(--text-muted);">🎓 <?= htmlspecialchars($h['university']) ?></div>
                    </div>
                    <div class="card-footer">
                        <a href="house_details.php?id=<?= $h['id'] ?>" class="btn btn-secondary btn-sm">View Listing Page</a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

    <!-- ROLE 3: ADMIN DASHBOARD VIEW -->
    <?php elseif ($role === 'admin'): ?>
        <?php
        $totUsers = $db->query("SELECT COUNT(*) FROM users")->fetchColumn();
        $totHouses = $db->query("SELECT COUNT(*) FROM boarding_houses")->fetchColumn();
        $pendingHousesStmt = $db->query("SELECT h.*, u.full_name as owner_name FROM boarding_houses h JOIN users u ON h.owner_id = u.id WHERE h.status = 'pending'");
        $pendingHouses = $pendingHousesStmt->fetchAll();

        $pendingVerifsStmt = $db->query("SELECT v.*, u.full_name, u.email, u.role FROM verification_requests v JOIN users u ON v.user_id = u.id WHERE v.status = 'pending'");
        $pendingVerifs = $pendingVerifsStmt->fetchAll();

        $reportsStmt = $db->query("SELECT r.*, u.full_name as reporter_name FROM reports r JOIN users u ON r.reporter_id = u.id ORDER BY r.created_at DESC");
        $reportsList = $reportsStmt->fetchAll();
        ?>

        <section class="admin-hero">
            <div>
                <span class="admin-eyebrow">ZAMSTAY ADMIN CONSOLE</span>
                <h2>Operations overview</h2>
                <p>Review listings, verify identities, and keep the marketplace safe.</p>
            </div>
            <div class="admin-hero-actions">
                <a href="houses.php" class="btn btn-secondary btn-sm">View marketplace</a>
                <a href="logout.php" class="btn btn-danger btn-sm">Sign out</a>
            </div>
        </section>

        <!-- Admin Overview Metrics -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1.5rem; margin-bottom: 2.5rem;">
            <div class="card admin-stat" style="padding: 1.25rem; text-align: center;">
                <div style="font-size: 1.8rem; font-weight: 800; color: var(--accent-emerald);"><?= $totUsers ?></div>
                <div style="font-size: 0.85rem; color: var(--text-secondary);">Total Registered Users</div>
            </div>
            <div class="card admin-stat" style="padding: 1.25rem; text-align: center;">
                <div style="font-size: 1.8rem; font-weight: 800; color: #818cf8;"><?= $totHouses ?></div>
                <div style="font-size: 0.85rem; color: var(--text-secondary);">Boarding House Listings</div>
            </div>
            <div class="card admin-stat" style="padding: 1.25rem; text-align: center;">
                <div style="font-size: 1.8rem; font-weight: 800; color: var(--accent-amber);"><?= count($pendingHouses) ?></div>
                <div style="font-size: 0.85rem; color: var(--text-secondary);">Pending House Approvals</div>
            </div>
            <div class="card admin-stat" style="padding: 1.25rem; text-align: center;">
                <div style="font-size: 1.8rem; font-weight: 800; color: #f43f5e;"><?= count($pendingVerifs) ?></div>
                <div style="font-size: 0.85rem; color: var(--text-secondary);">Pending Verifications</div>
            </div>
        </div>

        <!-- Pending House Approvals Table -->
        <div class="admin-section-heading" id="listings"><div><span>MODERATION</span><h2>Boarding house approvals</h2></div><span class="admin-count"><?= count($pendingHouses) ?> pending</span></div>
        <?php if (empty($pendingHouses)): ?>
            <div class="card" style="padding: 1.5rem; text-align: center; margin-bottom: 2.5rem; color: var(--accent-emerald);">
                ✓ Moderation Queue Clean! All house listings are approved.
            </div>
        <?php else: ?>
            <div class="table-container" style="margin-bottom: 2.5rem;">
                <table class="table">
                    <thead>
                        <tr>
                            <th>House Title</th>
                            <th>University</th>
                            <th>Owner</th>
                            <th>Price / mo</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($pendingHouses as $ph): ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($ph['title']) ?></strong></td>
                                <td><?= htmlspecialchars($ph['university']) ?></td>
                                <td><?= htmlspecialchars($ph['owner_name']) ?></td>
                                <td>K<?= number_format($ph['price_per_month']) ?></td>
                                <td>
                                    <div style="display: flex; gap: 0.4rem;">
                                        <form action="dashboard.php" method="POST">
                                            <input type="hidden" name="action" value="update_house_status">
                                            <input type="hidden" name="house_id" value="<?= $ph['id'] ?>">
                                            <input type="hidden" name="status" value="approved">
                                            <button type="submit" class="btn btn-primary btn-sm">Approve</button>
                                        </form>
                                        <form action="dashboard.php" method="POST">
                                            <input type="hidden" name="action" value="update_house_status">
                                            <input type="hidden" name="house_id" value="<?= $ph['id'] ?>">
                                            <input type="hidden" name="status" value="rejected">
                                            <button type="submit" class="btn btn-danger btn-sm">Reject</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

        <!-- Identity Verification Requests Table -->
        <div class="admin-section-heading" id="verifications"><div><span>TRUST & SAFETY</span><h2>Identity verification</h2></div><span class="admin-count"><?= count($pendingVerifs) ?> pending</span></div>
        <?php if (empty($pendingVerifs)): ?>
            <div class="card" style="padding: 1.5rem; text-align: center; margin-bottom: 2.5rem; color: var(--text-secondary);">
                No pending identity verification requests.
            </div>
        <?php else: ?>
            <div class="table-container" style="margin-bottom: 2.5rem;">
                <table class="table">
                    <thead>
                        <tr>
                            <th>User Name</th>
                            <th>Role</th>
                            <th>Document Type</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($pendingVerifs as $pv): ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($pv['full_name']) ?></strong> (<?= htmlspecialchars($pv['email']) ?>)</td>
                                <td><span class="role-tag role-<?= htmlspecialchars($pv['role']) ?>"><?= strtoupper(htmlspecialchars($pv['role'])) ?></span></td>
                                <td><?= htmlspecialchars($pv['document_type']) ?></td>
                                <td>
                                    <div style="display: flex; gap: 0.4rem;">
                                        <a href="document.php?id=<?= $pv['id'] ?>" target="_blank" rel="noopener" class="btn btn-secondary btn-sm">View document</a>
                                        <form action="dashboard.php" method="POST">
                                            <input type="hidden" name="action" value="verify_user">
                                            <input type="hidden" name="request_id" value="<?= $pv['id'] ?>">
                                            <input type="hidden" name="user_id" value="<?= $pv['user_id'] ?>">
                                            <input type="hidden" name="status" value="approved">
                                            <button type="submit" class="btn btn-primary btn-sm">Approve Verification</button>
                                        </form>
                                        <form action="dashboard.php" method="POST">
                                            <input type="hidden" name="action" value="verify_user">
                                            <input type="hidden" name="request_id" value="<?= $pv['id'] ?>">
                                            <input type="hidden" name="user_id" value="<?= $pv['user_id'] ?>">
                                            <input type="hidden" name="status" value="rejected">
                                            <button type="submit" class="btn btn-danger btn-sm">Reject</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

        <!-- Flagged Safety Reports Queue -->
        <div class="admin-section-heading" id="reports"><div><span>MODERATION</span><h2>Flagged safety reports</h2></div><span class="admin-count"><?= count(array_filter($reportsList, fn($report) => $report['status'] === 'pending')) ?> open</span></div>
        <div class="table-container">
            <table class="table">
                <thead>
                    <tr>
                        <th>Reporter</th>
                        <th>Target</th>
                        <th>Reason</th>
                        <th>Details</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($reportsList as $rep): ?>
                        <tr>
                            <td><?= htmlspecialchars($rep['reporter_name']) ?></td>
                            <td><?= htmlspecialchars($rep['target_type']) ?> #<?= $rep['target_id'] ?></td>
                            <td><strong style="color: #f43f5e;"><?= htmlspecialchars($rep['reason']) ?></strong></td>
                            <td><span style="font-size: 0.85rem; color: var(--text-secondary);"><?= htmlspecialchars($rep['details']) ?></span></td>
                            <td><span class="status-badge badge-<?= $rep['status'] === 'pending' ? 'pending' : 'approved' ?>"><?= strtoupper(htmlspecialchars($rep['status'])) ?></span></td>
                            <td>
                                <?php if ($rep['status'] === 'pending'): ?>
                                    <form action="dashboard.php" method="POST">
                                        <input type="hidden" name="action" value="resolve_report">
                                        <input type="hidden" name="report_id" value="<?= $rep['id'] ?>">
                                        <button type="submit" class="btn btn-secondary btn-sm">Mark Resolved</button>
                                    </form>
                                <?php else: ?>
                                    <span style="font-size:0.8rem; color:var(--text-muted);">Resolved</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
