<?php
/*
|--------------------------------------------------------------------------
| KONFIGURASI DATABASE AQUAMATE
|--------------------------------------------------------------------------
*/

$host     = 'localhost';
<<<<<<< HEAD
$dbname   = 'dbdb_aq';
$dbname   = 'dbdb_aq';
=======
$dbname   = 'dbdb_aq';
>>>>>>> 8566d1955a6e6f8d7bcfc0b27afb38c5b74b2873
$username = 'root';
$password = '';

/*
|--------------------------------------------------------------------------
| KONEKSI DATABASE
|--------------------------------------------------------------------------
*/

try {

    $conn = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false
        ]
    );

} catch (PDOException $e) {

    error_log("Koneksi database gagal: " . $e->getMessage());

    die("Tidak dapat terhubung ke database. Silakan periksa konfigurasi koneksi.");

}
?>