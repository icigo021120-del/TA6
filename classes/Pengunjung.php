<?php
// Pastikan file koneksi.php ada di luar folder classes
require_once __DIR__ . "/../koneksi.php"; 

class Pengunjung {
    private $db;

    public function __construct() {
        // Membuat koneksi otomatis saat objek dibuat
        $database = new Database();
        $this->db = $database->conn;
    }

    // 1. Ambil Semua Data (READ) - Dipakai di $pengunjung->getAll($keyword)
    public function getAll($keyword = "") {
        $query = "SELECT * FROM pengunjung";
        if ($keyword != "") {
            // Melindungi dari karakter aneh
            $k = mysqli_real_escape_string($this->db, $keyword);
            $query .= " WHERE nama LIKE '%$k%' OR asal_kota LIKE '%$k%' OR jenis_tiket LIKE '%$k%'";
        }
        $query .= " ORDER BY id DESC";
        return mysqli_query($this->db, $query);
    }

    // 2. Tambah Data + Upload (CREATE) - Dipakai di $pengunjung->tambah($_POST, $_FILES)
    public function tambah($data, $file) {
        $nama    = mysqli_real_escape_string($this->db, $data['nama']);
        $asal    = mysqli_real_escape_string($this->db, $data['asal_kota']);
        $tgl     = $data['tgl_kunjung'];
        $tiket   = $data['jenis_tiket'];
        $jml     = $data['jumlah_orang'];
        $telp    = mysqli_real_escape_string($this->db, $data['no_telepon']);
        $status  = $data['status'];
        
        $foto_nama = "";
        if (!empty($file['foto']['name'])) {
            $foto_nama = time() . "_" . $file['foto']['name'];
            move_uploaded_file($file['foto']['tmp_name'], "uploads/" . $foto_nama);
        }

        $query = "INSERT INTO pengunjung (nama, asal_kota, tgl_kunjung, jenis_tiket, jumlah_orang, no_telepon, status, foto) 
                  VALUES ('$nama', '$asal', '$tgl', '$tiket', '$jml', '$telp', '$status', '$foto_nama')";
        
        if (mysqli_query($this->db, $query)) {
            return ['pesan' => "Data pengunjung berhasil ditambah!", 'tipe' => 'success'];
        }
        return ['pesan' => "Gagal menambah data.", 'tipe' => 'error'];
    }

    // 3. Edit Data (UPDATE) - Dipakai di $pengunjung->edit($_POST)
    public function edit($data) {
        $id      = $data['id'];
        $nama    = mysqli_real_escape_string($this->db, $data['nama']);
        $asal    = mysqli_real_escape_string($this->db, $data['asal_kota']);
        $tgl     = $data['tgl_kunjung'];
        $tiket   = $data['jenis_tiket'];
        $jml     = $data['jumlah_orang'];
        $telp    = mysqli_real_escape_string($this->db, $data['no_telepon']);
        $status  = $data['status'];

        $query = "UPDATE pengunjung SET nama='$nama', asal_kota='$asal', tgl_kunjung='$tgl', 
                  jenis_tiket='$tiket', jumlah_orang='$jml', no_telepon='$telp', status='$status' 
                  WHERE id=$id";
        
        if (mysqli_query($this->db, $query)) {
            return ['pesan' => "Data berhasil diperbarui!", 'tipe' => 'success'];
        }
        return ['pesan' => "Gagal memperbarui data.", 'tipe' => 'error'];
    }

    // 4. Hapus Data (DELETE) - Dipakai di $pengunjung->hapus($_GET['hapus'])
    public function hapus($id) {
        $id = (int)$id;
        $query = "DELETE FROM pengunjung WHERE id=$id";
        if (mysqli_query($this->db, $query)) {
            return ['pesan' => "Data berhasil dihapus!", 'tipe' => 'warning'];
        }
        return ['pesan' => "Gagal menghapus data.", 'tipe' => 'error'];
    }

    // 5. Fungsi Statistik - Dipakai di bagian Card Statistik
    public function countAll() {
        $res = mysqli_query($this->db, "SELECT COUNT(*) as total FROM pengunjung");
        $data = mysqli_fetch_assoc($res);
        return $data['total'];
    }

    public function countAktif() {
        $res = mysqli_query($this->db, "SELECT COUNT(*) as total FROM pengunjung WHERE status='Aktif'");
        $data = mysqli_fetch_assoc($res);
        return $data['total'];
    }

    public function sumOrang() {
        $res = mysqli_query($this->db, "SELECT SUM(jumlah_orang) as total FROM pengunjung");
        $data = mysqli_fetch_assoc($res);
        return $data['total'] ?? 0;
    }

    public function getRecent() {
        $query = "SELECT * FROM pengunjung ORDER BY id DESC LIMIT 5";
        return mysqli_query($this->db, $query);
    }
}