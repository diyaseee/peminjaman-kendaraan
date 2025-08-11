<?php
$current_page = basename($_SERVER['PHP_SELF']);
?>

<?php
// Gunakan path absolut berdasarkan lokasi file ini
$base_path = dirname(__DIR__);
require_once $base_path . '/config/auth.php';
$user = getUserInfo();

// Deteksi apakah sedang di folder admin atau tidak
$current_dir = basename(dirname($_SERVER['PHP_SELF']));
$is_admin_dir = ($current_dir === 'admin');
$base_url = $is_admin_dir ? '../' : '';
?>

<!DOCTYPE html>
<html lang="id" class="h-100">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? $page_title . ' - ' : ''; ?>Sistem Peminjaman Kendaraan</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <link rel="stylesheet" href="<?php echo $base_url; ?>assets/css/style.css">
    <style>
        .navbar-brand {
            font-weight: bold;
        }
        .card-hover:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
        }
        .status-badge {
            font-size: 0.8rem;
        }
        .vehicle-photo {
            height: 200px;
            object-fit: cover;
        }
        .sidebar {
            min-height: calc(100vh - 56px);
            background-color: #f8f9fa;
        }
        .main-content {
            min-height: calc(100vh - 56px);
        }
        .custom-navbar {
            background-color: #3A7D44 !important;
        }

        .dropdown-item:active {
            background-color: #3A7D44 !important; 
            color: white !important;
        }

        html, body {
            height: 100%;
            margin: 0;
            padding: 0;
            display: flex;
            flex-direction: column;
            padding-top: 30px;
        }

        main {
            flex: 1 0 auto;
        }

        footer {
            flex-shrink: 0;
        }
    </style>
</head>
<body class="d-flex flex-column min-vh-100">
    <?php if (isLoggedIn()): ?>
    <nav class="navbar navbar-expand-lg navbar-dark custom-navbar fixed-top">
        <div class="container-fluid">
            <a class="navbar-brand" href="<?php echo $base_url; ?>dashboard.php">
                <img src="../assets/img/logo-kementerian-kehutanan.png" alt="Kehutanan Icon" style="height: 24px; vertical-align: middle; margin-right: 2px;">
                Sistem Peminjaman Kendaraan
            </a>
            
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link <?php echo ($current_page == 'dashboard.php') ? 'active' : ''; ?>" href="<?php echo $base_url; ?>dashboard.php">
                            <i class="bi bi-house"></i> Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo ($current_page == 'borrow.php') ? 'active' : ''; ?>" href="<?php echo $base_url; ?>borrow.php">
                            <i class="bi bi-plus-circle"></i> Peminjaman
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo ($current_page == 'return.php') ? 'active' : ''; ?>" href="<?php echo $base_url; ?>return.php">
                            <i class="bi bi-arrow-return-left"></i> Pengembalian
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo ($current_page == 'history.php') ? 'active' : ''; ?>" href="<?php echo $base_url; ?>history.php">
                            <i class="bi bi-clock-history"></i> Riwayat
                        </a>
                    </li>

                    <?php if (isAdmin()): ?>
                        <li class="nav-item">
                            <a class="nav-link <?php echo ($current_page == 'vehicles.php') ? 'active' : ''; ?>" href="<?php echo $base_url; ?>admin/vehicles.php">
                                <i class="bi bi-gear"></i> Kelola Kendaraan
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo ($current_page == 'reports.php') ? 'active' : ''; ?>" href="<?php echo $base_url; ?>admin/reports.php">
                                <i class="bi bi-file-earmark-text"></i> Laporan
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>

                <ul class="navbar-nav">
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
                            <i class="bi bi-person-circle"></i> <?php echo htmlspecialchars($user['name']); ?>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="<?php echo $base_url; ?>profile.php">
                                <i class="bi bi-person"></i> Profile
                            </a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="<?php echo $base_url; ?>logout.php">
                                <i class="bi bi-box-arrow-right"></i> Logout
                            </a></li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </nav>
    <?php endif; ?>

    <div class="content-wrapper"></div>