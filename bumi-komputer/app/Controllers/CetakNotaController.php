<?php
require_once 'app/models/Transaksi.php';

class CetakNotaController
{
    public function cetak()
    {
        if (!isset($_GET['id'])) {
            die("ID transaksi tidak ditemukan.");
        }

        $id = (int) $_GET['id'];
        $transaksi = new Transaksi();

        // PAKAI getDetailTransaksi yang mengembalikan main + items
        $data = $transaksi->getDetailTransaksi($id);

        if (!$data || empty($data['items'])) {
            die("Data transaksi tidak ditemukan atau tidak ada item.");
        }

        // data sekarang: ['main' => ..., 'items' => [...]]
        require 'app/views/cetak_nota.php';
    }
}
