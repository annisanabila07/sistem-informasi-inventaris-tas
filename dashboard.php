
<?php

session_start();

// Memeriksa status login
if (!isset($_SESSION["id_admin"])) {
    header("Location: ../auth/login.php");
    exit;
}

// Menghubungkan database
require_once "../config/database.php";

// Menghitung jumlah produk
$query_produk = $conn->query(
    "SELECT COUNT(*) AS total FROM produk"
);
$total_produk = $query_produk->fetch_assoc()["total"];

// Menghitung kategori
$query_kategori = $conn->query(
    "SELECT COUNT(*) AS total FROM kategori"
);
$total_kategori = $query_kategori->fetch_assoc()["total"];

// Menghitung seluruh stok
$query_stok = $conn->query(
    "SELECT COALESCE(SUM(stok), 0) AS total FROM produk"
);
$total_stok = $query_stok->fetch_assoc()["total"];

// Menghitung total penjualan
$query_penjualan = $conn->query(
    "SELECT COALESCE(SUM(total_harga), 0) AS total
     FROM penjualan"
);
$total_penjualan = $query_penjualan->fetch_assoc()["total"];
// Menghitung total seluruh stok masuk
$query_stok_masuk = $conn->query(
    "SELECT COALESCE(SUM(jumlah), 0) AS total
     FROM stok_masuk
     WHERE status = 'aktif'"
);
$total_stok_masuk = $query_stok_masuk->fetch_assoc()["total"];

// Menghitung total tas terjual
$query_barang_terjual = $conn->query(
    "SELECT COALESCE(SUM(jumlah), 0) AS total FROM penjualan"
);
$total_barang_terjual = $query_barang_terjual->fetch_assoc()["total"];
// Mengambil lima transaksi terbaru
$query_riwayat = $conn->query(
    "SELECT penjualan.id_penjualan,
            produk.nama_produk,
            penjualan.jumlah,
            penjualan.total_harga,
            penjualan.tanggal_penjualan
     FROM penjualan
     JOIN produk
     ON penjualan.id_produk = produk.id_produk
     ORDER BY penjualan.tanggal_penjualan DESC
     LIMIT 5"
);

// Format rupiah
function rupiah($angka) {
    return "Rp " . number_format(
        (float)$angka,
        0,
        ",",
        "."
    );
}

?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Dashboard - Inventaris Tas</title>

    <link rel="stylesheet" href="../assets/css/style.css?v=20261226">
</head>

<body>

<div class="dashboard-container">

    <!-- SIDEBAR -->
    <aside class="sidebar">

        <div class="brand">
            INVENTARIS <span>TAS</span>
        </div>

        
<nav class="sidebar-menu">

    <a href="dashboard.php" class="active">Dashboard</a>
    <a href="produk/index.php">Data Produk</a>
    <a href="kategori/index.php">Kategori</a>
    <a href="stok-masuk.php">Stok Masuk</a>
    <a href="penjualan.php">Penjualan</a>
    <a href="riwayat.php">Riwayat Transaksi</a>

</nav>


        <div class="sidebar-bottom">
            <a href="../auth/logout.php">
                Logout
            </a>
        </div>

    </aside>

    <!-- KONTEN UTAMA -->
    <main class="main-content">

        <header class="topbar">

    <div style="display: flex; align-items: center;">

        <div>
            <h1>Dashboard</h1>
            <p>
                Selamat datang di Sistem Inventaris Tas.
            </p>
        </div>

    </div>

    <div class="admin-info">
        Admin:
        <?= htmlspecialchars($_SESSION["nama_admin"]) ?>
    </div>

</header>

        
<!-- STATISTIK -->
<section class="stats-grid">

    <div class="stat-card">
        <p>Total Produk</p>
        <h2><?= $total_produk ?></h2>
    </div>

    <div class="stat-card">
        <p>Total Kategori</p>
        <h2><?= $total_kategori ?></h2>
    </div>

    <div class="stat-card">
        <p>Total Stok</p>
        <h2><?= $total_stok ?></h2>
    </div>

    <div class="stat-card">
        <p>Total Penjualan</p>
        <h2><?= rupiah($total_penjualan) ?></h2>
    </div>

    <div class="stat-card">
        <p>Total Stok Masuk</p>
        <h2><?= $total_stok_masuk ?></h2>
    </div>

    <div class="stat-card">
        <p>Total Tas Terjual</p>
        <h2><?= $total_barang_terjual ?></h2>
    </div>

</section>



        <!-- TABEL TRANSAKSI -->
        <section class="content-card">

            <h3>Transaksi Penjualan Terbaru</h3>

            <div class="table-wrapper">

                <table>

                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>Nama Produk</th>
                            <th>Jumlah</th>
                            <th>Total Harga</th>
                            <th>Tanggal Penjualan</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if ($query_riwayat->num_rows > 0): ?>

                        <?php $no = 1; ?>

                        <?php while ($row = $query_riwayat->fetch_assoc()): ?>

                            <tr>
                                <td><?= $no++ ?></td>

                                <td>
                                    <?= htmlspecialchars($row["nama_produk"]) ?>
                                </td>

                                <td>
                                    <?= (int)$row["jumlah"] ?>
                                </td>

                                <td>
                                    <?= rupiah($row["total_harga"]) ?>
                                </td>

                                <td>
                                    <?= date(
                                        "d-m-Y H:i",
                                        strtotime($row["tanggal_penjualan"])
                                    ) ?>
                                </td>
                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="5" class="empty-data">
                                Belum ada transaksi penjualan.
                            </td>
                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </section>

    </main>

</div>
</body>
</html>
