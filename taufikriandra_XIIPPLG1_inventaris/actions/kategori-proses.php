<?php
require_once '../config/database.php';

if (isset($_POST['nama_kategori'])) {
    $id_kategori = isset($_POST['id_kategori']) ? (int)$_POST['id_kategori'] : 0;
    $nama_kategori = $koneksi->real_escape_string($_POST['nama_kategori']);

    if (empty($nama_kategori)) {
        header('Location: ../pages/kategori-list.php?status=error&message=Nama kategori tidak boleh kosong.');
        exit();
    }

    if ($id_kategori > 0) { // Update
        $query = "UPDATE kategori SET nama_kategori='$nama_kategori' WHERE id_kategori=$id_kategori";
        if ($koneksi->query($query)) {
            header('Location: ../pages/kategori-list.php?status=success&message=Kategori berhasil diperbarui.');
        } else {
            // Cek error duplikat
            if ($koneksi->errno == 1062) {
                header('Location: ../pages/kategori-list.php?status=error&message=Nama kategori sudah ada.');
            } else {
                header('Location: ../pages/kategori-list.php?status=error&message=Gagal memperbarui kategori.');
            }
        }
    } else { // Tambah
        $query = "INSERT INTO kategori (nama_kategori) VALUES ('$nama_kategori')";
        if ($koneksi->query($query)) {
            header('Location: ../pages/kategori-list.php?status=success&message=Kategori berhasil ditambahkan.');
        } else {
            if ($koneksi->errno == 1062) {
                header('Location: ../pages/kategori-list.php?status=error&message=Nama kategori sudah ada.');
            } else {
                header('Location: ../pages/kategori-list.php?status=error&message=Gagal menambah kategori.');
            }
        }
    }
} elseif (isset($_GET['delete'])) {
    $id_kategori = (int)$_GET['delete'];
    $query = "DELETE FROM kategori WHERE id_kategori=$id_kategori";
    if ($koneksi->query($query)) {
        header('Location: ../pages/kategori-list.php?status=success&message=Kategori berhasil dihapus.');
    } else {
        header('Location: ../pages/kategori-list.php?status=error&message=Gagal menghapus kategori.');
    }
} else {
    header('Location: ../pages/kategori-list.php');
}

 $koneksi->close();
?>