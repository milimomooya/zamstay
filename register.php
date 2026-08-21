<?php
$pageTitle = 'Create Account - ZAMSTAY';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';

$error = $_SESSION['error'] ?? null;
unset($_SESSION['error']);
$defaultRole = $_GET['role'] ?? 'student';
?>

<main class="main-content" style="max-width: 600px;">
    <div style="margin-top: 1.5rem;">
        <?php if ($error): ?>
            <div class="alert alert-error">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <div class="card" style="padding: 2.25rem;">
            <div style="text-align: center; margin-bottom: 2rem;">
                <h2 style="font-size: 1.8rem; font-weight: 800; margin-bottom: 0.5rem;">Join ZAMSTAY</h2>
                <p style="color: var(--text-secondary); font-size: 0.9rem;">Find or list safe student boarding accommodation in Zambia</p>
            </div>

            <form action="auth/register_process.php" method="POST" enctype="multipart/form-data" style="display: flex; flex-direction: column; gap: 1.25rem;">
                <div class="form-group">
                    <label class="form-label">I want to register as:</label>
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                        <label style="background: var(--bg-input); border: 2px solid var(--border-color); padding: 1rem; border-radius: var(--radius-md); cursor: pointer; text-align: center; display: block;" id="roleStudentLbl">
                            <input type="radio" name="role" value="student" <?= $defaultRole === 'student' ? 'checked' : '' ?> onchange="updateRoleUI()">
                            <div style="font-weight: 700; margin-top: 0.25rem;">🎓 Student</div>
                            <div style="font-size: 0.75rem; color: var(--text-muted);">Looking for accommodation</div>
                        </label>
                        <label style="background: var(--bg-input); border: 2px solid var(--border-color); padding: 1rem; border-radius: var(--radius-md); cursor: pointer; text-align: center; display: block;" id="roleOwnerLbl">
                            <input type="radio" name="role" value="owner" <?= $defaultRole === 'owner' ? 'checked' : '' ?> onchange="updateRoleUI()">
                            <div style="font-weight: 700; margin-top: 0.25rem;">🏠 Property Owner</div>
                            <div style="font-size: 0.75rem; color: var(--text-muted);">List boarding houses</div>
                        </label>
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                    <div class="form-group">
                        <label for="avatar" class="form-label">Profile Photo <span style="color: var(--text-muted);">(optional)</span></label>
                        <input type="file" id="avatar" name="avatar" class="form-input" accept="image/jpeg,image/png,image/webp">
                    </div>
                    <div class="form-group">
                        <label for="nrc_document" class="form-label">NRC / Ownership Document</label>
                        <input type="file" id="nrc_document" name="nrc_document" class="form-input" accept="image/jpeg,image/png,image/webp,application/pdf">
                        <small style="color: var(--text-muted);">Required for property owners; reviewed privately by ZAMSTAY.</small>
                    </div>
                </div>

                <div class="form-group">
                    <label for="full_name" class="form-label">Full Name</label>
                    <input type="text" id="full_name" name="full_name" class="form-input" placeholder="e.g. Chipo Banda" required>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                    <div class="form-group">
                        <label for="email" class="form-label">Email Address</label>
                        <input type="email" id="email" name="email" class="form-input" placeholder="student@unza.zm" required>
                    </div>

                    <div class="form-group">
                        <label for="phone" class="form-label">Phone Number (WhatsApp)</label>
                        <input type="text" id="phone" name="phone" class="form-input" placeholder="+260 977 000 000" required>
                    </div>
                </div>

                <div class="form-group">
                    <label for="university" class="form-label">Affiliated University / City</label>
                    <select id="university" name="university" class="form-select" required>
                        <option value="University of Zambia (UNZA)">University of Zambia (UNZA) - Lusaka</option>
                        <option value="Copperbelt University (CBU)">Copperbelt University (CBU) - Kitwe</option>
                        <option value="Mulungushi University">Mulungushi University - Kabwe</option>
                        <option value="Levy Mwanawasa Medical University (LMMU)">Levy Mwanawasa Medical University (LMMU)</option>
                        <option value="Lusaka Apex Medical University">Lusaka Apex Medical University</option>
                        <option value="Other Institution">Other University / College</option>
                    </select>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                    <div class="form-group">
                        <label for="password" class="form-label">Password</label>
                        <input type="password" id="password" name="password" class="form-input" placeholder="••••••••" required>
                    </div>

                    <div class="form-group">
                        <label for="confirm_password" class="form-label">Confirm Password</label>
                        <input type="password" id="confirm_password" name="confirm_password" class="form-input" placeholder="••••••••" required>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 0.5rem;">
                    Create ZAMSTAY Account
                </button>
            </form>

            <div style="text-align: center; margin-top: 1.75rem; font-size: 0.9rem; color: var(--text-muted);">
                Already registered? <a href="login.php" style="color: var(--accent-emerald); font-weight: 600;">Sign In</a>
            </div>
        </div>
    </div>
</main>

<script>
function updateRoleUI() {
    const isStudent = document.querySelector('input[name="role"]:checked').value === 'student';
    document.getElementById('roleStudentLbl').style.borderColor = isStudent ? 'var(--accent-emerald)' : 'var(--border-color)';
    document.getElementById('roleOwnerLbl').style.borderColor = !isStudent ? 'var(--accent-amber)' : 'var(--border-color)';
}
document.addEventListener('DOMContentLoaded', updateRoleUI);
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
