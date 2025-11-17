<?php
session_start();
require_once 'config/database.php';

// Cek apakah user sudah login
if (!isset($_SESSION['id_user']) || !isset($_SESSION['username'])) {
    header('Location: users/login.php');
    exit();
}

// Inisialisasi variabel pencarian dan filter
 $search = isset($_GET['search']) ? $_GET['search'] : '';
 $filter_kategori = isset($_GET['filter_kategori']) ? $_GET['filter_kategori'] : '';
 $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
 $items_per_page = 5;
 $offset = ($page - 1) * $items_per_page;

// Query dasar
 $query = "SELECT barang.*, kategori.nama_kategori FROM barang 
          JOIN kategori ON barang.id_kategori = kategori.id_kategori WHERE 1=1";

// Tambahkan kondisi pencarian
if (!empty($search)) {
    $query .= " AND barang.nama_barang LIKE '%" . $koneksi->real_escape_string($search) . "%'";
}

// Tambahkan kondisi filter kategori
if (!empty($filter_kategori)) {
    $query .= " AND barang.id_kategori = " . (int)$filter_kategori;
}

 $query .= " ORDER BY barang.id_barang ASC";

// Hitung total barang
 $count_query = str_replace("SELECT barang.*, kategori.nama_kategori", "SELECT COUNT(*) as total", $query);
 $count_result = $koneksi->query($count_query);
 $count_row = $count_result->fetch_assoc();
 $total_items = $count_row['total'];
 $total_pages = ceil($total_items / $items_per_page);

// Query dengan LIMIT untuk pagination
 $pagination_query = $query . " LIMIT $offset, $items_per_page";
 $result = $koneksi->query($pagination_query);

// Query untuk stats (tanpa pagination)
 $stats_query = "SELECT barang.*, kategori.nama_kategori FROM barang 
          JOIN kategori ON barang.id_kategori = kategori.id_kategori WHERE 1=1";
if (!empty($search)) {
    $stats_query .= " AND barang.nama_barang LIKE '%" . $koneksi->real_escape_string($search) . "%'";
}
if (!empty($filter_kategori)) {
    $stats_query .= " AND barang.id_kategori = " . (int)$filter_kategori;
}
 $stats_query .= " ORDER BY barang.id_barang ASC";
 $stats_result = $koneksi->query($stats_query);

// Ambil data kategori untuk dropdown filter
 $kategori_result = $koneksi->query("SELECT * FROM kategori ORDER BY id_kategori ASC");

// Hitung total barang dan total nilai
 $total_barang = 0;
 $total_nilai = 0;
 $total_stok = 0;
if ($stats_result->num_rows > 0) {
    while($row = $stats_result->fetch_assoc()) {
        $total_barang++;
        $total_nilai += ($row['harga'] * $row['stok']);
        $total_stok += $row['stok'];
    }
}

// Tampilkan pesan sukses/error
 $message = '';
if (isset($_GET['status']) && isset($_GET['message'])) {
    $alert_type = ($_GET['status'] == 'success') ? 'alert-success' : 'alert-danger';
    $icon = ($_GET['status'] == 'success') ? '✓' : '✕';
    $message = '<div class="alert ' . $alert_type . ' alert-dismissible fade show shadow-sm" role="alert">
                <strong>' . $icon . '</strong> ' . htmlspecialchars($_GET['message']) . '
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>';
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistem Manajemen Inventaris</title>
    <link href="assets/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <!-- TAMBAHKAN LIBRARY SWEETALERT2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        :root {
            --primary-color: #4f46e5;
            --secondary-color: #7c3aed;
            --success-color: #10b981;
            --danger-color: #ef4444;
            --warning-color: #f59e0b;
            --dark-color: #1f2937;
            --light-bg: #f9fafb;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            display: flex;
            flex-direction: column;
        }

        /* Header Styles - Improved */
        .header-custom {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            box-shadow: 0 4px 20px rgba(0,0,0,0.15);
            padding: 15px 0;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }

        .header-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            max-width: 100%;
            padding: 0 30px;
        }

        .header-left {
            display: flex;
            align-items: center;
            gap: 30px;
        }

        .header-brand {
            color: white;
            font-weight: 700;
            font-size: 1.5rem;
            display: flex;
            align-items: center;
            gap: 12px;
            transition: all 0.3s ease;
            text-decoration: none;
        }

        .header-brand:hover {
            color: #e0e7ff;
            transform: scale(1.02);
            text-decoration: none;
        }

        .header-brand i {
            font-size: 1.8rem;
        }

        /* Button Group Styles */
        .header-buttons {
            display: flex;
            gap: 10px;
            align-items: center;
        }

        .header-right {
            display: flex;
            gap: 15px;
            align-items: center;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 10px;
            color: white;
            font-weight: 600;
        }

        .user-info i {
            font-size: 1.2rem;
        }

        .btn-header {
            background: rgba(255,255,255,0.2);
            color: white;
            border: 2px solid rgba(255,255,255,0.3);
            padding: 8px 15px;
            border-radius: 8px;
            font-weight: 600;
            font-size: 0.85rem;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 6px;
            text-decoration: none;
            cursor: pointer;
        }

        .btn-header:hover {
            background: white;
            color: var(--primary-color);
            border-color: white;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            text-decoration: none;
        }

        .btn-header i {
            font-size: 0.8rem;
        }

        .btn-logout {
            background: rgba(239, 68, 68, 0.3);
            color: white;
            border: 2px solid rgba(239, 68, 68, 0.5);
        }

        .btn-logout:hover {
            background: #ef4444;
            border-color: #dc2626;
            color: white;
        }

        /* Mobile Toggle Button */
        .mobile-toggle {
            display: none;
            background: rgba(255,255,255,0.2);
            border: none;
            border-radius: 8px;
            padding: 8px 12px;
            color: white;
            cursor: pointer;
        }

        /* Search Bar Section - Improved */
        .search-section {
            background: linear-gradient(135deg, #f8fafc 0%, #e0e7ff 100%);
            padding: 25px 0;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
            border-bottom: 1px solid #e5e7eb;
        }

        .search-form {
            display: flex;
            gap: 15px;
            align-items: center;
            flex-wrap: wrap;
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 30px;
        }

        .search-form input,
        .search-form select {
            background: white;
            border: 2px solid #e5e7eb;
            border-radius: 10px;
            padding: 12px 15px;
            font-size: 0.95rem;
            transition: all 0.3s ease;
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
        }

        .search-form input:focus,
        .search-form select:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.1);
        }

        .search-form button {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            border: none;
            border-radius: 10px;
            padding: 12px 25px;
            font-weight: 600;
            transition: all 0.3s ease;
            box-shadow: 0 4px 10px rgba(79, 70, 229, 0.3);
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .search-form button:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(79, 70, 229, 0.4);
        }

        /* Main Content */
        .main-content {
            flex: 1;
            padding: 30px 0;
        }

        .main-container {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            padding: 30px;
            animation: fadeInUp 0.6s ease;
            margin: 0 30px;
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .page-title {
            color: var(--dark-color);
            font-weight: 700;
            font-size: 1.8rem;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 15px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f0f0f0;
        }

        .page-title i {
            color: var(--primary-color);
        }

        /* Export Buttons */
        .export-section {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }

        .btn-export {
            background: linear-gradient(135deg, #10b981, #059669);
            color: white;
            border: none;
            border-radius: 10px;
            padding: 10px 20px;
            font-weight: 600;
            transition: all 0.3s ease;
            box-shadow: 0 4px 10px rgba(16, 185, 129, 0.3);
            display: inline-flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
        }

        .btn-export:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(16, 185, 129, 0.4);
            color: white;
            text-decoration: none;
        }

        .btn-export-pdf {
            background: linear-gradient(135deg, #ef4444, #dc2626);
            box-shadow: 0 4px 10px rgba(239, 68, 68, 0.3);
        }

        .btn-export-pdf:hover {
            box-shadow: 0 6px 15px rgba(239, 68, 68, 0.4);
        }

        /* Table Styles */
        .table-container {
            background: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 3px 10px rgba(0,0,0,0.06);
            margin-bottom: 30px;
        }

        .table {
            margin: 0;
            font-size: 0.9rem;
        }

        .table thead {
            background: linear-gradient(135deg, var(--dark-color), #374151);
            color: white;
        }

        .table thead th {
            border: none;
            padding: 12px 15px;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 0.75rem;
            letter-spacing: 0.5px;
        }

        .table tbody tr {
            transition: all 0.3s ease;
        }

        .table tbody tr:hover {
            background-color: #f9fafb;
            transform: scale(1.002);
        }

        .table tbody td {
            padding: 12px 15px;
            vertical-align: middle;
        }

        .img-thumbnail {
            border-radius: 8px;
            border: 2px solid #e5e7eb;
            transition: transform 0.3s ease;
        }

        .img-thumbnail:hover {
            transform: scale(1.3);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
            z-index: 10;
        }

        .badge-stock {
            padding: 5px 12px;
            border-radius: 15px;
            font-weight: 600;
            font-size: 0.8rem;
        }

        .action-buttons .btn {
            margin: 2px;
            border-radius: 6px;
            transition: all 0.3s ease;
            padding: 5px 10px;
            font-size: 0.85rem;
        }

        .action-buttons .btn:hover {
            transform: scale(1.08);
        }

        .alert {
            border-radius: 10px;
            border: none;
            padding: 12px 15px;
            font-size: 0.9rem;
            margin-bottom: 20px;
        }

        .no-data-message {
            padding: 40px;
            text-align: center;
            color: #6b7280;
        }

        .no-data-message i {
            font-size: 3rem;
            margin-bottom: 15px;
            opacity: 0.5;
        }

        /* Pagination Styles */
        .pagination-section {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 10px;
            margin: 30px 0;
            flex-wrap: wrap;
        }

        .pagination {
            display: flex;
            gap: 5px;
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .pagination a,
        .pagination span {
            display: flex;
            align-items: center;
            justify-content: center;
            min-width: 40px;
            height: 40px;
            padding: 0 8px;
            border-radius: 8px;
            text-decoration: none;
            transition: all 0.3s ease;
            font-weight: 600;
            border: 2px solid #e5e7eb;
        }

        .pagination a {
            background: white;
            color: var(--primary-color);
            cursor: pointer;
        }

        .pagination a:hover {
            background: var(--primary-color);
            color: white;
            border-color: var(--primary-color);
            transform: translateY(-2px);
            box-shadow: 0 4px 10px rgba(79, 70, 229, 0.3);
        }

        .pagination .active span {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            border-color: var(--primary-color);
        }

        .pagination .disabled span {
            color: #d1d5db;
            background: #f3f4f6;
            border-color: #e5e7eb;
            cursor: not-allowed;
        }

        .page-info {
            color: #6b7280;
            font-weight: 600;
            font-size: 0.9rem;
        }

        /* Stats Section - Elegant Style */
        .stats-section {
            margin-top: 30px;
            padding: 25px;
            background: linear-gradient(135deg, #f8fafc 0%, #e0e7ff 100%);
            border-radius: 15px;
            border: 2px solid #e5e7eb;
        }

        .stats-title {
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--dark-color);
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .stats-title i {
            color: var(--primary-color);
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
        }

        .stat-item {
            background: white;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
            transition: all 0.3s ease;
            border-left: 4px solid;
        }

        .stat-item:nth-child(1) {
            border-left-color: #3b82f6;
        }

        .stat-item:nth-child(2) {
            border-left-color: #10b981;
        }

        .stat-item:nth-child(3) {
            border-left-color: #f59e0b;
        }

        .stat-item:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 20px rgba(0,0,0,0.12);
        }

        .stat-label {
            font-size: 0.85rem;
            color: #6b7280;
            margin-bottom: 8px;
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .stat-value {
            font-size: 1.8rem;
            font-weight: 700;
            color: var(--dark-color);
        }

        .stat-icon {
            float: right;
            font-size: 2rem;
            opacity: 0.2;
        }

        /* Footer Styles */
        .footer {
            background: linear-gradient(135deg, var(--dark-color), #374151);
            color: white;
            padding: 20px 0;
            text-align: center;
            box-shadow: 0 -4px 20px rgba(0,0,0,0.15);
        }

        .footer p {
            margin: 0;
            opacity: 0.9;
        }

        .footer a {
            color: #e0e7ff;
            text-decoration: none;
            font-weight: 600;
        }

        .footer a:hover {
            color: white;
            text-decoration: underline;
        }

        /* Responsive Design */
        @media (max-width: 992px) {
            .header-container {
                padding: 0 20px;
            }
            
            .search-form {
                padding: 0 20px;
            }
            
            .main-container {
                margin: 0 20px;
            }
        }

        @media (max-width: 768px) {
            .header-container {
                padding: 0 15px;
            }
            
            .header-left {
                gap: 15px;
            }

            .header-brand {
                font-size: 1.2rem;
            }
            
            .header-buttons {
                display: none;
                position: absolute;
                top: 60px;
                left: 0;
                right: 0;
                background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
                flex-direction: column;
                padding: 15px;
                box-shadow: 0 4px 20px rgba(0,0,0,0.15);
                z-index: 1000;
            }
            
            .header-buttons.active {
                display: flex;
            }
            
            .mobile-toggle {
                display: block;
            }
            
            .btn-header {
                width: 100%;
                justify-content: center;
                margin: 5px 0;
            }

            .header-right {
                flex-direction: column;
                gap: 10px;
            }
            
            .search-form {
                padding: 0 15px;
                flex-direction: column;
            }

            .search-form input,
            .search-form select,
            .search-form button {
                width: 100%;
            }
            
            .main-container {
                margin: 0 15px;
                padding: 20px;
            }

            .page-title {
                font-size: 1.4rem;
            }

            .stats-grid {
                grid-template-columns: 1fr;
            }

            .table {
                font-size: 0.8rem;
            }

            .user-info {
                font-size: 0.9rem;
            }

            .export-section {
                flex-direction: column;
            }

            .btn-export {
                width: 100%;
                justify-content: center;
            }

            .pagination-section {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <!-- Header - Improved -->
    <header class="header-custom">
        <div class="header-container">
            <div class="header-left">
                <a href="index.php" class="header-brand">
                    <i class="fas fa-boxes"></i>
                    Inventaris System
                </a>
            </div>
            <div class="header-buttons" id="headerButtons">
                <a href="index.php" class="btn-header">
                    <i class="fas fa-home"></i> Dashboard
                </a>
                <a href="pages/barang-form.php" class="btn-header">
                    <i class="fas fa-plus-circle"></i> Tambah Barang
                </a>
                <a href="pages/kategori-list.php" class="btn-header">
                    <i class="fas fa-tags"></i> Kelola
                </a>
            </div>
            <div class="header-right">
                <div class="user-info">
                    <i class="fas fa-user-circle"></i>
                    <span><?= htmlspecialchars($_SESSION['username']); ?></span>
                </div>
                <button class="btn-header btn-logout" id="logoutBtn" title="Logout">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </button>
            </div>
            <button class="mobile-toggle" id="mobileToggle">
                <i class="fas fa-bars"></i>
            </button>
        </div>
    </header>

    <!-- Search Bar Section - Improved -->
    <div class="search-section">
        <div class="search-form">
            <form action="index.php" method="GET" style="display: flex; gap: 15px; align-items: center; flex-wrap: wrap; width: 100%;">
                <input type="text" name="search" placeholder="Cari nama barang..." value="<?= htmlspecialchars($search); ?>" style="flex: 1; min-width: 250px;">
                <select name="filter_kategori" style="min-width: 200px;">
                    <option value="">Semua Kategori</option>
                    <?php 
                    $kategori_result->data_seek(0);
                    while($row = $kategori_result->fetch_assoc()): 
                    ?>
                        <option value="<?= $row['id_kategori']; ?>" <?= ($filter_kategori == $row['id_kategori']) ? 'selected' : ''; ?>>
                            <?= htmlspecialchars($row['nama_kategori']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
                <button type="submit">
                    <i class="fas fa-search"></i> Cari
                </button>
            </form>
        </div>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <div class="main-container">
            <!-- Page Title -->
            <h1 class="page-title">
                <i class="fas fa-table"></i>
                Data Inventaris Barang
            </h1>

            <!-- Tampilkan Pesan -->
            <?= $message; ?>

            <!-- Export Buttons -->
            <div class="export-section">
                <a href="actions/export-excel.php?search=<?= urlencode($search); ?>&filter_kategori=<?= urlencode($filter_kategori); ?>" class="btn-export" title="Export ke Excel">
                    <i class="fas fa-file-excel"></i> Export Excel
                </a>
                <a href="actions/export-pdf-simple.php?search=<?= urlencode($search); ?>&filter_kategori=<?= urlencode($filter_kategori); ?>" target="_blank" class="btn-export btn-export-pdf">
                    <i class="fas fa-file-pdf"></i> Export PDF
                </a>
            </div>

            <!-- Tabel Data Barang -->
            <div class="table-container">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th style="width: 60px;">No</th>
                                <th style="width: 80px;"><i class="fas fa-image"></i> Foto</th>
                                <th><i class="fas fa-box"></i> Nama Barang</th>
                                <th><i class="fas fa-tag"></i> Kategori</th>
                                <th><i class="fas fa-layer-group"></i> Stok</th>
                                <th><i class="fas fa-dollar-sign"></i> Harga</th>
                                <th><i class="fas fa-calendar"></i> Tanggal Masuk</th>
                                <th style="width: 120px;"><i class="fas fa-cog"></i> Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($result->num_rows > 0): ?>
                                <?php 
                                $nomor = $offset + 1;
                                while($row = $result->fetch_assoc()): 
                                ?>
                                    <tr>
                                        <td><strong><?= $nomor++; ?></strong></td>
                                        <td>
                                            <?php if ($row['foto'] && file_exists('assets/uploads/' . $row['foto'])): ?>
                                                <img src="assets/uploads/<?= $row['foto']; ?>" width="50" class="img-thumbnail" alt="<?= htmlspecialchars($row['nama_barang']); ?>">
                                            <?php else: ?>
                                                <div class="bg-light p-1 rounded text-center" style="width: 50px; height: 50px; display: flex; align-items: center; justify-content: center;">
                                                    <i class="fas fa-image text-muted"></i>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <td><strong><?= htmlspecialchars($row['nama_barang']); ?></strong></td>
                                        <td>
                                            <span class="badge bg-info text-dark" style="font-size: 0.75rem;">
                                                <?= htmlspecialchars($row['nama_kategori']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="badge-stock <?= $row['stok'] < 10 ? 'bg-danger' : ($row['stok'] < 50 ? 'bg-warning text-dark' : 'bg-success'); ?>">
                                                <?= $row['stok']; ?> unit
                                            </span>
                                        </td>
                                        <td><strong>Rp <?= number_format($row['harga'], 0, ',', '.'); ?></strong></td>
                                        <td><?= date('d/m/Y', strtotime($row['tanggal_masuk'])); ?></td>
                                        <td class="action-buttons">
                                            <a href="pages/barang-form.php?id=<?= $row['id_barang']; ?>" class="btn btn-sm btn-warning" title="Edit">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <button class="btn btn-sm btn-danger" onclick="confirmDelete(<?= $row['id_barang']; ?>, '<?= htmlspecialchars($row['nama_barang']); ?>')" title="Hapus">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="8">
                                        <div class="no-data-message">
                                            <i class="fas fa-inbox"></i>
                                            <h5>Tidak ada data barang</h5>
                                            <p class="text-muted mb-0">Silakan tambah barang baru atau ubah filter pencarian</p>
                                        </div>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Pagination -->
            <?php if ($total_pages > 1): ?>
                <div class="pagination-section">
                    <div class="page-info">
                        Halaman <?= $page; ?> dari <?= $total_pages; ?> (Total: <?= $total_items; ?> barang)
                    </div>
                    <ul class="pagination">
                        <!-- Previous Button -->
                        <li>
                            <?php if ($page > 1): ?>
                                <a href="index.php?page=<?= $page - 1; ?>&search=<?= urlencode($search); ?>&filter_kategori=<?= urlencode($filter_kategori); ?>">
                                    <i class="fas fa-chevron-left"></i>
                                </a>
                            <?php else: ?>
                                <span class="disabled">
                                    <i class="fas fa-chevron-left"></i>
                                </span>
                            <?php endif; ?>
                        </li>

                        <!-- Page Numbers -->
                        <?php
                        $range = 2;
                        $start = max(1, $page - $range);
                        $end = min($total_pages, $page + $range);

                        if ($start > 1):
                        ?>
                            <li>
                                <a href="index.php?page=1&search=<?= urlencode($search); ?>&filter_kategori=<?= urlencode($filter_kategori); ?>">1</a>
                            </li>
                            <?php if ($start > 2): ?>
                                <li><span style="border: none;">...</span></li>
                            <?php endif; ?>
                        <?php endif; ?>

                        <?php for ($i = $start; $i <= $end; $i++): ?>
                            <li>
                                <?php if ($i == $page): ?>
                                    <span class="active"><?= $i; ?></span>
                                <?php else: ?>
                                    <a href="index.php?page=<?= $i; ?>&search=<?= urlencode($search); ?>&filter_kategori=<?= urlencode($filter_kategori); ?>"><?= $i; ?></a>
                                <?php endif; ?>
                            </li>
                        <?php endfor; ?>

                        <?php if ($end < $total_pages): ?>
                            <?php if ($end < $total_pages - 1): ?>
                                <li><span style="border: none;">...</span></li>
                            <?php endif; ?>
                            <li>
                                <a href="index.php?page=<?= $total_pages; ?>&search=<?= urlencode($search); ?>&filter_kategori=<?= urlencode($filter_kategori); ?>"><?= $total_pages; ?></a>
                            </li>
                        <?php endif; ?>

                        <!-- Next Button -->
                        <li>
                            <?php if ($page < $total_pages): ?>
                                <a href="index.php?page=<?= $page + 1; ?>&search=<?= urlencode($search); ?>&filter_kategori=<?= urlencode($filter_kategori); ?>">
                                    <i class="fas fa-chevron-right"></i>
                                </a>
                            <?php else: ?>
                                <span class="disabled">
                                    <i class="fas fa-chevron-right"></i>
                                </span>
                            <?php endif; ?>
                        </li>
                    </ul>
                </div>
            <?php endif; ?>

            <!-- Stats Section - Moved to Bottom -->
            <div class="stats-section">
                <div class="stats-title">
                    <i class="fas fa-chart-line"></i>
                    Ringkasan Inventaris
                </div>
                <div class="stats-grid">
                    <div class="stat-item">
                        <i class="fas fa-box stat-icon"></i>
                        <div class="stat-label">Total Jenis Barang</div>
                        <div class="stat-value"><?= $total_barang; ?></div>
                    </div>
                    <div class="stat-item">
                        <i class="fas fa-cubes stat-icon"></i>
                        <div class="stat-label">Total Stok</div>
                        <div class="stat-value"><?= number_format($total_stok); ?></div>
                    </div>
                    <div class="stat-item">
                        <i class="fas fa-money-bill-wave stat-icon"></i>
                        <div class="stat-label">Total Nilai Inventaris</div>
                        <div class="stat-value" style="font-size: 1.5rem;">Rp <?= number_format($total_nilai, 0, ',', '.'); ?></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <p>
                &copy; <?= date('Y'); ?> <strong>Sistem Manajemen Inventaris</strong> | 
                Dibuat dengan <i class="fas fa-heart" style="color: #ef4444;"></i> menggunakan PHP & Bootstrap
            </p>
        </div>
    </footer>

    <script src="assets/js/jquery.min.js"></script>
    <script src="assets/js/bootstrap.bundle.min.js"></script>
    <script>
        // Mobile Toggle Functionality
        document.getElementById('mobileToggle').addEventListener('click', function() {
            document.getElementById('headerButtons').classList.toggle('active');
        });

        // LOGOUT WITH SWEETALERT2
        document.getElementById('logoutBtn').addEventListener('click', function(e) {
            e.preventDefault();
            
            Swal.fire({
                title: 'Keluar dari Sistem?',
                text: 'Apakah Anda yakin ingin keluar dari sistem inventaris ini?',
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#ef4444',
                cancelButtonColor: '#6c757d',
                confirmButtonText: '<i class="fas fa-check"></i> Ya, Keluar',
                cancelButtonText: '<i class="fas fa-times"></i> Batal',
                buttonsStyling: false,
                customClass: {
                    confirmButton: 'swal-btn-confirm',
                    cancelButton: 'swal-btn-cancel'
                },
                didOpen: function(modal) {
                    const style = document.createElement('style');
                    style.innerHTML = `
                        .swal-btn-confirm {
                            background: #ef4444 !important;
                            color: white !important;
                            border: none !important;
                            padding: 10px 20px !important;
                            border-radius: 6px !important;
                            font-weight: 600 !important;
                            cursor: pointer !important;
                            transition: all 0.3s ease !important;
                            margin: 0 5px !important;
                        }
                        
                        .swal-btn-confirm:hover {
                            background: #dc2626 !important;
                            transform: translateY(-2px) !important;
                            box-shadow: 0 5px 15px rgba(239, 68, 68, 0.4) !important;
                        }
                        
                        .swal-btn-cancel {
                            background: #6c757d !important;
                            color: white !important;
                            border: none !important;
                            padding: 10px 20px !important;
                            border-radius: 6px !important;
                            font-weight: 600 !important;
                            cursor: pointer !important;
                            transition: all 0.3s ease !important;
                            margin: 0 5px !important;
                        }
                        
                        .swal-btn-cancel:hover {
                            background: #5a6268 !important;
                            transform: translateY(-2px) !important;
                            box-shadow: 0 5px 15px rgba(108, 117, 125, 0.4) !important;
                        }
                    `;
                    document.head.appendChild(style);
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = 'users/logout.php';
                }
            });
        });

        // Animasi smooth untuk alert
        document.addEventListener('DOMContentLoaded', function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                setTimeout(() => {
                    alert.style.transition = 'all 0.3s ease';
                    alert.style.opacity = '0';
                    alert.style.transform = 'translateY(-20px)';
                    setTimeout(() => alert.remove(), 300);
                }, 5000);
            });
        });

        // Animasi saat hover pada row tabel
        document.querySelectorAll('.table tbody tr').forEach(row => {
            row.addEventListener('mouseenter', function() {
                this.style.boxShadow = '0 5px 15px rgba(0,0,0,0.08)';
            });
            row.addEventListener('mouseleave', function() {
                this.style.boxShadow = 'none';
            });
        });

        // FUNGSI KONFIRMASI HAPUS DENGAN SWEETALERT2
        function confirmDelete(id, name) {
            Swal.fire({
                title: 'Apakah Anda yakin?',
                html: "Anda akan menghapus barang <strong>" + name + "</strong>.<br><small class='text-danger'>Tindakan ini tidak dapat dibatalkan.</small>",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Hapus',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = 'actions/barang-proses.php?delete=' + id;
                }
            });
        }
    </script>
</body>
</html>