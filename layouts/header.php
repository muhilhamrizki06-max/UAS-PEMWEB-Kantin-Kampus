<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$base = defined('BASE_URL') ? BASE_URL : '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kantin Kampus</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        :root {
            --kantin-orange: #c84b11;
            --kantin-orange-dark: #a63b0b;
            --kantin-soft: #fff8f3;
            --kantin-cream: #fce8dc;
        }

        body {
            background-color: #fffdfb;
            color: #2b211b;
        }

        .bg-kantin-soft {
            background-color: var(--kantin-soft);
        }

        .bg-kantin-cream {
            background-color: var(--kantin-cream);
        }

        .text-kantin {
            color: var(--kantin-orange);
        }

        .btn-kantin {
            background-color: var(--kantin-orange);
            border-color: var(--kantin-orange);
            color: #fff;
        }

        .btn-kantin:hover {
            background-color: var(--kantin-orange-dark);
            border-color: var(--kantin-orange-dark);
            color: #fff;
        }

        .btn-outline-kantin {
            border-color: var(--kantin-orange);
            color: var(--kantin-orange);
        }

        .btn-outline-kantin:hover {
            background-color: var(--kantin-orange);
            color: #fff;
        }

        .menu-img {
            height: 210px;
            object-fit: cover;
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg bg-white border-bottom sticky-top py-3">
        <div class="container">
            <a class="navbar-brand fw-bold d-flex align-items-center gap-2" href="<?= $base; ?>/index.php">
                <span class="badge bg-kantin-cream text-kantin fs-6 px-2 py-2 rounded-3">KK</span>
                <span>Kantin Kampus</span>
            </a>

            <button
                class="navbar-toggler"
                type="button"
                data-bs-toggle="collapse"
                data-bs-target="#navKantin"
                aria-controls="navKantin"
                aria-expanded="false"
                aria-label="Buka navigasi"
            >
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="navKantin">
                <ul class="navbar-nav mx-auto gap-lg-2">
                    <li class="nav-item">
                        <a class="nav-link" href="<?= $base; ?>/index.php#beranda">Beranda</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= $base; ?>/index.php#menu">Menu</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= $base; ?>/index.php#profil">Profil</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= $base; ?>/index.php#galeri">Galeri</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= $base; ?>/index.php#artikel">Artikel &amp; Ulasan</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= $base; ?>/index.php#kontak">Kontak</a>
                    </li>
                </ul>

                <div class="d-flex gap-2">
                    <?php if (isset($_SESSION['id_user'])): ?>
                        <?php
                        $dashboard = ($_SESSION['role'] ?? '') === 'admin'
                            ? $base . '/dashboard/dashboard_admin.php'
                            : $base . '/dashboard/dashboard_user.php';
                        ?>
                        <a href="<?= $dashboard; ?>" class="btn btn-kantin btn-sm px-3">
                            Dashboard
                        </a>
                        <a href="<?= $base; ?>/auth/logout.php" class="btn btn-outline-secondary btn-sm px-3">
                            Keluar
                        </a>
                    <?php else: ?>
                        <a href="<?= $base; ?>/auth/login.php" class="btn btn-outline-kantin btn-sm px-3">
                            Masuk
                        </a>
                        <a href="<?= $base; ?>/auth/register.php" class="btn btn-kantin btn-sm px-3">
                            Daftar
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>
