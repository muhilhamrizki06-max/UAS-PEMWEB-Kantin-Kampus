<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../config/koneksi.php';

if (isset($_SESSION['id_user'])) {
    $tujuan = (($_SESSION['role'] ?? '') === 'admin')
        ? BASE_URL . '/dashboard/dashboard_admin.php'
        : BASE_URL . '/dashboard/dashboard_user.php';
    header("Location: " . $tujuan);
    exit;
}

$flash_error = $_SESSION['error_register'] ?? '';
$old         = $_SESSION['old_register'] ?? [];
unset($_SESSION['error_register'], $_SESSION['old_register']);

include ROOT_PATH . '/layouts/header.php';
?>

<section class="py-5 bg-kantin-soft">
    <div class="container">
        <div class="mb-4">
            <a href="<?= BASE_URL; ?>/index.php" class="text-decoration-none text-kantin small fw-semibold">&larr; Kembali ke Beranda</a>
            <div class="text-kantin fw-bold small text-uppercase mt-2">Akun Pembeli/Kantin Kampus</div>
            <h2 class="fw-bold mb-1">Daftar sebagai pembeli</h2>
            <p class="text-muted mb-0">Buat akun mahasiswa untuk memesan makanan dan minuman dari kantin</p>
        </div>

        <?php if ($flash_error !== ''): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?= htmlspecialchars($flash_error); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <form action="<?= BASE_URL; ?>/auth/proses_register.php" method="POST" enctype="multipart/form-data">
        <div class="card border-0 shadow-sm rounded-4 p-4 p-md-5 bg-white">
            <div class="row g-4">
                <!--DATA DIRI-->
                <div class="col-lg-6 border-end-lg pe-lg-4">
                    <div class="d-flex align-items-center gap-2 mb-3">
                        <span class="badge bg-kantin-cream text-kantin px-2 py-2">01</span>
                        <div>
                            <h5 class="fw-bold mb-0">Data diri</h5>
                            <small class="text-muted">Lengkapi informasi mahasiswa.</small>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Nama lengkap</label>
                        <input type="text" name="nama_lengkap" class="form-control" placeholder="Mis. Nabila Putri"
                            value="<?= htmlspecialchars($old['nama_lengkap'] ?? ''); ?>" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">NPM</label>
                        <input type="text" name="npm" class="form-control" placeholder="Masukkan nomor pokok mahasiswa"
                            pattern="[0-9]+" title="NPM harus berupa angka"
                            value="<?= htmlspecialchars($old['npm'] ?? ''); ?>" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Alamat</label>
                        <textarea name="alamat" rows="3" class="form-control" placeholder="Jalan, nomor, dan kota"
                            required><?= htmlspecialchars($old['alamat'] ?? ''); ?></textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Nomor telepon</label>
                        <input type="text" name="no_telp" class="form-control" placeholder="08xxxxxxxxxx"
                            pattern="[0-9]{10,15}" title="Masukkan nomor telepon"
                            value="<?= htmlspecialchars($old['no_telp'] ?? ''); ?>" required>
                    </div>

                    <div class="mb-0">
                        <label class="form-label fw-semibold">Email</label>
                        <input type="email" name="email" class="form-control" placeholder="nama@email.com"
                            value="<?= htmlspecialchars($old['email'] ?? ''); ?>" required>
                    </div>
                </div>

                <!--KEAMANAN AKUN -->
                <div class="col-lg-6 ps-lg-4">
                    <div class="d-flex align-items-center gap-2 mb-3">
                        <span class="badge bg-kantin-cream text-kantin px-2 py-2">02</span>
                        <div>
                            <h5 class="fw-bold mb-0">Keamanan akun &amp; foto</h5>
                            <small class="text-muted">Atur kata sandi dan foto profil.</small>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Kata sandi</label>
                        <input type="password" name="password" class="form-control" placeholder="Minimal 6 karakter"
                            minlength="6" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Konfirmasi kata sandi</label>
                        <input type="password" name="konfirmasi_password" class="form-control"
                            placeholder="Ulangi kata sandi" minlength="6" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Captcha</label>
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <input type="text" name="kode_captcha" id="inputCaptcha" class="form-control text-uppercase flex-grow-1"
                                style="min-width: 120px;" placeholder="Ketik kode" maxlength="5" autocomplete="off" required>
                            <img id="imgCaptcha" src="<?= BASE_URL; ?>/auth/captcha.php?t=<?= time(); ?>" alt="Kode Captcha"
                                class="border rounded-3 bg-kantin-cream"
                                style="height: 44px; width: 155px; object-fit: contain; cursor: pointer;"
                                title="Klik untuk ganti kode captcha">
                            <button type="button" id="btnRefreshCaptcha" class="btn btn-outline-kantin btn-sm px-3" style="height: 44px;"
                                title="Ganti kode captcha">
                                &#x21bb; Ganti
                            </button>
                        </div>
                        <small class="text-muted d-block mt-1">Klik gambar atau tombol Ganti untuk memperbarui kode captcha.</small>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Foto profil</label>
                        <div class="border rounded-3 p-3 bg-kantin-soft d-flex align-items-center gap-3">
                            <img id="previewFoto" src="https://placehold.co/80x80/fce8dc/c84b11?text=Foto"
                                alt="Pratinjau foto" class="rounded-3 border"
                                style="width: 72px; height: 72px; object-fit: cover;">
                            <div class="flex-grow-1">
                                <input type="file" name="foto" id="inputFoto" class="form-control form-control-sm"
                                    accept="image/jpeg,image/png" required>
                                <small class="text-muted d-block mt-1">Format JPG atau PNG (maks. 2MB).</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <hr class="my-4">

            <div class="d-flex flex-column flex-sm-row justify-content-between align-items-center gap-3">
                <div class="small text-muted">
                    Sudah punya akun? <a href="<?= BASE_URL; ?>/auth/login.php" class="text-kantin fw-semibold text-decoration-none">Masuk ke
                        akun</a>
                </div>
                <button type="submit" name="daftar" class="btn btn-kantin px-4 py-2 fw-semibold">Daftar sekarang
                    &rarr;</button>
            </div>
        </div>
        </form>
        </div>
</section>

<script>
    function refreshCaptcha() {
        const img = document.getElementById('imgCaptcha');
        const input = document.getElementById('inputCaptcha');
        img.src = '<?= BASE_URL; ?>/auth/captcha.php?t=' + Date.now() + '&r=' + Math.random().toString(36).slice(2, 7);
        input.value = '';
        input.focus();
    }

    document.getElementById('btnRefreshCaptcha').addEventListener('click', refreshCaptcha);
    document.getElementById('imgCaptcha').addEventListener('click', refreshCaptcha);

    document.getElementById('inputFoto').addEventListener('change', function (e) {
        const file = e.target.files[0];
        if (file) {
            const reader = new FileReader();
            reader.onload = function (evt) {
                document.getElementById('previewFoto').src = evt.target.result;
            };
            reader.readAsDataURL(file);
        }
    });
</script>

<?php include ROOT_PATH . '/layouts/footer.php'; ?>