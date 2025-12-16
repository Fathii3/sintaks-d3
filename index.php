<?php
session_start();
include 'koneksi.php';

// Redirect jika sudah login
if (isset($_SESSION['role'])) {
    $role = $_SESSION['role'];
    if($role == 'mahasiswa') header("Location: mahasiswa.php");
    elseif($role == 'dosen') header("Location: dosen.php");
    elseif($role == 'prodi') header("Location: prodi.php");
    elseif($role == 'orang_tua') header("Location: orang_tua.php");
    exit;
}

$error = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $password = md5($_POST['password']); // MD5 digunakan sesuai SQL yang diberikan

    // Cek User
    $q = mysqli_query($conn, "SELECT * FROM users WHERE username = '$username'");
    $user = mysqli_fetch_assoc($q);

    if ($user) {
        if ($password === $user['password']) {
            // Set Session
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];

            // Redirect sesuai role
            if($user['role'] == 'mahasiswa') header("Location: mahasiswa.php");
            elseif($user['role'] == 'dosen') header("Location: dosen.php");
            elseif($user['role'] == 'prodi') header("Location: prodi.php");
            elseif($user['role'] == 'orang_tua') header("Location: orang_tua.php");
            exit;
        } else {
            $error = "Password salah! (Default: 123456)";
        }
    } else {
        $error = "Username tidak ditemukan!";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login SIA Vokasi USU</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="login-wrapper">
        <div class="login-card">
            <div class="login-header">
                <h1>SIA VOKASI USU</h1>
                <p>Sistem Informasi Akademik</p>
            </div>

            <?php if($error): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php endif; ?>

            <form method="POST">
                <div class="form-group">
                    <label>Username</label>
                    <input type="text" name="username" class="form-input" placeholder="Masukkan Username" required autofocus>
                </div>
                <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="password" class="form-input" placeholder="Masukkan Password" required>
                </div>
                <button type="submit" class="btn-primary">MASUK SEKARANG</button>
            </form>

            <div style="margin-top: 20px; font-size: 0.85rem; text-align:left; background:#f8fafc; padding:10px; border-radius:8px; border:1px dashed #cbd5e1;">
                <strong>Akun Demo (Pass: 123456):</strong><br>
                🎓 Mhs: <code>mhs01 - mhs21</code><br>
                👨‍🏫 Dosen: <code>dosen01 - dosen06</code><br>
                👪 Ortu: <code>ortu01 - ortu21</code><br>
                🏫 Admin: <code>admin_ti</code>
            </div>
        </div>
    </div>
</body>
</html>