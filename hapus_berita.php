<?php
session_start();
include 'koneksi.php';

// SATPAM KETAT: Pastikan hanya admin yang bisa main hapus-hapusan
if (!isset($_SESSION['status_login']) || $_SESSION['role'] != 'admin') {
    header("Location: index.php");
    exit();
}

if (isset($_GET['id'])) {
    $id = (int)$_GET['id'];

    // 1. Cari tahu dulu nama file fotonya di database dengan Prepared Statement
    $stmt_foto = mysqli_prepare($koneksi, "SELECT gambar FROM berita WHERE id_berita = ?");
    mysqli_stmt_bind_param($stmt_foto, "i", $id);
    mysqli_stmt_execute($stmt_foto);
    $res_foto = mysqli_stmt_get_result($stmt_foto);
    $data_foto = mysqli_fetch_array($res_foto);

    // 2. Kalau fotonya beneran ada di folder uploads/, langsung HAPUS FISIKNYA!
    if ($data_foto['gambar'] != '' && file_exists('uploads/' . $data_foto['gambar'])) {
        unlink('uploads/' . $data_foto['gambar']);
    }

    // 3. Setelah file foto lenyap, baru hapus datanya dari tabel MySQL
    $stmt_hapus = mysqli_prepare($koneksi, "DELETE FROM berita WHERE id_berita = ?");
    mysqli_stmt_bind_param($stmt_hapus, "i", $id);
    $hapus = mysqli_stmt_execute($stmt_hapus);

    if ($hapus) {
        echo "<script>alert('Berita berhasil ditarik dari peredaran!'); window.location='dashboard.php';</script>";
    } else {
        echo "<script>alert('Waduh, gagal menghapus berita bro!'); window.location='dashboard.php';</script>";
    }

} else {
    header("Location: dashboard.php");
}
?>
