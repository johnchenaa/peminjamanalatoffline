<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: dashboard.php");
    exit();
}
require_once 'config/database.php';

// Define upload directory and allowed extensions
define('UPLOAD_DIR', 'uploads/alat/');
define('ALLOWED_EXTS', ['jpg', 'jpeg', 'png', 'gif']);
define('MAX_SIZE', 2 * 1024 * 1024);

// Create upload directory if not exists
if (!is_dir(UPLOAD_DIR)) {
    mkdir(UPLOAD_DIR, 0755, true);
}

// Handle image upload with validation
function handleImageUpload($file, $currentImage = null) {
    global $conn;
    
    // If no new file uploaded, keep current image
    if (!isset($file) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return $currentImage;
    }
    
    // Validate upload errors
    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new Exception('Error uploading file: ' . $file['error']);
    }
    
    // Validate file size
    if ($file['size'] > MAX_SIZE) {
        throw new Exception('File size exceeds 2MB limit');
    }
    
    // Validate file extension
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ALLOWED_EXTS)) {
        throw new Exception('Invalid file type. Only JPG, JPEG, PNG, GIF allowed');
    }
    
    // Generate unique filename
    $newFilename = 'alat_' . time() . '_' . uniqid() . '.' . $ext;
    $targetPath = UPLOAD_DIR . $newFilename;
    
    // Delete old image if exists
    if ($currentImage && file_exists(UPLOAD_DIR . $currentImage)) {
        unlink(UPLOAD_DIR . $currentImage);
    }
    
    // Move uploaded file
    if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
        throw new Exception('Failed to save uploaded file');
    }
    
    return $newFilename;
}

// Process tambah alat
if (isset($_POST['tambah'])) {
    try {
        $kode = mysqli_real_escape_string($conn, $_POST['kode_alat']);
        $nama = mysqli_real_escape_string($conn, $_POST['nama_alat']);
        $kat = mysqli_real_escape_string($conn, $_POST['id_kategori']);
        $stok = (int)$_POST['stok'];
        $desc = mysqli_real_escape_string($conn, $_POST['deskripsi']);
        
        // Handle image upload
        $gambar = null;
        if (!empty($_FILES['gambar']['name'])) {
            $gambar = handleImageUpload($_FILES['gambar']);
        }
        
        // Cek kode duplicate
        $check_kode = mysqli_query($conn, "SELECT id FROM alat WHERE kode_alat = '$kode'");
        if (mysqli_num_rows($check_kode) > 0) {
            $_SESSION['form_data'] = $_POST;
            $_SESSION['swal'] = [
                'type' => 'warning', 
                'title' => 'Peringatan!', 
                'text' => 'Kode alat "' . htmlspecialchars($kode) . '" sudah digunakan.'
            ];
            header("Location: alat.php");
            exit();
        }
        
        // Insert new record
        $gambar_val = $gambar ? "'$gambar'" : "NULL";
        $query = "INSERT INTO alat (kode_alat, nama_alat, id_kategori, stok, deskripsi, gambar) 
                  VALUES ('$kode', '$nama', '$kat', $stok, '$desc', $gambar_val)";
        
        if (mysqli_query($conn, $query)) {
            $_SESSION['swal'] = ['type' => 'success', 'title' => 'Berhasil', 'text' => 'Alat berhasil ditambahkan'];
        } else {
            throw new Exception('Database error: ' . mysqli_error($conn));
        }
        
        header("Location: alat.php");
        exit();
        
    } catch (Exception $e) {
        $_SESSION['form_data'] = $_POST;
        $_SESSION['swal'] = [
            'type' => 'error',
            'title' => 'Gagal!',
            'text' => $e->getMessage()
        ];
        header("Location: alat.php");
        exit();
    }
}

// Process update alat
if (isset($_POST['update'])) {
    try {
        $id = (int)$_POST['id'];
        $kode = mysqli_real_escape_string($conn, $_POST['kode_alat']);
        $nama = mysqli_real_escape_string($conn, $_POST['nama_alat']);
        $kat = mysqli_real_escape_string($conn, $_POST['id_kategori']);
        $stok = (int)$_POST['stok'];
        $desc = mysqli_real_escape_string($conn, $_POST['deskripsi']);
        
        // Get current image filename
        $current = mysqli_fetch_assoc(mysqli_query($conn, "SELECT gambar FROM alat WHERE id = $id"));
        $currentImage = $current['gambar'] ?? null;
        
        // Handle image upload
        $gambar = $currentImage;
        if (!empty($_FILES['gambar']['name'])) {
            $gambar = handleImageUpload($_FILES['gambar'], $currentImage);
        }
        
        // Cek kode duplicate (exclude current record)
        $check_kode = mysqli_query($conn, "SELECT id FROM alat WHERE kode_alat = '$kode' AND id != $id");
        if (mysqli_num_rows($check_kode) > 0) {
            $_SESSION['swal'] = [
                'type' => 'warning', 
                'title' => 'Peringatan!', 
                'text' => 'Kode alat "' . htmlspecialchars($kode) . '" sudah digunakan oleh alat lain.'
            ];
            header("Location: alat.php");
            exit();
        }
        
        // Update record
        $gambar_val = $gambar ? "'$gambar'" : "NULL";
        $query = "UPDATE alat SET 
                  kode_alat='$kode', 
                  nama_alat='$nama', 
                  id_kategori='$kat', 
                  stok=$stok, 
                  deskripsi='$desc',
                  gambar=$gambar_val 
                  WHERE id=$id";
        
        if (mysqli_query($conn, $query)) {
            $_SESSION['swal'] = ['type' => 'success', 'title' => 'Berhasil', 'text' => 'Alat berhasil diperbarui'];
        } else {
            throw new Exception('Database error: ' . mysqli_error($conn));
        }
        
        header("Location: alat.php");
        exit();
        
    } catch (Exception $e) {
        $_SESSION['swal'] = [
            'type' => 'error',
            'title' => 'Gagal!',
            'text' => $e->getMessage()
        ];
        header("Location: alat.php");
        exit();
    }
}

// Process hapus alat - DIPERBAIKI DENGAN VALIDASI LENGKAP
if (isset($_GET['hapus'])) {
    $id = (int)$_GET['hapus'];
    
    // CEK APAKAH ALAT SEDANG DIPINJAM ATAU ADA PERMOHONAN PENDING
    $check_pinjam = mysqli_query($conn, "SELECT 
        COUNT(*) as total_active,
        SUM(CASE WHEN status = 'disetujui' THEN 1 ELSE 0 END) as total_dipinjam,
        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as total_pending
        FROM peminjaman 
        WHERE id_alat = $id AND status IN ('disetujui', 'pending')");
    
    $pinjam_info = mysqli_fetch_assoc($check_pinjam);
    $total_active = $pinjam_info['total_active'];
    $total_dipinjam = $pinjam_info['total_dipinjam'];
    $total_pending = $pinjam_info['total_pending'];
    
    // JIKA ADA PINJAMAN AKTIF, BLOCK PENGHAPUSAN
    if ($total_active > 0) {
        $messages = [];
        if ($total_dipinjam > 0) {
            $messages[] = "❌ Sedang dipinjam oleh <strong>$total_dipinjam user</strong>";
        }
        if ($total_pending > 0) {
            $messages[] = "⏳ Ada <strong>$total_pending permohonan</strong> yang menunggu persetujuan";
        }
        
        $_SESSION['swal'] = [
            'type' => 'error',
            'title' => 'Gagal Menghapus Alat!',
            'html' => '<div class="text-left">' .
                      '<p><i class="fas fa-exclamation-triangle text-danger mr-1"></i> <strong>Alat tidak dapat dihapus karena:</strong></p>' .
                      '<ul style="padding-left: 20px; margin-bottom: 0;">' . 
                      implode('', array_map(function($msg) { return "<li>$msg</li>"; }, $messages)) .
                      '</ul>' .
                      '<div class="alert alert-warning mt-3 mb-0">' .
                      '<i class="fas fa-lightbulb mr-1"></i> <strong>Solusi:</strong><br>' .
                      '• Tunggu sampai alat dikembalikan oleh peminjam<br>' .
                      '• Atau tolak permohonan pending di halaman <strong>Persetujuan</strong>' .
                      '</div>' .
                      '</div>',
            'showConfirmButton' => true,
            'confirmButtonText' => '<i class="fas fa-times mr-1"></i> Tutup',
            'confirmButtonColor' => '#d33'
        ];
        header("Location: alat.php");
        exit();
    }
    
    // LANJUTKAN PENGHAPUSAN JIKA AMAN
    $alat = mysqli_fetch_assoc(mysqli_query($conn, "SELECT gambar FROM alat WHERE id = $id"));
    if ($alat && !empty($alat['gambar']) && file_exists(UPLOAD_DIR . $alat['gambar'])) {
        unlink(UPLOAD_DIR . $alat['gambar']);
    }
    
    $delete_result = mysqli_query($conn, "DELETE FROM alat WHERE id = $id");
    
    if ($delete_result) {
        $_SESSION['swal'] = [
            'type' => 'success',
            'title' => 'Berhasil Dihapus!',
            'html' => '<div class="text-center">' .
                      '<i class="fas fa-check-circle fa-3x text-success mb-3"></i>' .
                      '<p class="mb-0">Alat berhasil dihapus dari sistem</p>' .
                      '</div>',
            'timer' => 3000,
            'timerProgressBar' => true,
            'showConfirmButton' => false
        ];
    } else {
        $_SESSION['swal'] = [
            'type' => 'error',
            'title' => 'Gagal!',
            'text' => 'Terjadi kesalahan saat menghapus alat. Silakan coba lagi.',
            'confirmButtonText' => 'OK'
        ];
    }
    
    header("Location: alat.php");
    exit();
}

// Fetch data
$alat = mysqli_query($conn, "SELECT alat.*, kategori.nama_kategori FROM alat 
                              LEFT JOIN kategori ON alat.id_kategori = kategori.id 
                              ORDER BY alat.id DESC");
$kategori_list = mysqli_query($conn, "SELECT * FROM kategori ORDER BY nama_kategori");

$form_data = $_SESSION['form_data'] ?? [];
unset($_SESSION['form_data']);

include 'includes/header.php';
include 'includes/sidebar.php';
?>

<div class="content-wrapper">
  <section class="content-header">
    <div class="container-fluid">
      <div class="row mb-2">
        <div class="col-sm-6">
          <h1><i class="fas fa-tools"></i> Data Alat</h1>
        </div>
        <div class="col-sm-6">
          <ol class="breadcrumb float-sm-right">
            <li class="breadcrumb-item"><a href="dashboard.php">Home</a></li>
            <li class="breadcrumb-item active">Data Alat</li>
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
            <p>Halaman ini menampilkan daftar semua alat yang tersedia dalam sistem.</p>
          </div>
        </div>
      </div>
      
      <div class="card card-primary card-outline">
        <div class="card-header">
          <h3 class="card-title"><i class="fas fa-list"></i> Daftar Alat</h3>
          <div class="card-tools">
            <span class="badge badge-primary"><?php echo mysqli_num_rows($alat); ?> Alat</span>
          </div>
        </div>
        <div class="card-body">
          <button class="btn btn-primary mb-3" data-toggle="modal" data-target="#modalAlat">
            <i class="fas fa-plus"></i> Tambah Alat Baru
          </button>
          <table class="table table-bordered table-hover datatable">
            <thead>
              <tr>
                <th style="width: 5%;"><i class="fas fa-hashtag"></i> No</th>
                <th style="width: 10%;"><i class="fas fa-image"></i> Gambar</th>
                <th><i class="fas fa-barcode"></i> Kode</th>
                <th><i class="fas fa-tools"></i> Nama Alat</th>
                <th><i class="fas fa-folder"></i> Kategori</th>
                <th><i class="fas fa-database"></i> Stok</th>
                <th style="width: 15%;"><i class="fas fa-cogs"></i> Aksi</th>
              </tr>
            </thead>
            <tbody>
              <?php 
              $no = 1;
              while($a = mysqli_fetch_assoc($alat)): 
              ?>
              <tr>
                <td><?php echo $no++; ?></td>
                <td class="text-center">
                  <?php if (!empty($a['gambar']) && file_exists(UPLOAD_DIR . $a['gambar'])): ?>
                    <div class="zoom-container" style="width:50px;height:50px;margin:0 auto;">
                      <img src="<?php echo UPLOAD_DIR . htmlspecialchars($a['gambar']); ?>" 
                           alt="Gambar <?php echo htmlspecialchars($a['nama_alat']); ?>"
                           class="img-thumbnail img-preview"
                           data-toggle="tooltip" 
                           title="<?php echo htmlspecialchars($a['nama_alat']); ?>"
                           style="width:100%;height:100%;object-fit:cover;cursor:pointer;"
                           onclick="showImageModal('<?php echo UPLOAD_DIR . htmlspecialchars($a['gambar']); ?>', '<?php echo htmlspecialchars($a['nama_alat']); ?>')">
                    </div>
                  <?php else: ?>
                    <div class="bg-secondary text-white d-flex align-items-center justify-content-center" style="width:50px;height:50px;border-radius:4px;">
                      <i class="fas fa-image"></i>
                    </div>
                  <?php endif; ?>
                </td>
                <td><strong><?php echo htmlspecialchars($a['kode_alat']); ?></strong></td>
                <td><?php echo htmlspecialchars($a['nama_alat']); ?></td>
                <td>
                  <span class="badge badge-info">
                    <i class="fas fa-folder"></i> <?php echo htmlspecialchars($a['nama_kategori'] ?? 'Tanpa Kategori'); ?>
                  </span>
                </td>
                <td>
                  <?php if($a['stok'] > 0): ?>
                    <span class="badge badge-success">
                      <i class="fas fa-check-circle"></i> <?php echo $a['stok']; ?> Tersedia
                    </span>
                  <?php else: ?>
                    <span class="badge badge-danger">
                      <i class="fas fa-times-circle"></i> Habis
                    </span>
                  <?php endif; ?>
                </td>
                <td class="text-center">
                  <button class="btn btn-warning btn-sm btn-edit mr-1" 
                          data-toggle="modal" 
                          data-target="#modalEdit<?php echo $a['id']; ?>"
                          title="Edit Alat">
                    <i class="fas fa-edit"></i> Edit
                  </button>
                  <button class="btn btn-danger btn-sm btn-hapus" 
                          onclick="confirmDelete(<?php echo $a['id']; ?>)"
                          title="Hapus Alat">
                    <i class="fas fa-trash"></i> Hapus
                  </button>
                </td>
              </tr>

              <!-- Modal Edit -->
              <div class="modal fade" id="modalEdit<?php echo $a['id']; ?>">
                <div class="modal-dialog">
                  <div class="modal-content">
                    <form action="" method="post" enctype="multipart/form-data">
                      <input type="hidden" name="id" value="<?php echo $a['id']; ?>">
                      <div class="modal-header">
                        <h4 class="modal-title"><i class="fas fa-edit"></i> Edit Alat - <?php echo htmlspecialchars($a['nama_alat']); ?></h4>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                          <span aria-hidden="true">&times;</span>
                        </button>
                      </div>
                      <div class="modal-body">
                        <?php if (!empty($a['gambar']) && file_exists(UPLOAD_DIR . $a['gambar'])): ?>
                        <div class="form-group">
                          <label><i class="fas fa-image"></i> Gambar Saat Ini</label><br>
                          <img src="<?php echo UPLOAD_DIR . htmlspecialchars($a['gambar']); ?>" 
                               alt="Preview" 
                               class="img-thumbnail mb-2"
                               style="max-width: 100%; height: auto; max-height: 200px;">
                          <div class="alert alert-info small">
                            <i class="fas fa-info-circle"></i> Pilih gambar baru untuk mengganti gambar saat ini. Gambar lama akan otomatis terhapus.
                          </div>
                        </div>
                        <?php endif; ?>
                        
                        <div class="form-group">
                          <label><i class="fas fa-barcode"></i> Kode Alat</label>
                          <input type="text" name="kode_alat" class="form-control" value="<?php echo htmlspecialchars($a['kode_alat']); ?>" required>
                        </div>
                        <div class="form-group">
                          <label><i class="fas fa-tools"></i> Nama Alat</label>
                          <input type="text" name="nama_alat" class="form-control" value="<?php echo htmlspecialchars($a['nama_alat']); ?>" required>
                        </div>
                        <div class="form-group">
                          <label><i class="fas fa-folder"></i> Kategori</label>
                          <select name="id_kategori" class="form-control" required>
                            <option value="">-- Pilih Kategori --</option>
                            <?php 
                            mysqli_data_seek($kategori_list, 0);
                            while($kl = mysqli_fetch_assoc($kategori_list)): ?>
                              <option value="<?php echo $kl['id']; ?>" <?php echo $kl['id'] == $a['id_kategori'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($kl['nama_kategori']); ?></option>
                            <?php endwhile; ?>
                          </select>
                        </div>
                        <div class="form-group">
                          <label><i class="fas fa-database"></i> Stok</label>
                          <input type="number" name="stok" class="form-control" value="<?php echo $a['stok']; ?>" min="0" required>
                        </div>
                        <div class="form-group">
                          <label><i class="fas fa-sticky-note"></i> Deskripsi</label>
                          <textarea name="deskripsi" class="form-control" rows="3"><?php echo htmlspecialchars($a['deskripsi']); ?></textarea>
                        </div>
                        <div class="form-group">
                          <label><i class="fas fa-image"></i> Gambar Baru (Opsional)</label>
                          <div class="custom-file">
                            <input type="file" name="gambar" class="custom-file-input" id="gambarEdit<?php echo $a['id']; ?>" accept="image/*">
                            <label class="custom-file-label" for="gambarEdit<?php echo $a['id']; ?>">Pilih gambar...</label>
                          </div>
                          <small class="form-text text-muted">Format: JPG, JPEG, PNG, GIF (Maks. 2MB)</small>
                          <div class="mt-2">
                            <img id="previewEdit<?php echo $a['id']; ?>" src="#" alt="Preview" class="img-thumbnail" style="max-width: 100%; max-height: 200px; display:none;">
                          </div>
                        </div>
                      </div>
                      <div class="modal-footer justify-content-between">
                        <button type="button" class="btn btn-default" data-dismiss="modal"><i class="fas fa-times"></i> Batal</button>
                        <button type="submit" name="update" class="btn btn-primary"><i class="fas fa-save"></i> Simpan Perubahan</button>
                      </div>
                    </form>
                  </div>
                </div>
              </div>
              <?php endwhile; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </section>
</div>

<!-- Modal Tambah Alat -->
<div class="modal fade" id="modalAlat">
  <div class="modal-dialog">
    <div class="modal-content">
      <form action="" method="post" enctype="multipart/form-data">
        <div class="modal-header">
          <h4 class="modal-title"><i class="fas fa-plus"></i> Tambah Alat Baru</h4>
          <button type="button" class="close" data-dismiss="modal" aria-label="Close">
            <span aria-hidden="true">&times;</span>
          </button>
        </div>
        <div class="modal-body">
          
          <div class="form-group">
            <label><i class="fas fa-barcode"></i> Kode Alat <span class="text-danger">*</span></label>
            <input type="text" name="kode_alat" class="form-control" required placeholder="Contoh: ALT-001" value="<?php echo htmlspecialchars($form_data['kode_alat'] ?? ''); ?>">
            <small class="text-muted">Kode alat harus unik dan tidak boleh sama dengan alat lain</small>
          </div>
          <div class="form-group">
            <label><i class="fas fa-tools"></i> Nama Alat <span class="text-danger">*</span></label>
            <input type="text" name="nama_alat" class="form-control" required placeholder="Nama alat..." value="<?php echo htmlspecialchars($form_data['nama_alat'] ?? ''); ?>">
          </div>
          <div class="form-group">
            <label><i class="fas fa-folder"></i> Kategori <span class="text-danger">*</span></label>
            <select name="id_kategori" class="form-control" required>
              <option value="">-- Pilih Kategori --</option>
              <?php 
              mysqli_data_seek($kategori_list, 0);
              while($kl = mysqli_fetch_assoc($kategori_list)): ?>
                <option value="<?php echo $kl['id']; ?>" <?php echo (isset($form_data['id_kategori']) && $form_data['id_kategori'] == $kl['id']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($kl['nama_kategori']); ?></option>
              <?php endwhile; ?>
            </select>
          </div>
          <div class="form-group">
            <label><i class="fas fa-database"></i> Stok <span class="text-danger">*</span></label>
            <input type="number" name="stok" class="form-control" required placeholder="Jumlah stok..." min="0" value="<?php echo htmlspecialchars($form_data['stok'] ?? ''); ?>">
          </div>
          <div class="form-group">
            <label><i class="fas fa-sticky-note"></i> Deskripsi</label>
            <textarea name="deskripsi" class="form-control" rows="3" placeholder="Deskripsi alat..."><?php echo htmlspecialchars($form_data['deskripsi'] ?? ''); ?></textarea>
          </div>
          <div class="form-group">
            <label><i class="fas fa-image"></i> Gambar Alat (Opsional)</label>
            <div class="custom-file">
              <input type="file" name="gambar" class="custom-file-input" id="gambarTambah" accept="image/*">
              <label class="custom-file-label" for="gambarTambah">Pilih gambar...</label>
            </div>
            <small class="form-text text-muted">Format: JPG, JPEG, PNG, GIF (Maks. 2MB)</small>
            <div class="mt-2">
              <img id="previewTambah" src="#" alt="Preview" class="img-thumbnail" style="max-width: 100%; max-height: 200px; display:none;">
            </div>
          </div>
        </div>
        <div class="modal-footer justify-content-between">
          <button type="button" class="btn btn-default" data-dismiss="modal"><i class="fas fa-times"></i> Batal</button>
          <button type="submit" name="tambah" class="btn btn-primary"><i class="fas fa-save"></i> Simpan Alat</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Image Preview Modal -->
<div class="modal fade" id="imagePreviewModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="imageTitle">Gambar Alat</h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <div class="modal-body text-center">
        <img id="modalImage" src="" alt="Gambar Alat" class="img-fluid" style="max-height: 80vh;">
      </div>
    </div>
  </div>
</div>

<?php include 'includes/footer.php'; ?>

<script>
// File preview for tambah form
document.getElementById('gambarTambah').addEventListener('change', function(e) {
  const preview = document.getElementById('previewTambah');
  const file = e.target.files[0];
  if (file) {
    const reader = new FileReader();
    reader.onload = function(event) {
      preview.src = event.target.result;
      preview.style.display = 'block';
    }
    reader.readAsDataURL(file);
  } else {
    preview.style.display = 'none';
  }
});

// File preview for all edit forms
document.querySelectorAll('input[name="gambar"]').forEach(input => {
  input.addEventListener('change', function(e) {
    const previewId = 'previewEdit' + this.id.replace('gambarEdit', '');
    const preview = document.getElementById(previewId);
    const file = e.target.files[0];
    if (file) {
      const reader = new FileReader();
      reader.onload = function(event) {
        preview.src = event.target.result;
        preview.style.display = 'block';
      }
      reader.readAsDataURL(file);
    } else {
      preview.style.display = 'none';
    }
  });
});

// Show full image in modal
function showImageModal(src, title) {
  document.getElementById('modalImage').src = src;
  document.getElementById('imageTitle').innerText = title || 'Gambar Alat';
  $('#imagePreviewModal').modal('show');
}

// Update custom file input labels
$('.custom-file-input').on('change', function() {
  let fileName = $(this).val().split('\\').pop();
  $(this).siblings('.custom-file-label').addClass("selected").html(fileName || 'Pilih gambar...');
});

function confirmDelete(id) {
    Swal.fire({
        title: '<i class="fas fa-exclamation-triangle text-warning mr-2"></i>Konfirmasi Hapus',
        html: '<div class="text-left">' +
              '<p><strong>Anda akan menghapus alat ini secara permanen.</strong></p>' +
              '<p class="text-danger"><i class="fas fa-exclamation-circle mr-1"></i> <strong>Peringatan!</strong></p>' +
              '<p class="text-muted small ml-3">• Pastikan tidak ada peminjaman aktif atau pending untuk alat ini</p>' +
              '<p class="text-muted small ml-3">• Gambar terkait akan dihapus dari server</p>' +
              '</div>',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6',
        confirmButtonText: '<i class="fas fa-trash mr-1"></i> Ya, Hapus!',
        cancelButtonText: '<i class="fas fa-times mr-1"></i> Batal',
        reverseButtons: true,
        customClass: {
            confirmButton: 'btn btn-danger mr-2',
            cancelButton: 'btn btn-secondary'
        },
        buttonsStyling: false
    }).then((result) => {
        if (result.isConfirmed) {
            Swal.fire({
                title: '<i class="fas fa-spinner fa-spin mr-2"></i>Memproses...',
                html: '<p class="text-muted small">Memeriksa status peminjaman...</p>',
                allowOutsideClick: false,
                didOpen: () => {
                    Swal.showLoading(null);
                }
            });
            // Redirect after 500ms to show loading state
            setTimeout(() => {
                window.location.href = 'alat.php?hapus=' + id;
            }, 500);
        }
    })
}

<?php if(isset($_SESSION['swal'])): ?>
Swal.fire({
    icon: '<?php echo $_SESSION['swal']['type']; ?>',
    title: '<?php echo $_SESSION['swal']['title']; ?>',
    <?php if(isset($_SESSION['swal']['html'])): ?>
    html: `<?php echo $_SESSION['swal']['html']; ?>`,
    <?php else: ?>
    text: '<?php echo $_SESSION['swal']['text']; ?>',
    <?php endif; ?>
    confirmButtonText: '<?php echo $_SESSION['swal']['confirmButtonText'] ?? 'OK'; ?>',
    <?php if(isset($_SESSION['swal']['confirmButtonColor'])): ?>
    confirmButtonColor: '<?php echo $_SESSION['swal']['confirmButtonColor']; ?>',
    <?php endif; ?>
    <?php if(isset($_SESSION['swal']['timer'])): ?>
    timer: <?php echo $_SESSION['swal']['timer']; ?>,
    timerProgressBar: <?php echo $_SESSION['swal']['timerProgressBar'] ?? 'false'; ?>,
    <?php endif; ?>
    showConfirmButton: <?php echo $_SESSION['swal']['showConfirmButton'] ?? 'true'; ?>
});
<?php unset($_SESSION['swal']); endif; ?>

// Auto-open modal if there's form data (duplicate error)
<?php if(!empty($form_data)): ?>
$(document).ready(function() {
    $('#modalAlat').modal('show');
});
<?php endif; ?>

// Initialize tooltips for image thumbnails
$(function () {
  $('[data-toggle="tooltip"]').tooltip()
})
</script>

<style>
.zoom-container {
  overflow: hidden;
  border-radius: 4px;
  box-shadow: 0 2px 4px rgba(0,0,0,0.1);
  transition: transform 0.3s ease;
}
.zoom-container:hover {
  transform: scale(1.1);
  z-index: 10;
}
.img-preview {
  transition: transform 0.3s ease;
}
.img-preview:hover {
  transform: scale(1.05);
}
</style>