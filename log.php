<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: dashboard.php");
    exit();
}
require_once 'config/database.php';

$logs = mysqli_query($conn, "SELECT log_aktivitas.*, users.username FROM log_aktivitas JOIN users ON log_aktivitas.id_user = users.id ORDER BY waktu DESC");

include 'includes/header.php';
include 'includes/sidebar.php';
?>
<div class="content-wrapper">
  <section class="content-header">
    <div class="container-fluid">
      <div class="row mb-2">
        <div class="col-sm-6">
          <h1><i class="fas fa-history"></i> Log Aktivitas Sistem</h1>
        </div>
        <div class="col-sm-6">
          <ol class="breadcrumb float-sm-right">
            <li class="breadcrumb-item"><a href="dashboard.php">Home</a></li>
            <li class="breadcrumb-item active">Log Aktivitas</li>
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
            <p>Halaman ini menampilkan riwayat aktivitas semua user dalam sistem.</p>
          </div>
        </div>
      </div>
      
      <div class="card card-primary card-outline">
        <div class="card-header">
          <h3 class="card-title"><i class="fas fa-list"></i> Daftar Log Aktivitas</h3>
          <div class="card-tools">
            <span class="badge badge-primary"><?php echo mysqli_num_rows($logs); ?> Log</span>
          </div>
        </div>
        <div class="card-body">
          <table class="table table-bordered table-hover datatable">
            <thead>
              <tr>
                <th style="width: 5%;"><i class="fas fa-hashtag"></i> No</th>
                <th><i class="fas fa-clock"></i> Waktu</th>
                <th><i class="fas fa-user"></i> User</th>
                <th><i class="fas fa-tasks"></i> Aktivitas</th>
              </tr>
            </thead>
            <tbody>
              <?php 
              $no = 1;
              while($l = mysqli_fetch_assoc($logs)): 
              ?>
              <tr>
                <td><?php echo $no++; ?></td>
                <td><i class="fas fa-calendar-alt"></i> <?php echo $l['waktu']; ?></td>
                <td><i class="fas fa-user-tag"></i> <?php echo htmlspecialchars($l['username']); ?></td>
                <td>
                  <?php 
                  // Berikan badge berdasarkan jenis aktivitas
                  $aktivitas = $l['aktivitas'];
                  $badge_class = 'badge-info';
                  
                  if (strpos(strtolower($aktivitas), 'login') !== false) {
                      $badge_class = 'badge-success';
                  } elseif (strpos(strtolower($aktivitas), 'logout') !== false) {
                      $badge_class = 'badge-secondary';
                  } elseif (strpos(strtolower($aktivitas), 'tambah') !== false || strpos(strtolower($aktivitas), 'buat') !== false) {
                      $badge_class = 'badge-primary';
                  } elseif (strpos(strtolower($aktivitas), 'edit') !== false || strpos(strtolower($aktivitas), 'ubah') !== false) {
                      $badge_class = 'badge-warning';
                  } elseif (strpos(strtolower($aktivitas), 'hapus') !== false || strpos(strtolower($aktivitas), 'delete') !== false) {
                      $badge_class = 'badge-danger';
                  } elseif (strpos(strtolower($aktivitas), 'setuju') !== false) {
                      $badge_class = 'badge-success';
                  } elseif (strpos(strtolower($aktivitas), 'tolak') !== false) {
                      $badge_class = 'badge-danger';
                  }
                  ?>
                  <span class="badge <?php echo $badge_class; ?>">
                    <i class="fas fa-tasks"></i> <?php echo htmlspecialchars($aktivitas); ?>
                  </span>
                </td>
              </tr>
              <?php endwhile; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </section>
</div>
<?php include 'includes/footer.php'; ?>