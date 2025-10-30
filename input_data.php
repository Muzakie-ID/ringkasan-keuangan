<?php
// input_data.php
include 'koneksi.php';

$pesan = '';

// Proses Form Transaksi
if (isset($_POST['submit_transaksi'])) {
    // Periksa apakah 'tipe' ada (untuk radio button)
    $tipe = $_POST['tipe'] ?? null; 
    $keterangan = $_POST['keterangan'];
    $jumlah = $_POST['jumlah'];
    
    $qty = 0;
    if ($tipe == 'MASUK' || $tipe == 'MODAL') {
        $qty = (int)$_POST['qty'];
    }

    // Validasi
    if (empty($tipe)) {
        $pesan = "Error: Tipe Transaksi wajib dipilih!";
    } else if (empty($jumlah)) {
        $pesan = "Error: Jumlah (Rp) wajib diisi!";
    } else if (($tipe == 'MASUK' || $tipe == 'MODAL') && $qty <= 0) {
        $pesan = "Error: Jumlah Barang (Qty) harus diisi untuk Penjualan atau Modal.";
    } else {
        // Semua aman, insert ke DB
        $stmt = $koneksi->prepare("INSERT INTO transaksi (tipe, keterangan, qty, jumlah) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssis", $tipe, $keterangan, $qty, $jumlah); 

        if ($stmt->execute()) {
            $pesan = "Data transaksi berhasil disimpan!";
        } else {
            $pesan = "Error: " . $stmt->error;
        }
        $stmt->close();
    }
}

$koneksi->close();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Input Data Keuangan</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

    <div class="container">
        <nav>
            <a href="index.php">Lihat Dashboard</a>
        </nav>

        <h2>Input Transaksi Baru</h2>
        <?php if ($pesan): ?>
            <div class="pesan <?php echo strpos($pesan, 'Error') !== false ? 'error' : ''; ?>"><?php echo $pesan; ?></div>
        <?php endif; ?>
        
        <form action="input_data.php" method="POST">
            
            <div class="form-group">
                <label>Tipe Transaksi</label>
                <div class="radio-group">
                    <div class="radio-option">
                        <input type="radio" id="tipe_modal" name="tipe" value="MODAL" onclick="toggleQtyField()">
                        <label for="tipe_modal">Beli Stok (Modal)</label>
                    </div>
                    
                    <div class="radio-option">
                        <input type="radio" id="tipe_masuk" name="tipe" value="MASUK" onclick="toggleQtyField()" required>
                        <label for="tipe_masuk">Penjualan (Masuk)</label>
                    </div>
                    
                    <div class="radio-option">
                        <input type="radio" id="tipe_ops" name="tipe" value="OPERASIONAL" onclick="toggleQtyField()">
                        <label for="tipe_ops">Pengeluaran (Ops)</label>
                    </div>
                </div>
            </div>
            <div class="form-group" id="qty_group">
                <label for="qty">Jumlah Barang (Qty)</label>
                <input type="number" id="qty" name="qty" placeholder="Mis: 1, 2, 10...">
            </div>

            
            <div class="form-group">
                <label for="jumlah">Jumlah (Rp)</label>
                <input type="number" id="jumlah" name="jumlah" step="any" required placeholder="Total uang yang masuk/keluar">
            </div>

            <div class="form-group">
                <label for="keterangan">Keterangan</label>
                <input type="text" id="keterangan" name="keterangan" placeholder="Mis: Penjualan produk, Beli bahan baku, Bensin...">
            </div>
            <button type="submit" name="submit_transaksi">Simpan Transaksi</button>
        </form>
    </div>

    <script>
        function toggleQtyField() {
            // Cari radio button yang sedang dipilih
            var tipe = document.querySelector('input[name="tipe"]:checked');
            var qtyGroup = document.getElementById('qty_group');
            
            // Tampilkan/sembunyikan field Qty berdasarkan pilihan
            if (tipe && (tipe.value === 'MASUK' || tipe.value === 'MODAL')) {
                qtyGroup.style.display = 'block';
            } else {
                qtyGroup.style.display = 'none';
            }
        }
        
        // Panggil fungsi saat halaman dimuat (untuk jaga-jaga)
        toggleQtyField();
    </script>
</body>
</html>