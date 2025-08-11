<?php
// Set base path
$base_path = dirname(__DIR__);
require_once $base_path . '/config/database.php';
require_once $base_path . '/config/auth.php';

requireAdmin();

$page_title = 'Laporan Peminjaman';

// Get date range from form
$start_date = $_GET['start_date'] ?? date('Y-m-01'); // First day of current month
$end_date = $_GET['end_date'] ?? date('Y-m-d'); // Today
$export = $_GET['export'] ?? '';

// Get borrowing data with vehicle details
$stmt = $pdo->prepare("
    SELECT b.*, v.name as vehicle_name, v.license_plate, v.merk_kendaraan, v.kode_kendaraan, v.nup, u.full_name as borrower_name
    FROM borrowings b
    JOIN vehicles v ON b.vehicle_id = v.id
    JOIN users u ON b.user_id = u.id
    WHERE DATE(b.borrow_date) BETWEEN ? AND ?
    ORDER BY b.borrow_date DESC
");
$stmt->execute([$start_date, $end_date]);
$borrowings = $stmt->fetchAll();

// Get statistics
$stats_stmt = $pdo->prepare("
    SELECT 
        COUNT(*) as total_borrowings,
        COUNT(CASE WHEN status = 'completed' THEN 1 END) as completed_borrowings,
        COUNT(CASE WHEN status = 'active' THEN 1 END) as active_borrowings
    FROM borrowings 
    WHERE DATE(borrow_date) BETWEEN ? AND ?
");
$stats_stmt->execute([$start_date, $end_date]);
$stats = $stats_stmt->fetch();

// Export to CSV
if ($export === 'csv') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="laporan_peminjaman_' . $start_date . '_to_' . $end_date . '.csv"');
    
    $output = fopen('php://output', 'w');
    
    // CSV Headers with new vehicle fields
    fputcsv($output, [
        'Tanggal Pinjam',
        'Tanggal Kembali',
        'Nama Kendaraan',
        'Merk Kendaraan',
        'Plat Nomor',
        'Kode Kendaraan',
        'NUP',
        'Peminjam',
        'Tujuan',
        'Status',
        'Kondisi Pengembalian'
    ]);
    
    // CSV Data
    foreach ($borrowings as $borrowing) {
        fputcsv($output, [
            date('d/m/Y H:i', strtotime($borrowing['borrow_date'])),
            $borrowing['return_date'] ? date('d/m/Y H:i', strtotime($borrowing['return_date'])) : '-',
            $borrowing['vehicle_name'],
            $borrowing['merk_kendaraan'] ?? '-',
            $borrowing['license_plate'],
            $borrowing['kode_kendaraan'] ?? '-',
            $borrowing['nup'] ?? '-',
            $borrowing['borrower_name'],
            $borrowing['purpose'],
            $borrowing['status'] === 'active' ? 'Aktif' : 'Selesai',
            $borrowing['return_condition'] ?? '-'
        ]);
    }
    
    fclose($output);
    exit();
}

include $base_path . '/includes/header.php';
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

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center py-3">
                <h2><i class="bi bi-file-earmark-text"></i> Laporan Peminjaman</h2>
            </div>
            
            <!-- Filter Form -->
            <div class="card mb-4">
                <div class="card-body">
                    <form method="GET" class="row g-3">
                        <div class="col-md-5">
                            <label for="start_date" class="form-label">Tanggal Mulai</label>
                            <input type="date" class="form-control" id="start_date" name="start_date" 
                                   value="<?php echo $start_date; ?>" required>
                        </div>
                        <div class="col-md-5">
                            <label for="end_date" class="form-label">Tanggal Akhir</label>
                            <input type="date" class="form-control" id="end_date" name="end_date" 
                                   value="<?php echo $end_date; ?>" required>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">&nbsp;</label>
                            <div class="d-flex gap-2">
                                <button type="submit" class="btn btn-custom flex-fill">
                                    <i class="bi bi-search"></i> Filter
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- Statistics -->
            <div class="row mb-4">
                <div class="col-md-4">
                    <div class="card text-center">
                        <div class="card-body">
                            <h4 class="text" style="color: #E14434;"><?php echo $stats['total_borrowings']; ?></h4>
                            <small class="text-muted">Total Peminjaman</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card text-center">
                        <div class="card-body">
                            <h4 class="text" style="color: #3A7D44;"><?php echo $stats['completed_borrowings']; ?></h4>
                            <small class="text-muted">Selesai</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card text-center">
                        <div class="card-body">
                            <h4 class="text" style="color: #FFBC4C;"><?php echo $stats['active_borrowings']; ?></h4>
                            <small class="text-muted">Aktif</small>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Report Table -->
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">
                        Laporan Periode: <?php echo date('d/m/Y', strtotime($start_date)); ?> - <?php echo date('d/m/Y', strtotime($end_date)); ?>
                    </h5>
                    <a href="?start_date=<?php echo $start_date; ?>&end_date=<?php echo $end_date; ?>&export=csv" 
                       class="btn btn-custom btn-sm">
                        <i class="bi bi-file-earmark-spreadsheet"></i> Download CSV
                    </a>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Tanggal Pinjam</th>
                                    <th>Tanggal Kembali</th>
                                    <th>Kendaraan</th>
                                    <th>Kode/NUP</th>
                                    <th>Peminjam</th>
                                    <th>Tujuan</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($borrowings as $borrowing): ?>
                                <tr>
                                    <td><?php echo date('d/m/Y H:i', strtotime($borrowing['borrow_date'])); ?></td>
                                    <td>
                                        <?php if ($borrowing['return_date']): ?>
                                            <?php echo date('d/m/Y H:i', strtotime($borrowing['return_date'])); ?>
                                        <?php else: ?>
                                            <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($borrowing['vehicle_name']); ?></strong><br>
                                        <small class="text-muted">
                                            <?php echo htmlspecialchars($borrowing['merk_kendaraan'] ?? '-'); ?> • 
                                            <?php echo htmlspecialchars($borrowing['license_plate']); ?>
                                        </small>
                                    </td>
                                    <td>
                                        <small>
                                            <strong>Kode:</strong> <?php echo htmlspecialchars($borrowing['kode_kendaraan'] ?? '-'); ?><br>
                                            <strong>NUP:</strong> <?php echo htmlspecialchars($borrowing['nup'] ?? '-'); ?>
                                        </small>
                                    </td>
                                    <td><?php echo htmlspecialchars($borrowing['borrower_name']); ?></td>
                                    <td>
                                        <span data-bs-toggle="tooltip" title="<?php echo htmlspecialchars($borrowing['purpose']); ?>">
                                            <?php echo htmlspecialchars(substr($borrowing['purpose'], 0, 50)) . (strlen($borrowing['purpose']) > 50 ? '...' : ''); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($borrowing['status'] === 'active'): ?>
                                            <span class="badge bg-custom-active">Aktif</span>
                                        <?php else: ?>
                                            <span class="badge bg-custom-done">Selesai</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                        
                        <?php if (empty($borrowings)): ?>
                            <div class="text-center py-5">
                                <i class="bi bi-file-earmark-text text-muted" style="font-size: 4rem;"></i>
                                <h4 class="text-muted mt-3">Tidak ada data peminjaman</h4>
                                <p class="text-muted">Pada periode yang dipilih</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Initialize tooltips
var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'))
var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
    return new bootstrap.Tooltip(tooltipTriggerEl)
})
</script>

<?php include $base_path . '/includes/footer.php'; ?>
