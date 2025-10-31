<?php
// koneksi.php

$host = 'localhost'; // Ganti jika host Anda berbeda
$user = 'root';      // Ganti dengan username database Anda
$pass = 'root';          // Ganti dengan password database Anda
$db   = 'db_keuangan_new'; // Ganti dengan nama database Anda

$koneksi = new mysqli($host, $user, $pass, $db);

if ($koneksi->connect_error) {
    die("Koneksi gagal: " . $koneksi->connect_error);
}

// Set timezone agar sesuai dengan waktu server Anda (Penting untuk filter tanggal)
date_default_timezone_set('Asia/Jakarta');
?>