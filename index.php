<?php
include 'koneksi.php';

$wisata = array();
$ambil = $koneksi->query("SELECT * FROM wisata");
while($tiap = $ambil->fetch_assoc())
{
    $wisata[] = $tiap;
}

// --- Lokasi Wisatawan (DISET LANGSUNG DI KODE) ---
// Koordinat GPS wisatawan yang Anda tentukan
$lat_wisatawan = 4.69451; // Latitude Depok, Yogyakarta
$lon_wisatawan = 96.76017; // Longitude Depok, Yogyakarta
// --- END Lokasi Wisatawan ---

?>

<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sistem Rekomendasi Wisata Aceh</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        /* Custom CSS untuk mempercantik tampilan */
        body {
            background-color: #f8f9fa; /* Warna background abu-abu muda */
        }

        .container {
            padding-top: 1rem;
            padding-bottom: 1rem;
        }
        .album {
            padding-top: 3rem;
            padding-bottom: 3rem;
        }
        .card {
            border: none; /* Hilangkan border default Bootstrap */
            border-radius: 0.75rem; /* Sudut membulat */
            transition: transform 0.2s ease-in-out, box-shadow 0.2s ease-in-out; /* Efek transisi halus */
            overflow: hidden; /* Pastikan gambar tidak keluar dari sudut membulat */
        }
        .card:hover {
            transform: translateY(-5px); /* Sedikit naik saat di-hover */
            box-shadow: 0 1rem 3rem rgba(0,0,0,.175)!important; /* Bayangan lebih kuat saat di-hover */
        }
        .card-img-top-custom {
            height: 200px; /* Tinggi gambar yang konsisten */
            object-fit: cover; /* Pastikan gambar memenuhi area tanpa terdistorsi */
            width: 100%;
        }
        .card-body {
            padding: 1.5rem;
        }
        .card-title a {
            font-weight: 600; /* Tebalkan judul */
            color: #198754 !important; /* Warna hijau success */
            text-decoration: none; /* Hilangkan garis bawah default */
            transition: color 0.2s ease;
        }
        .card-title a:hover {
            color: #146c43 !important; /* Hijau lebih gelap saat di-hover */
        }
        .card-text {
            color: #6c757d; /* Warna teks deskripsi abu-abu */
            font-size: 0.9rem;
            line-height: 1.5;
            min-height: 4.5em; /* Memberi tinggi minimum untuk deskripsi */
            overflow: hidden;
            text-overflow: ellipsis;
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
        .section-title {
            font-size: 2.2rem;
            font-weight: 700;
            color: #343a40;
            margin-bottom: 2.5rem; /* Sesuaikan margin bawah */
            text-align: center;
        }
        .visitor-location-card {
            background-color: #ffffff; /* Mengubah menjadi putih */
            border: 1px solid #e0e0e0; /* Border abu-abu lebih netral */
            padding: 1rem 1.5rem; /* Padding atas/bawah 1rem, kiri/kanan 1.5rem */
            margin-bottom: 3rem;
            border-radius: 0.75rem;
            box-shadow: 0 0.25rem 0.75rem rgba(0,0,0,.05); /* Mengurangi bayangan */
            display: flex;
            align-items: center;
        }
        .visitor-location-card .icon-container {
            font-size: 2rem; /* Ukuran ikon dikurangi lagi */
            color: #198754; /* Warna ikon tetap hijau */
            margin-right: 1rem; /* Jarak antara ikon dan teks dikurangi */
            flex-shrink: 0;
            padding-right: 1rem; /* Padding kanan untuk memisahkan ikon dan teks dikurangi */
            border-right: 1px solid #e0e0e0; /* Garis pemisah vertikal */
        }
        .visitor-location-card .info-container {
            flex-grow: 1;
            text-align: left;
        }
        .visitor-location-card .info-container h5 {
            font-size: 1rem; /* Ukuran judul h5 dikurangi */
            font-weight: 700;
            margin-bottom: 0.3rem; /* Kurangi margin bawah */
            color: #343a40;
        }
        .visitor-location-card .info-container p {
            font-size: 0.9rem; /* Ukuran font paragraf dikurangi */
            margin-bottom: 0.2rem; /* Kurangi margin bawah antar paragraf koordinat */
            color: #495057;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .visitor-location-card .info-container p strong {
            color: #198754;
            font-weight: 600;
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
<body>
    <?php include 'navbar.php'; ?>
    <main>
        <div class="album py-5 bg-light">
            <div class="container">
                <h4 class="section-title">Sistem Rekomendasi Tempat Wisata Provinsi Aceh</h4>

                <div class="row justify-content-center mb-5">
                    <div class="col-md-7 col-lg-5"> <div class="visitor-location-card">
                            <div class="icon-container">
                                <i class="bi bi-geo-alt-fill"></i> </div>
                            <div class="info-container">
                                <h5>Lokasi Anda Saat Ini</h5>
                                <p>Latitude: <strong><?php echo $lat_wisatawan; ?></strong></p>
                                <p>Longitude: <strong><?php echo $lon_wisatawan; ?></strong></p>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 g-4">
                    <?php foreach ($wisata as $key => $tiap): ?>
                    <div class="col">
                        <div class="card shadow-sm">
                            <img src="<?php echo !empty($tiap['foto_destinasi']) && file_exists('assets/' . $tiap['foto_destinasi'])
                                ? 'assets/' . $tiap['foto_destinasi']
                                : 'https://placehold.co/600x400/ececec/6c757d?text=No+Image';
                            ?>" class="card-img-top-custom" alt="<?php echo htmlspecialchars($tiap['nama_wisata']); ?>"/>
                            <div class="card-body">
                                <h5 class="card-title"><a href="detail.php?id=<?php echo $tiap['id_wisata']?>" class="text-decoration-none"><?php echo htmlspecialchars($tiap['nama_wisata']); ?></a></h5>
                                <p class="card-text"><?php echo htmlspecialchars(substr($tiap['deskripsi_wisata'], 0, 100)); ?><?php echo (strlen($tiap['deskripsi_wisata']) > 100) ? '...' : ''; ?></p>
                                <div class="d-flex justify-content-end align-items-center mt-3">
                                    <a href="detail.php?id=<?php echo $tiap['id_wisata']?>" class="btn btn-outline-success btn-sm">Selengkapnya</a>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach ?>
                </div>
            </div>
        </div>
    </main>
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