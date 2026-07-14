<?php
session_start();
include 'koneksi.php';

// Pastikan yang simpan berita cuma admin
if (!isset($_SESSION['status_login']) || $_SESSION['role'] != 'admin') {
    header("Location: index.php");
    exit();
}

if (isset($_POST['btn_simpan'])) {
    // 1. Tangkap data dari form (tanpa escape manual karena akan pakai Prepared Statement)
    $judul      = $_POST['judul'];
    $kategori   = $_POST['kategori'];
    $isi_berita = $_POST['isi_berita'];
    $status     = isset($_POST['status']) ? $_POST['status'] : 'publish'; // Ambil status dari form
    $id_user    = $_SESSION['id_user']; // Mengambil ID dari akun yang sedang login

    // 2. Tangkap data file foto yang di-upload
    $nama_file   = $_FILES['gambar']['name'];
    $ukuran_file = $_FILES['gambar']['size'];
    $tmp_file    = $_FILES['gambar']['tmp_name'];

    // 3. Ambil ekstensi fotonya
    $ekstensi_izin = array('jpg', 'png', 'jpeg', 'webp');
    $x             = explode('.', $nama_file);
    $ekstensi      = strtolower(end($x));

    // Validasi 1: Cek tipe file beneran gambar atau bukan
    if (in_array($ekstensi, $ekstensi_izin) === true) {
        
        // Validasi 2: Cek ukuran file (Maksimal 2MB = 2.048.000 bytes)
        if ($ukuran_file < 2048000) {
            
            // Ubah nama file pakai waktu saat ini biar gak kembar
            $nama_gambar_baru = uniqid() . '.' . $ekstensi;

            // Pastikan folder uploads ada
            if (!file_exists('uploads')) {
                mkdir('uploads', 0777, true);
            }

            // Pindahkan file ke folder uploads
            move_uploaded_file($tmp_file, 'uploads/' . $nama_gambar_baru);

            // Masukkan data ke MySQL dengan Prepared Statement
            $query = "INSERT INTO berita (judul, kategori, isi_berita, gambar, status, id_user) VALUES (?, ?, ?, ?, ?, ?)";
            $stmt = mysqli_prepare($koneksi, $query);
            mysqli_stmt_bind_param($stmt, "sssssi", $judul, $kategori, $isi_berita, $nama_gambar_baru, $status, $id_user);
            
            if (mysqli_stmt_execute($stmt)) {
                // Berhasil? Balik ke dashboard redaksi
                header("Location: dashboard.php");
                exit();
            } else {
                echo "<script>alert('Gagal nyimpen data ke Database bro!'); window.location='tambah_berita.php';</script>";
            }

        } else {
            echo "<script>alert('Gede banget fotonya! Maksimal 2MB aja.'); window.location='tambah_berita.php';</script>";
        }

    } else {
        echo "<script>alert('Format foto wajib JPG, PNG, atau WEBP!'); window.location='tambah_berita.php';</script>";
    }
} else {
    // Kalau langsung iseng nembak file ini dari URL, lempar balik
    header("Location: dashboard.php");
}
?>
