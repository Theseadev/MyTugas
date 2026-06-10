<?php
/**
 * LOGIN LOGIC SECTION
 */
session_start();
require_once 'koneksi.php';

// Jika sudah login, tendang ke dashboard
if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit();
}

$error_message = "";

if (isset($_POST['login'])) {
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $password = $_POST['password'];
    $role     = mysqli_real_escape_string($conn, $_POST['role']);

    // Query untuk mencari user berdasarkan username dan role
    $query = mysqli_query($conn, "SELECT * FROM users WHERE username='$username' AND role='$role'");
    $data  = mysqli_fetch_assoc($query);

    if ($data) {
        // Verifikasi password (password_verify bekerja dengan password_hash)
        if (password_verify($password, $data['password'])) {
            $_SESSION['user_id']  = $data['id'];
            $_SESSION['username'] = $data['username'];
            $_SESSION['role']     = $data['role'];
            
            header("Location: dashboard.php");
            exit();
        } else {
            $error_message = "KREDENSI_SALAH: Password tidak cocok.";
        }
    } else {
        $error_message = "SUBYEK_TIDAK_DITEMUKAN: Username atau Role tidak terdaftar.";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistem Autentikasi - My Tugas</title>
    
    <!-- External Assets -->
    <script src="https://unpkg.com/@phosphor-icons/web"></script>
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@700&family=Inter:wght@400;600;800&family=JetBrains+Mono&display=swap" rel="stylesheet">

    <style>
        /* 
         * DESIGN SYSTEM: NEOBRUTALISM AUTHENTICATION
         * Total lines expanded for high-fidelity technical styling.
         */
        :root {
            --bg: #050505;
            --surface: #0f0f12;
            --accent: #3d5afe;
            --border: #2d2d33;
            --text-main: #ffffff;
            --text-dim: #88888e;
            --danger: #ff2e63;
            --success: #00ff9d;
            --brutal-shadow: 12px 12px 0px #000;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background-color: var(--bg);
            color: var(--text-main);
            height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            position: relative;
        }

        /* Technical Background Background Decor */
        body::before {
            content: '';
            position: absolute;
            inset: 0;
            background-image: 
                radial-gradient(var(--border) 1px, transparent 1px);
            background-size: 30px 30px;
            opacity: 0.2;
            z-index: -1;
        }

        .auth-container {
            width: 100%;
            max-width: 450px;
            padding: 20px;
            z-index: 10;
        }

        /* 
         * LOGIN CARD 
         */
        .auth-card {
            background: var(--surface);
            border: 3px solid var(--border);
            padding: 50px 40px;
            box-shadow: var(--brutal-shadow);
            position: relative;
            animation: cardEnter 0.6s cubic-bezier(0.23, 1, 0.32, 1);
        }

        @keyframes cardEnter {
            from { opacity: 0; transform: translateY(40px) scale(0.95); }
            to { opacity: 1; transform: translateY(0) scale(1); }
        }

        .auth-card::before {
            content: "SELAMAT DATANG DI MYTUGAS V1.0";
            position: absolute;
            top: -15px;
            left: 20px;
            background: var(--accent);
            padding: 2px 10px;
            font-family: 'JetBrains Mono', monospace;
            font-size: 10px;
            font-weight: 800;
        }

        .auth-header {
            margin-bottom: 40px;
            text-align: left;
        }

        .auth-header h2 {
            font-family: 'Space Grotesk', sans-serif;
            font-size: 2.5rem;
            text-transform: uppercase;
            line-height: 1;
            margin-bottom: 10px;
            letter-spacing: -1px;
        }

        .auth-header p {
            color: var(--text-dim);
            font-size: 0.9rem;
            border-left: 3px solid var(--accent);
            padding-left: 15px;
        }

        /* 
         * FORM ELEMENTS 
         */
        .form-group {
            margin-bottom: 25px;
            position: relative;
        }

        .form-label {
            display: block;
            font-size: 10px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            margin-bottom: 8px;
            color: var(--text-dim);
        }

        .input-wrapper {
            position: relative;
            display: flex;
            align-items: center;
        }

        .input-wrapper i {
            position: absolute;
            left: 15px;
            color: var(--text-dim);
            font-size: 1.2rem;
            pointer-events: none;
        }

        .form-control {
            width: 100%;
            background: var(--bg);
            border: 2px solid var(--border);
            padding: 15px 15px 15px 45px;
            color: var(--text-main);
            font-family: 'JetBrains Mono', monospace;
            font-size: 0.95rem;
            transition: all 0.3s;
        }

        .form-control:focus {
            outline: none;
            border-color: var(--accent);
            box-shadow: 6px 6px 0px var(--accent-glow);
            transform: translate(-3px, -3px);
        }

        /* Select Styling */
        select.form-control {
            appearance: none;
            cursor: pointer;
        }

        /* Error Message Alert */
        .alert {
            background: rgba(255, 46, 99, 0.1);
            border: 1px solid var(--danger);
            color: var(--danger);
            padding: 12px;
            font-size: 0.8rem;
            font-family: 'JetBrains Mono', monospace;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        /* 
         * BUTTON STYLING 
         */
        .btn-login {
            width: 100%;
            background: var(--text-main);
            color: var(--bg);
            border: none;
            padding: 18px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 2px;
            cursor: pointer;
            transition: all 0.2s;
            margin-top: 10px;
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 10px;
        }

        .btn-login:hover {
            background: var(--accent);
            color: white;
            box-shadow: 8px 8px 0px var(--text-main);
            transform: translate(-4px, -4px);
        }

        .btn-login:active {
            transform: translate(0, 0);
            box-shadow: none;
        }

        .auth-footer {
            margin-top: 30px;
            text-align: center;
            font-size: 0.85rem;
            color: var(--text-dim);
        }

        .auth-footer a {
            color: var(--accent);
            text-decoration: none;
            font-weight: 800;
        }

        .auth-footer a:hover {
            text-decoration: underline;
        }

        /* Decorative Elements */
        .corner-decor {
            position: absolute;
            width: 40px;
            height: 40px;
            border: 2px solid var(--accent);
            z-index: -1;
        }

        .top-right { top: -10px; right: -10px; border-left: none; border-bottom: none; }
        .bottom-left { bottom: -10px; left: -10px; border-right: none; border-top: none; }

        /* Scanning Animation Line */
        .scan-line {
            position: absolute;
            width: 100%;
            height: 2px;
            background: var(--accent);
            opacity: 0.3;
            top: 0;
            left: 0;
            animation: scan 4s linear infinite;
            z-index: 5;
            pointer-events: none;
        }

        @keyframes scan {
            0% { top: 0; }
            100% { top: 100%; }
        }

        /* Responsive */
        @media (max-width: 480px) {
            .auth-card { padding: 40px 25px; }
            .auth-header h2 { font-size: 2rem; }
        }
    </style>
</head>
<body>

    <div class="auth-container">
        <!-- Decoration Outside Card -->
        <div class="corner-decor top-right"></div>
        <div class="corner-decor bottom-left"></div>

        <main class="auth-card">
            <div class="scan-line"></div>
            
            <header class="auth-header">
                <h2>System <br>Login</h2>
                <p>Silakan otentikasi identitas Anda untuk mengakses database tugas.</p>
            </header>

            <?php if ($error_message): ?>
                <div class="alert">
                    <i class="ph-bold ph-warning-octagon"></i>
                    <?= $error_message; ?>
                </div>
            <?php endif; ?>

            <form method="POST">
                <div class="form-group">
                    <label class="form-label">Identifier</label>
                    <div class="input-wrapper">
                        <i class="ph ph-user"></i>
                        <input type="text" name="username" class="form-control" placeholder="USERNAME" required>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Key_Password</label>
                    <div class="input-wrapper">
                        <i class="ph ph-lock-key"></i>
                        <input type="password" name="password" class="form-control" placeholder="••••••••" required>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Access_Role</label>
                    <div class="input-wrapper">
                        <i class="ph ph-shield-check"></i>
                        <select name="role" class="form-control" required>
                            <option value="Mahasiswa">ANGGOTA_MAHASISWA</option>
                            <option value="Ketua">KETUA_KELAS</option>
                        </select>
                    </div>
                </div>

                <button type="submit" name="login" class="btn-login">
                     Login <i class="ph-bold ph-arrow-right"></i>
                </button>
            </form>

            <footer class="auth-footer">
                <p>Belum terdaftar? <a href="register.php">BUAT AKUN BARU</a></p>
            </footer>
        </main>

    <!-- Script untuk animasi kecil atau efek suara (opsional) -->
    <script>
        // Bisa ditambahkan efek klik atau interaksi lainnya di sini
        console.log("System Initialized...");
    </script>

</body>
</html>