<?php
session_start();
require_once __DIR__ . '/../config/koneksi.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['daftar'])) {
    header("Location: " . BASE_URL . "/auth/register.php");
    exit;
}

$nama_lengkap = trim($_POST['nama_lengkap'] ?? '');
$npm          = trim($_POST['npm'] ?? '');
$alamat       = trim($_POST['alamat'] ?? '');
$no_telp      = trim($_POST['no_telp'] ?? '');
$email        = trim($_POST['email'] ?? '');
$password     = $_POST['password'] ?? '';
$konfirmasi   = $_POST['konfirmasi_password'] ?? '';
$kode_captcha = strtoupper(trim($_POST['kode_captcha'] ?? ''));
$session_cap  = $_SESSION['captcha_register'] ?? '';

$_SESSION['old_register'] = [
    'nama_lengkap' => $nama_lengkap,
    'npm'          => $npm,
    'alamat'       => $alamat,
    'no_telp'      => $no_telp,
    'email'        => $email,
];

if ($nama_lengkap === '' || $npm === '' || $alamat === '' || $no_telp === '' || $email === '' || $password === '') {
    $_SESSION['error_register'] = "Semua kolom wajib diisi.";
    header("Location: " . BASE_URL . "/auth/register.php");
    exit;
}

if (!ctype_digit($npm)) {
    $_SESSION['error_register'] = "Npm harus berupa angka.";
    header("Location: " . BASE_URL . "/auth/register.php");
    exit;
}
if (!preg_match('/^[0-9]{10,15}$/', $no_telp)) {
    $_SESSION['error_register'] = "Nomor telepon harus terdiri dari 10-15 digit angka.";
    header("Location: " . BASE_URL . "/auth/register.php");
    exit;
}

// 3. Validasi format Email
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $_SESSION['error_register'] = "Format email tidak valid.";
    header("Location: " . BASE_URL . "/auth/register.php");
    exit;
}

// 4. Validasi panjang & kecocokan Password 1 & 2
if (strlen($password) < 6) {
    $_SESSION['error_register'] = "Kata sandi minimal 6 karakter.";
    header("Location: " . BASE_URL . "/auth/register.php");
    exit;
}
if ($password !== $konfirmasi) {
    $_SESSION['error_register'] = "Kata sandi dan konfirmasi kata sandi tidak cocok.";
    header("Location: " . BASE_URL . "/auth/register.php");
    exit;
}

// 5. Validasi Captcha
if ($kode_captcha === '' || $session_cap === '' || $kode_captcha !== $session_cap) {
    unset($_SESSION['captcha_register']);
    $_SESSION['error_register'] = "Kode Captcha salah. Silakan coba lagi.";
    header("Location: " . BASE_URL . "/auth/register.php");
    exit;
}

// 6. Cek duplikasi NPM atau Email
$cek = mysqli_prepare($koneksi, "SELECT id_user FROM users WHERE npm = ? OR email = ?");
mysqli_stmt_bind_param($cek, "ss", $npm, $email);
mysqli_stmt_execute($cek);
mysqli_stmt_store_result($cek);
if (mysqli_stmt_num_rows($cek) > 0) {
    $_SESSION['error_register'] = "NPM atau Email sudah terdaftar. Silakan gunakan akun yang ada.";
    mysqli_stmt_close($cek);
    header("Location: " . BASE_URL . "/auth/register.php");
    exit;
}
mysqli_stmt_close($cek);

// 7. Validasi & Upload Foto Profil
if (!isset($_FILES['foto']) || $_FILES['foto']['error'] !== UPLOAD_ERR_OK) {
    $_SESSION['error_register'] = "Foto profil wajib diunggah.";
    header("Location: " . BASE_URL . "/auth/register.php");
    exit;
}

$ekstensi_valid = ['jpg', 'jpeg', 'png'];
$nama_file_asli = $_FILES['foto']['name'];
$ukuran_file    = $_FILES['foto']['size'];
$tmp_file       = $_FILES['foto']['tmp_name'];
$ekstensi       = strtolower(pathinfo($nama_file_asli, PATHINFO_EXTENSION));

if (!in_array($ekstensi, $ekstensi_valid)) {
    $_SESSION['error_register'] = "Format foto harus JPG atau PNG.";
    header("Location: " . BASE_URL . "/auth/register.php");
    exit;
}
if ($ukuran_file > 2 * 1024 * 1024) {
    $_SESSION['error_register'] = "Ukuran foto maksimal 2MB.";
    header("Location: " . BASE_URL . "/auth/register.php");
    exit;
}
if (@getimagesize($tmp_file) === false) {
    $_SESSION['error_register'] = "File yang diunggah harus berupa gambar yang valid.";
    header("Location: " . BASE_URL . "/auth/register.php");
    exit;
}

$img_dir = ROOT_PATH . '/img';
if (!is_dir($img_dir)) {
    mkdir($img_dir, 0755, true);
}

$nama_foto_baru = "user_" . $npm . "_" . time() . "." . $ekstensi;
$tujuan_upload  = $img_dir . "/" . $nama_foto_baru;

if (!move_uploaded_file($tmp_file, $tujuan_upload)) {
    $_SESSION['error_register'] = "Gagal mengunggah foto profil ke folder img/.";
    header("Location: " . BASE_URL . "/auth/register.php");
    exit;
}

// 8. Simpan ke database
$hash_password = password_hash($password, PASSWORD_DEFAULT);
$stmt = mysqli_prepare($koneksi, "INSERT INTO users (nama_lengkap, npm, alamat, no_telp, email, password, foto, role, status) VALUES (?, ?, ?, ?, ?, ?, ?, 'user', 'Aktif')");
mysqli_stmt_bind_param($stmt, "sssssss", $nama_lengkap, $npm, $alamat, $no_telp, $email, $hash_password, $nama_foto_baru);

$berhasil = false;
try {
    $berhasil = mysqli_stmt_execute($stmt);
} catch (mysqli_sql_exception $e) {
    $berhasil = false;
}

if ($berhasil) {
    unset($_SESSION['captcha_register'], $_SESSION['old_register']);
    $_SESSION['sukses_login'] = "Pendaftaran berhasil! Silakan masuk menggunakan NPM atau Email Anda.";
    header("Location: " . BASE_URL . "/auth/login.php");
} else {
    if (file_exists($tujuan_upload)) {
        unlink($tujuan_upload);
    }
    $_SESSION['error_register'] = "Terjadi kesalahan saat menyimpan data.";
    header("Location: " . BASE_URL . "/auth/register.php");
}
mysqli_stmt_close($stmt);
exit;