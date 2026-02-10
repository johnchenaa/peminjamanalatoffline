<?php
$role = $_SESSION['role'] ?? '';
$nama = $_SESSION['nama_lengkap'] ?? 'User';
?>
<!-- Main Sidebar Container -->
<aside class="main-sidebar sidebar-dark-primary elevation-4">
  <!-- Brand Logo -->
  <a href="dashboard.php" class="brand-link">
    <span class="brand-text font-weight-light">Peminjaman Alat</span>
  </a>

  <!-- Sidebar -->
  <div class="sidebar">
    <!-- Sidebar user panel (optional) -->
    <div class="user-panel mt-3 pb-3 mb-3 d-flex">
      <div class="info">
        <a href="#" class="d-block"><?php echo $nama; ?> (<?php echo ucfirst($role); ?>)</a>
      </div>
    </div>

    <!-- Sidebar Menu -->
    <nav class="mt-2">
      <ul class="nav nav-pills nav-sidebar flex-column" data-widget="treeview" role="menu" data-accordion="false">
        <li class="nav-item">
          <a href="dashboard.php" class="nav-link">
            <i class="nav-icon fas fa-tachometer-alt"></i>
            <p>Dashboard</p>
          </a>
        </li>
        
        <?php if ($role == 'admin'): ?>
        <li class="nav-header">ADMINISTRATOR</li>
        <li class="nav-item">
          <a href="users.php" class="nav-link">
            <i class="nav-icon fas fa-users"></i>
            <p>Manajemen User</p>
          </a>
        </li>
        <li class="nav-item">
          <a href="kategori.php" class="nav-link">
            <i class="nav-icon fas fa-tags"></i>
            <p>Kategori Alat</p>
          </a>
        </li>
        <li class="nav-item">
          <a href="alat.php" class="nav-link">
            <i class="nav-icon fas fa-tools"></i>
            <p>Data Alat</p>
          </a>
        </li>
        <li class="nav-item">
          <a href="log.php" class="nav-link">
            <i class="nav-icon fas fa-history"></i>
            <p>Log Aktivitas</p>
          </a>
        </li>
        <?php endif; ?>

        <?php if ($role == 'admin' || $role == 'petugas'): ?>
        <li class="nav-header">PETUGAS</li>
        <li class="nav-item">
          <a href="persetujuan.php" class="nav-link">
            <i class="nav-icon fas fa-check-circle"></i>
            <p>Persetujuan Pinjam</p>
          </a>
        </li>
        <li class="nav-item">
          <a href="pengembalian_monitor.php" class="nav-link">
            <i class="nav-icon fas fa-eye"></i>
            <p>Pantau Pengembalian</p>
          </a>
        </li>
        <li class="nav-item">
          <a href="laporan.php" class="nav-link">
            <i class="nav-icon fas fa-file-alt"></i>
            <p>Cetak Laporan</p>
          </a>
        </li>
        <?php endif; ?>

        <?php if ($role == 'peminjam'): ?>
        <li class="nav-header">PEMINJAM</li>
        <li class="nav-item">
          <a href="daftar_alat.php" class="nav-link">
            <i class="nav-icon fas fa-list"></i>
            <p>Daftar Alat</p>
          </a>
        </li>
        <li class="nav-item">
          <a href="pinjam_saya.php" class="nav-link">
            <i class="nav-icon fas fa-hand-holding"></i>
            <p>Peminjaman Saya</p>
          </a>
        </li>
        <?php endif; ?>
      </ul>
    </nav>
    <!-- /.sidebar-menu -->
    </div>
    <!-- /.sidebar -->
  </aside>
