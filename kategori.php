<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: dashboard.php");
    exit();
}
require_once 'config/database.php';

// Success message handling
$success_msg = $_SESSION['success'] ?? '';
unset($_SESSION['success']);

// ADD CATEGORY
if (isset($_POST['tambah'])) {
    $nama = trim($_POST['nama_kategori']);
    if (!empty($nama)) {
        $stmt = $conn->prepare("INSERT INTO kategori (nama_kategori) VALUES (?)");
        $stmt->bind_param("s", $nama);
        $stmt->execute();
        $_SESSION['success'] = "Kategori berhasil ditambahkan!";
        header("Location: kategori.php");
        exit();
    }
}

// EDIT CATEGORY
if (isset($_POST['edit'])) {
    $id = filter_var($_POST['id'], FILTER_VALIDATE_INT);
    $nama = trim($_POST['nama_kategori']);
    
    if ($id && !empty($nama)) {
        $stmt = $conn->prepare("UPDATE kategori SET nama_kategori = ? WHERE id = ?");
        $stmt->bind_param("si", $nama, $id);
        $stmt->execute();
        
        $_SESSION['success'] = "Kategori berhasil diupdate!";
        header("Location: kategori.php");
        exit();
    }
}

// DELETE CATEGORY
if (isset($_GET['hapus'])) {
    $id = filter_var($_GET['hapus'], FILTER_VALIDATE_INT);
    if ($id) {
        // Cek apakah kategori sedang digunakan
        $check = $conn->prepare("SELECT COUNT(*) as count FROM alat WHERE id_kategori = ?");
        $check->bind_param("i", $id);
        $check->execute();
        $result = $check->get_result();
        $row = $result->fetch_assoc();
        
        if ($row['count'] > 0) {
            $_SESSION['success'] = "Gagal menghapus! Kategori masih digunakan oleh " . $row['count'] . " alat.";
            header("Location: kategori.php");
            exit();
        }
        
        $stmt = $conn->prepare("DELETE FROM kategori WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $_SESSION['success'] = "Kategori berhasil dihapus!";
        header("Location: kategori.php");
        exit();
    }
}

$kategori = $conn->query("SELECT * FROM kategori ORDER BY nama_kategori ASC");
$total_kategori = $kategori->num_rows;

include 'includes/header.php';
include 'includes/sidebar.php';
?>

<div class="content-wrapper">
  <section class="content-header">
    <div class="container-fluid">
      <div class="row mb-2">
        <div class="col-sm-6">
          <h1><i class="fas fa-folder-open"></i> Kategori Alat</h1>
        </div>
        <div class="col-sm-6">
          <ol class="breadcrumb float-sm-right">
            <li class="breadcrumb-item"><a href="dashboard.php">Home</a></li>
            <li class="breadcrumb-item active">Kategori</li>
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
            <p>Halaman ini menampilkan daftar kategori alat.</p>
          </div>
        </div>
      </div>
      
      <div class="card card-primary card-outline">
        <div class="card-header">
          <h3 class="card-title"><i class="fas fa-list"></i> Daftar Kategori</h3>
          <div class="card-tools">
            <span class="badge badge-primary"><i class="fas fa-folder"></i> <?php echo $total_kategori; ?> Kategori</span>
          </div>
        </div>
        <div class="card-body">
          <!-- Tombol Tambah Kategori -->
          <button class="btn btn-primary mb-3" data-toggle="modal" data-target="#tambahModal">
            <i class="fas fa-plus"></i> Tambah Kategori Baru
          </button>
          
          <?php if($total_kategori > 0): ?>
          <table class="table table-bordered table-hover datatable">
            <thead>
              <tr>
                <th style="width: 5%;"><i class="fas fa-hashtag"></i> No</th>
                <th><i class="fas fa-folder"></i> Nama Kategori</th>
                <th style="width: 20%;"><i class="fas fa-cogs"></i> Aksi</th>
              </tr>
            </thead>
            <tbody>
              <?php 
              $no = 1; 
              while($k = $kategori->fetch_assoc()): 
              ?>
              <tr>
                <td><?php echo $no++; ?></td>
                <td><?php echo htmlspecialchars($k['nama_kategori']); ?></td>
                <td class="text-center">
                  <button class="btn btn-warning btn-sm btn-edit mr-1" 
                          data-id="<?php echo $k['id']; ?>" 
                          data-nama="<?php echo htmlspecialchars($k['nama_kategori']); ?>"
                          title="Edit Kategori">
                    <i class="fas fa-edit"></i> Edit
                  </button>
                  <button class="btn btn-danger btn-sm btn-hapus" 
                          data-id="<?php echo $k['id']; ?>" 
                          data-nama="<?php echo htmlspecialchars($k['nama_kategori']); ?>"
                          title="Hapus Kategori">
                    <i class="fas fa-trash"></i> Hapus
                  </button>
                </td>
              </tr>
              <?php endwhile; ?>
            </tbody>
          </table>
          <?php else: ?>
          <div class="alert alert-info text-center">
            <i class="fas fa-folder-open fa-3x mb-3"></i>
            <h4>Belum ada kategori!</h4>
            <p>Tambahkan kategori baru menggunakan tombol di atas untuk memulai.</p>
          </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </section>
</div>

<!-- Tambah Modal -->
<div class="modal fade" id="tambahModal" tabindex="-1" role="dialog">
  <div class="modal-dialog" role="document">
    <div class="modal-content">
      <form method="post">
        <div class="modal-header bg-primary">
          <h5 class="modal-title">
            <i class="fas fa-plus-circle mr-2"></i>Tambah Kategori Baru
          </h5>
          <button type="button" class="close" data-dismiss="modal" aria-label="Close">
            <span aria-hidden="true">&times;</span>
          </button>
        </div>
        <div class="modal-body">
          <div class="form-group">
            <label for="tambah-nama">
              <i class="fas fa-folder mr-1"></i> Nama Kategori
            </label>
            <div class="input-group">
              <div class="input-group-prepend">
                <span class="input-group-text"><i class="fas fa-plus"></i></span>
              </div>
              <input type="text" class="form-control" name="nama_kategori" id="tambah-nama" placeholder="Masukkan nama kategori..." required>
            </div>
            <small class="text-muted">Contoh: Elektronik, Furniture, Alat Tulis, dll.</small>
          </div>
        </div>
        <div class="modal-footer justify-content-between">
          <button type="button" class="btn btn-secondary" data-dismiss="modal">
            <i class="fas fa-times mr-1"></i> Batal
          </button>
          <button type="submit" name="tambah" class="btn btn-primary">
            <i class="fas fa-save mr-1"></i> Simpan Kategori
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Edit Modal -->
<div class="modal fade" id="editModal" tabindex="-1" role="dialog">
  <div class="modal-dialog" role="document">
    <div class="modal-content">
      <form method="post">
        <div class="modal-header bg-warning">
          <h5 class="modal-title">
            <i class="fas fa-edit mr-2"></i>Edit Kategori
          </h5>
          <button type="button" class="close" data-dismiss="modal" aria-label="Close">
            <span aria-hidden="true">&times;</span>
          </button>
        </div>
        <div class="modal-body">
          <input type="hidden" name="id" id="edit-id">
          <div class="form-group">
            <label for="edit-nama">
              <i class="fas fa-folder mr-1"></i> Nama Kategori
            </label>
            <div class="input-group">
              <div class="input-group-prepend">
                <span class="input-group-text"><i class="fas fa-edit"></i></span>
              </div>
              <input type="text" class="form-control" name="nama_kategori" id="edit-nama" placeholder="Edit nama kategori..." required>
            </div>
          </div>
        </div>
        <div class="modal-footer justify-content-between">
          <button type="button" class="btn btn-secondary" data-dismiss="modal">
            <i class="fas fa-times mr-1"></i> Batal
          </button>
          <button type="submit" name="edit" class="btn btn-warning">
            <i class="fas fa-save mr-1"></i> Simpan Perubahan
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php include 'includes/footer.php'; ?>

<!-- SWEET ALERT 2 -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
  // Show success message
  <?php if (!empty($success_msg)): ?>
    const msg = '<?= addslashes($success_msg) ?>';
    const isSuccess = msg.includes('berhasil');
    
    Swal.fire({
      icon: isSuccess ? 'success' : 'error',
      title: isSuccess ? 'Berhasil!' : 'Gagal!',
      text: msg,
      timer: 3000,
      timerProgressBar: true,
      showConfirmButton: false
    });
  <?php endif; ?>

  // Edit button handler
  document.querySelectorAll('.btn-edit').forEach(button => {
    button.addEventListener('click', function() {
      document.getElementById('edit-id').value = this.dataset.id;
      document.getElementById('edit-nama').value = this.dataset.nama;
      $('#editModal').modal('show');
    });
  });

  // Delete button handler
  document.querySelectorAll('.btn-hapus').forEach(button => {
    button.addEventListener('click', function() {
      const id = this.dataset.id;
      const nama = this.dataset.nama;
      
      Swal.fire({
        title: '<i class="fas fa-exclamation-triangle text-warning mr-2"></i>Konfirmasi Hapus',
        html: '<div class="text-left">' +
              '<p><strong>Anda akan menghapus kategori:</strong></p>' +
              '<p class="ml-3"><i class="fas fa-folder text-danger mr-1"></i> <strong>' + nama + '</strong></p>' +
              '<p class="text-danger"><i class="fas fa-exclamation-circle mr-1"></i> <strong>Peringatan!</strong></p>' +
              '<p class="text-muted small ml-3">• Kategori yang dihapus tidak dapat dikembalikan</p>' +
              '<p class="text-muted small ml-3">• Pastikan tidak ada alat yang menggunakan kategori ini</p>' +
              '</div>',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: '<i class="fas fa-trash mr-1"></i> Ya, Hapus!',
        cancelButtonText: '<i class="fas fa-times mr-1"></i> Batal',
        reverseButtons: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6',
        customClass: {
          confirmButton: 'btn btn-danger mr-2',
          cancelButton: 'btn btn-secondary'
        },
        buttonsStyling: false
      }).then((result) => {
        if (result.isConfirmed) {
          Swal.fire({
            title: 'Menghapus...',
            html: '<p class="text-muted small">Mohon tunggu sebentar</p>',
            allowOutsideClick: false,
            didOpen: () => {
              Swal.showLoading();
            }
          });
          window.location.href = `kategori.php?hapus=${id}`;
        }
      });
    });
  });
});
</script>