<?php
require_once __DIR__ . "/../koneksi.php";

class User {
    private $db;

    public function __construct() {
        $database = new Database();
        $this->db = $database->conn;
    }

    public function isExist($username, $email) {
        $stmt = mysqli_prepare($this->db, "SELECT id FROM users WHERE username = ? OR email = ? LIMIT 1");
        mysqli_stmt_bind_param($stmt, "ss", $username, $email);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_store_result($stmt);
        return mysqli_stmt_num_rows($stmt) > 0;
    }

    public function register($username, $email, $password) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $ins  = mysqli_prepare($this->db, "INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, 'user')");
        mysqli_stmt_bind_param($ins, "sss", $username, $email, $hash);
        return mysqli_stmt_execute($ins);
    }

    public function login($username, $password) {
        $stmt = mysqli_prepare($this->db, "SELECT id, username, password, role FROM users WHERE username = ? LIMIT 1");
        mysqli_stmt_bind_param($stmt, "s", $username);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $user   = mysqli_fetch_assoc($result);

        // Verifikasi password yang sudah di-hash
        if ($user && password_verify($password, $user['password'])) {
            return $user; // Kembalikan data user jika berhasil
        }
        return false; // Kembalikan false jika gagal
    }

    public function countUsers() {
    $query = "SELECT COUNT(*) FROM users";
    $res = mysqli_query($this->db, $query);
    $row = mysqli_fetch_row($res);
    return $row[0];
}
}