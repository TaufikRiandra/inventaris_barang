<?php
session_start();
require_once '../config/database.php';

// Jika user sudah login, redirect ke dashboard
if (isset($_SESSION['id_user']) && isset($_SESSION['username'])) {
    header('Location: ../index.php');
    exit();
}

$error = '';
$success = '';
$username_value = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $password_confirm = $_POST['password_confirm'] ?? '';

    $username_value = htmlspecialchars($username, ENT_QUOTES, 'UTF-8');

    // Validasi input
    if (empty($username) || empty($password) || empty($password_confirm)) {
        $error = 'Semua field wajib diisi!';
    } elseif (strlen($username) < 3) {
        $error = 'Username minimal 3 karakter!';
    } elseif (strlen($password) < 6) {
        $error = 'Password minimal 6 karakter!';
    } elseif ($password !== $password_confirm) {
        $error = 'Konfirmasi password tidak cocok!';
    } else {
        // Cek apakah username sudah terdaftar menggunakan prepared statement
        $stmt_check = $koneksi->prepare("SELECT id_user FROM users WHERE username = ?");
        $stmt_check->bind_param("s", $username);
        $stmt_check->execute();
        $result_check = $stmt_check->get_result();

        if ($result_check->num_rows > 0) {
            $error = 'Username sudah digunakan! Silakan gunakan username lain.';
            $stmt_check->close();
        } else {
            $stmt_check->close();

            // Hash password dengan PASSWORD_DEFAULT
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);

            // Insert user baru ke database menggunakan prepared statement
            $stmt_insert = $koneksi->prepare("INSERT INTO users (username, password) VALUES (?, ?)");
            $stmt_insert->bind_param("ss", $username, $hashed_password);

            if ($stmt_insert->execute()) {
                $stmt_insert->close();
                // Redirect ke login setelah berhasil daftar
                header('Location: login.php?registered=1');
                exit();
            } else {
                $error = 'Terjadi kesalahan saat mendaftar. Silakan coba lagi.';
                $stmt_insert->close();
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar - Sistem Manajemen Inventaris</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="../assets/css/bootstrap.min.css" rel="stylesheet">
    <style>
        :root {
            --primary-color: #4f46e5;
            --secondary-color: #7c3aed;
            --success-color: #10b981;
            --danger-color: #ef4444;
            --dark-color: #1f2937;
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
            align-items: center;
            justify-content: center;
        }

        .register-container {
            width: 100%;
            max-width: 500px;
            padding: 20px;
            animation: slideInUp 0.6s ease;
        }

        @keyframes slideInUp {
            from {
                opacity: 0;
                transform: translateY(50px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .register-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            padding: 40px;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        .register-header {
            text-align: center;
            margin-bottom: 35px;
        }

        .register-icon {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            border-radius: 50%;
            margin-bottom: 20px;
            box-shadow: 0 10px 25px rgba(79, 70, 229, 0.3);
        }

        .register-icon i {
            font-size: 2.5rem;
            color: white;
        }

        .register-title {
            color: var(--dark-color);
            font-weight: 700;
            font-size: 1.8rem;
            margin-bottom: 8px;
        }

        .register-subtitle {
            color: #9ca3af;
            font-size: 0.95rem;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-label {
            display: block;
            color: var(--dark-color);
            font-weight: 600;
            margin-bottom: 8px;
            font-size: 0.9rem;
        }

        .form-control {
            width: 100%;
            padding: 12px 16px;
            border: 2px solid #e5e7eb;
            border-radius: 10px;
            font-size: 0.95rem;
            transition: all 0.3s ease;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        .form-control:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.1);
            background-color: #f9fafb;
        }

        .form-control::placeholder {
            color: #d1d5db;
        }

        .input-group-icon {
            position: relative;
        }

        .input-icon {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            color: #9ca3af;
            font-size: 1rem;
        }

        .form-control-icon {
            padding-right: 40px;
        }

        .password-strength {
            margin-top: 8px;
            display: flex;
            gap: 4px;
            height: 4px;
        }

        .strength-bar {
            flex: 1;
            background: #e5e7eb;
            border-radius: 2px;
            transition: all 0.3s ease;
        }

        .strength-bar.weak {
            background: #ef4444;
        }

        .strength-bar.medium {
            background: #f59e0b;
        }

        .strength-bar.strong {
            background: #10b981;
        }

        .strength-text {
            font-size: 0.75rem;
            color: #6b7280;
            margin-top: 4px;
        }

        .alert {
            background-color: #fee2e2;
            border: 2px solid #fecaca;
            color: #991b1b;
            padding: 12px 16px;
            border-radius: 10px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 12px;
            animation: slideInDown 0.4s ease;
        }

        .alert.success {
            background-color: #dcfce7;
            border-color: #bbf7d0;
            color: #166534;
        }

        @keyframes slideInDown {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .alert i {
            font-size: 1.2rem;
            flex-shrink: 0;
        }

        .terms-checkbox {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            margin-bottom: 20px;
            font-size: 0.85rem;
            color: #6b7280;
        }

        .terms-checkbox input[type="checkbox"] {
            cursor: pointer;
            width: 16px;
            height: 16px;
            margin-top: 2px;
            flex-shrink: 0;
        }

        .terms-checkbox label {
            cursor: pointer;
            margin: 0;
            line-height: 1.4;
        }

        .terms-checkbox a {
            color: var(--primary-color);
            text-decoration: none;
            font-weight: 600;
        }

        .terms-checkbox a:hover {
            text-decoration: underline;
        }

        .btn-register {
            width: 100%;
            padding: 13px 16px;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            border: none;
            border-radius: 10px;
            font-weight: 600;
            font-size: 0.95rem;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(79, 70, 229, 0.3);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .btn-register:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(79, 70, 229, 0.4);
        }

        .btn-register:active {
            transform: translateY(0);
            box-shadow: 0 2px 10px rgba(79, 70, 229, 0.3);
        }

        .btn-register:disabled {
            opacity: 0.7;
            cursor: not-allowed;
        }

        .btn-register i {
            font-size: 1rem;
        }

        .divider {
            display: flex;
            align-items: center;
            margin: 25px 0;
            gap: 12px;
            color: #d1d5db;
        }

        .divider::before,
        .divider::after {
            content: '';
            flex: 1;
            height: 1px;
            background: #e5e7eb;
        }

        .divider span {
            font-size: 0.85rem;
            font-weight: 500;
        }

        .register-footer {
            text-align: center;
        }

        .footer-text {
            color: #6b7280;
            font-size: 0.9rem;
            margin-bottom: 8px;
        }

        .login-link {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: var(--primary-color);
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .login-link:hover {
            color: var(--secondary-color);
            gap: 12px;
        }

        .login-link i {
            font-size: 0.9rem;
        }

        /* Responsive Design */
        @media (max-width: 480px) {
            .register-card {
                padding: 30px 20px;
            }

            .register-title {
                font-size: 1.5rem;
            }

            .register-icon {
                width: 70px;
                height: 70px;
            }

            .register-icon i {
                font-size: 2rem;
            }
        }
    </style>
</head>
<body>
    <div class="register-container">
        <div class="register-card">
            <!-- Header -->
            <div class="register-header">
                <div class="register-icon">
                    <i class="fas fa-user-plus"></i>
                </div>
                <h1 class="register-title">Daftar Akun</h1>
                <p class="register-subtitle">Buat akun baru untuk mengakses sistem</p>
            </div>

            <!-- Error Message -->
            <?php if ($error): ?>
                <div class="alert">
                    <i class="fas fa-exclamation-circle"></i>
                    <span><?= htmlspecialchars($error); ?></span>
                </div>
            <?php endif; ?>

            <!-- Register Form -->
            <form method="POST" id="registerForm">
                <!-- Username Field -->
                <div class="form-group">
                    <label for="username" class="form-label">
                        <i class="fas fa-user" style="color: var(--primary-color); margin-right: 8px;"></i>
                        Username
                    </label>
                    <div class="input-group-icon">
                        <input type="text" id="username" name="username" class="form-control form-control-icon" 
                               placeholder="Pilih username (min. 3 karakter)" required value="<?= $username_value; ?>">
                        <i class="fas fa-user-circle input-icon"></i>
                    </div>
                    <small style="color: #6b7280; margin-top: 4px; display: block;">
                        Username hanya dapat berisi huruf, angka, dan underscore
                    </small>
                </div>

                <!-- Password Field -->
                <div class="form-group">
                    <label for="password" class="form-label">
                        <i class="fas fa-key" style="color: var(--primary-color); margin-right: 8px;"></i>
                        Password
                    </label>
                    <div class="input-group-icon">
                        <input type="password" id="password" name="password" class="form-control form-control-icon" 
                               placeholder="Buat password yang kuat (min. 6 karakter)" required>
                        <i class="fas fa-lock input-icon"></i>
                    </div>
                    <div class="password-strength">
                        <div class="strength-bar"></div>
                        <div class="strength-bar"></div>
                        <div class="strength-bar"></div>
                    </div>
                    <div class="strength-text">Kekuatan password: <span id="strengthText">Lemah</span></div>
                </div>

                <!-- Confirm Password Field -->
                <div class="form-group">
                    <label for="password_confirm" class="form-label">
                        <i class="fas fa-lock" style="color: var(--primary-color); margin-right: 8px;"></i>
                        Konfirmasi Password
                    </label>
                    <div class="input-group-icon">
                        <input type="password" id="password_confirm" name="password_confirm" class="form-control form-control-icon" 
                               placeholder="Ulangi password Anda" required>
                        <i class="fas fa-lock input-icon"></i>
                    </div>
                    <small id="passwordMatch" style="color: #6b7280; margin-top: 4px; display: block;"></small>
                </div>

                <!-- Terms Checkbox -->
                <div class="terms-checkbox">
                    <input type="checkbox" id="terms" name="terms" required>
                    <label for="terms">
                        Saya setuju dengan <a href="#" onclick="return false;">Syarat & Ketentuan</a> dan 
                        <a href="#" onclick="return false;">Kebijakan Privasi</a>
                    </label>
                </div>

                <!-- Register Button -->
                <button type="submit" class="btn-register">
                    <i class="fas fa-user-check"></i>
                    Daftar Sekarang
                </button>
            </form>

            <!-- Divider -->
            <div class="divider">
                <span>SUDAH PUNYA AKUN?</span>
            </div>

            <!-- Login Link -->
            <div class="register-footer">
                <p class="footer-text">Sudah memiliki akun?</p>
                <a href="login.php" class="login-link">
                    <i class="fas fa-sign-in-alt"></i>
                    Login Sekarang
                </a>
            </div>
        </div>
    </div>

    <script src="../assets/js/bootstrap.bundle.min.js"></script>
    <script>
        // Password Strength Indicator
        const passwordInput = document.getElementById('password');
        const strengthBars = document.querySelectorAll('.strength-bar');
        const strengthText = document.getElementById('strengthText');

        function checkPasswordStrength(password) {
            let strength = 0;
            
            if (password.length >= 6) strength++;
            if (password.length >= 10) strength++;
            if (/[a-z]/.test(password) && /[A-Z]/.test(password)) strength++;
            if (/\d/.test(password)) strength++;
            if (/[^a-zA-Z\d]/.test(password)) strength++;

            return Math.min(strength, 3);
        }

        passwordInput.addEventListener('input', function() {
            const strength = checkPasswordStrength(this.value);
            const labels = ['Lemah', 'Sedang', 'Kuat'];
            const colors = ['weak', 'medium', 'strong'];

            // Update strength bars
            strengthBars.forEach((bar, index) => {
                if (index < strength) {
                    bar.className = `strength-bar ${colors[strength - 1]}`;
                } else {
                    bar.className = 'strength-bar';
                }
            });

            strengthText.textContent = labels[strength - 1] || 'Lemah';
            strengthText.style.color = strength === 3 ? '#10b981' : (strength === 2 ? '#f59e0b' : '#ef4444');
        });

        // Password Confirmation Check
        const passwordConfirmInput = document.getElementById('password_confirm');
        const passwordMatchText = document.getElementById('passwordMatch');

        function checkPasswordMatch() {
            if (passwordConfirmInput.value === '') {
                passwordMatchText.textContent = '';
                passwordConfirmInput.style.borderColor = '#e5e7eb';
            } else if (passwordInput.value === passwordConfirmInput.value) {
                passwordMatchText.innerHTML = '<i class="fas fa-check-circle" style="color: #10b981;"></i> Password cocok';
                passwordMatchText.style.color = '#10b981';
                passwordConfirmInput.style.borderColor = '#10b981';
            } else {
                passwordMatchText.innerHTML = '<i class="fas fa-times-circle" style="color: #ef4444;"></i> Password tidak cocok';
                passwordMatchText.style.color = '#ef4444';
                passwordConfirmInput.style.borderColor = '#ef4444';
            }
        }

        passwordInput.addEventListener('input', checkPasswordMatch);
        passwordConfirmInput.addEventListener('input', checkPasswordMatch);

        // Form Submission
        document.getElementById('registerForm').addEventListener('submit', function(e) {
            const password = passwordInput.value;
            const passwordConfirm = passwordConfirmInput.value;
            const terms = document.getElementById('terms').checked;

            if (password !== passwordConfirm) {
                e.preventDefault();
                alert('Password tidak cocok!');
                return;
            }

            if (!terms) {
                e.preventDefault();
                alert('Anda harus menyetujui Syarat & Ketentuan');
                return;
            }

            const btn = document.querySelector('.btn-register');
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Mendaftar...';
        });

        // Clear button loading state if form submission fails
        window.addEventListener('pageshow', function() {
            const btn = document.querySelector('.btn-register');
            btn.disabled = false;
            btn.innerHTML = '<i class="fas fa-user-check"></i> Daftar Sekarang';
        });
    </script>
</body>
</html>