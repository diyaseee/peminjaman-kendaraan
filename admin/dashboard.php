<?php
// Set base path
$base_path = dirname(__DIR__);
require_once $base_path . '/config/database.php';
require_once $base_path . '/config/auth.php';

requireAdmin();

$page_title = 'Dashboard Admin';

// Get search parameter
$search = $_GET['search'] ?? '';

// Pagination Setup 
$limit = 6; // jumlah kendaraan per halaman
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int) $_GET['page'] : 1;
$offset = ($page - 1) * $limit;

// Hitung total kendaraan
$count_query = "SELECT COUNT(*) FROM vehicles v";
$params = [];
if ($search) {
    $count_query .= " WHERE v.name LIKE ?";
    $params[] = "%$search%";
}
$count_stmt = $pdo->prepare($count_query);
$count_stmt->execute($params);
$total_vehicles = $count_stmt->fetchColumn();
$total_pages = ceil($total_vehicles / $limit);

// Build query untuk semua kendaraan
$query = "SELECT v.*, u.full_name as borrower_name 
          FROM vehicles v 
          LEFT JOIN borrowings b ON v.id = b.vehicle_id AND b.status = 'active'
          LEFT JOIN users u ON b.user_id = u.id";

if ($search) {
    $query .= " WHERE v.name LIKE ?";
}

$query .= " ORDER BY v.name LIMIT $limit OFFSET $offset";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$vehicles = $stmt->fetchAll();

// Get statistics
$stats_query = "SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN status = 'available' THEN 1 ELSE 0 END) as available,
    SUM(CASE WHEN status = 'borrowed' THEN 1 ELSE 0 END) as borrowed,
    SUM(CASE WHEN status = 'maintenance' THEN 1 ELSE 0 END) as maintenance
    FROM vehicles";
$stats = $pdo->query($stats_query)->fetch();

// Get recent borrowings
$recent_borrowings_query = "SELECT b.*, v.name as vehicle_name, v.type as vehicle_type, v.license_plate, u.full_name as borrower_name
                           FROM borrowings b
                           JOIN vehicles v ON b.vehicle_id = v.id
                           JOIN users u ON b.user_id = u.id
                           ORDER BY b.created_at DESC
                           LIMIT 5";
$recent_borrowings = $pdo->query($recent_borrowings_query)->fetchAll();

include $base_path . '/includes/header.php';
?>

<style>
.status-available { background-color: #3A7D44; color: white; }
.status-borrowed { background-color: #FFBC4C; color: white; }
.status-maintenance { background-color: #E14434; color: white; }
.status-badge { padding: 0.25rem 0.5rem; border-radius: 5px; display: inline-block; }

.form-control:focus {
    border-color: #3A7D44;
    box-shadow: 0 0 0 0.25rem rgba(58, 125, 68, 0.25);
    outline: none;
}

.pagination .page-link {
    color: #3A7D44; 
    border-color: #3A7D44; 
}

.pagination .page-link:hover {
    background-color: #EEDF7A; 
    color: #3A7D44;
}

.pagination .page-item.active .page-link {
    background-color: #3A7D44;
    border-color: #3A7D44;
    color: white;
}

.pagination .page-item.disabled .page-link {
    color: #aaa; 
    background-color: #f8f9fa;
    border-color: #dee2e6;
}
</style>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <!-- Header -->
            <div class="d-flex justify-content-between align-items-center py-3">
                <h2>Selamat datang, <?php echo htmlspecialchars($user['name']); ?>!</h2>
            </div>
            
            <!-- Statistics Cards -->
            <div class="row mb-4">
                <div class="col-md-3 mb-2">
                    <div class="card text-white" style="background-color: #34699A;">
                        <div class="card-body">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <h4><?php echo $stats['total']; ?></h4>
                                    <p class="mb-0">Total Kendaraan</p>
                                </div>
                                <i class="bi bi-car-front" style="font-size: 2rem;"></i>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 mb-2">
                    <div class="card text-white" style="background-color: #3A7D44;">
                        <div class="card-body">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <h4><?php echo $stats['available']; ?></h4>
                                    <p class="mb-0">Tersedia</p>
                                </div>
                                <i class="bi bi-check-circle" style="font-size: 2rem;"></i>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 mb-2">
                    <div class="card text-white" style="background-color: #FFBC4C;">
                        <div class="card-body">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <h4><?php echo $stats['borrowed']; ?></h4>
                                    <p class="mb-0">Dipinjam</p>
                                </div>
                                <i class="bi bi-clock" style="font-size: 2rem;"></i>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 mb-2">
                    <div class="card text-white" style="background-color: #E14434;">
                        <div class="card-body">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <h4><?php echo $stats['maintenance']; ?></h4>
                                    <p class="mb-0">Perawatan</p>
                                </div>
                                <i class="bi bi-tools" style="font-size: 2rem;"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Recent Borrowings -->
            <div class="row">
                <div class="col-lg-12 mb-4">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0"><i class="bi bi-clock-history"></i> Peminjaman Terbaru</h5>
                        </div>
                        <div class="card-body">
                            <?php if (empty($recent_borrowings)): ?>
                                <p class="text-muted text-center py-3">Belum ada peminjaman</p>
                            <?php else: ?>
                                <div class="list-group list-group-flush">
                                    <?php foreach ($recent_borrowings as $borrowing): ?>
                                    <div class="list-group-item d-flex justify-content-between align-items-start">
                                        <div class="ms-2 me-auto">
                                            <div class="fw-bold"><?php echo htmlspecialchars($borrowing['vehicle_name']); ?></div>
                                            <small class="text-muted">
                                                <?php echo htmlspecialchars($borrowing['vehicle_type']); ?> •
                                                <?php echo htmlspecialchars($borrowing['borrower_name']); ?> • 
                                                <?php echo date('d/m/Y H:i', strtotime($borrowing['borrow_date'])); ?>
                                            </small>
                                        </div>
                                        <span class="badge bg-<?php echo $borrowing['status'] === 'active' ? 'warning' : 'success'; ?> rounded-pill">
                                            <?php echo $borrowing['status'] === 'active' ? 'Aktif' : 'Selesai'; ?>
                                        </span>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                                <div class="text-center mt-3">
                                    <a href="reports.php" class="btn btn-outline-custom btn-sm">Lihat Semua</a>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Search Form -->
            <div class="card mb-4">
                <div class="card-body">
                    <form method="GET" class="row g-3">
                        <div class="col-md-10">
                            <input type="text" class="form-control" name="search" 
                                   placeholder="Cari kendaraan berdasarkan nama..." 
                                   value="<?php echo htmlspecialchars($search); ?>">
                        </div>
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-outline-custom w-100">
                                <i class="bi bi-search"></i> Cari
                            </button>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- Vehicles Grid -->
            <div class="row">
                <?php foreach ($vehicles as $vehicle): ?>
                <div class="col-md-6 col-lg-4 mb-4">
                    <div class="card card-hover h-100">
                        <img src="<?php echo $vehicle['photo'] ? '../uploads/vehicles/' . $vehicle['photo'] : '/placeholder.svg?height=200&width=300'; ?>" 
                             class="card-img-top vehicle-photo" alt="<?php echo htmlspecialchars($vehicle['name']); ?>">
                        <div class="card-body">
                            <h5 class="card-title"><?php echo htmlspecialchars($vehicle['name']); ?></h5>
                            <p class="card-text text-muted"><?php echo htmlspecialchars($vehicle['type']); ?></p>
                            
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
                            
                            <span class="badge <?php echo $status_class; ?> status-badge mb-2">
                                <?php echo $status_text; ?>
                            </span>
                            
                            <?php if ($vehicle['status'] === 'borrowed' && $vehicle['borrower_name']): ?>
                                <p class="card-text"><small class="text-muted">
                                    Dipinjam oleh: <?php echo htmlspecialchars($vehicle['borrower_name']); ?>
                                </small></p>
                            <?php endif; ?>
                            
                            <div class="d-flex gap-2">
                                <a href="../vehicle-detail.php?id=<?php echo $vehicle['id']; ?>" 
                                   class="btn btn-outline-custom btn-sm flex-fill">
                                    <i class="bi bi-eye"></i> Detail
                                </a>
                                <a href="vehicles.php" class="btn btn-custom btn-sm flex-fill">
                                    <i class="bi bi-gear"></i> Kelola
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- Pagination -->
            <?php if ($total_pages > 1): ?>
            <nav>
                <ul class="pagination justify-content-center">
                    <li class="page-item <?php if ($page <= 1) echo 'disabled'; ?>">
                        <a class="page-link" href="?page=<?php echo $page-1; ?>&search=<?php echo urlencode($search); ?>">Previous</a>
                    </li>
                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                        <li class="page-item <?php if ($i == $page) echo 'active'; ?>">
                            <a class="page-link" href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>"><?php echo $i; ?></a>
                        </li>
                    <?php endfor; ?>
                    <li class="page-item <?php if ($page >= $total_pages) echo 'disabled'; ?>">
                        <a class="page-link" href="?page=<?php echo $page+1; ?>&search=<?php echo urlencode($search); ?>">Next</a>
                    </li>
                </ul>
            </nav>
            <?php endif; ?>
            
            <?php if (empty($vehicles)): ?>
                <div class="text-center py-5">
                    <i class="bi bi-car-front text-muted" style="font-size: 4rem;"></i>
                    <h4 class="text-muted mt-3">Tidak ada kendaraan ditemukan</h4>
                    <?php if ($search): ?>
                        <p class="text-muted">Coba ubah kata kunci pencarian Anda</p>
                        <a href="dashboard.php" class="btn btn-outline-primary">Lihat Semua Kendaraan</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include $base_path . '/includes/footer.php'; ?>
