<?php
include 'koneksi.php';

// BAGIAN 1: Mengambil Data Wisata Utama dan Lokasi Wisatawan

// Ambil ID wisata yang sedang dilihat
$id_wisata = $_GET['id'] ?? 0;
if (!filter_var($id_wisata, FILTER_VALIDATE_INT)) {
    die("ID wisata tidak valid.");
}

// Ambil data wisata yang sedang dilihat (Wisata A)
$stmt = $koneksi->prepare("SELECT * FROM wisata WHERE id_wisata = ?");
$stmt->bind_param("i", $id_wisata);
$stmt->execute();
$result = $stmt->get_result();
$wisata_utama = $result->fetch_assoc();
$stmt->close();

if (!$wisata_utama) {
    die("Wisata tidak ditemukan.");
}

$deskripsi_wisata_a = $wisata_utama['deskripsi_wisata'];
$nama_wisata_a = $wisata_utama['nama_wisata'];
$lat_utama = $wisata_utama['latitude'];
$lon_utama = $wisata_utama['longitude'];

// Lokasi Wisatawan (DISET LANGSUNG DI KODE)
// Koordinat GPS wisatawan yang tentukan
$lat_wisatawan = 4.69451; // Latitude
$lon_wisatawan = 96.76017; // Longitude 
// --- END Lokasi Wisatawan ---

// Pastikan latitude dan longitude adalah float
$lat_wisatawan = (float)$lat_wisatawan;
$lon_wisatawan = (float)$lon_wisatawan;

// BAGIAN 2: Menghitung Cosine Similarity untuk Semua Wisata Lain

$semua_wisata_lain = array();
$stmt_lain = $koneksi->prepare("SELECT * FROM wisata WHERE id_wisata != ?");
$stmt_lain->bind_param("i", $id_wisata);
$stmt_lain->execute();
$result_lain = $stmt_lain->get_result();

while($tiap_wisata = $result_lain->fetch_assoc())
{
    $deskripsi_wisata_b = $tiap_wisata['deskripsi_wisata'];
    $nama_wisata_b = $tiap_wisata['nama_wisata'];

    // Hitung Cosine Similarity
    $similarity_deskripsi = cosine_similarity($deskripsi_wisata_a, $deskripsi_wisata_b);
    $similarity_nama = cosine_similarity($nama_wisata_a, $nama_wisata_b);

    // Gabungkan similarity konten dan nama 
    $tiap_wisata['score_content_similarity'] = $similarity_deskripsi + $similarity_nama;

    $semua_wisata_lain[] = $tiap_wisata;
}
$stmt_lain->close();

// BAGIAN 3: Urutkan Berdasarkan Cosine Similarity dan Ambil Top 30

// Urutkan dari score_content_similarity tertinggi
usort($semua_wisata_lain, function($a, $b){
    return $b['score_content_similarity'] <=> $a['score_content_similarity'];
});

// Ambil 30 wisata dengan score_content_similarity tertinggi
$top_30_wisata = array_slice($semua_wisata_lain, 0, 30);

// BAGIAN 4: Hitung Jarak dan Gabungkan Skor Akhir untuk Top 30

$wisatalainpotong = array();
$max_relevant_distance = 200; // Jarak maksimum yang relevan untuk memberikan skor positif (dalam km)
$bobot_content = 0.8; // Bobot untuk kesamaan konten 80%
$bobot_distance = 0.2; // Bobot untuk kedekatan jarak 20%

foreach ($top_30_wisata as $tiap) {
    $lat_destinasi = $tiap['latitude'];
    $lon_destinasi = $tiap['longitude'];

    // Hitung jarak dari lokasi wisatawan ke destinasi ini
    $jarak_ke_wisatawan = haversine_distance($lat_wisatawan, $lon_wisatawan, $lat_destinasi, $lon_destinasi);

    // Normalisasi skor jarak: semakin dekat, semakin tinggi nilainya
    $score_jarak = 0;
    if ($jarak_ke_wisatawan <= $max_relevant_distance) {
        // Skor 1 jika jarak 0, skor 0 jika jarak max_relevant_distance
        $score_jarak = 1 - ($jarak_ke_wisatawan / $max_relevant_distance); 
    }

    // Gabungkan skor Cosine Similarity (konten) dan skor jarak
    $final_score = ($tiap['score_content_similarity'] * $bobot_content) + ($score_jarak * $bobot_distance);

    $tiap['jarak_ke_wisatawan_km'] = round($jarak_ke_wisatawan, 2);
    $tiap['final_recom_score'] = round($final_score, 2);
    $wisatalainpotong[] = $tiap;
}

// BAGIAN 5: Urutkan Ulang Top 30 Berdasarkan Skor Akhir dan Potong Top 4

usort($wisatalainpotong, function($a, $b){
    // Urutkan berdasarkan final_recom_score tertinggi
    return $b['final_recom_score'] <=> $a['final_recom_score'];
});

// Potong menjadi 4 rekomendasi teratas
$wisatalainpotong = array_slice($wisatalainpotong, 0, 4);


// BAGIAN KHUSUS UNTUK MEREKOMENDASI DESTINASI TEMPAT WISATA YANG DIUTAMAKAN KEDEKATAN JARAK 
$wisatalainpotong_jarak = array();
$bobot_content_jarak = 0.4; // Bobot untuk kesamaan konten 40%
$bobot_distance_jarak = 0.6; // Bobot untuk kedekatan jarak 60%

foreach ($top_30_wisata as $tiap) {
    $lat_destinasi = $tiap['latitude'];
    $lon_destinasi = $tiap['longitude'];

    // Hitung jarak dari lokasi wisatawan ke destinasi ini
    $jarak_ke_wisatawan = haversine_distance($lat_wisatawan, $lon_wisatawan, $lat_destinasi, $lon_destinasi);

    // Normalisasi skor jarak: semakin dekat, semakin tinggi nilainya
    $score_jarak = 0;
    if ($jarak_ke_wisatawan <= $max_relevant_distance) {
        // Skor 1 jika jarak 0, skor 0 jika jarak max_relevant_distance
        $score_jarak = 1 - ($jarak_ke_wisatawan / $max_relevant_distance); 
    }

    // Gabungkan skor Cosine Similarity (konten) dan skor jarak
    $final_score = ($tiap['score_content_similarity'] * $bobot_content_jarak) + ($score_jarak * $bobot_distance_jarak);

    $tiap['jarak_ke_wisatawan_km'] = round($jarak_ke_wisatawan, 2);
    $tiap['final_recom_score'] = round($final_score, 2);
    $wisatalainpotong_jarak[] = $tiap;
}

// BAGIAN 5: Urutkan Ulang Top 30 Berdasarkan Skor Akhir dan Potong Top 4

usort($wisatalainpotong_jarak, function($a, $b){
    // Urutkan berdasarkan final_recom_score tertinggi
    return $b['final_recom_score'] <=> $a['final_recom_score'];
});

// Potong menjadi 4 rekomendasi teratas
$wisatalainpotong_jarak = array_slice($wisatalainpotong_jarak, 0, 4);

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Wisata: <?php echo htmlspecialchars($wisata_utama['nama_wisata']); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        body {
            background-color: #f8f9fa; /* Warna background abu-abu muda */
        }
        .container {
            padding-top: 1rem;
            padding-bottom: 1rem;
        }
        .card-detail {
            border: none;
            border-radius: 0.75rem;
            box-shadow: 0 0.5rem 1.5rem rgba(0,0,0,.1); /* Bayangan lebih halus */
            padding: 2.5rem; /* Padding lebih besar di dalam kartu */
        }
        .card-img-detail {
            height: 350px; /* Tinggi gambar yang lebih besar */
            object-fit: cover;
            width: 100%;
            border-radius: 0.5rem; /* Sudut membulat untuk gambar detail */
        }
        .card-body-detail {
            padding: 0 1.5rem; /* Sesuaikan padding body detail */
        }
        .card-title-detail {
            font-size: 2rem; /* Ukuran judul lebih besar */
            font-weight: 700;
            color: #343a40;
            margin-bottom: 1rem;
        }
        .card-text-description {
            font-size: 1.1rem;
            line-height: 1.8;
            color: #495057;
            text-align: justify; /* Teks deskripsi rata kanan-kiri */
        }
        .section-title {
            font-size: 1.8rem; /* Ukuran judul sub-section */
            font-weight: 600;
            color: #343a40;
            margin-top: 3rem;
            margin-bottom: 2rem;
        }
        .card-info-coords {
            background-color: #ffffff;
            border: 1px solid #e0e0e0;
            padding: 0.75rem 1rem; /* Padding atas/bawah 0.75rem, kiri/kanan 1rem */
            border-radius: 0.75rem;
            box-shadow: 0 0.15rem 0.5rem rgba(0,0,0,.04); /* Bayangan lebih halus */
            display: flex;
            align-items: center;
            margin-bottom: 0.75rem; /* Jarak antar card info dikurangi */
        }
        .card-info-coords .icon-container {
            font-size: 1.5rem; /* Ukuran ikon dikurangi */
            color: #198754;
            margin-right: 0.75rem; /* Margin kanan ikon dikurangi */
            flex-shrink: 0;
            padding-right: 0.75rem; /* Padding kanan untuk border dikurangi */
            border-right: 1px solid #e0e0e0;
        }
        .card-info-coords .info-container {
            flex-grow: 1;
            text-align: left;
        }
        .card-info-coords .info-container h6 {
            font-size: 0.95rem; /* Ukuran judul h6 dikurangi */
            font-weight: 700;
            margin-bottom: 0.3rem; /* Margin bawah h6 dikurangi */
            color: #343a40;
        }
        .card-info-coords .info-container p {
            font-size: 0.8rem; /* Ukuran font paragraf dikurangi */
            margin-bottom: 0.1rem; /* Margin bawah antar paragraf koordinat sangat kecil */
            color: #495057;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .card-info-coords .info-container p strong {
            color: #198754;
            font-weight: 600;
        }

        /* Styling untuk card rekomendasi (sama seperti di index.php) */
        .card-rekomendasi {
            border: none;
            border-radius: 0.75rem;
            transition: transform 0.2s ease-in-out, box-shadow 0.2s ease-in-out;
            overflow: hidden;
            height: 100%;
            display: flex;
            flex-direction: column;
        }
        .card-rekomendasi:hover {
            transform: translateY(-5px);
            box-shadow: 0 0.8rem 2rem rgba(0,0,0,.15)!important;
        }
        .card-img-rekomendasi {
            height: 180px;
            object-fit: cover;
            width: 100%;
        }
        .card-body-rekomendasi {
            padding: 1rem;
            flex-grow: 1;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        .card-title-rekomendasi a {
            font-weight: 600;
            color: #198754 !important;
            text-decoration: none;
            font-size: 1.1rem;
            transition: color 0.2s ease;
        }
        .card-title-rekomendasi a:hover {
            color: #146c43 !important;
        }
        .card-text-rekomendasi {
            color: #6c757d;
            font-size: 0.85rem;
            line-height: 1.4;
            min-height: 3.5em;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .rekomendasi-info {
            font-size: 0.9rem;
            color: #343a40;
            margin-top: 0.5rem;
            font-weight: 500;
        }
        .rekomendasi-info span {
            font-weight: 700;
            color: #198754;
        }
        .btn-outline-success {
            border-color: #198754;
            color: #198754;
            transition: all 0.2s ease;
        }
        .btn-outline-success:hover {
            background-color: #198754;
            color: #fff;
        }
        .footer-custom {
            background-color: #343a40; /* Darker footer */
            color: #fff;
            padding: 2rem 0;
            margin-top: 3rem;
        }
        .footer-custom a {
            color: #198754;
            text-decoration: none;
        }
        .footer-custom a:hover {
            color: #28a745;
        }
    </style>
</head>
<body class="bg-light">
    <?php include 'navbar.php'; ?>
    <section class="py-5">
        <div class="container">
            <div class="card card-detail">
                <h4 class="mb-4 text-center">Detail Tempat Wisata</h4>
                <div class="row g-4">
                    <div class="col-md-5">
                        <div id="carouselgb" class="carousel slide" data-bs-ride="carousel">
                            <div class="carousel-inner">
                                <div class="carousel-item active">
                                    <img src="<?php echo !empty($wisata_utama['foto_destinasi']) && file_exists('assets/' . $wisata_utama['foto_destinasi'])
                                        ? 'assets/' . $wisata_utama['foto_destinasi']
                                        : 'https://placehold.co/700x500/ececec/6c757d?text=No+Image';
                                    ?>" class="d-block card-img-detail" alt="<?php echo htmlspecialchars($wisata_utama['nama_wisata']); ?>" />
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-7">
                        <div class="card-body-detail">
                            <h5 class="card-title-detail"><?php echo htmlspecialchars($wisata_utama['nama_wisata']); ?></h5>
                            <p class="card-text card-text-description"><?php echo htmlspecialchars($wisata_utama['deskripsi_wisata']); ?></p>

                            <div class="card-info-coords mt-4">
                                <div class="icon-container">
                                    <i class="bi bi-geo-alt-fill"></i>
                                </div>
                                <div class="info-container">
                                    <h6>Koordinat Destinasi Wisata</h6>
                                    <p>Latitude: <strong><?php echo $wisata_utama['latitude']; ?></strong></p>
                                    <p>Longitude: <strong><?php echo $wisata_utama['longitude']; ?></strong></p>
                                </div>
                            </div>

                            <div class="card-info-coords">
                                <div class="icon-container">
                                    <i class="bi bi-person-fill"></i>
                                </div>
                                <div class="info-container">
                                    <h6>Lokasi Anda Saat Ini</h6>
                                    <p>Latitude: <strong><?php echo $lat_wisatawan; ?></strong></p>
                                    <p>Longitude: <strong><?php echo $lon_wisatawan; ?></strong></p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <hr class="my-3 border border-secondary border-2 opacity-25">

                <!-- Rekomendasi destinasi tempat wisata jarak -->
                 <div class="mt-4">
    <ul class="nav nav-tabs justify-content-center" id="myTab" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link active" id="unggulan-tab" data-bs-toggle="tab" data-bs-target="#unggulan" type="button" role="tab" aria-controls="unggulan" aria-selected="true">Rekomendasi Tempat Wisata Lain By Kemiripan</button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="terdekat-tab" data-bs-toggle="tab" data-bs-target="#terdekat" type="button" role="tab" aria-controls="terdekat" aria-selected="false">Rekomendasi Tempat Wisata Lain Terdekat</button>
        </li>
    </ul>

    <div class="tab-content" id="myTabContent">
        <div class="tab-pane fade show active" id="unggulan" role="tabpanel" aria-labelledby="unggulan-tab">
            <h4 class="section-title text-center my-4">Rekomendasi Destinasi Tempat Wisata Lain By Kemiripan</h4>
            <?php if (empty($wisatalainpotong)): ?>
                <div class="alert alert-info text-center" role="alert">
                    Tidak ada rekomendasi destinasi unggulan untuk saat ini.
                </div>
            <?php else: ?>
                <div class="row row-cols-1 row-cols-sm-2 row-cols-md-4 g-4">
                    <?php foreach ($wisatalainpotong as $key => $tiap): ?>
                        <div class="col">
                            <div class="card card-rekomendasi shadow-sm">
                                <img src="<?php echo !empty($tiap['foto_destinasi']) && file_exists('assets/' . $tiap['foto_destinasi'])
                                    ? 'assets/' . $tiap['foto_destinasi']
                                    : 'https://placehold.co/600x400/ececec/6c757d?text=No+Image';
                                ?>" class="card-img-top-rekomendasi" alt="<?php echo htmlspecialchars($tiap['nama_wisata']); ?>"/>
                                <div class="card-body card-body-rekomendasi">
                                    <h5 class="card-title-rekomendasi mb-2"><a href="detail.php?id=<?php echo $tiap['id_wisata'] ?>" class="text-decoration-none"><?php echo htmlspecialchars($tiap['nama_wisata']); ?></a></h5>
                                    <p class="card-text card-text-rekomendasi"><?php echo htmlspecialchars(substr($tiap['deskripsi_wisata'], 0,200)); ?><?php echo (strlen($tiap['deskripsi_wisata']) > 200) ? '...' : ''; ?></p>
                                    <div class="rekomendasi-info mt-auto">
                                        <p class="mb-1">Overall Score: <span><?php echo $tiap['final_recom_score'] ?></span></p>
                                        <p class="mb-0">Jarak dari Anda: <span><?php echo $tiap['jarak_ke_wisatawan_km'] ?> km</span></p>
                                    </div>
                                    <div class="d-flex justify-content-end align-items-center mt-3">
                                        <a href="detail.php?id=<?php echo $tiap['id_wisata'] ?>" class="btn btn-outline-success btn-sm">Selengkapnya</a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="tab-pane fade" id="terdekat" role="tabpanel" aria-labelledby="terdekat-tab">
            <h4 class="section-title text-center my-4">Rekomendasi Tempat Wisata Lain Terdekat dari Lokasi Anda</h4>
            <?php if (empty($wisatalainpotong_jarak)): ?>
                <div class="alert alert-info text-center" role="alert">
                    Tidak ada rekomendasi destinasi terdekat untuk saat ini.
                </div>
            <?php else: ?>
                <div class="row row-cols-1 row-cols-sm-2 row-cols-md-4 g-4">
                    <?php foreach ($wisatalainpotong_jarak as $key => $tiap): ?>
                        <div class="col">
                            <div class="card card-rekomendasi shadow-sm">
                                <img src="<?php echo !empty($tiap['foto_destinasi']) && file_exists('assets/' . $tiap['foto_destinasi'])
                                    ? 'assets/' . $tiap['foto_destinasi']
                                    : 'https://placehold.co/600x400/ececec/6c757d?text=No+Image';
                                ?>" class="card-img-top-rekomendasi" alt="<?php echo htmlspecialchars($tiap['nama_wisata']); ?>"/>
                                <div class="card-body card-body-rekomendasi">
                                    <h5 class="card-title-rekomendasi mb-2"><a href="detail.php?id=<?php echo $tiap['id_wisata'] ?>" class="text-decoration-none"><?php echo htmlspecialchars($tiap['nama_wisata']); ?></a></h5>
                                    <p class="card-text card-text-rekomendasi"><?php echo htmlspecialchars(substr($tiap['deskripsi_wisata'], 0,200)); ?><?php echo (strlen($tiap['deskripsi_wisata']) > 200) ? '...' : ''; ?></p>
                                    <div class="rekomendasi-info mt-auto">
                                        <p class="mb-1">Overall Score: <span><?php echo $tiap['final_recom_score'] ?></span></p>
                                        <p class="mb-0">Jarak dari Anda: <span><?php echo $tiap['jarak_ke_wisatawan_km'] ?> km</span></p>
                                    </div>
                                    <div class="d-flex justify-content-end align-items-center mt-3">
                                        <a href="detail.php?id=<?php echo $tiap['id_wisata'] ?>" class="btn btn-outline-success btn-sm">Selengkapnya</a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
            </div>
        </div>
    </section>
    <footer class="footer-custom">
        <div class="container">
            <p class="float-end mb-0"><a href="#" class="text-white">Back to top</a></p>
            <p class="mb-0">&copy; <?php echo date("Y"); ?> Sistem Rekomendasi Wisata. &middot; <a href="#">Privacy</a> &middot; <a href="#">Terms</a></p>
        </div>
    </footer>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"
    integrity="sha384-geWF76RCwLtnZ8qwWowPQNguL3RmwHVBC9FhGdlKrxdiJJigb/j/68SIy3Te4Bkz"
    crossorigin="anonymous"></script>
</body>
</html>