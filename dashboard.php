<?php
session_start();
include 'koneksi.php';

// SATPAM KETAT: Cek apakah dia login DAN apakah dia ADMIN?
if (!isset($_SESSION['status_login']) || $_SESSION['role'] != 'admin') {
    header("Location: index.php"); // Tendang ke depan kalau bukan admin
    exit();
}

// Tarik SEMUA data berita (termasuk yang Draft) beserta nama penulisnya
$query = mysqli_query($koneksi, "
    SELECT b.*, u.nama_lengkap 
    FROM berita b 
    JOIN users u ON b.id_user = u.id_user 
    ORDER BY b.id_berita DESC
");

$total_articles = 0;
$total_publish = 0;
$total_draft = 0;
$total_views = 0;
$articles_list = [];

while($b = mysqli_fetch_array($query)) {
    $articles_list[] = $b;
    $total_articles++;
    if ($b['status'] == 'publish') {
        $total_publish++;
    } else {
        $total_draft++;
    }
    $total_views += (int)$b['views'];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ruang Redaksi - KILASKINI</title>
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
        .stat-card { background: #1e293b; border-radius: 12px; padding: 1.5rem; display: flex; justify-content: space-between; align-items: center; border: 1px solid rgba(255, 255, 255, 0.05); }
        .stat-icon { width: 50px; height: 50px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 1.5rem; }
        .icon-total { background: rgba(99, 102, 241, 0.15); color: #818cf8; }
        .icon-publish { background: rgba(16, 185, 129, 0.15); color: #34d399; }
        .icon-draft { background: rgba(245, 158, 11, 0.15); color: #fbbf24; }
        .icon-views { background: rgba(239, 68, 68, 0.15); color: #f87171; }
        .dashboard-container { background: #1e293b; border-radius: 12px; border: 1px solid rgba(255, 255, 255, 0.05); }
        .status-badge { padding: 5px 12px; border-radius: 20px; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; }
        .status-publish { background: rgba(16, 185, 129, 0.15); color: #34d399; }
        .status-draft { background: rgba(245, 158, 11, 0.15); color: #fbbf24; }
        .btn-action-edit { background: rgba(99, 102, 241, 0.15); color: #818cf8; padding: 6px 12px; border-radius: 6px; font-size: 13px; font-weight: 600; text-decoration: none; transition: 0.3s; }
        .btn-action-edit:hover { background: #6366f1; color: white; }
        .btn-action-delete { background: rgba(239, 68, 68, 0.15); color: #f87171; padding: 6px 12px; border-radius: 6px; font-size: 13px; font-weight: 600; text-decoration: none; transition: 0.3s; }
        .btn-action-delete:hover { background: #ef4444; color: white; }
    </style>

</head>
<body>

<nav class="navbar navbar-dark py-3 mb-5 shadow-sm">
    <div class="container d-flex justify-content-between align-items-center">
        <a class="navbar-brand m-0" href="dashboard.php">Ruang Redaksi <span>KILASKINI</span><span class="dot">.</span></a>
        
        <div class="d-flex align-items-center">
            <span class="text-light me-3 small d-none d-md-inline">Halo Admin, <b class="text-info"><?php echo $_SESSION['nama_lengkap']; ?></b></span>
            <a href="index.php" class="btn btn-outline-premium btn-sm me-2" target="_blank">Lihat Website</a>
            <a href="logout.php" class="btn btn-danger btn-sm fw-bold">Logout</a>
        </div>
    </div>
</nav>

<div class="container mb-5">
    
    <!-- STATS ROW -->
    <div class="row g-4 mb-5">
        <div class="col-md-3">
            <div class="stat-card shadow-sm">
                <div>
                    <span class="text-secondary small fw-bold d-block mb-1">Total Artikel</span>
                    <h3 class="fw-bold m-0"><?php echo $total_articles; ?></h3>
                </div>
                <div class="stat-icon icon-total">📝</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card shadow-sm">
                <div>
                    <span class="text-secondary small fw-bold d-block mb-1">Artikel Publish</span>
                    <h3 class="fw-bold m-0 text-success"><?php echo $total_publish; ?></h3>
                </div>
                <div class="stat-icon icon-publish">✅</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card shadow-sm">
                <div>
                    <span class="text-secondary small fw-bold d-block mb-1">Artikel Draft</span>
                    <h3 class="fw-bold m-0 text-warning"><?php echo $total_draft; ?></h3>
                </div>
                <div class="stat-icon icon-draft">📁</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card shadow-sm">
                <div>
                    <span class="text-secondary small fw-bold d-block mb-1">Total Views</span>
                    <h3 class="fw-bold m-0 text-danger"><?php echo number_format($total_views); ?></h3>
                </div>
                <div class="stat-icon icon-views">👀</div>
            </div>
        </div>
    </div>

    <!-- MAIN BOARD -->
    <div class="dashboard-container p-4">
        <div class="d-flex justify-content-between align-items-center mb-4 pb-3 border-bottom border-secondary" style="border-color: rgba(99, 102, 241, 0.12) !important;">
            <div>
                <h4 class="fw-bold m-0">Daftar Naskah Artikel</h4>
                <p class="text-secondary small m-0 mt-1">Kelola publikasi, status penayangan, dan tinjau performa naskah berita.</p>
            </div>
            <!-- Tombol Tambah Berita -->
            <a href="tambah_berita.php" class="btn btn-premium">+ Tulis Artikel Baru</a>
        </div>

        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th width="40%">Judul Artikel</th>
                        <th width="15%" class="text-center">Kategori</th>
                        <th width="15%">Jurnalis</th>
                        <th width="10%" class="text-center">Status</th>
                        <th width="10%" class="text-center">Views</th>
                        <th width="10%" class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($articles_list) == 0) { ?>
                        <tr>
                            <td colspan="6" class="text-center text-secondary py-5">Belum ada artikel yang ditulis.</td>
                        </tr>
                    <?php } else {
                        foreach ($articles_list as $b) {
                            $status_class = ($b['status'] == 'publish') ? 'status-publish' : 'status-draft';
                            
                            $cat_class = 'kategori-' . strtolower(str_replace(' ', '', $b['kategori']));
                            if (!in_array($cat_class, ['kategori-teknologi', 'kategori-olahraga', 'kategori-gayahidup', 'kategori-politik'])) {
                                $cat_class = 'kategori-default';
                            }
                    ?>
                    <tr>
                        <td class="fw-bold text-white lh-sm">
                            <span class="d-block mb-1"><?php echo $b['judul']; ?></span>
                            <span class="text-secondary small fw-normal d-block">📅 <?php echo date('d M Y - H:i', strtotime($b['created_at'])); ?></span>
                        </td>
                        <td class="text-center"><span class="kategori-badge <?php echo $cat_class; ?>"><?php echo $b['kategori']; ?></span></td>
                        <td class="small text-secondary fw-semibold"><?php echo $b['nama_lengkap']; ?></td>
                        <td class="text-center"><span class="status-badge <?php echo $status_class; ?>"><?php echo $b['status']; ?></span></td>
                        <td class="text-center text-warning fw-bold">👀 <?php echo $b['views']; ?></td>
                        <td class="text-center">
                            <div class="d-flex justify-content-center gap-2">
                                <a href="edit_berita.php?id=<?php echo $b['id_berita']; ?>" class="btn-action-edit">Edit</a>
                                <a href="hapus_berita.php?id=<?php echo $b['id_berita']; ?>" class="btn-action-delete" onclick="return confirm('Yakin ingin menarik artikel ini?')">Hapus</a>
                            </div>
                        </td>
                    </tr>
                    <?php } } ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

</body>
</html>
