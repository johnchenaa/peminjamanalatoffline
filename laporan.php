<?php
session_start();
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] != 'admin' && $_SESSION['role'] != 'petugas')) {
    header("Location: dashboard.php");
    exit();
}
require_once 'config/database.php';

// Cek apakah ada filter aktif
$has_filter = isset($_POST['filter']) || isset($_GET['reset']);
$filter_active = false;

$filter_query = "SELECT peminjaman.*, u1.nama_lengkap as peminjam, u2.nama_lengkap as petugas, alat.nama_alat 
                 FROM peminjaman 
                 JOIN users u1 ON peminjaman.id_user = u1.id 
                 LEFT JOIN users u2 ON peminjaman.id_petugas = u2.id 
                 JOIN alat ON peminjaman.id_alat = alat.id";

if (isset($_POST['filter'])) {
    $start = $_POST['tgl_mulai'];
    $end = $_POST['tgl_selesai'];
    $filter_query .= " WHERE tanggal_pinjam BETWEEN '$start' AND '$end'";
    $filter_active = true;
    $filter_start = $start;
    $filter_end = $end;
}

$data = mysqli_query($conn, $filter_query);
$total_data = mysqli_num_rows($data);

include 'includes/header.php';
include 'includes/sidebar.php';
?>

<div class="content-wrapper">
  <section class="content-header">
    <div class="container-fluid">
      <div class="row mb-2">
        <div class="col-sm-6">
          <h1><i class="fas fa-file-alt"></i> Laporan Peminjaman</h1>
        </div>
        <div class="col-sm-6">
          <ol class="breadcrumb float-sm-right">
            <li class="breadcrumb-item"><a href="dashboard.php">Home</a></li>
            <li class="breadcrumb-item active">Laporan</li>
          </ol>
        </div>
      </div>
    </div>
  </section>
  
  <section class="content">
    <div class="container-fluid">
      <div class="card">
        <div class="card-header">
          <h3 class="card-title"><i class="fas fa-filter"></i> Filter Periode</h3>
          <?php if($filter_active): ?>
          <div class="card-tools">
            <span class="badge badge-info">Filter Aktif</span>
          </div>
          <?php endif; ?>
        </div>
        <div class="card-body">
          <form action="" method="post" class="form-inline">
            <div class="form-group mr-3">
              <label class="mr-2">Dari:</label>
              <input type="date" name="tgl_mulai" class="form-control" value="<?php echo $filter_active ? $filter_start : ''; ?>" required>
            </div>
            <div class="form-group mr-3">
              <label class="mr-2">Sampai:</label>
              <input type="date" name="tgl_selesai" class="form-control" value="<?php echo $filter_active ? $filter_end : ''; ?>" required>
            </div>
            <button type="submit" name="filter" class="btn btn-primary mr-2">
              <i class="fas fa-search mr-1"></i> Filter
            </button>
            <button type="button" onclick="window.print()" class="btn btn-default">
              <i class="fas fa-print mr-1"></i> Cetak
            </button>
            <?php if($filter_active): ?>
            <a href="laporan.php" class="btn btn-secondary ml-2">
              <i class="fas fa-times mr-1"></i> Reset Filter
            </a>
            <?php endif; ?>
          </form>
        </div>
      </div>
      
      <div class="card mt-3">
        <div class="card-header">
          <h3 class="card-title">Daftar Peminjaman</h3>
        </div>
        <div class="card-body">
          <?php if($total_data > 0): ?>
          <div class="table-responsive">
            <table class="table table-bordered table-hover">
              <thead>
                <tr>
                  <th style="width: 5%;">No</th>
                  <th><i class="fas fa-user"></i> Peminjam</th>
                  <th><i class="fas fa-tools"></i> Alat</th>
                  <th><i class="fas fa-calendar-check"></i> Tgl Pinjam</th>
                  <th><i class="fas fa-calendar-day"></i> Tgl Kembali</th>
                  <th><i class="fas fa-hashtag"></i> Jumlah</th>
                  <th><i class="fas fa-info-circle"></i> Status</th>
                  <th><i class="fas fa-user-cog"></i> Petugas</th>
                </tr>
              </thead>
              <tbody>
                <?php 
                $no = 1;
                while($d = mysqli_fetch_assoc($data)): 
                ?>
                <tr>
                  <td><?php echo $no++; ?></td>
                  <td><?php echo htmlspecialchars($d['peminjam']); ?></td>
                  <td><?php echo htmlspecialchars($d['nama_alat']); ?></td>
                  <td><?php echo date('d/m/Y', strtotime($d['tanggal_pinjam'])); ?></td>
                  <td>
                    <?php 
                    $tgl_kembali = $d['tanggal_kembali_realitas'] ?? $d['tanggal_kembali_rencana'];
                    echo date('d/m/Y', strtotime($tgl_kembali));
                    if (!empty($d['tanggal_kembali_realitas'])) {
                        echo '<br><small class="text-success">Real</small>';
                    } else {
                        echo '<br><small class="text-warning">Rencana</small>';
                    }
                    ?>
                  </td>
                  <td class="text-center"><?php echo $d['jumlah']; ?></td>
                  <td>
                    <?php 
                    $status = $d['status'];
                    $badge_class = 'badge-secondary';
                    
                    if ($status == 'pending') $badge_class = 'badge-warning';
                    elseif ($status == 'disetujui') $badge_class = 'badge-success';
                    elseif ($status == 'ditolak') $badge_class = 'badge-danger';
                    elseif ($status == 'dikembalikan') $badge_class = 'badge-info';
                    ?>
                    <span class="badge <?php echo $badge_class; ?>"><?php echo ucfirst($status); ?></span>
                  </td>
                  <td><?php echo !empty($d['petugas']) ? htmlspecialchars($d['petugas']) : '-'; ?></td>
                </tr>
                <?php endwhile; ?>
              </tbody>
            </table>
          </div>
          <?php else: ?>
          <div class="alert alert-warning text-center">
            <div class="mb-3">
              <i class="fas fa-exclamation-triangle fa-2x text-warning"></i>
            </div>
            <p class="mb-2"><strong>Tidak ada data peminjaman</strong> pada periode yang dipilih.</p>
            <p class="text-muted small mb-3">Silakan ubah periode filter atau reset filter untuk melihat semua data.</p>
            <?php if($filter_active): ?>
            <a href="laporan.php" class="btn btn-primary">
              <i class="fas fa-redo mr-1"></i> Reset Filter
            </a>
            <?php endif; ?>
          </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </section>
</div>

<?php include 'includes/footer.php'; ?>

<style>
@media print {
    .sidebar,
    .main-header,
    .content-header .breadcrumb,
    .card-header,
    .btn,
    .form-control,
    .form-group label {
        display: none !important;
    }
    .content-wrapper,
    .content-header h1,
    .table {
        margin-left: 0 !important;
        width: 100% !important;
    }
    .content-header {
        padding: 0 !important;
        margin-bottom: 20px;
    }
    .table td, .table th {
        padding: 8px !important;
        font-size: 12px !important;
    }
}
</style>