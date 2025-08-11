<?php
require_once 'config/database.php';
require_once 'config/auth.php';

requireLogin();

$page_title = 'Profile';
$user = getUserInfo();
$error = '';
$success = '';

// Get current user data from database
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user['id']]);
$current_user = $stmt->fetch();

if ($_POST) {
    $full_name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    // Validation
    if (empty($full_name) || empty($email)) {
        $error = 'Nama lengkap dan email harus diisi';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Format email tidak valid';
    } else {
        // Check if email is already used by another user
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
        $stmt->execute([$email, $user['id']]);
        
        if ($stmt->fetch()) {
            $error = 'Email sudah digunakan oleh pengguna lain';
        } else {
            // If password change is requested
            $update_password = false;
            if (!empty($new_password)) {
                if (empty($current_password)) {
                    $error = 'Password saat ini harus diisi untuk mengubah password';
                } elseif (!password_verify($current_password, $current_user['password'])) {
                    $error = 'Password saat ini salah';
                } elseif (strlen($new_password) < 6) {
                    $error = 'Password baru minimal 6 karakter';
                } elseif ($new_password !== $confirm_password) {
                    $error = 'Password baru dan konfirmasi password tidak sama';
                } else {
                    $update_password = true;
                }
            }
            
            // If no errors, proceed with update
            if (!$error) {
                try {
                    if ($update_password) {
                        // Update with new password
                        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                        $stmt = $pdo->prepare("UPDATE users SET full_name = ?, email = ?, password = ? WHERE id = ?");
                        $stmt->execute([$full_name, $email, $hashed_password, $user['id']]);
                    } else {
                        // Update without password change
                        $stmt = $pdo->prepare("UPDATE users SET full_name = ?, email = ? WHERE id = ?");
                        $stmt->execute([$full_name, $email, $user['id']]);
                    }
                    
                    // Update session data
                    $_SESSION['full_name'] = $full_name;
                    $_SESSION['email'] = $email;
                    
                    $success = 'Profile berhasil diperbarui!';
                    
                    // Redirect to dashboard after 2 seconds
                    header('refresh:2;url=dashboard.php');
                    
                    // Update current_user data for display
                    $current_user['full_name'] = $full_name;
                    $current_user['email'] = $email;
                    
                } catch (Exception $e) {
                    $error = 'Terjadi kesalahan saat memperbarui profile';
                }
            }
        }
    }
}

include 'includes/header.php';
?>

<style>
    .form-control:focus {
        border-color: #3A7D44;
        box-shadow: 0 0 0 0.25rem rgba(58, 125, 68, 0.25);
        outline: none;
    }
</style>

<div class="container pb-5">
    <div class="row justify-content-center">
        <div class="col-12">
            <div class="d-flex align-items-center py-3">
                <h2><i class="bi bi-person-circle"></i> Profile Saya</h2>
            </div>
            
            <?php if ($error): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="bi bi-exclamation-triangle"></i> <?php echo $error; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="bi bi-check-circle"></i> <?php echo $success; ?>
                    <div class="mt-2">
                        <small class="text-muted">Anda akan diarahkan ke dashboard dalam beberapa detik...</small>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <div class="row">
                <!-- Profile Info Card -->
                <div class="col-md-4 mb-4">
                    <div class="card">
                        <div class="card-body text-center">
                            <div class="mb-3">
                                <i class="bi bi-person-circle text" style="font-size: 5rem; color: #3A7D44"></i>
                            </div>
                            <h5 class="card-title"><?php echo htmlspecialchars($current_user['full_name']); ?></h5>
                            <p class="card-text text-muted"><?php echo htmlspecialchars($current_user['email']); ?></p>
                            <div class="d-flex justify-content-center">
                                <span class="badge fs-6"
                                    style="background-color: <?php echo $current_user['role'] === 'admin' ? '#E14434' : '#3A7D44'; ?>; color: white;">
                                    <?php echo $current_user['role'] === 'admin' ? 'Administrator' : 'Pengguna'; ?>
                                </span>
                            </div>
                            <hr>
                            <small class="text-muted">
                                Bergabung sejak: <?php echo date('d F Y', strtotime($current_user['created_at'])); ?>
                            </small>
                        </div>
                    </div>
                </div>
                
                <!-- Profile Form -->
                <div class="col-md-8">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0"><i class="bi bi-pencil-square"></i> Edit Profile</h5>
                        </div>
                        <div class="card-body">
                            <form method="POST" id="profileForm">
                                <!-- Personal Information Section -->
                                <div class="mb-4">
                                    <h6 class="text mb-3" style="color: #3A7D44">
                                        <i class="bi bi-person"></i> Informasi Personal
                                    </h6>
                                    
                                    <div class="mb-3">
                                        <label for="full_name" class="form-label">Nama Lengkap</label>
                                        <input type="text" class="form-control" id="full_name" name="full_name" 
                                               value="<?php echo htmlspecialchars($current_user['full_name']); ?>" 
                                               required>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="email" class="form-label">Email</label>
                                        <input type="email" class="form-control" id="email" name="email" 
                                               value="<?php echo htmlspecialchars($current_user['email']); ?>" 
                                               required>
                                    </div>
                                </div>
                                
                                <!-- Password Change Section -->
                                <div class="mb-4">
                                    <h6 class="text mb-3" style="color: #3A7D44">
                                        <i class="bi bi-shield-lock"></i> Ubah Password
                                        <small class="text-muted">(Opsional)</small>
                                    </h6>
                                    
                                    <div class="mb-3">
                                        <label for="current_password" class="form-label">Password Saat Ini</label>
                                        <div class="input-group">
                                            <input type="password" class="form-control" id="current_password" 
                                                   name="current_password" placeholder="Masukkan password saat ini">
                                            <button class="btn btn-outline-secondary" type="button" 
                                                    onclick="togglePassword('current_password')">
                                                <i class="bi bi-eye" id="current_password_icon"></i>
                                            </button>
                                        </div>
                                        <div class="form-text">Wajib diisi jika ingin mengubah password</div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="new_password" class="form-label">Password Baru</label>
                                        <div class="input-group">
                                            <input type="password" class="form-control" id="new_password" 
                                                   name="new_password" placeholder="Masukkan password baru">
                                            <button class="btn btn-outline-secondary" type="button" 
                                                    onclick="togglePassword('new_password')">
                                                <i class="bi bi-eye" id="new_password_icon"></i>
                                            </button>
                                        </div>
                                        <div class="form-text">Minimal 6 karakter</div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="confirm_password" class="form-label">Konfirmasi Password Baru</label>
                                        <div class="input-group">
                                            <input type="password" class="form-control" id="confirm_password" 
                                                   name="confirm_password" placeholder="Ulangi password baru">
                                            <button class="btn btn-outline-secondary" type="button" 
                                                    onclick="togglePassword('confirm_password')">
                                                <i class="bi bi-eye" id="confirm_password_icon"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- Action Buttons -->
                                <div class="d-flex gap-2">
                                    <button type="submit" class="btn btn-custom flex-fill" id="saveBtn">
                                        <i class="bi bi-check-circle"></i> Simpan Perubahan
                                    </button>
                                    <button type="reset" class="btn btn-outline-custom" onclick="resetForm()">
                                        <i class="bi bi-arrow-clockwise"></i> Reset
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
            
        </div>
    </div>
</div>

<script>
// Toggle password visibility
function togglePassword(fieldId) {
    const field = document.getElementById(fieldId);
    const icon = document.getElementById(fieldId + '_icon');
    
    if (field.type === 'password') {
        field.type = 'text';
        icon.className = 'bi bi-eye-slash';
    } else {
        field.type = 'password';
        icon.className = 'bi bi-eye';
    }
}

// Reset form to original values
function resetForm() {
    document.getElementById('full_name').value = '<?php echo htmlspecialchars($current_user['full_name']); ?>';
    document.getElementById('email').value = '<?php echo htmlspecialchars($current_user['email']); ?>';
    document.getElementById('current_password').value = '';
    document.getElementById('new_password').value = '';
    document.getElementById('confirm_password').value = '';
}

// Form validation
document.getElementById('profileForm').addEventListener('submit', function(e) {
    const newPassword = document.getElementById('new_password').value;
    const confirmPassword = document.getElementById('confirm_password').value;
    const currentPassword = document.getElementById('current_password').value;
    
    // If new password is entered, validate
    if (newPassword) {
        if (!currentPassword) {
            e.preventDefault();
            alert('Password saat ini harus diisi untuk mengubah password');
            return;
        }
        
        if (newPassword.length < 6) {
            e.preventDefault();
            alert('Password baru minimal 6 karakter');
            return;
        }
        
        if (newPassword !== confirmPassword) {
            e.preventDefault();
            alert('Password baru dan konfirmasi password tidak sama');
            return;
        }
    }
    
    // Show loading state
    const saveBtn = document.getElementById('saveBtn');
    saveBtn.innerHTML = '<i class="bi bi-hourglass-split"></i> Menyimpan...';
    saveBtn.disabled = true;
});

// Auto-hide success alert and show countdown
<?php if ($success): ?>
let countdown = 2;
const countdownInterval = setInterval(function() {
    const alertElement = document.querySelector('.alert-success small');
    if (alertElement) {
        alertElement.textContent = `Anda akan diarahkan ke dashboard dalam ${countdown} detik...`;
        countdown--;
        
        if (countdown < 0) {
            clearInterval(countdownInterval);
        }
    }
}, 1000);
<?php endif; ?>
</script>

<?php include 'includes/footer.php'; ?>
