<?php
require_once '../config/database.php';

// Cek aksi yang dilakukan (tambah, update, hapus)
if (isset($_POST['nama_barang'])) { // Jika ada nama_barang, berarti ini aksi tambah/update
    $id_barang = isset($_POST['id_barang']) ? (int)$_POST['id_barang'] : 0;
    $nama_barang = $koneksi->real_escape_string($_POST['nama_barang']);
    $id_kategori = (int)$_POST['id_kategori'];
    $stok = (int)$_POST['stok'];
    $harga = (float)$_POST['harga'];
    $tanggal_masuk = $_POST['tanggal_masuk'];

    // Validasi input
    if (empty($nama_barang) || $id_kategori == 0 || $stok < 0 || $harga < 0 || empty($tanggal_masuk)) {
        header('Location: ../index.php?status=error&message=Input tidak valid. Pastikan semua field terisi dengan benar.');
        exit();
    }

    // Proses upload foto
    $foto_name = '';
    if (isset($_FILES['foto']) && $_FILES['foto']['error'] == 0) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif'];
        $filename = $_FILES['foto']['name'];
        $filetype = pathinfo($filename, PATHINFO_EXTENSION);
        
        if (in_array(strtolower($filetype), $allowed)) {
            // Buat nama file unik untuk menghindari duplikasi
            $foto_name = uniqid() . '.' . $filetype;
            $upload_path = '../assets/uploads/' . $foto_name;
            
            if (!move_uploaded_file($_FILES['foto']['tmp_name'], $upload_path)) {
                header('Location: ../index.php?status=error&message=Gagal mengupload foto.');
                exit();
            }
        } else {
            header('Location: ../index.php?status=error&message=Format file foto tidak didukung.');
            exit();
        }
    }

    // Aksi Update
    if ($id_barang > 0) {
        // Jika ada foto baru, hapus foto lama
        if (!empty($foto_name)) {
            $result = $koneksi->query("SELECT foto FROM barang WHERE id_barang = $id_barang");
            $old_barang = $result->fetch_assoc();
            if ($old_barang['foto'] && file_exists('../assets/uploads/' . $old_barang['foto'])) {
                unlink('../assets/uploads/' . $old_barang['foto']);
            }
            $query = "UPDATE barang SET nama_barang='$nama_barang', id_kategori=$id_kategori, stok=$stok, harga=$harga, tanggal_masuk='$tanggal_masuk', foto='$foto_name' WHERE id_barang=$id_barang";
        } else {
            $query = "UPDATE barang SET nama_barang='$nama_barang', id_kategori=$id_kategori, stok=$stok, harga=$harga, tanggal_masuk='$tanggal_masuk' WHERE id_barang=$id_barang";
        }
        
        if ($koneksi->query($query)) {
            header('Location: ../index.php?status=success&message=Data barang berhasil diperbarui.');
        } else {
            header('Location: ../index.php?status=error&message=Gagal memperbarui data barang.');
        }
    } 
    // Aksi Tambah
    else {
        if (empty($foto_name)) {
            header('Location: ../pages/barang-form.php?status=error&message=Foto barang wajib diisi saat menambah barang baru.');
            exit();
        }
        $query = "INSERT INTO barang (nama_barang, id_kategori, stok, harga, tanggal_masuk, foto) VALUES ('$nama_barang', $id_kategori, $stok, $harga, '$tanggal_masuk', '$foto_name')";
        
        if ($koneksi->query($query)) {
            header('Location: ../index.php?status=success&message=Data barang berhasil ditambahkan.');
        } else {
            header('Location: ../index.php?status=error&message=Gagal menambah data barang.');
        }
    }

} elseif (isset($_GET['delete'])) { // Aksi Hapus
    $id_barang = (int)$_GET['delete'];

    // Ambil nama foto untuk dihapus
    $result = $koneksi->query("SELECT foto FROM barang WHERE id_barang = $id_barang");
    if ($result->num_rows > 0) {
        $barang = $result->fetch_assoc();
        $foto_to_delete = $barang['foto'];

        // Hapus data dari database
        $query = "DELETE FROM barang WHERE id_barang = $id_barang";
        if ($koneksi->query($query)) {
            // Hapus file foto dari folder uploads
            if ($foto_to_delete && file_exists('../assets/uploads/' . $foto_to_delete)) {
                unlink('../assets/uploads/' . $foto_to_delete);
            }
            header('Location: ../index.php?status=success&message=Data barang berhasil dihapus.');
        } else {
            header('Location: ../index.php?status=error&message=Gagal menghapus data barang.');
        }
    } else {
        header('Location: ../index.php?status=error&message=Data barang tidak ditemukan.');
    }
} else {
    header('Location: ../index.php');
}

 $koneksi->close();
?>