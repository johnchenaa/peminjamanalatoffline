<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
require_once 'config/database.php';

$id_user = $_SESSION['user_id'];
$pinjam = mysqli_query($conn, "SELECT peminjaman.*, alat.nama_alat 
                               FROM peminjaman 
                               JOIN alat ON peminjaman.id_alat = alat.id 
                               WHERE peminjaman.id_user = '$id_user' 
                               ORDER BY tanggal_pinjam DESC");
$total_pinjam = mysqli_num_rows($pinjam);

include 'includes/header.php';
include 'includes/sidebar.php';
?>

<div class="content-wrapper">
  <section class="content-header">
    <div class="container-fluid">
      <div class="row mb-2">
        <div class="col-sm-6">
          <h1><i class="fas fa-history"></i> Riwayat Peminjaman Saya</h1>
        </div>
        <div class="col-sm-6">
          <ol class="breadcrumb float-sm-right">
            <li class="breadcrumb-item"><a href="dashboard.php">Home</a></li>
            <li class="breadcrumb-item active">Riwayat Peminjaman</li>
          </ol>
        </div>
      </div>
    </div>
  </section>
  
  <section class="content">
    <div class="container-fluid">
      <div class="row">
        <div class="col-md-12">
          <div class="alert alert-info alert-dismissible">
            <h5><i class="icon fas fa-info-circle"></i> Informasi</h5>
            <p>Halaman ini menampilkan riwayat peminjaman alat Anda.
          </div>
        </div>
      </div>
      
      <div class="card">
        <div class="card-header">
          <h3 class="card-title"><i class="fas fa-list"></i> Daftar Peminjaman</h3>
          <div class="card-tools">
            <span class="badge badge-primary"><i class="fas fa-database"></i> <?php echo $total_pinjam; ?> Peminjaman</span>
          </div>
        </div>
        <div class="card-body">
          <?php if($total_pinjam > 0): ?>
          <div class="table-responsive">
            <table class="table table-bordered table-hover datatable">
              <thead>
                <tr>
                  <th style="width: 5%;"><i class="fas fa-hashtag"></i> No</th>
                  <th><i class="fas fa-tools"></i> Alat</th>
                  <th><i class="fas fa-calendar-check"></i> Tgl Pinjam</th>
                  <th><i class="fas fa-calendar-alt"></i> Rencana Kembali</th>
                  <th><i class="fas fa-hashtag"></i> Jumlah</th>
                  <th><i class="fas fa-info-circle"></i> Status</th>
                </tr>
              </thead>
              <tbody>
                <?php 
                $no = 1;
                while($p = mysqli_fetch_assoc($pinjam)): 
                ?>
                <tr>
                  <td><?php echo $no++; ?></td>
                  <td><?php echo htmlspecialchars($p['nama_alat']); ?></td>
                  <td><?php echo date('d/m/Y', strtotime($p['tanggal_pinjam'])); ?></td>
                  <td>
                    <?php 
                    echo date('d/m/Y', strtotime($p['tanggal_kembali_rencana']));
                    // Cek apakah terlambat
                    $tgl_rencana = strtotime($p['tanggal_kembali_rencana']);
                    $tgl_sekarang = strtotime(date('Y-m-d'));
                    if ($p['status'] != 'dikembalikan' && $tgl_sekarang > $tgl_rencana) {
                        echo '<br><small class="text-danger"><i class="fas fa-exclamation-triangle"></i> Terlambat</small>';
                    }
                    ?>
                  </td>
                  <td class="text-center"><?php echo $p['jumlah']; ?></td>
                  <td>
                    <?php 
                    $badge = 'secondary';
                    $icon = 'fa-info-circle';
                    
                    if($p['status'] == 'pending') {
                        $badge = 'warning';
                        $icon = 'fa-clock';
                    }
                    if($p['status'] == 'disetujui') {
                        $badge = 'success';
                        $icon = 'fa-check-circle';
                    }
                    if($p['status'] == 'ditolak') {
                        $badge = 'danger';
                        $icon = 'fa-times-circle';
                    }
                    if($p['status'] == 'dikembalikan') {
                        $badge = 'info';
                        $icon = 'fa-undo';
                    }
                    ?>
                    <span class="badge badge-<?php echo $badge; ?>">
                      <i class="fas <?php echo $icon; ?> mr-1"></i> <?php echo ucfirst($p['status']); ?>
                    </span>
                  </td>
                </tr>
                <?php endwhile; ?>
              </tbody>
            </table>
          </div>
          <?php else: ?>
          <div class="alert alert-info text-center">
            <i class="fas fa-info-circle fa-2x mb-3"></i>
            <p><strong>Belum ada riwayat peminjaman.</strong></p>
            <p class="text-muted">Anda belum pernah meminjam alat. Silakan kunjungi halaman <a href="daftar_alat.php">Daftar Alat</a> untuk meminjam alat.</p>
          </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </section>
</div>

<?php include 'includes/footer.php'; ?>