<?php
session_start();
include 'koneksi.php';

// CEK SATPAM PINTAR: Kalau user ngeyel buka halaman login padahal udah masuk
if (isset($_SESSION['status_login']) && $_SESSION['status_login'] == true) {
    if ($_SESSION['role'] == 'admin') {
        header("Location: dashboard.php"); // Admin ditendang balik ke Ruang Redaksi
    } else {
        header("Location: index.php"); // Pembaca ditendang balik ke Halaman Depan
    }
    exit();
}

$error = '';

if (isset($_POST['btn_login'])) {
    $username = $_POST['username'];
    $password = $_POST['password'];

    // Gunakan Prepared Statement untuk mencegah SQL Injection
    $stmt = mysqli_prepare($koneksi, "SELECT * FROM users WHERE username = ?");
    mysqli_stmt_bind_param($stmt, "s", $username);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    if (mysqli_num_rows($result) > 0) {
        $data = mysqli_fetch_array($result);
        
        // Verifikasi password (bcrypt)
        if (password_verify($password, $data['password'])) {
            // Cek apakah user adalah admin (Sesuai permintaan, aktor hanya admin)
            if ($data['role'] == 'admin') {
                // Simpan identitas ke dalam memori browser
                $_SESSION['status_login'] = true;
                $_SESSION['id_user']      = $data['id_user'];
                $_SESSION['username']     = $data['username'];
                $_SESSION['nama_lengkap'] = $data['nama_lengkap'];
                $_SESSION['role']         = $data['role'];
                
                header("Location: dashboard.php");
                exit();
            } else {
                $error = 'Akses ditolak! Hanya admin yang bisa masuk.';
            }
        } else {
            $error = 'Waduh, Password salah bro!';
        }
    } else {
        $error = 'Username tidak ditemukan!';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - KILASKINI</title>
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap');
        body { background-color: #0f172a; color: #f8fafc; font-family: 'Inter', sans-serif; }
        .navbar { background-color: rgba(15, 23, 42, 0.9) !important; backdrop-filter: blur(10px); border-bottom: 1px solid rgba(255, 255, 255, 0.1); }
        .navbar-brand { font-weight: 800; letter-spacing: 1px; }
        .navbar-brand span { color: #6366f1; }
        .navbar-brand .dot { color: #ef4444; }
        .fw-extrabold { font-weight: 800; }
        .text-slate-300 { color: #cbd5e1; }
        .hover-indigo:hover { color: #818cf8 !important; transition: 0.3s; }
        .btn-premium { background: linear-gradient(135deg, #6366f1, #8b5cf6); color: white; border: none; border-radius: 8px; font-weight: 600; transition: all 0.3s ease; }
        .btn-premium:hover { transform: translateY(-2px); box-shadow: 0 4px 12px rgba(99, 102, 241, 0.4); color: white; }
        .btn-outline-premium { border: 2px solid #6366f1; color: #6366f1; border-radius: 8px; font-weight: 600; transition: all 0.3s ease; }
        .btn-outline-premium:hover { background: #6366f1; color: white; }
        .featured-hero { background: #1e293b; border-radius: 16px; overflow: hidden; border: 1px solid rgba(255, 255, 255, 0.05); }
        .featured-img-container { height: 100%; min-height: 350px; position: relative; }
        .featured-img { width: 100%; height: 100%; object-fit: cover; position: absolute; }
        .featured-content { padding: 3rem 2.5rem; display: flex; align-items: center; height: 100%; }
        .news-card { background: #1e293b; border-radius: 12px; border: 1px solid rgba(255, 255, 255, 0.05); overflow: hidden; transition: all 0.3s ease; }
        .news-card:hover { transform: translateY(-5px); box-shadow: 0 10px 25px rgba(0, 0, 0, 0.5); border-color: rgba(99, 102, 241, 0.3); }
        .card-img-wrapper { height: 200px; position: relative; overflow: hidden; }
        .card-img-wrapper img { transition: transform 0.5s ease; width: 100%; height: 100%; object-fit: cover; }
        .news-card:hover .card-img-wrapper img { transform: scale(1.05); }
        .kategori-badge { display: inline-block; padding: 6px 14px; border-radius: 20px; font-size: 12px; font-weight: 700; color: white; text-transform: uppercase; letter-spacing: 0.5px; box-shadow: 0 4px 10px rgba(0,0,0,0.3); }
        .badge-absolute { position: absolute; top: 15px; left: 15px; z-index: 2; }
        .kategori-teknologi { background: linear-gradient(135deg, #3b82f6, #2563eb); }
        .kategori-olahraga { background: linear-gradient(135deg, #ef4444, #dc2626); }
        .kategori-gayahidup { background: linear-gradient(135deg, #f59e0b, #d97706); }
        .kategori-politik { background: linear-gradient(135deg, #8b5cf6, #6d28d9); }
        .kategori-default { background: linear-gradient(135deg, #10b981, #059669); }
        .form-control, .form-select { background-color: #0f172a; border: 1px solid #334155; color: #f8fafc; }
        .form-control:focus, .form-select:focus { background-color: #1e293b; border-color: #6366f1; color: white; box-shadow: 0 0 0 0.25rem rgba(99, 102, 241, 0.25); }
        .table { color: #cbd5e1; border-color: #334155; }
        .table-dark th { background-color: #1e293b; border-color: #334155; }
        .table-hover tbody tr:hover { background-color: rgba(255, 255, 255, 0.05); color: white; }
        .login-card { background: #1e293b; padding: 2.5rem; border-radius: 16px; border: 1px solid rgba(255,255,255,0.05); box-shadow: 0 15px 35px rgba(0,0,0,0.5); width: 100%; max-width: 400px; }
        .brand { font-size: 2rem; }
    </style>

</head>
<body>

<div class="d-flex align-items-center justify-content-center min-vh-100 w-100 py-5 px-3">
    <div class="login-card">
        <div class="text-center mb-4">
            <div class="navbar-brand brand mb-1">KILAS<span>KINI</span><span class="dot">.</span></div>
            <p class="text-secondary small m-0 fw-bold">Journalist & Reader Portal</p>
        </div>

        <?php if ($error != '') { ?>
            <div class="alert alert-danger py-2 text-center small fw-bold" style="background-color: rgba(239, 68, 68, 0.2); border: 1px solid #ef4444; color: #fca5a5;"><?php echo $error; ?></div>
        <?php } ?>

        <form action="" method="POST">
            <div class="mb-3">
                <label class="form-label small text-secondary">Username</label>
                <input type="text" name="username" class="form-control" placeholder="Ketik username..." required autocomplete="off">
            </div>
            <div class="mb-4">
                <label class="form-label small text-secondary">Password</label>
                <input type="password" name="password" class="form-control" placeholder="Ketik password..." required>
            </div>
            <button type="submit" name="btn_login" class="btn btn-premium w-100 shadow-sm">MASUK PORTAL</button>
        </form>

    </div>
</div>

</body>
</html>
