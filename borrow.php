<?php
require_once 'config/database.php';
require_once 'config/auth.php';

requireLogin();

$page_title = 'Peminjaman Kendaraan';
$user = getUserInfo();
$error = '';
$success = '';

// Get available vehicles with more details
$stmt = $pdo->prepare("SELECT id, name, type, license_plate, merk_kendaraan FROM vehicles WHERE status = 'available' ORDER BY name");
$stmt->execute();
$available_vehicles = $stmt->fetchAll();

// Pre-select vehicle if coming from detail page
$selected_vehicle_id = $_GET['vehicle_id'] ?? '';

if ($_POST) {
    $vehicle_id = $_POST['vehicle_id'] ?? '';
    $borrow_date = $_POST['borrow_date'] ?? '';
    $purpose = $_POST['purpose'] ?? '';
    
    if (empty($vehicle_id) || empty($borrow_date) || empty($purpose)) {
        $error = 'Semua field harus diisi';
    } else {
        // Check if vehicle is still available
        $stmt = $pdo->prepare("SELECT status FROM vehicles WHERE id = ?");
        $stmt->execute([$vehicle_id]);
        $vehicle = $stmt->fetch();
        
        if (!$vehicle || $vehicle['status'] !== 'available') {
            $error = 'Kendaraan tidak tersedia';
        } else {
            // Start transaction
            $pdo->beginTransaction();
            
            try {
                // Insert borrowing record
                $stmt = $pdo->prepare("INSERT INTO borrowings (user_id, vehicle_id, borrow_date, purpose) VALUES (?, ?, ?, ?)");
                $stmt->execute([$user['id'], $vehicle_id, $borrow_date, $purpose]);
                
                // Update vehicle status
                $stmt = $pdo->prepare("UPDATE vehicles SET status = 'borrowed' WHERE id = ?");
                $stmt->execute([$vehicle_id]);
                
                $pdo->commit();
                $success = 'Peminjaman berhasil diajukan!';
                
                // Redirect after success
                header('refresh:2;url=dashboard.php');
            } catch (Exception $e) {
                $pdo->rollback();
                $error = 'Terjadi kesalahan saat memproses peminjaman';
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

    .form-select:focus {
        border-color: #3A7D44;
        box-shadow: 0 0 0 0.25rem rgba(58, 125, 68, 0.25);
        outline: none;
    }
</style>

<div class="container py-2 pb-5">
    <div class="row justify-content-center">
        <div class="col-12">
            <div class="d-flex align-items-center mb-3 mt-2">
                <h2><i class="bi bi-plus-circle"></i> Peminjaman Kendaraan</h2>
            </div>
            
            <?php if ($error): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>
            
            <?php if (empty($available_vehicles)): ?>
                <div class="card">
                    <div class="card-body text-center py-5">
                        <i class="bi bi-exclamation-triangle text-warning" style="font-size: 4rem;"></i>
                        <h4 class="mt-3">Tidak Ada Kendaraan Tersedia</h4>
                        <p class="text-muted">Saat ini tidak ada kendaraan yang tersedia untuk dipinjam.</p>
                        <a href="dashboard.php" class="btn btn-primary">Kembali ke Dashboard</a>
                    </div>
                </div>
            <?php else: ?>
                <div class="card">
                    <div class="card-body">
                        <form method="POST">
                            <div class="mb-3">
                                <label for="full_name" class="form-label">Nama Lengkap</label>
                                <input type="text" class="form-control" id="full_name" 
                                       value="<?php echo htmlspecialchars($user['name']); ?>" readonly>
                            </div>
                            
                            <div class="mb-3">
                                <label for="vehicle_id" class="form-label">Pilih Kendaraan</label>
                                <select class="form-select" id="vehicle_id" name="vehicle_id" required>
                                    <option value="">-- Pilih Kendaraan --</option>
                                    <?php foreach ($available_vehicles as $vehicle): ?>
                                        <option value="<?php echo $vehicle['id']; ?>" 
                                                <?php echo $selected_vehicle_id == $vehicle['id'] ? 'selected' : ''; ?>
                                                data-name="<?php echo htmlspecialchars($vehicle['name']); ?>"
                                                data-type="<?php echo htmlspecialchars($vehicle['type']); ?>"
                                                data-license="<?php echo htmlspecialchars($vehicle['license_plate']); ?>"
                                                data-merk="<?php echo htmlspecialchars($vehicle['merk_kendaraan'] ?? ''); ?>">
                                            <?php 
                                            $vehicle_display = htmlspecialchars($vehicle['name']);
                                            if ($vehicle['merk_kendaraan']) {
                                                $vehicle_display = htmlspecialchars($vehicle['merk_kendaraan']) . ' ' . $vehicle_display;
                                            }
                                            $vehicle_display .= ' - ' . htmlspecialchars($vehicle['license_plate']);
                                            echo $vehicle_display;
                                            ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <!-- Vehicle Info Display -->
                            <div id="vehicle_info" class="mb-3" style="display: none;">
                                <div class="card bg-light">
                                    <div class="card-body">
                                        <h6 class="card-title text mb-3" style="color: #3A7D44;">
                                            <i class="bi bi-info-circle"></i> Informasi Kendaraan Terpilih
                                        </h6>
                                        <div class="row">
                                            <div class="col-md-4">
                                                <strong>Nama Kendaraan:</strong><br>
                                                <span id="selected_name" class="text-muted">-</span>
                                            </div>
                                            <div class="col-md-4">
                                                <strong>Tipe:</strong><br>
                                                <span id="selected_type" class="text-muted">-</span>
                                            </div>
                                            <div class="col-md-4">
                                                <strong>Nomor Polisi:</strong><br>
                                                <span id="selected_license" class="text-muted">-</span>
                                            </div>
                                        </div>
                                        <div class="row mt-2">
                                            <div class="col-md-4">
                                                <strong>Merk:</strong><br>
                                                <span id="selected_merk" class="text-muted">-</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="borrow_date" class="form-label">Tanggal dan Waktu Peminjaman</label>
                                <input type="datetime-local" class="form-control" id="borrow_date" name="borrow_date" 
                                       min="<?php echo date('Y-m-d\TH:i'); ?>" required>
                            </div>
                            
                            <div class="mb-3">
                                <label for="purpose" class="form-label">Tujuan Peminjaman</label>
                                <textarea class="form-control" id="purpose" name="purpose" rows="3" 
                                          placeholder="Jelaskan tujuan peminjaman kendaraan..." required></textarea>
                            </div>
                            
                            <div class="d-grid gap-2">
                                <button type="submit" class="btn btn-custom btn-lg">
                                    <i class="bi bi-check-circle"></i> Ajukan Peminjaman
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const vehicleSelect = document.getElementById('vehicle_id');
    const vehicleInfo = document.getElementById('vehicle_info');
    const selectedName = document.getElementById('selected_name');
    const selectedType = document.getElementById('selected_type');
    const selectedLicense = document.getElementById('selected_license');
    const selectedMerk = document.getElementById('selected_merk');
    
    // Function to update vehicle info display
    function updateVehicleInfo() {
        const selectedOption = vehicleSelect.options[vehicleSelect.selectedIndex];
        
        if (selectedOption.value) {
            const name = selectedOption.getAttribute('data-name') || '-';
            const type = selectedOption.getAttribute('data-type') || '-';
            const license = selectedOption.getAttribute('data-license') || '-';
            const merk = selectedOption.getAttribute('data-merk') || '-';
            
            selectedName.textContent = name;
            selectedType.textContent = type;
            selectedLicense.textContent = license;
            selectedMerk.textContent = merk || 'Tidak tersedia';
            
            vehicleInfo.style.display = 'block';
        } else {
            vehicleInfo.style.display = 'none';
        }
    }
    
    // Update info when selection changes
    vehicleSelect.addEventListener('change', updateVehicleInfo);
    
    // Update info on page load if vehicle is pre-selected
    if (vehicleSelect.value) {
        updateVehicleInfo();
    }
});
</script>

<?php include 'includes/footer.php'; ?>
