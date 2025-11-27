<?php
require_once 'config/database.php';

use CodeIgniter\Model;

class Transaksi
{
    private $conn;

    protected $table = 'transaksi';
    protected $primaryKey = 'id_transaksi';

    public function __construct()
    {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    public function tampilkanSemuaTransaksi()
    {
        $sql = "
        SELECT 
            id_group,
            MIN(t.id_transaksi) AS id_transaksi,
            p.nama AS nama_pelanggan,
            GROUP_CONCAT(b.nama ORDER BY t.id_transaksi SEPARATOR ', ') AS nama_barang,
            SUM(t.jumlah) AS total_jumlah,
            SUM(t.total_harga) AS total_harga,
            t.tanggal
        FROM transaksi t
        JOIN barang b ON t.kode_barang = b.kode_barang
        JOIN pelanggan p ON t.id_pelanggan = p.id_pelanggan
        GROUP BY t.id_group
        ORDER BY id_transaksi ASC
    ";


        $result = $this->conn->query($sql);
        return $result->fetch_all(MYSQLI_ASSOC);
    }


    public function tampilkanTransaksiById($id)
    {
        $sql = "SELECT * FROM transaksi WHERE id_transaksi = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("i", $id);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    public function tambahTransaksi($data)
    {
        $query = "INSERT INTO transaksi 
    (kode_barang, id_pelanggan, jumlah, total_harga, tanggal, id_group) 
    VALUES (?, ?, ?, ?, ?, ?)";

        $stmt = $this->conn->prepare($query);
        $stmt->bind_param(
            "iiidsi",
            $data['kode_barang'],
            $data['id_pelanggan'],
            $data['jumlah'],
            $data['total_harga'],
            $data['tanggal'],
            $data['id_group']
        );

        return $stmt->execute();
    }

    public function updateTransaksi($id, $data)
    {
        $sql = "UPDATE transaksi 
            SET kode_barang=?, jumlah=?, total_harga=?, tanggal=? 
            WHERE id_transaksi=?";

        $stmt = $this->conn->prepare($sql);

        $stmt->bind_param(
            "iidsi",
            $data['kode_barang'],
            $data['jumlah'],
            $data['total_harga'],
            $data['tanggal'],
            $id
        );

        $stmt->execute();
    }

    public function hapusTransaksi($id)
{
    // Ambil id_group dari transaksi yang dimaksud
    $sql = "SELECT id_group FROM transaksi WHERE id_transaksi = ? LIMIT 1";
    $stmt = $this->conn->prepare($sql);
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $res = $stmt->get_result()->fetch_assoc();

    if (!$res) {
        return false; // id_transaksi tidak ditemukan
    }

    $id_group = $res['id_group'];

    // Jika id_group ada, hapus semua item yang punya id_group tersebut
    if (!is_null($id_group) && $id_group !== '') {
        $sqlDel = "DELETE FROM transaksi WHERE id_group = ?";
        $stmtDel = $this->conn->prepare($sqlDel);
        $stmtDel->bind_param("i", $id_group);
        return $stmtDel->execute();
    }

    // Fall-back: jika tidak ada id_group, hapus hanya baris id_transaksi itu saja
    $sqlDel = "DELETE FROM transaksi WHERE id_transaksi = ?";
    $stmtDel = $this->conn->prepare($sqlDel);
    $stmtDel->bind_param("i", $id);
    return $stmtDel->execute();
}

    public function getById($id)
    {
        $sql = "
        SELECT 
            t.id_transaksi,
            t.kode_barang,
            t.jumlah,
            t.total_harga,
            t.tanggal,
            b.nama AS nama_barang,
            b.harga AS harga_barang,
            p.nama AS nama_pelanggan
        FROM transaksi t
        JOIN barang b ON t.kode_barang = b.kode_barang
        JOIN pelanggan p ON t.id_pelanggan = p.id_pelanggan
        WHERE t.id_transaksi = ?
    ";

        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("i", $id);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }
    public function getDetailTransaksi($id_transaksi)
    {
        // Ambil id_group
        $sqlMain = "SELECT id_group FROM transaksi WHERE id_transaksi = ? LIMIT 1";
        $stmtMain = $this->conn->prepare($sqlMain);
        $stmtMain->bind_param("i", $id_transaksi);
        $stmtMain->execute();
        $main = $stmtMain->get_result()->fetch_assoc();

        if (!$main)
            return null;

        $id_group = $main['id_group'];

        // Ambil semua item yang memiliki id_group sama
        $sqlItems = "
        SELECT 
            t.*,
            b.nama AS nama_barang,
            b.harga,
            p.nama AS nama_pelanggan
        FROM transaksi t
        JOIN barang b ON t.kode_barang = b.kode_barang
        JOIN pelanggan p ON p.id_pelanggan = t.id_pelanggan
        WHERE t.id_group = ?
        ORDER BY t.id_transaksi ASC
    ";

        $stmtItems = $this->conn->prepare($sqlItems);
        $stmtItems->bind_param("i", $id_group);
        $stmtItems->execute();
        $items = $stmtItems->get_result()->fetch_all(MYSQLI_ASSOC);

        return [
            'id_group' => $id_group,
            'items' => $items
        ];
    }



    public function countTransaksi()
    {
        $sql = "SELECT COUNT(DISTINCT id_group) AS total FROM transaksi;";
        $result = $this->conn->query($sql);
        return $result->fetch_assoc()['total'];
    }


}
