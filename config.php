<?php

class Database
{
    private $db;
    private $servername = "localhost";
    private $username = "root";
    private $password = "";
    private $dbname = "db_penitipan_hewan";
    private $port = "3306";

    // KONEKSI DATABASE
    public function __construct()
    {
        try {
            $this->db = new PDO(
                "mysql:host=$this->servername;port=$this->port;dbname=$this->dbname;charset=utf8mb4",
                $this->username,
                $this->password
            );

            $this->db->setAttribute(
                PDO::ATTR_ERRMODE,
                PDO::ERRMODE_EXCEPTION
            );

            $this->db->setAttribute(
                PDO::ATTR_DEFAULT_FETCH_MODE,
                PDO::FETCH_ASSOC
            );

        } catch (PDOException $e) {
            die("Koneksi Database Gagal: " . $e->getMessage());
        }
    }

    // VALIDASI NAMA TABEL DAN KOLOM
    private function ident($name)
    {
        if (!preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $name)) {
            throw new InvalidArgumentException("Nama tabel/kolom tidak valid");
        }

        return "`" . $name . "`";
    }

    // MEMBUAT KONDISI WHERE
    private function buildWhere($where, &$values)
    {
        if (empty($where)) {
            throw new InvalidArgumentException("Kondisi WHERE tidak boleh kosong");
        }

        $conditions = [];

        foreach ($where as $key => $value) {
            $key = $this->ident($key);
            $conditions[] = "$key = ?";
            $values[] = $value;
        }

        return implode(" AND ", $conditions);
    }

    // MENAMPILKAN SEMUA DATA
    public function show($tabel)
    {
        $tabel = $this->ident($tabel);

        $query = $this->db->prepare("SELECT * FROM $tabel");
        $query->execute();

        return $query->fetchAll();
    }

    // MENAMPILKAN DATA BERDASARKAN KONDISI
    public function getWhere($tabel, $where)
    {
        $tabel = $this->ident($tabel);
        $values = [];

        $condition = $this->buildWhere($where, $values);

        $query = $this->db->prepare(
            "SELECT * FROM $tabel WHERE $condition"
        );

        $query->execute($values);

        return $query->fetchAll();
    }

    // MENGAMBIL SATU DATA
    public function get($tabel, $where)
    {
        $tabel = $this->ident($tabel);
        $values = [];

        $condition = $this->buildWhere($where, $values);

        $query = $this->db->prepare(
            "SELECT * FROM $tabel WHERE $condition LIMIT 1"
        );

        $query->execute($values);

        return $query->fetch();
    }

    // MENGHITUNG DATA
    public function countWhere($tabel, $where)
    {
        $tabel = $this->ident($tabel);
        $values = [];

        $condition = $this->buildWhere($where, $values);

        $query = $this->db->prepare(
            "SELECT COUNT(*) FROM $tabel WHERE $condition"
        );

        $query->execute($values);

        return (int)$query->fetchColumn();
    }

    // MENGHAPUS DATA
    public function del($tabel, $where)
    {
        $tabel = $this->ident($tabel);
        $values = [];

        $condition = $this->buildWhere($where, $values);

        $query = $this->db->prepare(
            "DELETE FROM $tabel WHERE $condition"
        );

        $query->execute($values);

        return $query->rowCount();
    }

    // MENAMBAHKAN DATA
    public function insert($table, $data = [])
    {
        $table = $this->ident($table);

        if (empty($data)) {
            throw new InvalidArgumentException("Data tidak boleh kosong");
        }

        $columns = [];

        foreach (array_keys($data) as $key) {
            $columns[] = $this->ident($key);
        }

        $columnsString = implode(", ", $columns);

        $placeholders = implode(
            ", ",
            array_fill(0, count($data), "?")
        );

        $query = "INSERT INTO $table ($columnsString)
                  VALUES ($placeholders)";

        $statement = $this->db->prepare($query);
        $statement->execute(array_values($data));

        return $statement->rowCount();
    }

    // MENGUBAH DATA
    public function save($tabel, $setvals = [], $condition = [])
    {
        $tabel = $this->ident($tabel);

        if (empty($setvals)) {
            throw new InvalidArgumentException("Data update tidak boleh kosong");
        }

        $setExp = [];
        $values = [];

        foreach ($setvals as $key => $value) {
            $key = $this->ident($key);
            $setExp[] = "$key = ?";
            $values[] = $value;
        }

        $where = $this->buildWhere($condition, $values);

        $setString = implode(", ", $setExp);

        $stmt = $this->db->prepare(
            "UPDATE $tabel SET $setString WHERE $where"
        );

        $stmt->execute($values);

        return $stmt->rowCount();
    }

    // MENJALANKAN QUERY SQL
    public function sql($sql, $params = [])
    {
        $query = $this->db->prepare($sql);
        $query->execute($params);

        return $query->fetchAll();
    }
}

?>
