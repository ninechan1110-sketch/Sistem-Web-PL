<?php
include 'config/koneksi.php';

$username = isset($_POST['username']) ? $_POST['username'] : (isset($_GET['username']) ? $_GET['username'] : '');

if (!empty($username)) {
    $username = mysqli_real_escape_string($conn, trim($username));
    
    // Tabelnya diganti jadi 'pelanggan' sesuai database kamu
    $query = "SELECT * FROM pelanggan WHERE BINARY username = '$username'";
    $result = mysqli_query($conn, $query);
    
    if (mysqli_num_rows($result) > 0) {
        echo "ada"; 
    } else {
        echo "tersedia"; 
    }
} else {
    echo "username kosong";
}
?>