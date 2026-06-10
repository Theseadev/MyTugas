<?php
/**
 * APP NAME: MODERN ASSIGNMENT TRACKER (MAT) - LANDING PAGE
 * THEME: CYBER-NOIR V2.5 (RESTORATION)
 */
include 'koneksi.php';

// Menghitung jumlah user aktif langsung dari database
$query_user = mysqli_query($conn, "SELECT id FROM users");
$total_user = mysqli_num_rows($query_user);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Tugas - Next Gen Interface</title>
    <style>
        :root {
            --bg-dark: #0a0a0c;
            --surface: #141417;
            --accent: #3d5afe; /* Electric Blue */
            --accent-glow: rgba(61, 90, 254, 0.4);
            --text-primary: #ffffff; /* Putih terang sesuai request */
            --text-secondary: #94a3b8;
            --border-color: #2d2d33;
            --danger: #ff3366;
            --success: #00f2fe;
            --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        * { margin: 0; padding: 0; box-sizing: border-box; cursor: default; }

        body {
            font-family: 'Inter', sans-serif;
            background-color: var(--bg-dark);
            color: var(--text-primary);
            height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            position: relative;
        }

        /* MESH GRADIENT & GRID DECORATION */
        .bg-gradient {
            position: absolute;
            top: 50%; left: 50%;
            transform: translate(-50%, -50%);
            width: 800px; height: 800px;
            background: radial-gradient(circle, var(--accent-glow) 0%, transparent 70%);
            filter: blur(80px);
            z-index: 0;
            animation: pulse-bg 10s infinite alternate;
        }

        @keyframes pulse-bg {
            0% { transform: translate(-50%, -50%) scale(1); opacity: 0.5; }
            100% { transform: translate(-50%, -50%) scale(1.2); opacity: 0.8; }
        }

        .grid-bg {
            position: absolute;
            width: 100%; height: 100%;
            background-image: 
                linear-gradient(var(--border-color) 1px, transparent 1px),
                linear-gradient(90deg, var(--border-color) 1px, transparent 1px);
            background-size: 50px 50px;
            mask-image: radial-gradient(circle at center, black, transparent 80%);
            z-index: -1;
            opacity: 0.2;
        }

        /* MAIN CARD CONTAINER */
        .main-container {
            position: relative;
            z-index: 2;
            width: 100%;
            max-width: 540px;
            padding: 60px;
            background: var(--surface);
            border: 2px solid var(--border-color);
            box-shadow: 20px 20px 0px var(--bg-dark), 22px 22px 0px var(--border-color);
            transition: var(--transition);
        }

        .main-container:hover {
            transform: translate(-4px, -4px);
            box-shadow: 24px 24px 0px var(--bg-dark), 26px 26px 0px var(--accent);
        }

        .badge {
            display: inline-block;
            padding: 6px 12px;
            background: rgba(61, 90, 254, 0.1);
            color: var(--accent);
            font-size: 12px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 2px;
            border-left: 3px solid var(--accent);
            margin-bottom: 20px;
        }

        h1 {
            font-size: 3.5rem;
            line-height: 0.9;
            font-weight: 900;
            margin-bottom: 15px;
            letter-spacing: -2px;
            text-transform: uppercase;
        }

        h1 span {
            display: block;
            -webkit-text-stroke: 1px var(--text-primary);
            -webkit-text-fill-color: transparent;
        }

        p {
            font-size: 1.1rem;
            color: var(--text-secondary);
            max-width: 400px;
            line-height: 1.6;
        }

        .btn-primary {
            position: relative;
            display: inline-block;
            padding: 20px 40px;
            background: var(--accent);
            color: white;
            text-decoration: none;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-top: 40px;
            transition: var(--transition);
        }

        .btn-primary:hover {
            background: #ffffff;
            color: var(--bg-dark);
            box-shadow: -8px 8px 0px var(--success);
        }

        .stats {
            display: flex;
            margin-top: 40px;
            padding-top: 40px;
            border-top: 1px solid var(--border-color);
            gap: 30px;
        }

        .stat-value { font-size: 1.5rem; font-weight: 800; color: var(--text-primary); }
        .stat-label { font-size: 0.75rem; color: var(--text-secondary); text-transform: uppercase; letter-spacing: 1px; }

    </style>
</head>
<body>

    <div class="bg-gradient"></div>
    <div class="grid-bg"></div>

    <main class="main-container">
        <div class="header-section">
            <span class="badge">V1.0 New Gen</span>
            <h1>MANAGE <span>YOUR TUGAS.</span></h1>
            <p>Hentikan kekacauan jadwal kuliah. Sistem terenkripsi untuk efisiensi tugas harian Anda.</p>
        </div>

        <a href="login.php" class="btn-primary" style="cursor: pointer;">Enter Systems →</a>

        <div class="stats">
            <div class="stat-item">
                <span class="stat-value"><?= $total_user; ?></span>
                <span class="stat-label">Active Users</span>
            </div>
            <div class="stat-item">
                <span class="stat-value">99%</span>
                <span class="stat-label">Efficiency</span>
            </div>
            <div class="stat-item">
                <span class="stat-value">Stable</span>
                <span class="stat-label">Build</span>
            </div>
        </div>
    </main>

    <div style="position: absolute; bottom: 20px; left: 20px; font-size: 10px; color: var(--border-color); letter-spacing: 2px;">
        AUTH_SYSTEM // STABLE_BUILD_2026
    </div>

</body>
</html>