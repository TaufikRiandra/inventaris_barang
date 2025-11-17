<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['id_user'])) {
    header('Location: ../users/login.php');
    exit();
}

// Ambil parameter filter
$search = isset($_GET['search']) ? $_GET['search'] : '';
$filter_kategori = isset($_GET['filter_kategori']) ? $_GET['filter_kategori'] : '';

// Query dasar
$query = "SELECT barang.*, kategori.nama_kategori FROM barang 
          JOIN kategori ON barang.id_kategori = kategori.id_kategori WHERE 1=1";

if (!empty($search)) {
    $query .= " AND barang.nama_barang LIKE '%" . $koneksi->real_escape_string($search) . "%'";
}

if (!empty($filter_kategori)) {
    $query .= " AND barang.id_kategori = " . (int)$filter_kategori;
}

$query .= " ORDER BY barang.id_barang ASC";
$result = $koneksi->query($query);

// Set header untuk download
header('Content-Type: application/vnd.ms-excel');
header('Content-Disposition: attachment; filename="Laporan_Inventaris_' . date('Y-m-d_H-i-s') . '.xls"');

// Output HTML table untuk Excel
?>
<table border="1">
    <thead>
        <tr style="background-color: #4f46e5; color: white; font-weight: bold;">
            <th>No</th>
            <th>Nama Barang</th>
            <th>Kategori</th>
            <th>Stok</th>
            <th>Harga</th>
            <th>Total Nilai</th>
            <th>Tanggal Masuk</th>
        </tr>
    </thead>
    <tbody>
        <?php
        if ($result->num_rows > 0) {
            $nomor = 1;
            while ($row = $result->fetch_assoc()) {
                $total_nilai = $row['harga'] * $row['stok'];
                ?>
                <tr>
                    <td><?= $nomor++; ?></td>
                    <td><?= htmlspecialchars($row['nama_barang']); ?></td>
                    <td><?= htmlspecialchars($row['nama_kategori']); ?></td>
                    <td align="center"><?= $row['stok']; ?></td>
                    <td align="right"><?= number_format($row['harga'], 0, ',', '.'); ?></td>
                    <td align="right"><?= number_format($total_nilai, 0, ',', '.'); ?></td>
                    <td align="center"><?= date('d/m/Y', strtotime($row['tanggal_masuk'])); ?></td>
                </tr>
                <?php
            }
        }
        ?>
    </tbody>
</table>