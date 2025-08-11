<?php
require_once 'config/database.php';
require_once 'config/auth.php';

requireLogin();

// Jika admin, redirect ke dashboard admin
if (isAdmin()) {
    header('Location: admin/dashboard.php');
    exit();
}

$page_title = 'Dashboard';

// Get search parameter
$search = $_GET['search'] ?? '';

// Pagination setup
$limit = 6; // jumlah kendaraan per halaman
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int) $_GET['page'] : 1;
$offset = ($page - 1) * $limit;

// Hitung total kendaraan sesuai pencarian
$count_query = "SELECT COUNT(*) FROM vehicles";
$count_params = [];

if ($search) {
    $count_query .= " WHERE name LIKE ?";
    $count_params[] = "%$search%";
}

$stmt = $pdo->prepare($count_query);
$stmt->execute($count_params);
$total_vehicles = $stmt->fetchColumn();
$total_pages = ceil($total_vehicles / $limit);

// Build query kendaraan
$query = "SELECT v.*, u.full_name as borrower_name 
          FROM vehicles v 
          LEFT JOIN borrowings b ON v.id = b.vehicle_id AND b.status = 'active'
          LEFT JOIN users u ON b.user_id = u.id";

$params = [];
if ($search) {
    $query .= " WHERE v.name LIKE ?";
    $params[] = "%$search%";
}

$query .= " ORDER BY v.name LIMIT ? OFFSET ?";
$params[] = $limit;
$params[] = $offset;

$stmt = $pdo->prepare($query);
foreach ($params as $key => $value) {
    $stmt->bindValue($key+1, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
}
$stmt->execute();
$vehicles = $stmt->fetchAll();

// Get statistics
$stats_query = "SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN status = 'available' THEN 1 ELSE 0 END) as available,
    SUM(CASE WHEN status = 'borrowed' THEN 1 ELSE 0 END) as borrowed,
    SUM(CASE WHEN status = 'maintenance' THEN 1 ELSE 0 END) as maintenance
    FROM vehicles";
$stats = $pdo->query($stats_query)->fetch();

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
            <div class="d-flex justify-content-between align-items-center py-3">
                <h2>Selamat datang, <?php echo htmlspecialchars($user['name']); ?>!</h2>
                <a href="borrow.php" class="btn btn-custom">
                    <i class="bi bi-plus-circle"></i> Pinjam Kendaraan
                </a>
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
                                <a href="vehicle-detail.php?id=<?php echo $vehicle['id']; ?>" 
                                   class="btn btn-outline-custom btn-sm flex-fill">
                                    <i class="bi bi-eye"></i> Detail
                                </a>
                                <?php if ($vehicle['status'] === 'available'): ?>
                                    <a href="borrow.php?vehicle_id=<?php echo $vehicle['id']; ?>" 
                                       class="btn btn-custom btn-sm flex-fill">
                                        <i class="bi bi-plus-circle"></i> Pinjam
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- Pagination -->
            <?php if ($total_pages > 1): ?>
            <nav aria-label="Page navigation">
                <ul class="pagination justify-content-center">
                    <!-- Tombol Previous -->
                    <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                        <a class="page-link" href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>">Previous</a>
                    </li>

                    <!-- Nomor Halaman Smart -->
                    <?php
                    $range = 2; // jumlah nomor di kiri & kanan halaman aktif
                    $start = max(1, $page - $range);
                    $end = min($total_pages, $page + $range);

                    if ($start > 1) {
                        echo '<li class="page-item"><a class="page-link" href="?page=1&search=' . urlencode($search) . '">1</a></li>';
                        if ($start > 2) echo '<li class="page-item disabled"><span class="page-link">...</span></li>';
                    }

                    for ($i = $start; $i <= $end; $i++) {
                        echo '<li class="page-item ' . ($i == $page ? 'active' : '') . '">
                                <a class="page-link" href="?page=' . $i . '&search=' . urlencode($search) . '">' . $i . '</a>
                              </li>';
                    }

                    if ($end < $total_pages) {
                        if ($end < $total_pages - 1) echo '<li class="page-item disabled"><span class="page-link">...</span></li>';
                        echo '<li class="page-item"><a class="page-link" href="?page=' . $total_pages . '&search=' . urlencode($search) . '">' . $total_pages . '</a></li>';
                    }
                    ?>

                    <!-- Tombol Next -->
                    <li class="page-item <?php echo $page >= $total_pages ? 'disabled' : ''; ?>">
                        <a class="page-link" href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>">Next</a>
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

<?php include 'includes/footer.php'; ?>
