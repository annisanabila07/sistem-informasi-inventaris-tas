
<?php
session_start();

if (!isset($_SESSION["id_admin"])) {
    header("Location: ../auth/login.php");
    exit;
}

require_once "../config/database.php";

function rupiah($angka) {
    return "Rp " . number_format($angka, 0, ",", ".");
}

// Mengambil riwayat stok masuk
$query_stok = "
    SELECT
        sm.tanggal_masuk,
        sm.jumlah,
        sm.keterangan,
        p.kode_produk,
        p.nama_produk
    FROM stok_masuk sm
    JOIN produk p ON sm.id_produk = p.id_produk
    ORDER BY sm.tanggal_masuk DESC, sm.id_stok_masuk DESC
";

$result_stok = $conn->query($query_stok);

// Mengambil riwayat penjualan
$query_penjualan = "
    SELECT
        pj.tanggal_penjualan,
        pj.jumlah,
        pj.harga_satuan,
        pj.total_harga,
        pj.keterangan,
        p.kode_produk,
        p.nama_produk
    FROM penjualan pj
    JOIN produk p ON pj.id_produk = p.id_produk
    ORDER BY pj.tanggal_penjualan DESC, pj.id_penjualan DESC
";

$result_penjualan = $conn->query($query_penjualan);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Transaksi</title>
    <link rel="stylesheet" href="../assets/css/style.css?v=20261226">
</head>
<body>

<div class="dashboard-container">

    <aside class="sidebar">
        <div class="brand">
    INVENTARIS <span>TAS</span>
</div>

        <nav class="sidebar-menu">
    <a href="dashboard.php">Dashboard</a>
    <a href="produk/index.php">Data Produk</a>
    <a href="kategori/index.php">Kategori Tas</a>
    <a href="stok-masuk.php">Stok Masuk</a>
    <a href="penjualan.php">Penjualan</a>
    <a href="riwayat.php" class="active">Riwayat Transaksi</a>
</nav>

        <div class="sidebar-bottom">
            <a href="../auth/logout.php">Logout</a>
        </div>
    </aside>

    <main class="main-content">

        <div class="topbar">
            <h1>Riwayat Transaksi</h1>

            <div class="admin-info">
                Halo, <?= htmlspecialchars($_SESSION["nama_admin"]) ?>
            </div>
        </div>

        <section class="content-card">
            <h2>Riwayat Stok Masuk</h2>

            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Tanggal</th>
                            <th>Kode Produk</th>
                            <th>Nama Produk</th>
                            <th>Jumlah Masuk</th>
                            <th>Keterangan</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php if ($result_stok && $result_stok->num_rows > 0): ?>
                            <?php $no = 1; ?>
                            <?php while ($row = $result_stok->fetch_assoc()): ?>
                                <tr>
                                    <td><?= $no++ ?></td>
                                    <td><?= htmlspecialchars($row["tanggal_masuk"]) ?></td>
                                    <td><?= htmlspecialchars($row["kode_produk"]) ?></td>
                                    <td><?= htmlspecialchars($row["nama_produk"]) ?></td>
                                    <td><?= (int)$row["jumlah"] ?></td>
                                    <td><?= htmlspecialchars($row["keterangan"] ?? "-") ?></td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6">Belum ada riwayat stok masuk.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="content-card">
            <h2>Riwayat Penjualan</h2>

            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Tanggal</th>
                            <th>Kode Produk</th>
                            <th>Nama Produk</th>
                            <th>Jumlah Terjual</th>
                            <th>Harga Satuan</th>
                            <th>Total Harga</th>
                            <th>Keterangan</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php if ($result_penjualan && $result_penjualan->num_rows > 0): ?>
                            <?php $no = 1; ?>
                            <?php while ($row = $result_penjualan->fetch_assoc()): ?>
                                <tr>
                                    <td><?= $no++ ?></td>
                                    <td><?= htmlspecialchars($row["tanggal_penjualan"]) ?></td>
                                    <td><?= htmlspecialchars($row["kode_produk"]) ?></td>
                                    <td><?= htmlspecialchars($row["nama_produk"]) ?></td>
                                    <td><?= (int)$row["jumlah"] ?></td>
                                    <td><?= rupiah($row["harga_satuan"]) ?></td>
                                    <td><?= rupiah($row["total_harga"]) ?></td>
                                    <td><?= htmlspecialchars($row["keterangan"] ?? "-") ?></td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="8">Belum ada riwayat penjualan.</td>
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
