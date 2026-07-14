<?php
if (!canDo('barangkeluar', 'view')) {
    echo "<div class='p-4 text-red-600 bg-red-50 border border-red-200 rounded-xl text-sm'>Anda tidak memiliki akses untuk melihat barang keluar.</div>";
    exit;
}

global $conn, $sistem;

$id_role   = $_SESSION['id_role'] ?? 0;
$outlet_id = $_SESSION['outlet_id'] ?? null;

// POST Handler untuk ACC/Validasi (Setujui/Tolak) oleh Admin & Stock Keeper
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && in_array($_POST['action'], ['approve', 'reject'])) {
    if (!in_array($id_role, [1, 2, 3])) {
        $_SESSION['flash_error'] = "Anda tidak memiliki akses untuk melakukan tindakan ini!";
        header("Location: $sistem/barangkeluar");
        exit;
    }

    $id_keluar = (int)($_POST['id_keluar'] ?? 0);
    $action    = $_POST['action'];

    try {
        $conn->beginTransaction();

        // Ambil data detail untuk verifikasi
        $getBk = $conn->prepare("SELECT id_barang, qty, status, id_outlet FROM barang_keluar WHERE id_keluar = ? FOR UPDATE");
        $getBk->execute([$id_keluar]);
        $bk = $getBk->fetch();

        if (!$bk) {
            throw new Exception("Data transaksi tidak ditemukan!");
        }

        if ($bk['status'] !== 'Pending') {
            throw new Exception("Status transaksi sudah diproses ({$bk['status']})!");
        }

        if ($action === 'approve') {
            // Update status ke Diterima (Memicu trigger trg_terima_barang untuk menambah stok_outlet)
            $stmt = $conn->prepare("UPDATE barang_keluar SET status = 'Diterima' WHERE id_keluar = ?");
            $stmt->execute([$id_keluar]);

            writeAuditLog('UPDATE', 'barang_keluar', $id_keluar, "Menyetujui (ACC) pengiriman barang keluar ID: $id_keluar sebanyak {$bk['qty']}");
            $_SESSION['flash_success'] = "Tindakan berhasil! Permintaan order barang telah disetujui.";
        } else if ($action === 'reject') {
            // Update status ke Ditolak
            $stmt = $conn->prepare("UPDATE barang_keluar SET status = 'Ditolak' WHERE id_keluar = ?");
            $stmt->execute([$id_keluar]);

            // Kembalikan stok ke inventory gudang
            $upInv = $conn->prepare("UPDATE inventory SET stok = stok + ? WHERE id_barang = ?");
            $upInv->execute([$bk['qty'], $bk['id_barang']]);

            writeAuditLog('UPDATE', 'barang_keluar', $id_keluar, "Menolak pengiriman barang keluar ID: $id_keluar. Stok dikembalikan.");
            $_SESSION['flash_success'] = "Tindakan berhasil! Permintaan order barang telah ditolak dan stok dikembalikan.";
        }

        $conn->commit();
    } catch (Exception $e) {
        if ($conn->inTransaction()) {
            $conn->rollBack();
        }
        $_SESSION['flash_error'] = "Gagal memproses: " . $e->getMessage();
    }

    header("Location: $sistem/barangkeluar");
    exit;
}

// Fetch list dengan filter peranan
try {
    if (in_array($id_role, [1, 2, 3])) {
        // Admin / Stock Keeper dapat melihat seluruh riwayat / permintaan
        $keluarList = $conn->query("
            SELECT bk.*, b.nama_barang, b.barcode, b.satuan, o.nama_outlet, u.nama as nama_admin
            FROM barang_keluar bk
            JOIN barang b ON bk.id_barang = b.id_barang
            LEFT JOIN outlet o ON bk.id_outlet = o.id_outlet
            LEFT JOIN users u ON bk.id_user = u.id_user
            ORDER BY bk.id_keluar DESC
        ")->fetchAll();
    } else {
        // Staff hanya melihat dari outletnya sendiri
        $stmt = $conn->prepare("
            SELECT bk.*, b.nama_barang, b.barcode, b.satuan, o.nama_outlet, u.nama as nama_admin
            FROM barang_keluar bk
            JOIN barang b ON bk.id_barang = b.id_barang
            LEFT JOIN outlet o ON bk.id_outlet = o.id_outlet
            LEFT JOIN users u ON bk.id_user = u.id_user
            WHERE bk.id_outlet = ?
            ORDER BY bk.id_keluar DESC
        ");
        $stmt->execute([$outlet_id]);
        $keluarList = $stmt->fetchAll();
    }
} catch (Exception $e) {
    $keluarList = [];
}
?>

<div class="fade-up space-y-5">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold text-slate-800">Distribusi ke Outlet</h1>
            <p class="text-slate-500 text-sm mt-0.5">Daftar pengiriman barang keluar dari gudang pusat ke outlet.</p>
        </div>
        <div class="flex items-center gap-2">
            <?php if (canDo('barangkeluar', 'create') || $id_role === 4): ?>
            <a href="<?= $sistem ?>/barangkeluar/i" class="inline-flex items-center justify-center gap-2 bg-indigo-600 hover:bg-indigo-700 text-white px-4 py-2.5 rounded-xl text-sm font-semibold transition-colors shadow-sm">
                <i class="fa-solid fa-plus text-xs"></i> Buat Permintaan Order
            </a>
            <?php endif; ?>
        </div>
    </div>

    <!-- Flash Message -->
    <?php if (!empty($_SESSION['flash_success'])): ?>
    <div class="flex items-center gap-3 bg-emerald-50 border border-emerald-200 text-emerald-700 rounded-xl px-4 py-3 text-sm">
        <i class="fa-solid fa-circle-check text-emerald-500 flex-shrink-0"></i>
        <span><?= $_SESSION['flash_success'] ?></span>
    </div>
    <?php unset($_SESSION['flash_success']); endif; ?>

    <?php if (!empty($_SESSION['flash_error'])): ?>
    <div class="flex items-center gap-3 bg-red-50 border border-red-200 text-red-700 rounded-xl px-4 py-3 text-sm">
        <i class="fa-solid fa-circle-xmark text-red-500 flex-shrink-0"></i>
        <span><?= $_SESSION['flash_error'] ?></span>
    </div>
    <?php unset($_SESSION['flash_error']); endif; ?>

    <!-- Table Card -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="p-4 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="relative w-full sm:w-96">
                <i class="fa-solid fa-search absolute left-4 top-1/2 -translate-y-1/2 text-slate-400"></i>
                <input type="text" id="searchInput" placeholder="Cari nama barang, outlet, atau tanggal..."
                       class="w-full pl-11 pr-4 py-2 text-sm border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-400 transition-all bg-slate-50">
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left" id="tblKeluar">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200">
                        <th class="px-5 py-3 text-[11px] font-bold text-slate-500 uppercase tracking-wider w-12 text-center">No.</th>
                        <th class="px-5 py-3 text-[11px] font-bold text-slate-500 uppercase tracking-wider">Tgl / Tujuan</th>
                        <th class="px-5 py-3 text-[11px] font-bold text-slate-500 uppercase tracking-wider">Item Barang</th>
                        <th class="px-5 py-3 text-right text-[11px] font-bold text-slate-500 uppercase tracking-wider">Jumlah Kirim</th>
                        <th class="px-5 py-3 text-center text-[11px] font-bold text-slate-500 uppercase tracking-wider">Status</th>
                        <th class="px-5 py-3 text-center text-[11px] font-bold text-slate-500 uppercase tracking-wider w-40">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($keluarList)): ?>
                    <tr>
                        <td colspan="6" class="px-5 py-12 text-center text-slate-400 text-sm">
                             <i class="fa-solid fa-truck-fast text-3xl mb-2 block text-slate-200"></i>
                             Belum ada riwayat permintaan atau pengiriman barang.
                        </td>
                    </tr>
                    <?php else: ?>
                    <?php $no = 1; foreach ($keluarList as $row): 
                        $statusColor = 'slate';
                        $statusIcon  = 'clock';
                        if ($row['status'] === 'Diterima') {
                            $statusColor = 'emerald';
                            $statusIcon  = 'check-double';
                        } elseif ($row['status'] === 'Ditolak') {
                            $statusColor = 'rose';
                            $statusIcon  = 'circle-xmark';
                        } elseif ($row['status'] === 'Dikembalikan') {
                            $statusColor = 'amber';
                            $statusIcon  = 'arrow-rotate-left';
                        }
                    ?>
                    <tr class="hover:bg-slate-50/50 transition-colors bk-row" 
                        data-search="<?= strtolower($row['nama_barang'].' '.$row['nama_outlet'].' '.$row['tanggal']) ?>">
                        
                        <td class="px-5 py-3.5 text-center text-sm font-semibold text-slate-500 font-mono"><?= $no++ ?></td>

                        <td class="px-5 py-3.5">
                            <p class="text-sm font-bold text-slate-800"><?= date('d M Y', strtotime($row['tanggal'])) ?></p>
                            <p class="text-[11px] font-medium text-slate-500 mt-0.5">Ke: <span class="text-indigo-600 font-bold"><?= sanitize($row['nama_outlet'] ?: 'Tanpa Outlet') ?></span></p>
                        </td>

                        <td class="px-5 py-3.5">
                            <p class="text-sm font-semibold text-slate-800"><?= sanitize($row['nama_barang']) ?></p>
                            <?php if ($row['barcode']): ?>
                            <span class="bg-slate-100 text-slate-500 px-1.5 py-0.5 rounded font-mono text-[10px] mt-0.5 inline-block">
                                <i class="fa-solid fa-barcode mr-1 text-[9px]"></i><?= $row['barcode'] ?>
                            </span>
                            <?php endif; ?>
                        </td>

                        <td class="px-5 py-3.5 text-right">
                            <p class="text-sm font-bold text-rose-600">-<?= number_format($row['qty'], 0, ',', '.') ?></p>
                            <p class="text-[10px] text-slate-400 font-medium uppercase"><?= sanitize($row['satuan']) ?></p>
                        </td>

                        <td class="px-5 py-3.5 text-center">
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded bg-<?= $statusColor ?>-50 text-<?= $statusColor ?>-700 border border-<?= $statusColor ?>-200 text-xs font-semibold">
                                <i class="fa-solid fa-<?= $statusIcon ?>"></i> <?= sanitize($row['status']) ?>
                            </span>
                        </td>

                        <td class="px-5 py-3.5 text-center">
                            <?php if ($row['status'] === 'Pending' && in_array($id_role, [1, 2, 3])): ?>
                            <div class="flex items-center justify-center gap-2">
                                <form method="POST" action="" class="inline-block" onsubmit="return confirm('Apakah Anda yakin ingin MENYETUJUI permintaan order barang ini?')">
                                    <input type="hidden" name="action" value="approve">
                                    <input type="hidden" name="id_keluar" value="<?= $row['id_keluar'] ?>">
                                    <button type="submit" class="bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold px-2.5 py-1.5 rounded-lg transition-colors flex items-center gap-1 shadow-sm">
                                        <i class="fa-solid fa-check text-[10px]"></i> ACC
                                    </button>
                                </form>
                                <form method="POST" action="" class="inline-block" onsubmit="return confirm('Apakah Anda yakin ingin MENOLAK permintaan order barang ini?')">
                                    <input type="hidden" name="action" value="reject">
                                    <input type="hidden" name="id_keluar" value="<?= $row['id_keluar'] ?>">
                                    <button type="submit" class="bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold px-2.5 py-1.5 rounded-lg transition-colors flex items-center gap-1 shadow-sm">
                                        <i class="fa-solid fa-xmark text-[10px]"></i> Tolak
                                    </button>
                                </form>
                            </div>
                            <?php else: ?>
                            <span class="text-xs text-slate-400 font-medium">—</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
document.getElementById('searchInput').addEventListener('keyup', function() {
    let filter = this.value.toLowerCase();
    let rows = document.querySelectorAll('.bk-row');
    rows.forEach(row => {
        if (row.getAttribute('data-search').includes(filter)) {
            row.style.display = '';
        } else {
            row.style.display = 'none';
        }
    });
});
</script>