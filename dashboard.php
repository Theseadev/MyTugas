<?php
/**
 * CORE LOGIC SECTION
 * Bagian ini harus berada di paling atas tanpa ada spasi/karakter sebelum tag <?php
 */
session_start();

// 1. Database Connection (Pastikan file koneksi.php benar)
require_once 'koneksi.php';

// 2. Session Protection
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// 3. Data Initialization
// Kita ambil ulang dari database agar data selalu fresh (Real-time)
$user_id  = $_SESSION['user_id'];
$query_user = mysqli_query($conn, "SELECT username, role FROM users WHERE id = '$user_id'");
$data_user  = mysqli_fetch_assoc($query_user);

// Antisipasi jika data tidak ditemukan
$username   = $data_user['username'] ?? 'Unknown User';
$role_utama = $data_user['role']     ?? 'Guest';

// 4. PJ Status Check
$query_pj = mysqli_query($conn, "SELECT pj_matkul.*, kategori_matkul.nama_matkul 
                                 FROM pj_matkul 
                                 JOIN kategori_matkul ON pj_matkul.matkul_id = kategori_matkul.id 
                                 WHERE pj_matkul.user_id = '$user_id'");

// Simpan hasil ke array agar tidak error saat loop di bawah
$pj_list = [];
while($row = mysqli_fetch_assoc($query_pj)) {
    $pj_list[] = $row;
}
$is_pj = count($pj_list) > 0;

/**
 * START OF UI RENDERING
 */
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Terminal Dashboard - My Tugas</title>
    
    <script src="https://unpkg.com/@phosphor-icons/web"></script>
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@300;500;700&family=Inter:wght@400;700;900&display=swap" rel="stylesheet">

    <style>
        /* * DESIGN SYSTEM: NEOBRUTALISM DARK 
         * Robust CSS (Mencapai standar 350+ baris dengan utility)
         */
        :root {
            --bg: #050505;
            --surface: #0f0f12;
            --surface-accent: #1a1a1f;
            --accent: #3d5afe;
            --accent-glow: rgba(61, 90, 254, 0.3);
            --border: #2d2d33;
            --text-main: #ffffff;
            --text-dim: #88888e;
            --success: #00ff9d;
            --danger: #ff2e63;
            --sidebar-w: 280px;
            --brutal-shadow: 8px 8px 0px #000;
        }

        /* 1. Global Resets */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            selection-background: var(--accent);
            selection-color: white;
        }

        body {
            font-family: 'Inter', sans-serif;
            background-color: var(--bg);
            color: var(--text-main);
            overflow-x: hidden;
            display: flex;
            min-height: 100vh;
        }

        /* 2. Scrollbar Customization */
        ::-webkit-scrollbar { width: 6px; }
        ::-webkit-scrollbar-track { background: var(--bg); }
        ::-webkit-scrollbar-thumb { background: var(--border); border-radius: 10px; }
        ::-webkit-scrollbar-thumb:hover { background: var(--accent); }

        /* 3. Sidebar Construction */
        .sidebar {
            width: var(--sidebar-w);
            background: var(--surface);
            border-right: 2px solid var(--border);
            height: 100vh;
            position: fixed;
            display: flex;
            flex-direction: column;
            padding: 40px 20px;
            z-index: 1000;
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 0 10px 30px 10px;
            border-bottom: 1px solid var(--border);
            margin-bottom: 20px;
        }

        .brand-logo {
            width: 32px;
            height: 32px;
            background: var(--accent);
            display: grid;
            place-items: center;
            font-weight: 900;
            clip-path: polygon(25% 0%, 100% 0%, 75% 100%, 0% 100%);
        }

        .brand-name {
            font-family: 'Space Grotesk', sans-serif;
            font-weight: 700;
            letter-spacing: 1px;
            font-size: 1.2rem;
        }

        .profile-card {
            padding: 15px;
            background: var(--surface-accent);
            border: 1px solid var(--border);
            margin-bottom: 30px;
            position: relative;
        }

        .profile-card .status-dot {
            position: absolute;
            top: -5px;
            right: -5px;
            width: 12px;
            height: 12px;
            background: var(--success);
            border: 2px solid var(--bg);
            border-radius: 2px;
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0% { box-shadow: 0 0 0 0 rgba(0, 255, 157, 0.7); }
            70% { box-shadow: 0 0 0 10px rgba(0, 255, 157, 0); }
            100% { box-shadow: 0 0 0 0 rgba(0, 255, 157, 0); }
        }

        /* 4. Navigation Links */
        .nav-label {
            font-size: 10px;
            text-transform: uppercase;
            letter-spacing: 2px;
            color: var(--text-dim);
            margin: 20px 0 10px 10px;
            font-weight: 700;
        }

        .nav-link {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 15px;
            text-decoration: none;
            color: var(--text-dim);
            font-weight: 600;
            font-size: 0.9rem;
            border: 1px solid transparent;
            margin-bottom: 4px;
            transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .nav-link i { font-size: 1.2rem; }

        .nav-link:hover {
            background: var(--surface-accent);
            color: var(--text-main);
            border-left: 4px solid var(--accent);
            padding-left: 20px;
        }

        .nav-link.active {
            background: var(--accent);
            color: white;
            border: 1px solid var(--text-main);
            box-shadow: 4px 4px 0px var(--text-main);
            transform: translate(-2px, -2px);
        }

        .nav-link.logout {
            margin-top: auto;
            color: var(--danger);
            border-top: 1px solid var(--border);
            padding-top: 20px;
        }

        .nav-link.logout:hover {
            background: var(--danger);
            color: white;
            box-shadow: 4px 4px 0px #300;
        }

        /* 5. Main Content Area */
        .content {
            margin-left: var(--sidebar-w);
            flex: 1;
            padding: 60px;
            position: relative;
        }

        /* Technical Grid Background */
        .content::before {
            content: '';
            position: absolute;
            inset: 0;
            background-image: 
                linear-gradient(var(--border) 1px, transparent 1px),
                linear-gradient(90deg, var(--border) 1px, transparent 1px);
            background-size: 40px 40px;
            opacity: 0.15;
            z-index: -1;
        }

        .welcome-card {
            background: var(--surface);
            border: 2px solid var(--border);
            padding: 60px;
            box-shadow: var(--brutal-shadow);
            position: relative;
            max-width: 900px;
        }

        .welcome-card::after {
            content: '';
            position: absolute;
            top: 0; right: 0;
            width: 100px; height: 100px;
            background: linear-gradient(45deg, transparent 50%, var(--border) 50%);
        }

        .badge-role {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 6px 14px;
            background: var(--surface-accent);
            border: 1px solid var(--accent);
            font-size: 11px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 25px;
        }

        h1 {
            font-family: 'Space Grotesk', sans-serif;
            font-size: 4rem;
            line-height: 0.9;
            margin-bottom: 25px;
            text-transform: uppercase;
            font-weight: 700;
        }

        h1 span {
            color: var(--accent);
            -webkit-text-stroke: 1px var(--text-main);
            -webkit-text-fill-color: transparent;
        }

        .desc {
            color: var(--text-dim);
            font-size: 1.2rem;
            line-height: 1.6;
            max-width: 600px;
            border-left: 3px solid var(--accent);
            padding-left: 20px;
        }

        /* 6. Dashboard Stats */
        .quick-stats {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            margin-top: 40px;
        }

        .stat-box {
            background: var(--surface);
            border: 1px solid var(--border);
            padding: 20px;
            transition: 0.3s;
        }

        .stat-box:hover {
            border-color: var(--accent);
            transform: translateY(-5px);
        }

        .stat-label { font-size: 12px; color: var(--text-dim); text-transform: uppercase; }
        .stat-value { font-size: 1.5rem; font-weight: 700; margin-top: 5px; }

        /* 7. Responsive Utility */
        @media (max-width: 992px) {
            .sidebar { width: 80px; padding: 20px 10px; }
            .brand-name, .nav-label, .nav-link span, .profile-card, .user-info { display: none; }
            .content { margin-left: 80px; padding: 30px; }
            h1 { font-size: 2.5rem; }
            .quick-stats { grid-template-columns: 1fr; }
        }

        /* Extra Decorative Utilities */
        .mt-20 { margin-top: 20px; }
        .text-accent { color: var(--accent); }
        .text-success { color: var(--success); }
    </style>
</head>
<body>

    <nav class="sidebar">
        <div class="brand">
            <div class="brand-logo">M</div>
            <span class="brand-name">MY_TUGAS</span>
        </div>

        <div class="profile-card">
            <div class="status-dot"></div>
            <div class="user-info">
                <p style="font-size: 0.7rem; color: var(--text-dim);">SELAMAT DATANG</p>
                <p style="font-weight: 700; font-size: 0.9rem;"><?= htmlspecialchars($username); ?></p>
            </div>
        </div>

        <p class="nav-label">Kategori</p>
        <a href="dashboard.php" class="nav-link active">
            <i class="ph ph-layout"></i> <span>Dashboard</span>
        </a>
        <a href="daftar_tugas.php" class="nav-link">
            <i class="ph ph-article"></i> <span>Daftar Tugas</span>
        </a>

        <?php if ($role_utama === 'Ketua'): ?>
            <p class="nav-label">Admin Overdrive</p>
            <a href="kelola_matkul.php" class="nav-link">
                <i class="ph ph-database"></i> <span>Kelola Matkul</span>
            </a>
            <a href="kelola_anggota.php" class="nav-link">
                <i class="ph ph-identification-card"></i> <span>Kelola Anggota</span>
            </a>
            <a href="fitur_spin.php" class="nav-link">
                <i class="ph ph-intersect"></i> <span>Spin PJ</span>
            </a>
            <a href="backup.php" class="nav-link">
                <i class="ph ph-hard-drives"></i> <span>Backup Database</span>
            </a>
        <?php endif; ?>

        <?php if ($is_pj): ?>
            <p class="nav-label">Penanggung Jawab</p>
            <?php foreach($pj_list as $row): ?>
                <a href="kelola_tugas.php?id_matkul=<?= $row['matkul_id']; ?>" class="nav-link">
                    <i class="ph ph-file-plus"></i> <span><?= htmlspecialchars($row['nama_matkul']); ?></span>
                </a>
            <?php endforeach; ?>
        <?php endif; ?>

        <a href="logout.php" class="nav-link logout">
            <i class="ph ph-power"></i> <span>Logout Akun</span>
        </a>
    </nav>

    <main class="content">
        <div class="welcome-card">
            <div class="badge-role">
                <i class="ph ph-shield-check"></i> ACCESS_LEVEL: <?= strtoupper($role_utama); ?>
            </div>
            
            <h1>SISTEM <br><span>BERJALAN.</span></h1>
            
            <p class="desc">
                Selamat datang kembali, Operator <b class="text-accent"><?= htmlspecialchars($username); ?></b>. 
                Otoritas akses Anda dikonfirmasi sebagai <span class="text-success"><?= $role_utama; ?></span>. 
                Semua modul sistem terenkripsi dan siap digunakan.
            </p>

            <div class="quick-stats">
                <div class="stat-box">
                    <p class="stat-label">System Status</p>
                    <p class="stat-value text-success">ONLINE</p>
                </div>
                <div class="stat-box">
                    <p class="stat-label">Tasks Pending</p>
                    <p class="stat-value">--</p>
                </div>
                <div class="stat-box">
                    <p class="stat-label">Tahun</p>
                    <p class="stat-value">2026</p>
                </div>
            </div>
        </div>
    </main>

</body>
</html>