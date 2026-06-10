<?php
/**
 * APP NAME: MODERN ASSIGNMENT TRACKER (MAT) - KELOLA ANGGOTA
 * THEME: CYBER-NOIR / DARK BLUE
 * UPDATED: 2026-05-12
 */
session_start();
include 'koneksi.php';

// Proteksi: Hanya role 'Ketua' yang bisa akses
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Ketua') { 
    header("Location: dashboard.php"); 
    exit(); 
}

// 1. Logika Hapus Anggota
if (isset($_GET['hapus'])) {
    $id_user = mysqli_real_escape_string($conn, $_GET['hapus']);
    
    // Keamanan: Jangan biarkan ketua menghapus dirinya sendiri
    if ($id_user != $_SESSION['user_id']) {
        // Optional: Hapus juga data tugas_selesai user tersebut agar database bersih
        mysqli_query($conn, "DELETE FROM tugas_selesai WHERE user_id = '$id_user'");
        mysqli_query($conn, "DELETE FROM users WHERE id = '$id_user'");
    }
    header("Location: kelola_anggota.php?status=deleted");
    exit();
}

// 2. Ambil semua user
$users = mysqli_query($conn, "SELECT * FROM users ORDER BY role ASC, username ASC");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Anggota | Modern Tracker</title>
    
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
            --danger: #ef4444;
            --danger-glow: rgba(239, 68, 68, 0.2);
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Inter', sans-serif;
            background-color: var(--bg);
            color: var(--text-main);
            padding-bottom: 50px;
        }

        .container { max-width: 900px; margin: 0 auto; padding: 40px 20px; }
        h2 { font-family: 'Space Grotesk', sans-serif; }

        header {
            display: flex; 
            justify-content: space-between; 
            align-items: center; 
            margin-bottom: 40px;
        }

        /* Tombol Kembali Style */
        .back-btn {
            background: var(--surface); 
            border: 1px solid var(--border);
            color: var(--text-muted); 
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

        .back-btn:hover {
            background: var(--card);
            color: var(--text-main);
            border-color: var(--accent);
        }

        .back-btn i { color: var(--accent); font-size: 1.2rem; }

        /* Table Wrapper */
        .table-wrapper {
            background: var(--surface);
            border-radius: 20px;
            border: 1px solid var(--border);
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0,0,0,0.5);
        }

        table { width: 100%; border-collapse: collapse; text-align: left; }
        th { 
            background: #1c1c24; 
            padding: 20px; 
            font-size: 0.75rem; 
            text-transform: uppercase; 
            color: var(--text-muted); 
            letter-spacing: 1px; 
        }
        td { 
            padding: 18px 20px; 
            border-top: 1px solid var(--border); 
            font-size: 0.95rem; 
        }

        /* Role Badge */
        .role-badge {
            padding: 4px 10px;
            border-radius: 6px;
            font-size: 0.7rem;
            font-weight: 700;
            text-transform: uppercase;
            border: 1px solid rgba(255,255,255,0.1);
        }
        .role-ketua { background: rgba(61, 90, 254, 0.15); color: var(--accent); border-color: var(--accent); }
        .role-mhs { background: rgba(100, 116, 139, 0.1); color: var(--text-muted); }

        /* Action Button */
        .delete-link {
            color: var(--danger);
            text-decoration: none;
            font-size: 0.85rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: 0.2s;
            padding: 8px 12px;
            border-radius: 8px;
        }
        .delete-link:hover {
            background: var(--danger-glow);
            text-decoration: underline;
        }

        .self-tag {
            font-size: 0.85rem;
            color: var(--text-muted);
            font-style: italic;
        }

        .user-info { display: flex; align-items: center; gap: 12px; }
        .user-avatar {
            width: 35px;
            height: 35px;
            background: var(--card);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--accent);
            border: 1px solid var(--border);
        }
    </style>
</head>
<body>

<div class="container">
    <header>
        <div>
            <p style="color: var(--accent); font-size: 0.8rem; font-weight: 700; text-transform: uppercase; letter-spacing: 1px;">Sistem Manajemen</p>
            <h2 style="margin-top: 5px;">Kelola Anggota Kelas</h2>
        </div>
        <a href="dashboard.php" class="back-btn">
            <i class="ph ph-house"></i> Dashboard
        </a>
    </header>

    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th style="width: 60px;">No</th>
                    <th>Nama Pengguna</th>
                    <th>Hak Akses</th>
                    <th style="text-align: right;">Opsi Manajemen</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                $no = 1;
                while($u = mysqli_fetch_assoc($users)): 
                ?>
                <tr>
                    <td style="font-family: 'JetBrains Mono'; color: var(--text-muted);">
                        <?= str_pad($no++, 2, '0', STR_PAD_LEFT); ?>
                    </td>
                    <td>
                        <div class="user-info">
                            <div class="user-avatar">
                                <i class="ph-bold ph-user"></i>
                            </div>
                            <span style="font-weight: 600;"><?= htmlspecialchars($u['username']); ?></span>
                        </div>
                    </td>
                    <td>
                        <?php if($u['role'] == 'Ketua'): ?>
                            <span class="role-badge role-ketua">Ketua Kelas</span>
                        <?php else: ?>
                            <span class="role-badge role-mhs">Mahasiswa</span>
                        <?php endif; ?>
                    </td>
                    <td style="text-align: right;">
                        <?php if($u['id'] != $_SESSION['user_id']): ?>
                            <a href="?hapus=<?= $u['id']; ?>" 
                               class="delete-link" 
                               onclick="return confirm('Peringatan: Menghapus akun ini akan menghilangkan semua data progresnya. Lanjutkan?')">
                                <i class="ph ph-trash"></i> Hapus Akun
                            </a>
                        <?php else: ?>
                            <span class="self-tag">Akun Anda Aktif</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>

    <p style="text-align: center; margin-top: 25px; color: var(--text-muted); font-size: 0.8rem;">
        &copy; 2026 MyTugas. Total: <?= mysqli_num_rows($users); ?> Anggota Terdaftar.
    </p>
</div>

</body>
</html>