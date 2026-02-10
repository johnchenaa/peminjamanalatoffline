<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: dashboard.php");
    exit();
}
require_once 'config/database.php';

// Proses Hapus
if (isset($_GET['hapus'])) {
    $id = $_GET['hapus'];
    
    // Cek apakah menghapus diri sendiri
    if ($id == $_SESSION['user_id']) {
        $_SESSION['swal'] = ['type' => 'error', 'title' => 'Gagal!', 'text' => 'Anda tidak dapat menghapus akun Anda sendiri!'];
    } else {
        mysqli_query($conn, "DELETE FROM users WHERE id = '$id'");
        $_SESSION['swal'] = ['type' => 'success', 'title' => 'Berhasil', 'text' => 'User berhasil dihapus'];
    }
    header("Location: users.php");
    exit();
}

// Proses Tambah
if (isset($_POST['tambah'])) {
    $username = $_POST['username'];
    $nama = $_POST['nama_lengkap'];
    $role = $_POST['role'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    
    // Cek username apakah sudah ada
    $check = mysqli_query($conn, "SELECT * FROM users WHERE username='$username'");
    if (mysqli_num_rows($check) > 0) {
        $_SESSION['swal'] = ['type' => 'error', 'title' => 'Gagal!', 'text' => 'Username sudah digunakan!'];
    } else {
        mysqli_query($conn, "INSERT INTO users (username, password, nama_lengkap, role) VALUES ('$username', '$password', '$nama', '$role')");
        $_SESSION['swal'] = ['type' => 'success', 'title' => 'Berhasil', 'text' => 'User berhasil ditambahkan'];
    }
    header("Location: users.php");
    exit();
}

// Proses Update
if (isset($_POST['update'])) {
    $id = $_POST['id'];
    $username = $_POST['username'];
    $nama = $_POST['nama_lengkap'];
    $role = $_POST['role'];
    
    // Cek username apakah sudah digunakan oleh user lain
    $check = mysqli_query($conn, "SELECT * FROM users WHERE username='$username' AND id != '$id'");
    if (mysqli_num_rows($check) > 0) {
        $_SESSION['swal'] = ['type' => 'error', 'title' => 'Gagal!', 'text' => 'Username sudah digunakan!'];
        header("Location: users.php");
        exit();
    }
    
    if (!empty($_POST['password'])) {
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
        mysqli_query($conn, "UPDATE users SET username='$username', password='$password', nama_lengkap='$nama', role='$role' WHERE id='$id'");
    } else {
        mysqli_query($conn, "UPDATE users SET username='$username', nama_lengkap='$nama', role='$role' WHERE id='$id'");
    }
    $_SESSION['swal'] = ['type' => 'success', 'title' => 'Berhasil', 'text' => 'User berhasil diperbarui'];
    header("Location: users.php");
    exit();
}

$users = mysqli_query($conn, "SELECT * FROM users");
$total_users = mysqli_num_rows($users);

include 'includes/header.php';
include 'includes/sidebar.php';
?>

<div class="content-wrapper">
  <section class="content-header">
    <div class="container-fluid">
      <div class="row mb-2">
        <div class="col-sm-6">
          <h1><i class="fas fa-users-cog"></i> Manajemen User</h1>
        </div>
        <div class="col-sm-6">
          <ol class="breadcrumb float-sm-right">
            <li class="breadcrumb-item"><a href="dashboard.php">Home</a></li>
            <li class="breadcrumb-item active">Manajemen User</li>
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
            <p>Halaman ini digunakan untuk mengelola data user sistem.</p>
          </div>
        </div>
      </div>
      
      <div class="card card-primary card-outline">
        <div class="card-header">
          <h3 class="card-title"><i class="fas fa-list"></i> Daftar User</h3>
          <div class="card-tools">
            <span class="badge badge-primary"><i class="fas fa-users"></i> <?php echo $total_users; ?> User</span>
          </div>
        </div>
        <div class="card-body">
          <button class="btn btn-primary mb-3" data-toggle="modal" data-target="#modalTambah">
            <i class="fas fa-plus"></i> Tambah User Baru
          </button>
          
          <?php if($total_users > 0): ?>
          <table class="table table-bordered table-hover datatable">
            <thead>
              <tr>
                <th style="width: 5%;"><i class="fas fa-hashtag"></i> No</th>
                <th><i class="fas fa-user-tag"></i> Username</th>
                <th><i class="fas fa-user"></i> Nama Lengkap</th>
                <th><i class="fas fa-shield-alt"></i> Role</th>
                <th style="width: 15%;"><i class="fas fa-cogs"></i> Aksi</th>
              </tr>
            </thead>
            <tbody>
              <?php 
              $no = 1; 
              while($u = mysqli_fetch_assoc($users)): 
              ?>
              <tr>
                <td><?php echo $no++; ?></td>
                <td>
                  <span class="badge badge-dark">
                    <i class="fas fa-user-tag"></i> <?php echo htmlspecialchars($u['username']); ?>
                  </span>
                </td>
                <td>
                  <i class="fas fa-user mr-1"></i> <?php echo htmlspecialchars($u['nama_lengkap']); ?>
                </td>
                <td>
                  <?php 
                  $role = $u['role'];
                  $badge_class = 'badge-info';
                  $role_icon = 'fa-user';
                  
                  if ($role == 'admin') {
                      $badge_class = 'badge-danger';
                      $role_icon = 'fa-user-shield';
                  } elseif ($role == 'petugas') {
                      $badge_class = 'badge-warning';
                      $role_icon = 'fa-user-cog';
                  } elseif ($role == 'peminjam') {
                      $badge_class = 'badge-success';
                      $role_icon = 'fa-user-graduate';
                  }
                  ?>
                  <span class="badge <?php echo $badge_class; ?>">
                    <i class="fas <?php echo $role_icon; ?>"></i> <?php echo ucfirst($role); ?>
                  </span>
                </td>
                <td class="text-center">
                  <button class="btn btn-warning btn-sm btn-edit mr-1" 
                          data-toggle="modal" 
                          data-target="#modalEdit<?php echo $u['id']; ?>"
                          title="Edit User">
                    <i class="fas fa-edit"></i> Edit
                  </button>
                  <button class="btn btn-danger btn-sm btn-hapus" 
                          onclick="confirmDelete(<?php echo $u['id']; ?>, '<?php echo htmlspecialchars($u['username']); ?>', <?php echo $u['id'] == $_SESSION['user_id'] ? 'true' : 'false'; ?>)"
                          title="Hapus User"
                          <?php echo $u['id'] == $_SESSION['user_id'] ? 'disabled' : ''; ?>>
                    <i class="fas fa-trash"></i> Hapus
                  </button>
                </td>
              </tr>

              <!-- Modal Edit -->
              <div class="modal fade" id="modalEdit<?php echo $u['id']; ?>">
                <div class="modal-dialog">
                  <div class="modal-content">
                    <form action="" method="post">
                      <input type="hidden" name="id" value="<?php echo $u['id']; ?>">
                      <div class="modal-header bg-warning">
                        <h4 class="modal-title">
                          <i class="fas fa-edit mr-2"></i>Edit User - <?php echo htmlspecialchars($u['username']); ?>
                        </h4>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                          <span aria-hidden="true">&times;</span>
                        </button>
                      </div>
                      <div class="modal-body">
                        <div class="form-group">
                          <label><i class="fas fa-user-tag mr-1"></i> Username</label>
                          <div class="input-group">
                            <div class="input-group-prepend">
                              <span class="input-group-text"><i class="fas fa-at"></i></span>
                            </div>
                            <input type="text" name="username" class="form-control" value="<?php echo $u['username']; ?>" required>
                          </div>
                        </div>
                        <div class="form-group">
                          <label><i class="fas fa-user mr-1"></i> Nama Lengkap</label>
                          <div class="input-group">
                            <div class="input-group-prepend">
                              <span class="input-group-text"><i class="fas fa-signature"></i></span>
                            </div>
                            <input type="text" name="nama_lengkap" class="form-control" value="<?php echo $u['nama_lengkap']; ?>" required>
                          </div>
                        </div>
                        <div class="form-group">
                          <label><i class="fas fa-key mr-1"></i> Password (Kosongkan jika tidak diubah)</label>
                          <div class="input-group">
                            <div class="input-group-prepend">
                              <span class="input-group-text"><i class="fas fa-lock"></i></span>
                            </div>
                            <input type="password" name="password" class="form-control" placeholder="••••••••">
                          </div>
                          <small class="text-muted">Minimal 6 karakter jika ingin mengubah password</small>
                        </div>
                        <div class="form-group">
                          <label><i class="fas fa-shield-alt mr-1"></i> Role</label>
                          <select name="role" class="form-control">
                            <option value="admin" <?php echo $u['role'] == 'admin' ? 'selected' : ''; ?>>
                              <i class="fas fa-user-shield"></i> Admin - Akses Penuh
                            </option>
                            <option value="petugas" <?php echo $u['role'] == 'petugas' ? 'selected' : ''; ?>>
                              <i class="fas fa-user-cog"></i> Petugas - Kelola Peminjaman
                            </option>
                            <option value="peminjam" <?php echo $u['role'] == 'peminjam' ? 'selected' : ''; ?>>
                              <i class="fas fa-user-graduate"></i> Peminjam - Hanya Pinjam Alat
                            </option>
                          </select>
                        </div>
                      </div>
                      <div class="modal-footer justify-content-between">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">
                          <i class="fas fa-times mr-1"></i> Batal
                        </button>
                        <button type="submit" name="update" class="btn btn-warning">
                          <i class="fas fa-save mr-1"></i> Simpan Perubahan
                        </button>
                      </div>
                    </form>
                  </div>
                </div>
              </div>
              <?php endwhile; ?>
            </tbody>
          </table>
          <?php else: ?>
          <div class="alert alert-warning text-center">
            <i class="fas fa-users-slash fa-3x mb-3"></i>
            <h4>Belum ada user terdaftar!</h4>
            <p>Tambahkan user baru menggunakan tombol di atas untuk memulai.</p>
          </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </section>
</div>

<!-- Modal Tambah -->
<div class="modal fade" id="modalTambah">
  <div class="modal-dialog">
    <div class="modal-content">
      <form action="" method="post">
        <div class="modal-header bg-primary">
          <h4 class="modal-title">
            <i class="fas fa-plus mr-2"></i>Tambah User Baru
          </h4>
          <button type="button" class="close" data-dismiss="modal" aria-label="Close">
            <span aria-hidden="true">&times;</span>
          </button>
        </div>
        <div class="modal-body">
          <div class="form-group">
            <label><i class="fas fa-user-tag mr-1"></i> Username</label>
            <div class="input-group">
              <div class="input-group-prepend">
                <span class="input-group-text"><i class="fas fa-at"></i></span>
              </div>
              <input type="text" name="username" class="form-control" required placeholder="Masukkan username...">
            </div>
          </div>
          <div class="form-group">
            <label><i class="fas fa-user mr-1"></i> Nama Lengkap</label>
            <div class="input-group">
              <div class="input-group-prepend">
                <span class="input-group-text"><i class="fas fa-signature"></i></span>
              </div>
              <input type="text" name="nama_lengkap" class="form-control" required placeholder="Masukkan nama lengkap...">
            </div>
          </div>
          <div class="form-group">
            <label><i class="fas fa-key mr-1"></i> Password</label>
            <div class="input-group">
              <div class="input-group-prepend">
                <span class="input-group-text"><i class="fas fa-lock"></i></span>
              </div>
              <input type="password" name="password" class="form-control" required placeholder="••••••••" minlength="6">
            </div>
            <small class="text-muted">Minimal 6 karakter</small>
          </div>
          <div class="form-group">
            <label><i class="fas fa-shield-alt mr-1"></i> Role</label>
            <select name="role" class="form-control">
              <option value="admin">
                <i class="fas fa-user-shield"></i> Admin - Akses Penuh
              </option>
              <option value="petugas" selected>
                <i class="fas fa-user-cog"></i> Petugas - Kelola Peminjaman
              </option>
              <option value="peminjam">
                <i class="fas fa-user-graduate"></i> Peminjam - Hanya Pinjam Alat
              </option>
            </select>
          </div>
        </div>
        <div class="modal-footer justify-content-between">
          <button type="button" class="btn btn-secondary" data-dismiss="modal">
            <i class="fas fa-times mr-1"></i> Batal
          </button>
          <button type="submit" name="tambah" class="btn btn-primary">
            <i class="fas fa-save mr-1"></i> Simpan User
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php include 'includes/footer.php'; ?>

<script>
function confirmDelete(id, username, isSelf) {
    if (isSelf) {
        Swal.fire({
            icon: 'error',
            title: 'Tidak Dapat Dihapus!',
            html: '<div class="text-left">' +
                  '<p><i class="fas fa-user-slash text-danger mr-1"></i> <strong>Anda tidak dapat menghapus akun Anda sendiri!</strong></p>' +
                  '<p class="text-muted small">Silakan login dengan akun admin lain untuk menghapus akun ini.</p>' +
                  '</div>',
            confirmButtonText: 'OK'
        });
        return;
    }
    
    Swal.fire({
        title: '<i class="fas fa-exclamation-triangle text-warning mr-2"></i>Konfirmasi Hapus',
        html: '<div class="text-left">' +
              '<p><strong>Anda akan menghapus user:</strong></p>' +
              '<p class="ml-3"><i class="fas fa-user-tag text-danger mr-1"></i> <strong>' + username + '</strong></p>' +
              '<p class="text-danger"><i class="fas fa-exclamation-circle mr-1"></i> <strong>Peringatan!</strong></p>' +
              '<p class="text-muted small ml-3">• Data user akan dihapus permanen</p>' +
              '<p class="text-muted small ml-3">• Semua riwayat peminjaman user akan tetap tersimpan</p>' +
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
            window.location.href = 'users.php?hapus=' + id;
        }
    })
}

<?php if(isset($_SESSION['swal'])): ?>
Swal.fire({
    icon: '<?php echo $_SESSION['swal']['type']; ?>',
    title: '<?php echo $_SESSION['swal']['title']; ?>',
    text: '<?php echo $_SESSION['swal']['text']; ?>',
    confirmButtonText: 'OK',
    timer: <?php echo $_SESSION['swal']['type'] === 'success' ? 3000 : 5000; ?>,
    timerProgressBar: <?php echo $_SESSION['swal']['type'] === 'success' ? 'true' : 'false'; ?>
});
<?php unset($_SESSION['swal']); endif; ?>
</script>