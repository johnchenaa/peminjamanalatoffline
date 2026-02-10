<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
require_once 'config/database.php';

$id_user = $_SESSION['user_id'];
$user = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM users WHERE id = '$id_user'"));

$success_msg = '';
$error_msg = '';

// Update Profil
if(isset($_POST['update_profil'])) {
    $nama_lengkap = mysqli_real_escape_string($conn, $_POST['nama_lengkap']);
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    
    // Cek username duplikat
    $check_user = mysqli_query($conn, "SELECT * FROM users WHERE username = '$username' AND id != '$id_user'");
    if(mysqli_num_rows($check_user) > 0) {
        $error_msg = "Username sudah digunakan!";
    } else {
        mysqli_query($conn, "UPDATE users SET nama_lengkap = '$nama_lengkap', username = '$username' WHERE id = '$id_user'");
        
        // Update session
        $_SESSION['username'] = $username;
        $_SESSION['nama_lengkap'] = $nama_lengkap;
        
        $success_msg = "Profil berhasil diperbarui!";
        $user = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM users WHERE id = '$id_user'"));
    }
}

// Ganti Password
if(isset($_POST['ganti_password'])) {
    $old_password = $_POST['old_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Verifikasi password lama
    if(!password_verify($old_password, $user['password'])) {
        $error_msg = "Password lama tidak sesuai!";
    } elseif($new_password !== $confirm_password) {
        $error_msg = "Password baru dan konfirmasi tidak sama!";
    } elseif(strlen($new_password) < 6) {
        $error_msg = "Password minimal 6 karakter!";
    } else {
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        mysqli_query($conn, "UPDATE users SET password = '$hashed_password' WHERE id = '$id_user'");
        $success_msg = "Password berhasil diubah!";
    }
}

include 'includes/header.php';
include 'includes/sidebar.php';
?>

<div class="content-wrapper">
  <section class="content-header">
    <div class="container-fluid">
      <div class="row mb-2">
        <div class="col-sm-6">
          <h1><i class="fas fa-user-cog"></i> Profil Saya</h1>
        </div>
        <div class="col-sm-6">
          <ol class="breadcrumb float-sm-right">
            <li class="breadcrumb-item"><a href="dashboard.php">Home</a></li>
            <li class="breadcrumb-item active">Profil</li>
          </ol>
        </div>
      </div>
    </div>
  </section>

  <section class="content">
    <div class="container-fluid">
      <?php if($success_msg): ?>
      <div class="alert alert-success alert-dismissible fade show">
        <h5><i class="fas fa-check-circle"></i> Berhasil!</h5>
        <p class="mb-0"><?php echo $success_msg; ?></p>
        <button type="button" class="close" data-dismiss="alert">
          <span>&times;</span>
        </button>
      </div>
      <?php endif; ?>
      
      <?php if($error_msg): ?>
      <div class="alert alert-danger alert-dismissible fade show">
        <h5><i class="fas fa-exclamation-triangle"></i> Gagal!</h5>
        <p class="mb-0"><?php echo $error_msg; ?></p>
        <button type="button" class="close" data-dismiss="alert">
          <span>&times;</span>
        </button>
      </div>
      <?php endif; ?>
      
      <div class="row">
        <!-- Profile Card -->
        <div class="col-md-4">
          <div class="card card-primary card-outline">
            <div class="card-body box-profile">
              <div class="text-center mb-3">
                <div class="profile-icon bg-primary text-white rounded-circle d-inline-flex align-items-center justify-content-center" style="width: 120px; height: 120px; font-size: 48px;">
                  <i class="fas fa-user"></i>
                </div>
              </div>
              
              <h3 class="profile-username text-center"><?php echo htmlspecialchars($user['nama_lengkap']); ?></h3>
              <p class="text-muted text-center">
                <span class="badge badge-<?php echo $user['role'] == 'admin' ? 'danger' : ($user['role'] == 'petugas' ? 'warning' : 'success'); ?>">
                  <i class="fas fa-user-tag mr-1"></i> <?php echo ucfirst($user['role']); ?>
                </span>
              </p>
              
              <ul class="list-group list-group-unbordered mb-3">
                <li class="list-group-item">
                  <b><i class="fas fa-id-badge mr-2"></i> Username</b> 
                  <span class="float-right"><?php echo htmlspecialchars($user['username']); ?></span>
                </li>
                <li class="list-group-item">
                  <b><i class="fas fa-clock mr-2"></i> Member Sejak</b> 
                  <span class="float-right"><?php echo date('d/m/Y', strtotime($user['created_at'])); ?></span>
                </li>
                <li class="list-group-item">
                  <b><i class="fas fa-history mr-2"></i> Terakhir Login</b> 
                  <span class="float-right"><?php echo date('d/m/Y H:i'); ?></span>
                </li>
              </ul>
              
              <div class="alert alert-info">
                <h6><i class="fas fa-info-circle mr-2"></i> Info</h6>
                <p class="mb-0">Update profil Anda untuk menjaga data tetap akurat.</p>
              </div>
            </div>
          </div>
        </div>
        
        <!-- Form Update Profil -->
        <div class="col-md-8">
          <div class="card card-primary">
            <div class="card-header">
              <h3 class="card-title"><i class="fas fa-edit mr-2"></i> Update Profil</h3>
            </div>
            <form action="" method="post">
              <div class="card-body">
                <div class="form-group">
                  <label for="nama_lengkap"><i class="fas fa-user mr-2"></i> Nama Lengkap</label>
                  <input type="text" class="form-control" id="nama_lengkap" name="nama_lengkap" 
                         value="<?php echo htmlspecialchars($user['nama_lengkap']); ?>" required>
                </div>
                
                <div class="form-group">
                  <label for="username"><i class="fas fa-at mr-2"></i> Username</label>
                  <input type="text" class="form-control" id="username" name="username" 
                         value="<?php echo htmlspecialchars($user['username']); ?>" required>
                  <small class="form-text text-muted">Username digunakan untuk login</small>
                </div>
                
                <div class="form-group">
                  <label><i class="fas fa-user-tag mr-2"></i> Role</label>
                  <input type="text" class="form-control" value="<?php echo ucfirst($user['role']); ?>" disabled>
                  <small class="form-text text-muted">Role tidak dapat diubah. Hubungi admin jika perlu perubahan.</small>
                </div>
              </div>
              <div class="card-footer">
                <button type="submit" name="update_profil" class="btn btn-primary">
                  <i class="fas fa-save mr-2"></i> Simpan Perubahan
                </button>
              </div>
            </form>
          </div>
          
          <!-- Form Ganti Password -->
          <div class="card card-warning">
            <div class="card-header">
              <h3 class="card-title"><i class="fas fa-key mr-2"></i> Ganti Password</h3>
            </div>
            <form action="" method="post">
              <div class="card-body">
                <div class="alert alert-warning">
                  <h6><i class="fas fa-exclamation-triangle mr-2"></i> Perhatian</h6>
                  <p class="mb-0">Password minimal 6 karakter dan pastikan Anda mengingatnya.</p>
                </div>
                
                <div class="form-group">
                  <label for="old_password"><i class="fas fa-lock mr-2"></i> Password Lama</label>
                  <input type="password" class="form-control" id="old_password" name="old_password" required>
                </div>
                
                <div class="form-group">
                  <label for="new_password"><i class="fas fa-lock mr-2"></i> Password Baru</label>
                  <input type="password" class="form-control" id="new_password" name="new_password" 
                         minlength="6" required>
                </div>
                
                <div class="form-group">
                  <label for="confirm_password"><i class="fas fa-lock mr-2"></i> Konfirmasi Password Baru</label>
                  <input type="password" class="form-control" id="confirm_password" name="confirm_password" 
                         minlength="6" required>
                </div>
              </div>
              <div class="card-footer">
                <button type="submit" name="ganti_password" class="btn btn-warning">
                  <i class="fas fa-sync mr-2"></i> Ganti Password
                </button>
              </div>
            </form>
          </div>
          
         
    </div>
  </section>
</div>

<?php include 'includes/footer.php'; ?>

<style>
.profile-icon {
    box-shadow: 0 5px 15px rgba(0,0,0,0.2);
}

.box-profile {
    padding: 20px;
}

.list-group-item {
    border-left: 0;
    border-right: 0;
    border-radius: 0;
}

.card {
    border-radius: 10px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
}

.card-header {
    border-radius: 10px 10px 0 0 !important;
}
</style>