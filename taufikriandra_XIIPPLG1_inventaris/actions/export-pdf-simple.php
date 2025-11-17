<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['id_user'])) {
    header('Location: ../users/login.php');
    exit();
}

$search = isset($_GET['search']) ? $_GET['search'] : '';
$filter_kategori = isset($_GET['filter_kategori']) ? $_GET['filter_kategori'] : '';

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

// Generate HTML untuk di-print sebagai PDF
header('Content-Type: text/html; charset=utf-8');

$html = '
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Laporan Inventaris</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            font-family: "Segoe UI", Arial, sans-serif; 
            line-height: 1.6;
            color: #333;
        }
        .container { 
            max-width: 950px; 
            margin: 0 auto; 
            padding: 20px;
            background: white;
        }
        .header {
            text-align: center;
            margin-bottom: 30px;
            border-bottom: 3px solid #4f46e5;
            padding-bottom: 20px;
        }
        .header h1 {
            color: #4f46e5;
            font-size: 24px;
            margin-bottom: 10px;
        }
        .header-info {
            color: #666;
            font-size: 12px;
        }
        .table-wrapper {
            margin: 20px 0;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }
        th {
            background-color: #4f46e5;
            color: white;
            padding: 12px;
            text-align: left;
            font-weight: 600;
            font-size: 12px;
            border: 1px solid #4f46e5;
        }
        td {
            padding: 10px 12px;
            border: 1px solid #ddd;
            font-size: 11px;
        }
        tr:nth-child(even) {
            background-color: #f9fafb;
        }
        tr:hover {
            background-color: #f0f0ff;
        }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .total-row {
            background-color: #e0e7ff !important;
            font-weight: bold;
        }
        .footer {
            margin-top: 40px;
            text-align: center;
            color: #999;
            font-size: 11px;
            border-top: 1px solid #ddd;
            padding-top: 15px;
        }
        @media print {
            body { margin: 0; }
            .container { padding: 0; }
            tr { page-break-inside: avoid; }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>📊 Laporan Data Inventaris Barang</h1>
            <div class="header-info">
                <p>Tanggal: <strong>' . date('d/m/Y H:i:s') . '</strong> | User: <strong>' . htmlspecialchars($_SESSION['username']) . '</strong></p>
            </div>
        </div>

        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th style="width: 5%;">No</th>
                        <th style="width: 25%;">Nama Barang</th>
                        <th style="width: 18%;">Kategori</th>
                        <th style="width: 8%;" class="text-center">Stok</th>
                        <th style="width: 18%;" class="text-right">Harga</th>
                        <th style="width: 18%;" class="text-right">Total Nilai</th>
                        <th style="width: 18%;" class="text-center">Tanggal Masuk</th>
                    </tr>
                </thead>
                <tbody>';

$nomor = 1;
$total_semua = 0;
$total_stok = 0;

if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $total_nilai = $row['harga'] * $row['stok'];
        $total_semua += $total_nilai;
        $total_stok += $row['stok'];
        
        $html .= '
                    <tr>
                        <td class="text-center">' . $nomor++ . '</td>
                        <td>' . htmlspecialchars($row['nama_barang']) . '</td>
                        <td>' . htmlspecialchars($row['nama_kategori']) . '</td>
                        <td class="text-center"><strong>' . $row['stok'] . '</strong></td>
                        <td class="text-right">Rp ' . number_format($row['harga'], 0, ',', '.') . '</td>
                        <td class="text-right">Rp ' . number_format($total_nilai, 0, ',', '.') . '</td>
                        <td class="text-center">' . date('d/m/Y', strtotime($row['tanggal_masuk'])) . '</td>
                    </tr>';
    }
    
    // Total Row
    $html .= '
                    <tr class="total-row">
                        <td colspan="3" class="text-right">TOTAL:</td>
                        <td class="text-center">' . $total_stok . '</td>
                        <td colspan="2" class="text-right">Rp ' . number_format($total_semua, 0, ',', '.') . '</td>
                        <td></td>
                    </tr>';
} else {
    $html .= '
                    <tr>
                        <td colspan="7" class="text-center" style="padding: 30px;">
                            <strong>Tidak ada data untuk ditampilkan</strong>
                        </td>
                    </tr>';
}

$html .= '
                </tbody>
            </table>
        </div>

        <div class="footer">
            <p>&copy; ' . date('Y') . ' Sistem Manajemen Inventaris | Laporan Otomatis</p>
            <p style="margin-top: 5px; font-size: 10px;">Silakan gunakan Ctrl+P atau Print untuk menyimpan sebagai PDF</p>
        </div>
    </div>

    <script>
        window.addEventListener("load", function() {
            window.print();
        });
    </script>
</body>
</html>';

echo $html;
?>