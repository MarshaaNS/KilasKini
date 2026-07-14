<?php
session_start();
include 'koneksi.php';

// Konfigurasi Pagination
$limit = 6;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

// Menangkap query pencarian dan filter kategori
$search = isset($_GET['q']) ? $_GET['q'] : '';
$kategori_filter = isset($_GET['kategori']) ? $_GET['kategori'] : '';

// Menyusun SQL dasar dengan Prepared Statements
$sql = "SELECT b.*, u.nama_lengkap FROM berita b JOIN users u ON b.id_user = u.id_user WHERE b.status = 'publish'";
$count_sql = "SELECT COUNT(*) as total FROM berita b WHERE b.status = 'publish'";

$params = [];
$types = "";

if ($search != '') {
    $sql .= " AND b.judul LIKE ?";
    $count_sql .= " AND b.judul LIKE ?";
    $params[] = "%$search%";
    $types .= "s";
}

if ($kategori_filter != '') {
    $sql .= " AND b.kategori = ?";
    $count_sql .= " AND b.kategori = ?";
    $params[] = $kategori_filter;
    $types .= "s";
}

$sql .= " ORDER BY b.id_berita DESC LIMIT ? OFFSET ?";
$params[] = $limit;
$params[] = $offset;
$types .= "ii";

// Eksekusi Hitung Total
$stmt_count = mysqli_prepare($koneksi, $count_sql);
if ($search != '' && $kategori_filter != '') {
    mysqli_stmt_bind_param($stmt_count, "ss", $params[0], $params[1]);
} else if ($search != '') {
    mysqli_stmt_bind_param($stmt_count, "s", $params[0]);
} else if ($kategori_filter != '') {
    mysqli_stmt_bind_param($stmt_count, "s", $params[0]);
}
mysqli_stmt_execute($stmt_count);
$res_count = mysqli_stmt_get_result($stmt_count);
$total_data = mysqli_fetch_assoc($res_count)['total'];
$total_pages = ceil($total_data / $limit);

// Eksekusi Ambil Data
$stmt = mysqli_prepare($koneksi, $sql);
mysqli_stmt_bind_param($stmt, $types, ...$params);
mysqli_stmt_execute($stmt);
$query = mysqli_stmt_get_result($stmt);

$articles = [];
while ($row = mysqli_fetch_array($query)) {
    $articles[] = $row;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>KILASKINI - Portal Berita Modern</title>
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
    </style>
</head>
<body class="d-flex flex-column min-vh-100">

<!-- NAVBAR PORTAL BERITA -->
<nav class="navbar navbar-expand-lg navbar-dark py-3 mb-5 shadow-sm">
    <div class="container">
        <a class="navbar-brand m-0" href="index.php">KILAS<span>KINI</span><span class="dot">.</span></a>
        
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        
        <div class="collapse navbar-collapse" id="navbarNav">
            <!-- Kolom Pencarian -->
            <form class="d-flex ms-auto my-3 my-lg-0 me-lg-3 search-form" action="index.php" method="GET">
                <input class="form-control form-control-sm bg-dark text-white border-secondary" type="search" name="q" placeholder="Cari berita..." value="<?php echo htmlspecialchars($search); ?>">
                <?php if($kategori_filter != '') { ?>
                    <input type="hidden" name="kategori" value="<?php echo htmlspecialchars($kategori_filter); ?>">
                <?php } ?>
                <button class="btn btn-sm btn-outline-secondary" type="submit">Cari</button>
            </form>
            
            <div class="d-flex align-items-center">
                <?php if(isset($_SESSION['status_login']) && $_SESSION['role'] == 'admin') { ?>
                    <span class="text-light me-3 small d-none d-md-inline">Halo Admin, <b class="text-info"><?php echo $_SESSION['nama_lengkap']; ?></b></span>
                    <a href="dashboard.php" class="btn btn-premium btn-sm me-2 px-3">Ruang Redaksi</a>
                    <a href="logout.php" class="btn btn-outline-danger btn-sm fw-bold">Logout</a>
                <?php } ?>
            </div>
        </div>
    </div>
</nav>

<!-- BERANDA KONTEN -->
<div class="container mb-5 flex-grow-1">
    
    <?php if($search != '' || $kategori_filter != '') { ?>
        <div class="mb-4 text-white">
            <h5 class="fw-normal">
                Menampilkan hasil untuk 
                <?php if($search != '') echo "pencarian: <b>'".htmlspecialchars($search)."'</b>"; ?>
                <?php if($search != '' && $kategori_filter != '') echo " dan "; ?>
                <?php if($kategori_filter != '') echo "kategori: <b>'".htmlspecialchars($kategori_filter)."'</b>"; ?>
            </h5>
            <a href="index.php" class="btn btn-sm btn-outline-secondary mt-2">Reset Filter</a>
        </div>
    <?php } ?>

    <!-- 1. FEATURED HERO (HEADLINE TERBARU) - Hanya tampil jika di halaman 1 dan tidak ada filter -->
    <?php if ($page == 1 && $search == '' && $kategori_filter == '' && count($articles) > 0) { 
        $headline = $articles[0];
        $cat_class_hl = 'kategori-' . strtolower(str_replace(' ', '', $headline['kategori']));
        if (!in_array($cat_class_hl, ['kategori-teknologi', 'kategori-olahraga', 'kategori-gayahidup', 'kategori-politik'])) {
            $cat_class_hl = 'kategori-default';
        }
    ?>
    <h4 class="fw-bold mb-4 d-flex align-items-center gap-2">
        <span style="width: 12px; height: 12px; background: #6366f1; display: inline-block; border-radius: 50%;"></span>
        Sorotan Utama
    </h4>
    <div class="featured-hero shadow-lg">
        <div class="row g-0">
            <div class="col-lg-7">
                <div class="featured-img-container">
                    <?php if($headline['gambar'] != '' && file_exists('uploads/'.$headline['gambar'])) { ?>
                        <img src="uploads/<?php echo $headline['gambar']; ?>" class="featured-img">
                    <?php } else { ?>
                        <div class="bg-secondary d-flex align-items-center justify-content-center text-white w-100 h-100">[ FOTO BERITA ]</div>
                    <?php } ?>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="featured-content">
                    <div>
                        <a href="index.php?kategori=<?php echo urlencode($headline['kategori']); ?>" class="text-decoration-none"><span class="kategori-badge <?php echo $cat_class_hl; ?> mb-3"><?php echo $headline['kategori']; ?></span></a>
                        <h2 class="fw-extrabold text-white mb-3" style="font-size: 2.2rem; line-height: 1.2;">
                            <a href="baca.php?id=<?php echo $headline['id_berita']; ?>" class="text-white text-decoration-none hover-indigo">
                                <?php echo $headline['judul']; ?>
                            </a>
                        </h2>
                        <p class="text-secondary small mb-4">
                            Oleh: <b class="text-light"><?php echo $headline['nama_lengkap']; ?></b> &nbsp;|&nbsp; 
                            <?php echo date('d M Y', strtotime($headline['created_at'])); ?> &nbsp;|&nbsp; 
                            <i>👀 <?php echo $headline['views']; ?> Views</i>
                        </p>
                        <p class="text-slate-300 mb-4" style="line-height: 1.7; color: #94a3b8;">
                            <?php echo substr(strip_tags($headline['isi_berita']), 0, 180); ?>...
                        </p>
                        <a href="baca.php?id=<?php echo $headline['id_berita']; ?>" class="btn btn-premium px-4 py-2">Baca Selengkapnya</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php } ?>

    <!-- 2. GRID ARTICLES -->
    <h4 class="fw-bold mb-4 d-flex align-items-center gap-2 mt-5">
        <span style="width: 12px; height: 12px; background: #a855f7; display: inline-block; border-radius: 50%;"></span>
        Kabar Terbaru
    </h4>
    
    <div class="row g-4">
        <?php 
        // Jika di halaman 1 dan tidak ada filter, lewati index 0 (karena sudah jadi headline)
        $startIndex = ($page == 1 && $search == '' && $kategori_filter == '' && count($articles) > 0) ? 1 : 0;
        
        if (count($articles) <= $startIndex && $startIndex == 0) {
            echo '<div class="col-12 text-center text-secondary py-5">Belum ada artikel yang ditemukan.</div>';
        } else {
            for ($i = $startIndex; $i < count($articles); $i++) {
                $b = $articles[$i];
                $cat_class = 'kategori-' . strtolower(str_replace(' ', '', $b['kategori']));
                if (!in_array($cat_class, ['kategori-teknologi', 'kategori-olahraga', 'kategori-gayahidup', 'kategori-politik'])) {
                    $cat_class = 'kategori-default';
                }
        ?>
        <div class="col-md-6 col-lg-4">
            <div class="news-card shadow-sm h-100 d-flex flex-column">
                <!-- Tampilan Foto Dinamis -->
                <div class="card-img-wrapper">
                    <?php if($b['gambar'] != '' && file_exists('uploads/'.$b['gambar'])) { ?>
                        <img src="uploads/<?php echo $b['gambar']; ?>" class="w-100 h-100 object-fit-cover">
                    <?php } else { ?>
                        <div class="bg-secondary d-flex align-items-center justify-content-center text-white w-100 h-100">[ FOTO BERITA ]</div>
                    <?php } ?>
                    <a href="index.php?kategori=<?php echo urlencode($b['kategori']); ?>" class="text-decoration-none badge-absolute"><span class="kategori-badge <?php echo $cat_class; ?>"><?php echo $b['kategori']; ?></span></a>
                </div>
                
                <div class="card-body d-flex flex-column">
                    <h5 class="card-title text-white">
                        <a href="baca.php?id=<?php echo $b['id_berita']; ?>" class="text-white text-decoration-none">
                            <?php echo $b['judul']; ?>
                        </a>
                    </h5>
                    <p class="text-secondary small mb-3">
                        Oleh: <b class="text-light"><?php echo $b['nama_lengkap']; ?></b> &nbsp;|&nbsp; 
                        <?php echo date('d M Y', strtotime($b['created_at'])); ?>
                    </p>
                    <p class="card-text text-muted flex-grow-1" style="font-size: 14px; line-height: 1.6; color: #94a3b8 !important;">
                        <?php echo substr(strip_tags($b['isi_berita']), 0, 100); ?>...
                    </p>
                    <div class="d-flex justify-content-between align-items-center mt-3 pt-3 border-top border-secondary">
                        <span class="small text-warning">👀 <?php echo $b['views']; ?> Views</span>
                        <a href="baca.php?id=<?php echo $b['id_berita']; ?>" class="btn btn-outline-premium btn-sm">Baca</a>
                    </div>
                </div>
            </div>
        </div>
        <?php } } ?>
    </div>

    <!-- PAGINATION -->
    <?php if($total_pages > 1) { ?>
        <nav aria-label="Page navigation" class="mt-5 pt-3">
            <ul class="pagination justify-content-center" data-bs-theme="dark">
                <?php for($p=1; $p<=$total_pages; $p++) { 
                    $active = ($p == $page) ? 'active' : '';
                    $url = "?page=$p";
                    if($search != '') $url .= "&q=".urlencode($search);
                    if($kategori_filter != '') $url .= "&kategori=".urlencode($kategori_filter);
                ?>
                    <li class="page-item <?php echo $active; ?>"><a class="page-link" href="<?php echo $url; ?>"><?php echo $p; ?></a></li>
                <?php } ?>
            </ul>
        </nav>
    <?php } ?>

</div>

<!-- FOOTER -->
<footer class="mt-auto py-4 text-center border-top shadow-lg" style="background-color: #0f172a; border-color: rgba(255,255,255,0.05) !important;">
    <div class="container">
        <h4 class="mb-3 text-white">KILAS<span style="color: #6366f1;">KINI</span><span style="color: #ef4444;">.</span></h4>
        <p class="text-secondary small mb-3">Portal berita modern, cepat, dan terpercaya. Menyajikan kabar terkini langsung dari tangan jurnalis profesional.</p>
        <div class="d-flex justify-content-center gap-3 mb-3">
            <a href="#" class="text-secondary text-decoration-none hover-indigo">Tentang Kami</a>
            <a href="#" class="text-secondary text-decoration-none hover-indigo">Redaksi</a>
            <a href="#" class="text-secondary text-decoration-none hover-indigo">Pedoman Siber</a>
            <a href="#" class="text-secondary text-decoration-none hover-indigo">Kontak</a>
        </div>
        <p class="text-muted small m-0">&copy; <?php echo date('Y'); ?> KilasKini Network. Hak Cipta Dilindungi.</p>
    </div>
</footer>

<!-- Bootstrap Bundle with Popper -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
