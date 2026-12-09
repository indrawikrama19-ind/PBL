<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function kps_table_exists(mysqli $conn, string $table): bool {
    $safe = mysqli_real_escape_string($conn, $table);
    $res = mysqli_query($conn, "SHOW TABLES LIKE '$safe'");
    return $res && mysqli_num_rows($res) > 0;
}

function kps_column_exists(mysqli $conn, string $table, string $column): bool {
    if (!kps_table_exists($conn, $table)) {
        return false;
    }
    $t = mysqli_real_escape_string($conn, $table);
    $c = mysqli_real_escape_string($conn, $column);
    $res = mysqli_query($conn, "SHOW COLUMNS FROM `$t` LIKE '$c'");
    return $res && mysqli_num_rows($res) > 0;
}

function kps_ensure_audit_table(mysqli $conn): void {
    if (!kps_table_exists($conn, 'pengajuan_pkl')) {
        return;
    }
    $sql = "CREATE TABLE IF NOT EXISTS kps_riwayat_keputusan (
        riwayat_id INT AUTO_INCREMENT PRIMARY KEY,
        pengajuan_id INT NOT NULL,
        kps_user_id INT NULL,
        keputusan ENUM('disetujui','ditolak') NOT NULL,
        kategori_alasan VARCHAR(120) NULL,
        catatan TEXT NULL,
        dibuat_pada DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_pengajuan (pengajuan_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    mysqli_query($conn, $sql);
}

function kps_get_active_user_id(array $sessionUser): int {
    return (int)($sessionUser['user_id'] ?? $sessionUser['id'] ?? 0);
}

function kps_get_nama_user(mysqli $conn, array $sessionUser): string {
    $namaSesi = trim((string)($sessionUser['nama'] ?? $sessionUser['nama_kps'] ?? $sessionUser['username'] ?? ''));
    $uid = kps_get_active_user_id($sessionUser);
    if ($uid > 0 && kps_table_exists($conn, 'kps')) {
        $stmt = mysqli_prepare($conn, "SELECT nama_kps FROM kps WHERE user_id = ? LIMIT 1");
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "i", $uid);
            mysqli_stmt_execute($stmt);
            $res = mysqli_stmt_get_result($stmt);
            if ($row = mysqli_fetch_assoc($res)) {
                if (!empty($row['nama_kps'])) {
                    return (string)$row['nama_kps'];
                }
            }
        }
    }
    return $namaSesi !== '' ? $namaSesi : 'Ketua Program Studi';
}

function kps_get_prodi_label(mysqli $conn, array $sessionUser): string {
    $prodi = trim((string)($sessionUser['prodi'] ?? $sessionUser['prodi_jurusan'] ?? ''));
    if ($prodi !== '') {
        return $prodi;
    }
    if (kps_table_exists($conn, 'mahasiswa')) {
        $res = mysqli_query($conn, "SELECT prodi_jurusan FROM mahasiswa WHERE prodi_jurusan IS NOT NULL AND prodi_jurusan != '' LIMIT 1");
        if ($res && ($row = mysqli_fetch_assoc($res))) {
            return (string)$row['prodi_jurusan'];
        }
    }
    return 'D4 Teknik Informatika';
}

function kps_fetch_pengajuan_list(mysqli $conn, array $filters = []): array {
    if (!kps_table_exists($conn, 'pengajuan_pkl')) {
        return [];
    }

    $hasMhs = kps_table_exists($conn, 'mahasiswa');
    $hasPerusahaan = kps_table_exists($conn, 'perusahaan');
    $hasDospem = kps_table_exists($conn, 'dosen_pembimbing');

    $hasPengPerusahaanId = kps_column_exists($conn, 'pengajuan_pkl', 'perusahaan_id');
    $hasPengDospemId = kps_column_exists($conn, 'pengajuan_pkl', 'dospem_id');
    $hasPengPosisi = kps_column_exists($conn, 'pengajuan_pkl', 'posisi');
    $hasPengStatusAdmin = kps_column_exists($conn, 'pengajuan_pkl', 'status_admin');
    $hasPengStatusKps = kps_column_exists($conn, 'pengajuan_pkl', 'status_kps');
    $hasPengTanggal = kps_column_exists($conn, 'pengajuan_pkl', 'tanggal_pengajuan');
    $hasPengPeriode = kps_column_exists($conn, 'pengajuan_pkl', 'periode_usulan');
    $hasPengLokasi = kps_column_exists($conn, 'pengajuan_pkl', 'lokasi_metode');
    $hasPengLingkup = kps_column_exists($conn, 'pengajuan_pkl', 'lingkup_kegiatan');
    $hasPengCatatan = kps_column_exists($conn, 'pengajuan_pkl', 'catatan_kps');
    $hasPengKode = kps_column_exists($conn, 'pengajuan_pkl', 'kode_pengajuan');
    $hasPengIpk = kps_column_exists($conn, 'pengajuan_pkl', 'ipk');
    $hasPengSks = kps_column_exists($conn, 'pengajuan_pkl', 'sks_lulus');
    $hasPengKrs = kps_column_exists($conn, 'pengajuan_pkl', 'krs_status');
    $hasPengProposal = kps_column_exists($conn, 'pengajuan_pkl', 'file_proposal');
    $hasPengTranskrip = kps_column_exists($conn, 'pengajuan_pkl', 'file_transkrip');
    $hasPengKrsFile = kps_column_exists($conn, 'pengajuan_pkl', 'file_krs');

    $hasMhsIpk = $hasMhs && kps_column_exists($conn, 'mahasiswa', 'ipk');
    $hasMhsSks = $hasMhs && kps_column_exists($conn, 'mahasiswa', 'sks_lulus');
    $hasMhsKrs = $hasMhs && kps_column_exists($conn, 'mahasiswa', 'krs_status');
    $hasMhsKelas = $hasMhs && kps_column_exists($conn, 'mahasiswa', 'kelas');

    $selPerusahaan = ($hasPerusahaan && $hasPengPerusahaanId)
        ? "COALESCE(pr.nama_perusahaan, 'Perusahaan Belum Diatur')"
        : "'PT Nusantara Digital'";
    $selLokasiPerusahaan = ($hasPerusahaan && $hasPengPerusahaanId)
        ? "COALESCE(pr.alamat_perusahaan, '')"
        : "''";
    $selKontakPerusahaan = ($hasPerusahaan && $hasPengPerusahaanId)
        ? "COALESCE(pr.kontak_person, '')"
        : "''";
    $selDospem = ($hasDospem && $hasPengDospemId)
        ? "COALESCE(dp.nama_dosen, 'Belum Diplot')"
        : "'Belum Diplot'";

    $selPosisi = $hasPengPosisi ? "COALESCE(p.posisi, 'Magang / PKL')" : "'Magang / PKL'";
    $selStatusAdmin = $hasPengStatusAdmin ? "COALESCE(NULLIF(p.status_admin, ''), 'terverifikasi')" : "'terverifikasi'";
    $selStatusKps = $hasPengStatusKps ? "COALESCE(NULLIF(p.status_kps, ''), 'menunggu')" : "'menunggu'";
    $selTanggal = $hasPengTanggal ? "COALESCE(p.tanggal_pengajuan, CURDATE())" : "CURDATE()";
    $selPeriode = $hasPengPeriode ? "COALESCE(NULLIF(p.periode_usulan, ''), '01 Sep 2026 - 18 Des 2026')" : "'01 Sep 2026 - 18 Des 2026'";
    $selLokasi = $hasPengLokasi ? "COALESCE(NULLIF(p.lokasi_metode, ''), 'Hybrid')" : "'Hybrid'";
    $selLingkup = $hasPengLingkup ? "COALESCE(NULLIF(p.lingkup_kegiatan, ''), 'Pengembangan sistem, dokumentasi teknis, dan pelaporan kegiatan PKL sesuai bidang program studi.')" : "'Pengembangan sistem, dokumentasi teknis, dan pelaporan kegiatan PKL sesuai bidang program studi.'";
    $selCatatan = $hasPengCatatan ? "COALESCE(p.catatan_kps, '')" : "''";
    $selKode = $hasPengKode ? "COALESCE(NULLIF(p.kode_pengajuan, ''), CONCAT('PKL-', LPAD(p.pengajuan_id, 4, '0')))" : "CONCAT('PKL-', LPAD(p.pengajuan_id, 4, '0'))";

    $selIpk = $hasPengIpk ? "p.ipk" : ($hasMhsIpk ? "m.ipk" : "3.50");
    $selSks = $hasPengSks ? "p.sks_lulus" : ($hasMhsSks ? "m.sks_lulus" : "114");
    $selKrs = $hasPengKrs ? "COALESCE(NULLIF(p.krs_status, ''), 'Aktif')" : ($hasMhsKrs ? "COALESCE(NULLIF(m.krs_status, ''), 'Aktif')" : "'Aktif'");
    $selKelas = $hasMhsKelas ? "COALESCE(m.kelas, '')" : "''";

    $selProposal = $hasPengProposal ? "COALESCE(p.file_proposal, '')" : "''";
    $selTranskrip = $hasPengTranskrip ? "COALESCE(p.file_transkrip, '')" : "''";
    $selKrsFile = $hasPengKrsFile ? "COALESCE(p.file_krs, '')" : "''";

    $joins = "";
    if ($hasMhs) {
        $joins .= " LEFT JOIN mahasiswa m ON m.user_id = p.user_id ";
    }
    if ($hasPerusahaan && $hasPengPerusahaanId) {
        $joins .= " LEFT JOIN perusahaan pr ON pr.perusahaan_id = p.perusahaan_id ";
    }
    if ($hasDospem && $hasPengDospemId) {
        $joins .= " LEFT JOIN dosen_pembimbing dp ON dp.dospem_id = p.dospem_id ";
    }

    $where = ["1=1"];
    if (!empty($filters['only_stage2'])) {
        $where[] = "LOWER($selStatusAdmin) IN ('terverifikasi', 'disetujui', 'lolos', 'approved')";
    }
    if (!empty($filters['status_kps']) && $filters['status_kps'] !== 'semua') {
        $st = mysqli_real_escape_string($conn, strtolower((string)$filters['status_kps']));
        $where[] = "LOWER($selStatusKps) = '$st'";
    }
    if (!empty($filters['perusahaan']) && $filters['perusahaan'] !== 'semua') {
        $pr = mysqli_real_escape_string($conn, (string)$filters['perusahaan']);
        $where[] = "$selPerusahaan = '$pr'";
    }
    if (!empty($filters['q'])) {
        $q = mysqli_real_escape_string($conn, (string)$filters['q']);
        $where[] = "(p.nama_lengkap LIKE '%$q%' OR p.nim LIKE '%$q%' OR $selKode LIKE '%$q%' OR $selPerusahaan LIKE '%$q%')";
    }
    if (!empty($filters['tanggal_dari'])) {
        $d1 = mysqli_real_escape_string($conn, (string)$filters['tanggal_dari']);
        $where[] = "DATE($selTanggal) >= '$d1'";
    }
    if (!empty($filters['tanggal_sampai'])) {
        $d2 = mysqli_real_escape_string($conn, (string)$filters['tanggal_sampai']);
        $where[] = "DATE($selTanggal) <= '$d2'";
    }

    $orderBy = "p.pengajuan_id ASC";
    if (($filters['sort'] ?? '') === 'terbaru') {
        $orderBy = "p.pengajuan_id DESC";
    } elseif (($filters['sort'] ?? '') === 'nama') {
        $orderBy = "p.nama_lengkap ASC";
    }

    $sql = "SELECT
                p.pengajuan_id,
                p.user_id,
                p.nim,
                p.nama_lengkap,
                COALESCE(NULLIF(p.prodi, ''), " . ($hasMhs ? "COALESCE(m.prodi_jurusan, 'D4 Teknik Informatika')" : "'D4 Teknik Informatika'") . ") AS prodi,
                COALESCE(p.angkatan, " . ($hasMhs ? "m.angkatan" : "2023") . ") AS angkatan,
                COALESCE(p.no_hp, '') AS no_hp,
                COALESCE(p.alamat, '') AS alamat,
                $selKelas AS kelas,
                $selKode AS kode_pengajuan,
                $selPerusahaan AS nama_perusahaan,
                $selLokasiPerusahaan AS alamat_perusahaan,
                $selKontakPerusahaan AS kontak_person,
                $selDospem AS nama_dosen,
                $selPosisi AS posisi,
                $selStatusAdmin AS status_admin,
                $selStatusKps AS status_kps,
                $selTanggal AS tanggal_pengajuan,
                $selPeriode AS periode_usulan,
                $selLokasi AS lokasi_metode,
                $selLingkup AS lingkup_kegiatan,
                $selCatatan AS catatan_kps,
                $selIpk AS ipk,
                $selSks AS sks_lulus,
                $selKrs AS krs_status,
                $selProposal AS file_proposal,
                $selTranskrip AS file_transkrip,
                $selKrsFile AS file_krs
            FROM pengajuan_pkl p
            $joins
            WHERE " . implode(" AND ", $where) . "
            ORDER BY $orderBy";

    $res = mysqli_query($conn, $sql);
    $rows = [];
    if ($res) {
        while ($r = mysqli_fetch_assoc($res)) {
            $ipkVal = ($r['ipk'] !== null && $r['ipk'] !== '') ? (float)$r['ipk'] : 3.50;
            $sksVal = ($r['sks_lulus'] !== null && $r['sks_lulus'] !== '') ? (int)$r['sks_lulus'] : 114;
            $krsVal = (string)($r['krs_status'] ?? 'Aktif');
            $krsOk = stripos($krsVal, 'aktif') !== false;

            $r['ipk_num'] = $ipkVal;
            $r['sks_num'] = $sksVal;
            $r['krs_ok'] = $krsOk;
            $r['layak_status'] = ($ipkVal >= 2.75 && $sksVal >= 110 && $krsOk)
                ? 'Layak'
                : (($ipkVal >= 2.65 && $sksVal >= 105) ? 'Perlu review' : 'Tidak memenuhi');

            $stKps = strtolower((string)$r['status_kps']);
            $r['progres_pct'] = in_array($stKps, ['disetujui', 'approved', 'selesai']) ? 100 : (strtolower((string)$r['status_admin']) === 'terverifikasi' ? 75 : 50);

            $tglRef = strtotime((string)$r['tanggal_pengajuan']);
            $r['hari_antre'] = $tglRef ? max(1, (int)floor((time() - $tglRef) / 86400)) : 2;
            $rows[] = $r;
        }
    }
    return $rows;
}

function kps_fetch_pengajuan_by_id(mysqli $conn, int $id): ?array {
    if ($id <= 0 || !kps_table_exists($conn, 'pengajuan_pkl')) {
        return null;
    }
    $all = kps_fetch_pengajuan_list($conn, []);
    foreach ($all as $item) {
        if ((int)$item['pengajuan_id'] === $id) {
            return $item;
        }
    }
    return null;
}

function kps_update_keputusan(mysqli $conn, int $pengajuanId, string $keputusan, string $catatan, string $kategori = '', int $kpsUserId = 0): bool {
    if ($pengajuanId <= 0 || !kps_table_exists($conn, 'pengajuan_pkl')) {
        return false;
    }
    kps_ensure_audit_table($conn);

    $keputusanSafe = $keputusan === 'ditolak' ? 'ditolak' : 'disetujui';
    $hasStatusKps = kps_column_exists($conn, 'pengajuan_pkl', 'status_kps');
    $hasCatatanKps = kps_column_exists($conn, 'pengajuan_pkl', 'catatan_kps');
    $hasAlasanKps = kps_column_exists($conn, 'pengajuan_pkl', 'alasan_tolak_kps');

    $sets = [];
    $types = "";
    $params = [];

    if ($hasStatusKps) {
        $sets[] = "status_kps = ?";
        $types .= "s";
        $params[] = $keputusanSafe;
    }
    if ($hasCatatanKps) {
        $sets[] = "catatan_kps = ?";
        $types .= "s";
        $params[] = $catatan;
    }
    if ($hasAlasanKps && $keputusanSafe === 'ditolak') {
        $sets[] = "alasan_tolak_kps = ?";
        $types .= "s";
        $params[] = $kategori !== '' ? ($kategori . ': ' . $catatan) : $catatan;
    }

    $ok = true;
    if (!empty($sets)) {
        $sql = "UPDATE pengajuan_pkl SET " . implode(", ", $sets) . " WHERE pengajuan_id = ?";
        $types .= "i";
        $params[] = $pengajuanId;
        $stmt = mysqli_prepare($conn, $sql);
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, $types, ...$params);
            $ok = mysqli_stmt_execute($stmt);
        } else {
            $ok = false;
        }
    }

    $stmtAudit = mysqli_prepare(
        $conn,
        "INSERT INTO kps_riwayat_keputusan (pengajuan_id, kps_user_id, keputusan, kategori_alasan, catatan) VALUES (?, ?, ?, ?, ?)"
    );
    if ($stmtAudit) {
        $uidParam = $kpsUserId > 0 ? $kpsUserId : null;
        mysqli_stmt_bind_param($stmtAudit, "iisss", $pengajuanId, $uidParam, $keputusanSafe, $kategori, $catatan);
        mysqli_stmt_execute($stmtAudit);
    }

    return $ok;
}

function kps_render_ui_styles(): void {
    ?>
    <style>
        .kps-top-context {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 10px 16px;
            margin-bottom: 18px;
            font-size: 13px;
            color: #475569;
        }
        .kps-breadcrumb {
            display: flex;
            align-items: center;
            gap: 8px;
            font-weight: 500;
        }
        .kps-breadcrumb a {
            color: #2563eb;
            text-decoration: none;
        }
        .kps-periode-pill {
            background: #eff6ff;
            color: #1d4ed8;
            border: 1px solid #bfdbfe;
            padding: 4px 10px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 600;
        }
        .kps-hero {
            background: linear-gradient(120deg, #eff6ff 0%, #f8fafc 65%, #eef2ff 100%);
            border: 1px solid #dbeafe;
            border-radius: 16px;
            padding: 24px 28px;
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: center;
            gap: 16px;
            margin-bottom: 20px;
        }
        .kps-hero-date {
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.06em;
            color: #2563eb;
            text-transform: uppercase;
            margin-bottom: 6px;
        }
        .kps-hero h1 {
            margin: 0 0 6px;
            font-size: 24px;
            color: #0f172a;
        }
        .kps-hero p {
            margin: 0;
            color: #475569;
            font-size: 14px;
        }
        .kps-grid-4 {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 16px;
            margin-bottom: 22px;
        }
        @media (max-width: 1024px) {
            .kps-grid-4 { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }
        @media (max-width: 600px) {
            .kps-grid-4 { grid-template-columns: 1fr; }
        }
        .kps-stat {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            padding: 18px 20px;
        }
        .kps-stat-head {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 12px;
            font-weight: 600;
            color: #64748b;
            margin-bottom: 10px;
        }
        .kps-stat-num {
            font-size: 28px;
            font-weight: 700;
            color: #0f172a;
            line-height: 1.15;
            margin-bottom: 6px;
        }
        .kps-stat-sub {
            font-size: 12px;
            color: #64748b;
        }
        .kps-split-2 {
            display: grid;
            grid-template-columns: minmax(0, 1.45fr) minmax(300px, 1fr);
            gap: 18px;
            align-items: start;
        }
        @media (max-width: 980px) {
            .kps-split-2 { grid-template-columns: 1fr; }
        }
        .kps-progress-track {
            width: 90px;
            height: 7px;
            background: #e2e8f0;
            border-radius: 999px;
            overflow: hidden;
            display: inline-block;
            vertical-align: middle;
            margin-right: 6px;
        }
        .kps-progress-fill {
            height: 100%;
            background: #2563eb;
            border-radius: 999px;
        }
        .kps-pill {
            display: inline-flex;
            align-items: center;
            padding: 3px 10px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 600;
        }
        .kps-pill-ok { background: #dcfce7; color: #15803d; }
        .kps-pill-warn { background: #fef3c7; color: #b45309; }
        .kps-pill-bad { background: #fee2e2; color: #b91c1c; }
        .kps-pill-info { background: #dbeafe; color: #1d4ed8; }
        .kps-check-box {
            background: #f0fdf4;
            border: 1px solid #bbf7d0;
            border-radius: 10px;
            padding: 12px 14px;
            margin-bottom: 14px;
            font-size: 13px;
            color: #166534;
        }
        .kps-doc-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 12px 14px;
            margin-bottom: 10px;
            background: #ffffff;
        }
        .kps-stepper {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }
        .kps-step {
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 14px;
            background: #f8fafc;
        }
        .kps-step.active {
            border-color: #93c5fd;
            background: #eff6ff;
        }
        .kps-step.done {
            border-color: #86efac;
            background: #f0fdf4;
        }
        .kps-btn-danger {
            background: #dc2626;
            color: #ffffff;
            border: 1px solid #dc2626;
        }
        .kps-btn-danger:hover {
            background: #b91c1c;
        }
        .kps-filter-bar {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 16px;
            align-items: center;
        }
        .kps-impact-list {
            list-style: none;
            padding: 0;
            margin: 0;
            display: flex;
            flex-direction: column;
            gap: 12px;
        }
        .kps-impact-list li {
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 12px;
            background: #f8fafc;
            font-size: 13px;
        }
    </style>
    <?php
}