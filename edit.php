
<?php

session_start();

// Memeriksa login admin
if (!isset($_SESSION["id_admin"])) {
    header("Location: ../../auth/login.php");
    exit;
}

// Menghubungkan database
require_once "../../config/database.php";

// Mengambil ID kategori
$id_kategori = isset($_GET["id"]) ? (int) $_GET["id"] : 0;

if ($id_kategori <= 0) {
    header("Location: index.php");
    exit;
}

// Mengambil data kategori berdasarkan ID
$stmt = $conn->prepare(
    "SELECT * FROM kategori WHERE id_kategori = ?"
);

$stmt->bind_param("i", $id_kategori);
$stmt->execute();

$result = $stmt->get_result();
$kategori = $result->fetch_assoc();

$stmt->close();

if (!$kategori) {
    echo "<script>
        alert('Kategori tidak ditemukan.');
        window.location.href = 'index.php';
    </script>";
    exit;
}

$pesan = "";

// Memproses perubahan kategori
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $nama_kategori = trim($_POST["nama_kategori"] ?? "");
    $deskripsi = trim($_POST["deskripsi"] ?? "");

    if ($nama_kategori === "") {

        $pesan = "Nama kategori wajib diisi.";

    } else {

        // Memeriksa nama kategori yang sama pada ID lain
        $cek = $conn->prepare(
            "SELECT id_kategori FROM kategori
             WHERE nama_kategori = ? AND id_kategori != ?"
        );

        $cek->bind_param("si", $nama_kategori, $id_kategori);
        $cek->execute();

        $hasil = $cek->get_result();

        if ($hasil->num_rows > 0) {

            $pesan = "Nama kategori sudah digunakan.";

        } else {

            // Memperbarui data kategori
            $update = $conn->prepare(
                "UPDATE kategori
                 SET nama_kategori = ?, deskripsi = ?
                 WHERE id_kategori = ?"
            );

            $update->bind_param(
                "ssi",
                $nama_kategori,
                $deskripsi,
                $id_kategori
            );

            if ($update->execute()) {
                header("Location: index.php?status=edit_berhasil");
                exit;
            } else {
                $pesan = "Kategori gagal diperbarui.";
            }

            $update->close();
        }

        $cek->close();
    }

    // Memperbarui tampilan data formulir
    $kategori["nama_kategori"] = $nama_kategori;
    $kategori["deskripsi"] = $deskripsi;
}

?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Kategori</title>

    <link rel="stylesheet" href="../../assets/css/style.css">

    <style>
        .form-card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            max-width: 800px;
        }

        .form-group {
            margin-bottom: 18px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
        }

        .form-group input,
        .form-group textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 7px;
            font-family: 'Poppins', sans-serif;
            box-sizing: border-box;
        }

        .form-group textarea {
            min-height: 100px;
            resize: vertical;
        }

        .btn-simpan {
            background: #000D6B !important;
            color: white !important;
            border: none !important;
            padding: 12px 25px !important;
            border-radius: 9px !important;
            font-family: 'Poppins', sans-serif !important;
            font-size: 14px;
            font-weight: 500;
            cursor: pointer;
            transition: 0.3s ease;
        }

        .btn-simpan:hover {
            background: #FF3796 !important;
            transform: translateY(-2px);
        }

        .btn-kembali {
            display: inline-block;
            margin-right: 10px;
            padding: 12px 20px;
            background: #FFFDAF;
            color: #000D6B;
            border-radius: 9px;
            text-decoration: none;
            font-family: 'Poppins', sans-serif;
            font-size: 14px;
        }

        .btn-kembali:hover {
            background: #FF3796;
            color: white;
        }
    </style>
</head>

<body>

<div class="main-content">

    <div class="topbar">
        <h2>Edit Kategori</h2>
    </div>

    <div class="content-card">

        <h3>Formulir Edit Kategori</h3>

        <?php if ($pesan !== ""): ?>
            <p style="color: red;">
                <?= htmlspecialchars($pesan) ?>
            </p>
        <?php endif; ?>

        
<div class="form-card">

    <form method="POST">

        <div class="form-group">
            <label>Nama Kategori</label>

            <input
                type="text"
                name="nama_kategori"
                value="<?= htmlspecialchars($kategori["nama_kategori"]) ?>"
                required
            >
        </div>

        <div class="form-group">
            <label>Deskripsi</label>

            <textarea
                name="deskripsi"
                rows="4"
            ><?= htmlspecialchars($kategori["deskripsi"] ?? "") ?></textarea>
        </div>

        <a href="index.php" class="btn-kembali">
            Kembali
        </a>

        <button type="submit" class="btn-simpan">
            Simpan Perubahan
        </button>

    </form>

</div>


    </div>

</div>

</body>
</html>
