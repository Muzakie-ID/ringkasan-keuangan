<?php
// index.php (Dashboard)
include 'koneksi.php';

// Tentukan periode filter (untuk ringkasan UANG)
$periode = $_GET['periode'] ?? 'semua';
$where_clause_uang = ''; // Filter untuk laporan keuangan (uang)
$filter_tanggal_sql = ''; 

switch ($periode) {
    case 'minggu_ini':
        $where_clause_uang = "WHERE tanggal_input >= CURDATE() - INTERVAL 7 DAY";
        $filter_tanggal_sql = "AND tanggal_input >= CURDATE() - INTERVAL 7 DAY";
        break;
    case 'bulan_ini':
        $where_clause_uang = "WHERE MONTH(tanggal_input) = MONTH(CURDATE()) AND YEAR(tanggal_input) = YEAR(CURDATE())";
        $filter_tanggal_sql = "AND MONTH(tanggal_input) = MONTH(CURDATE()) AND YEAR(tanggal_input) = YEAR(CURDATE())";
        break;
    default:
        $where_clause_uang = '';
        $filter_tanggal_sql = '';
        break;
}

// --- Query untuk Ringkasan KEUANGAN (Pakai Filter Tanggal) ---
$sql_total_jual = "SELECT SUM(jumlah) as total FROM transaksi WHERE tipe = 'MASUK' $filter_tanggal_sql";
$total_jual = $koneksi->query($sql_total_jual)->fetch_assoc()['total'] ?? 0;

$sql_total_modal = "SELECT SUM(jumlah) as total FROM transaksi WHERE tipe = 'MODAL' $filter_tanggal_sql";
$total_modal = $koneksi->query($sql_total_modal)->fetch_assoc()['total'] ?? 0;

$sql_total_keluar = "SELECT SUM(jumlah) as total FROM transaksi WHERE tipe = 'OPERASIONAL' $filter_tanggal_sql";
$total_keluar = $koneksi->query($sql_total_keluar)->fetch_assoc()['total'] ?? 0;

$total_keuntungan_bersih = ($total_jual - $total_modal - $total_keluar);


// --- Query untuk SISA STOK (TIDAK PAKAI Filter Tanggal) ---
// Stok = Total Beli (MODAL) - Total Jual (MASUK) dari awal
$sql_stok_beli = "SELECT SUM(qty) as total FROM transaksi WHERE tipe = 'MODAL'";
$stok_beli = $koneksi->query($sql_stok_beli)->fetch_assoc()['total'] ?? 0;

$sql_stok_jual = "SELECT SUM(qty) as total FROM transaksi WHERE tipe = 'MASUK'";
$stok_jual = $koneksi->query($sql_stok_jual)->fetch_assoc()['total'] ?? 0;

$sisa_stok = $stok_beli - $stok_jual;


// --- Query untuk Rincian Tabel (Pakai Filter Tanggal) ---
$sql_rincian = "SELECT * FROM transaksi $where_clause_uang ORDER BY tanggal_input DESC";
$result_rincian = $koneksi->query($sql_rincian);

$koneksi->close();

function format_rupiah($angka) {
    return 'Rp ' . number_format($angka, 0, ',', '.');
}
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
            <a href="input_data.php" class="input">Input Data Baru</a>
            <a href="index.php?periode=minggu_ini" class="<?php echo ($periode == 'minggu_ini') ? 'active' : ''; ?>">Minggu Ini</a>
            <a href="index.php?periode=bulan_ini" class="<?php echo ($periode == 'bulan_ini') ? 'active' : ''; ?>">Bulan Ini</a>
            <a href="index.php?periode=semua" class="<?php echo ($periode == 'semua') ? 'active' : ''; ?>">Semua Data</a>
        </nav>

        <div class="summary">
             <div class="card stok">
                <h3>Sisa Stok Saat Ini</h3>
                <p><?php echo $sisa_stok; ?> Pcs</p>
                <small>(Total Beli - Total Jual)</small>
            </div>
        </div>

        <h2>Ringkasan Keuangan (Periode: <?php echo ucwords(str_replace('_', ' ', $periode)); ?>)</h2>
        
        <div class="summary">
            <div class="card">
                <h3>Total Penjualan</h3>
                <p><?php echo format_rupiah($total_jual); ?></p>
            </div>
            <div class="card">
                <h3>Total Modal Stok</h3>
                <p><?php echo format_rupiah($total_modal); ?></p>
            </div>
            <div class="card">
                <h3>Total Operasional</h3>
                <p><?php echo format_rupiah($total_keluar); ?></p>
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

        <h2>Rincian Transaksi (Periode: <?php echo ucwords(str_replace('_', ' ', $periode)); ?>)</h2>
        
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Tipe</th>
                        <th>Keterangan</th>
                        <th>Qty (Barang)</th>
                        <th>Jumlah (Rp)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($row = $result_rincian->fetch_assoc()): ?>
                        <?php
                            $class = '';
                            $prefix = '';
                            if ($row['tipe'] == 'MASUK') { $class = 'tipe-masuk'; $prefix = '+'; }
                            if ($row['tipe'] == 'MODAL') { $class = 'tipe-modal'; $prefix = '-'; }
                            if ($row['tipe'] == 'OPERASIONAL') { $class = 'tipe-operasional'; $prefix = '-'; }
                        ?>
                    <tr>
                        <td data-label="Tanggal"><?php echo date('d M Y, H:i', strtotime($row['tanggal_input'])); ?></td>
                        <td data-label="Tipe" class="<?php echo $class; ?>"><b><?php echo $row['tipe']; ?></b></td>
                        <td data-label="Keterangan"><?php echo htmlspecialchars($row['keterangan']); ?></td>
                        
                        <td data-label="Qty (Barang)">
                            <?php 
                                if ($row['tipe'] == 'MODAL') echo '+ ' . $row['qty'];
                                else if ($row['tipe'] == 'MASUK') echo '- ' . $row['qty'];
                                else echo '0';
                            ?>
                        </td>
                        
                        <td data-label="Jumlah (Rp)" class="<?php echo $class; ?>">
                            <?php echo $prefix . format_rupiah($row['jumlah']); ?>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                    <?php if ($result_rincian->num_rows == 0): ?>
                        <tr><td colspan="5">Tidak ada data transaksi pada periode ini.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div> </div>

</body>
</html>

