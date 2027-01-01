<?php
require_once __DIR__ . '/config/koneksi.php';
include ROOT_PATH . '/layouts/header.php';

$pesan_alert = "";
$tipe_alert  = "success";

// Proses kirim form kontak
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['kirim_kontak'])) {
    $nama  = trim($_POST['nama'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $pesan = trim($_POST['pesan'] ?? '');

    if ($nama === '' || $email === '' || $pesan === '') {
        $pesan_alert = "Semua kolom kontak wajib diisi.";
        $tipe_alert  = "danger";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $pesan_alert = "Format email tidak valid (contoh: nama@email.com).";
        $tipe_alert  = "danger";
    } else {
        $stmt = mysqli_prepare($koneksi, "INSERT INTO kontak (nama, email, pesan) VALUES (?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "sss", $nama, $email, $pesan);
        if (mysqli_stmt_execute($stmt)) {
            $pesan_alert = "Pesan Anda berhasil dikirim ke pihak kantin. Terima kasih!";
            $tipe_alert  = "success";
        } else {
            $pesan_alert = "Gagal mengirim pesan. Silakan coba lagi.";
            $tipe_alert  = "danger";
        }
        mysqli_stmt_close($stmt);
    }
}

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
            <?php if ($query_menu && mysqli_num_rows($query_menu) > 0): ?>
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
                    <div class="alert alert-light border">Belum ada data menu kantin.</div>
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
                <div class="row g-3 mt-2">
                    <div class="col-sm-6">
                        <div class="p-3 bg-white rounded-3 border h-100">
                            <div class="small text-muted">Lokasi</div>
                            <div class="fw-semibold">Lantai 1</div>
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="p-3 bg-white rounded-3 border h-100">
                            <div class="small text-muted">Jam Buka</div>
                            <div class="fw-semibold">Senin–Jumat, 08.00–16.00</div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="p-4 bg-white rounded-4 border shadow-sm">
                    <h5 class="fw-bold mb-2">Ingin memesan makanan?</h5>
                    <p class="text-muted small mb-3">
                        Daftar akun mahasiswa menggunakan NPM untuk masuk ke dashboard pembeli dan melakukan pemesanan makanan kantin.
                    </p>
                    <div class="d-flex gap-2">
                        <a href="<?= BASE_URL; ?>/auth/register.php" class="btn btn-kantin">Daftar Pembeli</a>
                        <a href="<?= BASE_URL; ?>/auth/login.php" class="btn btn-outline-kantin">Masuk Akun</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!--GALERI -->
<section id="galeri" class="py-5">
    <div class="container">
        <div class="mb-4">
            <div class="text-kantin fw-bold small text-uppercase">Galeri</div>
            <h2 class="fw-bold mb-1">Suasana kantin</h2>
            <p class="text-muted mb-0">Intip suasana makan dan momen di sela perkuliahan.</p>
        </div>

        <div class="row g-3">
            <?php if ($query_galeri && mysqli_num_rows($query_galeri) > 0): ?>
                <?php while ($g = mysqli_fetch_assoc($query_galeri)): ?>
                    <div class="col-sm-6 col-md-4">
                        <div class="card border-0 shadow-sm rounded-4 overflow-hidden h-100">
                            <img src="<?= BASE_URL; ?>/img/<?= htmlspecialchars($g['foto']); ?>" class="card-img-top menu-img"
                                 alt="<?= htmlspecialchars($g['judul']); ?>"
                                 onerror="this.src='https://placehold.co/600x400/fce8dc/c84b11?text=<?= urlencode($g['judul']); ?>';">
                            <div class="card-body py-2">
                                <div class="fw-semibold small"><?= htmlspecialchars($g['judul']); ?></div>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="col-sm-6 col-md-4">
                    <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
                        <img src="https://placehold.co/600x400/fce8dc/c84b11?text=Jam+Makan+Siang" class="card-img-top menu-img" alt="Jam makan siang">
                        <div class="card-body py-2"><div class="fw-semibold small">Jam makan siang</div></div>
                    </div>
                </div>
                <div class="col-sm-6 col-md-4">
                    <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
                        <img src="https://placehold.co/600x400/fff8f3/c84b11?text=Dari+Dapur+Kantin" class="card-img-top menu-img" alt="Dari dapur kantin">
                        <div class="card-body py-2"><div class="fw-semibold small">Dari dapur kantin</div></div>
                    </div>
                </div>
                <div class="col-sm-6 col-md-4">
                    <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
                        <img src="https://placehold.co/600x400/fce8dc/c84b11?text=Ngopi+Bareng+Teman" class="card-img-top menu-img" alt="Ngopi bareng teman">
                        <div class="card-body py-2"><div class="fw-semibold small">Ngopi bareng teman</div></div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<!--ARTIKEL & ULASAN -->
<section id="artikel" class="py-5 bg-white border-top">
    <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
            <div>
                <div class="text-kantin fw-bold small text-uppercase">Artikel &amp; Ulasan</div>
                <h2 class="fw-bold mb-1">Ulasan &amp; cerita kantin</h2>
                <p class="text-muted mb-0">Ulasan, foto makanan, dan cerita dari mahasiswa tentang suasana kantin.</p>
            </div>
            <?php if (isset($_SESSION['id_user']) && ($_SESSION['role'] ?? '') === 'user'): ?>
                <a href="<?= BASE_URL; ?>/dashboard/dashboard_user.php#artikel-saya" class="btn btn-kantin btn-sm px-3">+ Tulis Ulasan &amp; Foto</a>
            <?php elseif (!isset($_SESSION['id_user'])): ?>
                <a href="<?= BASE_URL; ?>/auth/login.php" class="btn btn-outline-kantin btn-sm px-3">Masuk untuk Tulis Ulasan</a>
            <?php endif; ?>
        </div>

        <div class="row g-4">
            <?php if ($query_artikel && mysqli_num_rows($query_artikel) > 0): ?>
                <?php while ($ar = mysqli_fetch_assoc($query_artikel)): ?>
                    <?php
                    $isi_plain = trim($ar['isi']);
                    $ringkasan = mb_strlen($isi_plain) > 130
                        ? mb_substr($isi_plain, 0, 130) . '...'
                        : $isi_plain;
                    $modal_id = 'modalArtikel' . (int)$ar['id_artikel'];
                    ?>
                    <div class="col-md-4">
                        <div class="card h-100 border-0 shadow-sm rounded-4 bg-kantin-soft overflow-hidden d-flex flex-column">
                            <?php if (!empty($ar['foto'])): ?>
                                <img src="<?= BASE_URL; ?>/img/<?= htmlspecialchars($ar['foto']); ?>" class="card-img-top menu-img"
                                     alt="<?= htmlspecialchars($ar['judul']); ?>"
                                     onerror="this.style.display='none';">
                            <?php endif; ?>
                            <div class="card-body p-4 d-flex flex-column flex-grow-1">
                                <div class="small text-kantin fw-semibold mb-1">
                                    <?= htmlspecialchars($ar['nama_lengkap'] ?? 'Mahasiswa'); ?>
                                    &bull; <?= date('d M Y', strtotime($ar['updated_at'])); ?>
                                </div>
                                <h5 class="fw-bold mb-2"><?= htmlspecialchars($ar['judul']); ?></h5>
                                <p class="text-muted small flex-grow-1 mb-3"><?= nl2br(htmlspecialchars($ringkasan)); ?></p>
                                <div>
                                    <button type="button" class="btn btn-outline-kantin btn-sm px-3"
                                            data-bs-toggle="modal" data-bs-target="#<?= $modal_id; ?>">
                                        Baca selengkapnya
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="modal fade" id="<?= $modal_id; ?>" tabindex="-1" aria-hidden="true">
                        <div class="modal-dialog modal-dialog-centered modal-lg">
                            <div class="modal-content rounded-4 border-0">
                                <div class="modal-header border-bottom-0 pb-0">
                                    <div>
                                        <div class="small text-kantin fw-semibold">
                                            <?= htmlspecialchars($ar['nama_lengkap'] ?? 'Mahasiswa'); ?>
                                            &bull; <?= date('d M Y, H:i', strtotime($ar['updated_at'])); ?>
                                        </div>
                                        <h5 class="modal-title fw-bold mt-1"><?= htmlspecialchars($ar['judul']); ?></h5>
                                    </div>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                                </div>
                                <div class="modal-body pt-3">
                                    <?php if (!empty($ar['foto'])): ?>
                                        <img src="<?= BASE_URL; ?>/img/<?= htmlspecialchars($ar['foto']); ?>"
                                             alt="<?= htmlspecialchars($ar['judul']); ?>"
                                             class="img-fluid rounded-3 mb-3 w-100"
                                             style="max-height: 360px; object-fit: cover;"
                                             onerror="this.style.display='none';">
                                    <?php endif; ?>
                                    <p class="mb-0 text-secondary" style="line-height: 1.7;"><?= nl2br(htmlspecialchars($ar['isi'])); ?></p>
                                </div>
                                <div class="modal-footer border-top-0">
                                    <button type="button" class="btn btn-kantin btn-sm px-4" data-bs-dismiss="modal">Tutup</button>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="col-12">
                    <div class="alert alert-light border mb-0">Belum ada artikel atau ulasan yang diterbitkan.</div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<!--KONTAK -->
<section id="kontak" class="py-5 bg-kantin-soft border-top">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-5">
                <div class="text-kantin fw-bold small text-uppercase">04 / Kontak</div>
                <h2 class="fw-bold mb-2">Ada yang ingin ditanyakan?</h2>
                <p class="text-muted">Kirim pesan lewat formulir atau mampir langsung ke kantin.</p>
                <div class="mt-3 small">
                    <div class="mb-2"><strong>Lokasi:</strong> Gedung Student Center, Lantai 1</div>
                    <div><strong>Jam buka:</strong> Senin–Jumat, 08.00–16.00</div>
                </div>
            </div>
            <div class="col-lg-7">
                <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
                    <?php if ($pesan_alert !== ""): ?>
                        <div class="alert alert-<?= $tipe_alert; ?> alert-dismissible fade show" role="alert">
                            <?= htmlspecialchars($pesan_alert); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>
                    <form method="POST" action="<?= BASE_URL; ?>/index.php#kontak">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Nama</label>
                                <input type="text" name="nama" class="form-control" placeholder="Nama lengkap" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Email</label>
                                <input type="email" name="email" class="form-control" placeholder="nama@email.com" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Pesan</label>
                                <textarea name="pesan" rows="4" class="form-control" placeholder="Tulis pesanmu di sini..." required></textarea>
                            </div>
                            <div class="col-12">
                                <button type="submit" name="kirim_kontak" class="btn btn-kantin px-4">Kirim pesan</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>

<?php include ROOT_PATH . '/layouts/footer.php'; ?>
