<?php
session_start();
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] != 'admin' && $_SESSION['role'] != 'petugas')) {
    header("Location: dashboard.php");
    exit();
}
require_once 'config/database.php';

if (isset($_GET['kembali'])) {
    $id = $_GET['kembali'];
    $tgl_now = date('Y-m-d');
    $p = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM peminjaman WHERE id='$id'"));
    $id_alat = $p['id_alat'];
    $jml = $p['jumlah'];
    
    mysqli_query($conn, "UPDATE peminjaman SET status='dikembalikan', tanggal_kembali_realitas='$tgl_now' WHERE id='$id'");
    mysqli_query($conn, "UPDATE alat SET stok = stok + $jml WHERE id='$id_alat'");
    
    // Set flag untuk SweetAlert sukses
    $_SESSION['alert'] = [
        'type' => 'success',
        'title' => 'Berhasil!',
        'text' => 'Pengembalian alat berhasil dikonfirmasi!'
    ];
    header("Location: pengembalian_monitor.php");
    exit();
}

$pinjam = mysqli_query($conn, "SELECT peminjaman.*, users.nama_lengkap, alat.nama_alat 
                               FROM peminjaman 
                               JOIN users ON peminjaman.id_user = users.id 
                               JOIN alat ON peminjaman.id_alat = alat.id 
                               WHERE peminjaman.status = 'disetujui'");
$total_pinjam = mysqli_num_rows($pinjam);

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
          <h1><i class="fas fa-clipboard-check"></i> Pantau Pengembalian</h1>
        </div>
        <div class="col-sm-6">
          <ol class="breadcrumb float-sm-right">
            <li class="breadcrumb-item"><a href="dashboard.php">Home</a></li>
            <li class="breadcrumb-item active">Pengembalian</li>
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
            <p>Halaman ini menampilkan daftar alat yang sedang dipinjam dan menunggu pengembalian.
          </div>
        </div>
      </div>
      
      <div class="card card-primary card-outline">
        <div class="card-header">
          <h3 class="card-title"><i class="fas fa-list"></i> Daftar Alat yang Sedang Dipinjam</h3>
          <div class="card-tools">
            <span class="badge badge-warning"><i class="fas fa-clock"></i> <?php echo $total_pinjam; ?> Dipinjam</span>
          </div>
        </div>
        <div class="card-body">
          <?php if($total_pinjam > 0): ?>
          <table class="table table-bordered table-hover datatable">
            <thead>
              <tr>
                <th style="width: 5%;"><i class="fas fa-hashtag"></i> No</th>
                <th><i class="fas fa-user"></i> Peminjam</th>
                <th><i class="fas fa-tools"></i> Alat</th>
                <th><i class="fas fa-calendar-check"></i> Tgl Pinjam</th>
                <th><i class="fas fa-calendar-alt"></i> Rencana Kembali</th>
                <th><i class="fas fa-info-circle"></i> Status</th>
                <th style="width: 15%;"><i class="fas fa-cogs"></i> Aksi</th>
              </tr>
            </thead>
            <tbody>
              <?php 
              $no = 1;
              while($p = mysqli_fetch_assoc($pinjam)): 
              
              // Cek apakah terlambat
              $tgl_rencana = strtotime($p['tanggal_kembali_rencana']);
              $tgl_sekarang = strtotime(date('Y-m-d'));
              $terlambat = ($tgl_sekarang > $tgl_rencana);
              $hari_terlambat = floor(($tgl_sekarang - $tgl_rencana) / (60 * 60 * 24));
              
              ?>
              <tr <?php echo $terlambat ? 'class="table-danger"' : ''; ?>>
                <td><?php echo $no++; ?></td>
                <td>
                  <span class="badge badge-dark">
                    <i class="fas fa-user mr-1"></i> <?php echo htmlspecialchars($p['nama_lengkap']); ?>
                  </span>
                </td>
                <td>
                  <span class="badge badge-primary">
                    <i class="fas fa-tools mr-1"></i> <?php echo htmlspecialchars($p['nama_alat']); ?>
                  </span>
                </td>
                <td>
                  <i class="fas fa-calendar-check text-success mr-1"></i> 
                  <?php echo date('d/m/Y', strtotime($p['tanggal_pinjam'])); ?>
                </td>
                <td>
                  <i class="fas fa-calendar-alt <?php echo $terlambat ? 'text-danger' : 'text-warning'; ?> mr-1"></i>
                  <?php echo date('d/m/Y', strtotime($p['tanggal_kembali_rencana'])); ?>
                  <?php if($terlambat): ?>
                    <br><small class="text-danger"><i class="fas fa-exclamation-triangle"></i> Terlambat <?php echo $hari_terlambat; ?> hari</small>
                  <?php endif; ?>
                </td>
                <td>
                  <?php if($terlambat): ?>
                    <span class="badge badge-danger badge-lg">
                      <i class="fas fa-exclamation-triangle mr-1"></i> Terlambat
                    </span>
                    <br><small class="text-muted"><?php echo $hari_terlambat; ?> hari</small>
                  <?php else: ?>
                    <span class="badge badge-warning badge-lg">
                      <i class="fas fa-clock mr-1"></i> Dipinjam
                    </span>
                  <?php endif; ?>
                </td>
                <td class="text-center">
                  <button class="btn btn-success btn-sm btn-konfirmasi" 
                          data-id="<?php echo $p['id']; ?>" 
                          data-peminjam="<?php echo htmlspecialchars($p['nama_lengkap']); ?>" 
                          data-alat="<?php echo htmlspecialchars($p['nama_alat']); ?>"
                          data-terlambat="<?php echo $terlambat ? 'yes' : 'no'; ?>"
                          data-hari="<?php echo $hari_terlambat; ?>">
                    <i class="fas fa-check-circle"></i> Konfirmasi Kembali
                  </button>
                </td>
              </tr>
              <?php endwhile; ?>
            </tbody>
          </table>
          <?php else: ?>
          <div class="alert alert-success text-center">
            <i class="fas fa-check-circle fa-3x mb-3"></i>
            <h4>Tidak ada alat yang sedang dipinjam!</h4>
            <p>Semua alat telah dikembalikan atau belum ada peminjaman yang disetujui.</p>
            <!-- <a href="daftar_alat.php" class="btn btn-primary mt-3">
              <i class="fas fa-tools mr-1"></i> Lihat Daftar Alat Tersedia
            </a> -->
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
    // Konfirmasi SweetAlert sebelum pengembalian
    $('.btn-konfirmasi').on('click', function() {
        var id = $(this).data('id');
        var peminjam = $(this).data('peminjam');
        var alat = $(this).data('alat');
        var terlambat = $(this).data('terlambat');
        var hari = $(this).data('hari');
        
        var htmlContent = '<div class="text-left">' +
                          '<p><strong><i class="fas fa-user mr-1"></i> Peminjam:</strong> ' + peminjam + '</p>' +
                          '<p><strong><i class="fas fa-tools mr-1"></i> Alat:</strong> ' + alat + '</p>';
        
        if (terlambat === 'yes') {
            htmlContent += '<div class="alert alert-warning">' +
                           '<p class="mb-1"><i class="fas fa-exclamation-triangle text-danger mr-1"></i> <strong>PERINGATAN: Pengembalian Terlambat!</strong></p>' +
                           '<p class="mb-0">Peminjam terlambat mengembalikan alat selama <strong>' + hari + ' hari</strong>.</p>' +
                           '</div>';
        }
        
        htmlContent += '<hr>' +
                       '<p class="text-info"><i class="fas fa-question-circle mr-1"></i> <strong>Apakah alat ini sudah dikembalikan secara fisik?</strong></p>' +
                       '<p class="text-muted small">Pastikan alat telah diterima dalam kondisi baik sebelum mengkonfirmasi.</p>' +
                       '</div>';
        
        Swal.fire({
            title: '<i class="fas fa-clipboard-check mr-2"></i>Konfirmasi Pengembalian',
            html: htmlContent,
            icon: terlambat === 'yes' ? 'warning' : 'question',
            showCancelButton: true,
            confirmButtonText: '<i class="fas fa-check-circle mr-1"></i> Ya, Sudah Dikembalikan',
            cancelButtonText: '<i class="fas fa-times mr-1"></i> Belum/Batal',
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
                    title: '<i class="fas fa-spinner fa-spin mr-2"></i>Memproses...',
                    html: '<p class="text-muted small">Mohon tunggu sebentar</p>',
                    allowOutsideClick: false,
                    didOpen: () => {
                        Swal.showLoading(null);
                    }
                });
                
                // Redirect ke URL konfirmasi
                window.location.href = 'pengembalian_monitor.php?kembali=' + id;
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
        timer: 3000,
        timerProgressBar: true
    });
    <?php 
    unset($_SESSION['alert']); 
    endif; 
    ?>
});
</script>

<style>
.badge-lg {
    font-size: 1.1rem;
    padding: 0.6rem 1rem;
}
.table-danger {
    background-color: #fff5f5 !important;
}
</style>