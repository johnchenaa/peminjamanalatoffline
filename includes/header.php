
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Peminjaman Alat UKK | Dashboard</title>

  <!-- Font Awesome (OFFLINE) -->
  <link rel="stylesheet" href="assets/css/font-awesome.min.css">
  
  <!-- AdminLTE (OFFLINE) -->
  <link rel="stylesheet" href="assets/css/adminlte.min.css">
  
  <!-- DataTables (OFFLINE) -->
  <link rel="stylesheet" href="assets/css/dataTables.bootstrap4.min.css">
  
  <!-- Custom CSS -->
  <link rel="stylesheet" href="dist/css/dashboard.css">
  
  <!-- SweetAlert2 (OFFLINE) -->
  <link rel="stylesheet" href="assets/css/sweetalert2.min.css">
</head>
<body class="hold-transition sidebar-mini">
<div class="wrapper">
  <!-- Navbar -->
  <nav class="main-header navbar navbar-expand navbar-white navbar-light">
    <!-- Left navbar links -->
    <ul class="navbar-nav">
      <li class="nav-item">
        <a class="nav-link" data-widget="pushmenu" href="#" role="button"><i class="fas fa-bars"></i></a>
      </li>
    </ul>

    <!-- Right navbar links -->
    <ul class="navbar-nav ml-auto">
      <li class="nav-item">
        <a class="nav-link" href="#" role="button" onclick="confirmLogout();">
          <i class="fas fa-sign-out-alt"></i> Logout
        </a>
      </li>
    </ul>
  </nav>
  <!-- /.navbar -->

  <script>
  function confirmLogout() {
    Swal.fire({
      title: 'Apakah Anda yakin?',
      text: "Anda akan keluar dari sistem",
      icon: 'warning',
      showCancelButton: true,
      confirmButtonColor: '#3085d6',
      cancelButtonColor: '#d33',
      confirmButtonText: 'Ya, Logout!',
      cancelButtonText: 'Batal'
    }).then((result) => {
      if (result.isConfirmed) {
        window.location.href = 'logout.php';
      }
    });
  }
  </script>