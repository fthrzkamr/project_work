<?php
$menu = $menu ?? '';
$targetFile = '';

switch ($menu) {
    default:
    case '':
    case 'home':
        $targetFile = 'content/home/home.php';
    break;

    // ── MASTER BARANG ──────────────────────────────
    case 'barang':      $targetFile = 'content/barang/barang.php'; break;
    case 'ibarang':     $targetFile = 'content/barang/input.php';  break;
    case 'ebarang':     $targetFile = 'content/barang/edit.php';   break;
    
    // ── INVENTORY ──────────────────────────────────
    case 'inventory':    $targetFile = 'content/inventory/inventory.php'; break;
    case 'einventory':   $targetFile = 'content/inventory/edit.php';      break;

    case 'vbarang':     $targetFile = 'content/barang/view.php';   break;

    // ── SUPPLIER ───────────────────────────────────
    case 'supplier':    $targetFile = 'content/supplier/supplier.php'; break;
    case 'isupplier':   $targetFile = 'content/supplier/input.php';    break;
    case 'esupplier':   $targetFile = 'content/supplier/edit.php';     break;
    case 'vsupplier':   $targetFile = 'content/supplier/view.php';     break;

    // ── OUTLET ─────────────────────────────────────
    case 'outlet':      $targetFile = 'content/outlet/outlet.php'; break;
    case 'ioutlet':     $targetFile = 'content/outlet/input.php';  break;
    case 'eoutlet':     $targetFile = 'content/outlet/edit.php';   break;
    case 'voutlet':     $targetFile = 'content/outlet/view.php';   break;

    // ── BARANG MASUK (Admin Gudang) ────────────────
    case 'barangmasuk':  $targetFile = 'content/barangmasuk/barangmasuk.php'; break;
    case 'ibarangmasuk': $targetFile = 'content/barangmasuk/input.php';       break;
    case 'vbarangmasuk': $targetFile = 'content/barangmasuk/view.php';        break;

    // ── BARANG KELUAR (Admin Gudang) ───────────────
    case 'barangkeluar':  $targetFile = 'content/barangkeluar/barangkeluar.php'; break;
    case 'ibarangkeluar': $targetFile = 'content/barangkeluar/input.php';        break;
    case 'vbarangkeluar': $targetFile = 'content/barangkeluar/view.php';         break;

    // ── TERIMA BARANG (Stock Keeper) ───────────────
    case 'terimabarang':  $targetFile = 'content/terimabarang/terimabarang.php'; break;
    case 'iterimabarang': $targetFile = 'content/terimabarang/input.php';        break;
    case 'vterimabarang': $targetFile = 'content/terimabarang/view.php';         break;

    // ── PEMAKAIAN BARANG (Stock Keeper) ───────────
    case 'pemakaian':  $targetFile = 'content/pemakaian/pemakaian.php'; break;
    case 'ipemakaian': $targetFile = 'content/pemakaian/input.php';     break;
    case 'vpemakaian': $targetFile = 'content/pemakaian/view.php';      break;

    // ── STOK OUTLET ────────────────────────────────
    case 'stokoutlet': $targetFile = 'content/stokoutlet/stokoutlet.php'; break;

    // ── STOCK OPNAME (Staff) ───────────────────────
    case 'stockopname':  $targetFile = 'content/stockopname/stockopname.php'; break;
    case 'istockopname': $targetFile = 'content/stockopname/input.php';       break;
    case 'estockopname': $targetFile = 'content/stockopname/edit.php';        break;
    case 'vstockopname': $targetFile = 'content/stockopname/view.php';        break;

    // ── APPROVAL STOCK OPNAME (SPV) ────────────────
    case 'approvalso':  $targetFile = 'content/approvalso/approvalso.php'; break;
    case 'vapprovalso': $targetFile = 'content/approvalso/view.php';       break;

    // ── LAPORAN ────────────────────────────────────
    case 'laporan':        $targetFile = 'content/laporan/laporan.php';        break;
    case 'laporanstok':    $targetFile = 'content/laporan/stok.php';           break;
    case 'laporanmasuk':   $targetFile = 'content/laporan/masuk.php';          break;
    case 'laporankeluar':  $targetFile = 'content/laporan/keluar.php';         break;
    case 'laporanselisih': $targetFile = 'content/laporan/selisih.php';        break;

    // ── ADMINISTRATOR ──────────────────────────────
    case 'administrator':  $targetFile = 'content/administrator/administrator.php'; break;
    case 'iadministrator': $targetFile = 'content/administrator/input.php';         break;
    case 'eadministrator': $targetFile = 'content/administrator/edit.php';          break;

    // ── MASTER BAGIAN ──────────────────────────────
    case 'bagianmaster':  $targetFile = 'content/bagianmaster/bagianmaster.php'; break;
    case 'ibagianmaster': $targetFile = 'content/bagianmaster/input.php';        break;
    case 'ebagianmaster': $targetFile = 'content/bagianmaster/edit.php';         break;

    // ── HAK AKSES ──────────────────────────────────
    case 'hakakses': $targetFile = 'content/hakakses/hakakses.php'; break;

    // ── ACCOUNT ────────────────────────────────────
    case 'account': $targetFile = 'content/account/account.php'; break;
}

if ($targetFile !== '') {
    if (file_exists($targetFile)) {
        require_once($targetFile);
    } else {
        require_once('content/under_development.php');
    }
}
