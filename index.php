<?php
// index.php (Versi Inventory Dashboard - 3 Tabel Terpisah - FIX)
include 'koneksi.php';

// Fungsi helper untuk format Rupiah
function format_rupiah($angka) {
    // Tambahkan pengecekan null untuk keamanan
    if ($angka === null) {
        return 'Rp 0';
    }
    return 'Rp ' . number_format($angka, 0, ',', '.');
}

// --- 1. LOGIKA FILTER TANGGAL ---
$periode = $_GET['periode'] ?? 'semua';
$where_tanggal = ''; // Ini akan menyimpan kondisi SQL untuk tanggal

switch ($periode) {
    case 'minggu_ini':
        $where_tanggal = "tanggal >= CURDATE() - INTERVAL 7 DAY";
        break;
    case 'bulan_ini':
        $where_tanggal = "MONTH(tanggal) = MONTH(CURDATE()) AND YEAR(tanggal) = YEAR(CURDATE())";
        break;
    case 'semua':
    default:
        $where_tanggal = ''; // Tidak ada filter
        break;
}

// Variabel untuk ditambahkan ke query
$filter_sql_ringkasan = ($where_tanggal ? "AND " . $where_tanggal : "");
$filter_sql_rincian = ($where_tanggal ? "AND t." . $where_tanggal : "");


// --- 2. QUERY UNTUK KARTU RINGKASAN (Berdasarkan Filter Tanggal) ---
$total_penjualan = $koneksi->query("SELECT SUM(total_transaksi) as total FROM transaksi WHERE tipe = 'PENJUALAN' $filter_sql_ringkasan")->fetch_assoc()['total'] ?? 0;
$total_modal = $koneksi->query("SELECT SUM(total_transaksi) as total FROM transaksi WHERE tipe = 'MODAL' $filter_sql_ringkasan")->fetch_assoc()['total'] ?? 0;
$total_operasional = $koneksi->query("SELECT SUM(total_transaksi) as total FROM transaksi WHERE tipe = 'OPERASIONAL' $filter_sql_ringkasan")->fetch_assoc()['total'] ?? 0;

$total_keuntungan_bersih = $total_penjualan - $total_modal - $total_operasional;

// --- 3. QUERY DAFTAR STOK (TIDAK terpengaruh filter tanggal) ---
$result_stok = $koneksi->query("SELECT nama_produk, stok_saat_ini FROM products ORDER BY nama_produk ASC");

// --- 4. QUERY RINCIAN TRANSAKSI (3 QUERY TERPISAH) ---

// Query untuk MODAL
$sql_modal = "SELECT t.*, p.nama_produk 
              FROM transaksi t 
              LEFT JOIN products p ON t.product_id = p.id 
              WHERE t.tipe = 'MODAL' $filter_sql_rincian
              ORDER BY t.tanggal DESC";
$result_modal = $koneksi->query($sql_modal);

// Query untuk PENJUALAN
$sql_penjualan = "SELECT t.*, p.nama_produk 
                  FROM transaksi t 
                  LEFT JOIN products p ON t.product_id = p.id 
                  WHERE t.tipe = 'PENJUALAN' $filter_sql_rincian
                  ORDER BY t.tanggal DESC";
$result_penjualan = $koneksi->query($sql_penjualan);

// Query untuk OPERASIONAL
$sql_operasional = "SELECT * FROM transaksi t
                    WHERE t.tipe = 'OPERASIONAL' $filter_sql_rincian
                    ORDER BY t.tanggal DESC";
$result_operasional = $koneksi->query($sql_operasional);

$koneksi->close();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Keuangan</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

    <div class="container">
        <nav>
            <a href="index.php" class="active">Dashboard Keuangan</a>
            <a href="input_data.php" class="input">Input Transaksi</a>
            <a href="products.php">Kelola Produk</a>
        </nav>

        <nav>
            <a href="index.php?periode=minggu_ini" class="<?php echo ($periode == 'minggu_ini') ? 'active' : ''; ?>">Minggu Ini</a>
            <a href="index.php?periode=bulan_ini" class="<?php echo ($periode == 'bulan_ini') ? 'active' : ''; ?>">Bulan Ini</a>
            <a href="index.php?periode=semua" class="<?php echo ($periode == 'semua') ? 'active' : ''; ?>">Semua Data</a>
        </nav>
        
        <h2>Daftar Stok Saat Ini</h2>
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>Nama Produk</th>
                        <th>Sisa Stok</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($result_stok->num_rows == 0): ?>
                        <tr><td colspan="2">Belum ada produk. <a href="products.php">Tambah produk</a>.</td></tr>
                    <?php endif; ?>
                    <?php while($row = $result_stok->fetch_assoc()): ?>
                        <tr>
                            <td data-label="Produk"><strong><?php echo htmlspecialchars($row['nama_produk']); ?></strong></td>
                            <td data-label="Stok" style="font-weight: bold;"><?php echo $row['stok_saat_ini']; ?> Pcs</td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>

        <hr style="margin: 30px 0;">

        <h2>Ringkasan Keuangan (Periode: <?php echo ucwords(str_replace('_', ' ', $periode)); ?>)</h2>
        <div class="summary">
            <div class="card">
                <h3>Total Penjualan</h3>
                <p><?php echo format_rupiah($total_penjualan); ?></p>
            </div>
            <div class="card">
                <h3>Total Modal (Stok)</h3>
                <p><?php echo format_rupiah($total_modal); ?></p>
            </div>
            <div class="card">
                <h3>Total Operasional</h3>
                <p><?php echo format_rupiah($total_operasional); ?></p>
            </div>
            <div class="card">
                <h3>Keuntungan BERSIH</h3>
                <p class="<?php echo ($total_keuntungan_bersih >= 0) ? 'profit' : 'loss'; ?>">
                    <?php echo format_rupiah($total_keuntungan_bersih); ?>
                </p>
                <small>(Jual - Modal - Ops)</small>
            </div>
        </div>

        <hr style="margin: 30px 0;">

        <h2>Rincian Modal (Beli Stok)</h2>
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Produk</th>
                        <th>Qty</th>
                        <th>Harga Satuan</th>
                        <th>Total Modal</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($result_modal->num_rows == 0): ?>
                        <tr><td colspan="5">Tidak ada data pembelian modal pada periode ini.</td></tr>
                    <?php endif; ?>
                    <?php while($row = $result_modal->fetch_assoc()): ?>
                        <tr>
                            <td data-label="Tanggal"><?php echo date('d M Y, H:i', strtotime($row['tanggal'])); ?></td>
                            <td data-label="Produk"><?php echo htmlspecialchars($row['nama_produk']); ?></td>
                            <td data-label="Qty">+ <?php echo $row['qty']; ?></td>
                            <td data-label="Harga Satuan"><?php echo format_rupiah($row['harga_satuan']); ?></td>
                            <td data-label="Total" class="tipe-modal">- <?php echo format_rupiah($row['total_transaksi']); ?></td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>

        <h2 style="margin-top: 30px;">Rincian Penjualan</h2>
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Produk</th>
                        <th>Qty</th>
                        <th>Harga Satuan</th>
                        <th>Total Penjualan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($result_penjualan->num_rows == 0): ?>
                        <tr><td colspan="5">Tidak ada data penjualan pada periode ini.</td></tr>
                    <?php endif; ?>
                    <?php while($row = $result_penjualan->fetch_assoc()): ?>
                        <tr>
                            <td data-label="Tanggal"><?php echo date('d M Y, H:i', strtotime($row['tanggal'])); ?></td>
                            <td data-label="Produk"><?php echo htmlspecialchars($row['nama_produk']); ?></td>
                            <td data-label="Qty">- <?php echo $row['qty']; ?></td>
                            <td data-label="Harga Satuan"><?php echo format_rupiah($row['harga_satuan']); ?></td>
                            <td data-label="Total" class="tipe-masuk">+ <?php echo format_rupiah($row['total_transaksi']); ?></td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>

        <h2 style="margin-top: 30px;">Rincian Pengeluaran (Operasional)</h2>
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Keterangan</th>
                        <th>Jumlah</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($result_operasional->num_rows == 0): ?>
                        <tr><td colspan="3">Tidak ada data operasional pada periode ini.</td></tr>
                    <?php endif; ?>
                    <?php while($row = $result_operasional->fetch_assoc()): ?>
                        <tr>
                            <td data-label="Tanggal"><?php echo date('d M Y, H:i', strtotime($row['tanggal'])); ?></td>
                            <td data-label="Keterangan"><?php echo htmlspecialchars($row['keterangan']); ?></td>
                            
                            <td data-label="Jumlah" class="tipe-operasional">- <?php echo format_rupiah($row['total_transaksi']); ?></td>
                            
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