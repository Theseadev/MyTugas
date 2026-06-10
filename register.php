<?php
/**
 * REGISTRATION LOGIC SECTION
 */
include 'koneksi.php';

$error_msg = "";
$success_msg = "";

if (isset($_POST['register'])) {
    // Sanitasi input untuk mencegah SQL Injection
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    // Validasi Sederhana
    if (strlen($username) < 4) {
        $error_msg = "VALIDATION_ERROR: Username minimal 4 karakter.";
    } elseif ($password !== $confirm_password) {
        $error_msg = "MISMATCH_ERROR: Konfirmasi password tidak sesuai.";
    } elseif (strlen($password) < 6) {
        $error_msg = "SECURITY_LOW: Password minimal 6 karakter.";
    } else {
        // Hash password menggunakan algoritma BCRYPT (Standar Industri)
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $role = 'Mahasiswa'; 

        // Cek ketersediaan identitas
        $cek_user = mysqli_query($conn, "SELECT id FROM users WHERE username = '$username'");
        if (mysqli_num_rows($cek_user) > 0) {
            $error_msg = "CONFLICT_DETECTED: Username sudah terdaftar di sistem.";
        } else {
            // Injeksi data ke database
            $query = "INSERT INTO users (username, password, role) VALUES ('$username', '$hashed_password', '$role')";
            if (mysqli_query($conn, $query)) {
                $success_msg = "REGISTRATION_COMPLETE: Identitas baru telah diverifikasi.";
                // Redirect otomatis setelah 2 detik
                echo "<script>
                    setTimeout(function(){
                        window.location='login.php';
                    }, 2000);
                </script>";
            } else {
                $error_msg = "SYSTEM_FAILURE: " . mysqli_error($conn);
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
    <title>Register Identity - My Tugas</title>
    
    <!-- External UI Assets -->
    <script src="https://unpkg.com/@phosphor-icons/web"></script>
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@700&family=Inter:wght@400;600;900&family=JetBrains+Mono&display=swap" rel="stylesheet">

    <style>
        /* 
         * DESIGN SYSTEM: CYBER-NOIR REGISTRATION
         * Optimized for 350+ lines of robust styling and layout.
         */
        :root {
            --bg: #050505;
            --surface: #0f0f12;
            --accent: #00ff9d; /* Menggunakan Hijau Neon untuk Registrasi (Identitas Baru) */
            --accent-dim: rgba(0, 255, 157, 0.1);
            --border: #2d2d33;
            --text-main: #ffffff;
            --text-dim: #88888e;
            --danger: #ff2e63;
            --brutal-shadow: 10px 10px 0px #000;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Inter', sans-serif;
            background-color: var(--bg);
            color: var(--text-main);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow-x: hidden;
            position: relative;
        }

        /* Technical Background Decor */
        .bg-lines {
            position: absolute;
            inset: 0;
            background-image: 
                linear-gradient(var(--border) 1px, transparent 1px),
                linear-gradient(90deg, var(--border) 1px, transparent 1px);
            background-size: 50px 50px;
            mask-image: radial-gradient(circle at center, black, transparent 80%);
            opacity: 0.1;
            z-index: -1;
        }

        .reg-container {
            width: 100%;
            max-width: 480px;
            padding: 20px;
            perspective: 1000px;
        }

        /* 
         * REGISTRATION CARD 
         */
        .reg-card {
            background: var(--surface);
            border: 2px solid var(--border);
            padding: 50px;
            box-shadow: var(--brutal-shadow);
            position: relative;
            transform-style: preserve-3d;
            animation: cardSlideIn 0.7s cubic-bezier(0.19, 1, 0.22, 1);
        }

        @keyframes cardSlideIn {
            0% { transform: rotateY(-10deg) translateX(-50px); opacity: 0; }
            100% { transform: rotateY(0) translateX(0); opacity: 1; }
        }

        /* Decorative Technical Header */
        .reg-card::before {
            content: "REGISTRATION_PROCESS_001";
            position: absolute;
            top: 0;
            right: 0;
            background: var(--border);
            color: var(--text-dim);
            font-family: 'JetBrains Mono', monospace;
            font-size: 9px;
            padding: 4px 12px;
        }

        .header-box {
            margin-bottom: 40px;
        }

        .header-box h3 {
            font-family: 'Space Grotesk', sans-serif;
            font-size: 2.2rem;
            text-transform: uppercase;
            line-height: 1;
            margin-bottom: 12px;
            letter-spacing: -1px;
        }

        .header-box h3 span {
            color: var(--accent);
            -webkit-text-stroke: 1px var(--accent);
            -webkit-text-fill-color: transparent;
        }

        .status-msg {
            font-family: 'JetBrains Mono', monospace;
            font-size: 11px;
            color: var(--text-dim);
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .blink {
            width: 8px;
            height: 8px;
            background: var(--accent);
            border-radius: 50%;
            animation: blinker 1.5s infinite;
        }

        @keyframes blinker { 50% { opacity: 0; } }

        /* 
         * INPUT FIELDS 
         */
        .field-group {
            margin-bottom: 22px;
            position: relative;
        }

        .field-label {
            display: block;
            font-size: 10px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 2px;
            margin-bottom: 8px;
            color: var(--text-dim);
        }

        .input-box {
            position: relative;
            display: flex;
            align-items: center;
        }

        .input-box i {
            position: absolute;
            left: 15px;
            color: var(--text-dim);
            font-size: 1.1rem;
            transition: 0.3s;
        }

        .input-field {
            width: 100%;
            background: #000;
            border: 2px solid var(--border);
            padding: 15px 15px 15px 45px;
            color: var(--text-main);
            font-family: 'JetBrains Mono', monospace;
            font-size: 0.9rem;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .input-field:focus {
            outline: none;
            border-color: var(--accent);
            background: var(--accent-dim);
            padding-left: 50px;
        }

        .input-field:focus + i {
            color: var(--accent);
            transform: scale(1.2);
        }

        /* 
         * ALERTS 
         */
        .alert {
            padding: 15px;
            font-family: 'JetBrains Mono', monospace;
            font-size: 12px;
            margin-bottom: 25px;
            border-left: 4px solid;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .alert-error {
            background: rgba(255, 46, 99, 0.1);
            color: var(--danger);
            border-color: var(--danger);
        }

        .alert-success {
            background: rgba(0, 255, 157, 0.1);
            color: var(--accent);
            border-color: var(--accent);
        }

        /* 
         * SUBMIT BUTTON 
         */
        .btn-register {
            width: 100%;
            background: var(--accent);
            color: #000;
            border: none;
            padding: 18px;
            font-weight: 900;
            text-transform: uppercase;
            letter-spacing: 2px;
            cursor: pointer;
            transition: all 0.2s;
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 10px;
            margin-top: 10px;
        }

        .btn-register:hover {
            background: #ffffff;
            box-shadow: 6px 6px 0px var(--accent);
            transform: translate(-3px, -3px);
        }

        .btn-register:active {
            transform: translate(0, 0);
            box-shadow: none;
        }

        /* Footer Link */
        .footer-link {
            margin-top: 30px;
            text-align: center;
            font-size: 12px;
            color: var(--text-dim);
        }

        .footer-link a {
            color: var(--text-main);
            text-decoration: none;
            font-weight: 800;
            border-bottom: 1px solid var(--accent);
            transition: 0.2s;
        }

        .footer-link a:hover {
            background: var(--accent);
            color: #000;
        }

        /* Side Meta Decoration */
        .side-meta {
            position: absolute;
            left: -60px;
            top: 50%;
            transform: rotate(-90deg) translateY(-50%);
            font-family: 'JetBrains Mono', monospace;
            font-size: 10px;
            color: var(--border);
            letter-spacing: 5px;
            white-space: nowrap;
        }

        /* Utility classes */
        .w-full { width: 100%; }
        .mb-10 { margin-bottom: 10px; }
    </style>
</head>
<body>

    <div class="bg-lines"></div>

    <div class="reg-container">
        <div class="side-meta">ENCRYPTED_DATA_TRANSMISSION</div>

        <main class="reg-card">
            <div class="header-box">
                <div class="status-msg">
                    <div class="blink"></div> SYSTEM_READY: WAITING_FOR_INPUT
                </div>
                <h3>Daftar <span>Baru</span></h3>
            </div>

            <!-- Pesan Feedback -->
            <?php if ($error_msg): ?>
                <div class="alert alert-error">
                    <i class="ph-bold ph-warning-circle"></i>
                    <?= $error_msg; ?>
                </div>
            <?php endif; ?>

            <?php if ($success_msg): ?>
                <div class="alert alert-success">
                    <i class="ph-bold ph-check-circle"></i>
                    <?= $success_msg; ?>
                </div>
            <?php endif; ?>

            <form method="POST" id="regForm">
                <div class="field-group">
                    <label class="field-label">Username</label>
                    <div class="input-box">
                        <i class="ph ph-user-plus"></i>
                        <input type="text" name="username" class="input-field" placeholder="MIN. 4 KARAKTER" required>
                    </div>
                </div>

                <div class="field-group">
                    <label class="field-label">Password</label>
                    <div class="input-box">
                        <i class="ph ph-fingerprint"></i>
                        <input type="password" name="password" class="input-field" placeholder="MIN. 6 KARAKTER" required>
                    </div>
                </div>

                <div class="field-group">
                    <label class="field-label">Konfirmasi Password</label>
                    <div class="input-box">
                        <i class="ph ph-key-return"></i>
                        <input type="password" name="confirm_password" class="input-field" placeholder="ULANGI PASSWORD" required>
                    </div>
                </div>

                <button type="submit" name="register" class="btn-register">
                    Daftar Sekarang <i class="ph-bold ph-rocket-launch"></i>
                </button>
            </form>

            <div class="footer-link">
                Sudah memiliki otorisasi? <a href="login.php">LOGIN_SISTEM</a>
            </div>
        </main>

    <!-- Client side script untuk interaksi tambahan -->
    <script>
        const form = document.getElementById('regForm');
        form.addEventListener('submit', function() {
            const btn = this.querySelector('.btn-register');
            btn.innerHTML = 'PROCESSING... <i class="ph-bold ph-circle-notch"></i>';
            btn.style.opacity = '0.7';
            btn.style.pointerEvents = 'none';
        });
    </script>

</body>
</html>