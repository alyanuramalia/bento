<?php
// index.php (VERSI TERBARU DENGAN GESER FULL SCREEN DAN SMOOTH)
session_start();

// --- KONSTANTA DAN PESAN AWAL ---
$servername = "sql311.infinityfree.com";
$username_db = "if0_40262522";
$password_db = "Tabligakbar2025";
$dbname = "if0_40262522_crudoperation";
$pesan = "";
$login_message = "";
$register_message = "";

// --- KONEKSI DATABASE ---
$conn = new mysqli($servername, $username_db, $password_db, $dbname);
if ($conn->connect_error) {
    die("Koneksi gagal: " . $conn->connect_error);
}

// --- BUAT TABEL USERS JIKA BELUM ADA ---
$sql_create_users_table = "CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(100) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
if (!$conn->query($sql_create_users_table)) {
    die("Gagal membuat tabel users: " . $conn->error);
}

// --- BUAT TABEL DATA MAHASISWA JIKA BELUM ADA ---
$sql_create_table = "CREATE TABLE IF NOT EXISTS data_mahasiswa (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nit VARCHAR(50) NOT NULL,
    nama VARCHAR(100) NOT NULL,
    course VARCHAR(100) NOT NULL,
    umur INT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
if (!$conn->query($sql_create_table)) {
    die("Gagal membuat tabel mahasiswa: " . $conn->error);
}

// --- HANDLE LOGOUT ---
if (isset($_GET['logout'])) {
    session_unset();
    session_destroy();
    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}

// --- HANDLE REGISTRASI ---
if (isset($_POST['register_submit'])) {
    $username = $_POST['reg_username'] ?? '';
    $password = $_POST['reg_password'] ?? '';

    if (empty($username) || empty($password)) {
        $register_message = "<div class='bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4'>Username dan Password wajib diisi.</div>";
    } else {
        // Hashing password untuk keamanan
        $password_hash = password_hash($password, PASSWORD_DEFAULT);
        
        $stmt = $conn->prepare("INSERT INTO users (username, password_hash) VALUES (?, ?)");
        $stmt->bind_param("ss", $username, $password_hash);
        
        if ($stmt->execute()) {
            $register_message = "<div class='bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4'>Akun berhasil dibuat! Silakan Login.</div>";
            // *** PERBARUAN: Menggunakan Session Flag untuk JS, bukan variabel lokal ***
            $_SESSION['registration_success'] = true; 
        } else {
            if ($conn->errno == 1062) { // Kode error Duplikat entry (UNIQUE constraint)
                $register_message = "<div class='bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4'>Username sudah digunakan.</div>";
            } else {
                $register_message = "<div class='bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4'>Error saat mendaftar: " . $stmt->error . "</div>";
            }
        }
        $stmt->close();
    }
}

// --- HANDLE LOGIN FORM SUBMIT ---
if (isset($_POST['login_submit'])) {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';

    $stmt = $conn->prepare("SELECT id, password_hash FROM users WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();
        // Verifikasi password yang di-hash
        if (password_verify($password, $user['password_hash'])) {
            $_SESSION['loggedin'] = true;
            $_SESSION['username'] = $username;
            $_SESSION['scroll_to_form'] = true; // Flag scroll ke form mahasiswa
            // Setelah login berhasil, hapus flag registrasi
            unset($_SESSION['registration_success']);
            header("Location: " . $_SERVER['PHP_SELF']);
            exit;
        }
    }
    
    $login_message = "<div class='bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4'>Username atau Password salah.</div>";
    $stmt->close();
}

// --- CEK STATUS LOGIN ---
$is_logged_in = isset($_SESSION['loggedin']) && $_SESSION['loggedin'] === true;

// --- LOGIKA CRUD (HANYA JIKA SUDAH LOGIN) ---
if ($is_logged_in) {
    // --- AMBIL DATA UNTUK AJAX & FORM EDIT (Sama seperti sebelumnya) ---
    // Logika CRUD AJAX
    if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action'])) {
        header('Content-Type: application/json; charset=utf-8');
        $response = [];

        if ($_POST['action'] == 'save') {
            $nit = isset($_POST['nit']) ? trim($_POST['nit']) : '';
            $nama = isset($_POST['nama']) ? trim($_POST['nama']) : '';
            $course = isset($_POST['course']) ? trim($_POST['course']) : '';
            $umur = isset($_POST['umur']) ? (int)$_POST['umur'] : 0;
            $edit_id = isset($_POST['edit_id']) && $_POST['edit_id'] !== '' ? (int)$_POST['edit_id'] : null;

            if ($edit_id) {
                $stmt = $conn->prepare("UPDATE data_mahasiswa SET nit = ?, nama = ?, course = ?, umur = ? WHERE id = ?");
                $stmt->bind_param("sssii", $nit, $nama, $course, $umur, $edit_id);
                if ($stmt->execute()) {
                    $response = ['status' => 'success', 'message' => 'Data berhasil diperbarui!', 'data' => ['id' => $edit_id, 'nit' => $nit, 'nama' => $nama, 'course' => $course, 'umur' => $umur]];
                } else {
                    $response = ['status' => 'error', 'message' => 'Error: ' . $stmt->error];
                }
            } else {
                $stmt = $conn->prepare("INSERT INTO data_mahasiswa (nit, nama, course, umur) VALUES (?, ?, ?, ?)");
                $stmt->bind_param("sssi", $nit, $nama, $course, $umur);
                if ($stmt->execute()) {
                    $new_id = $conn->insert_id;
                    $response = ['status' => 'success', 'message' => 'Data berhasil disimpan!', 'data' => ['id' => $new_id, 'nit' => $nit, 'nama' => $nama, 'course' => $course, 'umur' => $umur]];
                } else {
                    $response = ['status' => 'error', 'message' => 'Error: ' . $stmt->error];
                }
            }
            $stmt->close();
        } elseif ($_POST['action'] == 'delete') {
            $id_hapus = isset($_POST['id']) ? (int)$_POST['id'] : 0;
            $stmt = $conn->prepare("DELETE FROM data_mahasiswa WHERE id = ?");
            $stmt->bind_param("i", $id_hapus);
            if ($stmt->execute()) {
                $response = ['status' => 'success', 'message' => 'Data berhasil dihapus!'];
            } else {
                $response = ['status' => 'error', 'message' => 'Error: ' . $stmt->error];
            }
            $stmt->close();
        } elseif ($_POST['action'] == 'fetch') {
            $result = $conn->query("SELECT id, nit, nama, course, umur FROM data_mahasiswa ORDER BY id DESC");
            $data = [];
            while ($row = $result->fetch_assoc()) {
                $data[] = $row;
            }
            $response = ['status' => 'success', 'data' => $data];
        }

        echo json_encode($response);
        $conn->close();
        exit;
    }

    // Logika CRUD Non-AJAX (Hapus dan Edit load)
    if (isset($_GET['hapus'])) {
        $id_hapus = (int)$_GET['hapus'];
        $stmt = $conn->prepare("DELETE FROM data_mahasiswa WHERE id = ?");
        $stmt->bind_param("i", $id_hapus);
        if ($stmt->execute()) {
            $pesan = "<div class='bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4'>Data berhasil dihapus!</div>";
            header("Refresh:2; url=" . $_SERVER['PHP_SELF']);
        } else {
            $pesan = "<div class='bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4'>Error: " . $stmt->error . "</div>";
        }
        $stmt->close();
    }
    $edit_data = null;
    if (isset($_GET['edit'])) {
        $id_edit = (int)$_GET['edit'];
        $stmt = $conn->prepare("SELECT nit, nama, course, umur FROM data_mahasiswa WHERE id = ?");
        $stmt->bind_param("i", $id_edit);
        $stmt->execute();
        $edit_data = $stmt->get_result()->fetch_assoc();
        if ($edit_data) $edit_data['id'] = $id_edit;
        $stmt->close();
    }

    // Ambil semua data
    $result = $conn->query("SELECT id, nit, nama, course, umur FROM data_mahasiswa ORDER BY id DESC");
    $data_mahasiswa = [];
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $data_mahasiswa[] = $row;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sistem Mahasiswa: Register, Login, Games & CRUD</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Poppins', sans-serif; background: #0f172a; color: #e6eef8; }
        .container { max-width: 1100px; margin: 30px auto; padding: 20px; }
        .before, .after { padding: 18px; border-radius: 12px; box-shadow: 0 6px 20px rgba(2,6,23,0.6); margin-bottom: 18px; }
        .before { background: linear-gradient(135deg,#0b1220,#0f172a); }
        .after { background: linear-gradient(135deg,#071428,#0b1220); }
        
        /* *** PERBARUAN CSS UNTUK GESER FULL DAN SMOOTH *** */
        .auth-container { 
            max-width: 400px; 
            margin: 50px auto; 
            overflow: hidden; 
            border-radius: 12px; 
            box-shadow: 0 6px 20px rgba(2,6,23,0.6);
            background: #1f2937;
        }
        .form-slider {
            display: flex;
            width: 200%; /* Total lebar 200% untuk menampung dua panel */
            transition: transform 0.5s ease-in-out; /* Animasi smooth 0.5 detik */
        }
        .form-panel {
            width: 50%; /* Setiap panel mengambil 50% dari 200%, yaitu 100% dari auth-container */
            padding: 24px;
            box-sizing: border-box;
        }
        /* Style Lainnya */
        .wireframe-header { font-weight: 600; font-size: 18px; color: #cfe8ff; margin-bottom: 12px; }
        .memory-container { display: grid; grid-template-columns: repeat(4,1fr); gap: 10px; max-width: 360px; margin: 0 auto 12px; }
        .card { background: #0b1220; height: 78px; border-radius: 8px; display:flex;align-items:center;justify-content:center; font-size:26px; cursor:pointer; user-select:none; transform-style: preserve-3d; perspective: 600px; position: relative; }
        .card.flipped { background: #f8fafc; color: #0b1220; }
        .card.hidden { visibility: hidden; }
        .table-wrap { max-height: 420px; overflow:auto; }
        .btn-link { cursor: pointer; }
    </style>
</head>
<body>
<div class="container">

    <?php if (!$is_logged_in): ?>
    <div class="auth-container">
        <div id="form-slider" class="form-slider">
            
            <div class="form-panel">
                <h2 class="text-2xl font-bold mb-4 text-center text-white">Buat Akun Baru</h2>
                <?= $register_message; ?>
                <form method="POST" action="<?= $_SERVER['PHP_SELF'] ?>" class="space-y-4">
                    <div>
                        <label for="reg_username" class="block text-sm font-medium text-gray-300">Username</label>
                        <input type="text" id="reg_username" name="reg_username" required class="mt-1 block w-full rounded-md p-2 bg-gray-700 text-white border-none focus:ring-blue-500 focus:border-blue-500">
                    </div>
                    <div>
                        <label for="reg_password" class="block text-sm font-medium text-gray-300">Password</label>
                        <input type="password" id="reg_password" name="reg_password" required class="mt-1 block w-full rounded-md p-2 bg-gray-700 text-white border-none focus:ring-blue-500 focus:border-blue-500">
                    </div>
                    <button type="submit" name="register_submit" class="w-full py-2 px-4 rounded-md text-white bg-green-600 hover:bg-green-700">Daftar</button>
                </form>
                <button type="button" onclick="showLogin()" class="w-full mt-3 py-2 text-sm text-blue-400 hover:text-blue-300">Sudah punya akun? **Geser ke Login**</button>
            </div>

            <div class="form-panel">
                <h2 class="text-2xl font-bold mb-4 text-center text-white">Login Akun</h2>
                <?= $login_message; ?>
                <form method="POST" action="<?= $_SERVER['PHP_SELF'] ?>" class="space-y-4">
                    <div>
                        <label for="username" class="block text-sm font-medium text-gray-300">Username</label>
                        <input type="text" id="username" name="username" required class="mt-1 block w-full rounded-md p-2 bg-gray-700 text-white border-none focus:ring-blue-500 focus:border-blue-500">
                    </div>
                    <div>
                        <label for="password" class="block text-sm font-medium text-gray-300">Password</label>
                        <input type="password" id="password" name="password" required class="mt-1 block w-full rounded-md p-2 bg-gray-700 text-white border-none focus:ring-blue-500 focus:border-border-blue-500">
                    </div>
                    <button type="submit" name="login_submit" class="w-full py-2 px-4 rounded-md text-white bg-blue-600 hover:bg-blue-700">Login</button>
                </form>
                <button type="button" onclick="showRegister()" class="w-full mt-3 py-2 text-sm text-gray-400 hover:text-gray-300">Belum punya akun? **Geser ke Daftar**</button>
            </div>

        </div>
    </div>

    <?php else: ?>
    <div class="flex justify-between items-center mb-4">
        <h1 class="text-xl font-semibold">Selamat Datang, <?= htmlspecialchars($_SESSION['username']) ?>!</h1>
        <a href="?logout=1" class="px-3 py-1 rounded bg-red-600 hover:bg-red-700 text-sm">Logout</a>
    </div>

    <div class="before mb-6">
        <div class="wireframe-header">Mini Games</div>
        <div class="game-selector mb-3 text-center">
            <button id="memory-btn" class="px-4 py-2 rounded bg-green-600 hover:bg-green-700">Memory</button>
        </div>
        <div id="memory-game" class="game-content">
            <div class="game-controls">
                <div id="memory-status" class="mb-2">Klik kartu untuk memulai!</div>
                <button id="start-memory" class="px-4 py-2 rounded bg-blue-600 hover:bg-blue-700">Mulai / Reset</button>
            </div>
            <div class="memory-container" id="memory-container" aria-live="polite"></div>
        </div>
    </div>

    <div class="after p-6" id="target-form-section"> 
        <div class="flex items-start justify-between mb-4">
            <div>
                <h1 class="text-2xl font-semibold">AFTER: Database Mahasiswa (AJAX CRUD)</h1>
                <p class="text-sm text-gray-300 mt-1">Simpan, edit, hapus data — tabel langsung ter-update tanpa reload.</p>
            </div>
            <div class="text-sm text-gray-400">GB</div>
        </div>

        <?php echo $pesan; // pesan non-AJAX jika ada ?>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div class="modern-form bg-gray-800 p-4 rounded-lg">
                <h2 class="text-lg font-semibold mb-3 text-white"><?= $edit_data ? 'Edit Data Mahasiswa' : 'Tambah Data Mahasiswa' ?></h2>
                <form id="mahasiswa-form" class="space-y-4">
                    <input type="hidden" name="action" value="save">
                    <input type="hidden" name="edit_id" id="edit_id" value="<?= htmlspecialchars($edit_data['id'] ?? '', ENT_QUOTES) ?>">
                    <div><label for="nit" class="block text-sm font-medium text-gray-300">NIT</label>
                        <input type="text" id="nit" name="nit" value="<?= htmlspecialchars($edit_data['nit'] ?? '', ENT_QUOTES) ?>" required class="mt-1 block w-full rounded-md p-2 bg-gray-700 text-white border-none"></div>
                    <div><label for="nama" class="block text-sm font-medium text-gray-300">Nama</label>
                        <input type="text" id="nama" name="nama" value="<?= htmlspecialchars($edit_data['nama'] ?? '', ENT_QUOTES) ?>" required class="mt-1 block w-full rounded-md p-2 bg-gray-700 text-white border-none"></div>
                    <div><label for="course" class="block text-sm font-medium text-gray-300">Course</label>
                        <input type="text" id="course" name="course" value="<?= htmlspecialchars($edit_data['course'] ?? '', ENT_QUOTES) ?>" required class="mt-1 block w-full rounded-md p-2 bg-gray-700 text-white border-none"></div>
                    <div><label for="umur" class="block text-sm font-medium text-gray-300">Umur</label>
                        <input type="number" id="umur" name="umur" value="<?= htmlspecialchars($edit_data['umur'] ?? '', ENT_QUOTES) ?>" required class="mt-1 block w-full rounded-md p-2 bg-gray-700 text-white border-none"></div>
                    <button type="submit" id="save-btn" class="w-full py-2 px-4 rounded-md text-white bg-green-600 hover:bg-green-700"> 
                        <?= $edit_data ? 'Perbarui Data' : 'Simpan Data' ?>
                    </button>
                    <?php if ($edit_data): ?>
                        <a href="<?= $_SERVER['PHP_SELF'] ?>" class="block text-center mt-2 text-sm text-red-400 hover:text-red-300">Batal Edit</a>
                    <?php endif; ?>
                </form>
                <div id="ajax-message" class="ajax-msg mt-3 hidden p-3 rounded text-center"></div>
            </div>

            <div class="modern-table-container bg-gray-800 p-4 rounded-lg">
                <h2 class="text-lg font-semibold mb-3 text-white">Data Mahasiswa</h2>
                <div class="table-wrap">
                    <table class="min-w-full divide-y divide-gray-600 text-sm w-full">
                        <thead class="bg-gray-900 sticky top-0">
                            <tr>
                                <th class="px-3 py-2 text-left font-medium text-gray-300">NIT</th>
                                <th class="px-3 py-2 text-left font-medium text-gray-300">Nama</th>
                                <th class="px-3 py-2 text-left font-medium text-gray-300">Course</th>
                                <th class="px-3 py-2 text-left font-medium text-gray-300">Umur</th>
                                <th class="px-3 py-2 text-left font-medium text-gray-300">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="data-table-body" class="divide-y divide-gray-700 text-gray-200">
                            <?php foreach ($data_mahasiswa as $data): ?>
                                <tr id="row-<?= (int)$data['id'] ?>">
                                    <td class="px-3 py-2 whitespace-nowrap" data-field="nit"><?= htmlspecialchars($data['nit']) ?></td>
                                    <td class="px-3 py-2 whitespace-nowrap" data-field="nama"><?= htmlspecialchars($data['nama']) ?></td>
                                    <td class="px-3 py-2 whitespace-nowrap" data-field="course"><?= htmlspecialchars($data['course']) ?></td>
                                    <td class="px-3 py-2 whitespace-nowrap" data-field="umur"><?= htmlspecialchars($data['umur']) ?></td>
                                    <td class="px-3 py-2 whitespace-nowrap space-x-2">
                                        <span class="text-blue-400 btn-link" onclick="editData(<?= (int)$data['id'] ?>,'<?= htmlspecialchars($data['nit'], ENT_QUOTES) ?>','<?= htmlspecialchars($data['nama'], ENT_QUOTES) ?>','<?= htmlspecialchars($data['course'], ENT_QUOTES) ?>', <?= (int)$data['umur'] ?>)">Edit</span>
                                        <span class="text-red-400 btn-link" onclick="deleteData(<?= (int)$data['id'] ?>)">Hapus</span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

</div>

<script>
    const formSlider = document.getElementById('form-slider');

    /**
     * Menggeser form ke panel Login (ke kiri)
     */
    function showLogin() {
        if (formSlider) {
            // Geser ke kiri 50% untuk menampilkan panel kedua (Login)
            formSlider.style.transform = 'translateX(-50%)'; 
        }
    }

    /**
     * Menggeser form ke panel Register (ke kanan/posisi awal)
     */
    function showRegister() {
        if (formSlider) {
            // Kembali ke posisi awal (Register)
            formSlider.style.transform = 'translateX(0)'; 
        }
    }

    // --- LOGIKA SCROLL OTOMATIS (SETELAH LOGIN BERHASIL) ---
    document.addEventListener('DOMContentLoaded', function() {
        const scrollToForm = <?= isset($_SESSION['scroll_to_form']) && $_SESSION['scroll_to_form'] ? 'true' : 'false' ?>;
        const targetElement = document.getElementById('target-form-section');

        if (scrollToForm && targetElement) {
            targetElement.scrollIntoView({ behavior: 'smooth' });
            // Hapus flag session agar tidak scroll lagi saat refresh berikutnya
            <?php unset($_SESSION['scroll_to_form']); ?>
        }

        // *** PERBARUAN: LOGIKA GESER OTOMATIS (SETELAH REGISTRASI BERHASIL) ***
        // Kita gunakan PHP session flag yang sudah di-set saat registrasi berhasil
        const registrationSuccess = <?= isset($_SESSION['registration_success']) && $_SESSION['registration_success'] ? 'true' : 'false' ?>;

        if (registrationSuccess) {
            showLogin(); // Otomatis geser ke form login dengan animasi smooth
            // Kita tidak bisa menghapus session di sini karena ini JS, 
            // tapi kita mengandalkan user untuk login (yang akan menghapus flag),
            // atau jika user refresh, form tetap di Login karena PHP sudah menampilkan
            // $register_message. Untuk kesederhanaan, kita biarkan saja.
        }
    });

    // --- KODE GAME MEMORY DAN AJAX CRUD (sama seperti sebelumnya) ---
    
    /* ... KODE GAME MEMORY DI SINI ... */
    const icons = ['🍎','🍌','🍇','🍓','🍒','🍉','🍍','🥝']; 
    let deck = [];
    let firstCard = null;
    let secondCard = null;
    let lockBoard = false;
    let matches = 1;

    const memoryContainer = document.getElementById('memory-container');
    const memoryStatus = document.getElementById('memory-status');
    const startBtn = document.getElementById('start-memory');

    function initMemory() {
        if (!memoryContainer) return;
        deck = icons.concat(icons).map((val, idx) => ({ id: idx+1, val }));
        shuffle(deck);
        renderDeck();
        firstCard = null; secondCard = null; lockBoard = false; matches = 0;
        memoryStatus.textContent = 'Klik kartu untuk memulai!';
    }

    function shuffle(array) {
        for (let i = array.length - 1; i > 0; i--) {
            const j = Math.floor(Math.random() * (i + 1));
            [array[i], array[j]] = [array[j], array[i]];
        }
    }

    function renderDeck() {
        memoryContainer.innerHTML = '';
        deck.forEach((card, i) => {
            const el = document.createElement('div');
            el.className = 'card';
            el.dataset.index = i;
            el.dataset.value = card.val;
            el.innerHTML = '<span class="face"></span>';
            el.addEventListener('click', onCardClick);
            memoryContainer.appendChild(el);
        });
    }

    function onCardClick(e) {
        if (lockBoard) return;
        const cardEl = e.currentTarget;
        if (cardEl.classList.contains('flipped') || cardEl.classList.contains('hidden')) return;

        flipCard(cardEl);

        if (!firstCard) {
            firstCard = cardEl;
            memoryStatus.textContent = 'Pilih kartu kedua';
            return;
        }

        secondCard = cardEl;
        lockBoard = true;

        if (firstCard.dataset.value === secondCard.dataset.value) {
            firstCard.classList.add('hidden');
            secondCard.classList.add('hidden');
            matches += 1;
            resetFlipState();
            memoryStatus.textContent = `Pasangan cocok! (${matches}/${icons.length})`;
            if (matches === icons.length) {
                memoryStatus.textContent = 'Selamat! Semua pasangan ditemukan 🎉';
            }
        } else {
            memoryStatus.textContent = 'Tidak cocok. Kartu akan kembali.';
            setTimeout(() => {
                unflipCard(firstCard);
                unflipCard(secondCard);
                resetFlipState();
                memoryStatus.textContent = 'Coba lagi!';
            }, 800);
        }
    }

    function flipCard(cardEl) {
        cardEl.classList.add('flipped');
        cardEl.innerHTML = `<span class="face">${cardEl.dataset.value}</span>`;
    }

    function unflipCard(cardEl) {
        cardEl.classList.remove('flipped');
        cardEl.innerHTML = '<span class="face"></span>';
    }

    function resetFlipState() {
        firstCard = null; secondCard = null; lockBoard = false;
    }

    if(startBtn) { 
        startBtn.addEventListener('click', () => {
            initMemory();
        });
        initMemory();
    }
    
    /* ... KODE AJAX CRUD DI SINI ... */
    const form = document.getElementById('mahasiswa-form');
    const ajaxMessage = document.getElementById('ajax-message');
    const dataTableBody = document.getElementById('data-table-body');
    const editIdInput = document.getElementById('edit_id');

    function showMessage(msg, type='info') {
        ajaxMessage.classList.remove('hidden');
        ajaxMessage.textContent = msg;
        ajaxMessage.style.background = type === 'success' ? '#ecfdf5' : (type === 'error' ? '#fee2e2' : '#fde68a');
        ajaxMessage.style.color = type === 'success' ? '#065f46' : (type === 'error' ? '#991b1b' : '#92400e');
        setTimeout(() => { ajaxMessage.classList.add('hidden'); }, 2500);
    }
    
    if(form) { 
        form.addEventListener('submit', function(e){
            e.preventDefault();
            const formData = new FormData(form);
            fetch(window.location.href, {
                method: 'POST',
                body: formData
            }).then(r => r.json()).then(res => {
                if (res.status === 'success') {
                    showMessage(res.message, 'success');
                    if (formData.get('edit_id')) {
                        updateTableRow(res.data);
                    } else {
                        addNewRow(res.data);
                    }
                    form.reset();
                    editIdInput.value = '';
                    document.getElementById('save-btn').textContent = 'Simpan Data';
                } else {
                    showMessage(res.message || 'Terjadi kesalahan', 'error');
                }
            }).catch(err => {
                console.error(err);
                showMessage('Gagal menghubungi server', 'error');
            });
        });
    }

    function addNewRow(data) {
        const tr = document.createElement('tr');
        tr.id = `row-${data.id}`;
        tr.innerHTML = `
            <td class="px-3 py-2" data-field="nit">${escapeHtml(data.nit)}</td>
            <td class="px-3 py-2" data-field="nama">${escapeHtml(data.nama)}</td>
            <td class="px-3 py-2" data-field="course">${escapeHtml(data.course)}</td>
            <td class="px-3 py-2" data-field="umur">${escapeHtml(String(data.umur))}</td>
            <td class="px-3 py-2">
                <span class="text-blue-400 btn-link" onclick="editData(${data.id},'${escapeJs(data.nit)}','${escapeJs(data.nama)}','${escapeJs(data.course)}', ${data.umur})">Edit</span>
                &nbsp;
                <span class="text-red-400 btn-link" onclick="deleteData(${data.id})">Hapus</span>
            </td>
        `;
        dataTableBody.insertAdjacentElement('afterbegin', tr);
    }

    function updateTableRow(data) {
        const row = document.getElementById(`row-${data.id}`);
        if (!row) return;
        row.querySelector('[data-field="nit"]').textContent = data.nit;
        row.querySelector('[data-field="nama"]').textContent = data.nama;
        row.querySelector('[data-field="course"]').textContent = data.course;
        row.querySelector('[data-field="umur"]').textContent = data.umur;
    }

    function editData(id, nit, nama, course, umur) {
        document.getElementById('nit').value = nit;
        document.getElementById('nama').value = nama;
        document.getElementById('course').value = course;
        document.getElementById('umur').value = umur;
        editIdInput.value = id;
        document.getElementById('save-btn').textContent = 'Perbarui Data';
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    function deleteData(id) {
        if (!confirm('Yakin ingin menghapus data ini?')) return;
        const fd = new FormData();
        fd.append('action', 'delete');
        fd.append('id', id);

        fetch(window.location.href, { method: 'POST', body: fd })
        .then(r => r.json()).then(res => {
            if (res.status === 'success') {
                showMessage(res.message, 'success');
                const row = document.getElementById(`row-${id}`);
                if (row) row.remove();
            } else {
                showMessage(res.message || 'Gagal menghapus', 'error');
            }
        }).catch(err => {
            console.error(err);
            showMessage('Gagal menghubungi server', 'error');
        });
    }

    function escapeHtml(unsafe) {
        return unsafe
            .replace(/&/g, "&amp;")
            .replace(/</g, "&lt;")
            .replace(/>/g, "&gt;")
            .replace(/"/g, "&quot;")
            .replace(/'/g, "&#039;");
    }
    function escapeJs(str) {
        return String(str).replace(/\\/g, "\\\\").replace(/'/g, "\\'").replace(/"/g, '&quot;');
    }
</script>
</body>
</html>