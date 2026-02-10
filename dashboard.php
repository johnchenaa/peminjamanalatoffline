<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
require_once 'config/database.php';

$id_user = $_SESSION['user_id'];
$role = $_SESSION['role'];

// CEK KETERLAMBATAN (untuk semua user)
$terlambat_query = mysqli_query($conn, "SELECT COUNT(*) as total FROM peminjaman 
    WHERE id_user = '$id_user' 
    AND status = 'disetujui' 
    AND tanggal_kembali_rencana < CURDATE()");
$terlambat = mysqli_fetch_assoc($terlambat_query)['total'];

// CEK PINJAMAN AKTIF
$pinjam_aktif_query = mysqli_query($conn, "SELECT COUNT(*) as total FROM peminjaman 
    WHERE id_user = '$id_user' 
    AND status = 'disetujui'");
$pinjam_aktif = mysqli_fetch_assoc($pinjam_aktif_query)['total'];

// CEK PINJAMAN PENDING
$pinjam_pending_query = mysqli_query($conn, "SELECT COUNT(*) as total FROM peminjaman 
    WHERE id_user = '$id_user' 
    AND status = 'pending'");
$pinjam_pending = mysqli_fetch_assoc($pinjam_pending_query)['total'];

// CEK PINJAMAN DITOLAK
$pinjam_ditolak_query = mysqli_query($conn, "SELECT COUNT(*) as total FROM peminjaman 
    WHERE id_user = '$id_user' 
    AND status = 'ditolak'");
$pinjam_ditolak = mysqli_fetch_assoc($pinjam_ditolak_query)['total'];

// CEK PINJAMAN DIKEMBALIKAN
$pinjam_kembali_query = mysqli_query($conn, "SELECT COUNT(*) as total FROM peminjaman 
    WHERE id_user = '$id_user' 
    AND status = 'dikembalikan'");
$pinjam_kembali = mysqli_fetch_assoc($pinjam_kembali_query)['total'];

// DATA PINJAMAN AKTIF (untuk ditampilkan)
$pinjam_aktif_data = mysqli_query($conn, "SELECT 
    peminjaman.id,
    peminjaman.id_alat,
    peminjaman.tanggal_pinjam,
    peminjaman.tanggal_kembali_rencana,
    peminjaman.jumlah,
    peminjaman.status,
    COALESCE(alat.nama_alat, CONCAT('Alat ID: ', peminjaman.id_alat, ' (Tidak Ditemukan)')) as nama_alat,
    DATEDIFF(peminjaman.tanggal_kembali_rencana, CURDATE()) as days_left
    FROM peminjaman 
    LEFT JOIN alat ON peminjaman.id_alat = alat.id 
    WHERE peminjaman.id_user = '$id_user' 
    AND peminjaman.status = 'disetujui'
    ORDER BY peminjaman.tanggal_kembali_rencana ASC");

// DATA PINJAMAN PENDING
$pinjam_pending_data = mysqli_query($conn, "SELECT 
    peminjaman.id,
    peminjaman.id_alat,
    peminjaman.tanggal_pinjam,
    peminjaman.tanggal_kembali_rencana,
    peminjaman.jumlah,
    peminjaman.status,
    COALESCE(alat.nama_alat, CONCAT('Alat ID: ', peminjaman.id_alat, ' (Tidak Ditemukan)')) as nama_alat 
    FROM peminjaman 
    LEFT JOIN alat ON peminjaman.id_alat = alat.id 
    WHERE peminjaman.id_user = '$id_user' 
    AND peminjaman.status = 'pending'");

// DATA PINJAMAN TERLAMBAT
$pinjam_terlambat_data = mysqli_query($conn, "SELECT 
    peminjaman.id,
    peminjaman.id_alat,
    peminjaman.tanggal_pinjam,
    peminjaman.tanggal_kembali_rencana,
    peminjaman.jumlah,
    peminjaman.status,
    COALESCE(alat.nama_alat, CONCAT('Alat ID: ', peminjaman.id_alat, ' (Tidak Ditemukan)')) as nama_alat,
    DATEDIFF(CURDATE(), peminjaman.tanggal_kembali_rencana) as days_overdue
    FROM peminjaman 
    LEFT JOIN alat ON peminjaman.id_alat = alat.id 
    WHERE peminjaman.id_user = '$id_user' 
    AND peminjaman.status = 'disetujui'
    AND peminjaman.tanggal_kembali_rencana < CURDATE()
    ORDER BY peminjaman.tanggal_kembali_rencana ASC");

// NOTIFICATIONS - Peminjaman yang perlu perhatian
$notifications = [];
$notif_count = 0;

// Untuk peminjam: peminjaman yang akan expired (3 hari lagi)
if($role == 'peminjam') {
    $expiring = mysqli_query($conn, "SELECT 
        peminjaman.*,
        COALESCE(alat.nama_alat, 'Alat Tidak Ditemukan') as nama_alat,
        DATEDIFF(peminjaman.tanggal_kembali_rencana, CURDATE()) as days_left 
        FROM peminjaman 
        LEFT JOIN alat ON peminjaman.id_alat = alat.id
        WHERE peminjaman.id_user = '$id_user' 
        AND peminjaman.status = 'disetujui' 
        AND peminjaman.tanggal_kembali_rencana >= CURDATE()
        AND DATEDIFF(peminjaman.tanggal_kembali_rencana, CURDATE()) <= 3
        ORDER BY peminjaman.tanggal_kembali_rencana ASC");
    
    while($n = mysqli_fetch_assoc($expiring)) {
        $notifications[] = [
            'type' => 'warning',
            'icon' => 'fa-clock',
            'title' => 'Pengembalian Segera',
            'message' => 'Alat "' . $n['nama_alat'] . '" harus dikembalikan dalam ' . $n['days_left'] . ' hari',
            'time' => date('d/m/Y', strtotime($n['tanggal_kembali_rencana'])),
            'link' => 'pinjam_saya.php'
        ];
        $notif_count++;
    }
    
    // Peminjaman pending
    $pending_notif = mysqli_query($conn, "SELECT * FROM peminjaman WHERE id_user = '$id_user' AND status = 'pending'");
    if(mysqli_num_rows($pending_notif) > 0) {
        $notifications[] = [
            'type' => 'info',
            'icon' => 'fa-hourglass-half',
            'title' => 'Menunggu Persetujuan',
            'message' => 'Anda memiliki ' . mysqli_num_rows($pending_notif) . ' peminjaman yang menunggu persetujuan',
            'time' => 'Baru saja',
            'link' => 'pinjam_saya.php'
        ];
        $notif_count++;
    }
    
    // Peminjaman ditolak
    if($pinjam_ditolak > 0) {
        $notifications[] = [
            'type' => 'danger',
            'icon' => 'fa-times-circle',
            'title' => 'Peminjaman Ditolak',
            'message' => $pinjam_ditolak . ' permohonan peminjaman Anda ditolak',
            'time' => 'Baru saja',
            'link' => 'pinjam_saya.php'
        ];
        $notif_count++;
    }
}

// NOTIFICATIONS UNTUK ADMIN/PETUGAS
if($role == 'admin' || $role == 'petugas') {
    
    // 1. Peminjaman Pending yang Menunggu Persetujuan
    $count_pending = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM peminjaman WHERE status='pending'"))['total'];
    if($count_pending > 0) {
        $notifications[] = [
            'type' => 'warning',
            'icon' => 'fa-exclamation-triangle',
            'title' => 'Persetujuan Menunggu',
            'message' => 'Ada ' . $count_pending . ' permohonan peminjaman yang menunggu persetujuan',
            'time' => 'Baru saja',
            'link' => 'persetujuan.php'
        ];
        $notif_count++;
    }
    
    // 2. Alat Stok Menipis (< 5)
    $low_stock = mysqli_query($conn, "SELECT * FROM alat WHERE stok < 5 AND stok > 0 ORDER BY stok ASC LIMIT 5");
    $low_stock_count = mysqli_num_rows($low_stock);
    if($low_stock_count > 0) {
        $alat_list = [];
        while($ls = mysqli_fetch_assoc($low_stock)) {
            $alat_list[] = $ls['nama_alat'] . ' (' . $ls['stok'] . ')';
        }
        $notifications[] = [
            'type' => 'danger',
            'icon' => 'fa-exclamation-circle',
            'title' => 'Stok Menipis',
            'message' => $low_stock_count . ' alat memiliki stok kurang dari 5: ' . implode(', ', array_slice($alat_list, 0, 2)) . ($low_stock_count > 2 ? ' dan lainnya' : ''),
            'time' => 'Hari ini',
            'link' => 'alat.php'
        ];
        $notif_count++;
    }
    
    // 3. Alat Habis Stok (stok = 0)
    $out_stock = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM alat WHERE stok = 0"))['total'];
    if($out_stock > 0) {
        $notifications[] = [
            'type' => 'danger',
            'icon' => 'fa-ban',
            'title' => 'Alat Habis Stok',
            'message' => $out_stock . ' alat habis stok dan tidak dapat dipinjam',
            'time' => 'Hari ini',
            'link' => 'alat.php'
        ];
        $notif_count++;
    }
    
    // 4. Peminjaman yang Akan Expired (3 hari lagi) - untuk semua user
    $expiring_soon = mysqli_query($conn, "SELECT 
        peminjaman.id,
        peminjaman.tanggal_kembali_rencana,
        users.nama_lengkap,
        alat.nama_alat,
        DATEDIFF(peminjaman.tanggal_kembali_rencana, CURDATE()) as days_left
        FROM peminjaman
        JOIN users ON peminjaman.id_user = users.id
        JOIN alat ON peminjaman.id_alat = alat.id
        WHERE peminjaman.status = 'disetujui'
        AND peminjaman.tanggal_kembali_rencana >= CURDATE()
        AND DATEDIFF(peminjaman.tanggal_kembali_rencana, CURDATE()) <= 3
        ORDER BY peminjaman.tanggal_kembali_rencana ASC
        LIMIT 5");
    
    $expiring_count = mysqli_num_rows($expiring_soon);
    if($expiring_count > 0) {
        $notif_messages = [];
        while($es = mysqli_fetch_assoc($expiring_soon)) {
            $notif_messages[] = $es['nama_lengkap'] . ' - ' . $es['nama_alat'] . ' (' . $es['days_left'] . ' hari)';
        }
        $notifications[] = [
            'type' => 'warning',
            'icon' => 'fa-hourglass-end',
            'title' => 'Pengembalian Segera',
            'message' => $expiring_count . ' peminjaman akan expired dalam 3 hari: ' . implode(', ', array_slice($notif_messages, 0, 2)) . ($expiring_count > 2 ? ' dan lainnya' : ''),
            'time' => 'Hari ini',
            'link' => 'pengembalian_monitor.php'
        ];
        $notif_count++;
    }
    
    // 5. Peminjaman Terlambat
    $overdue = mysqli_query($conn, "SELECT 
        peminjaman.id,
        peminjaman.tanggal_kembali_rencana,
        users.nama_lengkap,
        alat.nama_alat,
        DATEDIFF(CURDATE(), peminjaman.tanggal_kembali_rencana) as days_overdue
        FROM peminjaman
        JOIN users ON peminjaman.id_user = users.id
        JOIN alat ON peminjaman.id_alat = alat.id
        WHERE peminjaman.status = 'disetujui'
        AND peminjaman.tanggal_kembali_rencana < CURDATE()
        ORDER BY peminjaman.tanggal_kembali_rencana ASC
        LIMIT 5");
    
    $overdue_count = mysqli_num_rows($overdue);
    if($overdue_count > 0) {
        $notif_messages = [];
        while($od = mysqli_fetch_assoc($overdue)) {
            $notif_messages[] = $od['nama_lengkap'] . ' - ' . $od['nama_alat'] . ' (' . $od['days_overdue'] . ' hari)';
        }
        $notifications[] = [
            'type' => 'danger',
            'icon' => 'fa-exclamation-triangle',
            'title' => 'Peminjaman Terlambat',
            'message' => $overdue_count . ' peminjaman terlambat: ' . implode(', ', array_slice($notif_messages, 0, 2)) . ($overdue_count > 2 ? ' dan lainnya' : ''),
            'time' => 'Hari ini',
            'link' => 'pengembalian_monitor.php'
        ];
        $notif_count++;
    }
    
    // 6. User Baru (terdaftar 7 hari terakhir)
    $new_users = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM users WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)"))['total'];
    if($new_users > 0) {
        $notifications[] = [
            'type' => 'success',
            'icon' => 'fa-user-plus',
            'title' => 'User Baru',
            'message' => $new_users . ' user baru terdaftar dalam 7 hari terakhir',
            'time' => 'Minggu ini',
            'link' => 'users.php'
        ];
        $notif_count++;
    }
    
    // 7. Peminjaman Hari Ini
    $today_pinjam = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM peminjaman WHERE DATE(tanggal_pinjam) = CURDATE()"))['total'];
    if($today_pinjam > 0) {
        $notifications[] = [
            'type' => 'info',
            'icon' => 'fa-calendar-check',
            'title' => 'Peminjaman Hari Ini',
            'message' => 'Ada ' . $today_pinjam . ' peminjaman baru hari ini',
            'time' => 'Hari ini',
            'link' => 'persetujuan.php'
        ];
        $notif_count++;
    }
}

// DATA UNTUK ADMIN/PETUGAS SAJA
if($role == 'admin' || $role == 'petugas') {
    $count_users = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM users"))['total'];
    $count_alat = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM alat"))['total'];
    $count_kategori = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM kategori"))['total'];
    $count_disetujui = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM peminjaman WHERE status='disetujui'"))['total'];
    $count_dikembalikan = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM peminjaman WHERE status='dikembalikan'"))['total'];
    $total_stok = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(stok) as total FROM alat"))['total'];
    
    // Peminjaman terbaru
    $recent_pinjam = mysqli_query($conn, "SELECT peminjaman.*, users.nama_lengkap, alat.nama_alat 
        FROM peminjaman 
        JOIN users ON peminjaman.id_user = users.id 
        JOIN alat ON peminjaman.id_alat = alat.id 
        ORDER BY peminjaman.id DESC LIMIT 5");
    
    // Top 5 alat terpopuler
    $top_alat = mysqli_query($conn, "SELECT alat.nama_alat, COUNT(peminjaman.id) as total_pinjam 
        FROM peminjaman 
        JOIN alat ON peminjaman.id_alat = alat.id 
        GROUP BY alat.id 
        ORDER BY total_pinjam DESC 
        LIMIT 5");
    
    // Data chart
    $chart_data = [];
    for($i = 11; $i >= 0; $i--) {
        $month = date('Y-m', strtotime("-$i months"));
        $result = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM peminjaman WHERE DATE_FORMAT(tanggal_pinjam, '%Y-%m') = '$month'"));
        $chart_data[] = [
            'month' => date('M Y', strtotime($month)),
            'total' => $result['total']
        ];
    }
}

include 'includes/header.php';
include 'includes/sidebar.php';
?>

<div class="content-wrapper">
  <div class="content-header">
    <div class="container-fluid">
      <div class="row mb-2">
        <div class="col-sm-6">
          <h1 class="m-0"><i class="fas fa-tachometer-alt"></i> Dashboard</h1>
        </div>
        <div class="col-sm-6">
          <ol class="breadcrumb float-sm-right">
            <li class="breadcrumb-item"><a href="#">Home</a></li>
            <li class="breadcrumb-item active">Dashboard</li>
          </ol>
        </div>
      </div>
    </div>
  </div>

  <!-- ALERT KETERLAMBATAN -->
  <?php if($terlambat > 0): ?>
  <div class="container-fluid">
    <div class="alert alert-danger alert-dismissible fade show">
      <h5><i class="fas fa-exclamation-triangle"></i> ⚠️ Peringatan Peminjaman Terlambat!</h5>
      <p class="mb-2">
        <i class="fas fa-clock mr-2"></i> Anda memiliki <strong><?php echo $terlambat; ?> peminjaman</strong> yang melewati batas waktu pengembalian.
      </p>
      <p class="mb-0">
        <strong>❌ Peminjaman baru diblokir</strong> sampai semua alat dikembalikan.
        <a href="pinjam_saya.php" class="alert-link ml-2">
          <i class="fas fa-history mr-1"></i> Lihat Detail
        </a>
      </p>
      <button type="button" class="close" data-dismiss="alert">
        <span>&times;</span>
      </button>
    </div>
  </div>
  <?php endif; ?>

  <section class="content">
    <div class="container-fluid">
      
      <?php if($role == 'peminjam'): ?>
      <!-- =================================== -->
      <!-- DASHBOARD UNTUK PEMINJAM -->
      <!-- =================================== -->
      
      <!-- Statistik Peminjaman Saya -->
      <div class="row">
        <div class="col-12 col-sm-6 col-md-3">
          <div class="info-box shadow-sm">
            <span class="info-box-icon bg-success elevation-1"><i class="fas fa-check-circle"></i></span>
            <div class="info-box-content">
              <span class="info-box-text">Dipinjam</span>
              <span class="info-box-number"><?php echo $pinjam_aktif; ?></span>
              <span class="info-box-text text-muted small">
                <i class="fas fa-hand-holding mr-1"></i> Sedang digunakan
              </span>
            </div>
          </div>
        </div>
        
        <div class="col-12 col-sm-6 col-md-3">
          <div class="info-box shadow-sm">
            <span class="info-box-icon bg-warning elevation-1"><i class="fas fa-clock"></i></span>
            <div class="info-box-content">
              <span class="info-box-text">Pending</span>
              <span class="info-box-number"><?php echo $pinjam_pending; ?></span>
              <span class="info-box-text text-muted small">
                <i class="fas fa-hourglass-half mr-1"></i> Menunggu persetujuan
              </span>
            </div>
          </div>
        </div>
        
        <div class="col-12 col-sm-6 col-md-3">
          <div class="info-box shadow-sm">
            <span class="info-box-icon bg-info elevation-1"><i class="fas fa-undo"></i></span>
            <div class="info-box-content">
              <span class="info-box-text">Dikembalikan</span>
              <span class="info-box-number"><?php echo $pinjam_kembali; ?></span>
              <span class="info-box-text text-muted small">
                <i class="fas fa-history mr-1"></i> Riwayat peminjaman
              </span>
            </div>
          </div>
        </div>
        
        <div class="col-12 col-sm-6 col-md-3">
          <div class="info-box shadow-sm">
            <span class="info-box-icon bg-danger elevation-1"><i class="fas fa-times-circle"></i></span>
            <div class="info-box-content">
              <span class="info-box-text">Ditolak</span>
              <span class="info-box-number"><?php echo $pinjam_ditolak; ?></span>
              <span class="info-box-text text-muted small">
                <i class="fas fa-exclamation-triangle mr-1"></i> Permohonan ditolak
              </span>
            </div>
          </div>
        </div>
      </div>
      
      <div class="row">
        <!-- KOLOM KIRI (8) - AREA UTAMA -->
        <div class="col-lg-8">
          
          <!-- PROFIL CARD (DI ATAS SEKALI) -->
          <div class="card shadow-sm mb-3">
            <div class="card-header bg-gradient-primary">
              <h3 class="card-title">
                <i class="fas fa-user mr-2"></i> Selamat Datang, <?php echo htmlspecialchars($_SESSION['nama_lengkap']); ?>!
              </h3>
            </div>
            <div class="card-body p-3">
              <div class="d-flex align-items-center">
                <div class="profile-icon bg-primary text-white rounded-circle d-flex align-items-center justify-content-center mr-3" 
                     style="width: 60px; height: 60px; font-size: 24px;">
                  <i class="fas fa-user"></i>
                </div>
                <div>
                  <h5 class="mb-0 font-weight-bold"><?php echo htmlspecialchars($_SESSION['nama_lengkap']); ?></h5>
                  <div class="d-flex align-items-center mt-1">
                    <span class="badge badge-light mr-2">
                      <i class="fas fa-user-tag mr-1"></i> <?php echo ucfirst($role); ?>
                    </span>
                    <span class="text-muted small">
                      <i class="fas fa-calendar-check mr-1"></i> Login: <?php echo date('d/m/Y H:i'); ?>
                    </span>
                  </div>
                </div>
              </div>
            </div>
            <div class="card-footer bg-light p-2">
              <div class="d-flex flex-wrap small">
                <div class="mr-3 mb-1"><i class="fas fa-check-circle text-success mr-1"></i> Kembalikan tepat waktu</div>
                <div class="mr-3 mb-1"><i class="fas fa-check-circle text-success mr-1"></i> Periksa kondisi alat</div>
                <div class="mr-3 mb-1"><i class="fas fa-check-circle text-success mr-1"></i> Laporkan kerusakan</div>
                <div><i class="fas fa-check-circle text-success mr-1"></i> Jaga alat baik-baik</div>
              </div>
            </div>
          </div>
          
          <!-- Pinjaman Aktif -->
          <div class="card shadow-sm mb-3">
            <div class="card-header bg-gradient-success">
              <h3 class="card-title"><i class="fas fa-hand-holding mr-2"></i> Peminjaman Aktif</h3>
              <div class="card-tools">
                <span class="badge badge-light"><?php echo $pinjam_aktif; ?> alat</span>
              </div>
            </div>
            <div class="card-body">
              <?php if($pinjam_aktif > 0): ?>
              <div class="table-responsive">
                <table class="table table-hover">
                  <thead>
                    <tr>
                      <th>No</th>
                      <th>Alat</th>
                      <th>Tgl Pinjam</th>
                      <th>Rencana Kembali</th>
                      <th>Sisa Waktu</th>
                      <th>Status</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php 
                    $no = 1;
                    while($p = mysqli_fetch_assoc($pinjam_aktif_data)): 
                    $nama_alat = !empty($p['nama_alat']) ? $p['nama_alat'] : 'Alat Tidak Ditemukan';
                    $days_left = isset($p['days_left']) ? (int)$p['days_left'] : 0;
                    
                    $badge_class = 'badge-success';
                    if($days_left <= 0) {
                        $badge_class = 'badge-danger';
                    } elseif($days_left <= 3) {
                        $badge_class = 'badge-warning';
                    }
                    ?>
                    <tr>
                      <td><?php echo $no++; ?></td>
                      <td>
                        <strong><?php echo htmlspecialchars($nama_alat); ?></strong>
                        <?php if(strpos($nama_alat, 'Tidak Ditemukan') !== false): ?>
                          <br><small class="text-danger"><i class="fas fa-exclamation-triangle mr-1"></i> Data alat rusak/hilang</small>
                        <?php endif; ?>
                      </td>
                      <td><?php echo date('d/m/Y', strtotime($p['tanggal_pinjam'])); ?></td>
                      <td><?php echo date('d/m/Y', strtotime($p['tanggal_kembali_rencana'])); ?></td>
                      <td>
                        <span class="badge <?php echo $badge_class; ?>">
                          <?php 
                          if($days_left > 0) {
                              echo $days_left . ' hari lagi';
                          } elseif($days_left == 0) {
                              echo 'Hari ini';
                          } else {
                              echo 'Terlambat ' . abs($days_left) . ' hari';
                          }
                          ?>
                        </span>
                      </td>
                      <td>
                        <span class="badge badge-info">
                          <i class="fas fa-check-circle mr-1"></i> Disetujui
                        </span>
                      </td>
                    </tr>
                    <?php endwhile; ?>
                  </tbody>
                </table>
              </div>
              <?php else: ?>
              <div class="text-center py-4">
                <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                <p class="text-muted">Belum ada peminjaman aktif</p>
                <?php if($terlambat == 0): ?>
                <a href="daftar_alat.php" class="btn btn-success">
                  <i class="fas fa-book mr-1"></i> Pinjam Alat Sekarang
                </a>
                <?php endif; ?>
              </div>
              <?php endif; ?>
            </div>
          </div>
          
          <!-- Pinjaman Pending -->
          <?php if($pinjam_pending > 0): ?>
          <div class="card shadow-sm mb-3">
            <div class="card-header bg-gradient-warning">
              <h3 class="card-title"><i class="fas fa-hourglass-half mr-2"></i> Menunggu Persetujuan</h3>
              <div class="card-tools">
                <span class="badge badge-light"><?php echo $pinjam_pending; ?> permohonan</span>
              </div>
            </div>
            <div class="card-body">
              <div class="table-responsive">
                <table class="table table-hover">
                  <thead>
                    <tr>
                      <th>No</th>
                      <th>Alat</th>
                      <th>Tgl Pinjam</th>
                      <th>Rencana Kembali</th>
                      <th>Jumlah</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php 
                    $no = 1;
                    while($p = mysqli_fetch_assoc($pinjam_pending_data)): 
                    $nama_alat = isset($p['nama_alat']) && !empty($p['nama_alat']) ? $p['nama_alat'] : 'Alat Tidak Ditemukan';
                    ?>
                    <tr>
                      <td><?php echo $no++; ?></td>
                      <td><?php echo htmlspecialchars($nama_alat); ?></td>
                      <td><?php echo date('d/m/Y', strtotime($p['tanggal_pinjam'])); ?></td>
                      <td><?php echo date('d/m/Y', strtotime($p['tanggal_kembali_rencana'])); ?></td>
                      <td><?php echo $p['jumlah']; ?></td>
                    </tr>
                    <?php endwhile; ?>
                  </tbody>
                </table>
              </div>
            </div>
          </div>
          <?php endif; ?>
          
          <!-- Pinjaman Terlambat -->
          <?php if($terlambat > 0): ?>
          <div class="card shadow-sm">
            <div class="card-header bg-gradient-danger">
              <h3 class="card-title"><i class="fas fa-exclamation-triangle mr-2"></i> Peminjaman Terlambat</h3>
              <div class="card-tools">
                <span class="badge badge-light"><?php echo $terlambat; ?> alat</span>
              </div>
            </div>
            <div class="card-body">
              <div class="alert alert-warning">
                <h6><i class="fas fa-info-circle mr-2"></i> Informasi</h6>
                <p class="mb-0">Segera kembalikan alat yang terlambat untuk membuka blokir peminjaman baru.</p>
              </div>
              <div class="table-responsive">
                <table class="table table-hover">
                  <thead>
                    <tr>
                      <th>No</th>
                      <th>Alat</th>
                      <th>Tgl Pinjam</th>
                      <th>Rencana Kembali</th>
                      <th>Telat</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php 
                    $no = 1;
                    while($p = mysqli_fetch_assoc($pinjam_terlambat_data)): 
                    $nama_alat = isset($p['nama_alat']) && !empty($p['nama_alat']) ? $p['nama_alat'] : 'Alat Tidak Ditemukan';
                    $days_overdue = isset($p['days_overdue']) ? $p['days_overdue'] : 0;
                    ?>
                    <tr class="table-danger">
                      <td><?php echo $no++; ?></td>
                      <td><strong><?php echo htmlspecialchars($nama_alat); ?></strong></td>
                      <td><?php echo date('d/m/Y', strtotime($p['tanggal_pinjam'])); ?></td>
                      <td><?php echo date('d/m/Y', strtotime($p['tanggal_kembali_rencana'])); ?></td>
                      <td>
                        <span class="badge badge-danger">
                          <i class="fas fa-exclamation-triangle mr-1"></i> 
                          <?php echo $days_overdue; ?> hari
                        </span>
                      </td>
                    </tr>
                    <?php endwhile; ?>
                  </tbody>
                </table>
              </div>
            </div>
          </div>
          <?php endif; ?>
        </div>
        
        <!-- KOLOM KANAN (4) - FOKUS PADA ACTIONS -->
        <div class="col-lg-4">
          
          <!-- NOTIFICATION BELL -->
          <div class="card shadow-sm mb-3">
            <div class="card-header bg-gradient-danger">
              <h3 class="card-title"><i class="fas fa-bell mr-2"></i> Notifications</h3>
              <?php if($notif_count > 0): ?>
              <span class="badge badge-warning float-right"><?php echo $notif_count; ?></span>
              <?php endif; ?>
            </div>
            <div class="card-body p-0">
              <?php if(count($notifications) > 0): ?>
              <div class="scrollbar" style="max-height: 200px; overflow-y: auto;">
                <?php foreach($notifications as $notif): ?>
                <a href="<?php echo $notif['link']; ?>" class="dropdown-item">
                  <div class="media">
                    <i class="fas <?php echo $notif['icon']; ?> fa-2x mr-3 mt-1 text-<?php echo $notif['type']; ?>"></i>
                    <div class="media-body">
                      <h5 class="dropdown-item-title">
                        <?php echo $notif['title']; ?>
                        <span class="float-right text-sm text-<?php echo $notif['type']; ?>">
                          <i class="fas fa-clock"></i> <?php echo $notif['time']; ?>
                        </span>
                      </h5>
                      <p class="text-sm"><?php echo $notif['message']; ?></p>
                    </div>
                  </div>
                </a>
                <div class="dropdown-divider"></div>
                <?php endforeach; ?>
              </div>
              <div class="card-footer text-center">
                <a href="pinjam_saya.php" class="btn btn-sm btn-primary">
                  <i class="fas fa-eye mr-1"></i> Lihat Semua
                </a>
              </div>
              <?php else: ?>
              <div class="text-center p-3">
                <i class="fas fa-check-circle fa-3x text-success mb-2"></i>
                <p class="text-muted mb-0">Tidak ada notifikasi</p>
              </div>
              <?php endif; ?>
            </div>
          </div>
          
          <!-- QUICK ACTIONS -->
          <div class="card shadow-sm">
            <div class="card-header bg-gradient-warning">
              <h3 class="card-title"><i class="fas fa-bolt mr-2"></i> Quick Actions</h3>
            </div>
            <div class="card-body">
              <?php if($terlambat == 0): ?>
              <a href="daftar_alat.php" class="btn btn-block btn-success mb-2 btn-lg">
                <i class="fas fa-book mr-2"></i> Pinjam Alat Baru
              </a>
              <?php else: ?>
              <div class="alert alert-danger text-center mb-3">
                <i class="fas fa-exclamation-triangle mr-1"></i> Peminjaman diblokir karena keterlambatan
              </div>
              <?php endif; ?>
              
              <a href="pinjam_saya.php" class="btn btn-block btn-info mb-2">
                <i class="fas fa-history mr-2"></i> Riwayat Saya
              </a>
              
              <a href="profil.php" class="btn btn-block btn-secondary">
                <i class="fas fa-user-cog mr-2"></i> Kelola Profil
              </a>
            </div>
          </div>
          
        </div>
      </div>
      
      <?php else: ?>
      <!-- =================================== -->
      <!-- DASHBOARD UNTUK ADMIN/PETUGAS -->
      <!-- =================================== -->
      
      <!-- Info boxes -->
      <div class="row">
        <div class="col-12 col-sm-6 col-md-3">
          <div class="info-box shadow-sm">
            <span class="info-box-icon bg-info elevation-1"><i class="fas fa-tools"></i></span>
            <div class="info-box-content">
              <span class="info-box-text">Total Alat</span>
              <span class="info-box-number"><?php echo $count_alat; ?></span>
              <span class="info-box-text text-muted small">
                <i class="fas fa-database mr-1"></i> Stok: <?php echo $total_stok; ?> item
              </span>
            </div>
          </div>
        </div>
        
        <div class="col-12 col-sm-6 col-md-3">
          <div class="info-box shadow-sm">
            <span class="info-box-icon bg-success elevation-1"><i class="fas fa-users"></i></span>
            <div class="info-box-content">
              <span class="info-box-text">Total User</span>
              <span class="info-box-number"><?php echo $count_users; ?></span>
              <span class="info-box-text text-muted small">
                <i class="fas fa-folder mr-1"></i> <?php echo $count_kategori; ?> Kategori
              </span>
            </div>
          </div>
        </div>
        
        <div class="col-12 col-sm-6 col-md-3">
          <div class="info-box shadow-sm">
            <span class="info-box-icon bg-warning elevation-1"><i class="fas fa-clock"></i></span>
            <div class="info-box-content">
              <span class="info-box-text">Pending</span>
              <span class="info-box-number"><?php echo $count_pending; ?></span>
              <span class="info-box-text text-muted small">
                <i class="fas fa-exclamation-triangle mr-1"></i> Menunggu persetujuan
              </span>
            </div>
          </div>
        </div>
        
        <div class="col-12 col-sm-6 col-md-3">
          <div class="info-box shadow-sm">
            <span class="info-box-icon bg-danger elevation-1"><i class="fas fa-hand-holding"></i></span>
            <div class="info-box-content">
              <span class="info-box-text">Dipinjam</span>
              <span class="info-box-number"><?php echo $count_disetujui; ?></span>
              <span class="info-box-text text-muted small">
                <i class="fas fa-undo mr-1"></i> <?php echo $count_dikembalikan; ?> Dikembalikan
              </span>
            </div>
          </div>
        </div>
      </div>

      <div class="row">
        <!-- Chart Peminjaman 12 Bulan Terakhir -->
        <div class="col-lg-8">
          <div class="card shadow-sm">
            <div class="card-header border-0">
              <h3 class="card-title"><i class="fas fa-chart-line mr-2"></i> Grafik Peminjaman 12 Bulan Terakhir</h3>
              <div class="card-tools">
                <button type="button" class="btn btn-tool" data-card-widget="collapse">
                  <i class="fas fa-minus"></i>
                </button>
              </div>
            </div>
            <div class="card-body">
              <div class="chart">
                <canvas id="peminjamanChart" style="height: 300px;"></canvas>
              </div>
            </div>
          </div>
          
          <!-- Recent Activity -->
          <div class="card shadow-sm">
            <div class="card-header border-0">
              <h3 class="card-title"><i class="fas fa-history mr-2"></i> Aktivitas Terbaru</h3>
              <div class="card-tools">
                <button type="button" class="btn btn-tool" data-card-widget="collapse">
                  <i class="fas fa-minus"></i>
                </button>
              </div>
            </div>
            <div class="card-body p-0">
              <ul class="products-list product-list-in-card pl-2 pr-2">
                <?php while($rp = mysqli_fetch_assoc($recent_pinjam)): ?>
                <li class="item">
                  <div class="product-img">
                    <i class="fas fa-book bg-<?php echo $rp['status'] == 'pending' ? 'warning' : ($rp['status'] == 'disetujui' ? 'success' : 'info'); ?>"></i>
                  </div>
                  <div class="product-info">
                    <a href="javascript:void(0)" class="product-title">
                      <?php echo htmlspecialchars($rp['nama_alat']); ?>
                      <span class="badge badge-<?php echo $rp['status'] == 'pending' ? 'warning' : ($rp['status'] == 'disetujui' ? 'success' : 'info'); ?> float-right">
                        <?php echo ucfirst($rp['status']); ?>
                      </span>
                    </a>
                    <span class="product-description">
                      <i class="fas fa-user mr-1"></i> <?php echo htmlspecialchars($rp['nama_lengkap']); ?> - 
                      <i class="fas fa-calendar mr-1"></i> <?php echo date('d/m/Y', strtotime($rp['tanggal_pinjam'])); ?>
                    </span>
                  </div>
                </li>
                <?php endwhile; ?>
              </ul>
            </div>
          </div>
        </div>
        
        <!-- Kolom Kanan -->
        <div class="col-lg-4">
          <!-- NOTIFICATION BELL -->
          <div class="card shadow-sm mb-3">
            <div class="card-header bg-gradient-danger">
              <h3 class="card-title"><i class="fas fa-bell mr-2"></i> Notifications</h3>
              <?php if($notif_count > 0): ?>
              <span class="badge badge-warning float-right"><?php echo $notif_count; ?></span>
              <?php endif; ?>
            </div>
            <div class="card-body p-0">
              <?php if(count($notifications) > 0): ?>
              <div class="scrollbar" style="max-height: 350px; overflow-y: auto;">
                <?php foreach($notifications as $notif): ?>
                <a href="<?php echo $notif['link']; ?>" class="dropdown-item">
                  <div class="media">
                    <i class="fas <?php echo $notif['icon']; ?> fa-2x mr-3 mt-1 text-<?php echo $notif['type']; ?>"></i>
                    <div class="media-body">
                      <h5 class="dropdown-item-title">
                        <?php echo $notif['title']; ?>
                        <span class="float-right text-sm text-<?php echo $notif['type']; ?>">
                          <i class="fas fa-clock"></i> <?php echo $notif['time']; ?>
                        </span>
                      </h5>
                      <p class="text-sm"><?php echo $notif['message']; ?></p>
                    </div>
                  </div>
                </a>
                <div class="dropdown-divider"></div>
                <?php endforeach; ?>
              </div>
              <div class="card-footer text-center">
                <a href="#" class="btn btn-sm btn-primary">
                  <i class="fas fa-eye mr-1"></i> Lihat Semua Notifikasi
                </a>
              </div>
              <?php else: ?>
              <div class="text-center p-3">
                <i class="fas fa-check-circle fa-3x text-success mb-2"></i>
                <p class="text-muted mb-0">Tidak ada notifikasi</p>
              </div>
              <?php endif; ?>
            </div>
          </div>
          
          <!-- QUICK ACTIONS -->
          <div class="card shadow-sm mb-3">
            <div class="card-header bg-gradient-warning">
              <h3 class="card-title"><i class="fas fa-bolt mr-2"></i> Quick Actions</h3>
            </div>
            <div class="card-body">
              <a href="persetujuan.php" class="btn btn-block btn-primary mb-2 btn-lg">
                <i class="fas fa-check-circle mr-2"></i> Kelola Persetujuan
              </a> 
              <a href="pengembalian_monitor.php" class="btn btn-block btn-warning mb-2 btn-lg">
                <i class="fas fa-clipboard-check mr-2"></i> Monitor Pengembalian
              </a>
               <?php if($role == 'admin'): ?>
              <a href="alat.php" class="btn btn-block btn-info mb-2 btn-lg">
              <i class="fas fa-tools mr-2"></i> Kelola Alat
              </a>
            <a href="users.php" class="btn btn-block btn-success mb-2 btn-lg">
           <i class="fas fa-users mr-2"></i> Kelola User
            </a>
             <?php endif; ?>
              <a href="profil.php" class="btn btn-block btn-secondary btn-lg">
                <i class="fas fa-user-cog mr-2"></i> Kelola Profil
              </a>
            </div>
          </div>
          
          <!-- Top Alat Dipinjam -->
          <div class="card shadow-sm">
            <div class="card-header bg-gradient-success">
              <h3 class="card-title"><i class="fas fa-chart-bar mr-2"></i> Top 5 Alat Terpopuler</h3>
            </div>
            <div class="card-body p-0">
              <ul class="list-group list-group-flush">
                <?php 
                $no = 1;
                while($ta = mysqli_fetch_assoc($top_alat)): 
                $color = $no == 1 ? 'text-warning' : ($no == 2 ? 'text-muted' : 'text-muted');
                ?>
                <li class="list-group-item d-flex justify-content-between align-items-center">
                  <span>
                    <i class="fas fa-<?php echo $no == 1 ? 'trophy' : 'circle'; ?> <?php echo $color; ?> mr-2"></i>
                    <?php echo $no; ?>. <?php echo htmlspecialchars($ta['nama_alat']); ?>
                  </span>
                  <span class="badge badge-primary badge-pill">
                    <i class="fas fa-book mr-1"></i> <?php echo $ta['total_pinjam']; ?>
                  </span>
                </li>
                <?php $no++; endwhile; ?>
              </ul>
            </div>
          </div>
        </div>
      </div>
      
      <?php endif; ?>
      
    </div>
  </section>
</div>

<?php include 'includes/footer.php'; ?>

<?php if($role == 'admin' || $role == 'petugas'): ?>
<!-- Chart.js -->
<script src="assets/js/chart.min.js"></script>

<script>
// Chart Peminjaman
$(function() {
    var ctx = document.getElementById('peminjamanChart').getContext('2d');
    
    <?php
    $months = array_column($chart_data, 'month');
    $totals = array_column($chart_data, 'total');
    ?>
    
    var peminjamanChart = new Chart(ctx, {
        type: 'line',
        data: {  // <-- INI YANG DIPERBAIKI (tambah "data:")
            labels: <?php echo json_encode($months); ?>,
            datasets: [{
                label: 'Jumlah Peminjaman',
                data: <?php echo json_encode($totals); ?>,
                borderColor: '#007bff',
                backgroundColor: 'rgba(0, 123, 255, 0.1)',
                borderWidth: 3,
                pointBackgroundColor: '#007bff',
                pointBorderColor: '#fff',
                pointHoverBackgroundColor: '#fff',
                pointHoverBorderColor: '#007bff',
                tension: 0.4,
                fill: true
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    grid: {
                        color: 'rgba(0, 0, 0, 0.05)'
                    }
                },
                x: {
                    grid: {
                        display: false
                    }
                }
            }
        }
    });
});
</script>
<?php endif; ?>

<style>
  .info-box {
    transition: all 0.3s ease;
    border-radius: 10px;
    border-left: 4px solid #007bff;
}

.info-box:hover {
    transform: translateY(-5px);
    box-shadow: 0 10px 20px rgba(0,0,0,0.15) !important;
}

.info-box-icon {
    border-radius: 10px 0 0 10px !important;
}

.products-list .item {
    border-bottom: 1px solid #f2f2f2;
    padding: 12px 0;
}

.products-list .item:last-child {
    border-bottom: none;
}

.product-img i {
    font-size: 1.5rem;
    padding: 10px;
    border-radius: 50%;
    color: white;
}

.list-group-item {
    border-left: 0;
    border-right: 0;
}

.card {
    border-radius: 10px;
    border: none;
}

.card-header {
    border-radius: 10px 10px 0 0 !important;
    border: none;
}

.shadow-sm {
    box-shadow: 0 2px 10px rgba(0,0,0,0.1) !important;
}

.scrollbar::-webkit-scrollbar {
    width: 8px;
}

.scrollbar::-webkit-scrollbar-track {
    background: #f1f1f1;
    border-radius: 4px;
}

.scrollbar::-webkit-scrollbar-thumb {
    background: #888;
    border-radius: 4px;
}

.scrollbar::-webkit-scrollbar-thumb:hover {
    background: #555;
}

.bg-gradient-primary {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
}

.bg-gradient-success {
    background: linear-gradient(135deg, #56ab2f 0%, #a8e063 100%);
    color: white;
}

.bg-gradient-warning {
    background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
    color: white;
}

.bg-gradient-danger {
    background: linear-gradient(135deg, #fa709a 0%, #fee140 100%);
    color: white;
}

.bg-gradient-info {
    background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
    color: white;
}

.profile-icon {
    box-shadow: 0 5px 15px rgba(0,0,0,0.2);
}
</style>