<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../config/koneksi.php';

// Lindungi halaman: hanya untuk user yang sudah login sebagai 'user'
if (!isset($_SESSION['id_user'])) {
    $_SESSION['error_login'] = "Silakan masuk terlebih dahulu untuk mengakses Dashboard Pembeli.";
    header("Location: " . BASE_URL . "/auth/login.php");
    exit;
}
if (($_SESSION['role'] ?? '') !== 'user') {
    header("Location: " . BASE_URL . "/dashboard/dashboard_admin.php");
    exit;
}

$id_user = (int) $_SESSION['id_user'];
$alert_msg  = "";
$alert_type = "success";

// ---------------------------------------------------------
// 1. PROSES UPDATE PROFIL USER
// ---------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan_profil'])) {
    $nama_lengkap = trim($_POST['nama_lengkap'] ?? '');
    $alamat       = trim($_POST['alamat'] ?? '');
    $no_telp      = trim($_POST['no_telp'] ?? '');
    $email        = trim($_POST['email'] ?? '');

    if ($nama_lengkap === '' || $alamat === '' || $no_telp === '' || $email === '') {
        $alert_msg  = "Nama lengkap, alamat, nomor telepon, dan email wajib diisi.";
        $alert_type = "danger";
    } elseif (!preg_match('/^[0-9]{10,15}$/', $no_telp)) {
        $alert_msg  = "Nomor telepon harus terdiri dari 10-15 digit angka.";
        $alert_type = "danger";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $alert_msg  = "Format email tidak valid.";
        $alert_type = "danger";
    } else {
        // Ambil foto lama dulu
        $q_lama = mysqli_query($koneksi, "SELECT foto FROM users WHERE id_user = $id_user");
        $d_lama = mysqli_fetch_assoc($q_lama);
        $foto_lama = $d_lama['foto'] ?? 'default.png';
        $foto_nama = $foto_lama;
        $foto_baru_path = null;
        $upload_error = false;

        // Jika ada foto baru diunggah
        if (isset($_FILES['foto_profil']) && $_FILES['foto_profil']['error'] !== UPLOAD_ERR_NO_FILE) {
            if ($_FILES['foto_profil']['error'] !== UPLOAD_ERR_OK) {
                $alert_msg    = "Gagal mengunggah foto profil.";
                $alert_type   = "danger";
                $upload_error = true;
            } else {
                $ext = strtolower(pathinfo($_FILES['foto_profil']['name'], PATHINFO_EXTENSION));
                if (!in_array($ext, ['jpg', 'jpeg', 'png'])) {
                    $alert_msg    = "Format foto profil harus JPG atau PNG.";
                    $alert_type   = "danger";
                    $upload_error = true;
                } elseif ($_FILES['foto_profil']['size'] > 2 * 1024 * 1024) {
                    $alert_msg    = "Ukuran foto profil maksimal 2MB.";
                    $alert_type   = "danger";
                    $upload_error = true;
                } else {
                    if (!is_dir(ROOT_PATH . '/img')) {
                        mkdir(ROOT_PATH . '/img', 0755, true);
                    }
                    $foto_baru = "user_" . $id_user . "_" . time() . "." . $ext;
                    if (move_uploaded_file($_FILES['foto_profil']['tmp_name'], ROOT_PATH . "/img/" . $foto_baru)) {
                        $foto_nama = $foto_baru;
                        $foto_baru_path = ROOT_PATH . "/img/" . $foto_baru;
                    } else {
                        $alert_msg    = "Gagal menyimpan file foto profil.";
                        $alert_type   = "danger";
                        $upload_error = true;
                    }
                }
            }
        }

        if (!$upload_error) {
            $stmt = mysqli_prepare($koneksi, "UPDATE users SET nama_lengkap = ?, alamat = ?, no_telp = ?, email = ?, foto = ? WHERE id_user = ?");
            mysqli_stmt_bind_param($stmt, "sssssi", $nama_lengkap, $alamat, $no_telp, $email, $foto_nama, $id_user);
            $sukses_update = false;
            try {
                $sukses_update = mysqli_stmt_execute($stmt);
            } catch (mysqli_sql_exception $e) {
                $sukses_update = false;
            }
            if ($sukses_update) {
                if ($foto_baru_path !== null && $foto_lama !== '' && $foto_lama !== 'default.png' && is_file(ROOT_PATH . "/img/" . $foto_lama)) {
                    unlink(ROOT_PATH . "/img/" . $foto_lama);
                }
                $_SESSION['nama_lengkap'] = $nama_lengkap;
                $_SESSION['foto']         = $foto_nama;
                $alert_msg  = "Profil berhasil diperbarui.";
                $alert_type = "success";
            } else {
                if ($foto_baru_path !== null && is_file($foto_baru_path)) {
                    unlink($foto_baru_path);
                }
                $alert_msg  = "Gagal memperbarui profil (pastikan email belum dipakai akun lain).";
                $alert_type = "danger";
            }
            mysqli_stmt_close($stmt);
        }
    }
}

// ---------------------------------------------------------
// 2. PROSES BELI MAKANAN
// ---------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['beli_makanan'])) {
    $id_menu = (int) ($_POST['id_menu'] ?? 0);
    $jumlah  = (int) ($_POST['jumlah'] ?? 1);

    if ($id_menu <= 0 || $jumlah <= 0) {
        $alert_msg  = "Pilih menu dan jumlah porsi minimal 1.";
        $alert_type = "danger";
    } else {
        $stmt_m = mysqli_prepare($koneksi, "SELECT harga, nama_menu FROM menu WHERE id_menu = ?");
        mysqli_stmt_bind_param($stmt_m, "i", $id_menu);
        mysqli_stmt_execute($stmt_m);
        $res_m = mysqli_stmt_get_result($stmt_m);
        $menu_row = mysqli_fetch_assoc($res_m);
        mysqli_stmt_close($stmt_m);

        if (!$menu_row) {
            $alert_msg  = "Menu tidak ditemukan.";
            $alert_type = "danger";
        } else {
            $total_harga = (int)$menu_row['harga'] * $jumlah;
            $stmt_p = mysqli_prepare($koneksi, "INSERT INTO pesanan (id_user, id_menu, jumlah, total_harga, status_pesanan) VALUES (?, ?, ?, ?, 'Diproses')");
            mysqli_stmt_bind_param($stmt_p, "iiii", $id_user, $id_menu, $jumlah, $total_harga);
            if (mysqli_stmt_execute($stmt_p)) {
                $alert_msg  = "Pesanan " . $menu_row['nama_menu'] . " (x" . $jumlah . ") berhasil dibuat! Total: Rp" . number_format($total_harga, 0, ',', '.');
                $alert_type = "success";
            } else {
                $alert_msg  = "Gagal memproses pesanan.";
                $alert_type = "danger";
            }
            mysqli_stmt_close($stmt_p);
        }
    }
}

// ---------------------------------------------------------
// 3. PROSES CRUD GALERI MILIK USER
// ---------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan_galeri'])) {
    $id_galeri = (int) ($_POST['id_galeri'] ?? 0);
    $judul_g   = trim($_POST['judul_galeri'] ?? '');
    $status_g  = ($_POST['status_galeri'] ?? 'Terbit') === 'Draf' ? 'Draf' : 'Terbit';

    if ($judul_g === '') {
        $alert_msg  = "Judul foto galeri wajib diisi.";
        $alert_type = "danger";
    } elseif ($id_galeri === 0) {
        // Tambah galeri baru (wajib upload foto)
        if (!isset($_FILES['foto_galeri']) || $_FILES['foto_galeri']['error'] !== UPLOAD_ERR_OK) {
            $alert_msg  = "Silakan pilih file foto galeri terlebih dahulu.";
            $alert_type = "danger";
        } else {
            $ext = strtolower(pathinfo($_FILES['foto_galeri']['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, ['jpg', 'jpeg', 'png'])) {
                $alert_msg  = "Format foto galeri harus JPG atau PNG.";
                $alert_type = "danger";
            } elseif ($_FILES['foto_galeri']['size'] > 2 * 1024 * 1024) {
                $alert_msg  = "Ukuran foto galeri maksimal 2MB.";
                $alert_type = "danger";
            } else {
                if (!is_dir(ROOT_PATH . '/img')) {
                    mkdir(ROOT_PATH . '/img', 0755, true);
                }
                $nama_g = "galeri_" . $id_user . "_" . time() . "." . $ext;
                if (move_uploaded_file($_FILES['foto_galeri']['tmp_name'], ROOT_PATH . "/img/" . $nama_g)) {
                    $stmt_g = mysqli_prepare($koneksi, "INSERT INTO galeri (id_user, judul, foto, status) VALUES (?, ?, ?, ?)");
                    mysqli_stmt_bind_param($stmt_g, "isss", $id_user, $judul_g, $nama_g, $status_g);
                    mysqli_stmt_execute($stmt_g);
                    mysqli_stmt_close($stmt_g);
                    $alert_msg  = "Foto galeri berhasil ditambahkan.";
                    $alert_type = "success";
                } else {
                    $alert_msg  = "Gagal menyimpan file foto galeri.";
                    $alert_type = "danger";
                }
            }
        }
    } else {
        // Edit galeri milik user
        $cek_g = mysqli_query($koneksi, "SELECT foto FROM galeri WHERE id_galeri = $id_galeri AND id_user = $id_user");
        if ($row_g = mysqli_fetch_assoc($cek_g)) {
            $foto_lama_g = $row_g['foto'];
            $nama_g = $foto_lama_g;
            $baru_g_uploaded = false;
            $upload_ok = true;
            if (isset($_FILES['foto_galeri']) && $_FILES['foto_galeri']['error'] !== UPLOAD_ERR_NO_FILE) {
                if ($_FILES['foto_galeri']['error'] !== UPLOAD_ERR_OK) {
                    $alert_msg  = "Gagal mengunggah foto galeri.";
                    $alert_type = "danger";
                    $upload_ok  = false;
                } else {
                    $ext = strtolower(pathinfo($_FILES['foto_galeri']['name'], PATHINFO_EXTENSION));
                    if (!in_array($ext, ['jpg', 'jpeg', 'png'])) {
                        $alert_msg  = "Format foto galeri harus JPG atau PNG.";
                        $alert_type = "danger";
                        $upload_ok  = false;
                    } elseif ($_FILES['foto_galeri']['size'] > 2 * 1024 * 1024) {
                        $alert_msg  = "Ukuran foto galeri maksimal 2MB.";
                        $alert_type = "danger";
                        $upload_ok  = false;
                    } else {
                        if (!is_dir(ROOT_PATH . '/img')) {
                            mkdir(ROOT_PATH . '/img', 0755, true);
                        }
                        $baru_g = "galeri_" . $id_user . "_" . time() . "." . $ext;
                        if (move_uploaded_file($_FILES['foto_galeri']['tmp_name'], ROOT_PATH . "/img/" . $baru_g)) {
                            $nama_g = $baru_g;
                            $baru_g_uploaded = true;
                        } else {
                            $alert_msg  = "Gagal menyimpan file foto galeri.";
                            $alert_type = "danger";
                            $upload_ok  = false;
                        }
                    }
                }
            }
            if ($upload_ok) {
                $stmt_eg = mysqli_prepare($koneksi, "UPDATE galeri SET judul = ?, foto = ?, status = ? WHERE id_galeri = ? AND id_user = ?");
                mysqli_stmt_bind_param($stmt_eg, "sssii", $judul_g, $nama_g, $status_g, $id_galeri, $id_user);
                mysqli_stmt_execute($stmt_eg);
                mysqli_stmt_close($stmt_eg);
                if ($baru_g_uploaded && $foto_lama_g !== '' && is_file(ROOT_PATH . "/img/" . $foto_lama_g)) {
                    unlink(ROOT_PATH . "/img/" . $foto_lama_g);
                }
                $alert_msg  = "Data galeri berhasil diperbarui.";
                $alert_type = "success";
            }
        }
    }
}

if (isset($_GET['hapus_galeri'])) {
    $id_del = (int) $_GET['hapus_galeri'];
    $stmt_fg = mysqli_prepare($koneksi, "SELECT foto FROM galeri WHERE id_galeri = ? AND id_user = ?");
    mysqli_stmt_bind_param($stmt_fg, "ii", $id_del, $id_user);
    mysqli_stmt_execute($stmt_fg);
    $res_fg = mysqli_stmt_get_result($stmt_fg);
    $row_fg = mysqli_fetch_assoc($res_fg);
    mysqli_stmt_close($stmt_fg);

    $stmt_dg = mysqli_prepare($koneksi, "DELETE FROM galeri WHERE id_galeri = ? AND id_user = ?");
    mysqli_stmt_bind_param($stmt_dg, "ii", $id_del, $id_user);
    mysqli_stmt_execute($stmt_dg);
    $terhapus = mysqli_stmt_affected_rows($stmt_dg) > 0;
    mysqli_stmt_close($stmt_dg);

    if ($terhapus && $row_fg && !empty($row_fg['foto']) && is_file(ROOT_PATH . "/img/" . $row_fg['foto'])) {
        unlink(ROOT_PATH . "/img/" . $row_fg['foto']);
    }
    header("Location: " . BASE_URL . "/dashboard/dashboard_user.php#galeri-saya");
    exit;
}

// ---------------------------------------------------------
// 4. PROSES CRUD ARTIKEL & ULASAN MILIK USER (DENGAN FOTO)
// ---------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan_artikel'])) {
    $id_artikel = (int) ($_POST['id_artikel'] ?? 0);
    $judul_a    = trim($_POST['judul_artikel'] ?? '');
    $isi_a      = trim($_POST['isi_artikel'] ?? '');
    $status_a   = ($_POST['status_artikel'] ?? 'Terbit') === 'Draf' ? 'Draf' : 'Terbit';
    $hapus_foto_a = isset($_POST['hapus_foto_artikel']);

    if ($judul_a === '' || $isi_a === '') {
        $alert_msg  = "Judul dan isi ulasan/artikel wajib diisi.";
        $alert_type = "danger";
    } elseif ($id_artikel === 0) {
        $foto_a = null;
        $upload_ok = true;
        if (isset($_FILES['foto_artikel']) && $_FILES['foto_artikel']['error'] !== UPLOAD_ERR_NO_FILE) {
            if ($_FILES['foto_artikel']['error'] !== UPLOAD_ERR_OK) {
                $alert_msg  = "Gagal mengunggah foto ulasan.";
                $alert_type = "danger";
                $upload_ok  = false;
            } else {
                $ext = strtolower(pathinfo($_FILES['foto_artikel']['name'], PATHINFO_EXTENSION));
                if (!in_array($ext, ['jpg', 'jpeg', 'png'])) {
                    $alert_msg  = "Format foto ulasan harus JPG atau PNG.";
                    $alert_type = "danger";
                    $upload_ok  = false;
                } elseif ($_FILES['foto_artikel']['size'] > 2 * 1024 * 1024) {
                    $alert_msg  = "Ukuran foto ulasan maksimal 2MB.";
                    $alert_type = "danger";
                    $upload_ok  = false;
                } else {
                    if (!is_dir(ROOT_PATH . '/img')) {
                        mkdir(ROOT_PATH . '/img', 0755, true);
                    }
                    $nama_fa = "artikel_" . $id_user . "_" . time() . "_" . random_int(100, 999) . "." . $ext;
                    if (move_uploaded_file($_FILES['foto_artikel']['tmp_name'], ROOT_PATH . "/img/" . $nama_fa)) {
                        $foto_a = $nama_fa;
                    } else {
                        $alert_msg  = "Gagal menyimpan file foto ulasan.";
                        $alert_type = "danger";
                        $upload_ok  = false;
                    }
                }
            }
        }

        if ($upload_ok) {
            $stmt_a = mysqli_prepare($koneksi, "INSERT INTO artikel (id_user, judul, isi, foto, status) VALUES (?, ?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt_a, "issss", $id_user, $judul_a, $isi_a, $foto_a, $status_a);
            mysqli_stmt_execute($stmt_a);
            mysqli_stmt_close($stmt_a);
            $alert_msg  = "Artikel & ulasan baru berhasil disimpan.";
            $alert_type = "success";
        }
    } else {
        $stmt_cek_a = mysqli_prepare($koneksi, "SELECT foto FROM artikel WHERE id_artikel = ? AND id_user = ?");
        mysqli_stmt_bind_param($stmt_cek_a, "ii", $id_artikel, $id_user);
        mysqli_stmt_execute($stmt_cek_a);
        $row_a = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_cek_a));
        mysqli_stmt_close($stmt_cek_a);

        if ($row_a) {
            $foto_lama_a = $row_a['foto'] ?? null;
            $foto_a = $foto_lama_a;
            $foto_baru_a = false;
            $upload_ok = true;

            if ($hapus_foto_a) {
                $foto_a = null;
            }

            if (isset($_FILES['foto_artikel']) && $_FILES['foto_artikel']['error'] !== UPLOAD_ERR_NO_FILE) {
                if ($_FILES['foto_artikel']['error'] !== UPLOAD_ERR_OK) {
                    $alert_msg  = "Gagal mengunggah foto ulasan.";
                    $alert_type = "danger";
                    $upload_ok  = false;
                } else {
                    $ext = strtolower(pathinfo($_FILES['foto_artikel']['name'], PATHINFO_EXTENSION));
                    if (!in_array($ext, ['jpg', 'jpeg', 'png'])) {
                        $alert_msg  = "Format foto ulasan harus JPG atau PNG.";
                        $alert_type = "danger";
                        $upload_ok  = false;
                    } elseif ($_FILES['foto_artikel']['size'] > 2 * 1024 * 1024) {
                        $alert_msg  = "Ukuran foto ulasan maksimal 2MB.";
                        $alert_type = "danger";
                        $upload_ok  = false;
                    } else {
                        if (!is_dir(ROOT_PATH . '/img')) {
                            mkdir(ROOT_PATH . '/img', 0755, true);
                        }
                        $nama_fa = "artikel_" . $id_user . "_" . time() . "_" . random_int(100, 999) . "." . $ext;
                        if (move_uploaded_file($_FILES['foto_artikel']['tmp_name'], ROOT_PATH . "/img/" . $nama_fa)) {
                            $foto_a = $nama_fa;
                            $foto_baru_a = true;
                        } else {
                            $alert_msg  = "Gagal menyimpan file foto ulasan.";
                            $alert_type = "danger";
                            $upload_ok  = false;
                        }
                    }
                }
            }

            if ($upload_ok) {
                $stmt_ea = mysqli_prepare($koneksi, "UPDATE artikel SET judul = ?, isi = ?, foto = ?, status = ? WHERE id_artikel = ? AND id_user = ?");
                mysqli_stmt_bind_param($stmt_ea, "ssssii", $judul_a, $isi_a, $foto_a, $status_a, $id_artikel, $id_user);
                mysqli_stmt_execute($stmt_ea);
                mysqli_stmt_close($stmt_ea);

                if (($foto_baru_a || $hapus_foto_a) && !empty($foto_lama_a) && is_file(ROOT_PATH . "/img/" . $foto_lama_a)) {
                    unlink(ROOT_PATH . "/img/" . $foto_lama_a);
                }
                $alert_msg  = "Artikel & ulasan berhasil diperbarui.";
                $alert_type = "success";
            }
        }
    }
}

if (isset($_GET['hapus_artikel'])) {
    $id_del_a = (int) $_GET['hapus_artikel'];
    $stmt_fa = mysqli_prepare($koneksi, "SELECT foto FROM artikel WHERE id_artikel = ? AND id_user = ?");
    mysqli_stmt_bind_param($stmt_fa, "ii", $id_del_a, $id_user);
    mysqli_stmt_execute($stmt_fa);
    $row_fa = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_fa));
    mysqli_stmt_close($stmt_fa);

    $stmt_da = mysqli_prepare($koneksi, "DELETE FROM artikel WHERE id_artikel = ? AND id_user = ?");
    mysqli_stmt_bind_param($stmt_da, "ii", $id_del_a, $id_user);
    mysqli_stmt_execute($stmt_da);
    $artikel_deleted = mysqli_stmt_affected_rows($stmt_da) > 0;
    mysqli_stmt_close($stmt_da);

    if ($artikel_deleted && $row_fa && !empty($row_fa['foto']) && is_file(ROOT_PATH . "/img/" . $row_fa['foto'])) {
        unlink(ROOT_PATH . "/img/" . $row_fa['foto']);
    }
    header("Location: " . BASE_URL . "/dashboard/dashboard_user.php#artikel-saya");
    exit;
}

// Ambil data profil user
$q_user = mysqli_query($koneksi, "SELECT * FROM users WHERE id_user = $id_user");
$profil = mysqli_fetch_assoc($q_user);

// Data edit galeri / artikel jika diklik Edit
$edit_galeri = null;
if (isset($_GET['edit_galeri'])) {
    $eg_id = (int) $_GET['edit_galeri'];
    $res_eg = mysqli_query($koneksi, "SELECT * FROM galeri WHERE id_galeri = $eg_id AND id_user = $id_user");
    $edit_galeri = mysqli_fetch_assoc($res_eg);
}

$edit_artikel = null;
if (isset($_GET['edit_artikel'])) {
    $ea_id = (int) $_GET['edit_artikel'];
    $res_ea = mysqli_query($koneksi, "SELECT * FROM artikel WHERE id_artikel = $ea_id AND id_user = $id_user");
    $edit_artikel = mysqli_fetch_assoc($res_ea);
}

// Daftar menu & riwayat pesanan user
$selected_menu = (int) ($_GET['menu'] ?? 0);
$menus = mysqli_query($koneksi, "SELECT * FROM menu ORDER BY id_menu ASC");
$pesanan_saya = mysqli_query($koneksi, "
    SELECT p.*, m.nama_menu, m.harga
    FROM pesanan p
    JOIN menu m ON p.id_menu = m.id_menu
    WHERE p.id_user = $id_user
    ORDER BY p.tanggal_pesan DESC
");
$galeri_saya  = mysqli_query($koneksi, "SELECT * FROM galeri WHERE id_user = $id_user ORDER BY id_galeri DESC");
$artikel_saya = mysqli_query($koneksi, "SELECT * FROM artikel WHERE id_user = $id_user ORDER BY id_artikel DESC");

include ROOT_PATH . '/layouts/header.php';
?>

<section class="py-4 bg-kantin-soft border-bottom">
    <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div class="d-flex align-items-center gap-3">
                <img src="<?= BASE_URL; ?>/img/<?= htmlspecialchars($profil['foto'] ?? 'default.png'); ?>" alt="Foto Profil"
                     class="rounded-3 border" style="width: 60px; height: 60px; object-fit: cover;"
                     onerror="this.src='https://placehold.co/80x80/fce8dc/c84b11?text=User';">
                <div>
                    <div class="small text-kantin fw-bold text-uppercase">Dashboard / Pembeli</div>
                    <h4 class="fw-bold mb-0">Halo, <?= htmlspecialchars($profil['nama_lengkap']); ?>!</h4>
                    <small class="text-muted">NPM: <?= htmlspecialchars($profil['npm']); ?> &bull; Pembeli terdaftar</small>
                </div>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a href="#profil-saya" class="btn btn-outline-kantin btn-sm">Profil</a>
                <a href="#beli-makanan" class="btn btn-kantin btn-sm">Beli Makanan</a>
                <a href="#galeri-saya" class="btn btn-outline-kantin btn-sm">Galeri Saya</a>
                <a href="#artikel-saya" class="btn btn-outline-kantin btn-sm">Artikel &amp; Ulasan</a>
                <a href="<?= BASE_URL; ?>/auth/logout.php" class="btn btn-outline-secondary btn-sm">Keluar</a>
            </div>
        </div>
    </div>
</section>

<div class="container my-4">
    <?php if ($alert_msg !== ''): ?>
        <div class="alert alert-<?= $alert_type; ?> alert-dismissible fade show" role="alert">
            <?= htmlspecialchars($alert_msg); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- 1. PROFIL SAYA -->
    <div id="profil-saya" class="card border-0 shadow-sm rounded-4 p-4 mb-4">
        <h5 class="fw-bold mb-3">Profil saya</h5>
        <form method="POST" enctype="multipart/form-data">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Nama lengkap</label>
                    <input type="text" name="nama_lengkap" class="form-control" value="<?= htmlspecialchars($profil['nama_lengkap']); ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">NPM</label>
                    <input type="text" class="form-control bg-light" value="<?= htmlspecialchars($profil['npm']); ?>" readonly>
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Email</label>
                    <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($profil['email']); ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Nomor telepon</label>
                    <input type="text" name="no_telp" class="form-control" value="<?= htmlspecialchars($profil['no_telp']); ?>" required>
                </div>
                <div class="col-md-8">
                    <label class="form-label small fw-semibold">Alamat</label>
                    <input type="text" name="alamat" class="form-control" value="<?= htmlspecialchars($profil['alamat']); ?>" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Ganti foto profil (opsional)</label>
                    <input type="file" name="foto_profil" class="form-control" accept="image/jpeg,image/png">
                </div>
            </div>
            <div class="mt-3">
                <button type="submit" name="simpan_profil" class="btn btn-kantin px-4">Simpan profil</button>
            </div>
        </form>
    </div>

    <!-- 2. BELI MAKANAN -->
    <div id="beli-makanan" class="card border-0 shadow-sm rounded-4 p-4 mb-4">
        <h5 class="fw-bold mb-1">Beli makanan</h5>
        <p class="text-muted small mb-3">Atur jumlah porsi, lalu pilih Beli untuk memesan makanan dari kantin.</p>

        <div class="row g-3 mb-4">
            <?php while ($mn = mysqli_fetch_assoc($menus)): ?>
                <?php $is_selected = ($selected_menu > 0 && $selected_menu === (int)$mn['id_menu']); ?>
                <div class="col-md-4">
                    <div class="border rounded-4 p-3 h-100 d-flex flex-column justify-content-between bg-kantin-soft <?= $is_selected ? 'border-2 border-warning shadow-sm' : ''; ?>">
                        <div>
                            <span class="badge bg-kantin-cream text-kantin mb-2"><?= strtoupper(htmlspecialchars($mn['kategori'])); ?></span>
                            <h6 class="fw-bold mb-1"><?= htmlspecialchars($mn['nama_menu']); ?></h6>
                            <p class="text-muted small mb-2"><?= htmlspecialchars($mn['deskripsi']); ?></p>
                            <div class="fw-bold text-kantin fs-6 mb-3">Rp<?= number_format($mn['harga'], 0, ',', '.'); ?></div>
                        </div>
                        <form method="POST" class="d-flex gap-2">
                            <input type="hidden" name="id_menu" value="<?= (int)$mn['id_menu']; ?>">
                            <input type="number" name="jumlah" class="form-control form-control-sm" value="1" min="1" max="50" style="width: 75px;" required>
                            <button type="submit" name="beli_makanan" class="btn btn-kantin btn-sm flex-grow-1">Beli</button>
                        </form>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>

        <h6 class="fw-bold mb-2">Riwayat pembelian saya</h6>
        <div class="table-responsive">
            <table class="table table-bordered table-sm align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Menu</th>
                        <th>Jumlah</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th>Tanggal</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($pesanan_saya && mysqli_num_rows($pesanan_saya) > 0): ?>
                        <?php while ($ps = mysqli_fetch_assoc($pesanan_saya)): ?>
                            <tr>
                                <td><?= htmlspecialchars($ps['nama_menu']); ?></td>
                                <td><?= (int)$ps['jumlah']; ?></td>
                                <td>Rp<?= number_format($ps['total_harga'], 0, ',', '.'); ?></td>
                                <td><span class="badge bg-kantin-cream text-kantin"><?= htmlspecialchars($ps['status_pesanan']); ?></span></td>
                                <td><?= htmlspecialchars($ps['tanggal_pesan']); ?></td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="5" class="text-center text-muted py-3">Belum ada transaksi pembelian makanan.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- 3. CRUD GALERI SAYA -->
    <div id="galeri-saya" class="card border-0 shadow-sm rounded-4 p-4 mb-4">
        <h5 class="fw-bold mb-1">Galeri saya</h5>
        <p class="text-muted small mb-3">Kelola foto yang kamu unggah.</p>

        <form method="POST" enctype="multipart/form-data" class="row g-2 mb-4 p-3 rounded-3 bg-kantin-soft border">
            <input type="hidden" name="id_galeri" value="<?= (int)($edit_galeri['id_galeri'] ?? 0); ?>">
            <div class="col-md-4">
                <input type="text" name="judul_galeri" class="form-control form-control-sm" placeholder="Judul foto"
                       value="<?= htmlspecialchars($edit_galeri['judul'] ?? ''); ?>" required>
            </div>
            <div class="col-md-3">
                <select name="status_galeri" class="form-select form-select-sm">
                    <option value="Terbit" <?= (($edit_galeri['status'] ?? '') === 'Terbit') ? 'selected' : ''; ?>>Terbit</option>
                    <option value="Draf" <?= (($edit_galeri['status'] ?? '') === 'Draf') ? 'selected' : ''; ?>>Draf</option>
                </select>
            </div>
            <div class="col-md-3">
                <input type="file" name="foto_galeri" class="form-control form-control-sm" accept="image/jpeg,image/png" <?= $edit_galeri ? '' : 'required'; ?>>
            </div>
            <div class="col-md-2 d-flex gap-1">
                <button type="submit" name="simpan_galeri" class="btn btn-kantin btn-sm w-100">
                    <?= $edit_galeri ? 'Update' : '+ Tambah foto'; ?>
                </button>
                <?php if ($edit_galeri): ?>
                    <a href="<?= BASE_URL; ?>/dashboard/dashboard_user.php#galeri-saya" class="btn btn-outline-secondary btn-sm">Batal</a>
                <?php endif; ?>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-bordered table-sm align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Foto</th>
                        <th>Judul</th>
                        <th>Status</th>
                        <th>Diperbarui</th>
                        <th style="width: 140px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($galeri_saya && mysqli_num_rows($galeri_saya) > 0): ?>
                        <?php while ($gl = mysqli_fetch_assoc($galeri_saya)): ?>
                            <tr>
                                <td style="width: 80px;">
                                    <img src="<?= BASE_URL; ?>/img/<?= htmlspecialchars($gl['foto']); ?>" class="rounded" style="width: 60px; height: 42px; object-fit: cover;"
                                         onerror="this.src='https://placehold.co/80x50/fce8dc/c84b11?text=Foto';">
                                </td>
                                <td><?= htmlspecialchars($gl['judul']); ?></td>
                                <td><?= htmlspecialchars($gl['status']); ?></td>
                                <td><?= htmlspecialchars($gl['updated_at']); ?></td>
                                <td>
                                    <a href="<?= BASE_URL; ?>/dashboard/dashboard_user.php?edit_galeri=<?= (int)$gl['id_galeri']; ?>#galeri-saya" class="btn btn-outline-primary btn-sm py-0 px-2">Edit</a>
                                    <a href="<?= BASE_URL; ?>/dashboard/dashboard_user.php?hapus_galeri=<?= (int)$gl['id_galeri']; ?>" class="btn btn-outline-danger btn-sm py-0 px-2"
                                       onclick="return confirm('Hapus foto ini?');">Hapus</a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="5" class="text-center text-muted py-3">Belum ada foto di galeri Anda.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- 4. CRUD ARTIKEL & ULASAN SAYA (DENGAN FOTO) -->
    <div id="artikel-saya" class="card border-0 shadow-sm rounded-4 p-4 mb-4">
        <h5 class="fw-bold mb-1">Artikel &amp; ulasan saya</h5>
        <p class="text-muted small mb-3">Tulis ulasan makanan, pengalaman, atau catatan tentang kantin — bisa disertai foto.</p>

        <form method="POST" enctype="multipart/form-data" class="row g-2 mb-4 p-3 rounded-3 bg-kantin-soft border">
            <input type="hidden" name="id_artikel" value="<?= (int)($edit_artikel['id_artikel'] ?? 0); ?>">
            <div class="col-md-5">
                <input type="text" name="judul_artikel" class="form-control form-control-sm" placeholder="Judul ulasan atau artikel"
                       value="<?= htmlspecialchars($edit_artikel['judul'] ?? ''); ?>" required>
            </div>
            <div class="col-md-3">
                <input type="file" name="foto_artikel" class="form-control form-control-sm" accept="image/jpeg,image/png">
                <small class="text-muted" style="font-size: 0.72rem;">Foto ulasan (opsional, JPG/PNG maks. 2MB)</small>
            </div>
            <div class="col-md-2">
                <select name="status_artikel" class="form-select form-select-sm">
                    <option value="Terbit" <?= (($edit_artikel['status'] ?? '') === 'Terbit') ? 'selected' : ''; ?>>Terbit</option>
                    <option value="Draf" <?= (($edit_artikel['status'] ?? '') === 'Draf') ? 'selected' : ''; ?>>Draf</option>
                </select>
            </div>
            <?php if (!empty($edit_artikel['foto'])): ?>
                <div class="col-md-2 d-flex align-items-center gap-2">
                    <img src="<?= BASE_URL; ?>/img/<?= htmlspecialchars($edit_artikel['foto']); ?>" alt="Foto saat ini"
                         class="rounded border" style="width: 48px; height: 34px; object-fit: cover;">
                    <div class="form-check form-check-inline mb-0">
                        <input class="form-check-input" type="checkbox" name="hapus_foto_artikel" id="hapusFotoArtikel" value="1">
                        <label class="form-check-label small" for="hapusFotoArtikel">Hapus foto</label>
                    </div>
                </div>
            <?php endif; ?>
            <div class="col-12">
                <textarea name="isi_artikel" rows="3" class="form-control form-control-sm" placeholder="Tulis ulasan makanan atau pengalamanmu di kantin..." required><?= htmlspecialchars($edit_artikel['isi'] ?? ''); ?></textarea>
            </div>
            <div class="col-12 d-flex gap-2">
                <button type="submit" name="simpan_artikel" class="btn btn-kantin btn-sm px-3">
                    <?= $edit_artikel ? 'Simpan perubahan ulasan' : '+ Kirim ulasan &amp; artikel'; ?>
                </button>
                <?php if ($edit_artikel): ?>
                    <a href="<?= BASE_URL; ?>/dashboard/dashboard_user.php#artikel-saya" class="btn btn-outline-secondary btn-sm">Batal</a>
                <?php endif; ?>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-bordered table-sm align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Foto</th>
                        <th>Judul</th>
                        <th>Diperbarui</th>
                        <th>Status</th>
                        <th style="width: 140px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($artikel_saya && mysqli_num_rows($artikel_saya) > 0): ?>
                        <?php while ($ar = mysqli_fetch_assoc($artikel_saya)): ?>
                            <tr>
                                <td style="width: 80px;">
                                    <?php if (!empty($ar['foto'])): ?>
                                        <img src="<?= BASE_URL; ?>/img/<?= htmlspecialchars($ar['foto']); ?>" class="rounded"
                                             style="width: 60px; height: 42px; object-fit: cover;"
                                             onerror="this.src='https://placehold.co/80x50/fce8dc/c84b11?text=Foto';">
                                    <?php else: ?>
                                        <span class="text-muted small">-</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= htmlspecialchars($ar['judul']); ?></td>
                                <td><?= htmlspecialchars($ar['updated_at']); ?></td>
                                <td><?= htmlspecialchars($ar['status']); ?></td>
                                <td>
                                    <a href="<?= BASE_URL; ?>/dashboard/dashboard_user.php?edit_artikel=<?= (int)$ar['id_artikel']; ?>#artikel-saya" class="btn btn-outline-primary btn-sm py-0 px-2">Edit</a>
                                    <a href="<?= BASE_URL; ?>/dashboard/dashboard_user.php?hapus_artikel=<?= (int)$ar['id_artikel']; ?>" class="btn btn-outline-danger btn-sm py-0 px-2"
                                       onclick="return confirm('Hapus ulasan ini?');">Hapus</a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="5" class="text-center text-muted py-3">Belum ada artikel atau ulasan yang ditulis.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include ROOT_PATH . '/layouts/footer.php'; ?>