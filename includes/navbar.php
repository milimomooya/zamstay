<?php
$currentUser = isset($_SESSION['user']) ? $_SESSION['user'] : null;
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<nav class="navbar">
    <div class="nav-container">
        <a href="index.php" class="logo">
            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="color: var(--accent-emerald);">
                <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
                <polyline points="9 22 9 12 15 12 15 22"></polyline>
            </svg>
            ZAMSTAY <span class="logo-badge">ZAMBIA</span>
        </a>

        <ul class="nav-links">
            <li><a href="index.php" class="nav-link <?= $currentPage === 'index.php' ? 'active' : '' ?>">Home</a></li>
            <li><a href="houses.php" class="nav-link <?= $currentPage === 'houses.php' ? 'active' : '' ?>">Find Boarding Houses</a></li>
            
            <?php if ($currentUser): ?>
                <?php if ($currentUser['role'] === 'owner'): ?>
                    <li><a href="add_house.php" class="nav-link <?= $currentPage === 'add_house.php' ? 'active' : '' ?>">+ Add Listing</a></li>
                <?php endif; ?>
                <li><a href="dashboard.php" class="nav-link <?= $currentPage === 'dashboard.php' ? 'active' : '' ?>">Dashboard</a></li>
            <?php endif; ?>
        </ul>

        <div style="display: flex; align-items: center; gap: 1rem;">
            <?php if ($currentUser): ?>
                <div class="user-badge">
                    <?php if (!empty($currentUser['avatar'])): ?>
                        <img src="<?= htmlspecialchars($currentUser['avatar']) ?>" alt="" style="width: 28px; height: 28px; border-radius: 50%; object-fit: cover;">
                    <?php endif; ?>
                    <span style="font-weight:600; font-size:0.9rem;"><?= htmlspecialchars($currentUser['full_name']) ?></span>
                    <span class="role-tag role-<?= htmlspecialchars($currentUser['role']) ?>">
                        <?= strtoupper(htmlspecialchars($currentUser['role'])) ?>
                    </span>
                </div>
                <a href="logout.php" class="btn btn-danger btn-sm" title="Log Out">Logout</a>
            <?php else: ?>
                <a href="login.php" class="btn btn-secondary btn-sm">Log In</a>
                <a href="register.php" class="btn btn-primary btn-sm">Register</a>
            <?php endif; ?>
        </div>
    </div>
</nav>
