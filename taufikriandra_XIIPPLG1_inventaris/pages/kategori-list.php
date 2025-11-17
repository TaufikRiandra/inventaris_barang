<?php
session_start();
require_once '../config/database.php';

// Cek apakah user sudah login
if (!isset($_SESSION['id_user']) || !isset($_SESSION['username'])) {
    header('Location: ../users/login.php');
    exit();
}

 // PERUBAHAN DI SINI: Urutkan berdasarkan ID (yang pertama kali ditambahkan)
 $result = $koneksi->query("SELECT * FROM kategori ORDER BY id_kategori ASC");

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
    <title>Kelola Kategori</title>
    <link href="../assets/css/bootstrap.min.css" rel="stylesheet">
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

        /* Header Styles - Consistent with Main Page */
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

        /* Main Content */
        .main-content {
            flex: 1;
            padding: 30px 0;
            display: flex;
            justify-content: center;
            align-items: flex-start;
        }

        .main-container {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            padding: 30px;
            animation: fadeInUp 0.6s ease;
            width: 100%;
            max-width: 900px;
            margin: 0 auto;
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

        /* Button Styles */
        .btn-action-group {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }

        .btn-add {
            background: linear-gradient(135deg, var(--success-color), #059669);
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

        .btn-add:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(16, 185, 129, 0.4);
            color: white;
            text-decoration: none;
        }

        .btn-back {
            background: linear-gradient(135deg, #6b7280, #4b5563);
            color: white;
            border: none;
            border-radius: 10px;
            padding: 10px 20px;
            font-weight: 600;
            transition: all 0.3s ease;
            box-shadow: 0 4px 10px rgba(107, 114, 128, 0.3);
            display: inline-flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
        }

        .btn-back:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(107, 114, 128, 0.4);
            color: white;
            text-decoration: none;
        }

        /* Table Styles */
        .table-container {
            background: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 3px 10px rgba(0,0,0,0.06);
            margin-bottom: 20px;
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
            
            .main-container {
                margin: 0 20px;
                max-width: calc(100% - 40px);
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
            
            .main-container {
                margin: 0 15px;
                padding: 20px;
                max-width: calc(100% - 30px);
            }

            .page-title {
                font-size: 1.4rem;
            }
            
            .table {
                font-size: 0.8rem;
            }
        }
    </style>
</head>
<body>
    <!-- Header - Consistent with Main Page + Logout -->
    <header class="header-custom">
        <div class="header-container">
            <div class="header-left">
                <a href="../index.php" class="header-brand">
                    <i class="fas fa-boxes"></i>
                    Inventaris System
                </a>
            </div>
            <div class="header-buttons" id="headerButtons">
                <a href="../index.php" class="btn-header">
                    <i class="fas fa-home"></i> Dashboard
                </a>
                <a href="barang-form.php" class="btn-header">
                    <i class="fas fa-plus-circle"></i> Tambah Barang
                </a>
                <a href="kategori-list.php" class="btn-header">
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

    <!-- Main Content -->
    <div class="main-content">
        <div class="main-container">
            <!-- Page Title -->
            <h1 class="page-title">
                <i class="fas fa-tags"></i>
                Kelola Kategori
            </h1>
            
            <!-- Tampilkan Pesan -->
            <?= $message; ?>

            <!-- Action Buttons -->
            <div class="btn-action-group">
                <a href="kategori-form.php" class="btn-add">
                    <i class="fas fa-plus-circle"></i> Tambah Kategori
                </a>
                <a href="../index.php" class="btn-back">
                    <i class="fas fa-arrow-left"></i> Kembali ke Beranda
                </a>
            </div>

            <!-- Table Container -->
            <div class="table-container">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th style="width: 60px;">No</th>
                                <th><i class="fas fa-tag"></i> Nama Kategori</th>
                                <th style="width: 120px;"><i class="fas fa-cog"></i> Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($result->num_rows > 0): ?>
                                <?php 
                                $result->data_seek(0);
                                $nomor = 1;
                                while($row = $result->fetch_assoc()): 
                                ?>
                                    <tr>
                                        <td><strong><?= $nomor++; ?></strong></td>
                                        <td><strong><?= htmlspecialchars($row['nama_kategori']); ?></strong></td>
                                        <td class="action-buttons">
                                            <a href="kategori-form.php?id=<?= $row['id_kategori']; ?>" class="btn btn-sm btn-warning" title="Edit">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <!-- PERUBAHAN: Icon hapus dikembalikan ke versi sebelumnya -->
                                            <button class="btn btn-sm btn-danger" onclick="confirmDelete(<?= $row['id_kategori']; ?>, '<?= htmlspecialchars($row['nama_kategori']); ?>')" title="Hapus">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="3">
                                        <div class="no-data-message">
                                            <i class="fas fa-inbox"></i>
                                            <h5>Tidak ada data kategori</h5>
                                            <p class="text-muted mb-0">Silakan tambah kategori baru</p>
                                        </div>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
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

    <script src="../assets/js/bootstrap.bundle.min.js"></script>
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
                    // Tambahkan style untuk tombol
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
                    // Arahkan ke logout page
                    window.location.href = '../users/logout.php';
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
                html: "Anda akan menghapus kategori <strong>" + name + "</strong>.<br><small class='text-danger'>Semua barang dengan kategori ini juga akan dihapus.</small>",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Hapus',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    // Jika dikonfirmasi, arahkan ke URL hapus
                    window.location.href = '../actions/kategori-proses.php?delete=' + id;
                }
            });
        }
    </script>
</body>
</html>