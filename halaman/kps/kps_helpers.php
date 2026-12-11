
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/* =========================================================
   HELPER DATABASE
========================================================= */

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

/* =========================================================
   HELPER USER KPS
========================================================= */

function kps_get_active_user_id(array $sessionUser): int {
    return (int)($sessionUser['user_id'] ?? $sessionUser['id'] ?? 0);
}

function kps_get_nama_user(mysqli $conn, array $sessionUser): string {
    $namaSesi = trim((string)(
        $sessionUser['nama']
        ?? $sessionUser['nama_kps']
        ?? $sessionUser['username']
        ?? ''
    ));

    $uid = kps_get_active_user_id($sessionUser);

    if ($uid > 0 && kps_table_exists($conn, 'kps')) {
        $stmt = mysqli_prepare(
            $conn,
            "SELECT nama_kps FROM kps WHERE user_id = ? LIMIT 1"
        );

        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "i", $uid);
            mysqli_stmt_execute($stmt);

            $res = mysqli_stmt_get_result($stmt);

            if ($row = mysqli_fetch_assoc($res)) {
                if (!empty($row['nama_kps'])) {
                    return (string)$row['nama_kps'];
                }
            }

            mysqli_stmt_close($stmt);
        }
    }

    return $namaSesi !== '' ? $namaSesi : 'Ketua Program Studi';
}

function kps_get_prodi_label(mysqli $conn, array $sessionUser): string {
    $prodi = trim((string)(
        $sessionUser['prodi']
        ?? $sessionUser['prodi_jurusan']
        ?? ''
    ));

    if ($prodi !== '') {
        return $prodi;
    }

    if (kps_table_exists($conn, 'mahasiswa')) {
        $res = mysqli_query(
            $conn,
            "SELECT prodi_jurusan
             FROM mahasiswa
             WHERE prodi_jurusan IS NOT NULL
             AND prodi_jurusan != ''
             LIMIT 1"
        );

        if ($res && ($row = mysqli_fetch_assoc($res))) {
            return (string)$row['prodi_jurusan'];
        }
    }

    return 'Program Studi';
}

/* =========================================================
   AMBIL DATA PENGAJUAN

   Status Admin menggunakan kolom status_pengajuan:
   - Menunggu Verifikasi
   - Diteruskan ke KPS
   - Ditolak

   Status KPS menggunakan kolom status_kps:
   - menunggu
   - disetujui
   - ditolak
========================================================= */

function kps_fetch_pengajuan_list(mysqli $conn, array $filters = []): array {
    if (!kps_table_exists($conn, 'pengajuan_pkl')) {
        return [];
    }

    $hasMhs = kps_table_exists($conn, 'mahasiswa');
    $hasPerusahaan = kps_table_exists($conn, 'perusahaan');
    $hasDospem = kps_table_exists($conn, 'dosen_pembimbing');

    $hasPerusahaanId = kps_column_exists($conn, 'pengajuan_pkl', 'perusahaan_id');
    $hasDospemId = kps_column_exists($conn, 'pengajuan_pkl', 'dospem_id');
    $hasPosisi = kps_column_exists($conn, 'pengajuan_pkl', 'posisi');
    $hasStatusKps = kps_column_exists($conn, 'pengajuan_pkl', 'status_kps');
    $hasTanggal = kps_column_exists($conn, 'pengajuan_pkl', 'tanggal_pengajuan');
    $hasCatatanKps = kps_column_exists($conn, 'pengajuan_pkl', 'catatan_kps');
    $hasAlasanKps = kps_column_exists($conn, 'pengajuan_pkl', 'alasan_tolak_kps');

    $hasMhsKelas = $hasMhs && kps_column_exists($conn, 'mahasiswa', 'kelas');
    $hasMhsIpk = $hasMhs && kps_column_exists($conn, 'mahasiswa', 'ipk');
    $hasMhsSks = $hasMhs && kps_column_exists($conn, 'mahasiswa', 'sks_lulus');
    $hasMhsKrs = $hasMhs && kps_column_exists($conn, 'mahasiswa', 'krs_status');

    $selPerusahaan = ($hasPerusahaan && $hasPerusahaanId)
        ? "COALESCE(pr.nama_perusahaan, 'Perusahaan Belum Diatur')"
        : "'Perusahaan Belum Diatur'";

    $selAlamatPerusahaan = ($hasPerusahaan && $hasPerusahaanId)
        ? "COALESCE(pr.alamat_perusahaan, '')"
        : "''";

    $selKontakPerusahaan = ($hasPerusahaan && $hasPerusahaanId)
        ? "COALESCE(pr.kontak_person, '')"
        : "''";

    $selDospem = ($hasDospem && $hasDospemId)
        ? "COALESCE(dp.nama_dosen, 'Belum Diplot')"
        : "'Belum Diplot'";

    $selPosisi = $hasPosisi
        ? "COALESCE(NULLIF(p.posisi, ''), 'Magang / PKL')"
        : "'Magang / PKL'";

    $selStatusKps = $hasStatusKps
        ? "COALESCE(NULLIF(p.status_kps, ''), 'menunggu')"
        : "'menunggu'";

    $selTanggal = $hasTanggal
        ? "p.tanggal_pengajuan"
        : "NULL";

    $selCatatanKps = $hasCatatanKps
        ? "COALESCE(p.catatan_kps, '')"
        : "''";

    $selAlasanKps = $hasAlasanKps
        ? "COALESCE(p.alasan_tolak_kps, '')"
        : "''";

    /*
     * Konversi status Admin yang sebenarnya menjadi
     * status normalisasi agar kompatibel dengan halaman KPS.
     */
    $selStatusAdmin = "
        CASE
            WHEN p.status_pengajuan = 'Diteruskan ke KPS'
                THEN 'terverifikasi'
            WHEN p.status_pengajuan = 'Ditolak'
                THEN 'ditolak'
            ELSE 'menunggu'
        END
    ";

    $selKelas = $hasMhsKelas
        ? "COALESCE(m.kelas, '')"
        : "''";

    $selIpk = $hasMhsIpk ? "m.ipk" : "NULL";
    $selSks = $hasMhsSks ? "m.sks_lulus" : "NULL";
    $selKrs = $hasMhsKrs ? "COALESCE(m.krs_status, '')" : "''";

    $joins = "";

    if ($hasMhs) {
        $joins .= " LEFT JOIN mahasiswa m ON m.user_id = p.user_id ";
    }

    if ($hasPerusahaan && $hasPerusahaanId) {
        $joins .= " LEFT JOIN perusahaan pr ON pr.perusahaan_id = p.perusahaan_id ";
    }

    if ($hasDospem && $hasDospemId) {
        $joins .= " LEFT JOIN dosen_pembimbing dp ON dp.dospem_id = p.dospem_id ";
    }

    $where = ["1=1"];

    /*
     * PENTING:
     * Antrean tahap 2 hanya menerima pengajuan
     * yang benar-benar diteruskan oleh Admin.
     */
    if (!empty($filters['only_stage2'])) {
        $where[] = "p.status_pengajuan = 'Diteruskan ke KPS'";
    }

    if (!empty($filters['status_kps']) && $filters['status_kps'] !== 'semua') {
        $status = strtolower(trim((string)$filters['status_kps']));
        $status = mysqli_real_escape_string($conn, $status);

        $where[] = "LOWER($selStatusKps) = '$status'";
    }

    if (!empty($filters['perusahaan']) && $filters['perusahaan'] !== 'semua') {
        $perusahaan = mysqli_real_escape_string(
            $conn,
            (string)$filters['perusahaan']
        );

        $where[] = "$selPerusahaan = '$perusahaan'";
    }

    if (!empty($filters['q'])) {
        $q = mysqli_real_escape_string($conn, (string)$filters['q']);

        $where[] = "(
            p.nama_lengkap LIKE '%$q%'
            OR p.nim LIKE '%$q%'
            OR $selPerusahaan LIKE '%$q%'
        )";
    }

    if (!empty($filters['tanggal_dari'])) {
        $tanggalDari = mysqli_real_escape_string(
            $conn,
            (string)$filters['tanggal_dari']
        );

        $where[] = "DATE($selTanggal) >= '$tanggalDari'";
    }

    if (!empty($filters['tanggal_sampai'])) {
        $tanggalSampai = mysqli_real_escape_string(
            $conn,
            (string)$filters['tanggal_sampai']
        );

        $where[] = "DATE($selTanggal) <= '$tanggalSampai'";
    }

    $orderBy = "p.pengajuan_id ASC";

    if (($filters['sort'] ?? '') === 'terbaru') {
        $orderBy = "p.pengajuan_id DESC";
    } elseif (($filters['sort'] ?? '') === 'nama') {
        $orderBy = "p.nama_lengkap ASC";
    }

    $prodiSelect = $hasMhs
        ? "COALESCE(NULLIF(p.prodi, ''), m.prodi_jurusan, '')"
        : "COALESCE(p.prodi, '')";

    $angkatanSelect = $hasMhs
        ? "COALESCE(p.angkatan, m.angkatan)"
        : "p.angkatan";

    $sql = "SELECT
                p.pengajuan_id,
                p.user_id,
                p.nim,
                p.nama_lengkap,
                $prodiSelect AS prodi,
                $angkatanSelect AS angkatan,
                COALESCE(p.no_hp, '') AS no_hp,
                COALESCE(p.alamat, '') AS alamat,
                $selKelas AS kelas,
                CONCAT('PKL-', LPAD(p.pengajuan_id, 4, '0')) AS kode_pengajuan,
                $selPerusahaan AS nama_perusahaan,
                $selAlamatPerusahaan AS alamat_perusahaan,
                $selKontakPerusahaan AS kontak_person,
                $selDospem AS nama_dosen,
                $selPosisi AS posisi,
                p.status_pengajuan AS status_pengajuan,
                $selStatusAdmin AS status_admin,
                $selStatusKps AS status_kps,
                $selTanggal AS tanggal_pengajuan,
                $selCatatanKps AS catatan_kps,
                $selAlasanKps AS alasan_tolak_kps,
                $selIpk AS ipk,
                $selSks AS sks_lulus,
                $selKrs AS krs_status
            FROM pengajuan_pkl p
            $joins
            WHERE " . implode(" AND ", $where) . "
            ORDER BY $orderBy";

    $res = mysqli_query($conn, $sql);

    if (!$res) {
        error_log('KPS fetch error: ' . mysqli_error($conn));
        return [];
    }

    $rows = [];

    while ($r = mysqli_fetch_assoc($res)) {
        /*
         * Jangan menganggap mahasiswa otomatis memenuhi
         * persyaratan jika data akademiknya belum tersedia.
         */
        $ipkVal = ($r['ipk'] !== null && $r['ipk'] !== '')
            ? (float)$r['ipk']
            : null;

        $sksVal = ($r['sks_lulus'] !== null && $r['sks_lulus'] !== '')
            ? (int)$r['sks_lulus']
            : null;

        $krsVal = (string)($r['krs_status'] ?? '');

        $r['ipk_num'] = $ipkVal;
        $r['sks_num'] = $sksVal;
        $r['krs_ok'] = ($krsVal !== '')
            ? (stripos($krsVal, 'aktif') !== false)
            : null;

        if ($ipkVal === null || $sksVal === null || $r['krs_ok'] === null) {
            $r['layak_status'] = 'Data belum lengkap';
        } else {
            $r['layak_status'] = (
                $ipkVal >= 2.75 &&
                $sksVal >= 110 &&
                $r['krs_ok']
            ) ? 'Layak' : 'Perlu review';
        }

        $stKps = strtolower((string)$r['status_kps']);

        if (in_array($stKps, ['disetujui', 'approved', 'selesai'], true)) {
            $r['progres_pct'] = 100;
        } elseif ($r['status_pengajuan'] === 'Diteruskan ke KPS') {
            $r['progres_pct'] = 75;
        } else {
            $r['progres_pct'] = 25;
        }

        $tglRef = strtotime((string)$r['tanggal_pengajuan']);

        $r['hari_antre'] = $tglRef
            ? max(1, (int)floor((time() - $tglRef) / 86400))
            : 0;

        $rows[] = $r;
    }

    return $rows;
}

/* =========================================================
   AMBIL SATU PENGAJUAN BERDASARKAN ID
========================================================= */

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

/* =========================================================
   SIMPAN KEPUTUSAN KPS

   Keputusan hanya dapat diberikan jika:
   1. Admin sudah meneruskan pengajuan ke KPS.
   2. Status KPS masih menunggu.

   Keputusan yang sudah disimpan tidak dapat ditimpa
   melalui fungsi ini.
========================================================= */

function kps_update_keputusan(
    mysqli $conn,
    int $pengajuanId,
    string $keputusan,
    string $catatan,
    string $kategori = '',
    int $kpsUserId = 0
): bool {

    if ($pengajuanId <= 0) {
        return false;
    }

    if (!in_array($keputusan, ['disetujui', 'ditolak'], true)) {
        return false;
    }

    if (!kps_table_exists($conn, 'pengajuan_pkl')) {
        return false;
    }

    kps_ensure_audit_table($conn);

    $catatan = trim($catatan);
    $kategori = trim($kategori);

    mysqli_begin_transaction($conn);

    try {
        $alasan = $keputusan === 'ditolak'
            ? ($kategori !== '' ? $kategori . ': ' . $catatan : $catatan)
            : null;

        $stmt = mysqli_prepare(
            $conn,
            "UPDATE pengajuan_pkl
             SET
                status_kps = ?,
                catatan_kps = ?,
                alasan_tolak_kps = ?
             WHERE pengajuan_id = ?
               AND status_pengajuan = 'Diteruskan ke KPS'
               AND LOWER(status_kps) = 'menunggu'"
        );

        if (!$stmt) {
            throw new Exception(mysqli_error($conn));
        }

        mysqli_stmt_bind_param(
            $stmt,
            "sssi",
            $keputusan,
            $catatan,
            $alasan,
            $pengajuanId
        );

        if (!mysqli_stmt_execute($stmt)) {
            throw new Exception(mysqli_stmt_error($stmt));
        }

        $affected = mysqli_stmt_affected_rows($stmt);
        mysqli_stmt_close($stmt);

        if ($affected !== 1) {
            mysqli_rollback($conn);
            return false;
        }

        $uidParam = $kpsUserId > 0 ? $kpsUserId : null;

        $stmtAudit = mysqli_prepare(
            $conn,
            "INSERT INTO kps_riwayat_keputusan
                (pengajuan_id, kps_user_id, keputusan, kategori_alasan, catatan)
             VALUES (?, ?, ?, ?, ?)"
        );

        if (!$stmtAudit) {
            throw new Exception(mysqli_error($conn));
        }

        mysqli_stmt_bind_param(
            $stmtAudit,
            "iisss",
            $pengajuanId,
            $uidParam,
            $keputusan,
            $kategori,
            $catatan
        );

        if (!mysqli_stmt_execute($stmtAudit)) {
            throw new Exception(mysqli_stmt_error($stmtAudit));
        }

        mysqli_stmt_close($stmtAudit);

        mysqli_commit($conn);
        return true;

    } catch (Throwable $e) {
        mysqli_rollback($conn);
        error_log('KPS decision error: ' . $e->getMessage());
        return false;
    }
}

/* =========================================================
   STYLE KPS
   Tampilan asli dipertahankan.
========================================================= */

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
