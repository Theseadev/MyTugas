<?php
/**
 * APP NAME: MODERN ASSIGNMENT TRACKER (MAT)
 * THEME: CYBER-NOIR / DARK BLUE
 * LOGIC: PHP 8+ COMPATIBLE
 */
session_start();
include 'koneksi.php';

// Proteksi Session
if (!isset($_SESSION['user_id'])) { 
    header("Location: login.php"); 
    exit(); 
}

$user_id = $_SESSION['user_id'];

// 1. LOGIKA UPDATE STATUS TUGAS (SWEETALERT REDIRECT)
if (isset($_GET['selesai'])) {
    $tugas_id = mysqli_real_escape_string($conn, $_GET['selesai']);
    
    // Validasi double insert
    $cek = mysqli_query($conn, "SELECT * FROM tugas_selesai WHERE tugas_id = '$tugas_id' AND user_id = '$user_id'");
    if (mysqli_num_rows($cek) == 0) {
        $insert = mysqli_query($conn, "INSERT INTO tugas_selesai (tugas_id, user_id) VALUES ('$tugas_id', '$user_id')");
        if($insert) {
            header("Location: daftar_tugas.php?status=completed");
            exit();
        }
    }
}

// 2. QUERY STATISTIK (UNTUK PROGRESS BAR)
$q_total = mysqli_query($conn, "SELECT COUNT(*) as total FROM tugas");
$total_tugas = mysqli_fetch_assoc($q_total)['total'] ?? 0;

$q_done = mysqli_query($conn, "SELECT COUNT(*) as done FROM tugas_selesai WHERE user_id = '$user_id'");
$done_tugas = mysqli_fetch_assoc($q_done)['done'] ?? 0;

$persentase = ($total_tugas > 0) ? round(($done_tugas / $total_tugas) * 100) : 0;

// 3. AMBIL DATA TUGAS
$query = "SELECT tugas.*, kategori_matkul.nama_matkul, users.username AS nama_pj, tugas_selesai.id AS sudah_selesai
          FROM tugas
          JOIN kategori_matkul ON tugas.matkul_id = kategori_matkul.id
          JOIN users ON tugas.created_by = users.id
          LEFT JOIN tugas_selesai ON tugas.id = tugas_selesai.tugas_id AND tugas_selesai.user_id = '$user_id'
          ORDER BY tugas.deadline ASC";

$result = mysqli_query($conn, $query);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Tugas | Academic Dashboard</title>
    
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
            --danger: #ef4444;
            --success: #10b981;
            --warning: #f59e0b;
        }

        /* Base Styling */
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Inter', sans-serif;
            background-color: var(--bg);
            color: var(--text-main);
            line-height: 1.6;
            overflow-x: hidden;
            padding-bottom: 100px;
        }

        .container {
            max-width: 900px;
            margin: 0 auto;
            padding: 40px 20px;
        }

        h1, h2, h3 { font-family: 'Space Grotesk', sans-serif; }
        
        ::-webkit-scrollbar { width: 6px; }
        ::-webkit-scrollbar-track { background: var(--bg); }
        ::-webkit-scrollbar-thumb { background: var(--border); border-radius: 10px; }

        /* HEADER SECTION */
        header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }

        .brand h2 {
            font-size: 1.8rem;
            background: linear-gradient(90deg, #fff, var(--accent));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .back-btn {
            background: var(--surface);
            border: 1px solid var(--border);
            color: var(--text-muted);
            padding: 10px 18px;
            border-radius: 12px;
            text-decoration: none;
            font-size: 0.85rem;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: 0.3s;
        }

        .back-btn:hover {
            color: white;
            border-color: var(--accent);
            box-shadow: 0 0 15px var(--accent-glow);
        }

        /* PROGRESS SECTION */
        .stats-panel {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 20px;
            padding: 25px;
            margin-bottom: 35px;
        }

        .stats-header {
            display: flex;
            justify-content: space-between;
            margin-bottom: 15px;
        }

        .stats-label { font-size: 0.9rem; font-weight: 600; }
        .stats-value { color: var(--accent); font-family: 'JetBrains Mono', monospace; }

        .progress-bar-bg {
            height: 10px;
            background: var(--border);
            border-radius: 10px;
            overflow: hidden;
        }

        .progress-bar-fill {
            height: 100%;
            background: linear-gradient(90deg, var(--accent), #7c4dff);
            width: <?= $persentase ?>%;
            box-shadow: 0 0 10px var(--accent);
            transition: width 1s ease-in-out;
        }

        /* SEARCH & TABS */
        .controls {
            display: grid;
            grid-template-columns: 1fr auto;
            gap: 15px;
            margin-bottom: 25px;
        }

        .search-wrapper { position: relative; }
        .search-wrapper i {
            position: absolute; left: 15px; top: 50%;
            transform: translateY(-50%); color: var(--text-muted);
        }

        .search-input {
            width: 100%;
            background: var(--surface);
            border: 1px solid var(--border);
            padding: 12px 12px 12px 45px;
            border-radius: 12px;
            color: white;
            outline: none;
            transition: 0.3s;
        }

        .search-input:focus { border-color: var(--accent); }

        .filter-tabs {
            display: flex;
            background: var(--surface);
            padding: 5px;
            border-radius: 12px;
            border: 1px solid var(--border);
        }

        .tab-btn {
            padding: 8px 16px;
            border-radius: 8px;
            border: none;
            background: transparent;
            color: var(--text-muted);
            font-size: 0.85rem;
            cursor: pointer;
            transition: 0.3s;
        }

        .tab-btn.active { background: var(--accent); color: white; }

        /* CARDS */
        .card-list { display: grid; gap: 20px; }

        .card {
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 20px;
            padding: 25px;
            transition: 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            animation: slideUp 0.5s ease forwards;
        }

        @keyframes slideUp {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .card:hover {
            border-color: var(--accent);
            box-shadow: 0 15px 35px rgba(0,0,0,0.4);
        }

        .card.done-state {
            opacity: 0.6;
            filter: grayscale(0.5);
            display: none; 
        }

        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 15px;
        }

        .matkul-tag {
            background: rgba(61, 90, 254, 0.1);
            color: var(--accent);
            padding: 4px 14px;
            border-radius: 30px;
            font-size: 0.7rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1px;
            font-family: 'JetBrains Mono', monospace;
        }

        .title { font-size: 1.3rem; font-weight: 700; margin-bottom: 10px; }
        .description { color: var(--text-muted); font-size: 0.95rem; margin-bottom: 20px; }

        .attachment-link {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            background: rgba(0,0,0,0.2);
            padding: 12px 16px;
            border-radius: 12px;
            text-decoration: none;
            color: var(--text-main);
            font-size: 0.85rem;
            margin-bottom: 20px;
            border: 1px solid var(--border);
            transition: 0.3s;
        }

        .attachment-link:hover { border-color: var(--text-muted); }
        .attachment-link img { width: 40px; height: 40px; object-fit: cover; border-radius: 6px; }

        .meta-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
            gap: 15px;
            padding: 20px 0;
            border-top: 1px solid var(--border);
            border-bottom: 1px solid var(--border);
            margin-bottom: 20px;
        }

        .meta-box label { display: block; font-size: 0.65rem; color: var(--text-muted); text-transform: uppercase; margin-bottom: 5px; }
        .meta-box p { font-size: 0.9rem; font-weight: 600; }

        .btn-action {
            width: 100%; padding: 14px; border-radius: 12px; border: none;
            font-weight: 700; cursor: pointer; transition: 0.3s;
            display: flex; justify-content: center; align-items: center; gap: 10px;
            font-size: 0.9rem;
        }

        .btn-finish { background: var(--accent); color: white; box-shadow: 0 4px 15px var(--accent-glow); }
        .btn-finish:hover { transform: translateY(-2px); background: #2a45e2; }
        .btn-completed { background: var(--border); color: var(--success); cursor: default; }

        /* SWEETALERT PREMIUM CSS (FIXED CONTRAST) */
        .swal2-popup-custom {
            background: var(--surface) !important;
            color: var(--text-main) !important;
            border: 1px solid var(--border) !important;
            border-radius: 24px !important;
        }
        .swal2-title-custom { color: white !important; font-family: 'Space Grotesk', sans-serif !important; }

        .swal2-confirm-custom {
            background-color: var(--accent) !important;
            color: white !important;
            border-radius: 12px !important;
            padding: 12px 30px !important;
            font-family: 'Inter', sans-serif !important;
            font-weight: 700 !important;
            margin-left: 10px !important;
            cursor: pointer;
        }

        .swal2-cancel-custom {
            background-color: #1c1c24 !important;
            color: #94a3b8 !important;
            border: 1px solid var(--border) !important;
            border-radius: 12px !important;
            padding: 12px 30px !important;
            font-family: 'Inter', sans-serif !important;
            font-weight: 600 !important;
            cursor: pointer;
            transition: 0.3s;
        }

        .swal2-cancel-custom:hover {
            background-color: #262633 !important;
            color: white !important;
            border-color: var(--text-muted) !important;
        }

        @media (max-width: 600px) {
            .controls { grid-template-columns: 1fr; }
            .filter-tabs { justify-content: space-between; }
        }
    </style>
</head>
<body>

<div class="container">
    <header>
        <div class="brand">
            <h2>Track Your Task</h2>
            <p style="color: var(--text-muted); font-size: 0.8rem;">Daftar tugas terpusat untuk mahasiswa.</p>
        </div>
        <a href="dashboard.php" class="back-btn">
            <i class="ph-bold ph-house-line"></i> Dashboard
        </a>
    </header>

    <section class="stats-panel">
        <div class="stats-header">
            <span class="stats-label">Progres Belajar</span>
            <span class="stats-value"><?= $persentase ?>% Selesai</span>
        </div>
        <div class="progress-bar-bg">
            <div class="progress-bar-fill"></div>
        </div>
        <p style="margin-top:15px; font-size: 0.75rem; color: var(--text-muted);">
            Kamu menyelesaikan <strong><?= $done_tugas ?></strong> dari <strong><?= $total_tugas ?></strong> tugas. Keep going!
        </p>
    </section>

    <div class="controls">
        <div class="search-wrapper">
            <i class="ph-bold ph-magnifying-glass"></i>
            <input type="text" id="searchInput" class="search-input" placeholder="Cari judul atau matkul...">
        </div>
        <div class="filter-tabs">
            <button class="tab-btn active" onclick="filterTasks('active', this)">Aktif</button>
            <button class="tab-btn" onclick="filterTasks('done', this)">Selesai</button>
        </div>
    </div>

    <div class="card-list" id="taskContainer">
        <?php if(mysqli_num_rows($result) > 0): ?>
            <?php while($row = mysqli_fetch_assoc($result)): 
                $is_done = $row['sudah_selesai'] ? true : false;
                $deadline_raw = $row['deadline'];
                $deadline_fmt = date('d F Y, H:i', strtotime($deadline_raw));
            ?>
                <div class="card <?= $is_done ? 'done-state' : 'active-state'; ?>" 
                     data-title="<?= strtolower($row['judul_tugas']); ?>" 
                     data-matkul="<?= strtolower($row['nama_matkul']); ?>">
                    
                    <div class="card-header">
                        <span class="matkul-tag"><?= $row['nama_matkul']; ?></span>
                        <?php if(!$is_done): ?>
                            <span class="countdown-badge" style="font-size: 0.7rem; color: var(--warning);" data-time="<?= $deadline_raw ?>">
                                <i class="ph-bold ph-clock"></i> Memuat...
                            </span>
                        <?php endif; ?>
                    </div>

                    <h3 class="title"><?= $row['judul_tugas']; ?></h3>
                    <p class="description"><?= $row['deskripsi']; ?></p>

                    <?php if(!empty($row['lampiran'])): ?>
                        <?php 
                            $file_path = 'uploads/' . $row['lampiran'];
                            $ext = strtolower(pathinfo($row['lampiran'], PATHINFO_EXTENSION));
                            $is_img = in_array($ext, ['jpg','jpeg','png','webp']);
                        ?>
                        <a href="<?= $file_path ?>" target="_blank" class="attachment-link">
                            <?php if($is_img): ?>
                                <img src="<?= $file_path ?>" alt="preview">
                            <?php else: ?>
                                <i class="ph-bold ph-file-pdf" style="font-size: 2rem; color: #ff4d4d;"></i>
                            <?php endif; ?>
                            <div>
                                <span style="display:block; font-weight:700;">Lihat Lampiran</span>
                                <span style="font-size: 0.7rem; color: var(--text-muted);"><?= strtoupper($ext) ?> File</span>
                            </div>
                        </a>
                    <?php endif; ?>

                    <div class="meta-grid">
                        <div class="meta-box">
                            <label>Dibuat Oleh</label>
                            <p><?= $row['nama_pj']; ?></p>
                        </div>
                        <div class="meta-box">
                            <label>Batas Waktu</label>
                            <p style="color: <?= $is_done ? 'inherit' : 'var(--danger)' ?>;"><?= $deadline_fmt ?></p>
                        </div>
                        <?php if(!empty($row['link_pengumpulan'])): ?>
                            <div class="meta-box">
                                <label>Link</label>
                                <a href="<?= $row['link_pengumpulan'] ?>" target="_blank" style="color: var(--accent); text-decoration:none; font-size:0.85rem;">Tautan ↗</a>
                            </div>
                        <?php endif; ?>
                    </div>

                    <?php if($is_done): ?>
                        <button class="btn-action btn-completed">
                            <i class="ph-bold ph-check-circle"></i> Tugas Telah Selesai
                        </button>
                    <?php else: ?>
                        <button class="btn-action btn-finish" onclick="confirmTask(<?= $row['id'] ?>, '<?= addslashes($row['judul_tugas']) ?>')">
                            Tandai Sudah Selesai
                        </button>
                    <?php endif; ?>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div style="text-align: center; padding: 50px; opacity: 0.3;">
                <i class="ph ph-folder-open" style="font-size: 4rem;"></i>
                <p>Belum ada tugas.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
    function confirmTask(id, title) {
        Swal.fire({
            title: 'Selesaikan Tugas?',
            html: `Apakah tugas <b style="color:var(--accent)">"${title}"</b> sudah dikerjakan?`,
            icon: 'question',
            iconColor: '#3d5afe',
            showCancelButton: true,
            confirmButtonText: 'Ya, Selesai!',
            cancelButtonText: 'Belum',
            reverseButtons: true,
            customClass: {
                popup: 'swal2-popup-custom',
                title: 'swal2-title-custom',
                confirmButton: 'swal2-confirm-custom',
                cancelButton: 'swal2-cancel-custom'
            },
            buttonsStyling: false
        }).then((result) => {
            if (result.isConfirmed) {
                Swal.fire({
                    title: 'Memproses...',
                    timer: 800,
                    showConfirmButton: false,
                    background: 'var(--surface)',
                    color: '#fff',
                    didOpen: () => { Swal.showLoading(); }
                }).then(() => {
                    window.location.href = `daftar_tugas.php?selesai=${id}`;
                });
            }
        });
    }

    function filterTasks(type, btn) {
        document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
        btn.classList.add('active');
        const activeTasks = document.querySelectorAll('.active-state');
        const doneTasks = document.querySelectorAll('.done-state');
        if(type === 'active') {
            activeTasks.forEach(t => t.style.display = 'block');
            doneTasks.forEach(t => t.style.display = 'none');
        } else {
            activeTasks.forEach(t => t.style.display = 'none');
            doneTasks.forEach(t => t.style.display = 'block');
        }
    }

    document.getElementById('searchInput').addEventListener('input', function(e) {
        const val = e.target.value.toLowerCase();
        document.querySelectorAll('.card').forEach(card => {
            const title = card.getAttribute('data-title');
            const matkul = card.getAttribute('data-matkul');
            card.style.display = (title.includes(val) || matkul.includes(val)) ? 'block' : 'none';
        });
    });

    function updateCountdowns() {
        document.querySelectorAll('.countdown-badge').forEach(badge => {
            const deadline = new Date(badge.getAttribute('data-time')).getTime();
            const now = new Date().getTime();
            const diff = deadline - now;
            if (diff <= 0) {
                badge.innerHTML = `<i class="ph-bold ph-warning"></i> Terlewat!`;
                badge.style.color = 'var(--danger)';
                return;
            }
            const days = Math.floor(diff / (1000 * 60 * 60 * 24));
            const hours = Math.floor((diff % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
            badge.innerHTML = `<i class="ph-bold ph-clock"></i> ${days > 0 ? days + ' hari lagi' : hours + ' jam lagi'}`;
        });
    }

    setInterval(updateCountdowns, 60000);
    updateCountdowns();

    // Notification
    const params = new URLSearchParams(window.location.search);
    if(params.get('status') === 'completed') {
        Swal.fire({
            icon: 'success',
            title: 'Mantap!',
            text: 'Tugas berhasil diselesaikan.',
            timer: 2000,
            showConfirmButton: false,
            customClass: { popup: 'swal2-popup-custom' }
        });
        window.history.replaceState({}, document.title, window.location.pathname);
    }
</script>
</body>
</html>