<?php
session_start();
require_once '../config/database.php';

// Cek apakah user sudah login
if (!isset($_SESSION['id_user']) || !isset($_SESSION['username'])) {
    header('Location: ../users/login.php');
    exit();
}

// Ambil data barang untuk edit
 $barang = null;
 $is_edit = false;
if (isset($_GET['id'])) {
    $is_edit = true;
    $id = (int)$_GET['id'];
    $result = $koneksi->query("SELECT * FROM barang WHERE id_barang = $id");
    if ($result->num_rows > 0) {
        $barang = $result->fetch_assoc();
    } else {
        // Redirect jika ID tidak ditemukan
        header('Location: ../index.php?status=error&message=Data barang tidak ditemukan.');
        exit();
    }
}

// Ambil data kategori untuk dropdown
 $kategori_result = $koneksi->query("SELECT * FROM kategori ORDER BY nama_kategori");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $is_edit ? 'Edit Barang' : 'Tambah Barang'; ?></title>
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

        /* Main Content - Centered Form */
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
            max-width: 800px;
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

        /* Form Styles - Enhanced */
        .form-container {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            border: 1px solid #e5e7eb;
        }

        .form-header {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            padding: 15px 20px;
            font-weight: 600;
            font-size: 1.1rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .form-body {
            padding: 30px;
        }

        .form-label {
            font-weight: 600;
            color: var(--dark-color);
            margin-bottom: 8px;
            font-size: 0.9rem;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .form-label i {
            color: var(--primary-color);
            font-size: 0.85rem;
        }

        .form-control, .form-select {
            border: 2px solid #e5e7eb;
            border-radius: 10px;
            padding: 12px 15px;
            font-size: 0.95rem;
            transition: all 0.3s ease;
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
        }

        .form-control:focus, .form-select:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.1);
        }

        .form-group {
            margin-bottom: 20px;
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
            margin-bottom: 20px;
            text-decoration: none;
        }

        .btn-back:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(107, 114, 128, 0.4);
            color: white;
            text-decoration: none;
        }

        .btn-submit {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            border: none;
            border-radius: 10px;
            padding: 12px 25px;
            font-weight: 600;
            transition: all 0.3s ease;
            box-shadow: 0 4px 10px rgba(79, 70, 229, 0.3);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            width: 100%;
        }

        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(79, 70, 229, 0.4);
        }

        .image-preview {
            margin-top: 10px;
            border-radius: 10px;
            overflow: hidden;
            border: 2px solid #e5e7eb;
            max-width: 200px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.1);
        }

        .image-preview img {
            width: 100%;
            height: auto;
            display: block;
            transition: transform 0.3s ease;
        }

        .image-preview img:hover {
            transform: scale(1.05);
        }

        .current-image {
            margin-top: 10px;
            border-radius: 10px;
            overflow: hidden;
            border: 2px solid #e5e7eb;
            max-width: 200px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.1);
        }

        .current-image img {
            width: 100%;
            height: auto;
            display: block;
            transition: transform 0.3s ease;
        }

        .current-image img:hover {
            transform: scale(1.05);
        }

        .form-text {
            font-size: 0.85rem;
            color: #6b7280;
            margin-top: 5px;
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
            
            .form-body {
                padding: 20px;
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

    <!-- Main Content - Centered Form -->
    <div class="main-content">
        <div class="main-container">
            <!-- Page Title -->
            <h1 class="page-title">
                <i class="fas fa-<?= $is_edit ? 'edit' : 'plus-circle'; ?>"></i>
                <?= $is_edit ? 'Edit Barang' : 'Tambah Barang Baru'; ?>
            </h1>
            
            <!-- Back Button -->
            <a href="../index.php" class="btn-back">
                <i class="fas fa-arrow-left"></i> Kembali ke Daftar Barang
            </a>

            <!-- Form Container - Enhanced -->
            <div class="form-container">
                <div class="form-header">
                    <i class="fas fa-<?= $is_edit ? 'edit' : 'plus'; ?>"></i>
                    <?= $is_edit ? 'Edit Informasi Barang' : 'Tambah Barang Baru'; ?>
                </div>
                <div class="form-body">
                    <form action="../actions/barang-proses.php" method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="id_barang" value="<?= $barang['id_barang'] ?? ''; ?>">
                        
                        <div class="form-group">
                            <label for="nama_barang" class="form-label">
                                <i class="fas fa-box"></i> Nama Barang
                            </label>
                            <input type="text" class="form-control" id="nama_barang" name="nama_barang" required value="<?= htmlspecialchars($barang['nama_barang'] ?? ''); ?>">
                        </div>

                        <div class="form-group">
                            <label for="id_kategori" class="form-label">
                                <i class="fas fa-tags"></i> Kategori
                            </label>
                            <select class="form-select" id="id_kategori" name="id_kategori" required>
                                <option value="">-- Pilih Kategori --</option>
                                <?php 
                                $kategori_result->data_seek(0);
                                while($row = $kategori_result->fetch_assoc()): 
                                ?>
                                    <option value="<?= $row['id_kategori']; ?>" <?= (isset($barang['id_kategori']) && $barang['id_kategori'] == $row['id_kategori']) ? 'selected' : ''; ?>>
                                        <?= htmlspecialchars($row['nama_kategori']); ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="stok" class="form-label">
                                        <i class="fas fa-layer-group"></i> Stok
                                    </label>
                                    <input type="number" class="form-control" id="stok" name="stok" min="0" required value="<?= $barang['stok'] ?? ''; ?>">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="harga" class="form-label">
                                        <i class="fas fa-dollar-sign"></i> Harga (Rp)
                                    </label>
                                    <input type="number" class="form-control" id="harga" name="harga" min="0" step="0.01" required value="<?= $barang['harga'] ?? ''; ?>">
                                </div>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="tanggal_masuk" class="form-label">
                                <i class="fas fa-calendar"></i> Tanggal Masuk
                            </label>
                            <input type="date" class="form-control" id="tanggal_masuk" name="tanggal_masuk" required value="<?= $barang['tanggal_masuk'] ?? date('Y-m-d'); ?>">
                        </div>

                        <div class="form-group">
                            <label for="foto" class="form-label">
                                <i class="fas fa-image"></i> Foto Barang
                            </label>
                            <input type="file" class="form-control" id="foto" name="foto" accept="image/*">
                            <div class="form-text">Format yang didukung: JPG, PNG, GIF. Maksimal ukuran: 2MB</div>
                            
                            <div id="imagePreview" class="image-preview" style="display: none;">
                                <img id="previewImg" src="" alt="Preview">
                            </div>
                            
                            <?php if ($is_edit && $barang['foto']): ?>
                                <div class="current-image mt-3">
                                    <img src="../assets/uploads/<?= $barang['foto']; ?>" alt="Current Image">
                                </div>
                                <div class="form-text mt-1">Foto saat ini: <?= $barang['foto']; ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="form-group mt-4">
                            <button type="submit" class="btn-submit">
                                <i class="fas fa-save"></i> <?= $is_edit ? 'Update Barang' : 'Simpan Barang'; ?>
                            </button>
                        </div>
                    </form>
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

        // Image Preview Functionality
        document.getElementById('foto').addEventListener('change', function(e) {
            const file = e.target.files[0];
            const preview = document.getElementById('imagePreview');
            const previewImg = document.getElementById('previewImg');
            
            if (file) {
                const reader = new FileReader();
                
                reader.onload = function(e) {
                    previewImg.src = e.target.result;
                    preview.style.display = 'block';
                }
                
                reader.readAsDataURL(file);
            } else {
                preview.style.display = 'none';
            }
        });

        // Form Validation
        document.querySelector('form').addEventListener('submit', function(e) {
            const namaBarang = document.getElementById('nama_barang').value.trim();
            const kategori = document.getElementById('id_kategori').value;
            const stok = document.getElementById('stok').value;
            const harga = document.getElementById('harga').value;
            const tanggal = document.getElementById('tanggal_masuk').value;
            
            if (!namaBarang) {
                e.preventDefault();
                alert('Nama barang harus diisi!');
                document.getElementById('nama_barang').focus();
                return;
            }
            
            if (!kategori) {
                e.preventDefault();
                alert('Kategori harus dipilih!');
                document.getElementById('id_kategori').focus();
                return;
            }
            
            if (stok < 0) {
                e.preventDefault();
                alert('Stok tidak boleh negatif!');
                document.getElementById('stok').focus();
                return;
            }
            
            if (harga < 0) {
                e.preventDefault();
                alert('Harga tidak boleh negatif!');
                document.getElementById('harga').focus();
                return;
            }
            
            if (!tanggal) {
                e.preventDefault();
                alert('Tanggal masuk harus diisi!');
                document.getElementById('tanggal_masuk').focus();
                return;
            }
        });
    </script>
</body>
</html>