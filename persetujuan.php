<?php
session_start();
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] != 'admin' && $_SESSION['role'] != 'petugas')) {
    header("Location: dashboard.php");
    exit();
}
require_once 'config/database.php';

if (isset($_GET['aksi']) && isset($_GET['id'])) {
    $id = $_GET['id'];
    $petugas = $_SESSION['user_id'];
    
    if ($_GET['aksi'] == 'setuju') {
        // Ambil data peminjaman
        $p = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM peminjaman WHERE id='$id'"));
        $id_alat = $p['id_alat'];
        $jml = $p['jumlah'];
        
        // Cek stok terlebih dahulu
        $alat = mysqli_fetch_assoc(mysqli_query($conn, "SELECT stok FROM alat WHERE id='$id_alat'"));
        
        if ($alat['stok'] >= $jml) {
            // Update status dan kurangi stok
            mysqli_query($conn, "UPDATE peminjaman SET status='disetujui', id_petugas='$petugas' WHERE id='$id'");
            mysqli_query($conn, "UPDATE alat SET stok = stok - $jml WHERE id='$id_alat'");
            
            $_SESSION['alert'] = [
                'type' => 'success',
                'title' => 'Disetujui!',
                'text' => 'Peminjaman berhasil disetujui dan stok telah dikurangi.'
            ];
        } else {
            $_SESSION['alert'] = [
                'type' => 'error',
                'title' => 'Gagal!',
                'text' => 'Stok tidak mencukupi untuk peminjaman ini.'
            ];
        }
    } else {
        mysqli_query($conn, "UPDATE peminjaman SET status='ditolak', id_petugas='$petugas' WHERE id='$id'");
        $_SESSION['alert'] = [
            'type' => 'warning',
            'title' => 'Ditolak!',
            'text' => 'Peminjaman berhasil ditolak.'
        ];
    }
    header("Location: persetujuan.php");
    exit();
}

$pinjam = mysqli_query($conn, "SELECT peminjaman.*, users.nama_lengkap, alat.nama_alat, alat.stok 
                               FROM peminjaman 
                               JOIN users ON peminjaman.id_user = users.id 
                               JOIN alat ON peminjaman.id_alat = alat.id 
                               WHERE peminjaman.status = 'pending'");

include 'includes/header.php';
include 'includes/sidebar.php';
?>

<!-- SweetAlert2 CSS -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">

<div class="content-wrapper">
  <section class="content-header">
    <div class="container-fluid">
      <div class="row mb-2">
        <div class="col-sm-6">
          <h1><i class="fas fa-check-circle"></i> Persetujuan Peminjaman</h1>
        </div>
        <div class="col-sm-6">
          <ol class="breadcrumb float-sm-right">
            <li class="breadcrumb-item"><a href="dashboard.php">Home</a></li>
            <li class="breadcrumb-item active">Persetujuan</li>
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
            <p>Halaman ini menampilkan daftar permohonan peminjaman yang menunggu persetujuan. 
          </div>
        </div>
      </div>
      
      <div class="card card-primary card-outline">
        <div class="card-header">
          <h3 class="card-title"><i class="fas fa-list"></i> Daftar Permohonan Pending</h3>
          <div class="card-tools">
            <span class="badge badge-primary"><?php echo mysqli_num_rows($pinjam); ?> Permohonan</span>
          </div>
        </div>
        <div class="card-body">
          <?php if(mysqli_num_rows($pinjam) > 0): ?>
          <table class="table table-bordered table-hover datatable">
            <thead>
              <tr>
                <th style="width: 5%;">No</th>
                <th><i class="fas fa-user"></i> Peminjam</th>
                <th><i class="fas fa-tools"></i> Alat</th>
                <th><i class="fas fa-calendar-day"></i> Tgl Pinjam</th>
                <th><i class="fas fa-calendar-check"></i> Rencana Kembali</th>
                <th><i class="fas fa-hashtag"></i> Jumlah</th>
                <th><i class="fas fa-database"></i> Stok Tersedia</th>
                <th style="width: 20%;"><i class="fas fa-cogs"></i> Aksi</th>
              </tr>
            </thead>
            <tbody>
              <?php 
              $no = 1;
              while($p = mysqli_fetch_assoc($pinjam)): 
              ?>
              <tr>
                <td><?php echo $no++; ?></td>
                <td><?php echo htmlspecialchars($p['nama_lengkap']); ?></td>
                <td><?php echo htmlspecialchars($p['nama_alat']); ?></td>
                <td><?php echo $p['tanggal_pinjam']; ?></td>
                <td><?php echo $p['tanggal_kembali_rencana']; ?></td>
                <td>
                  <span class="badge badge-info"><?php echo $p['jumlah']; ?> item</span>
                </td>
                <td>
                  <?php if($p['stok'] >= $p['jumlah']): ?>
                    <span class="badge badge-success"><i class="fas fa-check"></i> <?php echo $p['stok']; ?> tersedia</span>
                  <?php else: ?>
                    <span class="badge badge-danger"><i class="fas fa-times"></i> Stok tidak cukup (<?php echo $p['stok']; ?>)</span>
                  <?php endif; ?>
                </td>
                <td class="text-center">
                  <button class="btn btn-success btn-sm btn-setuju mr-1" 
                          data-id="<?php echo $p['id']; ?>" 
                          data-peminjam="<?php echo htmlspecialchars($p['nama_lengkap']); ?>" 
                          data-alat="<?php echo htmlspecialchars($p['nama_alat']); ?>"
                          data-jumlah="<?php echo $p['jumlah']; ?>"
                          data-stok="<?php echo $p['stok']; ?>"
                          <?php echo ($p['stok'] < $p['jumlah']) ? 'disabled title="Stok tidak mencukupi"' : ''; ?>>
                    <i class="fas fa-check"></i> Setujui
                  </button>
                  <button class="btn btn-danger btn-sm btn-tolak" 
                          data-id="<?php echo $p['id']; ?>" 
                          data-peminjam="<?php echo htmlspecialchars($p['nama_lengkap']); ?>" 
                          data-alat="<?php echo htmlspecialchars($p['nama_alat']); ?>">
                    <i class="fas fa-times"></i> Tolak
                  </button>
                </td>
              </tr>
              <?php endwhile; ?>
            </tbody>
          </table>
          <?php else: ?>
          <div class="alert alert-success text-center">
            <i class="fas fa-check-circle fa-3x mb-3"></i>
            <h4>Tidak ada permohonan pending!</h4>
            <p>Semua permohonan peminjaman telah diproses.</p>
          </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </section>
</div>

<?php include 'includes/footer.php'; ?>

<!-- SweetAlert2 JS -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
$(document).ready(function() {
    // Konfirmasi Setujui dengan SweetAlert
    $('.btn-setuju').on('click', function() {
        var id = $(this).data('id');
        var peminjam = $(this).data('peminjam');
        var alat = $(this).data('alat');
        var jumlah = $(this).data('jumlah');
        var stok = $(this).data('stok');
        
        Swal.fire({
            title: 'Konfirmasi Persetujuan',
            html: '<div class="text-left">' +
                  '<p><strong><i class="fas fa-user"></i> Peminjam:</strong> ' + peminjam + '</p>' +
                  '<p><strong><i class="fas fa-tools"></i> Alat:</strong> ' + alat + '</p>' +
                  '<p><strong><i class="fas fa-hashtag"></i> Jumlah:</strong> ' + jumlah + ' item</p>' +
                  '<p><strong><i class="fas fa-database"></i> Stok Tersedia:</strong> ' + stok + '</p>' +
                  '<hr>' +
                  '<p class="text-danger"><strong>Apakah Anda yakin ingin menyetujui peminjaman ini?</strong></p>' +
                  '<p class="text-muted small">Stok alat akan berkurang secara otomatis setelah disetujui.</p>' +
                  '</div>',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: '<i class="fas fa-check"></i> Ya, Setujui',
            cancelButtonText: '<i class="fas fa-times"></i> Batal',
            confirmButtonColor: '#28a745',
            cancelButtonColor: '#6c757d',
            reverseButtons: true,
            customClass: {
                confirmButton: 'btn btn-success mr-2',
                cancelButton: 'btn btn-secondary'
            },
            buttonsStyling: false
        }).then((result) => {
            if (result.isConfirmed) {
                // Tampilkan loading
                Swal.fire({
                    title: 'Memproses...',
                    html: '<p>Menyetujui peminjaman</p><p class="text-muted small">Mohon tunggu sebentar</p>',
                    allowOutsideClick: false,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });
                
                // Redirect ke URL persetujuan
                window.location.href = 'persetujuan.php?aksi=setuju&id=' + id;
            }
        });
    });
    
    // Konfirmasi Tolak dengan SweetAlert
    $('.btn-tolak').on('click', function() {
        var id = $(this).data('id');
        var peminjam = $(this).data('peminjam');
        var alat = $(this).data('alat');
        
        Swal.fire({
            title: 'Konfirmasi Penolakan',
            html: '<div class="text-left">' +
                  '<p><strong><i class="fas fa-user"></i> Peminjam:</strong> ' + peminjam + '</p>' +
                  '<p><strong><i class="fas fa-tools"></i> Alat:</strong> ' + alat + '</p>' +
                  '<hr>' +
                  '<p class="text-warning"><strong>Apakah Anda yakin ingin menolak peminjaman ini?</strong></p>' +
                  '<p class="text-muted small">Peminjam akan menerima notifikasi bahwa permohonannya ditolak.</p>' +
                  '</div>',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: '<i class="fas fa-times"></i> Ya, Tolak',
            cancelButtonText: '<i class="fas fa-ban"></i> Batal',
            confirmButtonColor: '#dc3545',
            cancelButtonColor: '#6c757d',
            reverseButtons: true,
            customClass: {
                confirmButton: 'btn btn-danger mr-2',
                cancelButton: 'btn btn-secondary'
            },
            buttonsStyling: false
        }).then((result) => {
            if (result.isConfirmed) {
                // Tampilkan loading
                Swal.fire({
                    title: 'Memproses...',
                    html: '<p>Menolak peminjaman</p><p class="text-muted small">Mohon tunggu sebentar</p>',
                    allowOutsideClick: false,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });
                
                // Redirect ke URL penolakan
                window.location.href = 'persetujuan.php?aksi=tolak&id=' + id;
            }
        });
    });
    
    // SweetAlert untuk notifikasi sukses/error dari session
    <?php if(isset($_SESSION['alert'])): ?>
    Swal.fire({
        icon: '<?php echo $_SESSION['alert']['type']; ?>',
        title: '<?php echo $_SESSION['alert']['title']; ?>',
        text: '<?php echo $_SESSION['alert']['text']; ?>',
        confirmButtonText: 'OK',
        timer: <?php echo ($_SESSION['alert']['type'] === 'success' || $_SESSION['alert']['type'] === 'warning') ? 3000 : 5000; ?>,
        timerProgressBar: true
    });
    <?php 
    unset($_SESSION['alert']); 
    endif; 
    ?>
});
</script>