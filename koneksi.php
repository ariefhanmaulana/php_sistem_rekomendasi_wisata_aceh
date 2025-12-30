<?php
$koneksi = new mysqli("localhost","root","","sistem_rekomendasi_wisata");

// Cek koneksi (penting untuk error handling)
if ($koneksi->connect_error) {
    die("Koneksi database gagal: " . $koneksi->connect_error);
}

function cosine_similarity($deskripsi_wisata_a,$deskripsi_wisata_b)
{
    $pecah_a = explode(" ", $deskripsi_wisata_a);
    $pecah_b = explode(" ", $deskripsi_wisata_b);

    $yang_sama = array_intersect($pecah_a, $pecah_b);
    $jumlah_yang_sama = count($yang_sama);
    $jumlah_a = count($pecah_a);
    $jumlah_b = count($pecah_b);
    $jumlah_a_x_b = $jumlah_a * $jumlah_b;
    $akar_a_x_b = sqrt($jumlah_a_x_b);

    // Hindari pembagian dengan nol
    if ($akar_a_x_b == 0) {
        return 0.00;
    }

    $nilai_similarity = $jumlah_yang_sama / $akar_a_x_b;
    $nilai_similarity = number_format($nilai_similarity,2);

    return (float)$nilai_similarity; // Pastikan return float
}

/**
 * Menghitung jarak antara dua titik koordinat GPS menggunakan rumus Haversine.
 *
 * @param float $lat1 Latitude titik pertama
 * @param float $lon1 Longitude titik pertama
 * @param float $lat2 Latitude titik kedua
 * @param float $lon2 Longitude titik kedua
 * @return float Jarak dalam kilometer
 */
function haversine_distance($lat1, $lon1, $lat2, $lon2) {
    $earth_radius = 6371; // Radius bumi dalam kilometer

    $dLat = deg2rad($lat2 - $lat1);
    $dLon = deg2rad($lon2 - $lon1);

    $a = sin($dLat / 2) * sin($dLat / 2) +
         cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
         sin($dLon / 2) * sin($dLon / 2);
    $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

    $distance = $earth_radius * $c;

    return $distance;
}

?>