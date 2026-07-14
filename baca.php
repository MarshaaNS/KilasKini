<?php
session_start();
include 'koneksi.php';

// Cek apakah ada ID berita yang dikirim dari URL
if(!isset($_GET['id'])) {
    header("Location: index.php");
    exit();
}

$id_berita = (int)$_GET['id'];

// --- FITUR RAHASIA: VIEW COUNTER ---
// Begitu halaman ini di-loading, langsung suntik angka views +1 ke database dengan Prepared Statement
$stmt_view = mysqli_prepare($koneksi, "UPDATE berita SET views = views + 1 WHERE id_berita = ?");
mysqli_stmt_bind_param($stmt_view, "i", $id_berita);
mysqli_stmt_execute($stmt_view);

// Setelah views nambah, baru kita tarik datanya untuk ditampilkan
$stmt = mysqli_prepare($koneksi, "
    SELECT b.*, u.nama_lengkap 
    FROM berita b 
    JOIN users u ON b.id_user = u.id_user 
    WHERE b.id_berita = ? AND b.status = 'publish'
");
mysqli_stmt_bind_param($stmt, "i", $id_berita);
mysqli_stmt_execute($stmt);
$query = mysqli_stmt_get_result($stmt);
$b = mysqli_fetch_array($query);

// Kalau berita ternyata nggak ada di database atau masih draft, kasih peringatan
if(!$b) {
    echo "<script>alert('Berita tidak ditemukan atau belum ditayangkan!'); window.location='index.php';</script>";
    exit();
}

// Ambil Berita Terkait (Kategori yang sama, selain berita ini, max 3)
$stmt_related = mysqli_prepare($koneksi, "
    SELECT id_berita, judul, gambar, created_at 
    FROM berita 
    WHERE kategori = ? AND id_berita != ? AND status = 'publish' 
    ORDER BY id_berita DESC LIMIT 3
");
mysqli_stmt_bind_param($stmt_related, "si", $b['kategori'], $id_berita);
mysqli_stmt_execute($stmt_related);
$query_related = mysqli_stmt_get_result($stmt_related);
$related_articles = [];
while($r = mysqli_fetch_array($query_related)) {
    $related_articles[] = $r;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($b['judul']); ?> - KILASKINI</title>
    
    <!-- Meta Tag untuk SEO & Social Media Sharing -->
    <meta property="og:title" content="<?php echo htmlspecialchars($b['judul']); ?>">
    <meta property="og:description" content="<?php echo substr(strip_tags($b['isi_berita']), 0, 150); ?>...">
    <?php if($b['gambar'] != '') { ?>
    <meta property="og:image" content="http://<?php echo $_SERVER['HTTP_HOST']; ?>/kilaskini/uploads/<?php echo $b['gambar']; ?>">
    <?php } ?>
    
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
        .article-container { max-width: 800px; margin: 0 auto; padding: 2rem 15px; position: relative; }
        .btn-back { display: inline-flex; align-items: center; gap: 8px; color: #94a3b8; text-decoration: none; font-weight: 600; margin-bottom: 2rem; transition: color 0.3s; }
        .btn-back:hover { color: #f8fafc; }
        .artikel-judul { font-weight: 800; font-size: 2.5rem; line-height: 1.3; margin-top: 1.5rem; margin-bottom: 1.5rem; color: #f8fafc; }
        .artikel-meta { background: #1e293b; padding: 1.5rem; border-radius: 12px; margin-bottom: 2rem; border: 1px solid rgba(255, 255, 255, 0.05); }
        .author-info { display: flex; align-items: center; gap: 12px; }
        .author-avatar { width: 45px; height: 45px; background: linear-gradient(135deg, #6366f1, #8b5cf6); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: bold; font-size: 1.2rem; color: white; }
        .article-img-wrapper { width: 100%; border-radius: 16px; overflow: hidden; margin-bottom: 2.5rem; box-shadow: 0 10px 30px rgba(0,0,0,0.5); }
        .article-img { width: 100%; height: auto; max-height: 500px; object-fit: cover; display: block; }
        .share-buttons { display: flex; align-items: center; gap: 10px; }
    </style>

</head>
<body class="d-flex flex-column min-vh-100">

<!-- NAVBAR (Mode Pembaca) -->
<nav class="navbar navbar-expand-lg navbar-dark py-3 mb-5 shadow-sm">
    <div class="container">
        <a class="navbar-brand m-0" href="index.php">KILAS<span>KINI</span><span class="dot">.</span></a>
        
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        
        <div class="collapse navbar-collapse" id="navbarNav">
            <form class="d-flex ms-auto my-3 my-lg-0 me-lg-3 search-form" action="index.php" method="GET">
                <input class="form-control form-control-sm bg-dark text-white border-secondary" type="search" name="q" placeholder="Cari berita...">
                <button class="btn btn-sm btn-outline-secondary" type="submit">Cari</button>
            </form>
            
            <div class="d-flex align-items-center">
                <?php if(isset($_SESSION['status_login']) && $_SESSION['role'] == 'admin') { ?>
                    <span class="text-light me-3 small d-none d-md-inline">Halo Admin, <b><?php echo $_SESSION['nama_lengkap']; ?></b></span>
                    <a href="dashboard.php" class="btn btn-outline-premium btn-sm">Dashboard</a>
                <?php } ?>
            </div>
        </div>
    </div>
</nav>

<!-- KONTEN BERITA -->
<div class="article-container flex-grow-1">
    
    <a href="index.php" class="btn-back">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg>
        Kembali ke Beranda
    </a>
    
    <?php 
        $cat_class = 'kategori-' . strtolower(str_replace(' ', '', $b['kategori']));
        if (!in_array($cat_class, ['kategori-teknologi', 'kategori-olahraga', 'kategori-gayahidup', 'kategori-politik'])) {
            $cat_class = 'kategori-default';
        }
    ?>
    <a href="index.php?kategori=<?php echo urlencode($b['kategori']); ?>" class="text-decoration-none mb-3 d-inline-block"><span class="kategori-badge <?php echo $cat_class; ?>"><?php echo $b['kategori']; ?></span></a>
    
    <h1 class="artikel-judul"><?php echo $b['judul']; ?></h1>
    
    <div class="artikel-meta d-flex justify-content-between flex-wrap gap-3">
        <div class="d-flex align-items-center gap-3">
            <div class="author-info">
                <div class="author-avatar">
                    <?php echo strtoupper(substr($b['nama_lengkap'], 0, 1)); ?>
                </div>
                <div>
                    Ditulis oleh <b class="text-white"><?php echo $b['nama_lengkap']; ?></b>
                </div>
            </div>
            <div class="text-secondary" style="border-left: 1px solid rgba(255,255,255,0.1); padding-left: 15px;">
                📅 <?php echo date('d M Y - H:i', strtotime($b['created_at'])); ?> WIB &nbsp;|&nbsp; <b class="text-warning">👀 <?php echo $b['views']; ?> Views</b>
            </div>
        </div>
        
        <!-- Tombol Share -->
        <div class="share-buttons">
            <?php 
            $share_url = urlencode("http://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]");
            $share_title = urlencode($b['judul']);
            ?>
            <span class="text-secondary small me-2">Bagikan:</span>
            <a href="https://api.whatsapp.com/send?text=<?php echo $share_title; ?> - <?php echo $share_url; ?>" target="_blank" class="btn btn-sm btn-outline-success" style="border-radius: 20px; padding: 2px 15px;">WhatsApp</a>
            <a href="https://twitter.com/intent/tweet?text=<?php echo $share_title; ?>&url=<?php echo $share_url; ?>" target="_blank" class="btn btn-sm btn-outline-info" style="border-radius: 20px; padding: 2px 15px;">X (Twitter)</a>
            <a href="https://www.facebook.com/sharer/sharer.php?u=<?php echo $share_url; ?>" target="_blank" class="btn btn-sm btn-outline-primary" style="border-radius: 20px; padding: 2px 15px;">Facebook</a>
        </div>
    </div>

    <!-- FOTO UTAMA -->
    <?php if($b['gambar'] != '' && file_exists('uploads/'.$b['gambar'])) { ?>
        <div class="article-img-wrapper">
            <img src="uploads/<?php echo $b['gambar']; ?>" class="article-img">
        </div>
    <?php } ?>

    <!-- ISI BERITA -->
    <div class="artikel-isi text-white mt-4" style="line-height: 1.8; font-size: 1.1rem; color: #cbd5e1 !important;">
        <!-- Tidak perlu nl2br lagi jika menggunakan TinyMCE (sudah berupa format HTML asli) -->
        <?php echo $b['isi_berita']; ?>
    </div>
    
    <!-- BERITA TERKAIT -->
    <?php if(count($related_articles) > 0) { ?>
    <div class="related-news mt-5 pt-4 border-top" style="border-color: rgba(255,255,255,0.08) !important;">
        <h4 class="fw-bold mb-4 d-flex align-items-center gap-2 text-white">
            <span style="width: 12px; height: 12px; background: #a855f7; display: inline-block; border-radius: 50%;"></span>
            Berita Terkait Lainnya
        </h4>
        <div class="row g-3">
            <?php foreach($related_articles as $r) { ?>
            <div class="col-md-4">
                <a href="baca.php?id=<?php echo $r['id_berita']; ?>" class="text-decoration-none">
                    <div class="card bg-dark text-white border-0 h-100" style="background-color: #1e293b !important; overflow: hidden; border-radius: 10px;">
                        <?php if($r['gambar'] != '' && file_exists('uploads/'.$r['gambar'])) { ?>
                            <div style="height: 120px; overflow: hidden;">
                                <img src="uploads/<?php echo $r['gambar']; ?>" class="w-100 h-100 object-fit-cover">
                            </div>
                        <?php } ?>
                        <div class="card-body p-3">
                            <h6 class="card-title text-light fw-bold" style="font-size: 0.95rem; line-height: 1.4;"><?php echo $r['judul']; ?></h6>
                            <small class="text-secondary"><?php echo date('d M Y', strtotime($r['created_at'])); ?></small>
                        </div>
                    </div>
                </a>
            </div>
            <?php } ?>
        </div>
    </div>
    <?php } ?>
    
</div>

<!-- FOOTER -->
<footer class="mt-auto py-4 text-center border-top shadow-lg" style="background-color: #0f172a; border-color: rgba(255,255,255,0.05) !important;">
    <div class="container">
        <h4 class="mb-3 text-white">KILAS<span style="color: #6366f1;">KINI</span><span style="color: #ef4444;">.</span></h4>
        <p class="text-secondary small mb-3">Portal berita modern, cepat, dan terpercaya.</p>
        <p class="text-muted small m-0">&copy; <?php echo date('Y'); ?> KilasKini Network. Hak Cipta Dilindungi.</p>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
