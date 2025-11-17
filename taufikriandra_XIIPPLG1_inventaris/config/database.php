<?php
// Konfigurasi koneksi ke database MySQL
 $host = "localhost";
 $user = "root"; // Ganti dengan username database Anda
 $pass = "";     // Ganti dengan password database Anda
 $db   = "inventaris_db"; // Nama database yang Anda buat

// Membuat koneksi menggunakan mysqli
 $koneksi = new mysqli($host, $user, $pass, $db);

// Cek koneksi
if ($koneksi->connect_error) {
    die("Koneksi gagal: " . $koneksi->connect_error);
}
?>