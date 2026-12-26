
<?php
session_start();
require_once "../config/database.php";

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $username = trim($_POST["username"]);
    $password = $_POST["password"];

    $stmt = $conn->prepare(
        "SELECT id_admin, nama_admin, username, password
         FROM admin
         WHERE username = ?"
    );

    $stmt->bind_param("s", $username);
    $stmt->execute();

    $result = $stmt->get_result();

    if ($result->num_rows === 1) {

        $admin = $result->fetch_assoc();

        if (password_verify($password, $admin["password"])) {

            session_regenerate_id(true);

            $_SESSION["id_admin"] = $admin["id_admin"];
            $_SESSION["nama_admin"] = $admin["nama_admin"];
            $_SESSION["username"] = $admin["username"];

            header("Location: ../pages/dashboard.php");
            exit;

        } else {
            $error = "Username atau password salah!";
        }

    } else {
        $error = "Username atau password salah!";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Login Admin - Inventaris Tas</title>

    <link rel="stylesheet" href="../assets/css/style.css?v=20261226">

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif !important;
        }

        body {
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
            background: linear-gradient(135deg, #000D6B, #17258C);
        }

        .login-container {
            width: 100%;
            max-width: 420px;
            background: white;
            padding: 40px 35px;
            border-radius: 18px;
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.2);
        }

        .login-header {
            text-align: center;
            margin-bottom: 30px;
        }

        .login-logo {
            width: 65px;
            height: 65px;
            background: #000D6B;
            color: white;
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 18px;
            font-size: 25px;
            font-weight: 800;
        }

        .login-header h2 {
            color: #000D6B;
            font-size: 23px;
            font-weight: 700;
            margin-bottom: 8px;
        }

        .login-header p {
            color: #777;
            font-size: 13px;
        }

        .login-form .form-group {
            margin-bottom: 20px;
        }

        .login-form label {
            display: block;
            color: #333;
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 8px;
        }

        .login-form input {
            width: 100%;
            padding: 13px 15px;
            border: 1px solid #ddd;
            border-radius: 9px;
            outline: none;
            font-size: 13px;
            transition: 0.3s;
        }

        .login-form input:focus {
            border-color: #000D6B;
            box-shadow: 0 0 0 3px rgba(0, 13, 107, 0.08);
        }

        .btn-login {
            width: 100%;
            padding: 14px;
            border: none;
            border-radius: 9px;
            background: #000D6B;
            color: white;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: 0.3s;
        }

        .btn-login:hover {
            background: #FF3796;
            transform: translateY(-2px);
        }

        .login-error {
            background: #ffe6ef;
            color: #c2185b;
            padding: 12px;
            border-radius: 8px;
            font-size: 12px;
            margin-bottom: 20px;
            text-align: center;
        }

        .login-footer {
            margin-top: 25px;
            text-align: center;
            color: #999;
            font-size: 11px;
        }

        .login-footer span {
            color: #FF3796;
            font-weight: 600;
        }
    </style>
</head>

<body>

    <div class="login-container">

        <div class="login-header">

            <div class="login-logo">IT</div>

            <h2>INVENTARIS TAS</h2>

            <p>Silakan masuk untuk mengelola inventaris tas</p>

        </div>

        <?php if ($error): ?>
            <div class="login-error">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST" class="login-form">

            <div class="form-group">
                <label>Username</label>
                <input
                    type="text"
                    name="username"
                    placeholder="Masukkan username"
                    autocomplete="username"
                    required
                >
            </div>

            <div class="form-group">
                <label>Password</label>
                <input
                    type="password"
                    name="password"
                    placeholder="Masukkan password"
                    autocomplete="current-password"
                    required
                >
            </div>

            <button type="submit" class="btn-login">
                Login
            </button>

        </form>

        <div class="login-footer">
            © 2026 <span>Inventaris Tas</span> | Admin Panel
        </div>

    </div>

</body>
</html>
