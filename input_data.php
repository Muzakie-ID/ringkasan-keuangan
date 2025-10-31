<?php
// input_data.php (Versi Inventory - Qty Manual & Keterangan Umum)
include 'koneksi.php';

$pesan = '';

// --- 1. AMBIL DAFTAR PRODUK DARI DATABASE ---
$products_result = $koneksi->query("SELECT id, nama_produk, stok_saat_ini FROM products ORDER BY nama_produk ASC");
$products_list = [];
if ($products_result->num_rows > 0) {
    while($row = $products_result->fetch_assoc()) {
        $products_list[] = $row;
    }
}

// --- 2. PROSES FORM SAAT DI-SUBMIT ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit_transaksi'])) {
    
    $tipe = $_POST['tipe'] ?? null;
    $total_transaksi = $_POST['total_transaksi'] ?? 0;
    $keterangan = $_POST['keterangan'] ?? null; 
    $product_id = $_POST['product_id'] ?? null;
    
    // --- LOGIKA QTY KEMBALI MANUAL ---
    $qty = (int)($_POST['qty'] ?? 0);
    // --- AKHIR PERUBAHAN ---
    
    $harga_satuan = 0;

    // --- Validasi Input ---
    if (empty($tipe)) {
        $pesan = "Error: Tipe Transaksi wajib dipilih.";
    } else if (empty($total_transaksi) || $total_transaksi <= 0) {
        $pesan = "Error: Total Uang harus diisi dan lebih dari 0.";
    } else if ($tipe == 'OPERASIONAL' && empty($keterangan)) {
        $pesan = "Error: Keterangan wajib diisi untuk Operasional.";
    } else if (in_array($tipe, ['MODAL', 'PENJUALAN']) && empty($product_id)) {
        $pesan = "Error: Produk wajib dipilih untuk Modal atau Penjualan.";
    } 
    // --- VALIDASI QTY KEMBALI MANUAL ---
    // Jika Qty kosong (jadi 0) atau negatif, akan error
    else if (in_array($tipe, ['MODAL', 'PENJUALAN']) && $qty <= 0) {
        $pesan = "Error: Jumlah (Qty) harus diisi dan lebih dari 0.";
    } 
    // --- AKHIR VALIDASI ---
    else {
        
        // --- PROSES TRANSAKSI DATABASE ---
        $koneksi->begin_transaction();
        
        try {
            if ($qty > 0) {
                $harga_satuan = $total_transaksi / $qty;
            }

            $stmt_transaksi = $koneksi->prepare("INSERT INTO transaksi (tipe, product_id, qty, harga_satuan, total_transaksi, keterangan) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt_transaksi->bind_param("siidss", $tipe, $product_id, $qty, $harga_satuan, $total_transaksi, $keterangan);
            $stmt_transaksi->execute();

            if ($tipe == 'MODAL') {
                $stmt_stok = $koneksi->prepare("UPDATE products SET stok_saat_ini = stok_saat_ini + ? WHERE id = ?");
                $stmt_stok->bind_param("ii", $qty, $product_id);
                $stmt_stok->execute();
                
            } else if ($tipe == 'PENJUALAN') {
                $stmt_stok = $koneksi->prepare("UPDATE products SET stok_saat_ini = stok_saat_ini - ? WHERE id = ?");
                $stmt_stok->bind_param("ii", $qty, $product_id);
                $stmt_stok->execute();
            }

            $koneksi->commit();
            $pesan = "Transaksi '$tipe' berhasil disimpan!";
            
            // Re-fetch data produk setelah update stok
            $products_result = $koneksi->query("SELECT id, nama_produk, stok_saat_ini FROM products ORDER BY nama_produk ASC");
            $products_list = [];
            while($row = $products_result->fetch_assoc()) {
                $products_list[] = $row;
            }

        } catch (Exception $e) {
            $koneksi->rollback();
            $pesan = "Error: Transaksi GAGAL. " . $e->getMessage();
        }
    }
}

$koneksi->close();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Input Transaksi Baru</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

    <div class="container">
        <nav>
            <a href="index.php">Dashboard Keuangan</a>
            <a href="input_data.php" class="active input">Input Transaksi</a>
            <a href="products.php">Kelola Produk</a>
        </nav>

        <h2>Input Transaksi Baru</h2>
        
        <?php if ($pesan): ?>
            <div class="pesan <?php echo strpos($pesan, 'Error') !== false ? 'error' : ''; ?>"><?php echo $pesan; ?></div>
        <?php endif; ?>
        
        <form action="input_data.php" method="POST" id="transaksiForm">
            
            <div class="form-group">
                <label>Tipe Transaksi</label>
                <div class="radio-group">
                    <div class="radio-option">
                        <input type="radio" id="tipe_modal" name="tipe" value="MODAL" required>
                        <label for="tipe_modal">Beli Stok (Modal)</label>
                    </div>
                    <div class="radio-option">
                        <input type="radio" id="tipe_penjualan" name="tipe" value="PENJUALAN">
                        <label for="tipe_penjualan">Jual Stok (Penjualan)</label>
                    </div>
                    <div class="radio-option">
                        <input type="radio" id="tipe_ops" name="tipe" value="OPERASIONAL">
                        <label for="tipe_ops">Pengeluaran (Ops)</label>
                    </div>
                </div>
            </div>
            
            <div id="product_fields" style="display:none;">
                <div class="form-group">
                    <label>Pilih Produk</label>
                    <div class="radio-group product-list">
                        <?php if (empty($products_list)): ?>
                            <p>Belum ada produk. <a href="products.php">Tambah produk dulu</a>.</p>
                        <?php else: ?>
                            <?php foreach ($products_list as $product): ?>
                                <div class="radio-option product">
                                    <input type="radio" id="product_<?php echo $product['id']; ?>" name="product_id" value="<?php echo $product['id']; ?>">
                                    <label for="product_<?php echo $product['id']; ?>">
                                        <?php echo htmlspecialchars($product['nama_produk']); ?>
                                        <small>(Stok: <?php echo $product['stok_saat_ini']; ?>)</small>
                                    </label>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="qty">Jumlah Barang (Qty)</label>
                    <input type="number" id="qty" name="qty" placeholder="Mis: 1, 5, 10...">
                </div>
            </div>

            <div id="common_fields" style="display:none;">
                <div class="form-group">
                    <label id="label_total_uang">Total Uang</label>
                    <input type="number" id="total_transaksi" name="total_transaksi" step="any" required placeholder="0">
                </div>
                
                <div class="form-group">
                    <label for="keterangan">Keterangan (Wajib untuk Operasional)</label>
                    <input type="text" id="keterangan" name="keterangan" placeholder="Mis: Beli dari supplier A, Bensin, dll.">
                </div>
            </div>

            <button type="submit" name="submit_transaksi">Simpan Transaksi</button>
        </form>
    </div>

    <footer class="main-footer">
        Dibuat oleh <strong>Muzakie-ID</strong> &copy; 2025
    </footer>

    <script>
        const tipeRadios = document.querySelectorAll('input[name="tipe"]');
        const productFields = document.getElementById('product_fields');
        const commonFields = document.getElementById('common_fields');
        const labelTotalUang = document.getElementById('label_total_uang');

        function toggleFormFields() {
            const selectedTipe = document.querySelector('input[name="tipe"]:checked');
            
            if (selectedTipe) {
                const tipe = selectedTipe.value;
                commonFields.style.display = 'block';

                if (tipe === 'MODAL' || tipe === 'PENJUALAN') {
                    productFields.style.display = 'block';
                    labelTotalUang.textContent = (tipe === 'MODAL') ? 'Total Uang DIBAYARKAN (Modal)' : 'Total Uang DITERIMA (Penjualan)';
                } else { // OPERASIONAL
                    productFields.style.display = 'none';
                    labelTotalUang.textContent = 'Total Uang DIKELUARKAN (Operasional)';
                }
            } else {
                productFields.style.display = 'none';
                commonFields.style.display = 'none';
            }
        }

        tipeRadios.forEach(radio => {
            radio.addEventListener('click', toggleFormFields);
        });

        toggleFormFields();
    </script>
</body>
</html>