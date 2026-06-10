<?php
/**
 * APP NAME: MODERN ASSIGNMENT TRACKER (MAT) - ULTIMATE GACHA ENGINE
 * THEME: CYBER-NOIR / NEON ACCENT (Enhanced with SweetAlert2)
 */
session_start();
include 'koneksi.php';

// Proteksi Akses
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Ketua') { 
    header("Location: dashboard.php"); 
    exit(); 
}

$status_msg = "";

// --- LOGIKA 1: PROSES GACHA (SERVER-SIDE) ---
if (isset($_POST['execute_gacha'])) {
    $matkul_id = mysqli_real_escape_string($conn, $_POST['matkul_id']);
    
    // Ambil semua kandidat (Mahasiswa yang BELUM jadi PJ)
    $res_kandidat = mysqli_query($conn, "SELECT id, username FROM users 
                                         WHERE role = 'Mahasiswa' 
                                         AND id NOT IN (SELECT user_id FROM pj_matkul)");
    
    $kandidat_list = [];
    while($k = mysqli_fetch_assoc($res_kandidat)) { $kandidat_list[] = $k; }

    if (count($kandidat_list) > 0) {
        $pemenang = $kandidat_list[array_rand($kandidat_list)];
        $uid = $pemenang['id'];
        $uname = $pemenang['username'];

        $cek = mysqli_query($conn, "SELECT * FROM pj_matkul WHERE matkul_id = '$matkul_id'");
        if (mysqli_num_rows($cek) > 0) {
            mysqli_query($conn, "UPDATE pj_matkul SET user_id = '$uid' WHERE matkul_id = '$matkul_id'");
        } else {
            mysqli_query($conn, "INSERT INTO pj_matkul (user_id, matkul_id) VALUES ('$uid', '$matkul_id')");
        }
        
        $_SESSION['gacha_winner'] = $uname;
        header("Location: fitur_spin.php?win=1");
        exit();
    } else {
        header("Location: fitur_spin.php?error=empty");
        exit();
    }
}

// --- LOGIKA 2: RESET PJ ---
if (isset($_GET['reset_all'])) {
    mysqli_query($conn, "DELETE FROM pj_matkul");
    header("Location: fitur_spin.php?status=reseted");
    exit();
}

// --- DATA FETCHING ---
$matkuls = mysqli_query($conn, "SELECT * FROM kategori_matkul ORDER BY nama_matkul ASC");
$res_mhs_raw = mysqli_query($conn, "SELECT username FROM users WHERE role = 'Mahasiswa'");
$pool_nama = [];
while($rn = mysqli_fetch_assoc($res_mhs_raw)) { $pool_nama[] = $rn['username']; }
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gacha Penanggung Jawab</title>
    
    <!-- Scripts & Fonts -->
    <script src="https://unpkg.com/@phosphor-icons/web"></script>
    <script src="https://cdn.jsdelivr.net/npm/canvas-confetti@1.6.0/dist/confetti.browser.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@500;700&family=Inter:wght@300;400;600;700&family=JetBrains+Mono:wght@500&display=swap" rel="stylesheet">

    <style>
        :root {
            --bg: #030305;
            --surface: #0a0a0f;
            --card: #12121a;
            --accent: #3d5afe;
            --accent-glow: rgba(61, 90, 254, 0.4);
            --border: #1e1e26;
            --text-main: #f8fafc;
            --text-muted: rgb(255, 255, 255);
            --success: #10b981;
            --danger: #ef4444;
            --gold: #f59e0b;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; outline: none; }
        
        body {
            font-family: 'Inter', sans-serif;
            background-color: var(--bg);
            color: var(--text-main);
            min-height: 100vh;
        }

        /* SweetAlert Custom Dark Theme */
        .swal2-popup {
            background: var(--card) !important;
            border: 1px solid var(--border) !important;
            border-radius: 24px !important;
            color: var(--text-main) !important;
        }
        .swal2-title { color: var(--text-main) !important; font-family: 'Space Grotesk' !important; }
        .swal2-confirm { background-color: var(--accent) !important; border-radius: 12px !important; }

        .container { max-width: 1000px; margin: 0 auto; padding: 40px 20px; }

        header {
            display: flex; justify-content: space-between; align-items: center;
            margin-bottom: 50px; padding-bottom: 20px; border-bottom: 1px dashed var(--border);
        }

        .brand-section h1 { font-family: 'Space Grotesk'; font-size: 2rem; letter-spacing: -1px; }
        .brand-section p { color: var(--accent); font-weight: 800; font-size: 0.75rem; text-transform: uppercase; letter-spacing: 3px; }

        .nav-actions { display: flex; gap: 15px; }
        .btn-nav {
            background: var(--surface); border: 1px solid var(--border); color: var(--text-muted);
            padding: 12px 20px; border-radius: 14px; text-decoration: none; font-weight: 600;
            display: flex; align-items: center; gap: 10px; transition: 0.3s; cursor: pointer;
        }
        .btn-nav:hover { border-color: var(--accent); color: var(--text-main); background: var(--card); }

        .gacha-wrapper { display: grid; grid-template-columns: 1fr 380px; gap: 30px; margin-bottom: 50px; }

        .main-slot-machine {
            background: var(--surface); border: 1px solid var(--border); border-radius: 32px;
            padding: 40px; position: relative; overflow: hidden;
            box-shadow: 0 20px 50px rgba(0,0,0,0.5);
        }

        .slot-display {
            height: 220px; background: #000; border: 2px solid var(--border);
            border-radius: 20px; margin: 30px 0; position: relative;
            display: flex; align-items: center; justify-content: center;
            overflow: hidden; box-shadow: inset 0 0 30px rgba(61, 90, 254, 0.1);
        }

        .slot-display::before, .slot-display::after {
            content: ""; position: absolute; left: 0; right: 0; height: 60px; z-index: 2; pointer-events: none;
        }
        .slot-display::before { top: 0; background: linear-gradient(to bottom, #000, transparent); }
        .slot-display::after { bottom: 0; background: linear-gradient(to top, #000, transparent); }

        .name-scroller {
            display: flex; flex-direction: column; align-items: center;
            transition: transform 0.1s cubic-bezier(0.25, 0.1, 0.25, 1);
        }

        .scroller-item {
            height: 60px; line-height: 60px; font-size: 1.8rem; font-weight: 800;
            font-family: 'Space Grotesk'; color: var(--text-muted); opacity: 0.3;
        }

        .matkul-select {
            width: 100%; background: var(--card); border: 1px solid var(--border);
            color: white; padding: 18px; border-radius: 16px; font-size: 1rem;
            margin-bottom: 20px; cursor: pointer; transition: 0.3s;
        }

        .btn-spin {
            width: 100%; padding: 20px; border-radius: 18px; border: none;
            background: linear-gradient(45deg, var(--accent), #1e3a8a);
            color: white; font-size: 1.1rem; font-weight: 800; cursor: pointer;
            display: flex; align-items: center; justify-content: center; gap: 15px;
            transition: 0.4s; text-transform: uppercase; letter-spacing: 1px;
        }
        .btn-spin:hover:not(:disabled) { transform: translateY(-5px); box-shadow: 0 10px 30px var(--accent-glow); }

        .card-list { background: var(--surface); border: 1px solid var(--border); border-radius: 28px; padding: 30px; }
        table { width: 100%; border-collapse: collapse; }
        th { text-align: left; padding: 15px; color: var(--text-muted); font-size: 0.75rem; text-transform: uppercase; }
        td { padding: 18px 15px; border-top: 1px solid var(--border); }
        .row-pj { color: var(--accent); font-family: 'JetBrains Mono'; font-weight: 600; }

        #winnerOverlay {
            position: fixed; top: 0; left: 0; width: 100%; height: 100%;
            background: rgba(0,0,0,0.9); z-index: 100; display: none;
            flex-direction: column; align-items: center; justify-content: center;
            backdrop-filter: blur(10px);
        }
        .winner-card {
            background: var(--card); padding: 50px; border-radius: 40px; border: 2px solid var(--accent);
            text-align: center; transform: scale(0.8); transition: 0.5s;
        }
        .winner-card.show { transform: scale(1); }
        .winner-name { font-size: 4rem; font-family: 'Space Grotesk'; font-weight: 800; color: var(--accent); margin: 20px 0; }

        @media (max-width: 900px) { .gacha-wrapper { grid-template-columns: 1fr; } }
    </style>
</head>
<body>

<div id="winnerOverlay">
    <div class="winner-card" id="winCard">
        <p style="text-transform: uppercase; letter-spacing: 5px; color: var(--gold);">New Representative Selected</p>
        <div class="winner-name" id="displayWinnerName">NAME</div>
        <p style="color: var(--text-muted); margin-bottom: 30px;">Telah resmi terpilih sebagai Penanggung Jawab.</p>
        <button onclick="closeWinner()" class="btn-nav" style="margin: 0 auto; background: var(--accent); color: white; border: none;">
            Konfirmasi Hasil
        </button>
    </div>
</div>

<div class="container">
    <header>
        <div class="brand-section">
            <p>MyTugas v1.0</p>
            <h1>Spin Penanggung Jawab</h1>
        </div>
        <div class="nav-actions">
            <button class="btn-nav" onclick="confirmReset()">
                <i class="ph ph-arrow-counter-clockwise"></i> Reset System
            </button>
            <a href="dashboard.php" class="btn-nav"><i class="ph ph-house"></i> Home</a>
        </div>
    </header>

    <div class="gacha-wrapper">
        <div class="main-slot-machine">
            <div style="display: flex; align-items: center; gap: 10px; color: var(--text-muted); font-size: 0.8rem;">
                <i class="ph-fill ph-circle" style="color: var(--success); font-size: 0.5rem;"></i> ENGINE READY TO SPIN
            </div>

            <div class="slot-display">
                <div class="name-scroller" id="scroller"></div>
            </div>

            <div class="gacha-controls">
                <form id="gachaForm" method="POST">
                    <select name="matkul_id" class="matkul-select" required id="targetMatkul">
                        <option value="" disabled selected>Pilih Mata Kuliah Tujuan...</option>
                        <?php while($mk = mysqli_fetch_assoc($matkuls)): ?>
                            <option value="<?= $mk['id'] ?>"><?= $mk['nama_matkul'] ?></option>
                        <?php endwhile; ?>
                    </select>
                    
                    <input type="hidden" name="execute_gacha" value="1">
                    <button type="button" onclick="handleSpin()" class="btn-spin" id="spinBtn">
                        <i class="ph-bold ph-spinner-gap" id="spinIcon"></i>
                        <span>Roll the Fortune</span>
                    </button>
                </form>
            </div>
        </div>

        <div class="card-list">
            <div class="card-header">
                <h3><i class="ph ph-users-four" style="color: var(--accent);"></i> Assigned PJ</h3>
            </div>
            <div style="max-height: 500px; overflow-y: auto;">
                <table>
                    <thead>
                        <tr><th>Course</th><th>PIC Name</th></tr>
                    </thead>
                    <tbody>
                        <?php
                        $list_pj = mysqli_query($conn, "SELECT users.username, kategori_matkul.nama_matkul 
                                                        FROM pj_matkul 
                                                        JOIN users ON pj_matkul.user_id = users.id 
                                                        JOIN kategori_matkul ON pj_matkul.matkul_id = kategori_matkul.id");
                        if(mysqli_num_rows($list_pj) > 0):
                            while($lp = mysqli_fetch_assoc($list_pj)): ?>
                            <tr>
                                <td class="row-matkul"><?= $lp['nama_matkul'] ?></td>
                                <td class="row-pj">@<?= $lp['username'] ?></td>
                            </tr>
                        <?php endwhile; else: ?>
                            <tr><td colspan="2" style="text-align: center; color: var(--text-muted); padding: 40px;">No PJ Assigned Yet.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<audio id="spinSound" src="https://assets.mixkit.co/active_storage/sfx/2004/2004-preview.mp3"></audio>
<audio id="winSound" src="https://assets.mixkit.co/active_storage/sfx/1435/1435-preview.mp3"></audio>

<script>
    const students = <?= json_encode($pool_nama) ?>;
    const scroller = document.getElementById('scroller');
    const spinBtn = document.getElementById('spinBtn');
    const spinIcon = document.getElementById('spinIcon');
    const displayWinner = document.getElementById('displayWinnerName');
    
    function initScroller() {
        scroller.innerHTML = '';
        const extendedList = [...students, ...students, ...students, ...students];
        extendedList.forEach(name => {
            const div = document.createElement('div');
            div.className = 'scroller-item';
            div.textContent = name;
            scroller.appendChild(div);
        });
    }

    initScroller();

    // SweetAlert Konfirmasi Reset
    function confirmReset() {
        Swal.fire({
            title: 'Reset System?',
            text: "Semua data Penanggung Jawab akan dihapus permanen!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Ya, Reset!',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.href = '?reset_all=1';
            }
        });
    }

    async function handleSpin() {
        const matkul = document.getElementById('targetMatkul').value;
        if(!matkul) {
            Swal.fire({
                icon: 'error',
                title: 'Matkul Belum Dipilih',
                text: 'Silakan pilih mata kuliah sebelum memulai gacha.',
            });
            return;
        }

        spinBtn.disabled = true;
        spinIcon.classList.add('ph-spinner');
        document.getElementById('spinSound').play();

        let duration = 3000;
        let startTime = Date.now();
        
        const animate = () => {
            let elapsed = Date.now() - startTime;
            let progress = elapsed / duration;
            if (progress < 1) {
                let offset = -(progress * (scroller.scrollHeight - 220));
                scroller.style.transform = `translateY(${offset}px)`;
                requestAnimationFrame(animate);
            } else {
                document.getElementById('gachaForm').submit();
            }
        };
        requestAnimationFrame(animate);
    }

    window.onload = () => {
        const urlParams = new URLSearchParams(window.location.search);
        
        // Cek Error Kandidat Kosong
        if (urlParams.get('error') === 'empty') {
            Swal.fire({
                icon: 'warning',
                title: 'Pool Kosong!',
                text: 'Semua mahasiswa sudah mendapatkan jabatan PJ.',
            });
        }

        // Cek Success Reset
        if (urlParams.get('status') === 'reseted') {
            Swal.fire('Berhasil!', 'Data PJ telah dikosongkan.', 'success');
        }

        // Cek Kemenangan
        if (urlParams.has('win')) {
            const winnerName = "<?= $_SESSION['gacha_winner'] ?? '???' ?>";
            showWinnerEffect(winnerName);
        }
    };

    function showWinnerEffect(name) {
        document.getElementById('winnerOverlay').style.display = 'flex';
        displayWinner.textContent = name;
        document.getElementById('winSound').play();
        
        setTimeout(() => {
            document.getElementById('winCard').classList.add('show');
            confetti({
                particleCount: 200,
                spread: 100,
                origin: { y: 0.6 },
                colors: ['#3d5afe', '#10b981', '#f59e0b']
            });
        }, 100);
    }

    function closeWinner() {
        document.getElementById('winnerOverlay').style.display = 'none';
        window.location.href = 'fitur_spin.php';
    }
</script>

</body>
</html>