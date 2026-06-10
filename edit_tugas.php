<?php
/**
 * APP NAME: MODERN ASSIGNMENT TRACKER (MAT) - EDIT TUGAS
 * THEME: CYBER-NOIR / DARK BLUE
 */
session_start();
include 'koneksi.php';

// Proteksi Session
if (!isset($_SESSION['user_id'])) { 
    header("Location: login.php"); 
    exit(); 
}

$user_id = $_SESSION['user_id'];
$id_tugas = mysqli_real_escape_string($conn, $_GET['id']);

// 1. AMBIL DATA TUGAS & VALIDASI AKSES PJ
$query_tugas = mysqli_query($conn, "SELECT * FROM tugas WHERE id = '$id_tugas'");
$data = mysqli_fetch_assoc($query_tugas);

// Jika tugas tidak ada atau yang akses bukan pembuatnya
if (!$data || $data['created_by'] != $user_id) {
    header("Location: dashboard.php?error=no_access");
    exit();
}

$id_matkul = $data['matkul_id'];

// 2. PROSES UPDATE
if (isset($_POST['update_tugas'])) {
    $judul = mysqli_real_escape_string($conn, $_POST['judul']);
    $deskripsi = mysqli_real_escape_string($conn, $_POST['deskripsi']);
    $link = mysqli_real_escape_string($conn, $_POST['link']);
    $deadline = $_POST['deadline'];

    $update_query = "UPDATE tugas SET 
                     judul_tugas = '$judul', 
                     deskripsi = '$deskripsi', 
                     link_pengumpulan = '$link', 
                     deadline = '$deadline' 
                     WHERE id = '$id_tugas'";

    if (mysqli_query($conn, $update_query)) {
        header("Location: kelola_tugas.php?id_matkul=$id_matkul&status=updated");
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Tugas | Modern Tracker</title>
    
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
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
            --warning: #f59e0b;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Inter', sans-serif;
            background-color: var(--bg);
            color: var(--text-main);
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            padding: 20px;
        }

        .container {
            width: 100%;
            max-width: 600px;
        }

        header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }

        h2 { font-family: 'Space Grotesk', sans-serif; font-size: 1.8rem; }

        /* FIXED DASHBOARD/BATAL BUTTON (Sesuai Screenshot) */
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

        .back-btn:hover {
            background: #16161d;
            color: #f8fafc;
            border-color: #3d5afe;
        }

        .back-btn i {
            font-size: 1.2rem;
            color: #3d5afe; 
        }

        /* FORM STYLING */
        .glass-card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 24px;
            padding: 35px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.4);
        }

        .input-group { margin-bottom: 25px; }
        .input-group label { 
            display: block; 
            font-size: 0.75rem; 
            color: var(--text-muted); 
            margin-bottom: 10px; 
            text-transform: uppercase; 
            letter-spacing: 1px;
            font-weight: 700;
        }

        input, textarea {
            width: 100%;
            background: #1c1c24;
            border: 1px solid var(--border);
            padding: 15px;
            border-radius: 14px;
            color: white;
            font-family: inherit;
            outline: none;
            transition: 0.3s;
        }

        input:focus, textarea:focus {
            border-color: var(--accent);
            background: #22222e;
            box-shadow: 0 0 15px var(--accent-glow);
        }

        .btn-save {
            width: 100%;
            background: var(--accent);
            color: white;
            border: none;
            padding: 18px;
            border-radius: 14px;
            font-weight: 700;
            cursor: pointer;
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 12px;
            transition: 0.3s;
            font-size: 1rem;
            margin-top: 10px;
        }

        .btn-save:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 25px var(--accent-glow);
            background: #4d69ff;
        }

        /* SweetAlert Custom Styles */
        .swal2-popup-custom {
            background: #0f0f13 !important;
            color: white !important;
            border: 1px solid #26262e !important;
            border-radius: 24px !important;
        }
    </style>
</head>
<body>

<div class="container">
    <header>
        <h2>Edit Tugas</h2>
        <a href="kelola_tugas.php?id_matkul=<?= $id_matkul; ?>" class="back-btn">
            <i class="ph ph-x-circle"></i> Batal
        </a>
    </header>

    <div class="glass-card">
        <form method="POST">
            <div class="input-group">
                <label>Judul Tugas</label>
                <input type="text" name="judul" value="<?= htmlspecialchars($data['judul_tugas']); ?>" required>
            </div>

            <div class="input-group">
                <label>Deskripsi</label>
                <textarea name="deskripsi" rows="5" placeholder="Jelaskan instruksi tugas..."><?= htmlspecialchars($data['deskripsi']); ?></textarea>
            </div>

            <div class="input-group">
                <label>Link Pengumpulan</label>
                <input type="text" name="link" value="<?= htmlspecialchars($data['link_pengumpulan']); ?>" placeholder="https://...">
            </div>

            <div class="input-group">
                <label>Batas Waktu (Deadline)</label>
                <input type="datetime-local" name="deadline" value="<?= date('Y-m-d\TH:i', strtotime($data['deadline'])); ?>" required>
            </div>

            <button type="submit" name="update_tugas" class="btn-save">
                <i class="ph-bold ph-floppy-disk"></i> Simpan Perubahan
            </button>
        </form>
    </div>
</div>

<script>
    // Konfirmasi sebelum batal (Opsional tapi bagus untuk User Experience)
    document.querySelector('.back-btn').addEventListener('click', function(e) {
        e.preventDefault();
        const targetUrl = this.getAttribute('href');
        
        Swal.fire({
            title: 'Batalkan Edit?',
            text: "Perubahan yang belum disimpan akan hilang.",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Ya, Batal',
            cancelButtonText: 'Tetap di Sini',
            reverseButtons: true,
            customClass: {
                popup: 'swal2-popup-custom',
                confirmButton: 'swal2-confirm-btn',
                cancelButton: 'swal2-cancel-btn'
            }
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.href = targetUrl;
            }
        });
    });
</script>

<style>
    /* Custom style untuk button SweetAlert di file ini */
    .swal2-confirm-btn {
        background-color: #ef4444 !important; /* Merah untuk batal */
        color: white !important;
        border-radius: 12px !important;
        padding: 12px 25px !important;
        margin-left: 10px !important;
        font-weight: 700 !important;
    }
    .swal2-cancel-btn {
        background-color: #1c1c24 !important;
        color: #64748b !important;
        border: 1px solid #33333f !important;
        border-radius: 12px !important;
        padding: 12px 25px !important;
        font-weight: 600 !important;
    }
</style>

</body>
</html>