<?php
if (!defined('ROOT_PATH')) {
    define('ROOT_PATH', dirname(__DIR__));
}

if (!defined('BASE_URL')) {
    $doc_root  = rtrim(str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: ''), '/');
    $root_norm = rtrim(str_replace('\\', '/', realpath(ROOT_PATH) ?: ROOT_PATH), '/');
    $base_path = '';
    if ($doc_root !== '' && stripos($root_norm, $doc_root) === 0) {
        $base_path = substr($root_norm, strlen($doc_root));
    } elseif (!empty($_SERVER['SCRIPT_NAME']) && !empty($_SERVER['SCRIPT_FILENAME'])) {
        $script_dir = rtrim(str_replace('\\', '/', dirname(realpath($_SERVER['SCRIPT_FILENAME']) ?: $_SERVER['SCRIPT_FILENAME'])), '/');
        $url_dir    = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/');
        if ($script_dir === $root_norm) {
            $base_path = $url_dir;
        } elseif (stripos($script_dir, $root_norm . '/') === 0) {
            $sub = substr($script_dir, strlen($root_norm));
            if (substr($url_dir, -strlen($sub)) === $sub) {
                $base_path = substr($url_dir, 0, -strlen($sub));
            }
        }
    }
    $segments = array_map('rawurlencode', array_filter(explode('/', $base_path), 'strlen'));
    define('BASE_URL', $segments ? '/' . implode('/', $segments) : '');
}

$host = getenv('DB_HOST') ?: "localhost";
$user = getenv('DB_USER') ?: "root";
$pass = getenv('DB_PASS') ?: "";
$db   = getenv('DB_NAME') ?: "db_kantin";
$is_wasmer = (getenv('APP_ENV') === 'wasmer');

$koneksi = null;

// Hindari timeout panjang di Wasmer jika belum ada DB eksternal yang di-set
if (!($is_wasmer && getenv('DB_HOST') === false)) {
    mysqli_report(MYSQLI_REPORT_OFF);
    $mysqli = mysqli_init();
    if ($mysqli) {
        mysqli_options($mysqli, MYSQLI_OPT_CONNECT_TIMEOUT, 3);
        $ok = @mysqli_real_connect($mysqli, $host, $user, $pass, $db);
        if ($ok) {
            $koneksi = $mysqli;
            mysqli_set_charset($koneksi, "utf8mb4");
        } elseif (!$is_wasmer) {
            die("Koneksi database gagal: " . mysqli_connect_error());
        }
    }
}

// Pastikan kolom foto pada tabel artikel tersedia jika database sudah terhubung
if ($koneksi) {
    try {
        $cek_kolom_artikel = mysqli_query($koneksi, "SHOW COLUMNS FROM artikel LIKE 'foto'");
        if ($cek_kolom_artikel && mysqli_num_rows($cek_kolom_artikel) === 0) {
            mysqli_query($koneksi, "ALTER TABLE artikel ADD COLUMN foto VARCHAR(255) DEFAULT NULL AFTER isi");
        }
    } catch (mysqli_sql_exception | Throwable $e) {
        // Abaikan jika tabel artikel belum dibuat
    }
}
?>
