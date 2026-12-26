
<?php

session_start();

// Memeriksa apakah admin sudah login
if (!isset($_SESSION["id_admin"])) {
    header("Location: ../auth/login.php");
    exit;
}

// Menghubungkan database
require_once "../config/database.php";

$pesan = "";
$jenis_pesan = "";

// Memproses pembatalan stok masuk
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["batalkan_stok"])) {

    $id_stok_masuk = (int) ($_POST["id_stok_masuk"] ?? 0);

    if ($id_stok_masuk <= 0) {
        $pesan = "ID transaksi tidak valid.";
        $jenis_pesan = "error";
    } else {

        try {
            // Memulai transaksi database
            $conn->begin_transaction();

            // Mengambil dan mengunci data transaksi
            $cek = $conn->prepare(
                "SELECT id_produk, jumlah, status
                 FROM stok_masuk
                 WHERE id_stok_masuk = ?
                 FOR UPDATE"
            );

            $cek->bind_param("i", $id_stok_masuk);
            $cek->execute();

            $transaksi = $cek->get_result()->fetch_assoc();
            $cek->close();

            if (!$transaksi) {
                throw new Exception("Transaksi tidak ditemukan.");
            }

            if ($transaksi["status"] !== "aktif") {
                throw new Exception("Transaksi ini sudah dibatalkan.");
            }

            $id_produk = (int) $transaksi["id_produk"];
            $jumlah = (int) $transaksi["jumlah"];

            // Mengunci dan memeriksa stok produk
            $cek_produk = $conn->prepare(
                "SELECT stok FROM produk WHERE id_produk = ? FOR UPDATE"
            );

            $cek_produk->bind_param("i", $id_produk);
            $cek_produk->execute();

            $produk = $cek_produk->get_result()->fetch_assoc();
            $cek_produk->close();

            if (!$produk) {
                throw new Exception("Produk tidak ditemukan.");
            }

            if ((int) $produk["stok"] < $jumlah) {
                throw new Exception(
                    "Pembatalan tidak dapat dilakukan karena stok saat ini tidak mencukupi."
                );
            }

            // Mengurangi stok produk
            $update_stok = $conn->prepare(
                "UPDATE produk SET stok = stok - ? WHERE id_produk = ?"
            );

            $update_stok->bind_param("ii", $jumlah, $id_produk);
            $update_stok->execute();
            $update_stok->close();

            // Mengubah status transaksi
            $update_status = $conn->prepare(
                "UPDATE stok_masuk
                 SET status = 'dibatalkan'
                 WHERE id_stok_masuk = ?"
            );

            $update_status->bind_param("i", $id_stok_masuk);
            $update_status->execute();
            $update_status->close();

            // Menyimpan perubahan
            $conn->commit();

            header("Location: stok-masuk.php?status=pembatalan_berhasil");
            exit;

        } catch (Throwable $e) {

            $conn->rollback();

            $pesan = "Pembatalan gagal: " . $e->getMessage();
            $jenis_pesan = "error";
        }
    }
}

// Memproses penambahan stok
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["simpan_stok"])) {

    $id_produk = (int) ($_POST["id_produk"] ?? 0);
    $jumlah = filter_var($_POST["jumlah"] ?? null, FILTER_VALIDATE_INT);
    $tanggal_masuk = $_POST["tanggal_masuk"] ?? "";
    $keterangan = trim($_POST["keterangan"] ?? "");

    // Validasi tanggal
    $tanggal_valid = DateTime::createFromFormat("!Y-m-d", $tanggal_masuk);

    if ($id_produk <= 0) {
        $pesan = "Silakan pilih produk terlebih dahulu.";
    } elseif ($jumlah === false || $jumlah <= 0) {
        $pesan = "Jumlah stok harus berupa angka lebih dari 0.";
    } elseif (
        !$tanggal_valid ||
        $tanggal_valid->format("Y-m-d") !== $tanggal_masuk
    ) {
        $pesan = "Tanggal masuk tidak valid.";
    } else {

        try {

            // Memulai transaksi database
            $conn->begin_transaction();

            // Memeriksa produk dan mengunci datanya
            $cek = $conn->prepare(
                "SELECT id_produk FROM produk WHERE id_produk = ? FOR UPDATE"
            );

            $cek->bind_param("i", $id_produk);
            $cek->execute();

            $produk_ada = $cek->get_result()->num_rows > 0;
            $cek->close();

            if (!$produk_ada) {
                throw new Exception("Produk tidak ditemukan.");
            }

            // Menambahkan jumlah stok produk
            $update = $conn->prepare(
                "UPDATE produk SET stok = stok + ? WHERE id_produk = ?"
            );

            $update->bind_param("ii", $jumlah, $id_produk);
            $update->execute();
            $update->close();

            // Menyimpan riwayat stok masuk
            $simpan = $conn->prepare(
                "INSERT INTO stok_masuk
                (id_produk, jumlah, tanggal_masuk, keterangan)
                VALUES (?, ?, ?, ?)"
            );

            $simpan->bind_param(
                "iiss",
                $id_produk,
                $jumlah,
                $tanggal_masuk,
                $keterangan
            );

            $simpan->execute();
            $simpan->close();

            // Menyelesaikan transaksi
            $conn->commit();

            // Mencegah data terkirim ulang saat halaman di-refresh
            header("Location: stok-masuk.php?status=berhasil");
            exit;

        } catch (Throwable $e) {

            // Membatalkan perubahan jika terjadi kegagalan
            $conn->rollback();

            $pesan = "Stok masuk gagal disimpan. " . $e->getMessage();
        }
    }

    if ($pesan !== "") {
        $jenis_pesan = "error";
    }
}

// Pesan setelah penyimpanan berhasil
if (isset($_GET["status"]) && $_GET["status"] === "berhasil") {
    $pesan = "Stok masuk berhasil disimpan dan stok produk telah diperbarui.";
    $jenis_pesan = "success";
}
if (isset($_GET["status"]) && $_GET["status"] === "pembatalan_berhasil") {
    $pesan = "Transaksi berhasil dibatalkan dan stok produk telah diperbarui.";
    $jenis_pesan = "success";
}
// Mengambil daftar produk
$query_produk = "SELECT id_produk, kode_produk, nama_produk, stok
                 FROM produk
                 ORDER BY nama_produk ASC";

$result_produk = $conn->query($query_produk);

// Mengambil riwayat stok masuk
$query_riwayat = "
    SELECT 
        sm.id_stok_masuk,
        sm.jumlah,
        sm.tanggal_masuk,
        sm.keterangan,
        sm.status,
        p.kode_produk,
        p.nama_produk
    FROM stok_masuk sm
    JOIN produk p ON sm.id_produk = p.id_produk
    ORDER BY sm.tanggal_masuk DESC, sm.id_stok_masuk DESC
";

$result_riwayat = $conn->query($query_riwayat);

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Stok Masuk</title>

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
            <a href="stok-masuk.php" class="active">Stok Masuk</a>
            <a href="penjualan.php">Penjualan</a>
            <a href="riwayat.php">Riwayat Transaksi</a>
        </nav>

        <div class="sidebar-bottom">
            <a href="../auth/logout.php">Logout</a>
        </div>

    </aside>

    <main class="main-content">

        <header class="topbar">
            <div>
                <h1>Stok Masuk</h1>
                <p>Kelola penambahan stok produk tas.</p>
            </div>

            <div class="admin-info">
                Admin:
                <?= htmlspecialchars($_SESSION["nama_admin"]) ?>
            </div>
        </header>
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

    <!-- Formulir Stok Masuk -->
    <div class="content-card">

        <h3>Formulir Penambahan Stok</h3>

        <form method="POST" action="">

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
                        </option>

                    <?php endwhile; ?>

                </select>
            </div>

            <div style="margin-bottom: 15px;">
                <label>Jumlah Stok Masuk</label>

                <input type="number"
                       name="jumlah"
                       min="1"
                       required
                       placeholder="Masukkan jumlah stok"
                       style="display: block; width: 100%; padding: 10px; margin-top: 5px;">
            </div>

            <div style="margin-bottom: 15px;">
                <label>Tanggal Masuk</label>

                <input type="date"
                       name="tanggal_masuk"
                       value="<?= date('Y-m-d') ?>"
                       required
                       style="display: block; width: 100%; padding: 10px; margin-top: 5px;">
            </div>

            <div style="margin-bottom: 15px;">
                <label>Keterangan</label>

                <textarea name="keterangan"
                          rows="3"
                          placeholder="Contoh: Pembelian stok baru"
                          style="display: block; width: 100%; padding: 10px; margin-top: 5px;"></textarea>
            </div>

            <button type="submit"
                    name="simpan_stok"
                    class="btn-primary">
                Simpan Stok Masuk
            </button>

        </form>

    </div>

    <!-- Tabel Riwayat Stok Masuk -->
    <div class="content-card">

        <h3>Riwayat Stok Masuk</h3>

        <div class="table-wrapper">

            
<table>
    <thead>
        <tr>
            <th>No</th>
            <th>Kode Produk</th>
            <th>Nama Produk</th>
            <th>Jumlah Masuk</th>
            <th>Tanggal Masuk</th>
            <th>Keterangan</th>
            <th>Status</th>
            <th>Aksi</th>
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

                    <td><?= htmlspecialchars($row["tanggal_masuk"]) ?></td>

                    <td><?= htmlspecialchars($row["keterangan"] ?? "-") ?></td>

                    <td>
                        <?= htmlspecialchars(ucfirst($row["status"])) ?>
                    </td>

                    <td>
    <?php if ($row["status"] === "aktif"): ?>

        <form method="POST"
              action="stok-masuk.php"
              onsubmit="return confirm('Yakin ingin membatalkan transaksi stok masuk ini? Stok produk akan dikurangi.');">

            <input type="hidden"
                   name="id_stok_masuk"
                   value="<?= (int)$row["id_stok_masuk"] ?>">

            <button type="submit" name="batalkan_stok"
                    style="background:#FF3796; color:white; border:none; padding:7px 12px; border-radius:6px; cursor:pointer;">
                Batalkan
            </button>

        </form>

    <?php else: ?>

        <span>Sudah dibatalkan</span>

    <?php endif; ?>
</td>
                </tr>

            <?php endwhile; ?>

        <?php else: ?>

            <tr>
                <td colspan="8" style="text-align: center;">
                    Belum ada riwayat stok masuk.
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