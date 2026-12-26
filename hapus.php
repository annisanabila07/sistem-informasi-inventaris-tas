
<?php

session_start();

// Memeriksa apakah admin sudah login
if (!isset($_SESSION["id_admin"])) {
    header("Location: ../../auth/login.php");
    exit;
}

// Memastikan permintaan menggunakan POST
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: index.php");
    exit;
}

// Menghubungkan database
require_once "../../config/database.php";

// Mengambil ID kategori
$id_kategori = isset($_POST["id_kategori"])
    ? (int) $_POST["id_kategori"]
    : 0;

if ($id_kategori <= 0) {
    header("Location: index.php");
    exit;
}

// Memeriksa apakah kategori masih digunakan oleh produk
$stmt = $conn->prepare(
    "SELECT COUNT(*) AS jumlah
     FROM produk
     WHERE id_kategori = ?"
);

$stmt->bind_param("i", $id_kategori);
$stmt->execute();

$hasil = $stmt->get_result()->fetch_assoc();
$stmt->close();

if ($hasil["jumlah"] > 0) {
    echo "<script>
        alert('Kategori tidak dapat dihapus karena masih digunakan oleh produk.');
        window.location.href = 'index.php';
    </script>";
    exit;
}

// Menghapus kategori dari database
$stmt = $conn->prepare(
    "DELETE FROM kategori WHERE id_kategori = ?"
);

$stmt->bind_param("i", $id_kategori);

if ($stmt->execute()) {

    if ($stmt->affected_rows > 0) {
        echo "<script>
            alert('Kategori berhasil dihapus.');
            window.location.href = 'index.php';
        </script>";
    } else {
        echo "<script>
            alert('Kategori tidak ditemukan.');
            window.location.href = 'index.php';
        </script>";
    }

} else {

    echo "<script>
        alert('Kategori gagal dihapus.');
        window.location.href = 'index.php';
    </script>";

}

$stmt->close();
$conn->close();

?>
