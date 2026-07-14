<?php
session_start();
include 'koneksi.php';

// Proteksi Admin: Pastikan hanya admin yang bisa melakukan update
if (!isset($_SESSION['status_login']) || $_SESSION['role'] != 'admin') {
    header("Location: index.php");
    exit();
}

if (isset($_POST['btn_update'])) {
    // Tangkap data
    $id_berita = (int)$_POST['id_berita'];
    $judul     = $_POST['judul'];
    $kategori  = $_POST['kategori'];
    $status    = $_POST['status'];
    $isi       = $_POST['isi_berita'];

    // Cek apakah jurnalis nge-upload foto baru?
    $nama_file_baru = $_FILES['gambar_baru']['name'];

    // SKENARIO 1: ADA FOTO BARU
    if ($nama_file_baru != "") {
        $ukuran_file = $_FILES['gambar_baru']['size'];
        $tmp_file    = $_FILES['gambar_baru']['tmp_name'];
        $ekstensi_izin = array('png', 'jpg', 'jpeg', 'webp');
        $x = explode('.', $nama_file_baru);
        $ekstensi = strtolower(end($x));

        if (in_array($ekstensi, $ekstensi_izin) === true) {
            if ($ukuran_file < 2048000) { // Maks 2MB
                
                // Pastikan folder uploads ada
                if (!file_exists('uploads')) {
                    mkdir('uploads', 0777, true);
                }

                // Hapus foto lama dulu biar hardisk nggak penuh
                $stmt_foto = mysqli_prepare($koneksi, "SELECT gambar FROM berita WHERE id_berita = ?");
                mysqli_stmt_bind_param($stmt_foto, "i", $id_berita);
                mysqli_stmt_execute($stmt_foto);
                $res_foto = mysqli_stmt_get_result($stmt_foto);
                $d_foto = mysqli_fetch_array($res_foto);
                
                if ($d_foto['gambar'] != '' && file_exists('uploads/' . $d_foto['gambar'])) {
                    unlink('uploads/' . $d_foto['gambar']);
                }

                // Ganti dengan foto baru (gunakan penamaan unik tanpa spasi)
                $gambar_baru_unik = uniqid() . '.' . $ekstensi;
                move_uploaded_file($tmp_file, 'uploads/' . $gambar_baru_unik);

                // Update MySQL pake gambar baru (Prepared Statement)
                $query_update = "UPDATE berita SET judul = ?, kategori = ?, status = ?, isi_berita = ?, gambar = ? WHERE id_berita = ?";
                $stmt = mysqli_prepare($koneksi, $query_update);
                mysqli_stmt_bind_param($stmt, "sssssi", $judul, $kategori, $status, $isi, $gambar_baru_unik, $id_berita);
                $eksekusi = mysqli_stmt_execute($stmt);

                if ($eksekusi) {
                    echo "<script>alert('Berita berhasil direvisi!'); window.location='dashboard.php';</script>";
                    exit();
                } else {
                    echo "<script>alert('Gagal memperbarui berita di database!'); window.location='edit_berita.php?id=$id_berita';</script>";
                    exit();
                }

            } else {
                echo "<script>alert('Gagal! Ukuran foto maksimal 2MB.'); window.location='edit_berita.php?id=$id_berita';</script>";
                exit();
            }
        } else {
            echo "<script>alert('Gagal! Ekstensi foto harus JPG/PNG/WEBP.'); window.location='edit_berita.php?id=$id_berita';</script>";
            exit();
        }

    } 
    // SKENARIO 2: CUMA NGEDIT TEKS (FOTO TETAP LAMA)
    else {
        $query_update = "UPDATE berita SET judul = ?, kategori = ?, status = ?, isi_berita = ? WHERE id_berita = ?";
        $stmt = mysqli_prepare($koneksi, $query_update);
        mysqli_stmt_bind_param($stmt, "ssssi", $judul, $kategori, $status, $isi, $id_berita);
        $eksekusi = mysqli_stmt_execute($stmt);

        if ($eksekusi) {
            echo "<script>alert('Berita berhasil direvisi!'); window.location='dashboard.php';</script>";
            exit();
        } else {
            echo "<script>alert('Gagal memperbarui berita di database!'); window.location='edit_berita.php?id=$id_berita';</script>";
            exit();
        }
    }

} else {
    header("Location: dashboard.php");
}
