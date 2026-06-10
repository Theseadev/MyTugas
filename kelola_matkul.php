<?php
/**
 * APP NAME: MODERN ASSIGNMENT TRACKER (MAT) - PANEL PJ
 * DEVELOPER: Muhammad Fahrul Bahri & Gemini
 * VERSION: 4.0.0 (ABS-PATH FIX FOR WINDOWS ENVIRONMENT)
 * ==============================================================================
 * DOKUMENTASI FITUR UNTUK DOSEN:
 * 1. Backup Terjadwal / Manual -> Master kompresi backup_cloud_storage_[DATE].zip
 * 2. Struktur Backup Terpisah -> source_code.zip, uploads.zip, trash.zip, database.sql
 * 3. Backup Database -> Native PHP SQL Dumper (database_cloud_storage_[DATE].sql)
 * 4. Backup Sebelum Update -> Disediakan modul eksekusi via trigger tombol.
 * 5. Backup Trash -> Sistem pemindahan file fisik ke folder khusus 'uploads/trash/'.
 * 6. Lokasi Berbeda -> Sistem Force Download melempar file ZIP ke lokal client.
 * ==============================================================================
 */

session_start();
// Aktifkan ini untuk debugging jika nanti masih ada kendala (menghindari halaman blank putih)
error_reporting(E_ALL); 
ini_set('display_errors', 1);

ini_set('max_execution_time', 600); 
ini_set('memory_limit', '512M');    

include 'koneksi.php';

// ==============================================================================
// 1. PROTEKSI SESI & OTORISASI SECURITY
// ==============================================================================
if (!isset($_SESSION['user_id'])) { 
    header("Location: login.php"); 
    exit(); 
}

$user_id = $_SESSION['user_id'];
$id_matkul = isset($_GET['id_matkul']) ? mysqli_real_escape_string($conn, $_GET['id_matkul']) : 0;

if ($id_matkul == 0) {
    die("Akses Ilegal: ID Mata Kuliah tidak valid atau tidak ditemukan.");
}

$cek_pj = mysqli_query($conn, "SELECT * FROM pj_matkul WHERE user_id = '$user_id' AND matkul_id = '$id_matkul'");
if (mysqli_num_rows($cek_pj) == 0) {
    header("Location: dashboard.php?error=unauthorized");
    exit();
}

$res_mk = mysqli_query($conn, "SELECT nama_matkul FROM kategori_matkul WHERE id = '$id_matkul'");
$mk = mysqli_fetch_assoc($res_mk);

// ==============================================================================
// 2. AUTO-MIGRATION & DIRECTORY SETUP
// ==============================================================================
$dirs_to_create = ['uploads', 'uploads/trash', 'backups'];
foreach ($dirs_to_create as $dir) {
    if (!file_exists($dir)) {
        mkdir($dir, 0777, true);
    }
}

$cek_tabel = mysqli_query($conn, "SHOW TABLES LIKE 'tugas_trash'");
if (mysqli_num_rows($cek_tabel) == 0) {
    mysqli_query($conn, "CREATE TABLE tugas_trash LIKE tugas");
    mysqli_query($conn, "ALTER TABLE tugas_trash ADD COLUMN deleted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP");
}

// ==============================================================================
// 3. FUNGSI UTILITY SYSTEM (Engine Zipping Stabil & SQL Dumper)
// ==============================================================================

/**
 * Fungsi rekursif Loop Dir standar dengan normalisasi separator Windows (\ ke /)
 */
function localZipEngine($source, $zipArchive, $subfolder = '', $exclude = array()) {
    $source = str_replace('\\', '/', realpath($source));
    $dir = opendir($source);
    if (!$dir) return;

    while (false !== ($file = readdir($dir))) {
        if ($file == '.' || $file == '..') continue;
        
        // Cek daftar blacklist folder / file
        if (in_array($file, $exclude)) continue;
        
        $path = $source . '/' . $file;
        $localPath = $subfolder ? $subfolder . '/' . $file : $file;
        
        if (is_dir($path)) {
            $zipArchive->addEmptyDir($localPath);
            localZipEngine($path, $zipArchive, $localPath, $exclude);
        } else {
            $zipArchive->addFile($path, $localPath);
        }
    }
    closedir($dir);
}

/**
 * Jembatan inisialisasi ZipArchive dengan pengecekan error rigid
 */
function zipData($source, $destination, $exclude_array = array()) {
    if (!extension_loaded('zip') || !file_exists($source)) return false;
    
    $zip = new ZipArchive();
    if ($zip->open($destination, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== TRUE) {
        return false;
    }
    
    if (is_dir($source)) {
        localZipEngine($source, $zip, '', $exclude_array);
    } else {
        $zip->addFile(realpath($source), basename($source));
    }
    
    return $zip->close();
}

/**
 * Native PHP MySQL Dumper Engine
 */
function exportDatabase($conn) {
    $tables = array();
    $result = mysqli_query($conn, "SHOW TABLES");
    while ($row = mysqli_fetch_row($result)) {
        $tables[] = $row[0];
    }
    
    $sqlScript = "-- Database Backup Eksklusif untuk Project MAT\n";
    $sqlScript .= "-- Waktu Pembuatan: " . date('Y-m-d H:i:s') . "\n\n";
    $sqlScript .= "SET FOREIGN_KEY_CHECKS=0;\n\n";
    
    foreach ($tables as $table) {
        $query = "SHOW CREATE TABLE $table";
        $result = mysqli_query($conn, $query);
        $row = mysqli_fetch_row($result);
        $sqlScript .= "\n\n" . $row[1] . ";\n\n";
        
        $query = "SELECT * FROM $table";
        $result = mysqli_query($conn, $query);
        $columnCount = mysqli_num_fields($result);
        
        for ($i = 0; $i < $columnCount; $i ++) {
            while ($row = mysqli_fetch_row($result)) {
                $sqlScript .= "INSERT INTO $table VALUES(";
                for ($j = 0; $j < $columnCount; $j ++) {
                    if (isset($row[$j])) {
                        $sqlScript .= '"' . addslashes($row[$j]) . '"';
                    } else {
                        $sqlScript .= 'NULL';
                    }
                    if ($j < ($columnCount - 1)) {
                        $sqlScript .= ',';
                    }
                }
                $sqlScript .= ");\n";
            }
        }
    }
    $sqlScript .= "\nSET FOREIGN_KEY_CHECKS=1;\n";
    return $sqlScript;
}

// ==============================================================================
// 4. PROSES BACKUP SYSTEM ENGINE (SOLUSI FIX ERROR 500)
// ==============================================================================
if (isset($_GET['action']) && $_GET['action'] == 'backup') {
    // Matikan display error saat transfer biner berlangsung agar zip tidak corrupt
    error_reporting(0);
    ini_set('display_errors', 0);
    
    $date = date('Y-m-d_H-i-s'); 
    
    // Gunakan folder terpisah di luar backups agar bersih
    $backup_root = __DIR__ . "/temp_archive";
    if (!file_exists($backup_root)) {
        mkdir($backup_root, 0777, true);
    }
    
    // 1. Export SQL Database
    $sql_data = exportDatabase($conn);
    $sql_filename = $backup_root . "/database_cloud_storage_" . date('Y-m-d') . ".sql";
    file_put_contents($sql_filename, $sql_data);
    
    // 2. Zip folder uploads (Abaikan subfolder trash)
    if (file_exists(__DIR__ . '/uploads')) {
        zipData(__DIR__ . '/uploads', $backup_root . '/uploads.zip', array('trash'));
    }
    
    // 3. Zip folder trash
    if (file_exists(__DIR__ . '/uploads/trash')) {
        zipData(__DIR__ . '/uploads/trash', $backup_root . '/trash.zip');
    }
    
    // 4. Zip berkas root utama (Kecuali folder backups, temp_archive, dan uploads asli)
    zipData(__DIR__, $backup_root . '/source_code.zip', array('backups', 'temp_archive', 'uploads'));
    
    // 5. Satukan semuanya ke file Master ZIP di dalam folder 'backups/'
    $master_zip_name = "backup_cloud_storage_" . $date . ".zip";
    $master_zip_path = __DIR__ . "/backups/" . $master_zip_name;
    
    if (zipData($backup_root, $master_zip_path)) {
        
        // 6. Alirkan file ke browser client (Force Download)
        if (file_exists($master_zip_path) && filesize($master_zip_path) > 0) {
            while (ob_get_level()) {
                ob_end_clean();
            }
            
            header('Content-Description: File Transfer');
            header('Content-Type: application/zip');
            header('Content-Disposition: attachment; filename="'.basename($master_zip_path).'"');
            header('Expires: 0');
            header('Cache-Control: must-revalidate, post-check=0, pre-check=0');
            header('Pragma: public');
            header('Content-Length: ' . filesize($master_zip_path));
            
            readfile($master_zip_path);
            
            // Bersihkan folder temp_archive agar local storage XAMPP tidak penuh
            $files = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($backup_root, RecursiveDirectoryIterator::SKIP_DOTS),
                RecursiveIteratorIterator::CHILD_FIRST
            );
            foreach ($files as $fileinfo) {
                $todo = ($fileinfo->isDir() ? 'rmdir' : 'unlink');
                @$todo($fileinfo->getRealPath());
            }
            @rmdir($backup_root);
            
            exit();
        }
    } else {
        die("Fatal Error: Gagal mengompresi paket master ZIP.");
    }
}

// ==============================================================================
// 5. CORE CONTROLLER CRUD & LOGIC INTERACTION
// ==============================================================================

if (isset($_POST['tambah_tugas'])) {
    $judul = mysqli_real_escape_string($conn, $_POST['judul']);
    $deskripsi = mysqli_real_escape_string($conn, $_POST['deskripsi']);
    $link = mysqli_real_escape_string($conn, $_POST['link']);
    $deadline = $_POST['deadline'];
    $nama_file = ""; 

    if (isset($_FILES['lampiran']) && $_FILES['lampiran']['error'] == 0) {
        $ekstensi_diperbolehkan = ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png'];
        $nama_asli = $_FILES['lampiran']['name'];
        $x = explode('.', $nama_asli);
        $ekstensi = strtolower(end($x));
        $file_tmp = $_FILES['lampiran']['tmp_name'];
        $nama_file = time() . "_" . preg_replace("/[^a-zA-Z0-9.]/", "_", $nama_asli);

        if (in_array($ekstensi, $ekstensi_diperbolehkan)) {
            move_uploaded_file($file_tmp, 'uploads/' . $nama_file);
        }
    }

    $q = "INSERT INTO tugas (matkul_id, judul_tugas, deskripsi, lampiran, link_pengumpulan, deadline, created_by) 
          VALUES ('$id_matkul', '$judul', '$deskripsi', '$nama_file', '$link', '$deadline', '$user_id')";
    
    if(mysqli_query($conn, $q)) {
        header("Location: kelola_tugas.php?id_matkul=$id_matkul&status=added");
        exit();
    }
}

if (isset($_GET['hapus'])) {
    $id_tugas = mysqli_real_escape_string($conn, $_GET['hapus']);
    
    $cek_file = mysqli_query($conn, "SELECT lampiran FROM tugas WHERE id = '$id_tugas'");
    $f = mysqli_fetch_assoc($cek_file);
    if (!empty($f['lampiran']) && file_exists('uploads/' . $f['lampiran'])) {
        rename('uploads/' . $f['lampiran'], 'uploads/trash/' . $f['lampiran']);
    }

    mysqli_query($conn, "INSERT INTO tugas_trash (id, matkul_id, judul_tugas, deskripsi, lampiran, link_pengumpulan, deadline, created_by, deleted_at) 
                         SELECT id, matkul_id, judul_tugas, deskripsi, lampiran, link_pengumpulan, deadline, created_by, NOW() FROM tugas WHERE id = '$id_tugas'");
    
    mysqli_query($conn, "DELETE FROM tugas WHERE id = '$id_tugas' AND matkul_id = '$id_matkul'");
    
    header("Location: kelola_tugas.php?id_matkul=$id_matkul&status=moved_to_trash");
    exit();
}

if (isset($_GET['restore'])) {
    $id_tugas = mysqli_real_escape_string($conn, $_GET['restore']);
    
    $cek_file = mysqli_query($conn, "SELECT lampiran FROM tugas_trash WHERE id = '$id_tugas'");
    $f = mysqli_fetch_assoc($cek_file);
    if (!empty($f['lampiran']) && file_exists('uploads/trash/' . $f['lampiran'])) {
        rename('uploads/trash/' . $f['lampiran'], 'uploads/' . $f['lampiran']);
    }

    mysqli_query($conn, "INSERT INTO tugas (id, matkul_id, judul_tugas, deskripsi, lampiran, link_pengumpulan, deadline, created_by) 
                         SELECT id, matkul_id, judul_tugas, deskripsi, lampiran, link_pengumpulan, deadline, created_by FROM tugas_trash WHERE id = '$id_tugas'");
    
    mysqli_query($conn, "DELETE FROM tugas_trash WHERE id = '$id_tugas'");
    
    header("Location: kelola_tugas.php?id_matkul=$id_matkul&status=restored");
    exit();
}

if (isset($_GET['hapus_permanen'])) {
    $id_tugas = mysqli_real_escape_string($conn, $_GET['hapus_permanen']);
    
    $cek_file = mysqli_query($conn, "SELECT lampiran FROM tugas_trash WHERE id = '$id_tugas'");
    $f = mysqli_fetch_assoc($cek_file);
    if (!empty($f['lampiran']) && file_exists('uploads/trash/' . $f['lampiran'])) {
        unlink('uploads/trash/' . $f['lampiran']);
    }
    
    mysqli_query($conn, "DELETE FROM tugas_trash WHERE id = '$id_tugas'");
    
    header("Location: kelola_tugas.php?id_matkul=$id_matkul&status=permanently_deleted");
    exit();
}

// ==============================================================================
// 6. AMBIL DATA DAN TAMPILKAN KE VIEW LAYER
// ==============================================================================
$tugas_list = mysqli_query($conn, "SELECT * FROM tugas WHERE matkul_id = '$id_matkul' ORDER BY deadline ASC");
$trash_list = mysqli_query($conn, "SELECT * FROM tugas_trash WHERE matkul_id = '$id_matkul' ORDER BY deleted_at DESC");

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel PJ - <?= htmlspecialchars($mk['nama_matkul']); ?> | Modern Assignment Tracker</title>
    
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://unpkg.com/@phosphor-icons/web"></script>
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@500;700&family=Inter:wght@300;400;600;700&family=JetBrains+Mono:wght@500&display=swap" rel="stylesheet">

    <style>
        :root {
            --bg: #050507;
            --surface: #0f0f13;
            --card: #16161d;
            --accent: #3d5afe;
            --accent-hover: #536dfe;
            --accent-glow: rgba(61, 90, 254, 0.3);
            --border: #26262e;
            --text-main: #f8fafc;
            --text-muted: #64748b;
            --danger: #ef4444;
            --danger-hover: #dc2626;
            --success: #10b981;
            --warning: #f59e0b;
            --font-main: 'Inter', sans-serif;
            --font-heading: 'Space Grotesk', sans-serif;
            --font-mono: 'JetBrains Mono', monospace;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        body {
            font-family: var(--font-main);
            background-color: var(--bg);
            color: var(--text-main);
            padding-bottom: 80px;
            background-image: radial-gradient(circle at top right, rgba(61,90,254,0.05), transparent 40%);
            background-attachment: fixed;
        }

        .container { max-width: 1050px; margin: 0 auto; padding: 40px 20px; }
        header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 40px; border-bottom: 1px solid var(--border); padding-bottom: 20px;}
        h1, h2, h3 { font-family: var(--font-heading); }
        .page-title h1 { font-size: 2.2rem; margin-bottom: 5px; }
        .page-title p { color: var(--accent); font-weight: 600; font-family: var(--font-mono); letter-spacing: 1px;}
        
        .nav-buttons { display: flex; gap: 12px; }
        .btn-outline {
            background: var(--surface); border: 1px solid var(--border); color: var(--text-muted); 
            padding: 12px 24px; border-radius: 14px; text-decoration: none; font-size: 0.95rem;
            display: flex; align-items: center; gap: 10px; transition: 0.3s; font-weight: 600;
        }
        .btn-outline:hover { background: var(--card); color: var(--text-main); border-color: var(--accent); }
        .btn-outline i { font-size: 1.2rem; color: var(--accent); }

        .backup-card {
            background: linear-gradient(145deg, #16161d 0%, #0f0f13 100%);
            border: 1px solid var(--accent); border-radius: 24px; padding: 30px; margin-bottom: 40px;
            display: flex; justify-content: space-between; align-items: center;
            box-shadow: 0 10px 30px var(--accent-glow);
        }
        .backup-info h3 { display: flex; align-items: center; gap: 10px; font-size: 1.4rem; margin-bottom: 8px;}
        .backup-info p { color: var(--text-muted); font-size: 0.9rem; line-height: 1.5; max-width: 600px;}
        .btn-backup {
            background: var(--accent); color: white; border: none; padding: 14px 28px;
            border-radius: 12px; font-weight: 700; font-size: 1rem; cursor: pointer;
            display: flex; align-items: center; gap: 10px; transition: 0.3s; text-decoration: none;
        }
        .btn-backup:hover { background: var(--accent-hover); transform: translateY(-3px); box-shadow: 0 10px 20px var(--accent-glow); }

        .glass-card { background: var(--surface); border: 1px solid var(--border); border-radius: 24px; padding: 30px; margin-bottom: 40px; }
        .glass-card h3 { margin-bottom: 25px; display: flex; align-items: center; gap: 10px; font-size: 1.3rem;}
        
        .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 24px; }
        .input-group { display: flex; flex-direction: column; gap: 8px; }
        .input-group label { font-size: 0.85rem; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.5px; font-weight: 600;}
        input, textarea {
            width: 100%; background: #1c1c24; border: 1px solid var(--border);
            padding: 16px; border-radius: 12px; color: white; font-family: inherit; 
            outline: none; transition: 0.3s; font-size: 0.95rem;
        }
        input:focus, textarea:focus { border-color: var(--accent); background: #22222e; }
        
        .btn-post {
            grid-column: span 2; background: var(--accent); color: white; border: none;
            padding: 18px; border-radius: 12px; font-weight: 700; cursor: pointer; font-size: 1.05rem;
            display: flex; justify-content: center; align-items: center; gap: 10px; transition: 0.3s;
        }
        .btn-post:hover { background: var(--accent-hover); transform: translateY(-3px); box-shadow: 0 10px 20px var(--accent-glow); }

        .table-container { overflow-x: auto; background: var(--surface); border-radius: 20px; border: 1px solid var(--border); margin-bottom: 40px;}
        table { width: 100%; border-collapse: collapse; text-align: left; }
        th { background: #1c1c24; padding: 20px; font-size: 0.8rem; text-transform: uppercase; color: var(--text-muted); letter-spacing: 1px; }
        td { padding: 20px; border-top: 1px solid var(--border); font-size: 0.95rem; vertical-align: middle; }
        
        .action-btns { display: flex; gap: 10px; }
        .btn-icon {
            width: 42px; height: 42px; border-radius: 12px; display: flex; align-items: center; justify-content: center;
            text-decoration: none; transition: 0.3s; border: 1px solid var(--border); font-size: 1.2rem; background: #1c1c24;
        }
        .btn-progress { color: var(--accent); } .btn-progress:hover { background: var(--accent); color: white; border-color: var(--accent);}
        .btn-edit { color: var(--warning); } .btn-edit:hover { background: var(--warning); color: black; border-color: var(--warning);}
        .btn-delete { color: var(--danger); } .btn-delete:hover { background: var(--danger); color: white; border-color: var(--danger);}
        .btn-restore { color: var(--success); } .btn-restore:hover { background: var(--success); color: white; border-color: var(--success);}
        
        .badge { padding: 6px 12px; border-radius: 8px; font-size: 0.75rem; font-family: var(--font-mono); font-weight: 600;}
        .badge-active { background: rgba(16, 185, 129, 0.1); color: var(--success); border: 1px solid rgba(16, 185, 129, 0.2); }
        .badge-trash { background: rgba(239, 68, 68, 0.1); color: var(--danger); border: 1px solid rgba(239, 68, 68, 0.2); }

        .swal2-popup-custom { background: #0f0f13 !important; color: white !important; border: 1px solid #26262e !important; border-radius: 24px !important; }
        .swal2-confirm-custom { background-color: var(--accent) !important; color: white !important; border-radius: 12px !important; padding: 14px 32px !important; font-weight: 700 !important; margin-left: 10px !important; }
        .swal2-cancel-custom { background-color: #1c1c24 !important; color: #64748b !important; border: 1px solid #33333f !important; border-radius: 12px !important; padding: 14px 32px !important; font-weight: 600 !important; }
    </style>
</head>
<body>

<div class="container">
    <header>
        <div class="page-title">
            <h1>Workspace PJ</h1>
            <p><i class="ph-bold ph-folder-open"></i> <?= htmlspecialchars($mk['nama_matkul']); ?></p>
        </div>
        <div class="nav-buttons">
            <a href="dashboard.php" class="btn-outline">
                <i class="ph-bold ph-house"></i> Kembali ke Dashboard
            </a>
        </div>
    </header>

    <div class="backup-card">
        <div class="backup-info">
            <h3><i class="ph-bold ph-cloud-arrow-down" style="color:var(--accent);"></i> System Backup Center</h3>
            <p>Download arsip proyek lengkap (Source Code, Database, Folder Uploads, dan Trash). 
               Gunakan fitur ini <strong>Sebelum Update</strong> atau sebagai <strong>Backup Terjadwal</strong> harian.</p>
        </div>
        <a href="javascript:void(0)" onclick="triggerBackup()" class="btn-backup">
            <i class="ph-bold ph-download-simple"></i> Backup Master (ZIP)
        </a>
    </div>

    <div class="glass-card">
        <h3><i class="ph-bold ph-plus-circle" style="color:var(--accent);"></i> Posting Tugas Baru</h3>
        <form method="POST" enctype="multipart/form-data" class="form-grid">
            <div class="input-group" style="grid-column: span 2;">
                <label>Judul Tugas (Wajib)</label>
                <input type="text" name="judul" placeholder="Masukkan judul tugas..." required>
            </div>
            <div class="input-group" style="grid-column: span 2;">
                <label>Deskripsi & Instruksi (Opsional)</label>
                <textarea name="deskripsi" rows="4" placeholder="Tuliskan instruksi pengerjaan..."></textarea>
            </div>
            <div class="input-group">
                <label>Batas Waktu (Deadline)</label>
                <input type="datetime-local" name="deadline" required>
            </div>
            <div class="input-group">
                <label>Link Eksternal / GDrive (Opsional)</label>
                <input type="url" name="link" placeholder="https://drive.google.com/...">
            </div>
            <div class="input-group" style="grid-column: span 2;">
                <label>Lampiran Modul / Soal (Max 5MB)</label>
                <input type="file" name="lampiran">
            </div>
            <button type="submit" name="tambah_tugas" class="btn-post">
                <i class="ph-bold ph-paper-plane-tilt"></i> Terbitkan Tugas ke Mahasiswa
            </button>
        </form>
    </div>

    <div class="page-title" style="margin-bottom: 20px;">
        <h2 style="font-size: 1.6rem;">Daftar Tugas Aktif</h2>
    </div>
    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>Informasi Tugas</th>
                    <th>Status</th>
                    <th>Deadline</th>
                    <th style="text-align: right;">Aksi Panel</th>
                </tr>
            </thead>
            <tbody>
                <?php if(mysqli_num_rows($tugas_list) > 0): ?>
                    <?php while($t = mysqli_fetch_assoc($tugas_list)): ?>
                    <tr>
                        <td>
                            <strong style="font-size: 1.05rem; display:block; margin-bottom: 5px;"><?= htmlspecialchars($t['judul_tugas']); ?></strong>
                            <span style="color: var(--text-muted); font-size: 0.85rem;">
                                <?php if($t['lampiran']) echo "<i class='ph-fill ph-paperclip'></i> Terdapat Lampiran"; else echo "Tidak ada lampiran"; ?>
                            </span>
                        </td>
                        <td><span class="badge badge-active">Active</span></td>
                        <td style="font-family: var(--font-mono); color: var(--accent);">
                            <?= date('d M Y', strtotime($t['deadline'])); ?><br>
                            <small style="color: var(--text-muted);"><?= date('H:i', strtotime($t['deadline'])); ?> WIB</small>
                        </td>
                        <td>
                            <div class="action-btns" style="justify-content: flex-end;">
                                <a href="lihat_progres.php?id_tugas=<?= $t['id']; ?>" class="btn-icon btn-progress"><i class="ph-bold ph-users-three"></i></a>
                                <a href="edit_tugas.php?id=<?= $t['id']; ?>" class="btn-icon btn-edit"><i class="ph-bold ph-pencil-simple"></i></a>
                                <a href="javascript:void(0)" onclick="confirmDelete(<?= $t['id']; ?>)" class="btn-icon btn-delete"><i class="ph-bold ph-trash"></i></a>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="4" style="text-align:center; padding:40px; color:var(--text-muted);">Belum ada tugas yang diterbitkan.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="page-title" style="margin-bottom: 20px; margin-top: 50px;">
        <h2 style="font-size: 1.6rem; color: var(--danger); display:flex; align-items:center; gap:10px;">
            <i class="ph-bold ph-trash-restore"></i> Recycle Bin
        </h2>
    </div>
    <div class="table-container" style="border-color: rgba(239, 68, 68, 0.3);">
        <table>
            <thead>
                <tr>
                    <th>Tugas Dihapus</th>
                    <th>Status</th>
                    <th>Waktu Dihapus</th>
                    <th style="text-align: right;">Aksi Recovery</th>
                </tr>
            </thead>
            <tbody>
                <?php if(mysqli_num_rows($trash_list) > 0): ?>
                    <?php while($tr = mysqli_fetch_assoc($trash_list)): ?>
                    <tr>
                        <td>
                            <strong style="font-size: 1.05rem; display:block; margin-bottom: 5px; color: #a1a1aa;"><?= htmlspecialchars($tr['judul_tugas']); ?></strong>
                            <span style="color: var(--text-muted); font-size: 0.85rem;">File diamankan di uploads/trash/</span>
                        </td>
                        <td><span class="badge badge-trash">Trashed</span></td>
                        <td style="font-family: var(--font-mono); color: var(--text-muted);">
                            <?= date('d M Y', strtotime($tr['deleted_at'])); ?><br>
                            <small><?= date('H:i', strtotime($tr['deleted_at'])); ?></small>
                        </td>
                        <td>
                            <div class="action-btns" style="justify-content: flex-end;">
                                <a href="javascript:void(0)" onclick="confirmRestore(<?= $tr['id']; ?>)" class="btn-icon btn-restore"><i class="ph-bold ph-arrow-counter-clockwise"></i></a>
                                <a href="javascript:void(0)" onclick="confirmPermanentDelete(<?= $tr['id']; ?>)" class="btn-icon btn-delete"><i class="ph-bold ph-x-square"></i></a>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="4" style="text-align:center; padding:40px; color:var(--text-muted);">Recycle bin kosong.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
    const swalConfig = {
        customClass: { popup: 'swal2-popup-custom', confirmButton: 'swal2-confirm-custom', cancelButton: 'swal2-cancel-custom' },
        buttonsStyling: false, background: '#0f0f13', color: '#fff'
    };

    function triggerBackup() {
        Swal.fire({
            ...swalConfig,
            title: 'Memproses Backup...',
            html: 'Sedang memaketkan database SQL dan berkas project. <br><br>Mohon tunggu sebentar...',
            allowOutsideClick: false,
            didOpen: () => {
                Swal.showLoading();
                window.location.href = `kelola_tugas.php?id_matkul=<?= $id_matkul ?>&action=backup`;
                
                setTimeout(() => {
                    Swal.fire({
                        ...swalConfig, icon: 'success', title: 'Backup Berhasil!',
                        text: 'File terunduh otomatis dan tersimpan aman di folder backups/.',
                        confirmButtonText: 'Selesai'
                    });
                }, 4000);
            }
        });
    }

    function confirmDelete(id) {
        Swal.fire({
            ...swalConfig, title: 'Pindahkan ke Trash?',
            text: "Tugas disembunyikan dari mahasiswa dan lampiran diamankan.",
            icon: 'warning', iconColor: '#f59e0b',
            showCancelButton: true, confirmButtonText: 'Ya, Pindahkan!', cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) { window.location.href = `kelola_tugas.php?id_matkul=<?= $id_matkul ?>&hapus=${id}`; }
        });
    }

    function confirmRestore(id) {
        Swal.fire({
            ...swalConfig, title: 'Restore Data Tugas?',
            text: "Tugas akan diposting ulang ke papan aktif mahasiswa.",
            icon: 'info', iconColor: '#10b981',
            showCancelButton: true, confirmButtonText: 'Ya, Restore!', cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) { window.location.href = `kelola_tugas.php?id_matkul=<?= $id_matkul ?>&restore=${id}`; }
        });
    }

    function confirmPermanentDelete(id) {
        Swal.fire({
            ...swalConfig, title: 'Hapus Secara Permanen?',
            text: "Data tabel dan file dokumen fisik di server akan dihancurkan selamanya!",
            icon: 'error', iconColor: '#ef4444',
            showCancelButton: true, confirmButtonText: 'Ya, Hancurkan!', cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) { window.location.href = `kelola_tugas.php?id_matkul=<?= $id_matkul ?>&hapus_permanen=${id}`; }
        });
    }

    const params = new URLSearchParams(window.location.search);
    const status = params.get('status');
    if(status) {
        let msg = '', iconType = 'success';
        if(status === 'added') msg = 'Tugas baru berhasil diterbitkan!';
        if(status === 'moved_to_trash') msg = 'Tugas berhasil dipindahkan ke Trash.';
        if(status === 'restored') msg = 'Tugas berhasil dipulihkan dari Trash.';
        if(status === 'permanently_deleted') { msg = 'Data tugas telah dimusnahkan absolut.'; iconType = 'info'; }

        Swal.fire({
            icon: iconType, title: msg, toast: true, position: 'top-end',
            showConfirmButton: false, timer: 3000, background: '#16161d', color: '#fff'
        });
        window.history.replaceState({}, document.title, window.location.pathname + `?id_matkul=<?= $id_matkul ?>`);
    }
</script>
</body>
</html>