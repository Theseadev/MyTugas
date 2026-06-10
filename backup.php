<?php
/**
 * APP MODULE: DATABASE RESTORATION ENGINE & BACKUP
 * ACCESS RESTRICTION: KETUA KELAS ONLY (SUPERADMIN)
 */
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'koneksi.php';

// Proteksi Sesi & Otorisasi Hak Akses
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$query_user = mysqli_query($conn, "SELECT username, role FROM users WHERE id = '$user_id'");
$data_user = mysqli_fetch_assoc($query_user);
$username = $data_user['username'] ?? 'Unknown';
$role_utama = $data_user['role'] ?? 'Guest';

// Jika bukan Ketua Kelas, tendang balik ke dashboard
if ($role_utama !== 'Ketua') {
    header("Location: dashboard.php?error=unauthorized");
    exit();
}

// Ambil list mata kuliah yang di-PJ-kan (untuk sidebar agar konsisten)
$query_pj = mysqli_query($conn, "SELECT pj_matkul.*, kategori_matkul.nama_matkul 
                                 FROM pj_matkul 
                                 JOIN kategori_matkul ON pj_matkul.matkul_id = kategori_matkul.id 
                                 WHERE pj_matkul.user_id = '$user_id'");
$pj_list = [];
while($row = mysqli_fetch_assoc($query_pj)) { $pj_list[] = $row; }
$is_pj = count($pj_list) > 0;

$status_message = "";
$status_type = "";

// ==========================================
// PROSES DEKSTRUKSI & EKSPOR DATA KE .SQL
// ==========================================
if (isset($_GET['action']) && $_GET['action'] === 'export') {
    $tables = [];
    $result = mysqli_query($conn, "SHOW TABLES");
    while ($row = mysqli_fetch_row($result)) {
        $tables[] = $row[0];
    }

    $sql_dump = "-- MY_TUGAS SYSTEM ENGINE BACKUP\n";
    $sql_dump .= "-- GENERATED AT: " . date('Y-m-d H:i:s') . " WIB\n";
    $sql_dump .= "-- OPERATOR: " . $username . "\n";
    $sql_dump .= "SET FOREIGN_KEY_CHECKS=0;\n\n";

    foreach ($tables as $table) {
        // Skema Create Table
        $create_table_q = mysqli_fetch_row(mysqli_query($conn, "SHOW CREATE TABLE `$table`"));
        $sql_dump .= "DROP TABLE IF EXISTS `$table`;\n" . $create_table_q[1] . ";\n\n";

        // Dump Data Baris
        $data_q = mysqli_query($conn, "SELECT * FROM `$table`");
        $num_fields = mysqli_num_fields($data_q);

        while ($row = mysqli_fetch_row($data_q)) {
            $sql_dump .= "INSERT INTO `$table` VALUES(";
            for ($j = 0; $j < $num_fields; $j++) {
                if (isset($row[$j])) {
                    $escaped = mysqli_real_escape_string($conn, $row[$j]);
                    $sql_dump .= '"' . $escaped . '"';
                } else {
                    $sql_dump .= 'NULL';
                }
                if ($j < ($num_fields - 1)) $sql_dump .= ',';
            }
            $sql_dump .= ");\n";
        }
        $sql_dump .= "\n";
    }
    $sql_dump .= "SET FOREIGN_KEY_CHECKS=1;\n";

    // --- BAGIAN YANG DIUBAH: OTOMATIS MASUK FOLDER BACKUPS & TETAP DOWNLOAD ---
    $filename = "backup_mytugas_" . date('Ymd_His') . ".sql";
    $folder_target = "backups";

    // Cek apakah folder 'backups' sudah ada, jika belum buat otomatis
    if (!is_dir($folder_target)) {
        mkdir($folder_target, 0755, true);
    }

    // Simpan file hasil dump ke dalam folder 'backups' di server
    file_put_contents($folder_target . '/' . $filename, $sql_dump);

    // Trigger Download Berkas Direct SQL ke Browser User
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    echo $sql_dump;
    exit();
}

// ==========================================
// PROSES INJEKSI & IMPOR DATA DARI .SQL
// ==========================================
if (isset($_POST['submit_import'])) {
    if (isset($_FILES['sql_file']) && $_FILES['sql_file']['error'] === 0) {
        $file_tmp = $_FILES['sql_file']['tmp_name'];
        $file_name = $_FILES['sql_file']['name'];
        $ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

        if ($ext !== 'sql') {
            $status_message = "Gagal! Ekstensi berkas wajib berformat .sql";
            $status_type = "error";
        } else {
            $templine = '';
            $lines = file($file_tmp);
            $success_execution = true;

            // Nonaktifkan sementara key check untuk memperlancar mapping ulang tabel
            mysqli_query($conn, "SET FOREIGN_KEY_CHECKS=0;");

            foreach ($lines as $line) {
                if (substr($line, 0, 2) == '--' || trim($line) == '') continue;
                
                $templine .= $line;
                if (substr(trim($line), -1, 1) == ';') {
                    if (!mysqli_query($conn, $templine)) {
                        $success_execution = false;
                    }
                    $templine = '';
                }
            }

            mysqli_query($conn, "SET FOREIGN_KEY_CHECKS=1;");

            if ($success_execution) {
                $status_message = "Database Berhasil Dimuat Ulang Secara Utuh!";
                $status_type = "success";
            } else {
                $status_message = "Proses selesai dengan beberapa catatan/error query.";
                $status_type = "warning";
            }
        }
    } else {
        $status_message = "Silakan pilih file SQL terlebih dahulu.";
        $status_type = "error";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Backup Engine DB - My Tugas</title>
    
    <script src="https://unpkg.com/@phosphor-icons/web"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@500;700&family=Inter:wght@400;600;700&family=JetBrains+Mono:wght@500&display=swap" rel="stylesheet">

    <style>
        :root {
            --bg: #050505; --surface: #0f0f12; --surface-accent: #1a1a1f;
            --accent: #3d5afe; --border: #2d2d33; --text-main: #ffffff; --text-dim: #88888e;
            --success: #00ff9d; --danger: #ff2e63; --sidebar-w: 280px;
            --brutal-shadow: 8px 8px 0px #000;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; background-color: var(--bg); color: var(--text-main); display: flex; min-height: 100vh; }
        
        /* Sidebar Styling (Sesuai Dashboard) */
        .sidebar { width: var(--sidebar-w); background: var(--surface); border-right: 2px solid var(--border); height: 100vh; position: fixed; display: flex; flex-direction: column; padding: 40px 20px; z-index: 1000; }
        .brand { display: flex; align-items: center; gap: 12px; padding: 0 10px 30px 10px; border-bottom: 1px solid var(--border); margin-bottom: 20px; }
        .brand-logo { width: 32px; height: 32px; background: var(--accent); display: grid; place-items: center; font-weight: 900; clip-path: polygon(25% 0%, 100% 0%, 75% 100%, 0% 100%); }
        .brand-name { font-family: 'Space Grotesk', sans-serif; font-weight: 700; letter-spacing: 1px; font-size: 1.2rem; }
        .profile-card { padding: 15px; background: var(--surface-accent); border: 1px solid var(--border); margin-bottom: 30px; }
        .nav-label { font-size: 10px; text-transform: uppercase; letter-spacing: 2px; color: var(--text-dim); margin: 20px 0 10px 10px; font-weight: 700; }
        .nav-link { display: flex; align-items: center; gap: 12px; padding: 12px 15px; text-decoration: none; color: var(--text-dim); font-weight: 600; font-size: 0.9rem; margin-bottom: 4px; border-left: 4px solid transparent;}
        .nav-link:hover { background: var(--surface-accent); color: var(--text-main); border-left-color: var(--accent); }
        .nav-link.active { background: var(--accent); color: white; border: 1px solid var(--text-main); box-shadow: 4px 4px 0px var(--text-main); transform: translate(-2px, -2px); }
        .nav-link.logout { margin-top: auto; color: var(--danger); border-top: 1px solid var(--border); padding-top: 20px; }

        /* Main Content */
        .content { margin-left: var(--sidebar-w); flex: 1; padding: 60px; position: relative; }
        .content::before { content: ''; position: absolute; inset: 0; background-image: linear-gradient(var(--border) 1px, transparent 1px), linear-gradient(90deg, var(--border) 1px, transparent 1px); background-size: 40px 40px; opacity: 0.15; z-index: -1; }
        
        .header-title { margin-bottom: 40px; }
        .header-title h1 { font-family: 'Space Grotesk', sans-serif; font-size: 2.5rem; text-transform: uppercase; }
        .header-title p { color: var(--text-dim); font-family: 'JetBrains Mono', monospace; margin-top: 5px; }

        /* Module Panels Layout */
        .engine-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 30px; max-width: 1000px; }
        .brutal-card { background: var(--surface); border: 2px solid var(--border); padding: 40px; box-shadow: var(--brutal-shadow); display: flex; flex-direction: column; justify-content: space-between; }
        .brutal-card h2 { font-family: 'Space Grotesk', sans-serif; font-size: 1.5rem; margin-bottom: 15px; display: flex; align-items: center; gap: 10px; }
        .brutal-card p { color: var(--text-dim); font-size: 0.95rem; line-height: 1.6; margin-bottom: 30px; }
        
        /* UI Form Components */
        .btn-action { background: var(--accent); color: white; border: 1px solid white; padding: 16px; font-weight: 700; font-family: 'Space Grotesk', sans-serif; font-size: 1rem; text-transform: uppercase; text-decoration: none; display: flex; align-items: center; justify-content: center; gap: 10px; cursor: pointer; box-shadow: 4px 4px 0px #000; transition: 0.2s; }
        .btn-action:hover { transform: translate(-2px, -2px); box-shadow: 6px 6px 0px #000; background: #536dfe; }
        .btn-action.download-mode { background: #1c1c24; color: var(--text-main); border-color: var(--border); }
        .btn-action.download-mode:hover { background: var(--surface-accent); border-color: var(--accent); }
        
        .file-dropzone { width: 100%; position: relative; margin-bottom: 20px; }
        .file-dropzone input[type="file"] { width: 100%; background: var(--surface-accent); border: 1px dashed var(--border); padding: 20px; color: white; font-family: 'JetBrains Mono', monospace; font-size: 0.85rem; outline: none; cursor: pointer; }
        .file-dropzone input[type="file"]:focus { border-color: var(--accent); }
        
        @media (max-width: 992px) {
            .sidebar { width: 80px; padding: 20px 10px; }
            .brand-name, .nav-label, .nav-link span, .profile-card { display: none; }
            .content { margin-left: 80px; padding: 30px; }
            .engine-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>

    <nav class="sidebar">
        <div class="brand">
            <div class="brand-logo">M</div>
            <span class="brand-name">MY_TUGAS</span>
        </div>

        <div class="profile-card">
            <p style="font-size: 0.7rem; color: var(--text-dim);">OPERATOR SUPER</p>
            <p style="font-weight: 700; font-size: 0.9rem;"><?= htmlspecialchars($username); ?></p>
        </div>

        <p class="nav-label">Kategori</p>
        <a href="dashboard.php" class="nav-link">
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
            <a href="backup.php" class="nav-link active">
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
        <div class="header-title">
            <h1>Database Engine Core</h1>
            <p>CORE_ENGINE // BACKUP_AND_RESTORE_PORTAL</p>
        </div>

        <div class="engine-grid">
            <div class="brutal-card">
                <div>
                    <h2><i class="ph-bold ph-download-simple" style="color: var(--success);"></i> Export SQL Engine</h2>
                    <p>Unduh seluruh struktur data tabel beserta isinya secara instan menjadi satu berkas mentah berekstensi `.sql`. Sangat krusial dilakukan secara berkala demi menghindari hilangnya log data mahasiswa.</p>
                </div>
                <a href="backup.php?action=export" class="btn-action download-mode">
                    <i class="ph-bold ph-file-arrow-down"></i> Generate & Download SQL
                </a>
            </div>

            <div class="brutal-card">
                <div>
                    <h2><i class="ph-bold ph-upload-simple" style="color: var(--danger);"></i> Restore / Import Engine</h2>
                    <p>Unggah file cadangan `.sql` Anda ke server. Mesin akan mengeksekusi instruksi kueri secara massal untuk mengembalikan database ke status cadangan yang Anda pilih.</p>
                </div>
                <form method="POST" enctype="multipart/form-data">
                    <div class="file-dropzone">
                        <input type="file" name="sql_file" accept=".sql" required>
                    </div>
                    <button type="submit" name="submit_import" class="btn-action">
                        <i class="ph-bold ph-keyholder"></i> Eksekusi Pemulihan
                    </button>
                </form>
            </div>
        </div>
    </main>

    <?php if(!empty($status_message)): ?>
    <script>
        Swal.fire({
            icon: '<?= $status_type; ?>',
            title: '<?= $status_message; ?>',
            background: '#0f0f12',
            color: '#fff',
            customClass: {
                popup: 'border: 2px solid var(--border); border-radius: 0px;'
            },
            confirmButtonColor: '#3d5afe'
        });
    </script>
    <?php endif; ?>
</body>
</html>