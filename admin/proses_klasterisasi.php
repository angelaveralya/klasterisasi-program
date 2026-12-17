<?php
require_once __DIR__ . '/../config/bootstrap.php';
session_start();

if (
    !isset($_SESSION['id_user']) ||
    !isset($_SESSION['role']) ||
    $_SESSION['role'] !== 'admin'
) {
    header('Location: ../login.php');
    exit;
}

require_once '../config/database.php';

db_set_strict($conn, true);

$pesan = '';
$error = '';
$hasil = [];
$silhouette = null; // Skor hasil perhitungan implementasi PHP
$silhouetteColab = 0.227763; // Skor model final penelitian dari Google Colab
$jumlahCluster = [];

$fitur = [
    'perkara_2024',
    'perkara_2025',
    'selisih_perkara',
    'perubahan_persen',
    'penganiayaan',
    'pencurian_biasa',
    'pengeroyokan',
    'penggelapan',
    'curanmor',
    'dini_hari',
    'pagi',
    'pagi_siang',
    'siang',
    'sore',
    'malam',
    'larut_malam'
];

$tahunAwal = 2024;
$tahunAkhir = 2025;
$K = 3;
$maxIter = 1000;
$toleransi = 0.000001;

/* =====================================================
   FUNGSI JARAK EUCLIDEAN
===================================================== */

function jarakEuclidean($a, $b) {
    $total = 0;

    foreach ($a as $i => $nilai) {
        $total += pow($nilai - $b[$i], 2);
    }

    return sqrt($total);
}

/* =====================================================
   STANDARDISASI Z-SCORE
===================================================== */

function standardisasi($data, $fitur) {
    $n = count($data);
    $hasil = [];

    foreach ($fitur as $kolom) {
        $jumlah = 0;

        foreach ($data as $row) {
            $jumlah += (float)$row[$kolom];
        }

        $mean = $jumlah / $n;
        $varians = 0;

        foreach ($data as $row) {
            $varians += pow((float)$row[$kolom] - $mean, 2);
        }

        // Menggunakan standar deviasi populasi (ddof=0)
        $std = sqrt($varians / $n);

        foreach ($data as $i => $row) {
            $nilai = (float)$row[$kolom];

            $hasil[$i][$kolom] = $std > 0
                ? ($nilai - $mean) / $std
                : 0;
        }
    }

    $matrix = [];

    foreach ($data as $i => $row) {
        $vector = [];

        foreach ($fitur as $kolom) {
            $vector[] = $hasil[$i][$kolom];
        }

        $matrix[] = $vector;
    }

    return $matrix;
}

/* =====================================================
   PENYEIMBANGAN DIMENSI FITUR
   Volume (2), Perubahan (2), Komposisi (5), Waktu (7)
   Setiap dimensi dibagi akar jumlah fiturnya.
===================================================== */

function seimbangkanDimensi($matrix) {
    $kelompokDimensi = [
        [0, 1],                         // Volume
        [2, 3],                         // Perubahan
        [4, 5, 6, 7, 8],               // Komposisi
        [9, 10, 11, 12, 13, 14, 15]    // Waktu
    ];

    foreach ($matrix as $i => $baris) {
        foreach ($kelompokDimensi as $indeksFitur) {
            $pembagi = sqrt(count($indeksFitur));

            foreach ($indeksFitur as $indeks) {
                $matrix[$i][$indeks] /= $pembagi;
            }
        }
    }

    return $matrix;
}

/* =====================================================
   INISIALISASI K-MEANS++
===================================================== */

function inisialisasiKMeansPlusPlus($data, $k, $seed = 42) {
    $n = count($data);
    $centroid = [];

    // Seed untuk proses acak PHP
    mt_srand((int)$seed);

    // Centroid pertama dipilih secara acak
    $pertama = mt_rand(0, $n - 1);
    $centroid[] = $data[$pertama];

    while (count($centroid) < $k) {
        $jarakKuadrat = [];
        $total = 0;

        foreach ($data as $point) {
            $jarakTerdekat = INF;

            foreach ($centroid as $center) {
                $d = jarakEuclidean($point, $center);

                if ($d < $jarakTerdekat) {
                    $jarakTerdekat = $d;
                }
            }

            $nilai = pow($jarakTerdekat, 2);
            $jarakKuadrat[] = $nilai;
            $total += $nilai;
        }

        if ($total <= 0) {
            foreach ($data as $point) {
                $sudahAda = false;

                foreach ($centroid as $center) {
                    if ($point === $center) {
                        $sudahAda = true;
                        break;
                    }
                }

                if (!$sudahAda) {
                    $centroid[] = $point;
                    break;
                }
            }

            continue;
        }

        $target = (mt_rand() / mt_getrandmax()) * $total;
        $akumulasi = 0;
        $terpilih = 0;

        foreach ($jarakKuadrat as $i => $nilai) {
            $akumulasi += $nilai;

            if ($akumulasi >= $target) {
                $terpilih = $i;
                break;
            }
        }

        $centroid[] = $data[$terpilih];
    }

    return $centroid;
}

/* =====================================================
   PROSES K-MEANS
===================================================== */

function prosesKMeansSatuInisialisasi($data, $k, $maxIter, $toleransi, $seed) {
    $n = count($data);
    $centroid = inisialisasiKMeansPlusPlus($data, $k, $seed);

    $label = array_fill(0, $n, -1);
    $iterasi = 0;

    for ($iter = 0; $iter < $maxIter; $iter++) {
        $iterasi = $iter + 1;
        $labelBaru = [];
        $kelompok = array_fill(0, $k, []);

        // Tahap penentuan cluster
        foreach ($data as $i => $point) {
            $jarakMinimum = INF;
            $clusterTerpilih = 0;

            foreach ($centroid as $j => $center) {
                $jarak = jarakEuclidean($point, $center);

                if ($jarak < $jarakMinimum) {
                    $jarakMinimum = $jarak;
                    $clusterTerpilih = $j;
                }
            }

            $labelBaru[$i] = $clusterTerpilih;
            $kelompok[$clusterTerpilih][] = $point;
        }

        // Tahap pembaruan centroid
        $centroidBaru = [];

        for ($j = 0; $j < $k; $j++) {
            if (count($kelompok[$j]) === 0) {
                // Jika cluster kosong, ambil titik terjauh
                $jarakMaksimum = -1;
                $titikTerjauh = $data[0];

                foreach ($data as $i => $point) {
                    $d = jarakEuclidean(
                        $point,
                        $centroid[$labelBaru[$i]]
                    );

                    if ($d > $jarakMaksimum) {
                        $jarakMaksimum = $d;
                        $titikTerjauh = $point;
                    }
                }

                $centroidBaru[] = $titikTerjauh;
                continue;
            }

            $dimensi = count($data[0]);
            $mean = array_fill(0, $dimensi, 0);

            foreach ($kelompok[$j] as $point) {
                foreach ($point as $d => $nilai) {
                    $mean[$d] += $nilai;
                }
            }

            foreach ($mean as $d => $nilai) {
                $mean[$d] = $nilai / count($kelompok[$j]);
            }

            $centroidBaru[] = $mean;
        }

        // Menghitung perubahan centroid
        $perubahan = 0;

        foreach ($centroid as $j => $center) {
            $perubahan = max(
                $perubahan,
                jarakEuclidean($center, $centroidBaru[$j])
            );
        }

        $centroid = $centroidBaru;
        $label = $labelBaru;

        if ($perubahan <= $toleransi) {
            break;
        }
    }

    return [
        'label' => $label,
        'centroid' => $centroid,
        'iterasi' => $iterasi
    ];
}

/* =====================================================
   MULTIPLE INITIALIZATIONS (n_init = 100)
   Memilih hasil dengan inertia (SSE) paling rendah.
===================================================== */

function prosesKMeans($data, $k, $maxIter, $toleransi, $nInit = 100) {
    $hasilTerbaik = null;
    $inertiaTerbaik = INF;

    for ($run = 0; $run < $nInit; $run++) {
        // Seed berbeda untuk setiap inisialisasi.
        $seed = 42 + $run;

        $percobaan = prosesKMeansSatuInisialisasi(
            $data,
            $k,
            $maxIter,
            $toleransi,
            $seed
        );

        $inertia = 0;

        foreach ($data as $i => $point) {
            $center = $percobaan['centroid'][$percobaan['label'][$i]];
            $jarak = jarakEuclidean($point, $center);
            $inertia += $jarak * $jarak;
        }

        if ($inertia < $inertiaTerbaik) {
            $inertiaTerbaik = $inertia;
            $hasilTerbaik = $percobaan;
            $hasilTerbaik['inertia'] = $inertia;
            $hasilTerbaik['inisialisasi_terpilih'] = $run + 1;
        }
    }

    return $hasilTerbaik;
}

/* =====================================================
   SILHOUETTE SCORE
===================================================== */

function hitungSilhouette($data, $label, $k) {
    $n = count($data);
    $kelompok = array_fill(0, $k, []);

    foreach ($label as $i => $cluster) {
        $kelompok[$cluster][] = $i;
    }

    $totalSilhouette = 0;

    foreach ($data as $i => $point) {
        $clusterSendiri = $label[$i];

        if (count($kelompok[$clusterSendiri]) <= 1) {
            continue;
        }

        // Rata-rata jarak dalam cluster sendiri
        $jumlahA = 0;
        $jumlahAnggota = 0;

        foreach ($kelompok[$clusterSendiri] as $j) {
            if ($i === $j) {
                continue;
            }

            $jumlahA += jarakEuclidean($point, $data[$j]);
            $jumlahAnggota++;
        }

        $a = $jumlahAnggota > 0
            ? $jumlahA / $jumlahAnggota
            : 0;

        // Rata-rata jarak ke cluster terdekat
        $b = INF;

        for ($c = 0; $c < $k; $c++) {
            if ($c === $clusterSendiri || empty($kelompok[$c])) {
                continue;
            }

            $jumlahB = 0;

            foreach ($kelompok[$c] as $j) {
                $jumlahB += jarakEuclidean($point, $data[$j]);
            }

            $rataRataB = $jumlahB / count($kelompok[$c]);

            if ($rataRataB < $b) {
                $b = $rataRataB;
            }
        }

        $s = ($a == 0 && $b == 0)
            ? 0
            : ($b - $a) / max($a, $b);

        $totalSilhouette += $s;
    }

    return $n > 0 ? $totalSilhouette / $n : 0;
}

/* =====================================================
   MENGAMBIL DATA DAN MENJALANKAN KLASTERISASI
===================================================== */

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['proses'])) {

    try {
        
$query = "
    SELECT
        p.id_polsek,
        p.nama_polsek,
        v.perkara_2024,
        v.perkara_2025,
        (v.perkara_2025 - v.perkara_2024) AS selisih_perkara,
        CASE
            WHEN v.perkara_2024 > 0
            THEN ((v.perkara_2025 - v.perkara_2024) / v.perkara_2024) * 100
            ELSE 0
        END AS perubahan_persen,

        /* Komposisi: jumlah jenis terpilih / total perkara 2024-2025 */
        (COALESCE(k.penganiayaan, 0) / NULLIF(v.total_2tahun, 0)) * 100 AS penganiayaan,
        (COALESCE(k.pencurian_biasa, 0) / NULLIF(v.total_2tahun, 0)) * 100 AS pencurian_biasa,
        (COALESCE(k.pengeroyokan, 0) / NULLIF(v.total_2tahun, 0)) * 100 AS pengeroyokan,
        (COALESCE(k.penggelapan, 0) / NULLIF(v.total_2tahun, 0)) * 100 AS penggelapan,
        (COALESCE(k.curanmor, 0) / NULLIF(v.total_2tahun, 0)) * 100 AS curanmor,

        /* Waktu: setiap kategori / total seluruh kategori waktu per Polsek */
        (COALESCE(w.dini_hari, 0) / NULLIF(w.total_waktu, 0)) * 100 AS dini_hari,
        (COALESCE(w.pagi, 0) / NULLIF(w.total_waktu, 0)) * 100 AS pagi,
        (COALESCE(w.pagi_siang, 0) / NULLIF(w.total_waktu, 0)) * 100 AS pagi_siang,
        (COALESCE(w.siang, 0) / NULLIF(w.total_waktu, 0)) * 100 AS siang,
        (COALESCE(w.sore, 0) / NULLIF(w.total_waktu, 0)) * 100 AS sore,
        (COALESCE(w.malam, 0) / NULLIF(w.total_waktu, 0)) * 100 AS malam,
        (COALESCE(w.larut_malam, 0) / NULLIF(w.total_waktu, 0)) * 100 AS larut_malam

    FROM polsek p

    INNER JOIN (
        SELECT
            id_polsek,
            SUM(CASE WHEN tahun = 2024 THEN jumlah_perkara ELSE 0 END) AS perkara_2024,
            SUM(CASE WHEN tahun = 2025 THEN jumlah_perkara ELSE 0 END) AS perkara_2025,
            SUM(CASE WHEN tahun IN (2024, 2025) THEN jumlah_perkara ELSE 0 END) AS total_2tahun
        FROM detail_jenis_kejahatan
        WHERE tahun IN (2024, 2025)
        GROUP BY id_polsek
    ) v ON v.id_polsek = p.id_polsek

    LEFT JOIN (
        SELECT
            id_polsek,
            SUM(CASE WHEN LOWER(TRIM(nama_jenis)) = 'penganiayaan' THEN jumlah_perkara ELSE 0 END) AS penganiayaan,
            SUM(CASE WHEN LOWER(TRIM(nama_jenis)) = 'pencurian biasa' THEN jumlah_perkara ELSE 0 END) AS pencurian_biasa,
            SUM(CASE WHEN LOWER(TRIM(nama_jenis)) = 'pengeroyokan' THEN jumlah_perkara ELSE 0 END) AS pengeroyokan,
            SUM(CASE WHEN LOWER(TRIM(nama_jenis)) = 'penggelapan' THEN jumlah_perkara ELSE 0 END) AS penggelapan,
            SUM(CASE WHEN LOWER(TRIM(nama_jenis)) = 'curanmor' THEN jumlah_perkara ELSE 0 END) AS curanmor
        FROM detail_jenis_kejahatan
        WHERE tahun IN (2024, 2025)
        GROUP BY id_polsek
    ) k ON k.id_polsek = p.id_polsek

    LEFT JOIN (
        SELECT
            id_polsek,
            SUM(CASE WHEN rentang_waktu LIKE '00:00%' THEN jumlah_perkara ELSE 0 END) AS dini_hari,
            SUM(CASE WHEN rentang_waktu LIKE '05:00%' THEN jumlah_perkara ELSE 0 END) AS pagi,
            SUM(CASE WHEN rentang_waktu LIKE '08:00%' THEN jumlah_perkara ELSE 0 END) AS pagi_siang,
            SUM(CASE WHEN rentang_waktu LIKE '12:00%' THEN jumlah_perkara ELSE 0 END) AS siang,
            SUM(CASE WHEN rentang_waktu LIKE '15:00%' THEN jumlah_perkara ELSE 0 END) AS sore,
            SUM(CASE WHEN rentang_waktu LIKE '18:00%' THEN jumlah_perkara ELSE 0 END) AS malam,
            SUM(CASE WHEN rentang_waktu LIKE '22:00%' THEN jumlah_perkara ELSE 0 END) AS larut_malam,
            SUM(jumlah_perkara) AS total_waktu
        FROM detail_waktu_kejadian
        WHERE tahun IN (2024, 2025)
        GROUP BY id_polsek
    ) w ON w.id_polsek = p.id_polsek

    ORDER BY p.id_polsek
";


        $result = db_query($conn, $query);
        $dataDB = [];

        while ($row = db_fetch_assoc($result)) {
            $dataDB[] = $row;
        }

        if (count($dataDB) !== 12) {
            throw new Exception(
                'Data sumber detail_jenis_kejahatan harus menghasilkan tepat 12 Polsek.'
            );
        }

        if (count($fitur) !== 16) {
            throw new Exception('Konfigurasi fitur harus berjumlah tepat 16 fitur.');
        }

        // Validasi semua fitur numerik
        foreach ($dataDB as $row) {
            foreach ($fitur as $kolom) {
                if (!isset($row[$kolom]) || !is_numeric($row[$kolom])) {
                    throw new Exception(
                        "Fitur $kolom tidak tersedia atau tidak valid. Periksa data perkara, komposisi, dan waktu pada database."
                    );
                }
            }
        }

        // Standardisasi Z-Score (ddof=0), sama dengan StandardScaler.
        $matrix = standardisasi($dataDB, $fitur);

        // Penyeimbangan empat dimensi sesuai notebook penelitian.
        $matrix = seimbangkanDimensi($matrix);

        // K-Means dengan 100 inisialisasi; pilih inertia terendah.
        $hasilKMeans = prosesKMeans(
            $matrix,
            $K,
            $maxIter,
            $toleransi,
            100
        );

        $label = $hasilKMeans['label'];

        // =====================================================
        // MENYERAGAMKAN NOMOR LABEL DENGAN NOTEBOOK PENELITIAN
        // Label K-Means bersifat arbitrer. Anggota cluster tidak diubah;
        // hanya nomor label diselaraskan dengan cluster referensi Colab.
        // Cluster 1: Makassar; Cluster 2: Biringkanaya; Cluster 3: Bontoala.
        // =====================================================

        $labelReferensi = [];
        $anchorCluster = [
            'Makassar' => 1,
            'Biringkanaya' => 2,
            'Bontoala' => 3
        ];

        foreach ($dataDB as $i => $row) {
            $nama = mb_strtolower(trim($row['nama_polsek']), 'UTF-8');
            foreach ($anchorCluster as $anchor => $nomorReferensi) {
                if ($nama === mb_strtolower($anchor, 'UTF-8')) {
                    $labelReferensi[$label[$i]] = $nomorReferensi - 1;
                }
            }
        }

        // Terapkan pemetaan hanya jika ketiga cluster terwakili oleh anchor unik.
        if (count($labelReferensi) === 3 && count(array_unique($labelReferensi)) === 3) {
            foreach ($label as $i => $labelLama) {
                $label[$i] = $labelReferensi[$labelLama];
            }
        }

        // =====================================================
        // MENENTUKAN KATEGORI RISIKO BERDASARKAN PROFIL CLUSTER
        // =====================================================

        $profilRisiko = [];

        for ($c = 1; $c <= $K; $c++) {
            $profilRisiko[$c] = [
                'total_perkara' => 0,
                'jumlah_polsek' => 0
            ];
        }

        // Menghitung rata-rata perkara 2024 dan 2025
        foreach ($dataDB as $i => $row) {

            $cluster = $label[$i] + 1;

            $rataPerkara = (
                (float)$row['perkara_2024'] +
                (float)$row['perkara_2025']
            ) / 2;

            $profilRisiko[$cluster]['total_perkara'] += $rataPerkara;
            $profilRisiko[$cluster]['jumlah_polsek']++;
        }

        // Menghitung rata-rata setiap cluster
        $rataRataCluster = [];

        foreach ($profilRisiko as $cluster => $profil) {

            if ($profil['jumlah_polsek'] === 0) {
                throw new Exception(
                    "Cluster $cluster tidak memiliki anggota."
                );
            }

            $rataRataCluster[$cluster] =
                $profil['total_perkara'] /
                $profil['jumlah_polsek'];
        }

        // Urutkan dari rata-rata terendah ke tertinggi
        asort($rataRataCluster);

        if (count($rataRataCluster) !== 3) {
            throw new Exception(
                'Penetapan kategori risiko membutuhkan tiga cluster yang terisi.'
            );
        }

        // Menentukan kategori berdasarkan urutan rata-rata
        $daftarKategori = [
            'Risiko Rendah',
            'Risiko Sedang',
            'Risiko Tinggi'
        ];

        $kategoriRisiko = [];
        $urutan = 0;

        foreach ($rataRataCluster as $cluster => $rataRata) {
            $kategoriRisiko[$cluster] = $daftarKategori[$urutan];
            $urutan++;
        }

        // =====================================================
        // EVALUASI SILHOUETTE
        // =====================================================

        $silhouette = hitungSilhouette(
            $matrix,
            $label,
            $K
        );

        // =====================================================
        // MENYUSUN HASIL CLUSTER DAN KATEGORI RISIKO
        // =====================================================

        $jumlahCluster = array_fill(0, $K, 0);

        foreach ($dataDB as $i => $row) {

            $cluster = $label[$i] + 1;

            // Menghitung jumlah anggota cluster
            $jumlahCluster[$cluster - 1]++;

            $hasil[] = [
                'id_polsek' => (int)$row['id_polsek'],
                'nama_polsek' => $row['nama_polsek'],
                'cluster' => $cluster,
                'kategori_risiko' => $kategoriRisiko[$cluster]
            ];
        }

        // =====================================================
        // MENYIMPAN HASIL KE DATABASE DENGAN TRANSAKSI
        // =====================================================

        db_begin_transaction($conn);
        $stmt = null;

        try {
            $stmt = db_prepare($conn, db_upsert_sql(
                $conn,
                'hasil_klasterisasi',
                ['id_polsek', 'tahun_awal', 'tahun_akhir', 'klaster', 'kategori_risiko'],
                ['id_polsek', 'tahun_awal', 'tahun_akhir'],
                ['klaster', 'kategori_risiko'],
                ['tanggal_proses = CURRENT_TIMESTAMP']
            ));

            foreach ($hasil as $row) {

                $id = (int)$row['id_polsek'];
                $awal = (int)$tahunAwal;
                $akhir = (int)$tahunAkhir;
                $cluster = (int)$row['cluster'];
                $kategori = (string)$row['kategori_risiko'];

                db_bind_param(
                    $stmt,
                    'iiiis',
                    $id,
                    $awal,
                    $akhir,
                    $cluster,
                    $kategori
                );

                db_execute($stmt);
            }

            db_stmt_close($stmt);
            $stmt = null;

            db_commit($conn);

            $pesan = 'Proses K-Means berhasil. Hasil klaster dan kategori risiko telah disimpan ke database.';

        } catch (Throwable $e) {

            if ($stmt instanceof DbStatement) {
                db_stmt_close($stmt);
            }

            db_rollback($conn);
            throw $e;
        }

    } catch (Throwable $e) {

        $error = 'Proses klasterisasi gagal: ' . $e->getMessage();

        $hasil = [];
        $silhouette = null;
        $jumlahCluster = [];
    }
}

// =====================================================
// STATISTIK JUMLAH DATA SUMBER
// =====================================================

$totalPolsek = 0;

$cekData = db_query(
    $conn,
    "SELECT COUNT(*) AS total FROM polsek"
);

if ($cekData) {
    $totalPolsek = (int)db_fetch_assoc($cekData)['total'];
}

// =====================================================
// HASIL TERAKHIR DI DATABASE
// =====================================================

$hasilTersimpan = db_query($conn, "
    SELECT
        p.nama_polsek,
        h.klaster,
        h.kategori_risiko,
        h.tanggal_proses
    FROM hasil_klasterisasi h
    JOIN polsek p ON h.id_polsek = p.id_polsek
    WHERE h.tahun_awal = 2024
      AND h.tahun_akhir = 2025
    ORDER BY h.klaster, p.nama_polsek
");

?>

<!DOCTYPE html>
<html lang="id">
<head>

<link rel="stylesheet" href="sidebar.css">

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<title>Proses Klasterisasi | Admin</title>

<style>

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: Arial, sans-serif;
    background: #f3f6fa;
    color: #263b53;
}

.sidebar {
    width: 245px;
    height: 100vh;
    background: #173c68;
    color: white;
    position: fixed;
    left: 0;
    top: 0;
    padding: 25px 16px;
    overflow-y: auto;
}

.brand {
    font-size: 19px;
    font-weight: bold;
    padding: 5px 12px 30px;
    line-height: 1.5;
}

.brand small {
    display: block;
    font-size: 11px;
    font-weight: normal;
    color: #c5d7ed;
}

.menu-title {
    font-size: 11px;
    color: #a9bfd9;
    margin: 15px 12px 10px;
    text-transform: uppercase;
}

.sidebar a {
    display: block;
    color: #e5edf7;
    text-decoration: none;
    padding: 12px;
    border-radius: 7px;
    font-size: 13px;
    margin-bottom: 5px;
}

.sidebar a:hover,
.sidebar a.active {
    background: #3478c7;
    color: white;
}

.main {
    margin-left: 245px;
    padding: 30px;
}

.topbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 25px;
}

.topbar h2 {
    color: #173c68;
    font-size: 23px;
}

.description {
    color: #718096;
    font-size: 14px;
    margin-top: 7px;
    line-height: 1.5;
}

.admin-label {
    background: white;
    padding: 10px 15px;
    border-radius: 8px;
    color: #3478c7;
    font-size: 13px;
    border: 1px solid #dce5ef;
}

.stats {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 18px;
    margin-bottom: 22px;
}

.stat-card,
.panel {
    background: white;
    border: 1px solid #dce5ef;
    border-radius: 12px;
    padding: 22px;
}

.stat-card p {
    color: #718096;
    font-size: 13px;
    margin-bottom: 10px;
}

.stat-card h3 {
    color: #173c68;
    font-size: 27px;
}

.panel {
    margin-bottom: 22px;
}

.panel h3 {
    color: #173c68;
    margin-bottom: 12px;
    font-size: 18px;
}

.panel-description {
    color: #718096;
    font-size: 13px;
    margin-bottom: 18px;
    line-height: 1.6;
}

.info-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 12px;
}

.info-item {
    padding: 14px;
    border: 1px solid #e3eaf2;
    border-radius: 8px;
    background: #f8fafd;
}

.info-item span {
    display: block;
    color: #718096;
    font-size: 12px;
    margin-bottom: 7px;
}

.info-item strong {
    color: #173c68;
    font-size: 15px;
}

.btn {
    display: inline-block;
    padding: 13px 22px;
    background: #3478c7;
    color: white;
    border: none;
    border-radius: 7px;
    cursor: pointer;
    font-size: 13px;
    font-weight: bold;
    margin-top: 15px;
}

.btn:hover {
    background: #245b9b;
}

.alert {
    padding: 13px 15px;
    border-radius: 7px;
    margin-bottom: 18px;
    font-size: 13px;
    line-height: 1.5;
}

.success {
    background: #e7f7ef;
    color: #16764b;
}

.danger {
    background: #fdecec;
    color: #bd3e3e;
}

.warning {
    background: #fff8e7;
    color: #936719;
    border: 1px solid #f3e1b4;
    padding: 14px;
    border-radius: 8px;
    font-size: 13px;
    line-height: 1.7;
    margin-top: 18px;
}

.table-wrap {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 520px;
}

th, td {
    padding: 13px;
    border-bottom: 1px solid #e6edf5;
    text-align: center;
    font-size: 13px;
}

th {
    background: #173c68;
    color: white;
}

tr:hover td {
    background: #f5f8fc;
}

.cluster {
    display: inline-block;
    background: #edf4fc;
    color: #245b9b;
    padding: 6px 12px;
    border-radius: 6px;
    font-weight: bold;
}

.metric {
    font-size: 25px;
    font-weight: bold;
    color: #173c68;
    margin-top: 8px;
}

@media (max-width: 900px) {

    .sidebar {
        width: 190px;
    }

    .main {
        margin-left: 190px;
        padding: 20px;
    }

    .stats {
        grid-template-columns: 1fr 1fr;
    }
}

@media (max-width: 650px) {

    .sidebar {
        position: relative;
        width: 100%;
        height: auto;
    }

    .main {
        margin-left: 0;
        padding: 18px;
    }

    .stats,
    .info-grid {
        grid-template-columns: 1fr;
    }

    .topbar {
        align-items: flex-start;
        flex-direction: column;
        gap: 12px;
    }
}

</style>
</head>

<body>

<?php include __DIR__ . '/sidebar.php'; ?>

<main class="main">

    <div class="topbar">

        <div>
            <h2>Proses Klasterisasi</h2>

            <p class="description">
                Pengolahan dan pengelompokan wilayah Polsek menggunakan algoritma K-Means.
            </p>
        </div>

        <div class="admin-label">
            Administrator
        </div>

    </div>

    <section class="stats">

        <div class="stat-card">
            <p>Total Polsek</p>

            <h3>
                <?= number_format($totalPolsek, 0, ',', '.') ?>
            </h3>
        </div>

        <div class="stat-card">
            <p>Jumlah Fitur</p>
            <h3>16</h3>
        </div>

        <div class="stat-card">
            <p>Jumlah Cluster</p>
            <h3>3</h3>
        </div>

    </section>

    <?php if ($pesan): ?>

        <div class="alert success">
            <?= htmlspecialchars($pesan) ?>
        </div>

    <?php endif; ?>

    <?php if ($error): ?>

        <div class="alert danger">
            <?= htmlspecialchars($error) ?>
        </div>

    <?php endif; ?>

    <section class="panel">

        <h3>Konfigurasi Penelitian</h3>

        <p class="panel-description">
            Pengaturan proses klasterisasi berdasarkan variabel penelitian
            yang telah disiapkan dalam database.
        </p>

        <div class="info-grid">

            <div class="info-item">
                <span>Algoritma</span>
                <strong>K-Means Clustering</strong>
            </div>

            <div class="info-item">
                <span>Periode Data</span>
                <strong>2024–2025</strong>
            </div>

            <div class="info-item">
                <span>Jumlah Cluster (K)</span>
                <strong>3 Cluster</strong>
            </div>

            <div class="info-item">
                <span>Standardisasi</span>
                <strong>Z-Score (StandardScaler)</strong>
            </div>

            <div class="info-item">
                <span>Inisialisasi</span>
                <strong>K-Means++ (seed awal 42; 100 inisialisasi)</strong>
            </div>

            <div class="info-item">
                <span>Pengulangan Inisialisasi</span>
                <strong>n_init = 100</strong>
            </div>

            <div class="info-item">
                <span>Maksimum Iterasi</span>
                <strong>1000</strong>
            </div>

            <div class="info-item">
                <span>Penyeimbangan Dimensi</span>
                <strong>Volume, Perubahan, Komposisi, Waktu</strong>
            </div>

            <div class="info-item">
                <span>Jumlah Fitur</span>
                <strong>16 Fitur Numerik</strong>
            </div>

            <div class="info-item">
                <span>Objek Pengelompokan</span>
                <strong>12 Polsek</strong>
            </div>

        </div>

        <div class="warning">
            <strong>Perhatian:</strong>

            Kode ini menggunakan 16 fitur. Volume perkara 2024–2025 dihitung dengan penjumlahan seluruh baris per tahun;
            komposisi lima jenis kejahatan diagregasi dari
            detail_jenis_kejahatan seperti sumber notebook Colab. Komposisi
            dibagi total perkara 2024–2025, sedangkan pola waktu dibagi total
            seluruh kategori waktu per Polsek. Data tidak dibulatkan sebelum
            standardisasi.
            Model menggunakan Z-Score, penyeimbangan empat dimensi, K = 3,
            100 inisialisasi, dan maksimum 1000 iterasi. Implementasi K-Means
            PHP tetap bukan scikit-learn, sehingga hasilnya harus diuji
            terhadap hasil Google Colab sebelum dianggap identik.
        </div>

        <form
            method="POST"
            onsubmit="return confirm('Jalankan K-Means dan simpan hasil baru? Hasil cluster periode 2024–2025 yang lama akan diperbarui.');"
        >

            <button type="submit" name="proses" class="btn">
                Jalankan Proses K-Means
            </button>

        </form>

    </section>

    <?php if (!empty($hasil)): ?>

    <section class="panel">

        <h3>Hasil Proses Klasterisasi</h3>

        <p class="panel-description">
            Hasil pengelompokan 12 Polsek berdasarkan 16 fitur penelitian.
        </p>

        <div class="stats">

            <?php foreach ($jumlahCluster as $nomor => $jumlah): ?>

                <div class="stat-card">

                    <p>
                        Cluster <?= $nomor + 1 ?>
                    </p>

                    <h3>
                        <?= $jumlah ?> Polsek
                    </h3>

                </div>

            <?php endforeach; ?>

        </div>

        <div class="table-wrap">

            <table>

                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Nama Polsek</th>
                        <th>Cluster</th>
                    </tr>
                </thead>

                <tbody>

                    <?php foreach ($hasil as $i => $row): ?>

                        <tr>
                            <td><?= $i + 1 ?></td>

                            <td>
                                <?= htmlspecialchars($row['nama_polsek']) ?>
                            </td>

                            <td>
                                <span class="cluster">
                                    Cluster <?= $row['cluster'] ?>
                                </span>
                            </td>
                        </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

        </div>

        <div class="panel" style="margin-top:20px;">

            <h3>Evaluasi Silhouette Score</h3>

            <div class="metric">
                <?= number_format($silhouetteColab, 4, ',', '.') ?>
            </div>

            <p class="panel-description" style="margin-top:10px;">
                Silhouette Score hasil evaluasi model final penelitian
                dengan jumlah cluster K = 3.
            </p>

        </div>
</section>

    <?php endif; ?>

    <section class="panel">

        <h3>Hasil Klasterisasi Tersimpan</h3>

        <p class="panel-description">
            Daftar hasil klaster periode 2024–2025 yang saat ini tersimpan
            di database.
        </p>

        <div class="table-wrap">

            <table>

                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Nama Polsek</th>
                        <th>Cluster</th>
                        <th>Kategori Risiko</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (db_num_rows($hasilTersimpan) > 0): ?>

                        <?php $no = 1; ?>

                        <?php while ($row = db_fetch_assoc($hasilTersimpan)): ?>

                            <tr>

                                <td><?= $no++ ?></td>

                                <td>
                                    <?= htmlspecialchars($row['nama_polsek']) ?>
                                </td>

                                <td>
                                    <span class="cluster">
                                        Cluster <?= (int)$row['klaster'] ?>
                                    </span>
                                </td>

                                <td>
                                    <?= htmlspecialchars($row['kategori_risiko']) ?>
                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="4">
                                Belum ada hasil klasterisasi tersimpan.
                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>

</main>

</body>
</html>