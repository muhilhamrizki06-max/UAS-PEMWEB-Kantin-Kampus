<?php
require_once __DIR__ . '/config/koneksi.php';
include ROOT_PATH . '/layouts/header.php';

$pesan_alert = "";
$tipe_alert  = "success";
$db_ready    = ($koneksi instanceof mysqli);

// Proses kirim form kontak
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['kirim_kontak'])) {
    $nama  = trim($_POST['nama'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $pesan = trim($_POST['pesan'] ?? '');

    if ($nama === '' \vert{}\vert{}$email === '' || $pesan === '') {$pesan_alert = "Semua kolom kontak wajib diisi.";
        $tipe_alert  = "danger";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {$pesan_alert = "Format email tidak valid (contoh: nama@email.com).";
        $tipe_alert  = "danger";
    } elseif (!$db_ready) {$pesan_alert = "Mode pratinjau tanpa database aktif: pesan tidak tersimpan ke server.";
        $tipe_alert  = "warning";
    } else {
        $stmt = mysqli_prepare($koneksi, "INSERT INTO kontak (nama, email, pesan) VALUES (?, ?, ?)");
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "sss", $nama, $email,$pesan);
            if (mysqli_stmt_execute($stmt)) {$pesan_alert = "Pesan Anda berhasil dikirim ke pihak kantin. Terima kasih!";
                $tipe_alert  = "success";
            } else {
                $pesan_alert = "Gagal mengirim pesan. Silakan coba lagi.";
                $tipe_alert  = "danger";
            }
            mysqli_stmt_close($stmt);
        } else {
            $pesan_alert = "Gagal menyiapkan query kontak.";
            $tipe_alert  = "danger";
        }
    }
}

$query_menu    = null;
$query_galeri  = null;
$query_artikel = null;

if ($db_ready) {
    // Ambil daftar menu kantin
    $query_menu = mysqli_query($koneksi, "SELECT * FROM menu ORDER BY id_menu ASC");

    // Ambil galeri yang berstatus Terbit
    $query_galeri = mysqli_query($koneksi, "SELECT * FROM galeri WHERE status = 'Terbit' ORDER BY id_galeri DESC LIMIT 6");

    // Ambil artikel yang berstatus Terbit
    $query_artikel = mysqli_query($koneksi, "
        SELECT a.*, u.nama_lengkap
        FROM artikel a
        LEFT JOIN users u ON a.id_user = u.id_user
        WHERE a.status = 'Terbit'
        ORDER BY a.id_artikel DESC
        LIMIT 6
    ");
}
?>

<!--BERANDA -->
<section id="beranda" class="bg-kantin-soft py-5 border-bottom">
    <div class="container py-3">
        <div class="row align-items-center g-4">
            <div class="col-lg-6">
                <span class="badge bg-kantin-cream text-kantin px-3 py-2 mb-3 fw-semibold">
                    SENIN–JUMAT / 08.00–16.00
                </span>
                <h1 class="display-5 fw-bold mb-3">Istirahat enak, kuliah semangat.</h1>
                <p class="lead text-secondary mb-4">
                    Mampir untuk makan siang, ngopi, atau sekadar ngobrol. Semua rasa favoritmu ada di Kantin Kampus.
                </p>
                <div class="d-flex flex-wrap gap-2">
                    <a href="#menu" class="btn btn-kantin px-4 py-2">Lihat menu &darr;</a>
                    <a href="#profil" class="btn btn-outline-kantin px-4 py-2">Kenali kantin</a>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
                    <img src="<?= BASE_URL; ?>/img/kantin_hero.jpg" alt="Suasana Kantin Kampus" class="img-fluid w-100" style="max-height: 360px; object-fit: cover;"
                         onerror="this.src='https://placehold.co/800x450/fce8dc/c84b11?text=Kantin+Kampus';">
                </div>
            </div>
        </div>
    </div>
</section>

<!--MENU KANTIN -->
<section id="menu" class="py-5">
    <div class="container">
        <div class="mb-4">
            <div class="text-kantin fw-bold small text-uppercase">Menu Kantin</div>
            <h2 class="fw-bold mb-1">Favorit anak kampus</h2>
            <p class="text-muted mb-0">Pilihan hidangan dan minuman untuk menemani jeda kuliahmu. Untuk memesan, daftar atau masuk sebagai pembeli.</p>
        </div>

        <div class="row g-4">
            <?php if ($query_menu instanceof mysqli_result && mysqli_num_rows($query_menu) > 0): ?>
                <?php while ($m = mysqli_fetch_assoc($query_menu)): ?>
                    <div class="col-md-4">
                        <div class="card h-100 border-0 shadow-sm rounded-4 overflow-hidden">
                            <img src="<?= BASE_URL; ?>/img/<?= htmlspecialchars($m['gambar']); ?>" class="card-img-top menu-img"
                                 alt="<?= htmlspecialchars($m['nama_menu']); ?>"
                                 onerror="this.src='https://placehold.co/600x400/fff8f3/c84b11?text=<?= urlencode($m['nama_menu']); ?>';">
                            <div class="card-body d-flex flex-column">
                                <span class="badge bg-kantin-cream text-kantin align-self-start mb-2">
                                    <?= strtoupper(htmlspecialchars($m['kategori'])); ?>
                                </span>
                                <h5 class="card-title fw-bold"><?= htmlspecialchars($m['nama_menu']); ?></h5>
                                <p class="card-text text-muted small flex-grow-1"><?= htmlspecialchars($m['deskripsi']); ?></p>
                                <div class="d-flex justify-content-between align-items-center pt-3 border-top">
                                    <span class="fw-bold fs-5 text-kantin">Rp<?= number_format($m['harga'], 0, ',', '.'); ?></span>
                                    <?php if (isset($_SESSION['id_user']) && ($_SESSION['role'] ?? '') === 'user'): ?>
                                        <a href="<?= BASE_URL; ?>/dashboard/dashboard_user.php?menu=<?= (int)$m['id_menu']; ?>#beli-makanan" class="btn btn-kantin btn-sm px-3">Beli</a>
                                    <?php else: ?>
                                        <a href="<?= BASE_URL; ?>/auth/login.php" class="btn btn-outline-kantin btn-sm px-3">Masuk untuk Beli</a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="col-12">
                    <div class="alert alert-light border">
                        <?= $db_ready ? 'Belum ada data menu kantin.' : 'Pratinjau UI aktif (database belum terhubung di hosting ini).'; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<!--PROFIL KANTIN -->
<section id="profil" class="py-5 bg-kantin-soft border-top border-bottom">
    <div class="container">
        <div class="row g-4 align-items-center">
            <div class="col-lg-7">
                <div class="text-kantin fw-bold small text-uppercase">Profil Kantin</div>
                <h2 class="fw-bold mb-3">Ruang singgah di sela kuliah.</h2>
                <p class="text-secondary mb-3">
                    Kantin Kampus adalah tempat makan, bertemu teman, dan mengisi energi sebelum kelas berikutnya. Nikmati menu rumahan dan minuman favorit di satu tempat.
                </p>
                <div class="row g-3 mt-2
