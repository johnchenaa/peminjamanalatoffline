<?php
session_start();
require_once 'config/database.php';

if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit();
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $password = $_POST['password'];

    $query = "SELECT * FROM users WHERE username = '$username'";
    $result = mysqli_query($conn, $query);

    if (mysqli_num_rows($result) == 1) {
        $user = mysqli_fetch_assoc($result);
        if (password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['nama_lengkap'] = $user['nama_lengkap'];
            $_SESSION['role'] = $user['role'];

            // Log Aktivitas
            $id_user = $user['id'];
            $act = "User $username login ke sistem";
            mysqli_query($conn, "INSERT INTO log_aktivitas (id_user, aktivitas) VALUES ('$id_user', '$act')");

            $success = "Login berhasil! Mengarahkan...";
            header("Location: dashboard.php");
            exit();
        } else {
            $error = "Password yang Anda masukkan salah!";
        }
    } else {
        $error = "Username tidak ditemukan!";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Peminjaman Alat | Login</title>

  <!-- Google Font: Source Sans Pro -->
  <link rel="stylesheet" href="assets/css/font-awesome.min.css">
  <!-- Font Awesome -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
 <!-- AdminLTE (OFFLINE) -->
  <link rel="stylesheet" href="assets/css/adminlte.min.css">
 <!-- SweetAlert2 (OFFLINE) -->
  <link rel="stylesheet" href="assets/css/sweetalert2.min.css">
  <!-- Custom CSS -->
  <style>
    body {
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      font-family: 'Source Sans Pro', sans-serif;
      position: relative;
      overflow: hidden;
    }

    body::before {
      content: '';
      position: absolute;
      top: -50%;
      left: -50%;
      width: 200%;
      height: 200%;
      background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, rgba(255,255,255,0) 70%);
      z-index: 0;
    }

    .login-box {
      opacity: 0;
      transform: translateY(20px);
      animation: fadeInUp 0.6s ease-out forwards;
      z-index: 10;
    }

    @keyframes fadeInUp {
      to {
        opacity: 1;
        transform: translateY(0);
      }
    }

    .login-logo {
      animation: pulse 2s infinite;
      margin-bottom: 20px;
    }

    @keyframes pulse {
      0%, 100% {
        transform: scale(1);
      }
      50% {
        transform: scale(1.05);
      }
    }

    .login-logo a {
      color: #ffffff;
      font-weight: 700;
      font-size: 2rem;
      text-shadow: 2px 2px 8px rgba(0,0,0,0.4);
    }

    .login-logo a b {
      color: #ffd700;
    }

    .card {
      border-radius: 15px;
      box-shadow: 0 15px 40px rgba(0,0,0,0.3);
      border: 1px solid rgba(255,255,255,0.2);
      backdrop-filter: blur(10px);
      animation: slideIn 0.5s ease-out forwards;
      animation-delay: 0.2s;
      background: rgba(255, 255, 255, 0.85);
      position: relative;
      overflow: hidden;
    }

    .card::before {
      content: '';
      position: absolute;
      top: 0;
      left: 0;
      right: 0;
      height: 4px;
      background: linear-gradient(90deg, #667eea, #764ba2);
    }

    @keyframes slideIn {
      from {
        transform: translateX(-30px);
        opacity: 0;
      }
      to {
        transform: translateX(0);
        opacity: 1;
      }
    }

    .login-card-body {
      padding: 2.5rem;
      background: transparent;
    }

    .login-box-msg {
      color: #555;
      font-weight: 400;
      margin-bottom: 1.5rem;
      font-size: 1.1rem;
    }

    .input-group .form-control {
      border-radius: 10px;
      border: 2px solid rgba(102, 126, 234, 0.2);
      padding: 12px 15px;
      font-size: 15px;
      transition: all 0.3s ease;
      background: rgba(255, 255, 255, 0.9);
    }

    .input-group .form-control:focus {
      border-color: #667eea;
      box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
      background: rgba(255, 255, 255, 1);
    }

    .input-group-text {
      background: rgba(248, 249, 250, 0.7);
      border: 2px solid rgba(102, 126, 234, 0.2);
      border-radius: 10px;
      padding: 12px 15px;
      transition: all 0.3s ease;
    }

    .input-group:hover .input-group-text {
      background: rgba(248, 249, 250, 0.9);
      border-color: rgba(102, 126, 234, 0.4);
    }

    .btn-primary {
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      border: none;
      padding: 12px;
      font-weight: 600;
      border-radius: 10px;
      transition: all 0.3s ease;
      box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4);
    }

    .btn-primary:hover {
      transform: translateY(-2px);
      box-shadow: 0 6px 20px rgba(102, 126, 234, 0.6);
    }

    .btn-primary:active {
      transform: translateY(0);
    }

    .btn-block {
      font-size: 16px;
    }

    .input-group {
      margin-bottom: 1.2rem;
      position: relative;
    }

    .input-group .fas {
      color: #667eea;
    }

    .info-box {
      background: rgba(248, 249, 250, 0.6);
      border-radius: 10px;
      padding: 15px;
      margin-top: 20px;
      border-left: 4px solid #667eea;
      border: 1px solid rgba(102, 126, 234, 0.1);
    }

    .info-box i {
      color: #667eea;
      font-size: 1.2rem;
    }

    .info-box p {
      margin: 0;
      font-size: 14px;
      color: #666;
    }

    .password-toggle {
      position: absolute;
      right: 15px;
      top: 50%;
      transform: translateY(-50%);
      cursor: pointer;
      color: #667eea;
      z-index: 10;
    }

    .password-toggle:hover {
      color: #764ba2;
    }

    @media (max-width: 576px) {
      .login-box {
        width: 90% !important;
      }
      .login-card-body {
        padding: 1.5rem;
      }
    }
  </style>
</head>
<body class="hold-transition login-page">
<div class="login-box">
  <div class="login-logo">
    <a href="#"><b>Peminjaman</b>ALAT</a>
  </div>
  <div class="card">
    <div class="card-body login-card-body">
      <p class="login-box-msg">
        <i class="fas fa-sign-in-alt mr-2"></i>
        Silakan login untuk memulai sesi Anda
      </p>

      <form action="" method="post" id="loginForm">
        <div class="input-group mb-3">
          <input type="text" name="username" class="form-control" placeholder="Username" required autofocus>
          <div class="input-group-append">
            <div class="input-group-text">
              <span class="fas fa-user"></span>
            </div>
          </div>
        </div>
        <div class="input-group mb-3">
          <input type="password" name="password" class="form-control" id="passwordInput" placeholder="Password" required>
          <div class="input-group-append">
            <div class="input-group-text">
              <span class="fas fa-lock"></span>
            </div>
          </div>
          <i class="fas fa-eye password-toggle" id="togglePassword"></i>
        </div>
        <div class="row">
          <div class="col-12">
            <button type="submit" class="btn btn-primary btn-block" id="loginButton">
              <i class="fas fa-sign-in-alt mr-2"></i>Sign In
            </button>
          </div>
        </div>
      </form>

      <div class="info-box mt-4">
        <i class="fas fa-info-circle mr-2"></i>
        <strong>Info:</strong> Gunakan username dan password yang telah diberikan oleh administrator.
      </div>
    </div>
  </div>
</div>

<!-- jQuery -->
 <script src="assets/js/jquery.min.js"></script>
<!-- Bootstrap Bundle -->
<script src="assets/js/bootstrap.bundle.min.js"></script>
<!-- AdminLTE -->
 <script src="assets/js/adminlte.min.js"></script>
<!-- SweetAlert2 -->
<script src="assets/js/sweetalert2.min.js"></script>
<script>
// Toggle password visibility
document.getElementById('togglePassword').addEventListener('click', function() {
    const passwordInput = document.getElementById('passwordInput');
    const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
    passwordInput.setAttribute('type', type);
    this.classList.toggle('fa-eye');
    this.classList.toggle('fa-eye-slash');
});

// Form submit dengan loading
document.getElementById('loginForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const username = document.querySelector('input[name="username"]').value;
    const password = document.querySelector('input[name="password"]').value;
    
    if (!username || !password) {
        Swal.fire({
            icon: 'warning',
            title: 'Peringatan',
            text: 'Username dan password harus diisi!',
            confirmButtonText: 'OK'
        });
        return;
    }
    
    // Show loading
    const loginButton = document.getElementById('loginButton');
    const originalText = loginButton.innerHTML;
    loginButton.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Memproses...';
    loginButton.disabled = true;
    
    // Submit form after delay
    setTimeout(() => {
        this.submit();
    }, 500);
});

// SweetAlert untuk error
<?php if($error): ?>
Swal.fire({
    icon: 'error',
    title: 'Login Gagal',
    html: '<div class="text-left"><?php echo $error; ?></div>',
    confirmButtonText: 'OK',
    confirmButtonColor: '#d33'
});
<?php endif; ?>
</script>
</body>
</html>