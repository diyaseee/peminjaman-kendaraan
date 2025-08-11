<?php
require_once 'config/database.php';
require_once 'config/auth.php';

requireLogin();

$vehicle_id = $_GET['id'] ?? 0;

$stmt = $pdo->prepare("SELECT v.*, u.full_name as borrower_name, b.borrow_date
                       FROM vehicles v 
                       LEFT JOIN borrowings b ON v.id = b.vehicle_id AND b.status = 'active'
                       LEFT JOIN users u ON b.user_id = u.id
                       WHERE v.id = ?");
$stmt->execute([$vehicle_id]);
$vehicle = $stmt->fetch();

if (!$vehicle) {
    header('Location: dashboard.php');
    exit();
}

$page_title = 'Detail Kendaraan';
include 'includes/header.php';
?>

<style>
.status-available {
    background-color: #3A7D44;
    color: white;
}
.status-borrowed {
    background-color: #FFBC4C;
    color: white;
}
.status-maintenance {
    background-color: #E14434;
    color: white;
}
.status-badge {
    padding: 0.25rem 0.5rem;
    border-radius: 5px;
    display: inline-block;
}
</style>

<div class="container pb-5">
    <div class="row justify-content-center">
        <div class="col-12">
            <div class="d-flex align-items-center py-3">
                <h2><i class="bi bi-car-front"></i> Detail Kendaraan</h2>
            </div>
            
            <div class="row">
                <!-- Photo Section -->
                <div class="col-md-5">
                    <div class="card">
                        <img src="<?php echo $vehicle['photo'] ? '../uploads/vehicles/' . $vehicle['photo'] : '/placeholder.svg?height=60&width=80'; ?>" 
                            style="height: 300px; object-fit: cover;" 
                            alt="<?php echo htmlspecialchars($vehicle['name']); ?>">
                        <div class="card-body text-center">
                            <?php
                            $status_class = '';
                            $status_text = '';
                            switch ($vehicle['status']) {
                                case 'available':
                                    $status_class = 'status-badge status-available';
                                    $status_text = 'Tersedia';
                                    break;
                                case 'borrowed':
                                    $status_class = 'status-badge status-borrowed';
                                    $status_text = 'Dipinjam';
                                    break;
                                case 'maintenance':
                                    $status_class = 'status-badge status-maintenance';
                                    $status_text = 'Perawatan';
                                    break;
                            }
                            ?>
                            <span class="badge <?php echo $status_class; ?> fs-5 mb-3">
                                <?php echo $status_text; ?>
                            </span>
                            
                            <?php if ($vehicle['status'] === 'available'): ?>
                                <div class="d-grid">
                                    <a href="borrow.php?vehicle_id=<?php echo $vehicle['id']; ?>" 
                                       class="btn btn-custom btn-lg">
                                        <i class="bi bi-plus-circle"></i> Pinjam Kendaraan Ini
                                    </a>
                                </div>
                            <?php else: ?>
                                <div class="d-grid">
                                    <button class="btn btn-secondary btn-lg" disabled>
                                        <i class="bi bi-x-circle"></i> Kendaraan Tidak Tersedia
                                    </button>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                
                <!-- Details Section -->
                <div class="col-md-7">
                    <div class="card">
                        <div class="card-header">
                            <h4 class="mb-0"><?php echo htmlspecialchars($vehicle['name']); ?></h4>
                        </div>
                        <div class="card-body">
                            <!-- Basic Information -->
                            <h6 class="text mb-3" style="color: #3A7D44;">Informasi Dasar</h6>
                            <div class="row mb-3">
                                <div class="col-sm-4"><strong>Tipe Kendaraan:</strong></div>
                                <div class="col-sm-8"><?php echo htmlspecialchars($vehicle['type']); ?></div>
                            </div>
                            <div class="row mb-3">
                                <div class="col-sm-4"><strong>Merk:</strong></div>
                                <div class="col-sm-8"><?php echo htmlspecialchars($vehicle['merk_kendaraan'] ?? '-'); ?></div>
                            </div>
                            <div class="row mb-3">
                                <div class="col-sm-4"><strong>Plat Nomor:</strong></div>
                                <div class="col-sm-8"><?php echo htmlspecialchars($vehicle['license_plate']); ?></div>
                            </div>
                            
                            <!-- BMN Information -->
                            <h6 class="text mb-3 mt-4" style="color: #3A7D44;">Informasi BMN</h6>
                            <div class="row mb-3">
                                <div class="col-sm-4"><strong>Jenis BMN:</strong></div>
                                <div class="col-sm-8"><?php echo htmlspecialchars($vehicle['jenis_bmn'] ?? '-'); ?></div>
                            </div>
                            <div class="row mb-3">
                                <div class="col-sm-4"><strong>Nama Satker:</strong></div>
                                <div class="col-sm-8"><?php echo htmlspecialchars($vehicle['nama_satker'] ?? '-'); ?></div>
                            </div>
                            <div class="row mb-3">
                                <div class="col-sm-4"><strong>Tanggal Perolehan:</strong></div>
                                <div class="col-sm-8">
                                    <?php echo $vehicle['tanggal_perolehan'] ? date('d/m/Y', strtotime($vehicle['tanggal_perolehan'])) : '-'; ?>
                                </div>
                            </div>
                            
                            <!-- Additional Information -->
                            <h6 class="text mb-3 mt-4" style="color: #3A7D44;">Informasi Tambahan</h6>
                            <div class="row mb-3">
                                <div class="col-sm-4"><strong>Kondisi:</strong></div>
                                <div class="col-sm-8"><?php echo htmlspecialchars($vehicle['condition_description'] ?? '-'); ?></div>
                            </div>
                            
                            <?php if ($vehicle['status'] === 'borrowed'): ?>
                                <h6 class="text-warning mb-3 mt-4">Status Peminjaman</h6>
                                <div class="row mb-3">
                                    <div class="col-sm-4"><strong>Dipinjam Oleh:</strong></div>
                                    <div class="col-sm-8"><?php echo htmlspecialchars($vehicle['borrower_name']); ?></div>
                                </div>
                                <div class="row mb-3">
                                    <div class="col-sm-4"><strong>Sejak:</strong></div>
                                    <div class="col-sm-8"><?php echo date('d/m/Y H:i', strtotime($vehicle['borrow_date'])); ?></div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
