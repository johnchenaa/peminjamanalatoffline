<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
require_once 'config/database.php';

// Pagination setup
$limit = 6; // Items per page
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

// Search setup
$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';
$search_query = "";
if (!empty($search)) {
    $search_query = "WHERE (alat.nama_alat LIKE '%$search%' OR kategori.nama_kategori LIKE '%$search%') AND stok > 0";
} else {
    $search_query = "WHERE stok > 0";
}

// Get total count for pagination
$count_result = mysqli_query($conn, "SELECT COUNT(*) as total FROM alat LEFT JOIN kategori ON alat.id_kategori = kategori.id $search_query");
$total_row = mysqli_fetch_assoc($count_result)['total'];
$total_pages = ceil($total_row / $limit);

// Flag untuk menampilkan SweetAlert
$show_sweetalert = false;

if (isset($_POST['pinjam'])) {
    $id_user = $_SESSION['user_id'];
    $id_alat = $_POST['id_alat'];
    $tgl_pinjam = $_POST['tanggal_pinjam'];
    $tgl_kembali = $_POST['tanggal_kembali'];
    $jumlah = $_POST['jumlah'];
    
    $result = mysqli_query($conn, "INSERT INTO peminjaman (id_user, id_alat, tanggal_pinjam, tanggal_kembali_rencana, jumlah, status) 
                        VALUES ('$id_user', '$id_alat', '$tgl_pinjam', '$tgl_kembali', '$jumlah', 'pending')");
    
    if($result) {
        $show_sweetalert = true;
        $alert_message = "Permohonan pinjam berhasil dikirim!";
        $alert_type = "success";
    } else {
        $show_sweetalert = true;
        $alert_message = "Gagal mengajukan pinjaman. Silakan coba lagi!";
        $alert_type = "error";
    }
}

// Fetch data with pagination and search
$alat_query = "SELECT alat.*, kategori.nama_kategori FROM alat 
               LEFT JOIN kategori ON alat.id_kategori = kategori.id 
               $search_query 
               LIMIT $limit OFFSET $offset";
$alat = mysqli_query($conn, $alat_query);

include 'includes/header.php';
include 'includes/sidebar.php';
?>

<!-- SweetAlert2 CSS -->
<link rel="stylesheet" href="assets/css/sweetalert2.min.css">

<div class="content-wrapper">
  <section class="content-header">
    <div class="container-fluid">
      <div class="row mb-2">
        <div class="col-sm-6">
          <h1><i class="fas fa-tools"></i> Daftar Alat Tersedia</h1>
        </div>
        <div class="col-sm-6">
          <ol class="breadcrumb float-sm-right">
            <li class="breadcrumb-item"><a href="dashboard.php">Home</a></li>
            <li class="breadcrumb-item active">Daftar Alat</li>
          </ol>
        </div>
      </div>
    </div>
  </section>

  <section class="content">
    <div class="container-fluid">
      <!-- Search Form -->
      <div class="row mb-3">
        <div class="col-md-6">
          <form method="GET" action="" class="form-inline">
            <div class="input-group input-group-sm">
              <input type="text" name="search" class="form-control" placeholder="Cari alat atau kategori..." 
                     value="<?php echo htmlspecialchars($search); ?>">
              <div class="input-group-append">
                <button type="submit" class="btn btn-primary">
                  <i class="fas fa-search"></i> Cari
                </button>
                <?php if(!empty($search)): ?>
                <a href="daftar_alat.php" class="btn btn-default">
                  <i class="fas fa-times"></i> Reset
                </a>
                <?php endif; ?>
              </div>
            </div>
          </form>
        </div>
        <div class="col-md-6 text-right">
          <div class="stat-badge">
            <i class="fas fa-list-alt"></i> 
            <strong>Menampilkan <?php echo mysqli_num_rows($alat); ?></strong> dari <strong><?php echo $total_row; ?></strong> alat tersedia
          </div>
        </div>
      </div>

      <!-- Alat Cards -->
      <div class="row">
        <?php if(mysqli_num_rows($alat) > 0): ?>
          <?php while($a = mysqli_fetch_assoc($alat)): ?>
          <div class="col-md-4 mb-4">
            <div class="card card-outline card-primary h-100 shadow-sm hover-card">
              <!-- Gambar Alat -->
              <div class="card-img-top-wrapper">
                <?php if (!empty($a['gambar']) && file_exists('uploads/alat/' . $a['gambar'])): ?>
                  <img src="uploads/alat/<?php echo htmlspecialchars($a['gambar']); ?>" 
                       class="card-img-top img-fluid img-thumbnail clickable-image" 
                       alt="<?php echo htmlspecialchars($a['nama_alat']); ?>"
                       style="height: 200px; object-fit: cover; cursor: pointer;"
                       onclick="openImageModal('<?php echo htmlspecialchars($a['gambar']); ?>', '<?php echo htmlspecialchars($a['nama_alat']); ?>')">
                <?php else: ?>
                  <div class="no-image-placeholder" style="height: 200px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                    <i class="fas fa-tools fa-4x text-white"></i>
                    <p class="text-white mt-2">Tidak ada gambar</p>
                  </div>
                <?php endif; ?>
              </div>
              
              <div class="card-header">
                <h5 class="card-title mb-0">
                  <i class="fas fa-tag"></i> <?php echo htmlspecialchars($a['nama_alat']); ?>
                </h5>
              </div>
              
              <div class="card-body">
                <div class="info-item mb-2">
                  <i class="fas fa-folder text-primary"></i> 
                  <strong>Kategori:</strong> 
                  <span class="badge badge-info"><?php echo htmlspecialchars($a['nama_kategori'] ?? 'Tanpa Kategori'); ?></span>
                </div>
                
                <div class="info-item mb-2">
                  <i class="fas fa-barcode text-primary"></i> 
                  <strong>Kode:</strong> 
                  <span class="badge badge-secondary"><?php echo htmlspecialchars($a['kode_alat']); ?></span>
                </div>
                
                <div class="info-item mb-2">
                  <i class="fas fa-database text-primary"></i> 
                  <strong>Stok Tersedia:</strong> 
                  <span class="badge badge-success badge-lg">
                    <i class="fas fa-check-circle"></i> <?php echo $a['stok']; ?>
                  </span>
                </div>
                
                <?php if (!empty($a['deskripsi'])): ?>
                <div class="info-item">
                  <i class="fas fa-sticky-note text-primary"></i> 
                  <strong>Deskripsi:</strong>
                  <p class="mt-2 mb-0 text-muted small"><?php echo nl2br(htmlspecialchars($a['deskripsi'])); ?></p>
                </div>
                <?php endif; ?>
              </div>
              
              <div class="card-footer bg-white">
                <button class="btn btn-success btn-block btn-lg" 
                        data-toggle="modal" 
                        data-target="#modalPinjam<?php echo $a['id']; ?>">
                  <i class="fas fa-book"></i> Ajukan Peminjaman
                </button>
              </div>
            </div>
          </div>

          <!-- Modal Peminjaman -->
          <div class="modal fade" id="modalPinjam<?php echo $a['id']; ?>">
            <div class="modal-dialog">
              <div class="modal-content">
                <form action="" method="post">
                  <input type="hidden" name="id_alat" value="<?php echo $a['id']; ?>">
                  <div class="modal-header bg-primary">
                    <h4 class="modal-title text-white">
                      <i class="fas fa-book"></i> Form Peminjaman
                      <br><small class="text-white"><?php echo htmlspecialchars($a['nama_alat']); ?></small>
                    </h4>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                      <span aria-hidden="true" class="text-white">&times;</span>
                    </button>
                  </div>
                  <div class="modal-body">
                    <div class="form-group">
                      <label><i class="fas fa-calendar-check"></i> Tanggal Pinjam</label>
                      <input type="date" name="tanggal_pinjam" class="form-control" 
                             value="<?php echo date('Y-m-d'); ?>" required>
                    </div>
                    <div class="form-group">
                      <label><i class="fas fa-calendar-times"></i> Rencana Kembali</label>
                      <input type="date" name="tanggal_kembali" class="form-control" required>
                    </div>
                    <div class="form-group">
                      <label><i class="fas fa-cubes"></i> Jumlah yang Dipinjam</label>
                      <input type="number" name="jumlah" class="form-control" 
                             max="<?php echo $a['stok']; ?>" min="1" value="1" required>
                      <small class="form-text text-muted">
                        <i class="fas fa-info-circle"></i> Stok tersedia: <strong><?php echo $a['stok']; ?></strong> unit
                      </small>
                    </div>
                  </div>
                  <div class="modal-footer justify-content-between">
                    <button type="button" class="btn btn-default" data-dismiss="modal">
                      <i class="fas fa-times"></i> Batal
                    </button>
                    <button type="submit" name="pinjam" class="btn btn-primary">
                      <i class="fas fa-paper-plane"></i> Ajukan Pinjam
                    </button>
                  </div>
                </form>
              </div>
            </div>
          </div>
          <?php endwhile; ?>
        <?php else: ?>
          <div class="col-12">
            <div class="card card-outline card-info">
              <div class="card-body text-center py-5">
                <i class="fas fa-search fa-4x text-muted mb-3"></i>
                <h4 class="text-muted">Tidak ada alat yang ditemukan</h4>
                <p class="text-muted">
                  <?php if(!empty($search)): ?>
                    Coba cari dengan kata kunci lain atau 
                    <a href="daftar_alat.php" class="text-primary">tampilkan semua alat</a>.
                  <?php else: ?>
                    Saat ini tidak ada alat yang tersedia untuk dipinjam.
                  <?php endif; ?>
                </p>
              </div>
            </div>
          </div>
        <?php endif; ?>
      </div>

      <!-- Pagination -->
      <?php if($total_pages > 1): ?>
      <div class="row">
        <div class="col-12">
          <nav aria-label="Pagination">
            <ul class="pagination justify-content-center flex-wrap">
              <!-- Previous Button -->
              <li class="page-item <?php echo ($page <= 1) ? 'disabled' : ''; ?>">
                <a class="page-link" href="?page=<?php echo $page-1; ?><?php echo !empty($search) ? '&search='.$search : ''; ?>">
                  <i class="fas fa-chevron-left"></i> Sebelumnya
                </a>
              </li>

              <!-- Page Numbers -->
              <?php
              $start_page = max(1, $page - 2);
              $end_page = min($total_pages, $page + 2);
              
              if($start_page > 1):
              ?>
                <li class="page-item"><a class="page-link" href="?page=1<?php echo !empty($search) ? '&search='.$search : ''; ?>">1</a></li>
                <?php if($start_page > 2): ?>
                  <li class="page-item disabled"><span class="page-link">...</span></li>
                <?php endif; ?>
              <?php endif; ?>

              <?php for($i = $start_page; $i <= $end_page; $i++): ?>
                <li class="page-item <?php echo ($i == $page) ? 'active' : ''; ?>">
                  <a class="page-link" href="?page=<?php echo $i; ?><?php echo !empty($search) ? '&search='.$search : ''; ?>">
                    <?php echo $i; ?>
                  </a>
                </li>
              <?php endfor; ?>

              <?php if($end_page < $total_pages): ?>
                <?php if($end_page < $total_pages - 1): ?>
                  <li class="page-item disabled"><span class="page-link">...</span></li>
                <?php endif; ?>
                <li class="page-item"><a class="page-link" href="?page=<?php echo $total_pages; ?><?php echo !empty($search) ? '&search='.$search : ''; ?>"><?php echo $total_pages; ?></a></li>
              <?php endif; ?>

              <!-- Next Button -->
              <li class="page-item <?php echo ($page >= $total_pages) ? 'disabled' : ''; ?>">
                <a class="page-link" href="?page=<?php echo $page+1; ?><?php echo !empty($search) ? '&search='.$search : ''; ?>">
                  Selanjutnya <i class="fas fa-chevron-right"></i>
                </a>
              </li>
            </ul>
          </nav>
        </div>
      </div>
      <?php endif; ?>
    </div>
  </section>
</div>

<!-- MODAL GLOBAL UNTUK ZOOM GAMBAR -->
<div class="modal fade" id="globalImageModal" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
    <div class="modal-content">
      <div class="modal-header bg-primary">
        <h5 class="modal-title text-white">
          <i class="fas fa-image"></i> <span id="modalImageName"></span>
        </h5>
        <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <div class="modal-body text-center">
        <img id="modalImageDisplay" src="" alt="Gambar Alat" class="img-fluid rounded mx-auto d-block">
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-dismiss="modal">
          <i class="fas fa-times"></i> Tutup
        </button>
      </div>
    </div>
  </div>
</div>

<?php include 'includes/footer.php'; ?>

<!-- SweetAlert2 JS -->
<script src="assets/js/sweetalert2.min.js"></script>

<!-- Custom CSS untuk Card -->
<style>
.hover-card {
  transition: all 0.3s ease;
  border-radius: 10px;
}
.hover-card:hover {
  transform: translateY(-5px);
  box-shadow: 0 10px 25px rgba(0,0,0,0.15) !important;
}
.card-img-top-wrapper {
  overflow: hidden;
  border-radius: 10px 10px 0 0;
}
.card-img-top {
  transition: transform 0.3s ease;
}
.card-img-top:hover {
  transform: scale(1.05);
}
.no-image-placeholder {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  color: #fff;
  font-weight: bold;
  text-align: center;
}
.info-item {
  padding: 8px 0;
  border-bottom: 1px solid #f0f0f0;
}
.info-item:last-child {
  border-bottom: none;
}
.badge-lg {
  font-size: 1.1rem;
  padding: 0.6rem 1rem;
}


/* Stat Badge - Style Biru Modern */
.stat-badge {
  display: inline-block;
  background: linear-gradient(135deg, #3498db 0%, #2980b9 100%);
  color: white;
  padding: 8px 20px;
  border-radius: 50px;
  font-size: 0.95rem;
  font-weight: 500;
  box-shadow: 0 4px 12px rgba(52, 152, 219, 0.3);
  transition: all 0.3s ease;
}
.stat-badge:hover {
  transform: translateY(-2px);
  box-shadow: 0 6px 16px rgba(52, 152, 219, 0.4);
}
.stat-badge i {
  margin-right: 8px;
  font-size: 1.1rem;
}
</style>

<!-- JavaScript untuk Modal Gambar -->
<script>
// Function untuk membuka modal gambar
function openImageModal(imagePath, imageName) {
    // Set gambar dan judul
    document.getElementById('modalImageDisplay').src = 'uploads/alat/' + imagePath;
    document.getElementById('modalImageName').textContent = imageName;
    
    // Buka modal
    $('#globalImageModal').modal('show');
}

// Reset gambar saat modal ditutup
$('#globalImageModal').on('hidden.bs.modal', function () {
    document.getElementById('modalImageDisplay').src = '';
});
</script>

<!-- SweetAlert Script -->
<?php if($show_sweetalert): ?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    Swal.fire({
        icon: '<?php echo $alert_type; ?>',
        title: '<?php echo $alert_type === "success" ? "Berhasil!" : "Gagal!"; ?>',
        text: '<?php echo $alert_message; ?>',
        confirmButtonText: 'OK',
        timer: <?php echo $alert_type === "success" ? 3000 : 5000; ?>,
        timerProgressBar: <?php echo $alert_type === "success" ? "true" : "false"; ?>,
        willClose: () => {
            <?php if($alert_type === "success"): ?>
            window.location.href = 'pinjam_saya.php';
            <?php endif; ?>
        }
    });
});
</script>
<?php endif; ?>