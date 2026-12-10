<?php
$user = $_SESSION['user'] ?? null;
$role = $user['role'] ?? 'mahasiswa';
$current_file = basename($_SERVER['PHP_SELF']);

$menus = [
    'mahasiswa' => [
        ['href' => 'dashboard_mahasiswa.php', 'label' => 'Ringkasan', 'icon' => '📊'],
        ['href' => 'pengajuan.php', 'label' => 'Pengajuan', 'icon' => '📝'],
        ['href' => 'detail_penempatan.php', 'label' => 'Detail Penempatan', 'icon' => '🏢'],
        ['href' => 'logbook.php', 'label' => 'Logbook Harian', 'icon' => '📓'],
        ['href' => 'bimbingan.php', 'label' => 'Bimbingan', 'icon' => '💬'],
        ['href' => 'nilai_laporan.php', 'label' => 'Nilai & Laporan', 'icon' => '🎓'],
    ],

    'admin' => [
        ['href' => 'dashboard_admin.php', 'label' => 'Ringkasan', 'icon' => '📊'],
        ['href' => 'pengajuan.php', 'label' => 'Data Pengajuan', 'icon' => '📄'],
        ['href' => 'mahasiswa.php', 'label' => 'Mahasiswa Aktif', 'icon' => '🎓'],
    ],

    'dosen_pembimbing' => [
        ['href' => 'dashboard_dospem.php', 'label' => 'Ringkasan', 'icon' => '📊'],
        ['href' => 'bimbingan.php', 'label' => 'Bimbingan', 'icon' => '💬'],
        ['href' => 'logbook_masuk.php', 'label' => 'Logbook Masuk', 'icon' => '📓'],
        ['href' => 'nilai_laporan.php', 'label' => 'Nilai & Laporan', 'icon' => '⭐'],
    ],

    'kps' => [
        ['href' => 'dashboard_kps.php', 'label' => 'Dashboard', 'icon' => '📊'],
        ['href' => 'antrean_approval.php', 'label' => 'Antrean Approval', 'icon' => '📋'],
        ['href' => 'monitoring_mahasiswa.php', 'label' => 'Monitoring Mahasiswa', 'icon' => '👥'],
        ['href' => 'kelayakan_akademik.php', 'label' => 'Kelayakan Akademik', 'icon' => '🎓'],
        ['href' => 'rekap_prodi.php', 'label' => 'Rekap Program Studi', 'icon' => '📈'],
    ],

];

$active_menu = $menus[$role] ?? $menus['mahasiswa'];
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= e($page_title ?? 'SIMPKL') ?> — SIMPKL PNJ</title>

    <link rel="stylesheet" href="../../style/style.css">
</head>

<body>

<div class="app-container">

    <aside class="sidebar">

        <div>

            <!-- BRAND -->
            <div class="brand-box">
                <div class="brand-logo">
                    SIMPKL<span class="dot">.</span>
                </div>

                <div class="brand-sub">
                    POLITEKNIK NEGERI JAKARTA
                </div>
            </div>

            <!-- PERIODE AKTIF -->
            <div class="periode-box">
                <div class="periode-label">
                    PERIODE AKTIF
                </div>

                <div class="periode-val">
                    <?= e($user['periode'] ?? $user['nama_periode'] ?? '2026/2027 Ganjil') ?>
                </div>
            </div>

            <!-- MENU NAVIGASI -->
            <div class="menu-section-title">
                MENU UTAMA
            </div>

            <ul class="nav-list">

                <?php foreach ($active_menu as $item): ?>

                    <li>
                        <a
                            href="<?= e($item['href']) ?>"
                            class="nav-link <?= $current_file === $item['href'] ? 'active' : '' ?>"
                        >

                            <span class="nav-left">
                                <span><?= $item['icon'] ?></span>
                                <span><?= e($item['label']) ?></span>
                            </span>

                        </a>
                    </li>

                <?php endforeach; ?>

            </ul>

        </div>

        <!-- PROFIL PENGGUNA -->
        <div class="sidebar-bottom">

            <div class="user-profile-mini">

                <div class="user-profile-info">

                    <div class="avatar-circle">
                        <?= e($user['inisial'] ?? 'US') ?>
                    </div>

                    <div>
                        <div class="user-name-sm">
                            <?= e($user['nama'] ?? 'Pengguna') ?>
                        </div>

                        <div class="user-role-sm">
                            <?= e($user['jabatan'] ?? ucfirst($role)) ?>
                        </div>
                    </div>

                </div>

                <a
                    href="../logout.php"
                    class="btn btn-danger-outline btn-sm"
                    title="Keluar"
                >
                    Keluar
                </a>

            </div>

        </div>

    </aside>

    <!-- KONTEN UTAMA -->
    <div class="main-wrapper">

        <!-- TOPBAR -->
        <header class="topbar">

            <div class="breadcrumb">
                SIMPKL /
                <strong><?= e($page_title ?? 'Ringkasan') ?></strong>
            </div>

            <div class="topbar-right">

                <div class="topbar-user">
                    <span class="badge badge-info">
                        <?= e(strtoupper($user['jabatan'] ?? $role)) ?>
                    </span>
                </div>

            </div>

        </header>

        <!-- AWAL KONTEN HALAMAN -->
        <main class="content-area">
