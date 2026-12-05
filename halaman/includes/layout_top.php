<?php
$user = $_SESSION['user'];
$role = $user['role'];
$current_page = basename($_SERVER['PHP_SELF']);

$menus = [
    'mahasiswa' => [
        'title' => 'MENU MAHASISWA',
        'items' => [
            ['file' => 'dashboard_mahasiswa.php', 'label' => 'Ringkasan', 'icon' => '⊞'],
            ['file' => 'pengajuan.php', 'label' => 'Pengajuan PKL', 'icon' => '📄'],
            ['file' => 'logbook.php', 'label' => 'Logbook', 'icon' => '📓'],
            ['file' => 'bimbingan.php', 'label' => 'Bimbingan', 'icon' => '💬'],
            ['file' => 'nilai_laporan.php', 'label' => 'Nilai & laporan', 'icon' => '📊'],
        ]
    ],
    'industri' => [
        'title' => 'MENU INDUSTRI',
        'items' => [
            ['file' => 'ringkasan.php', 'label' => 'Ringkasan', 'icon' => '⊞'],
            ['file' => 'verifikasi_logbook.php', 'label' => 'Verifikasi Logbook', 'icon' => '✓'],
            ['file' => 'penilaian.php', 'label' => 'Penilaian Industri', 'icon' => '★'],
            ['file' => 'validasi_bimbingan.php', 'label' => 'Validasi Bimbingan', 'icon' => '💬'],
            ['file' => 'sertifikat.php', 'label' => 'Sertifikat PKL', 'icon' => '🏅'],
            ['file' => 'pengawasan.php', 'label' => 'Pengawasan Lapangan', 'icon' => '📍'],
        ]
    ],
    'dospem' => [
        'title' => 'MENU DOSEN PEMBIMBING',
        'items' => [
            ['file' => 'ringkasan.php', 'label' => 'Ringkasan', 'icon' => '⊞'],
            ['file' => 'logbook_masuk.php', 'label' => 'Logbook Masuk', 'icon' => '📓'],
            ['file' => 'bimbingan.php', 'label' => 'Bimbingan', 'icon' => '💬'],
            ['file' => 'nilai_laporan.php', 'label' => 'Nilai & laporan', 'icon' => '📊'],
        ]
    ],
    'admin' => [
        'title' => 'MENU ADMINISTRATOR',
        'items' => [
            ['file' => 'ringkasan.php', 'label' => 'Ringkasan', 'icon' => '⊞'],
            ['file' => 'pengajuan.php', 'label' => 'Data Pengajuan', 'icon' => '📄'],
            ['file' => 'mahasiswa.php', 'label' => 'Mahasiswa Aktif', 'icon' => '👥'],
        ]
    ]
];

$active_menu = $menus[$role];
$breadcrumb_title = $page_title ?? 'Ringkasan';
$periode_aktif = $user['nama_periode'] ?? '2026/2027 • Ganjil';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SIMPKL — <?= e($breadcrumb_title) ?></title>
    <link rel="stylesheet" href="../../style/style.css">
</head>
<body>
<div class="app-container">
    <!-- SIDEBAR KIRI -->
    <aside class="sidebar">
        <div>
            <div class="brand-box">
                <div class="brand-logo">simpkl<span class="dot">.</span></div>
                <div class="brand-sub">POLITEKNIK NEGERI JAKARTA</div>
            </div>

            <div class="periode-box">
                <div class="periode-label">PERIODE AKTIF</div>
                <div class="periode-val"><?= e($periode_aktif) ?></div>
            </div>

            <div class="menu-section-title"><?= e($active_menu['title']) ?></div>
            <ul class="nav-list">
                <?php foreach ($active_menu['items'] as $item): 
                    $is_active = ($current_page === $item['file']) || (isset($parent_page) && $parent_page === $item['file']);
                ?>
                <li>
                    <a href="<?= e($item['file']) ?>" class="nav-link <?= $is_active ? 'active' : '' ?>">
                        <span class="nav-left">
                            <span><?= $item['icon'] ?></span>
                            <span><?= e($item['label']) ?></span>
                        </span>
                    </a>
                </li>
                <?php endforeach; ?>
            </ul>
        </div>

        <div class="sidebar-bottom">
            <a href="#" onclick="alert('Pusat Bantuan SIMPKL PNJ: Hubungi Koordinator PKL Jurusan Teknik Informatika.'); return false;" class="help-link">
                <span>? Pusat bantuan</span>
                <span>›</span>
            </a>

            <div class="user-profile-mini">
                <div class="user-profile-info">
                    <div class="avatar-circle"><?= e($user['inisial']) ?></div>
                    <div>
                        <div class="user-name-sm"><?= e($user['nama']) ?></div>
                        <div class="user-role-sm"><?= e($user['jabatan']) ?></div>
                    </div>
                </div>
                <a href="../logout.php" title="Keluar" style="color:#ef4444;font-weight:700;padding:4px 6px;">⎋</a>
            </div>
        </div>
    </aside>

    <!-- MAIN CONTENT -->
    <div class="main-wrapper">
        <header class="topbar">
            <div class="breadcrumb">SIMPKL &gt; <strong><?= e($breadcrumb_title) ?></strong></div>
            <div class="topbar-right">
                <div class="global-search">
                    <span>🔍</span>
                    <input type="text" placeholder="Cari mahasiswa, mitra, atau kegiatan...">
                    <span style="font-size:11px;border:1px solid #cbd5e1;padding:1px 6px;border-radius:4px;">/</span>
                </div>
                <div class="topbar-user">
                    <div class="avatar-circle"><?= e($user['inisial']) ?></div>
                    <div style="text-align:left;">
                        <div class="user-name-sm"><?= e(explode(' ', $user['nama'])[0]) ?></div>
                        <div class="user-role-sm"><?= e($user['jabatan']) ?></div>
                    </div>
                </div>
            </div>
        </header>

        <main class="content-area">