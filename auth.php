<?php

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

include 'koneksi.php';

/* =========================
   LOGOUT
========================= */
if (isset($_GET['logout'])) {

    session_destroy();

    header("Location: index.php");
    exit;
}



$error = '';

if (isset($_POST['login'])) {

    $username = $_POST['username'];
    $password = $_POST['password'];

    $query = mysqli_query($conn, "
        SELECT * FROM users
        WHERE username = '$username'
    ");

    $user = mysqli_fetch_assoc($query);

    // CEK USER
    if ($user) {

        // CEK PASSWORD
        if ($password == $user['password']) {

            // SIMPAN SESSION
            $_SESSION['user_id'] = $user['id_user'];
            $_SESSION['nama'] = $user['nama'];
            $_SESSION['role'] = $user['role'];

            // REDIRECT BERDASARKAN ROLE
            if ($user['role'] == 'admin') {

                header("Location: admin/dashboard_admin.php");

            } else {

                header("Location: staff/dashboard_staff.php");

            }

            exit;

        } else {

            $error = "Password salah!";
        }

    } else {

        $error = "Username tidak ditemukan!";
    }
}

function requireLogin($role = null)
{
    // BELUM LOGIN
    if (!isset($_SESSION['user_id'])) {

        header("Location: ../index.php");
        exit;
    }

    // CEK ROLE
    if ($role !== null) {

        if ($_SESSION['role'] != $role) {

            echo "Akses ditolak!";
            exit;
        }
    }
}

?>