
<?php

session_start();

// Memeriksa apakah admin sudah login
if (!isset($_SESSION["id_admin"])) {
    header("Location: ../auth/login.php");
    exit;
}

// Menghubungkan database
require_once "../config/database.php";

// Format rupiah
function rupiah($angka) {
    return "Rp " . number_format((float)$angka, 0, ",", ".");
}

$pesan = "";
$jenis_pesan = "";

// Memproses transaksi penjualan
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["simpan_penjualan"])) {

    $id_produk = (int) ($_POST["id_produk"] ?? 0);
    $jumlah = filter_var($_POST["jumlah"] ?? null, FILTER_VALIDATE_INT);
    $keterangan = trim($_POST["keterangan"] ?? "");

    if ($id_produk <= 0) {
        $pesan = "Silakan pilih produk.";
    } elseif ($jumlah === false || $jumlah <= 0) {
        $pesan = "Jumlah penjualan harus lebih dari 0.";
    } else {

        try {

            // Memulai transaksi database
            $conn->begin_transaction();

            // Mengambil data produk dan mengunci barisnya
            $stmt = $conn->prepare(
                "SELECT nama_produk, harga, stok
                 FROM produk
                 WHERE id_produk = ?
                 FOR UPDATE"
            );

            $stmt->bind_param("i", $id_produk);
            $stmt->execute();

            $produk = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$produk) {
                throw new Exception("Produk tidak ditemukan.");
            }

            // Memeriksa kecukupan stok
            if ($jumlah > (int)$produk["stok"]) {
                throw new Exception(
                    "Stok tidak mencukupi. Stok tersedia: " . $produk["stok"]
                );
            }

            // Menghitung harga dan total penjualan
            $harga_satuan = (float)$produk["harga"];
            $total_harga = $harga_satuan * $jumlah;

            // Mengurangi stok produk
            $update = $conn->prepare(
                "UPDATE produk SET stok = stok - ? WHERE id_produk = ?"
            );

            $update->bind_param("ii", $jumlah, $id_produk);
            $update->execute();
            $update->close();

            // Menyimpan data penjualan
            $simpan = $conn->prepare(
                "INSERT INTO penjualan
                (id_produk, jumlah, harga_satuan, total_harga, keterangan)
                VALUES (?, ?, ?, ?, ?)"
            );

            $simpan->bind_param(
                "iidds",
                $id_produk,
                $jumlah,
                $harga_satuan,
                $total_harga,
                $keterangan
            );

            $simpan->execute();
            $simpan->close();

            // Menyelesaikan transaksi
            $conn->commit();

            header("Location: penjualan.php?status=berhasil");
            exit;

        } catch (Throwable $e) {

            // Membatalkan perubahan jika terjadi kegagalan
            $conn->rollback();

            $pesan = $e->getMessage();
            $jenis_pesan = "error";
        }
    }

    if ($pesan !== "") {
        $jenis_pesan = "error";
    }
}

// Pesan setelah penjualan berhasil
if (isset($_GET["status"]) && $_GET["status"] === "berhasil") {
    $pesan = "Penjualan berhasil disimpan dan stok produk telah diperbarui.";
    $jenis_pesan = "success";
}

// Mengambil daftar produk
$result_produk = $conn->query(
    "SELECT id_produk, kode_produk, nama_produk, harga, stok
     FROM produk
     ORDER BY nama_produk ASC"
);

// Mengambil riwayat penjualan
$query_riwayat = "
    SELECT
        pj.id_penjualan,
        pj.jumlah,
        pj.harga_satuan,
        pj.total_harga,
        pj.tanggal_penjualan,
        pj.keterangan,
        p.kode_produk,
        p.nama_produk
    FROM penjualan pj
    JOIN produk p ON pj.id_produk = p.id_produk
    ORDER BY pj.tanggal_penjualan DESC, pj.id_penjualan DESC
";

$result_riwayat = $conn->query($query_riwayat);

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Penjualan</title>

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
            <a href="penjualan.php" class="active">Penjualan</a>
            <a href="riwayat.php">Riwayat Transaksi</a>
        </nav>

        <div class="sidebar-bottom">
            <a href="../auth/logout.php">Logout</a>
        </div>

    </aside>

    <main class="main-content">

        <header class="topbar">
            <div>
                <h1>Penjualan</h1>
                <p>Kelola transaksi penjualan tas.</p>
            </div>

            <div class="admin-info">
                Admin:
                <?= htmlspecialchars($_SESSION["nama_admin"]) ?>
            </div>
        </header>

    <!-- Pesan berhasil atau gagal -->
    <?php if ($pesan !== ""): ?>

        <div style="
            padding: 12px;
            margin-bottom: 20px;
            border-radius: 8px;
            background: <?= $jenis_pesan === "success" ? "#00FAAC" : "#FF3796" ?>;
            color: #000D6B;
        ">
            <?= htmlspecialchars($pesan) ?>
        </div>

    <?php endif; ?>

    <!-- Formulir Penjualan -->
    <div class="content-card">

        <h3>Formulir Penjualan Tas</h3>

        <form method="POST">

            <div style="margin-bottom: 15px;">
                <label>Pilih Produk</label>

                <select name="id_produk" required
                        style="display: block; width: 100%; padding: 10px; margin-top: 5px;">

                    <option value="">-- Pilih Produk --</option>

                    <?php while ($produk = $result_produk->fetch_assoc()): ?>

                        <option value="<?= (int)$produk["id_produk"] ?>">
                            <?= htmlspecialchars($produk["kode_produk"]) ?>
                            - <?= htmlspecialchars($produk["nama_produk"]) ?>
                            (Stok: <?= (int)$produk["stok"] ?>)
                            - <?= rupiah($produk["harga"]) ?>
                        </option>

                    <?php endwhile; ?>

                </select>
            </div>

            <div style="margin-bottom: 15px;">
                <label>Jumlah Terjual</label>

                <input type="number"
                       name="jumlah"
                       min="1"
                       required
                       placeholder="Masukkan jumlah tas yang terjual"
                       style="display: block; width: 100%; padding: 10px; margin-top: 5px;">
            </div>

            <div style="margin-bottom: 15px;">
                <label>Keterangan</label>

                <textarea name="keterangan"
                          rows="3"
                          placeholder="Contoh: Penjualan langsung"
                          style="display: block; width: 100%; padding: 10px; margin-top: 5px;"></textarea>
            </div>

            <button type="submit"
                    name="simpan_penjualan"
                    class="btn-primary">
                Simpan Penjualan
            </button>

        </form>

    </div>

    <!-- Riwayat Penjualan -->
    <div class="content-card">

        <h3>Riwayat Penjualan</h3>

        <div class="table-wrapper">

            <table>
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Kode Produk</th>
                        <th>Nama Produk</th>
                        <th>Jumlah Terjual</th>
                        <th>Harga Satuan</th>
                        <th>Total Harga</th>
                        <th>Tanggal Penjualan</th>
                        <th>Keterangan</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if ($result_riwayat && $result_riwayat->num_rows > 0): ?>

                        <?php $no = 1; ?>

                        <?php while ($row = $result_riwayat->fetch_assoc()): ?>

                            <tr>
                                <td><?= $no++ ?></td>

                                <td><?= htmlspecialchars($row["kode_produk"]) ?></td>

                                <td><?= htmlspecialchars($row["nama_produk"]) ?></td>

                                <td><?= (int)$row["jumlah"] ?></td>

                                <td><?= rupiah($row["harga_satuan"]) ?></td>

                                <td><?= rupiah($row["total_harga"]) ?></td>

                                <td><?= htmlspecialchars($row["tanggal_penjualan"]) ?></td>

                                <td><?= htmlspecialchars($row["keterangan"] ?? "-") ?></td>
                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="8" style="text-align: center;">
                                Belum ada riwayat penjualan.
                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>
            </table>

                </div>

    </div>

    </main>

</div>

</body>
</html>
