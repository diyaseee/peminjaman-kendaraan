<?php
// Set base path
$base_path = dirname(__DIR__);
require_once $base_path . '/config/database.php';
require_once $base_path . '/config/auth.php';

requireAdmin();

$page_title = 'Kelola Kendaraan';
$error = '';
$success = '';

// Handle form submissions
if ($_POST) {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add') {
        $name = trim($_POST['name'] ?? '');
        $type = trim($_POST['type'] ?? '');
        $license_plate = trim($_POST['license_plate'] ?? '');
        $condition_description = trim($_POST['condition_description'] ?? '');
        $jenis_bmn = trim($_POST['jenis_bmn'] ?? '');
        $kode_satker = trim($_POST['kode_satker'] ?? '');
        $nama_satker = trim($_POST['nama_satker'] ?? '');
        $kode_kendaraan = trim($_POST['kode_kendaraan'] ?? '');
        $nup = trim($_POST['nup'] ?? '');
        $merk_kendaraan = trim($_POST['merk_kendaraan'] ?? '');
        $tanggal_perolehan = $_POST['tanggal_perolehan'] ?? '';
        $status = $_POST['status'] ?? 'available';
        
        if (empty($name) || empty($type) || empty($license_plate) || empty($kode_satker) || empty($kode_kendaraan) || empty($nup)) {
            $_SESSION['error'] = 'Nama, tipe, plat nomor, kode satker, kode kendaraan, dan NUP harus diisi';
        } else {
            // Check if license plate already exists
            $stmt = $pdo->prepare("SELECT id FROM vehicles WHERE license_plate = ?");
            $stmt->execute([$license_plate]);
            
            if ($stmt->fetch()) {
                $_SESSION['error'] = 'Plat nomor sudah terdaftar';
            } else {
                // Check if kode_kendaraan already exists
                $stmt = $pdo->prepare("SELECT id FROM vehicles WHERE kode_kendaraan = ?");
                $stmt->execute([$kode_kendaraan]);
                
                if ($stmt->fetch()) {
                    $_SESSION['error'] = 'Kode kendaraan sudah terdaftar';
                } else {
                    // Check if NUP already exists
                    $stmt = $pdo->prepare("SELECT id FROM vehicles WHERE nup = ?");
                    $stmt->execute([$nup]);
                    
                    if ($stmt->fetch()) {
                        $_SESSION['error'] = 'NUP sudah terdaftar';
                    } else {
                        // Handle photo upload
                        $photo = '';
                        if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
                            $upload_dir = $base_path . '/uploads/vehicles/';
                            if (!is_dir($upload_dir)) {
                                mkdir($upload_dir, 0777, true);
                            }
                            
                            $file_extension = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
                            $photo = 'vehicle_' . time() . '_' . uniqid() . '.' . $file_extension;
                            
                            if (!move_uploaded_file($_FILES['photo']['tmp_name'], $upload_dir . $photo)) {
                                $_SESSION['error'] = 'Gagal mengupload foto';
                            }
                        }
                        
                        if (!isset($_SESSION['error'])) {
                            try {
                                $stmt = $pdo->prepare("INSERT INTO vehicles (name, type, license_plate, condition_description, jenis_bmn, kode_satker, nama_satker, kode_kendaraan, nup, merk_kendaraan, tanggal_perolehan, photo, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                                $stmt->execute([$name, $type, $license_plate, $condition_description, $jenis_bmn, $kode_satker, $nama_satker, $kode_kendaraan, $nup, $merk_kendaraan, $tanggal_perolehan, $photo, $status]);
                                $_SESSION['success'] = 'Kendaraan berhasil ditambahkan!';
                            } catch (Exception $e) {
                                $_SESSION['error'] = 'Terjadi kesalahan saat menambahkan kendaraan';
                            }
                        }
                    }
                }
            }
        }
        
        // Redirect to prevent form resubmission
        header('Location: vehicles.php');
        exit();
    }
    
    elseif ($action === 'edit') {
        $id = $_POST['id'] ?? '';
        $name = trim($_POST['name'] ?? '');
        $type = trim($_POST['type'] ?? '');
        $license_plate = trim($_POST['license_plate'] ?? '');
        $condition_description = trim($_POST['condition_description'] ?? '');
        $jenis_bmn = trim($_POST['jenis_bmn'] ?? '');
        $kode_satker = trim($_POST['kode_satker'] ?? '');
        $nama_satker = trim($_POST['nama_satker'] ?? '');
        $kode_kendaraan = trim($_POST['kode_kendaraan'] ?? '');
        $nup = trim($_POST['nup'] ?? '');
        $merk_kendaraan = trim($_POST['merk_kendaraan'] ?? '');
        $tanggal_perolehan = $_POST['tanggal_perolehan'] ?? '';
        $status = $_POST['status'] ?? 'available';
        
        if (empty($name) || empty($type) || empty($license_plate) || empty($kode_satker) || empty($kode_kendaraan) || empty($nup)) {
            $_SESSION['error'] = 'Nama, tipe, plat nomor, kode satker, kode kendaraan, dan NUP harus diisi';
        } else {
            // Check if license plate already exists for other vehicles
            $stmt = $pdo->prepare("SELECT id FROM vehicles WHERE license_plate = ? AND id != ?");
            $stmt->execute([$license_plate, $id]);
            
            if ($stmt->fetch()) {
                $_SESSION['error'] = 'Plat nomor sudah digunakan kendaraan lain';
            } else {
                // Check if kode_kendaraan already exists for other vehicles
                $stmt = $pdo->prepare("SELECT id FROM vehicles WHERE kode_kendaraan = ? AND id != ?");
                $stmt->execute([$kode_kendaraan, $id]);
                
                if ($stmt->fetch()) {
                    $_SESSION['error'] = 'Kode kendaraan sudah digunakan kendaraan lain';
                } else {
                    // Check if NUP already exists for other vehicles
                    $stmt = $pdo->prepare("SELECT id FROM vehicles WHERE nup = ? AND id != ?");
                    $stmt->execute([$nup, $id]);
                    
                    if ($stmt->fetch()) {
                        $_SESSION['error'] = 'NUP sudah digunakan kendaraan lain';
                    } else {
                        // Get current photo
                        $stmt = $pdo->prepare("SELECT photo FROM vehicles WHERE id = ?");
                        $stmt->execute([$id]);
                        $current_vehicle = $stmt->fetch();
                        $photo = $current_vehicle['photo'];
                        
                        // Handle new photo upload
                        if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
                            $upload_dir = $base_path . '/uploads/vehicles/';
                            if (!is_dir($upload_dir)) {
                                mkdir($upload_dir, 0777, true);
                            }
                            
                            // Delete old photo
                            if ($photo && file_exists($upload_dir . $photo)) {
                                unlink($upload_dir . $photo);
                            }
                            
                            $file_extension = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
                            $photo = 'vehicle_' . time() . '_' . uniqid() . '.' . $file_extension;
                            
                            if (!move_uploaded_file($_FILES['photo']['tmp_name'], $upload_dir . $photo)) {
                                $_SESSION['error'] = 'Gagal mengupload foto';
                            }
                        }
                        
                        if (!isset($_SESSION['error'])) {
                            try {
                                $stmt = $pdo->prepare("UPDATE vehicles SET name = ?, type = ?, license_plate = ?, condition_description = ?, jenis_bmn = ?, kode_satker = ?, nama_satker = ?, kode_kendaraan = ?, nup = ?, merk_kendaraan = ?, tanggal_perolehan = ?, photo = ?, status = ? WHERE id = ?");
                                $stmt->execute([$name, $type, $license_plate, $condition_description, $jenis_bmn, $kode_satker, $nama_satker, $kode_kendaraan, $nup, $merk_kendaraan, $tanggal_perolehan, $photo, $status, $id]);
                                $_SESSION['success'] = 'Kendaraan berhasil diperbarui!';
                            } catch (Exception $e) {
                                $_SESSION['error'] = 'Terjadi kesalahan saat memperbarui kendaraan';
                            }
                        }
                    }
                }
            }
        }
        
        // Redirect to prevent form resubmission
        header('Location: vehicles.php');
        exit();
    }
    
    elseif ($action === 'delete') {
        $id = $_POST['id'] ?? '';
        
        if (empty($id)) {
            $_SESSION['error'] = 'ID kendaraan tidak valid';
        } else {
            // Check if vehicle is currently borrowed
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM borrowings WHERE vehicle_id = ? AND status = 'active'");
            $stmt->execute([$id]);
            $active_borrowings = $stmt->fetchColumn();
            
            if ($active_borrowings > 0) {
                $_SESSION['error'] = 'Tidak dapat menghapus kendaraan yang sedang dipinjam';
            } else {
                try {
                    // Get photo to delete
                    $stmt = $pdo->prepare("SELECT photo FROM vehicles WHERE id = ?");
                    $stmt->execute([$id]);
                    $vehicle = $stmt->fetch();
                    
                    // Delete vehicle
                    $stmt = $pdo->prepare("DELETE FROM vehicles WHERE id = ?");
                    $stmt->execute([$id]);
                    
                    // Delete photo file if exists
                    if ($vehicle && $vehicle['photo'] && file_exists($base_path . '/uploads/vehicles/' . $vehicle['photo'])) {
                        unlink($base_path . '/uploads/vehicles/' . $vehicle['photo']);
                    }
                    
                    $_SESSION['success'] = 'Kendaraan berhasil dihapus!';
                } catch (Exception $e) {
                    $_SESSION['error'] = 'Terjadi kesalahan saat menghapus kendaraan: ' . $e->getMessage();
                }
            }
        }
        
        // Redirect to prevent form resubmission
        header('Location: vehicles.php');
        exit();
    }
}

// Get flash messages from session
if (isset($_SESSION['error'])) {
    $error = $_SESSION['error'];
    unset($_SESSION['error']);
}

if (isset($_SESSION['success'])) {
    $success = $_SESSION['success'];
    unset($_SESSION['success']);
}

// Get search and filter parameters with pagination
$search = $_GET['search'] ?? '';
$status_filter = $_GET['status'] ?? '';

// Query with search only by vehicle name
$query = "SELECT * FROM vehicles";
$params = [];
$where_conditions = [];

if ($search) {
    $where_conditions[] = "name LIKE ?";
    $params[] = "%$search%";
}

if ($status_filter) {
    $where_conditions[] = "status = ?";
    $params[] = $status_filter;
}

if (!empty($where_conditions)) {
    $query .= " WHERE " . implode(" AND ", $where_conditions);
}

$query .= " ORDER BY name";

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

include $base_path . '/includes/header.php';
?>

<style>
    input:focus {
        border-color: #3A7D44 !important;
        box-shadow: 0 0 0 0.25rem rgba(58, 125, 68, 0.25);
        outline: none;
    }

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

    .table-sm td {
        padding: 0.5rem 0.25rem;
        vertical-align: top;
    }

    .table-responsive {
        font-size: 0.875rem;
    }

    /* Tooltip untuk text yang terpotong */
    [data-bs-toggle="tooltip"] {
        cursor: help;
        border-bottom: 1px dotted #999;
    }
</style>

<div class="container-fluid mb-5">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center py-3">
                <h2><i class="bi bi-gear"></i> Kelola Kendaraan</h2>
                <button class="btn btn-custom" data-bs-toggle="modal" data-bs-target="#addVehicleModal">
                    <i class="bi bi-plus-circle"></i> Tambah Kendaraan
                </button>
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
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <!-- Statistics Cards -->
            <div class="row mb-4">
                <div class="col-md-3">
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
                <div class="col-md-3">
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
                <div class="col-md-3">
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
                <div class="col-md-3">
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
            
            <!-- Search and Filter -->
            <div class="card mb-4">
                <div class="card-body">
                    <form method="GET" class="row g-3">
                        <div class="col-md-6">
                            <input type="text" class="form-control" name="search" 
                                   placeholder="Cari kendaraan berdasarkan nama..." 
                                   value="<?php echo htmlspecialchars($search); ?>">
                        </div>
                        <div class="col-md-4">
                            <select class="form-select" name="status">
                                <option value="">Semua Status</option>
                                <option value="available" <?php echo $status_filter === 'available' ? 'selected' : ''; ?>>Tersedia</option>
                                <option value="borrowed" <?php echo $status_filter === 'borrowed' ? 'selected' : ''; ?>>Dipinjam</option>
                                <option value="maintenance" <?php echo $status_filter === 'maintenance' ? 'selected' : ''; ?>>Perawatan</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-outline-custom w-100">
                                <i class="bi bi-search"></i> Filter
                            </button>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- Vehicles Table -->
            <div class="card">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover table-sm">
                            <thead>
                                <tr>
                                    <th style="width: 80px;">Foto</th>
                                    <th>Kendaraan</th>
                                    <th>BMN Info</th>
                                    <th>Satker</th>
                                    <th>Kode & NUP</th>
                                    <th>Tanggal Perolehan</th>
                                    <th>Kondisi</th>
                                    <th>Status</th>
                                    <th style="width: 100px;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($vehicles as $vehicle): ?>
                                <tr>
                                    <td>
                                        <img src="<?php echo $vehicle['photo'] ? '../uploads/vehicles/' . $vehicle['photo'] : '/placeholder.svg?height=60&width=80'; ?>" 
                                             class="rounded" style="width: 60px; height: 40px; object-fit: cover;" 
                                             alt="<?php echo htmlspecialchars($vehicle['name']); ?>">
                                    </td>
                                    <td>
                                        <div>
                                            <strong><?php echo htmlspecialchars($vehicle['name']); ?></strong>
                                            <?php if ($vehicle['merk_kendaraan']): ?>
                                                <br><small style="color: #34699A"><?php echo htmlspecialchars($vehicle['merk_kendaraan']); ?></small>
                                            <?php endif; ?>
                                            <br><small style="color: #3A7D44"><?php echo htmlspecialchars($vehicle['type']); ?></small>
                                            <br><small><?php echo htmlspecialchars($vehicle['license_plate']); ?></small>
                                        </div>
                                    </td>
                                    <td><small>
                                            <strong>Jenis BMN:</strong><br>
                                            <?php echo htmlspecialchars($vehicle['jenis_bmn'] ?? '-'); ?>
                                        </small></td>
                                    <td><small>
                                            <strong>Kode:</strong><br><?php echo htmlspecialchars($vehicle['kode_satker'] ?? '-'); ?><br>
                                            <strong>Nama:</strong><br>
                                            <?php 
                                            $nama_satker = $vehicle['nama_satker'] ?? '-';
                                            echo htmlspecialchars(strlen($nama_satker) > 30 ? substr($nama_satker, 0, 30) . '...' : $nama_satker); 
                                            ?>
                                        </small></td>
                                    <td><small>
                                            <strong>Kode:</strong> <?php echo htmlspecialchars($vehicle['kode_kendaraan'] ?? '-'); ?><br>
                                            <strong>NUP:</strong> <?php echo htmlspecialchars($vehicle['nup'] ?? '-'); ?>
                                        </small>
                                    </td>
                                    <td>
                                        <small>
                                            <?php 
                                            if ($vehicle['tanggal_perolehan']) {
                                                echo date('d/m/Y', strtotime($vehicle['tanggal_perolehan']));
                                            } else {
                                                echo '<span class="text-muted">-</span>';
                                            }
                                            ?>
                                        </small>
                                    </td>
                                    <td>
                                        <small>
                                            <?php 
                                            $kondisi = $vehicle['condition_description'] ?? '-';
                                            if ($kondisi && $kondisi !== '-') {
                                                echo '<span title="' . htmlspecialchars($kondisi) . '">';
                                                echo htmlspecialchars(strlen($kondisi) > 20 ? substr($kondisi, 0, 20) . '...' : $kondisi);
                                                echo '</span>';
                                            } else {
                                                echo '<span class="text-muted">-</span>';
                                            }
                                            ?>
                                        </small></td>
                                    <td>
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
                                        <span class="badge <?php echo $status_class; ?> small">
                                            <?php echo $status_text; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="btn-group" role="group">
                                            <button class="btn btn-outline-custom btn-sm btn-edit" 
                                                    data-vehicle='<?php echo htmlspecialchars(json_encode($vehicle)); ?>'
                                                    title="Edit">
                                                <i class="bi bi-pencil"></i>
                                            </button>
                                            <button class="btn btn-outline-danger btn-sm btn-delete" 
                                                    data-id="<?php echo $vehicle['id']; ?>" 
                                                    data-name="<?php echo htmlspecialchars($vehicle['name']); ?>"
                                                    data-type="<?php echo htmlspecialchars($vehicle['type']); ?>"
                                                    title="Hapus">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                        
                        <?php if (empty($vehicles)): ?>
                            <div class="text-center py-5">
                                <i class="bi bi-car-front text-muted" style="font-size: 4rem;"></i>
                                <h4 class="text-muted mt-3">Tidak ada kendaraan ditemukan</h4>
                                <?php if ($search || $status_filter): ?>
                                    <p class="text-muted">Coba ubah filter pencarian Anda</p>
                                    <a href="vehicles.php" class="btn btn-outline-primary">Reset Filter</a>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Add Vehicle Modal -->
<div class="modal fade" id="addVehicleModal" tabindex="-1">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-plus-circle"></i> Tambah Kendaraan Baru</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" enctype="multipart/form-data">
                <div class="modal-body">
                    <input type="hidden" name="action" value="add">
                    
                    <!-- Informasi Dasar -->
                    <h6 class="text mb-3" style="color: #3A7D44">Informasi Dasar Kendaraan</h6>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="add_name" class="form-label">Nama Kendaraan <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="add_name" name="name" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="add_type" class="form-label">Tipe Kendaraan <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="add_type" name="type" required>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="add_merk_kendaraan" class="form-label">Merk Kendaraan <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="add_merk_kendaraan" name="merk_kendaraan" 
                                       placeholder="Toyota, Honda, dll" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="add_license_plate" class="form-label">Plat Nomor <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="add_license_plate" name="license_plate" 
                                       placeholder="B 1234 ABC" required>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Informasi BMN -->
                    <h6 class="text mb-3 mt-4" style="color: #3A7D44">Informasi BMN</h6>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="add_jenis_bmn" class="form-label">Jenis BMN <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="add_jenis_bmn" name="jenis_bmn" 
                                       placeholder="Alat Angkutan Bermotor" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="add_tanggal_perolehan" class="form-label">Tanggal Perolehan <span class="text-danger">*</span></label>
                                <input type="date" class="form-control" id="add_tanggal_perolehan" name="tanggal_perolehan" required>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label for="add_kode_satker" class="form-label">Kode Satker <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="add_kode_satker" name="kode_satker" 
                                       placeholder="123456AB" required>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label for="add_kode_kendaraan" class="form-label">Kode Kendaraan <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="add_kode_kendaraan" name="kode_kendaraan" 
                                       placeholder="1001" required>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label for="add_nup" class="form-label">NUP <span class="text-danger">*</span></label>
                                <input type="number" class="form-control" id="add_nup" name="nup" 
                                       placeholder="2001" required>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="add_nama_satker" class="form-label">Nama Satker <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="add_nama_satker" name="nama_satker" 
                               placeholder="Sekretariat BLI" required>
                    </div>
                    
                    <!-- Informasi Tambahan -->
                    <h6 class="text mb-3 mt-4" style="color: #3A7D44">Informasi Tambahan</h6>
                    <div class="row">
                        <div class="col-md-8">
                            <div class="mb-3">
                                <label for="add_condition_description" class="form-label">Deskripsi Kondisi <span class="text-danger">*</span></label>
                                <textarea class="form-control" id="add_condition_description" name="condition_description" 
                                          rows="3" placeholder="Jelaskan kondisi kendaraan..." required></textarea>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label for="add_status" class="form-label">Status <span class="text-danger">*</span></label>
                                <select class="form-select" id="add_status" name="status" required>
                                    <option value="available">Tersedia</option>
                                    <option value="maintenance">Perawatan</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="add_photo" class="form-label">Foto Kendaraan <span class="text-danger">*</span></label>
                        <input type="file" class="form-control" id="add_photo" name="photo" accept="image/*" required>
                        <div class="form-text">Format: JPG, PNG, GIF. Maksimal 5MB</div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-custom">
                        <i class="bi bi-check-circle"></i> Tambah Kendaraan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Vehicle Modal -->
<div class="modal fade" id="editVehicleModal" tabindex="-1">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-pencil"></i> Edit Kendaraan</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" enctype="multipart/form-data">
                <div class="modal-body">
                    <input type="hidden" name="action" value="edit">
                    <input type="hidden" name="id" id="edit_id">
                    
                    <!-- Informasi Dasar -->
                    <h6 class="text mb-3" style="color: #3A7D44;">Informasi Dasar Kendaraan</h6>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="edit_name" class="form-label">Nama Kendaraan <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="edit_name" name="name" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="edit_type" class="form-label">Tipe Kendaraan <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="edit_type" name="type" 
                                       placeholder="Sedan, SUV, MPV, Hatchback, Pickup, Van, dll" required>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="edit_merk_kendaraan" class="form-label">Merk Kendaraan <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="edit_merk_kendaraan" name="merk_kendaraan" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="edit_license_plate" class="form-label">Plat Nomor <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="edit_license_plate" name="license_plate" required>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Informasi BMN -->
                    <h6 class="text mb-3 mt-4" style="color: #3A7D44;">Informasi BMN</h6>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="edit_jenis_bmn" class="form-label">Jenis BMN <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="edit_jenis_bmn" name="jenis_bmn" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="edit_tanggal_perolehan" class="form-label">Tanggal Perolehan <span class="text-danger">*</span></label>
                                <input type="date" class="form-control" id="edit_tanggal_perolehan" name="tanggal_perolehan" required>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label for="edit_kode_satker" class="form-label">Kode Satker <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="edit_kode_satker" name="kode_satker" required>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label for="edit_kode_kendaraan" class="form-label">Kode Kendaraan <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="edit_kode_kendaraan" name="kode_kendaraan" required>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label for="edit_nup" class="form-label">NUP <span class="text-danger">*</span></label>
                                <input type="number" class="form-control" id="edit_nup" name="nup" required>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="edit_nama_satker" class="form-label">Nama Satker <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="edit_nama_satker" name="nama_satker" required>
                    </div>
                    
                    <!-- Informasi Tambahan -->
                    <h6 class="text mb-3 mt-4" style="color: #3A7D44;">Informasi Tambahan</h6>
                    <div class="row">
                        <div class="col-md-8">
                            <div class="mb-3">
                                <label for="edit_condition_description" class="form-label">Deskripsi Kondisi <span class="text-danger">*</span></label>
                                <textarea class="form-control" id="edit_condition_description" name="condition_description" rows="3" required></textarea>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label for="edit_status" class="form-label">Status <span class="text-danger">*</span></label>
                                <select class="form-select" id="edit_status" name="status" required>
                                    <option value="available">Tersedia</option>
                                    <option value="maintenance">Perawatan</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="edit_photo" class="form-label">Foto Kendaraan</label>
                        <input type="file" class="form-control" id="edit_photo" name="photo" accept="image/*">
                        <div id="current_photo_preview" class="mt-2"></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-custom">
                        <i class="bi bi-check-circle"></i> Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div class="modal fade" id="deleteVehicleModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title text"><i class="bi bi-exclamation-triangle"></i> Konfirmasi Hapus</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>Apakah Anda yakin ingin menghapus kendaraan <strong id="delete_vehicle_type"></strong>?</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <form method="POST" style="display: inline;" id="deleteForm">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" id="delete_vehicle_id">
                    <button type="submit" class="btn btn-danger" id="confirm_delete_btn">
                        <i class="bi bi-trash"></i> Hapus
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Use event delegation for edit buttons
    document.addEventListener('click', function(e) {
        if (e.target.closest('.btn-edit')) {
            const btn = e.target.closest('.btn-edit');
            const vehicle = JSON.parse(btn.getAttribute('data-vehicle'));
            
            // Fill basic info
            document.getElementById('edit_id').value = vehicle.id;
            document.getElementById('edit_name').value = vehicle.name;
            document.getElementById('edit_type').value = vehicle.type;
            document.getElementById('edit_license_plate').value = vehicle.license_plate;
            document.getElementById('edit_condition_description').value = vehicle.condition_description || '';
            document.getElementById('edit_status').value = vehicle.status;
            
            // Fill new BMN fields
            document.getElementById('edit_jenis_bmn').value = vehicle.jenis_bmn || '';
            document.getElementById('edit_kode_satker').value = vehicle.kode_satker || '';
            document.getElementById('edit_nama_satker').value = vehicle.nama_satker || '';
            document.getElementById('edit_kode_kendaraan').value = vehicle.kode_kendaraan || '';
            document.getElementById('edit_nup').value = vehicle.nup || '';
            document.getElementById('edit_merk_kendaraan').value = vehicle.merk_kendaraan || '';
            document.getElementById('edit_tanggal_perolehan').value = vehicle.tanggal_perolehan || '';
            
            // Show current photo if exists
            const photoPreview = document.getElementById('current_photo_preview');
            if (vehicle.photo) {
                photoPreview.innerHTML = `
                    <small class="text-muted">Foto saat ini:</small><br>
                    <img src="../uploads/vehicles/${vehicle.photo}" class="img-thumbnail" style="max-width: 200px;">
                `;
            } else {
                photoPreview.innerHTML = '<small class="text-muted">Belum ada foto</small>';
            }
            
            const modal = new bootstrap.Modal(document.getElementById('editVehicleModal'));
            modal.show();
        }
        
        // Use event delegation for delete buttons
        if (e.target.closest('.btn-delete')) {
            const btn = e.target.closest('.btn-delete');
            const id = btn.getAttribute('data-id');
            const type = btn.getAttribute('data-type');
            
            document.getElementById('delete_vehicle_id').value = id;
            document.getElementById('delete_vehicle_type').textContent = type;
            
            const modal = new bootstrap.Modal(document.getElementById('deleteVehicleModal'));
            modal.show();
        }
    });
    
    // Auto-uppercase license plate
    document.getElementById('add_license_plate').addEventListener('input', function() {
        this.value = this.value.toUpperCase();
    });
    
    document.getElementById('edit_license_plate').addEventListener('input', function() {
        this.value = this.value.toUpperCase();
    });

    // Initialize tooltips for truncated text
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'))
    var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl)
    })
});
</script>

<?php include $base_path . '/includes/footer.php'; ?>
