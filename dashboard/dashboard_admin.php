<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../config/koneksi.php';

// Lindungi halaman: hanya untuk admin
if (!isset($_SESSION['id_user'])) {
    $_SESSION['error_login'] = "Silakan masuk sebagai Admin terlebih dahulu.";
    header("Location: " . BASE_URL . "/auth/login.php");
    exit;
}
if (($_SESSION['role'] ?? '') !== 'admin') {
    header("Location: " . BASE_URL . "/dashboard/dashboard_user.php");
    exit;
}

$alert_msg  = "";
$alert_type = "success";
$id_admin   = (int) $_SESSION['id_user'];

function upload_gambar_kantin(string $field, string $prefix, ?string &$error_msg): ?string {
    $file = $_FILES[$field] ?? null;
    if (!$file || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $error_msg = "Gagal mengunggah file gambar.";
        return null;
    }
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ['jpg', 'jpeg', 'png'], true)) {
        $error_msg = "Format gambar harus JPG atau PNG.";
        return null;
    }
    if ($file['size'] > 2 * 1024 * 1024) {
        $error_msg = "Ukuran gambar maksimal 2MB.";
        return null;
    }
    if (@getimagesize($file['tmp_name']) === false) {
        $error_msg = "File yang diunggah bukan gambar yang valid.";
        return null;
    }
    if (!is_dir(ROOT_PATH . '/img')) {
        mkdir(ROOT_PATH . '/img', 0755, true);
    }
    $nama_file = $prefix . "_" . time() . "_" . random_int(100, 999) . "." . $ext;
    if (!move_uploaded_file($file['tmp_name'], ROOT_PATH . "/img/" . $nama_file)) {
        $error_msg = "Gagal menyimpan file gambar.";
        return null;
    }
    return $nama_file;
}

// ---------------------------------------------------------
// 1. KELOLA PENGGUNA (TAMBAH, EDIT, HAPUS, UBAH STATUS)
// ---------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan_pengguna'])) {
    $id_u    = (int) ($_POST['id_user_edit'] ?? 0);
    $nama_u  = trim($_POST['nama_lengkap'] ?? '');
    $npm_u   = trim($_POST['npm'] ?? '');
    $email_u = trim($_POST['email'] ?? '');
    $telp_u  = trim($_POST['no_telp'] ?? '');
    $alm_u   = trim($_POST['alamat'] ?? '');
    $role_u  = ($_POST['role'] ?? 'user') === 'admin' ? 'admin' : 'user';
    $stat_u  = ($_POST['status'] ?? 'Aktif') === 'Nonaktif' ? 'Nonaktif' : 'Aktif';
    $pass_u  = $_POST['password'] ?? '';

    if ($nama_u === '' || $npm_u === '' || $email_u === '') {
        $alert_msg  = "Nama, NPM, dan Email pengguna wajib diisi.";
        $alert_type = "danger";
    } elseif (!filter_var($email_u, FILTER_VALIDATE_EMAIL)) {
        $alert_msg  = "Format email pengguna tidak valid.";
        $alert_type = "danger";
    } elseif ($id_u === 0) {
        // Tambah pengguna baru
        $pw_final = $pass_u !== '' ? $pass_u : '123456';
        $hash_u   = password_hash($pw_final, PASSWORD_DEFAULT);
        $stmt_u = mysqli_prepare($koneksi, "INSERT INTO users (nama_lengkap, npm, alamat, no_telp, email, password, role, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt_u, "ssssssss", $nama_u, $npm_u, $alm_u, $telp_u, $email_u, $hash_u, $role_u, $stat_u);
        $sukses_u = false;
        try {
            $sukses_u = mysqli_stmt_execute($stmt_u);
        } catch (mysqli_sql_exception $e) {
            $sukses_u = false;
        }
        if ($sukses_u) {
            $alert_msg  = "Pengguna baru berhasil ditambahkan.";
            $alert_type = "success";
        } else {
            $alert_msg  = "Gagal menambah pengguna (NPM atau Email mungkin sudah dipakai).";
            $alert_type = "danger";
        }
        mysqli_stmt_close($stmt_u);
    } else {
        // Edit pengguna
        if ($pass_u !== '') {
            $hash_u = password_hash($pass_u, PASSWORD_DEFAULT);
            $stmt_eu = mysqli_prepare($koneksi, "UPDATE users SET nama_lengkap=?, npm=?, alamat=?, no_telp=?, email=?, password=?, role=?, status=? WHERE id_user=?");
            mysqli_stmt_bind_param($stmt_eu, "ssssssssi", $nama_u, $npm_u, $alm_u, $telp_u, $email_u, $hash_u, $role_u, $stat_u, $id_u);
        } else {
            $stmt_eu = mysqli_prepare($koneksi, "UPDATE users SET nama_lengkap=?, npm=?, alamat=?, no_telp=?, email=?, role=?, status=? WHERE id_user=?");
            mysqli_stmt_bind_param($stmt_eu, "sssssssi", $nama_u, $npm_u, $alm_u, $telp_u, $email_u, $role_u, $stat_u, $id_u);
        }
        $sukses_eu = false;
        try {
            $sukses_eu = mysqli_stmt_execute($stmt_eu);
        } catch (mysqli_sql_exception $e) {
            $sukses_eu = false;
        }
        if ($sukses_eu) {
            $alert_msg  = "Data pengguna berhasil diperbarui.";
            $alert_type = "success";
        } else {
            $alert_msg  = "Gagal memperbarui data pengguna (NPM atau Email mungkin sudah dipakai).";
            $alert_type = "danger";
        }
        mysqli_stmt_close($stmt_eu);
    }
}

if (isset($_GET['hapus_user'])) {
    $id_del_u = (int) $_GET['hapus_user'];
    if ($id_del_u !== (int)$_SESSION['id_user']) {
        $stmt_fu = mysqli_prepare($koneksi, "SELECT foto FROM users WHERE id_user = ?");
        mysqli_stmt_bind_param($stmt_fu, "i", $id_del_u);
        mysqli_stmt_execute($stmt_fu);
        $row_fu = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_fu));
        mysqli_stmt_close($stmt_fu);

        $fotos_galeri_u = [];
        $stmt_fgu = mysqli_prepare($koneksi, "SELECT foto FROM galeri WHERE id_user = ?");
        mysqli_stmt_bind_param($stmt_fgu, "i", $id_del_u);
        mysqli_stmt_execute($stmt_fgu);
        $res_fgu = mysqli_stmt_get_result($stmt_fgu);
        while ($rg = mysqli_fetch_assoc($res_fgu)) {
            $fotos_galeri_u[] = $rg['foto'];
        }
        mysqli_stmt_close($stmt_fgu);

        $fotos_artikel_u = [];
        $stmt_fau = mysqli_prepare($koneksi, "SELECT foto FROM artikel WHERE id_user = ? AND foto IS NOT NULL");
        mysqli_stmt_bind_param($stmt_fau, "i", $id_del_u);
        mysqli_stmt_execute($stmt_fau);
        $res_fau = mysqli_stmt_get_result($stmt_fau);
        while ($ra = mysqli_fetch_assoc($res_fau)) {
            $fotos_artikel_u[] = $ra['foto'];
        }
        mysqli_stmt_close($stmt_fau);

        $stmt_du = mysqli_prepare($koneksi, "DELETE FROM users WHERE id_user = ?");
        mysqli_stmt_bind_param($stmt_du, "i", $id_del_u);
        mysqli_stmt_execute($stmt_du);
        $user_deleted = mysqli_stmt_affected_rows($stmt_du) > 0;
        mysqli_stmt_close($stmt_du);

        if ($user_deleted) {
            if ($row_fu && !empty($row_fu['foto']) && $row_fu['foto'] !== 'default.png' && is_file(ROOT_PATH . "/img/" . $row_fu['foto'])) {
                unlink(ROOT_PATH . "/img/" . $row_fu['foto']);
            }
            foreach ($fotos_galeri_u as $fg) {
                if (!empty($fg) && is_file(ROOT_PATH . "/img/" . $fg)) {
                    unlink(ROOT_PATH . "/img/" . $fg);
                }
            }
            foreach ($fotos_artikel_u as $fa) {
                if (!empty($fa) && is_file(ROOT_PATH . "/img/" . $fa)) {
                    unlink(ROOT_PATH . "/img/" . $fa);
                }
            }
        }
        header("Location: " . BASE_URL . "/dashboard/dashboard_admin.php#kelola-pengguna");
        exit;
    } else {
        $alert_msg  = "Anda tidak bisa menghapus akun admin yang sedang dipakai.";
        $alert_type = "warning";
    }
}

// ---------------------------------------------------------
// 2. KELOLA MENU KANTIN (TAMBAH, EDIT, HAPUS)
// ---------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan_menu'])) {
    $id_m    = (int) ($_POST['id_menu_edit'] ?? 0);
    $nama_m  = trim($_POST['nama_menu'] ?? '');
    $kat_m   = ($_POST['kategori'] ?? 'Makanan') === 'Minuman' ? 'Minuman' : 'Makanan';
    $harga_m = (int) ($_POST['harga'] ?? 0);
    $desk_m  = trim($_POST['deskripsi'] ?? '');

    if ($nama_m === '' || $harga_m <= 0) {
        $alert_msg  = "Nama menu wajib diisi dan harga harus lebih dari 0.";
        $alert_type = "danger";
    } elseif ($id_m === 0) {
        if (!isset($_FILES['gambar_menu']) || $_FILES['gambar_menu']['error'] !== UPLOAD_ERR_OK) {
            $alert_msg  = "Gambar menu wajib diunggah.";
            $alert_type = "danger";
        } else {
            $ext = strtolower(pathinfo($_FILES['gambar_menu']['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, ['jpg', 'jpeg', 'png'])) {
                $alert_msg  = "Format gambar menu harus JPG atau PNG.";
                $alert_type = "danger";
            } elseif ($_FILES['gambar_menu']['size'] > 2 * 1024 * 1024) {
                $alert_msg  = "Ukuran gambar menu maksimal 2MB.";
                $alert_type = "danger";
            } else {
                if (!is_dir(ROOT_PATH . '/img')) {
                    mkdir(ROOT_PATH . '/img', 0755, true);
                }
                $nama_gbr = "menu_" . time() . "_" . random_int(100, 999) . "." . $ext;
                if (move_uploaded_file($_FILES['gambar_menu']['tmp_name'], ROOT_PATH . "/img/" . $nama_gbr)) {
                    $stmt_m = mysqli_prepare($koneksi, "INSERT INTO menu (nama_menu, kategori, deskripsi, harga, gambar) VALUES (?, ?, ?, ?, ?)");
                    mysqli_stmt_bind_param($stmt_m, "sssis", $nama_m, $kat_m, $desk_m, $harga_m, $nama_gbr);
                    mysqli_stmt_execute($stmt_m);
                    mysqli_stmt_close($stmt_m);
                    $alert_msg  = "Menu baru berhasil ditambahkan.";
                    $alert_type = "success";
                } else {
                    $alert_msg  = "Gagal menyimpan gambar menu.";
                    $alert_type = "danger";
                }
            }
        }
    } else {
        $q_m = mysqli_query($koneksi, "SELECT gambar FROM menu WHERE id_menu = $id_m");
        if ($row_m = mysqli_fetch_assoc($q_m)) {
            $gbr_lama = $row_m['gambar'];
            $nama_gbr = $gbr_lama;
            $gbr_baru_uploaded = false;
            $upload_ok = true;

            if (isset($_FILES['gambar_menu']) && $_FILES['gambar_menu']['error'] !== UPLOAD_ERR_NO_FILE) {
                if ($_FILES['gambar_menu']['error'] !== UPLOAD_ERR_OK) {
                    $alert_msg  = "Gagal mengunggah gambar menu.";
                    $alert_type = "danger";
                    $upload_ok  = false;
                } else {
                    $ext = strtolower(pathinfo($_FILES['gambar_menu']['name'], PATHINFO_EXTENSION));
                    if (!in_array($ext, ['jpg', 'jpeg', 'png'])) {
                        $alert_msg  = "Format gambar menu harus JPG atau PNG.";
                        $alert_type = "danger";
                        $upload_ok  = false;
                    } elseif ($_FILES['gambar_menu']['size'] > 2 * 1024 * 1024) {
                        $alert_msg  = "Ukuran gambar menu maksimal 2MB.";
                        $alert_type = "danger";
                        $upload_ok  = false;
                    } else {
                        if (!is_dir(ROOT_PATH . '/img')) {
                            mkdir(ROOT_PATH . '/img', 0755, true);
                        }
                        $baru_gbr = "menu_" . time() . "_" . random_int(100, 999) . "." . $ext;
                        if (move_uploaded_file($_FILES['gambar_menu']['tmp_name'], ROOT_PATH . "/img/" . $baru_gbr)) {
                            $nama_gbr = $baru_gbr;
                            $gbr_baru_uploaded = true;
                        } else {
                            $alert_msg  = "Gagal menyimpan gambar menu.";
                            $alert_type = "danger";
                            $upload_ok  = false;
                        }
                    }
                }
            }

            if ($upload_ok) {
                $stmt_em = mysqli_prepare($koneksi, "UPDATE menu SET nama_menu = ?, kategori = ?, deskripsi = ?, harga = ?, gambar = ? WHERE id_menu = ?");
                mysqli_stmt_bind_param($stmt_em, "sssisi", $nama_m, $kat_m, $desk_m, $harga_m, $nama_gbr, $id_m);
                mysqli_stmt_execute($stmt_em);
                mysqli_stmt_close($stmt_em);
                if ($gbr_baru_uploaded && $gbr_lama !== '' && is_file(ROOT_PATH . "/img/" . $gbr_lama)) {
                    unlink(ROOT_PATH . "/img/" . $gbr_lama);
                }
                $alert_msg  = "Menu berhasil diperbarui.";
                $alert_type = "success";
            }
        }
    }
}

if (isset($_GET['hapus_menu'])) {
    $id_del_m = (int) $_GET['hapus_menu'];
    $stmt_fm = mysqli_prepare($koneksi, "SELECT gambar FROM menu WHERE id_menu = ?");
    mysqli_stmt_bind_param($stmt_fm, "i", $id_del_m);
    mysqli_stmt_execute($stmt_fm);
    $row_fm = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_fm));
    mysqli_stmt_close($stmt_fm);

    $stmt_dm = mysqli_prepare($koneksi, "DELETE FROM menu WHERE id_menu = ?");
    mysqli_stmt_bind_param($stmt_dm, "i", $id_del_m);
    mysqli_stmt_execute($stmt_dm);
    $menu_deleted = mysqli_stmt_affected_rows($stmt_dm) > 0;
    mysqli_stmt_close($stmt_dm);

    if ($menu_deleted && $row_fm && !empty($row_fm['gambar']) && is_file(ROOT_PATH . "/img/" . $row_fm['gambar'])) {
        unlink(ROOT_PATH . "/img/" . $row_fm['gambar']);
    }
    header("Location: " . BASE_URL . "/dashboard/dashboard_admin.php#kelola-menu");
    exit;
}

// ---------------------------------------------------------
// 3. KELOLA PESANAN (UBAH STATUS & HAPUS)
// ---------------------------------------------------------
if (isset($_GET['toggle_pesanan'])) {
    $id_ps = (int) $_GET['toggle_pesanan'];
    $q_ps  = mysqli_query($koneksi, "SELECT status_pesanan FROM pesanan WHERE id_pesanan = $id_ps");
    if ($r_ps = mysqli_fetch_assoc($q_ps)) {
        $st_ps = ($r_ps['status_pesanan'] === 'Diproses') ? 'Selesai' : 'Diproses';
        $stmt_ps = mysqli_prepare($koneksi, "UPDATE pesanan SET status_pesanan = ? WHERE id_pesanan = ?");
        mysqli_stmt_bind_param($stmt_ps, "si", $st_ps, $id_ps);
        mysqli_stmt_execute($stmt_ps);
        mysqli_stmt_close($stmt_ps);
    }
    header("Location: " . BASE_URL . "/dashboard/dashboard_admin.php#kelola-pesanan");
    exit;
}

if (isset($_GET['hapus_pesanan'])) {
    $id_ps = (int) $_GET['hapus_pesanan'];
    $stmt_dp = mysqli_prepare($koneksi, "DELETE FROM pesanan WHERE id_pesanan = ?");
    mysqli_stmt_bind_param($stmt_dp, "i", $id_ps);
    mysqli_stmt_execute($stmt_dp);
    mysqli_stmt_close($stmt_dp);
    header("Location: " . BASE_URL . "/dashboard/dashboard_admin.php#kelola-pesanan");
    exit;
}

// ---------------------------------------------------------
// 4. KELOLA GALERI, ARTIKEL & PESAN KONTAK (ADMIN)
// ---------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan_galeri_admin'])) {
    $id_ga     = (int) ($_POST['id_galeri_edit'] ?? 0);
    $judul_ga  = trim($_POST['judul_galeri'] ?? '');
    $status_ga = ($_POST['status_galeri'] ?? 'Terbit') === 'Draf' ? 'Draf' : 'Terbit';

    if ($judul_ga === '') {
        $alert_msg  = "Judul foto galeri wajib diisi.";
        $alert_type = "danger";
    } elseif ($id_ga === 0) {
        $err_up = null;
        $foto_ga = upload_gambar_kantin('foto_galeri', 'galeri_' . $id_admin, $err_up);
        if ($err_up !== null) {
            $alert_msg  = $err_up;
            $alert_type = "danger";
        } elseif ($foto_ga === null) {
            $alert_msg  = "Silakan pilih file foto galeri terlebih dahulu.";
            $alert_type = "danger";
        } else {
            $stmt_ga = mysqli_prepare($koneksi, "INSERT INTO galeri (id_user, judul, foto, status) VALUES (?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt_ga, "isss", $id_admin, $judul_ga, $foto_ga, $status_ga);
            mysqli_stmt_execute($stmt_ga);
            mysqli_stmt_close($stmt_ga);
            $alert_msg  = "Foto galeri berhasil ditambahkan.";
            $alert_type = "success";
        }
    } else {
        $q_ga = mysqli_query($koneksi, "SELECT foto FROM galeri WHERE id_galeri = $id_ga");
        if ($row_ga = mysqli_fetch_assoc($q_ga)) {
            $foto_lama_ga = $row_ga['foto'];
            $err_up = null;
            $foto_baru_ga = upload_gambar_kantin('foto_galeri', 'galeri_' . $id_admin, $err_up);
            if ($err_up !== null) {
                $alert_msg  = $err_up;
                $alert_type = "danger";
            } else {
                $foto_final_ga = $foto_baru_ga ?? $foto_lama_ga;
                $stmt_ega = mysqli_prepare($koneksi, "UPDATE galeri SET judul = ?, foto = ?, status = ? WHERE id_galeri = ?");
                mysqli_stmt_bind_param($stmt_ega, "sssi", $judul_ga, $foto_final_ga, $status_ga, $id_ga);
                mysqli_stmt_execute($stmt_ega);
                mysqli_stmt_close($stmt_ega);
                if ($foto_baru_ga !== null && !empty($foto_lama_ga) && is_file(ROOT_PATH . "/img/" . $foto_lama_ga)) {
                    unlink(ROOT_PATH . "/img/" . $foto_lama_ga);
                }
                $alert_msg  = "Data galeri berhasil diperbarui.";
                $alert_type = "success";
            }
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan_artikel_admin'])) {
    $id_aa     = (int) ($_POST['id_artikel_edit'] ?? 0);
    $judul_aa  = trim($_POST['judul_artikel'] ?? '');
    $isi_aa    = trim($_POST['isi_artikel'] ?? '');
    $status_in = $_POST['status_artikel'] ?? 'Terbit';
    $status_aa = in_array($status_in, ['Terbit', 'Draf', 'Ditinjau'], true) ? $status_in : 'Terbit';
    $hapus_fa  = isset($_POST['hapus_foto_artikel']);

    if ($judul_aa === '' || $isi_aa === '') {
        $alert_msg  = "Judul dan isi artikel/ulasan wajib diisi.";
        $alert_type = "danger";
    } elseif ($id_aa === 0) {
        $err_up = null;
        $foto_aa = upload_gambar_kantin('foto_artikel', 'artikel_' . $id_admin, $err_up);
        if ($err_up !== null) {
            $alert_msg  = $err_up;
            $alert_type = "danger";
        } else {
            $stmt_aa = mysqli_prepare($koneksi, "INSERT INTO artikel (id_user, judul, isi, foto, status) VALUES (?, ?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt_aa, "issss", $id_admin, $judul_aa, $isi_aa, $foto_aa, $status_aa);
            mysqli_stmt_execute($stmt_aa);
            mysqli_stmt_close($stmt_aa);
            $alert_msg  = "Artikel & ulasan baru berhasil ditambahkan.";
            $alert_type = "success";
        }
    } else {
        $q_aa = mysqli_query($koneksi, "SELECT foto FROM artikel WHERE id_artikel = $id_aa");
        if ($row_aa = mysqli_fetch_assoc($q_aa)) {
            $foto_lama_aa = $row_aa['foto'] ?? null;
            $err_up = null;
            $foto_baru_aa = upload_gambar_kantin('foto_artikel', 'artikel_' . $id_admin, $err_up);
            if ($err_up !== null) {
                $alert_msg  = $err_up;
                $alert_type = "danger";
            } else {
                $foto_final_aa = $hapus_fa ? null : $foto_lama_aa;
                if ($foto_baru_aa !== null) {
                    $foto_final_aa = $foto_baru_aa;
                }
                $stmt_eaa = mysqli_prepare($koneksi, "UPDATE artikel SET judul = ?, isi = ?, foto = ?, status = ? WHERE id_artikel = ?");
                mysqli_stmt_bind_param($stmt_eaa, "ssssi", $judul_aa, $isi_aa, $foto_final_aa, $status_aa, $id_aa);
                mysqli_stmt_execute($stmt_eaa);
                mysqli_stmt_close($stmt_eaa);
                if (($foto_baru_aa !== null || $hapus_fa) && !empty($foto_lama_aa) && is_file(ROOT_PATH . "/img/" . $foto_lama_aa)) {
                    unlink(ROOT_PATH . "/img/" . $foto_lama_aa);
                }
                $alert_msg  = "Artikel & ulasan berhasil diperbarui.";
                $alert_type = "success";
            }
        }
    }
}

if (isset($_GET['toggle_galeri'])) {
    $id_ga = (int) $_GET['toggle_galeri'];
    $q_ga  = mysqli_query($koneksi, "SELECT status FROM galeri WHERE id_galeri = $id_ga");
    if ($r_ga = mysqli_fetch_assoc($q_ga)) {
        $st_baru = ($r_ga['status'] === 'Terbit') ? 'Draf' : 'Terbit';
        $stmt = mysqli_prepare($koneksi, "UPDATE galeri SET status = ? WHERE id_galeri = ?");
        mysqli_stmt_bind_param($stmt, "si", $st_baru, $id_ga);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }
    header("Location: " . BASE_URL . "/dashboard/dashboard_admin.php#kelola-konten");
    exit;
}

if (isset($_GET['hapus_galeri_admin'])) {
    $id_ga = (int) $_GET['hapus_galeri_admin'];
    $stmt_fg = mysqli_prepare($koneksi, "SELECT foto FROM galeri WHERE id_galeri = ?");
    mysqli_stmt_bind_param($stmt_fg, "i", $id_ga);
    mysqli_stmt_execute($stmt_fg);
    $row_fg = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_fg));
    mysqli_stmt_close($stmt_fg);

    $stmt = mysqli_prepare($koneksi, "DELETE FROM galeri WHERE id_galeri = ?");
    mysqli_stmt_bind_param($stmt, "i", $id_ga);
    mysqli_stmt_execute($stmt);
    $galeri_deleted = mysqli_stmt_affected_rows($stmt) > 0;
    mysqli_stmt_close($stmt);

    if ($galeri_deleted && $row_fg && !empty($row_fg['foto']) && is_file(ROOT_PATH . "/img/" . $row_fg['foto'])) {
        unlink(ROOT_PATH . "/img/" . $row_fg['foto']);
    }
    header("Location: " . BASE_URL . "/dashboard/dashboard_admin.php#kelola-konten");
    exit;
}

if (isset($_GET['toggle_artikel'])) {
    $id_aa = (int) $_GET['toggle_artikel'];
    $q_ar  = mysqli_query($koneksi, "SELECT status FROM artikel WHERE id_artikel = $id_aa");
    if ($r_ar = mysqli_fetch_assoc($q_ar)) {
        $st_baru = ($r_ar['status'] === 'Terbit') ? 'Draf' : 'Terbit';
        $stmt = mysqli_prepare($koneksi, "UPDATE artikel SET status = ? WHERE id_artikel = ?");
        mysqli_stmt_bind_param($stmt, "si", $st_baru, $id_aa);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }
    header("Location: " . BASE_URL . "/dashboard/dashboard_admin.php#kelola-konten");
    exit;
}

if (isset($_GET['hapus_artikel_admin'])) {
    $id_aa = (int) $_GET['hapus_artikel_admin'];
    $stmt_fa = mysqli_prepare($koneksi, "SELECT foto FROM artikel WHERE id_artikel = ?");
    mysqli_stmt_bind_param($stmt_fa, "i", $id_aa);
    mysqli_stmt_execute($stmt_fa);
    $row_fa = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_fa));
    mysqli_stmt_close($stmt_fa);

    $stmt = mysqli_prepare($koneksi, "DELETE FROM artikel WHERE id_artikel = ?");
    mysqli_stmt_bind_param($stmt, "i", $id_aa);
    mysqli_stmt_execute($stmt);
    $artikel_deleted = mysqli_stmt_affected_rows($stmt) > 0;
    mysqli_stmt_close($stmt);

    if ($artikel_deleted && $row_fa && !empty($row_fa['foto']) && is_file(ROOT_PATH . "/img/" . $row_fa['foto'])) {
        unlink(ROOT_PATH . "/img/" . $row_fa['foto']);
    }
    header("Location: " . BASE_URL . "/dashboard/dashboard_admin.php#kelola-konten");
    exit;
}

if (isset($_GET['hapus_kontak'])) {
    $id_kt = (int) $_GET['hapus_kontak'];
    $stmt = mysqli_prepare($koneksi, "DELETE FROM kontak WHERE id_kontak = ?");
    mysqli_stmt_bind_param($stmt, "i", $id_kt);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    header("Location: " . BASE_URL . "/dashboard/dashboard_admin.php#pesan-kontak");
    exit;
}

// ---------------------------------------------------------
// 3. DATA RINGKASAN KPI & GRAFIK
// ---------------------------------------------------------
$total_pengguna = (int) mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) AS jml FROM users"))['jml'];
$total_pesanan  = (int) mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) AS jml FROM pesanan"))['jml'];
$total_galeri   = (int) mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) AS jml FROM galeri"))['jml'];
$total_artikel  = (int) mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) AS jml FROM artikel"))['jml'];
$total_konten   = $total_galeri + $total_artikel;

// Grafik aktivitas 7 hari terakhir
$labels_hari = [];
$data_pesanan_hari = [];
$data_user_hari = [];
for ($i = 6; $i >= 0; $i--) {
    $tgl = date('Y-m-d', strtotime("-$i days"));
    $labels_hari[] = date('d M', strtotime($tgl));

    $r_p = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) AS jml FROM pesanan WHERE DATE(tanggal_pesan) = '$tgl'"));
    $r_u = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) AS jml FROM users WHERE DATE(created_at) = '$tgl'"));

    $data_pesanan_hari[] = (int) ($r_p['jml'] ?? 0);
    $data_user_hari[]    = (int) ($r_u['jml'] ?? 0);
}

$edit_user = null;
if (isset($_GET['edit_user'])) {
    $eu_id = (int) $_GET['edit_user'];
    $res_eu = mysqli_query($koneksi, "SELECT * FROM users WHERE id_user = $eu_id");
    $edit_user = mysqli_fetch_assoc($res_eu);
}

$edit_menu = null;
if (isset($_GET['edit_menu'])) {
    $em_id = (int) $_GET['edit_menu'];
    $res_em = mysqli_query($koneksi, "SELECT * FROM menu WHERE id_menu = $em_id");
    $edit_menu = mysqli_fetch_assoc($res_em);
}

$edit_galeri_admin = null;
if (isset($_GET['edit_galeri_admin'])) {
    $ega_id = (int) $_GET['edit_galeri_admin'];
    $res_ega = mysqli_query($koneksi, "SELECT * FROM galeri WHERE id_galeri = $ega_id");
    $edit_galeri_admin = mysqli_fetch_assoc($res_ega);
}

$edit_artikel_admin = null;
if (isset($_GET['edit_artikel_admin'])) {
    $eaa_id = (int) $_GET['edit_artikel_admin'];
    $res_eaa = mysqli_query($koneksi, "SELECT * FROM artikel WHERE id_artikel = $eaa_id");
    $edit_artikel_admin = mysqli_fetch_assoc($res_eaa);
}

$daftar_user    = mysqli_query($koneksi, "SELECT * FROM users ORDER BY id_user DESC");
$daftar_menu    = mysqli_query($koneksi, "SELECT * FROM menu ORDER BY id_menu DESC");
$daftar_pesanan = mysqli_query($koneksi, "
    SELECT p.*, u.nama_lengkap, u.npm, m.nama_menu
    FROM pesanan p
    JOIN users u ON p.id_user = u.id_user
    JOIN menu m ON p.id_menu = m.id_menu
    ORDER BY p.tanggal_pesan DESC
");
$daftar_galeri  = mysqli_query($koneksi, "SELECT g.*, u.nama_lengkap FROM galeri g LEFT JOIN users u ON g.id_user = u.id_user ORDER BY g.id_galeri DESC");
$daftar_artikel = mysqli_query($koneksi, "SELECT a.*, u.nama_lengkap FROM artikel a LEFT JOIN users u ON a.id_user = u.id_user ORDER BY a.id_artikel DESC");
$daftar_kontak  = mysqli_query($koneksi, "SELECT * FROM kontak ORDER BY created_at DESC");

include ROOT_PATH . '/layouts/header.php';
?>

<section class="py-4 bg-kantin-soft border-bottom">
    <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <div class="small text-kantin fw-bold text-uppercase">Dashboard / Admin</div>
                <h4 class="fw-bold mb-0">Operasional Kantin — Ringkasan Sistem</h4>
                <small class="text-muted">Pantau pengguna, pesanan, dan konten yang dikelola.</small>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a href="#ringkasan" class="btn btn-kantin btn-sm">Dashboard</a>
                <a href="#kelola-menu" class="btn btn-outline-kantin btn-sm">Menu</a>
                <a href="#kelola-pesanan" class="btn btn-outline-kantin btn-sm">Pesanan</a>
                <a href="#kelola-pengguna" class="btn btn-outline-kantin btn-sm">Pengguna</a>
                <a href="#kelola-konten" class="btn btn-outline-kantin btn-sm">Galeri &amp; Artikel</a>
                <a href="#pesan-kontak" class="btn btn-outline-kantin btn-sm">Pesan Kontak</a>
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

    <!-- KARTU KPI -->
    <div id="ringkasan" class="row g-3 mb-4">
        <div class="col-sm-6 col-lg-3">
            <div class="card border-0 shadow-sm rounded-4 p-3 h-100">
                <div class="text-muted small">Pengguna</div>
                <div class="fs-2 fw-bold text-kantin"><?= $total_pengguna; ?></div>
                <div class="small text-muted">Akun terdaftar di sistem</div>
            </div>
        </div>
        <div class="col-sm-6 col-lg-3">
            <div class="card border-0 shadow-sm rounded-4 p-3 h-100">
                <div class="text-muted small">Pesanan</div>
                <div class="fs-2 fw-bold text-kantin"><?= $total_pesanan; ?></div>
                <div class="small text-muted">Total transaksi makanan</div>
            </div>
        </div>
        <div class="col-sm-6 col-lg-3">
            <div class="card border-0 shadow-sm rounded-4 p-3 h-100">
                <div class="text-muted small">Foto galeri</div>
                <div class="fs-2 fw-bold text-kantin"><?= $total_galeri; ?></div>
                <div class="small text-muted">Foto suasana &amp; menu</div>
            </div>
        </div>
        <div class="col-sm-6 col-lg-3">
            <div class="card border-0 shadow-sm rounded-4 p-3 h-100">
                <div class="text-muted small">Artikel &amp; Ulasan</div>
                <div class="fs-2 fw-bold text-kantin"><?= $total_artikel; ?></div>
                <div class="small text-muted">Tulisan &amp; ulasan kantin</div>
            </div>
        </div>
    </div>

    <!-- GRAFIK AKTIVITAS HARIAN & KOMPOSISI KONTEN -->
    <div class="row g-4 mb-4">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm rounded-4 p-4 h-100">
                <h6 class="fw-bold mb-1">Aktivitas harian (7 hari terakhir)</h6>
                <p class="text-muted small mb-3">Perbandingan jumlah pesanan dan pendaftaran pengguna baru.</p>
                <canvas id="grafikAktivitas" height="120"></canvas>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm rounded-4 p-4 h-100">
                <h6 class="fw-bold mb-1">Komposisi konten</h6>
                <p class="text-muted small mb-3">Total <?= $total_konten; ?> konten (Galeri <?= $total_galeri; ?> &bull; Artikel <?= $total_artikel; ?>)</p>
                <canvas id="grafikKonten" height="190"></canvas>
            </div>
        </div>
    </div>

    <!-- KELOLA PENGGUNA -->
    <div id="kelola-pengguna" class="card border-0 shadow-sm rounded-4 p-4 mb-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
                <h5 class="fw-bold mb-0">Kelola pengguna</h5>
                <small class="text-muted">Tambah, ubah, atau hapus akun pembeli dan admin.</small>
            </div>
        </div>

        <form method="POST" class="row g-2 mb-4 p-3 rounded-3 bg-kantin-soft border">
            <input type="hidden" name="id_user_edit" value="<?= (int)($edit_user['id_user'] ?? 0); ?>">
            <div class="col-md-3">
                <input type="text" name="nama_lengkap" class="form-control form-control-sm" placeholder="Nama lengkap"
                       value="<?= htmlspecialchars($edit_user['nama_lengkap'] ?? ''); ?>" required>
            </div>
            <div class="col-md-2">
                <input type="text" name="npm" class="form-control form-control-sm" placeholder="NPM"
                       value="<?= htmlspecialchars($edit_user['npm'] ?? ''); ?>" required>
            </div>
            <div class="col-md-3">
                <input type="email" name="email" class="form-control form-control-sm" placeholder="Email"
                       value="<?= htmlspecialchars($edit_user['email'] ?? ''); ?>" required>
            </div>
            <div class="col-md-2">
                <input type="text" name="no_telp" class="form-control form-control-sm" placeholder="No. telepon"
                       value="<?= htmlspecialchars($edit_user['no_telp'] ?? ''); ?>">
            </div>
            <div class="col-md-2">
                <select name="status" class="form-select form-select-sm">
                    <option value="Aktif" <?= (($edit_user['status'] ?? '') === 'Aktif') ? 'selected' : ''; ?>>Aktif</option>
                    <option value="Nonaktif" <?= (($edit_user['status'] ?? '') === 'Nonaktif') ? 'selected' : ''; ?>>Nonaktif</option>
                </select>
            </div>
            <div class="col-md-4">
                <input type="text" name="alamat" class="form-control form-control-sm" placeholder="Alamat"
                       value="<?= htmlspecialchars($edit_user['alamat'] ?? ''); ?>">
            </div>
            <div class="col-md-2">
                <select name="role" class="form-select form-select-sm">
                    <option value="user" <?= (($edit_user['role'] ?? '') === 'user') ? 'selected' : ''; ?>>User</option>
                    <option value="admin" <?= (($edit_user['role'] ?? '') === 'admin') ? 'selected' : ''; ?>>Admin</option>
                </select>
            </div>
            <div class="col-md-3">
                <input type="password" name="password" class="form-control form-control-sm"
                       placeholder="<?= $edit_user ? 'Password baru (kosongkan jika tetap)' : 'Password (default: 123456)'; ?>">
            </div>
            <div class="col-md-3 d-flex gap-1">
                <button type="submit" name="simpan_pengguna" class="btn btn-kantin btn-sm w-100">
                    <?= $edit_user ? 'Simpan perubahan' : '+ Tambah pengguna'; ?>
                </button>
                <?php if ($edit_user): ?>
                    <a href="<?= BASE_URL; ?>/dashboard/dashboard_admin.php#kelola-pengguna" class="btn btn-outline-secondary btn-sm">Batal</a>
                <?php endif; ?>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-bordered table-sm align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Nama</th>
                        <th>NPM</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th style="width: 140px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($u = mysqli_fetch_assoc($daftar_user)): ?>
                        <tr>
                            <td><?= htmlspecialchars($u['nama_lengkap']); ?></td>
                            <td><?= htmlspecialchars($u['npm']); ?></td>
                            <td><?= htmlspecialchars($u['email']); ?></td>
                            <td><span class="badge bg-light text-dark border"><?= htmlspecialchars($u['role']); ?></span></td>
                            <td>
                                <span class="badge <?= $u['status'] === 'Aktif' ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary'; ?>">
                                    <?= htmlspecialchars($u['status']); ?>
                                </span>
                            </td>
                            <td>
                                <a href="<?= BASE_URL; ?>/dashboard/dashboard_admin.php?edit_user=<?= (int)$u['id_user']; ?>#kelola-pengguna" class="btn btn-outline-primary btn-sm py-0 px-2">Edit</a>
                                <a href="<?= BASE_URL; ?>/dashboard/dashboard_admin.php?hapus_user=<?= (int)$u['id_user']; ?>" class="btn btn-outline-danger btn-sm py-0 px-2"
                                   onclick="return confirm('Hapus pengguna ini?');">Hapus</a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- KELOLA GALERI & ARTIKEL -->
    <div id="kelola-konten" class="row g-4 mb-4">
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-4 p-4 h-100">
                <h6 class="fw-bold mb-1">Kelola &amp; moderasi galeri</h6>
                <small class="text-muted mb-3 d-block">Tambah, edit, ubah status, atau hapus foto galeri.</small>

                <form method="POST" enctype="multipart/form-data" class="row g-2 mb-3 p-3 rounded-3 bg-kantin-soft border">
                    <input type="hidden" name="id_galeri_edit" value="<?= (int)($edit_galeri_admin['id_galeri'] ?? 0); ?>">
                    <div class="col-sm-6">
                        <input type="text" name="judul_galeri" class="form-control form-control-sm" placeholder="Judul foto galeri"
                               value="<?= htmlspecialchars($edit_galeri_admin['judul'] ?? ''); ?>" required>
                    </div>
                    <div class="col-sm-6">
                        <select name="status_galeri" class="form-select form-select-sm">
                            <option value="Terbit" <?= (($edit_galeri_admin['status'] ?? '') === 'Terbit') ? 'selected' : ''; ?>>Terbit</option>
                            <option value="Draf" <?= (($edit_galeri_admin['status'] ?? '') === 'Draf') ? 'selected' : ''; ?>>Draf</option>
                        </select>
                    </div>
                    <div class="col-sm-7">
                        <input type="file" name="foto_galeri" class="form-control form-control-sm" accept="image/jpeg,image/png" <?= $edit_galeri_admin ? '' : 'required'; ?>>
                    </div>
                    <div class="col-sm-5 d-flex gap-1">
                        <button type="submit" name="simpan_galeri_admin" class="btn btn-kantin btn-sm w-100">
                            <?= $edit_galeri_admin ? 'Simpan foto' : '+ Tambah foto'; ?>
                        </button>
                        <?php if ($edit_galeri_admin): ?>
                            <a href="<?= BASE_URL; ?>/dashboard/dashboard_admin.php#kelola-konten" class="btn btn-outline-secondary btn-sm">Batal</a>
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
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($daftar_galeri && mysqli_num_rows($daftar_galeri) > 0): ?>
                                <?php while ($ga = mysqli_fetch_assoc($daftar_galeri)): ?>
                                    <tr>
                                        <td style="width: 65px;">
                                            <img src="<?= BASE_URL; ?>/img/<?= htmlspecialchars($ga['foto']); ?>" class="rounded"
                                                 style="width: 52px; height: 38px; object-fit: cover;"
                                                 onerror="this.src='https://placehold.co/80x50/fce8dc/c84b11?text=Foto';">
                                        </td>
                                        <td>
                                            <div class="fw-semibold"><?= htmlspecialchars($ga['judul']); ?></div>
                                            <small class="text-muted">Oleh: <?= htmlspecialchars($ga['nama_lengkap'] ?? '-'); ?></small>
                                        </td>
                                        <td><?= htmlspecialchars($ga['status']); ?></td>
                                        <td>
                                            <div class="d-flex flex-wrap gap-1">
                                                <a href="<?= BASE_URL; ?>/dashboard/dashboard_admin.php?edit_galeri_admin=<?= (int)$ga['id_galeri']; ?>#kelola-konten"
                                                   class="btn btn-outline-primary btn-sm py-0 px-2">Edit</a>
                                                <a href="<?= BASE_URL; ?>/dashboard/dashboard_admin.php?toggle_galeri=<?= (int)$ga['id_galeri']; ?>"
                                                   class="btn btn-outline-secondary btn-sm py-0 px-2">Ubah Status</a>
                                                <a href="<?= BASE_URL; ?>/dashboard/dashboard_admin.php?hapus_galeri_admin=<?= (int)$ga['id_galeri']; ?>"
                                                   class="btn btn-outline-danger btn-sm py-0 px-2"
                                                   onclick="return confirm('Hapus foto ini?');">Hapus</a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr><td colspan="4" class="text-center text-muted py-3">Belum ada data galeri.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-4 p-4 h-100">
                <h6 class="fw-bold mb-1">Kelola &amp; moderasi artikel &amp; ulasan</h6>
                <small class="text-muted mb-3 d-block">Tambah, edit, lihat, ubah status, atau hapus artikel &amp; ulasan.</small>

                <form method="POST" enctype="multipart/form-data" class="row g-2 mb-3 p-3 rounded-3 bg-kantin-soft border">
                    <input type="hidden" name="id_artikel_edit" value="<?= (int)($edit_artikel_admin['id_artikel'] ?? 0); ?>">
                    <div class="col-sm-8">
                        <input type="text" name="judul_artikel" class="form-control form-control-sm" placeholder="Judul artikel / ulasan"
                               value="<?= htmlspecialchars($edit_artikel_admin['judul'] ?? ''); ?>" required>
                    </div>
                    <div class="col-sm-4">
                        <select name="status_artikel" class="form-select form-select-sm">
                            <option value="Terbit" <?= (($edit_artikel_admin['status'] ?? '') === 'Terbit') ? 'selected' : ''; ?>>Terbit</option>
                            <option value="Draf" <?= (($edit_artikel_admin['status'] ?? '') === 'Draf') ? 'selected' : ''; ?>>Draf</option>
                            <option value="Ditinjau" <?= (($edit_artikel_admin['status'] ?? '') === 'Ditinjau') ? 'selected' : ''; ?>>Ditinjau</option>
                        </select>
                    </div>
                    <div class="col-12">
                        <textarea name="isi_artikel" rows="2" class="form-control form-control-sm" placeholder="Isi artikel atau ulasan..." required><?= htmlspecialchars($edit_artikel_admin['isi'] ?? ''); ?></textarea>
                    </div>
                    <div class="col-sm-7">
                        <input type="file" name="foto_artikel" class="form-control form-control-sm" accept="image/jpeg,image/png">
                        <?php if (!empty($edit_artikel_admin['foto'])): ?>
                            <div class="d-flex align-items-center gap-2 mt-1">
                                <img src="<?= BASE_URL; ?>/img/<?= htmlspecialchars($edit_artikel_admin['foto']); ?>" class="rounded border" style="width: 42px; height: 30px; object-fit: cover;">
                                <div class="form-check form-check-inline mb-0">
                                    <input class="form-check-input" type="checkbox" name="hapus_foto_artikel" id="hapusFotoArtikelAdm" value="1">
                                    <label class="form-check-label small" for="hapusFotoArtikelAdm">Hapus foto</label>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="col-sm-5 d-flex gap-1 align-items-start">
                        <button type="submit" name="simpan_artikel_admin" class="btn btn-kantin btn-sm w-100">
                            <?= $edit_artikel_admin ? 'Simpan artikel' : '+ Tambah artikel'; ?>
                        </button>
                        <?php if ($edit_artikel_admin): ?>
                            <a href="<?= BASE_URL; ?>/dashboard/dashboard_admin.php#kelola-konten" class="btn btn-outline-secondary btn-sm">Batal</a>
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
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $modals_artikel_admin = []; ?>
                            <?php if ($daftar_artikel && mysqli_num_rows($daftar_artikel) > 0): ?>
                                <?php while ($aa = mysqli_fetch_assoc($daftar_artikel)): ?>
                                    <?php
                                    $modal_adm_id = 'modalAdminArtikel' . (int)$aa['id_artikel'];
                                    $modals_artikel_admin[] = [
                                        'id'     => $modal_adm_id,
                                        'nama'   => $aa['nama_lengkap'] ?? 'Mahasiswa',
                                        'status' => $aa['status'],
                                        'judul'  => $aa['judul'],
                                        'foto'   => $aa['foto'] ?? '',
                                        'isi'    => $aa['isi'],
                                    ];
                                    ?>
                                    <tr>
                                        <td style="width: 65px;">
                                            <?php if (!empty($aa['foto'])): ?>
                                                <img src="<?= BASE_URL; ?>/img/<?= htmlspecialchars($aa['foto']); ?>" class="rounded"
                                                     style="width: 52px; height: 38px; object-fit: cover;"
                                                     onerror="this.src='https://placehold.co/80x50/fce8dc/c84b11?text=Foto';">
                                            <?php else: ?>
                                                <span class="text-muted small">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="fw-semibold"><?= htmlspecialchars($aa['judul']); ?></div>
                                            <small class="text-muted">Oleh: <?= htmlspecialchars($aa['nama_lengkap'] ?? '-'); ?></small>
                                        </td>
                                        <td><?= htmlspecialchars($aa['status']); ?></td>
                                        <td>
                                            <div class="d-flex flex-wrap gap-1">
                                                <button type="button" class="btn btn-outline-primary btn-sm py-0 px-2"
                                                        data-bs-toggle="modal" data-bs-target="#<?= $modal_adm_id; ?>">Lihat</button>
                                                <a href="<?= BASE_URL; ?>/dashboard/dashboard_admin.php?edit_artikel_admin=<?= (int)$aa['id_artikel']; ?>#kelola-konten"
                                                   class="btn btn-outline-primary btn-sm py-0 px-2">Edit</a>
                                                <a href="<?= BASE_URL; ?>/dashboard/dashboard_admin.php?toggle_artikel=<?= (int)$aa['id_artikel']; ?>"
                                                   class="btn btn-outline-secondary btn-sm py-0 px-2">Ubah Status</a>
                                                <a href="<?= BASE_URL; ?>/dashboard/dashboard_admin.php?hapus_artikel_admin=<?= (int)$aa['id_artikel']; ?>"
                                                   class="btn btn-outline-danger btn-sm py-0 px-2"
                                                   onclick="return confirm('Hapus ulasan ini?');">Hapus</a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr><td colspan="4" class="text-center text-muted py-3">Belum ada data artikel atau ulasan.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                <?php foreach ($modals_artikel_admin as $ma): ?>
                    <div class="modal fade" id="<?= $ma['id']; ?>" tabindex="-1" aria-hidden="true">
                        <div class="modal-dialog modal-dialog-centered">
                            <div class="modal-content rounded-4 border-0">
                                <div class="modal-header border-bottom-0 pb-0">
                                    <div>
                                        <div class="small text-kantin fw-semibold">
                                            <?= htmlspecialchars($ma['nama']); ?>
                                            &bull; <?= htmlspecialchars($ma['status']); ?>
                                        </div>
                                        <h5 class="modal-title fw-bold mt-1"><?= htmlspecialchars($ma['judul']); ?></h5>
                                    </div>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                                </div>
                                <div class="modal-body pt-3">
                                    <?php if (!empty($ma['foto'])): ?>
                                        <img src="<?= BASE_URL; ?>/img/<?= htmlspecialchars($ma['foto']); ?>"
                                             alt="<?= htmlspecialchars($ma['judul']); ?>"
                                             class="img-fluid rounded-3 mb-3 w-100"
                                             style="max-height: 280px; object-fit: cover;">
                                    <?php endif; ?>
                                    <p class="mb-0 text-secondary"><?= nl2br(htmlspecialchars($ma['isi'])); ?></p>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- KELOLA MENU KANTIN -->
    <div id="kelola-menu" class="card border-0 shadow-sm rounded-4 p-4 mb-4">
        <div class="mb-3">
            <h5 class="fw-bold mb-0">Kelola menu kantin</h5>
            <small class="text-muted">Tambah, ubah, atau hapus menu makanan dan minuman yang tampil di halaman utama.</small>
        </div>

        <form method="POST" enctype="multipart/form-data" class="row g-2 mb-4 p-3 rounded-3 bg-kantin-soft border">
            <input type="hidden" name="id_menu_edit" value="<?= (int)($edit_menu['id_menu'] ?? 0); ?>">
            <div class="col-md-3">
                <input type="text" name="nama_menu" class="form-control form-control-sm" placeholder="Nama menu"
                       value="<?= htmlspecialchars($edit_menu['nama_menu'] ?? ''); ?>" required>
            </div>
            <div class="col-md-2">
                <select name="kategori" class="form-select form-select-sm">
                    <option value="Makanan" <?= (($edit_menu['kategori'] ?? '') === 'Makanan') ? 'selected' : ''; ?>>Makanan</option>
                    <option value="Minuman" <?= (($edit_menu['kategori'] ?? '') === 'Minuman') ? 'selected' : ''; ?>>Minuman</option>
                </select>
            </div>
            <div class="col-md-2">
                <input type="number" name="harga" class="form-control form-control-sm" placeholder="Harga (Rp)" min="500"
                       value="<?= htmlspecialchars((string)($edit_menu['harga'] ?? '')); ?>" required>
            </div>
            <div class="col-md-3">
                <input type="file" name="gambar_menu" class="form-control form-control-sm" accept="image/jpeg,image/png" <?= $edit_menu ? '' : 'required'; ?>>
            </div>
            <div class="col-md-2 d-flex gap-1">
                <button type="submit" name="simpan_menu" class="btn btn-kantin btn-sm w-100">
                    <?= $edit_menu ? 'Simpan menu' : '+ Tambah menu'; ?>
                </button>
                <?php if ($edit_menu): ?>
                    <a href="<?= BASE_URL; ?>/dashboard/dashboard_admin.php#kelola-menu" class="btn btn-outline-secondary btn-sm">Batal</a>
                <?php endif; ?>
            </div>
            <div class="col-12">
                <input type="text" name="deskripsi" class="form-control form-control-sm" placeholder="Deskripsi singkat menu"
                       value="<?= htmlspecialchars($edit_menu['deskripsi'] ?? ''); ?>">
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-bordered table-sm align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Gambar</th>
                        <th>Nama menu</th>
                        <th>Kategori</th>
                        <th>Harga</th>
                        <th style="width: 140px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($daftar_menu && mysqli_num_rows($daftar_menu) > 0): ?>
                        <?php while ($mn = mysqli_fetch_assoc($daftar_menu)): ?>
                            <tr>
                                <td style="width: 75px;">
                                    <img src="<?= BASE_URL; ?>/img/<?= htmlspecialchars($mn['gambar']); ?>" class="rounded"
                                         style="width: 58px; height: 40px; object-fit: cover;"
                                         onerror="this.src='https://placehold.co/80x50/fce8dc/c84b11?text=Menu';">
                                </td>
                                <td>
                                    <div class="fw-semibold"><?= htmlspecialchars($mn['nama_menu']); ?></div>
                                    <small class="text-muted"><?= htmlspecialchars($mn['deskripsi'] ?? ''); ?></small>
                                </td>
                                <td><?= htmlspecialchars($mn['kategori']); ?></td>
                                <td>Rp<?= number_format($mn['harga'], 0, ',', '.'); ?></td>
                                <td>
                                    <a href="<?= BASE_URL; ?>/dashboard/dashboard_admin.php?edit_menu=<?= (int)$mn['id_menu']; ?>#kelola-menu" class="btn btn-outline-primary btn-sm py-0 px-2">Edit</a>
                                    <a href="<?= BASE_URL; ?>/dashboard/dashboard_admin.php?hapus_menu=<?= (int)$mn['id_menu']; ?>" class="btn btn-outline-danger btn-sm py-0 px-2"
                                       onclick="return confirm('Hapus menu ini?');">Hapus</a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="5" class="text-center text-muted py-3">Belum ada data menu.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- KELOLA PESANAN PEMBELI -->
    <div id="kelola-pesanan" class="card border-0 shadow-sm rounded-4 p-4 mb-4">
        <div class="mb-3">
            <h5 class="fw-bold mb-0">Kelola pesanan pembeli</h5>
            <small class="text-muted">Pantau pesanan masuk dan tandai pesanan yang sudah selesai.</small>
        </div>
        <div class="table-responsive">
            <table class="table table-bordered table-sm align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Pembeli</th>
                        <th>Menu</th>
                        <th>Jumlah</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th>Tanggal</th>
                        <th style="width: 170px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($daftar_pesanan && mysqli_num_rows($daftar_pesanan) > 0): ?>
                        <?php while ($ps = mysqli_fetch_assoc($daftar_pesanan)): ?>
                            <tr>
                                <td>
                                    <div class="fw-semibold"><?= htmlspecialchars($ps['nama_lengkap']); ?></div>
                                    <small class="text-muted">NPM: <?= htmlspecialchars($ps['npm']); ?></small>
                                </td>
                                <td><?= htmlspecialchars($ps['nama_menu']); ?></td>
                                <td><?= (int)$ps['jumlah']; ?></td>
                                <td>Rp<?= number_format($ps['total_harga'], 0, ',', '.'); ?></td>
                                <td>
                                    <span class="badge <?= $ps['status_pesanan'] === 'Selesai' ? 'bg-success-subtle text-success' : 'bg-kantin-cream text-kantin'; ?>">
                                        <?= htmlspecialchars($ps['status_pesanan']); ?>
                                    </span>
                                </td>
                                <td><?= htmlspecialchars($ps['tanggal_pesan']); ?></td>
                                <td class="d-flex gap-1">
                                    <a href="<?= BASE_URL; ?>/dashboard/dashboard_admin.php?toggle_pesanan=<?= (int)$ps['id_pesanan']; ?>"
                                       class="btn btn-outline-success btn-sm py-0 px-2">
                                        <?= $ps['status_pesanan'] === 'Diproses' ? 'Selesaikan' : 'Proses Ulang'; ?>
                                    </a>
                                    <a href="<?= BASE_URL; ?>/dashboard/dashboard_admin.php?hapus_pesanan=<?= (int)$ps['id_pesanan']; ?>"
                                       class="btn btn-outline-danger btn-sm py-0 px-2"
                                       onclick="return confirm('Hapus pesanan ini?');">Hapus</a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="7" class="text-center text-muted py-3">Belum ada pesanan masuk.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- PESAN KONTAK PENGUNJUNG -->
    <div id="pesan-kontak" class="card border-0 shadow-sm rounded-4 p-4">
        <div class="mb-3">
            <h5 class="fw-bold mb-0">Pesan kontak pengunjung</h5>
            <small class="text-muted">Pesan yang dikirim melalui formulir kontak di halaman utama.</small>
        </div>
        <div class="table-responsive">
            <table class="table table-bordered table-sm align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Pengirim</th>
                        <th>Email</th>
                        <th>Pesan</th>
                        <th>Waktu</th>
                        <th style="width: 90px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($daftar_kontak && mysqli_num_rows($daftar_kontak) > 0): ?>
                        <?php while ($kt = mysqli_fetch_assoc($daftar_kontak)): ?>
                            <tr>
                                <td class="fw-semibold"><?= htmlspecialchars($kt['nama']); ?></td>
                                <td><?= htmlspecialchars($kt['email']); ?></td>
                                <td><?= nl2br(htmlspecialchars($kt['pesan'])); ?></td>
                                <td><?= htmlspecialchars($kt['created_at']); ?></td>
                                <td>
                                    <a href="<?= BASE_URL; ?>/dashboard/dashboard_admin.php?hapus_kontak=<?= (int)$kt['id_kontak']; ?>"
                                       class="btn btn-outline-danger btn-sm py-0 px-2"
                                       onclick="return confirm('Hapus pesan ini?');">Hapus</a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="5" class="text-center text-muted py-3">Belum ada pesan kontak masuk.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
new Chart(document.getElementById('grafikAktivitas'), {
    type: 'bar',
    data: {
        labels: <?= json_encode($labels_hari); ?>,
        datasets: [
            {
                label: 'Pesanan',
                data: <?= json_encode($data_pesanan_hari); ?>,
                backgroundColor: '#c84b11',
                borderRadius: 6
            },
            {
                label: 'Pengguna baru',
                data: <?= json_encode($data_user_hari); ?>,
                backgroundColor: '#f3b695',
                borderRadius: 6
            }
        ]
    },
    options: {
        responsive: true,
        scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
    }
});

new Chart(document.getElementById('grafikKonten'), {
    type: 'doughnut',
    data: {
        labels: ['Galeri', 'Artikel & Ulasan'],
        datasets: [{
            data: [<?= $total_galeri; ?>, <?= $total_artikel; ?>],
            backgroundColor: ['#c84b11', '#f3b695']
        }]
    },
    options: {
        responsive: true,
        plugins: { legend: { position: 'bottom' } }
    }
});
</script>

<?php include ROOT_PATH . '/layouts/footer.php'; ?>