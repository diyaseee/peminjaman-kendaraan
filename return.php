<?php
require_once 'config/database.php';
require_once 'config/auth.php';

requireLogin();

$page_title = 'Pengembalian Kendaraan';
$user = getUserInfo();
$error = '';
$success = '';

// Get user's active borrowings
$stmt = $pdo->prepare("SELECT b.*, v.name as vehicle_name, v.license_plate, v.type as vehicle_type 
                       FROM borrowings b 
                       JOIN vehicles v ON b.vehicle_id = v.id 
                       WHERE b.user_id = ? AND b.status = 'active' 
                       ORDER BY b.borrow_date DESC");
$stmt->execute([$user['id']]);
$active_borrowings = $stmt->fetchAll();

if ($_POST) {
    $borrowing_id = $_POST['borrowing_id'] ?? '';
    $return_date = $_POST['return_date'] ?? '';
    $return_condition = $_POST['return_condition'] ?? '';
    
    if (empty($borrowing_id) || empty($return_date) || empty($return_condition)) {
        $error = 'Semua field harus diisi';
    } else {
        // Handle file upload
        $return_photo = '';
        if (isset($_FILES['return_photo']) && $_FILES['return_photo']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = 'uploads/returns/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            $file_extension = pathinfo($_FILES['return_photo']['name'], PATHINFO_EXTENSION);
            $return_photo = 'return_' . time() . '_' . uniqid() . '.' . $file_extension;
            
            if (!move_uploaded_file($_FILES['return_photo']['tmp_name'], $upload_dir . $return_photo)) {
                $error = 'Gagal mengupload foto';
            }
        }
        
        if (!$error) {
            // Start transaction
            $pdo->beginTransaction();
            
            try {
                // Update borrowing record
                $stmt = $pdo->prepare("UPDATE borrowings SET return_date = ?, return_condition = ?, return_photo = ?, status = 'completed' WHERE id = ? AND user_id = ?");
                $stmt->execute([$return_date, $return_condition, $return_photo, $borrowing_id, $user['id']]);
                
                // Get vehicle_id from borrowing
                $stmt = $pdo->prepare("SELECT vehicle_id FROM borrowings WHERE id = ?");
                $stmt->execute([$borrowing_id]);
                $borrowing = $stmt->fetch();
                
                // Update vehicle status back to available
                $stmt = $pdo->prepare("UPDATE vehicles SET status = 'available' WHERE id = ?");
                $stmt->execute([$borrowing['vehicle_id']]);
                
                $pdo->commit();
                $success = 'Pengembalian berhasil diproses!';
                
                // Refresh the page to update the list
                header('refresh:2;url=return.php');
            } catch (Exception $e) {
                $pdo->rollback();
                $error = 'Terjadi kesalahan saat memproses pengembalian';
            }
        }
    }
}

include 'includes/header.php';
?>

<div class="container py-2">
    <div class="row justify-content-center">
        <div class="col-12">
            <div class="d-flex align-items-center mb-3 mt-2">
                <h2><i class="bi bi-arrow-return-left"></i> Pengembalian Kendaraan</h2>
            </div>
            
            <?php if ($error): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>
            
            <?php if (empty($active_borrowings)): ?>
                <div class="card">
                    <div class="card-body text-center py-5">
                        <i class="bi bi-info-circle" style="font-size: 4rem; color: #3A7D44;"></i>
                        <h4 class="mt-3">Tidak Ada Peminjaman Aktif</h4>
                        <p class="text-muted">Anda tidak memiliki peminjaman kendaraan yang aktif saat ini.</p>
                        <a href="borrow.php" class="btn btn-custom">Pinjam Kendaraan</a>
                    </div>
                </div>
            <?php else: ?>
                <div class="row">
                    <?php foreach ($active_borrowings as $borrowing): ?>
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0"><?php echo htmlspecialchars($borrowing['vehicle_type']); ?></h5>
                                <small class="text-muted"><?php echo htmlspecialchars($borrowing['license_plate']); ?></small>
                            </div>
                            <div class="card-body">
                                <p><strong>Tanggal Pinjam:</strong> <?php echo date('d/m/Y H:i', strtotime($borrowing['borrow_date'])); ?></p>
                                <p><strong>Tujuan:</strong> <?php echo htmlspecialchars($borrowing['purpose']); ?></p>
                                
                                <button class="btn btn-custom w-100" data-bs-toggle="modal" 
                                        data-bs-target="#returnModal<?php echo $borrowing['id']; ?>">
                                    <i class="bi bi-arrow-return-left"></i> Kembalikan Kendaraan
                                </button>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Return Modal -->
                    <div class="modal fade" id="returnModal<?php echo $borrowing['id']; ?>" tabindex="-1">
                        <div class="modal-dialog modal-lg">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h5 class="modal-title">Pengembalian - <?php echo htmlspecialchars($borrowing['vehicle_type']); ?></h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                </div>
                                <form method="POST" enctype="multipart/form-data">
                                    <div class="modal-body">
                                        <input type="hidden" name="borrowing_id" value="<?php echo $borrowing['id']; ?>">
                                        
                                        <div class="mb-3">
                                            <label for="return_date<?php echo $borrowing['id']; ?>" class="form-label">Tanggal Pengembalian <span class="text-danger">*</span></label>
                                            <input type="datetime-local" class="form-control" 
                                                   id="return_date<?php echo $borrowing['id']; ?>" name="return_date" 
                                                   value="<?php echo date('Y-m-d\TH:i'); ?>" required>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <label for="return_condition<?php echo $borrowing['id']; ?>" class="form-label">Kondisi Kendaraan Setelah Pakai <span class="text-danger">*</span></label>
                                            <textarea class="form-control" id="return_condition<?php echo $borrowing['id']; ?>" 
                                                      name="return_condition" rows="3" 
                                                      placeholder="Jelaskan kondisi kendaraan setelah digunakan..." required></textarea>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <label for="return_photo<?php echo $borrowing['id']; ?>" class="form-label">Upload Foto Bukti <span class="text-danger">*</span></label>
                                            <input type="file" class="form-control" id="return_photo<?php echo $borrowing['id']; ?>" 
                                                   name="return_photo" accept="image/*" required>
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                                        <button type="submit" class="btn btn-custom">
                                            <i class="bi bi-check-circle"></i> Peminjaman Selesai
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
