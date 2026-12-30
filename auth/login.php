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

$sukses = $_SESSION['sukses_login'] ?? '';
$error  = $_SESSION['error_login'] ?? '';
unset($_SESSION['sukses_login'], $_SESSION['error_login']);

include ROOT_PATH . '/layouts/header.php';
?>

<section class="py-5 bg-kantin-soft" style="min-height: 75vh;">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6 col-lg-5">
                <div class="card border-0 shadow-sm rounded-4 p-4 p-md-5 bg-white">
                    <div class="text-kantin fw-bold small text-uppercase mb-1">Akses Akun</div>
                    <h3 class="fw-bold mb-1">Masuk ke Kantin Kampus</h3>
                    <p class="text-muted small mb-4">Gunakan NPM atau Email terdaftar untuk masuk sebagai pembeli atau admin.</p>

                    <?php if ($sukses !== ''): ?>
                        <div class="alert alert-success small"><?= htmlspecialchars($sukses); ?></div>
                    <?php endif; ?>
                    <?php if ($error !== ''): ?>
                        <div class="alert alert-danger small"><?= htmlspecialchars($error); ?></div>
                    <?php endif; ?>

                    <form action="<?= BASE_URL; ?>/auth/proses_login.php" method="POST">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">NPM atau Email</label>
                            <input type="text" name="identitas" class="form-control" placeholder="Masukkan NPM atau email" required>
                        </div>
                        <div class="mb-4">
                            <label class="form-label fw-semibold">Kata sandi</label>
                            <input type="password" name="password" class="form-control" placeholder="Masukkan kata sandi" required>
                        </div>
                        <button type="submit" name="masuk" class="btn btn-kantin w-100 py-2 fw-semibold">Masuk</button>
                    </form>

                    <div class="text-center mt-4 small text-muted">
                        Belum punya akun ? <a href="<?= BASE_URL; ?>/auth/register.php" class="text-kantin fw-semibold text-decoration-none">Daftar sekarang</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php include ROOT_PATH . '/layouts/footer.php'; ?>