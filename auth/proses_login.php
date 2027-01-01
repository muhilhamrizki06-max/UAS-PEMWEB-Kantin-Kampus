<?php
session_start();
require_once __DIR__ . '/../config/koneksi.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['masuk'])) {
    header("Location: " . BASE_URL . "/auth/login.php");
    exit;
}

$identitas = trim($_POST['identitas'] ?? '');
$password  = $_POST['password'] ?? '';

if ($identitas === '' || $password === '') {
    $_SESSION['error_login'] = "NPM/Email dan kata sandi wajib diisi.";
    header("Location: " . BASE_URL . "/auth/login.php");
    exit;
}

if (!($koneksi instanceof mysqli)) {
    $_SESSION['error_login'] = "Mode pratinjau tanpa database aktif: login hanya tersedia di lingkungan dengan MySQL (XAMPP lokal).";
    header("Location: " . BASE_URL . "/auth/login.php");
    exit;
}

$stmt = mysqli_prepare($koneksi, "SELECT id_user, nama_lengkap, npm, email, password, foto, role, status FROM users WHERE npm = ? OR email = ? LIMIT 1");
if (!$stmt) {
    $_SESSION['error_login'] = "Gagal memproses permintaan login.";
    header("Location: " . BASE_URL . "/auth/login.php");
    exit;
}

mysqli_stmt_bind_param($stmt, "ss", $identitas, $identitas);
mysqli_stmt_execute($stmt);
$hasil = mysqli_stmt_get_result($stmt);
$user  = $hasil ? mysqli_fetch_assoc($hasil) : null;
mysqli_stmt_close($stmt);

if (!$user || !password_verify($password, $user['password'])) {
    $_SESSION['error_login'] = "NPM/Email atau kata sandi salah.";
    header("Location: " . BASE_URL . "/auth/login.php");
    exit;
}

if ($user['status'] !== 'Aktif') {
    $_SESSION['error_login'] = "Akun Anda berstatus Nonaktif. Silakan hubungi Admin.";
    header("Location: " . BASE_URL . "/auth/login.php");
    exit;
}

session_regenerate_id(true);
$_SESSION['id_user']      = $user['id_user'];
$_SESSION['nama_lengkap'] = $user['nama_lengkap'];
$_SESSION['npm']          = $user['npm'];
$_SESSION['foto']         = $user['foto'];
$_SESSION['role']         = $user['role'];

if ($user['role'] === 'admin') {
    header("Location: " . BASE_URL . "/dashboard/dashboard_admin.php");
} else {
    header("Location: " . BASE_URL . "/dashboard/dashboard_user.php");
}
exit;
