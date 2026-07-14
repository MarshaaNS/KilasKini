<?php
$host       = "localhost";
$user       = "root";
$password   = "";
$database   = "db_berita";

$koneksi = mysqli_connect($host, $user, $password, $database);

if (!$koneksi) {
    die("Koneksi gagal bro: " . mysqli_connect_error());
}
?>
