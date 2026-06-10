<?php
/**
 * APP NAME: MODERN ASSIGNMENT TRACKER (MAT) - LIHAT PROGRES
 * FIX: Menghitung semua user (Ketua + Mahasiswa) agar total jadi 3
 */
session_start();
include 'koneksi.php';

if (!isset($_SESSION['user_id'])) { 
    header("Location: login.php"); 
    exit(); 
}

$user_id = $_SESSION['user_id'];
$id_tugas = mysqli_real_escape_string($conn, $_GET['id_tugas']);

// 1. Validasi PJ & Ambil Info Tugas
$cek_pj = mysqli_query($conn, "SELECT tugas.*, kategori_matkul.nama_matkul 
                               FROM tugas 
                               JOIN kategori_matkul ON tugas.matkul_id = kategori_matkul.id
                               WHERE tugas.id = '$id_tugas' AND tugas.created_by = '$user_id'");
$tugas_info = mysqli_fetch_assoc($cek_pj);

if (!$tugas_info) {
    header("Location: dashboard.php?error=access_denied");
    exit();
}

$id_matkul = $tugas_info['matkul_id'];

// 2. Ambil SEMUA User (Ketua & Mahasiswa) untuk daftar tabel
$query_progres = mysqli_query($conn, "SELECT 
    users.username, 
    users.role,
    tugas_selesai.waktu_selesai 
    FROM users 
    LEFT JOIN tugas_selesai ON users.id = tugas_selesai.user_id AND tugas_selesai.tugas_id = '$id_tugas'
    ORDER BY users.id ASC");

// 3. Hitung Statistik Akurat (Total 3 User)
$total_mhs = mysqli_num_rows(mysqli_query($conn, "SELECT id FROM users")); 
$query_hitung_selesai = mysqli_query($conn, "SELECT COUNT(DISTINCT user_id) as total 
                                             FROM tugas_selesai 
                                             WHERE tugas_id = '$id_tugas'");
$data_selesai = mysqli_fetch_assoc($query_hitung_selesai);
$sudah_mhs = $data_selesai['total'];

$persentase = ($total_mhs > 0) ? round(($sudah_mhs / $total_mhs) * 100) : 0;
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Progres Mahasiswa | Modern Tracker</title>
    
    <script src="https://unpkg.com/@phosphor-icons/web"></script>
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@500;700&family=Inter:wght@300;400;600;700&family=JetBrains+Mono:wght@500&display=swap" rel="stylesheet">

    <style>
        :root {
            --bg: #050507;
            --surface: #0f0f13;
            --card: #16161d;
            --accent: #3d5afe;
            --accent-glow: rgba(61, 90, 254, 0.3);
            --border: #26262e;
            --text-main: #f8fafc;
            --text-muted: #64748b;
            --success: #10b981;
            --danger: #ef4444;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Inter', sans-serif;
            background-color: var(--bg);
            color: var(--text-main);
            padding-bottom: 50px;
        }

        .container { max-width: 900px; margin: 0 auto; padding: 40px 20px; }
        h1, h2, h3, h4 { font-family: 'Space Grotesk', sans-serif; }

        header {
            display: flex; justify-content: space-between; align-items: center; margin-bottom: 40px;
        }

        .back-btn {
            background: #0f0f13; 
            border: 1px solid #26262e;
            color: #64748b; 
            padding: 10px 22px;
            border-radius: 14px;
            text-decoration: none;
            font-size: 0.95rem;
            display: flex;
            align-items: center;
            gap: 12px;
            transition: 0.3s;
            font-weight: 500;
        }

        .back-btn:hover { background: #16161d; color: #f8fafc; border-color: var(--accent); }
        .back-btn i { font-size: 1.2rem; color: var(--accent); }

        .stats-panel {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 24px;
            padding: 30px;
            margin-bottom: 35px;
        }

        .progress-container { margin: 20px 0; }
        .progress-bg { height: 12px; background: var(--border); border-radius: 10px; overflow: hidden; }
        .progress-fill { 
            height: 100%; 
            background: linear-gradient(90deg, var(--accent), #7c4dff); 
            width: <?= $persentase ?>%; 
            box-shadow: 0 0 15px var(--accent-glow);
            transition: width 1s ease-in-out;
        }

        .stats-info {
            display: flex;
            justify-content: space-between;
            font-family: 'JetBrains Mono', monospace;
            font-size: 0.9rem;
            color: var(--accent);
        }

        .table-wrapper {
            background: var(--surface);
            border-radius: 20px;
            border: 1px solid var(--border);
            overflow: hidden;
        }

        table { width: 100%; border-collapse: collapse; text-align: left; }
        th { background: #1c1c24; padding: 20px; font-size: 0.75rem; text-transform: uppercase; color: var(--text-muted); letter-spacing: 1px; }
        td { padding: 18px 20px; border-top: 1px solid var(--border); font-size: 0.95rem; }

        .status-badge {
            padding: 6px 12px;
            border-radius: 8px;
            font-size: 0.75rem;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .badge-success { background: rgba(16, 185, 129, 0.1); color: var(--success); }
        .badge-pending { background: rgba(239, 68, 68, 0.1); color: var(--danger); }

        .tag-role {
            background: rgba(61, 90, 254, 0.1);
            color: var(--accent);
            padding: 2px 8px;
            border-radius: 4px;
            font-size: 0.65rem;
            font-weight: 700;
            margin-left: 5px;
            border: 1px solid rgba(61, 90, 254, 0.2);
        }
    </style>
</head>
<body>

<div class="container">
    <header>
        <div>
            <p style="color: var(--accent); font-size: 0.8rem; font-weight: 700; text-transform: uppercase; letter-spacing: 1px;">Monitoring Progres</p>
            <h2 style="margin-top: 5px;"><?= $tugas_info['judul_tugas']; ?></h2>
        </div>
        <a href="kelola_tugas.php?id_matkul=<?= $id_matkul; ?>" class="back-btn">
            <i class="ph ph-arrow-left"></i> Kembali
        </a>
    </header>

    <div class="stats-panel">
        <div class="stats-info">
            <span>Progres Penyelesaian</span>
            <span><?= $sudah_mhs; ?> / <?= $total_mhs; ?> Mahasiswa</span>
        </div>
        <div class="progress-container">
            <div class="progress-bg">
                <div class="progress-fill"></div>
            </div>
        </div>
        <p style="color: var(--text-muted); font-size: 0.85rem;">
            Mata Kuliah: <span style="color: white; font-weight: 600;"><?= $tugas_info['nama_matkul']; ?></span>
        </p>
    </div>

    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th style="width: 80px;">No</th>
                    <th>Nama Mahasiswa</th>
                    <th>Waktu Penyelesaian</th>
                    <th style="text-align: right;">Status</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                $i = 1; 
                while($s = mysqli_fetch_assoc($query_progres)): 
                ?>
                <tr>
                    <td style="color: var(--text-muted); font-family: 'JetBrains Mono';">
                        <?= str_pad($i++, 2, '0', STR_PAD_LEFT); ?>
                    </td>
                    <td style="font-weight: 600;">
                        <?= $s['username']; ?> 
                        <span class="tag-role"><?= strtoupper($s['role']); ?></span>
                    </td>
                    <td style="font-size: 0.85rem; color: var(--text-muted);">
                        <?php if($s['waktu_selesai']): ?>
                            <i class="ph ph-calendar-blank"></i> <?= date('d M Y, H:i', strtotime($s['waktu_selesai'])); ?>
                        <?php else: ?>
                            <span style="color: var(--danger);"><i class="ph ph-x-circle"></i> Belum Menandai</span>
                        <?php endif; ?>
                    </td>
                    <td style="text-align: right;">
                        <?php if($s['waktu_selesai']): ?>
                            <span class="status-badge badge-success">
                                <i class="ph-bold ph-check-circle"></i> SELESAI
                            </span>
                        <?php else: ?>
                            <span class="status-badge badge-pending">
                                <i class="ph-bold ph-clock"></i> PENDING
                            </span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

</body>
</html>