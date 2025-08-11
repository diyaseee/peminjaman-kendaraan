<?php
require_once 'config/database.php';
require_once 'config/auth.php';

requireLogin();

$page_title = 'Riwayat Peminjaman';
$user = getUserInfo();

// Get user's borrowing history
$stmt = $pdo->prepare("SELECT b.*, v.name as vehicle_name, v.license_plate, v.type as vehicle_type
                       FROM borrowings b 
                       JOIN vehicles v ON b.vehicle_id = v.id 
                       WHERE b.user_id = ? 
                       ORDER BY b.created_at DESC");
$stmt->execute([$user['id']]);
$borrowings = $stmt->fetchAll();

include 'includes/header.php';
?>

<style>
    .bg-custom-active {
        background-color: #FFBC4C;
        color: white;
    }

    .bg-custom-done {
        background-color: #3A7D44;
        color: white;
}
</style>

<div class="container py-2">
    <div class="row">
        <div class="col-12">
            <div class="d-flex align-items-center mb-3 mt-2">
                <h2><i class="bi bi-clock-history"></i> Riwayat Peminjaman</h2>
            </div>
            
            <?php if (empty($borrowings)): ?>
                <div class="card">
                    <div class="card-body text-center py-5">
                        <i class="bi bi-clock-history" style="font-size: 4rem; color: #3A7D44;"></i>
                        <h4 class="mt-3">Belum Ada Riwayat Peminjaman</h4>
                        <p class="text-muted">Anda belum pernah meminjam kendaraan.</p>
                        <a href="borrow.php" class="btn btn-custom">Pinjam Kendaraan Sekarang</a>
                    </div>
                </div>
            <?php else: ?>
                <div class="card">
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Kendaraan</th>
                                        <th>Status</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($borrowings as $borrowing): ?>
                                    <tr>
                                        <td>
                                            <strong><?php echo htmlspecialchars($borrowing['vehicle_name']); ?></strong><br>
                                            <small class="text-muted"><?php echo htmlspecialchars($borrowing['vehicle_type']); ?> - <?php echo htmlspecialchars($borrowing['license_plate']); ?></small>
                                        </td>
                                        <td>
                                            <?php if ($borrowing['status'] === 'active'): ?>
                                                <span class="badge bg-custom-active">Sedang Dipinjam</span>
                                            <?php else: ?>
                                                <span class="badge bg-custom-done">Selesai</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <button class="btn btn-outline-custom btn-sm" data-bs-toggle="modal" 
                                                    data-bs-target="#detailModal<?php echo $borrowing['id']; ?>">
                                                <i class="bi bi-eye"></i> Detail
                                            </button>
                                        </td>
                                    </tr>
                                    
                                    <!-- Detail Modal -->
                                    <div class="modal fade" id="detailModal<?php echo $borrowing['id']; ?>" tabindex="-1">
                                        <div class="modal-dialog modal-lg">
                                            <div class="modal-content">
                                                <div class="modal-header">
                                                    <h5 class="modal-title">Detail Peminjaman</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <div class="row">
                                                        <div class="col-md-6">
                                                            <h6 style="color: #3A7D44;">Informasi Kendaraan</h6>
                                                            <p><strong>Nama:</strong> <?php echo htmlspecialchars($borrowing['vehicle_name']); ?></p>
                                                            <p><strong>Tipe:</strong> <?php echo htmlspecialchars($borrowing['vehicle_type']); ?></p>
                                                            <p><strong>Plat Nomor:</strong> <?php echo htmlspecialchars($borrowing['license_plate']); ?></p>
                                                        </div>
                                                        <div class="col-md-6">
                                                            <h6 style="color: #3A7D44;">Informasi Peminjaman</h6>
                                                            <p><strong>Tanggal Pinjam:</strong> <?php echo date('d/m/Y H:i', strtotime($borrowing['borrow_date'])); ?></p>
                                                            <?php if ($borrowing['return_date']): ?>
                                                                <p><strong>Tanggal Kembali:</strong> <?php echo date('d/m/Y H:i', strtotime($borrowing['return_date'])); ?></p>
                                                            <?php endif; ?>
                                                        </div>
                                                    </div>
                                                    
                                                    <h6 style="color: #3A7D44;">Tujuan Peminjaman</h6>
                                                    <p><?php echo htmlspecialchars($borrowing['purpose']); ?></p>
                                                    
                                                    <?php if ($borrowing['return_condition']): ?>
                                                        <h6 style="color: #3A7D44;">Kondisi Saat Dikembalikan</h6>
                                                        <p><?php echo htmlspecialchars($borrowing['return_condition']); ?></p>
                                                    <?php endif; ?>
                                                    
                                                    <?php if ($borrowing['return_photo']): ?>
                                                        <h6 style="color: #3A7D44;">Foto Bukti Pengembalian</h6>
                                                        <img src="uploads/returns/<?php echo $borrowing['return_photo']; ?>" 
                                                             class="img-fluid rounded" alt="Foto pengembalian">
                                                    <?php endif; ?>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-custom" data-bs-dismiss="modal">Tutup</button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
