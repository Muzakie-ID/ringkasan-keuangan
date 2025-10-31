<?php
// products.php (Versi CRUD Lengkap)
include 'koneksi.php';

$pesan = '';
$mode_edit = false; // Status untuk menampilkan form edit
$edit_data = null;  // Data produk yang akan diedit

// --- 1. PROSES HAPUS (DELETE) ---
// Aturan: Hanya boleh hapus jika stok = 0
if (isset($_GET['hapus'])) {
    $id_hapus = (int)$_GET['hapus'];
    
    // Cek stok dulu
    $stmt_cek = $koneksi->prepare("SELECT stok_saat_ini FROM products WHERE id = ?");
    $stmt_cek->bind_param("i", $id_hapus);
    $stmt_cek->execute();
    $result_cek = $stmt_cek->get_result();
    
    if ($result_cek->num_rows > 0) {
        $stok = $result_cek->fetch_assoc()['stok_saat_ini'];
        
        if ($stok == 0) {
            // Stok 0, boleh hapus
            $stmt_hapus = $koneksi->prepare("DELETE FROM products WHERE id = ?");
            $stmt_hapus->bind_param("i", $id_hapus);
            if ($stmt_hapus->execute()) {
                $pesan = "Produk berhasil dihapus.";
            } else {
                $pesan = "Error saat menghapus: " . $stmt_hapus->error;
            }
            $stmt_hapus->close();
        } else {
            // Stok masih ada, tidak boleh hapus
            $pesan = "Error: Produk tidak bisa dihapus karena stok masih ada ($stok Pcs). Harap jual/habiskan stok dulu.";
        }
    }
    $stmt_cek->close();
}

// --- 2. PROSES UPDATE (NAMA PRODUK) ---
if (isset($_POST['update_produk'])) {
    $id_update = (int)$_POST['id_produk'];
    $nama_baru = $_POST['nama_produk'];

    // Cek duplikat (pastikan nama baru tidak sama dengan nama produk LAIN)
    $stmt_cek = $koneksi->prepare("SELECT id FROM products WHERE nama_produk = ? AND id != ?");
    $stmt_cek->bind_param("si", $nama_baru, $id_update);
    $stmt_cek->execute();
    $result_cek = $stmt_cek->get_result();
    
    if ($result_cek->num_rows > 0) {
        $pesan = "Error: Nama produk '$nama_baru' sudah digunakan oleh produk lain.";
    } else {
        // Update nama
        $stmt_update = $koneksi->prepare("UPDATE products SET nama_produk = ? WHERE id = ?");
        $stmt_update->bind_param("si", $nama_baru, $id_update);
        if ($stmt_update->execute()) {
            $pesan = "Nama produk berhasil di-update.";
        } else {
            $pesan = "Error: " . $stmt_update->error;
        }
        $stmt_update->close();
    }
    $stmt_cek->close();
}

// --- 3. PROSES TAMBAH PRODUK BARU (CREATE) ---
if (isset($_POST['submit_produk'])) {
    $nama_produk = $_POST['nama_produk'];
    $stok_awal = (int)$_POST['stok_awal'];

    if (!empty($nama_produk)) {
        // Cek dulu apa produk sudah ada
        $stmt_cek = $koneksi->prepare("SELECT id FROM products WHERE nama_produk = ?");
        $stmt_cek->bind_param("s", $nama_produk);
        $stmt_cek->execute();
        $result_cek = $stmt_cek->get_result();
        
        if ($result_cek->num_rows > 0) {
            $pesan = "Error: Produk dengan nama '$nama_produk' sudah ada!";
        } else {
            // Insert produk baru
            $stmt = $koneksi->prepare("INSERT INTO products (nama_produk, stok_saat_ini) VALUES (?, ?)");
            $stmt->bind_param("si", $nama_produk, $stok_awal);
            if ($stmt->execute()) {
                $pesan = "Produk baru '$nama_produk' berhasil ditambahkan.";
            } else {
                $pesan = "Error: " . $stmt->error;
            }
            $stmt->close();
        }
        $stmt_cek->close();
    } else {
        $pesan = "Error: Nama produk tidak boleh kosong.";
    }
}

// --- 4. PERSIAPAN FORM EDIT (READ for UPDATE) ---
if (isset($_GET['edit'])) {
    $mode_edit = true;
    $id_edit = (int)$_GET['edit'];
    
    // Ambil data terbaru dari DB
    $stmt_edit = $koneksi->prepare("SELECT id, nama_produk, stok_saat_ini FROM products WHERE id = ?");
    $stmt_edit->bind_param("i", $id_edit);
    $stmt_edit->execute();
    $edit_data = $stmt_edit->get_result()->fetch_assoc();
    $stmt_edit->close();
    
    if (!$edit_data) {
        // Jika ID tidak ditemukan, batalkan mode edit
        $mode_edit = false;
        $pesan = "Error: Produk untuk diedit tidak ditemukan.";
    }
}

// --- 5. AMBIL DATA UNTUK TABEL (READ) ---
$result_products = $koneksi->query("SELECT * FROM products ORDER BY nama_produk ASC");

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Produk & Stok</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

    <div class="container">
        <nav>
            <a href="index.php">Dashboard Keuangan</a>
            <a href="input_data.php" class="input">Input Transaksi</a>
            <a href="products.php" class="active">Kelola Produk</a>
        </nav>

        <?php if ($pesan): ?>
            <div class="pesan <?php echo strpos($pesan, 'Error') !== false ? 'error' : ''; ?>"><?php echo $pesan; ?></div>
        <?php endif; ?>

        <?php if ($mode_edit && $edit_data): ?>
            
            <h2>Edit Produk: <?php echo htmlspecialchars($edit_data['nama_produk']); ?></h2>
            <form action="products.php" method="POST" class="form-domain">
                <input type="hidden" name="id_produk" value="<?php echo $edit_data['id']; ?>">
                
                <div class="form-group">
                    <label for="nama_produk">Nama Produk Baru</label>
                    <input type="text" id="nama_produk" name="nama_produk" value="<?php echo htmlspecialchars($edit_data['nama_produk']); ?>" required>
                </div>
                <div class="form-group">
                    <label>Stok Saat Ini</label>
                    <input type="text" value="<?php echo $edit_data['stok_saat_ini']; ?> Pcs" disabled>
                    <small>*Stok hanya bisa diubah melalui halaman "Input Transaksi".</small>
                </div>
                <div class="form-group full-width">
                    <button type="submit" name="update_produk">Update Nama Produk</button>
                    <a href="products.php" class="btn-batal">Batal Edit</a>
                </div>
            </form>

        <?php else: ?>
            
            <h2>Tambah Produk Baru</h2>
            <p>Daftarkan semua barang yang ingin Anda lacak stoknya di sini.</p>
            <br>
            <form action="products.php" method="POST" class="form-domain">
                <div class="form-group">
                    <label for="nama_produk">Nama Produk</label>
                    <input type="text" id="nama_produk" name="nama_produk" placeholder="Mis: LCD KW" required>
                </div>
                <div class="form-group">
                    <label for="stok_awal">Stok Awal (Opsional)</label>
                    <input type="number" id="stok_awal" name="stok_awal" value="0" placeholder="Jumlah stok yang ada sekarang">
                </div>
                <div class="form-group full-width">
                    <button type="submit" name="submit_produk">Simpan Produk Baru</button>
                </div>
            </form>

        <?php endif; ?>

        <hr style="margin: 30px 0;">

        <h2>Daftar Stok Produk Saat Ini</h2>
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nama Produk</th>
                        <th>Sisa Stok</th>
                        <th>Aksi</th> </tr>
                </thead>
                <tbody>
                    <?php if ($result_products->num_rows == 0): ?>
                        <tr>
                            <td colspan="4">Belum ada produk. Silakan isi form di atas.</td>
                        </tr>
                    <?php endif; ?>
                    
                    <?php while($row = $result_products->fetch_assoc()): ?>
                        <tr>
                            <td data-label="ID"><?php echo $row['id']; ?></td>
                            <td data-label="Nama Produk">
                                <strong><?php echo htmlspecialchars($row['nama_produk']); ?></strong>
                            </td>
                            <td data-label="Sisa Stok" style="font-size: 1.2rem; font-weight: bold;">
                                <?php echo $row['stok_saat_ini']; ?> Pcs
                            </td>
                            <td data-label="Aksi">
                                <a href="products.php?edit=<?php echo $row['id']; ?>" class="btn-aksi btn-edit">Edit</a>
                                
                                <?php if ($row['stok_saat_ini'] == 0): ?>
                                    <a href="products.php?hapus=<?php echo $row['id']; ?>" class="btn-aksi btn-hapus" onclick="return confirm('Yakin ingin menghapus produk <?php echo htmlspecialchars($row['nama_produk']); ?>?')">Hapus</a>
                                <?php else: ?>
                                    <span class="btn-aksi btn-disabled" title="Stok harus 0 untuk bisa dihapus">Hapus</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div> <footer class="main-footer">
        Dibuat oleh <strong>Muzakie-ID</strong> &copy; 2025
    </footer>
    
</body>
</html>

<?php
$koneksi->close();
?>