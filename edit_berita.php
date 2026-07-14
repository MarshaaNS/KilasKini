<?php
session_start();
include 'koneksi.php';

// Proteksi Admin
if (!isset($_SESSION['status_login']) || $_SESSION['role'] != 'admin') {
    header("Location: index.php");
    exit();
}

if (!isset($_GET['id'])) {
    header("Location: dashboard.php");
    exit();
}

$id_berita = (int)$_GET['id'];
$query = mysqli_query($koneksi, "SELECT * FROM berita WHERE id_berita = '$id_berita'");
$d = mysqli_fetch_array($query);

if (!$d) {
    header("Location: dashboard.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Revisi Naskah Berita - KILASKINI</title>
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
        .form-card { background: #1e293b; padding: 2.5rem; border-radius: 16px; border: 1px solid rgba(255,255,255,0.05); box-shadow: 0 15px 35px rgba(0,0,0,0.5); width: 100%; max-width: 800px; }
        .btn-outline-cancel { border: 2px solid #64748b; color: #cbd5e1; border-radius: 8px; font-weight: 600; transition: all 0.3s ease; padding: 0.375rem 0.75rem; text-decoration: none; display: inline-flex; align-items: center; }
        .btn-outline-cancel:hover { background: #64748b; color: white; }
        .form-label { font-weight: 600; color: #cbd5e1; font-size: 0.9rem; margin-bottom: 0.5rem; }
    </style>

    <!-- TinyMCE -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/tinymce/6.8.2/tinymce.min.js"></script>
    <script>
      tinymce.init({
        selector: '#isi_berita',
        plugins: 'advlist autolink lists link image charmap preview anchor pagebreak',
        toolbar_mode: 'floating',
        skin: "oxide-dark",
        content_css: "dark",
        content_style: "body { font-family: 'Inter', sans-serif; font-size: 16px; color: #f8fafc; background-color: #1e293b; }",
        height: 400,
        promotion: false
      });
    </script>
</head>
<body>

<div class="d-flex align-items-center justify-content-center min-vh-100 w-100 py-5 px-3">
    <div class="form-card">
        <h3 class="fw-bold mb-2 text-white">📝 Revisi Naskah Berita</h3>
        <p class="text-secondary small mb-4 border-bottom border-secondary pb-3" style="border-color: rgba(255, 255, 255, 0.08) !important;">
            Tinjau kembali konten artikel dan simpan perubahan yang Anda buat.
        </p>
        
        <form action="update_berita.php" method="POST" enctype="multipart/form-data">
            <!-- ID Berita disembunyikan untuk patokan UPDATE -->
            <input type="hidden" name="id_berita" value="<?php echo $d['id_berita']; ?>">
            
            <div class="mb-4">
                <label class="form-label">Judul Berita (Headline)</label>
                <input type="text" name="judul" class="form-control" value="<?php echo $d['judul']; ?>" required autocomplete="off">
            </div>
            
            <div class="row mb-4">
                <div class="col-md-6">
                    <label class="form-label">Kategori</label>
                    <select name="kategori" class="form-select" required>
                        <option value="Teknologi" <?php if($d['kategori'] == 'Teknologi') echo 'selected'; ?>>Teknologi</option>
                        <option value="Olahraga" <?php if($d['kategori'] == 'Olahraga') echo 'selected'; ?>>Olahraga</option>
                        <option value="Gaya Hidup" <?php if($d['kategori'] == 'Gaya Hidup') echo 'selected'; ?>>Gaya Hidup</option>
                        <option value="Politik" <?php if($d['kategori'] == 'Politik') echo 'selected'; ?>>Politik</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Status Penayangan</label>
                    <select name="status" class="form-select" required>
                        <option value="publish" <?php if($d['status'] == 'publish') echo 'selected'; ?>>Publish (Tayang)</option>
                        <option value="draft" <?php if($d['status'] == 'draft') echo 'selected'; ?>>Draft (Sembunyikan)</option>
                    </select>
                </div>
            </div>
            
            <div class="mb-4">
                <label class="form-label">Isi Naskah</label>
                <textarea name="isi_berita" id="isi_berita" class="form-control" rows="8"><?php echo $d['isi_berita']; ?></textarea>
            </div>
            
            <div class="mb-4">
                <label class="form-label">Foto Utama Saat Ini</label><br>
                <?php if($d['gambar'] != '') { ?>
                    <img src="uploads/<?php echo $d['gambar']; ?>" width="160" class="rounded mb-3 border border-secondary shadow-sm" style="border-color: rgba(255, 255, 255, 0.08) !important;">
                <?php } ?>
                <input type="file" name="gambar_baru" class="form-control" accept="image/*">
                <small class="text-secondary d-block mt-2">*Biarkan kosong jika tidak ingin mengganti foto. Format JPG, PNG, WEBP (Maksimal 2MB).</small>
            </div>
            
            <div class="d-flex justify-content-end gap-3 mt-5 pt-3 border-top border-secondary" style="border-color: rgba(255, 255, 255, 0.08) !important;">
                <a href="dashboard.php" class="btn-outline-cancel">Batal</a>
                <button type="submit" name="btn_update" class="btn btn-premium">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

</body>
</html>
