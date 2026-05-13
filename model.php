<?php
class BaseModel {

    private $conn;

    public function __construct($conn) {
        $this->conn = $conn;
    }

    public function getConn() {
        return $this->conn;
    }

    public function setConn($conn) {
        $this->conn = $conn;
    }
}

class Dashboard extends BaseModel {

    public function __construct($conn) {
        parent::__construct($conn);
    }

    public function totalBarang() {
        $q = mysqli_query($this->getConn(), "SELECT COUNT(*) AS total FROM barang");
        return $q ? mysqli_fetch_assoc($q)['total'] : 0;
    }

    public function totalStaff() {
        $q = mysqli_query($this->getConn(), "SELECT COUNT(*) AS total FROM users WHERE role='staff'");
        return $q ? mysqli_fetch_assoc($q)['total'] : 0;
    }

    public function totalAdmin() {
        $q = mysqli_query($this->getConn(), "SELECT COUNT(*) AS total FROM users WHERE role='admin'");
        return $q ? mysqli_fetch_assoc($q)['total'] : 0;
    }

    public function totalMinjam() {
        $q = mysqli_query($this->getConn(), "SELECT COUNT(*) AS total FROM peminjaman");
        return $q ? mysqli_fetch_assoc($q)['total'] : 0;
    }

    public function namaSingkat() {
        return explode(' ', $_SESSION['nama'])[0];
    }

    public function namaLengkap() {
        return $_SESSION['nama'];
    }

    public function role() {
        return $_SESSION['role'];
    }

}

class User extends BaseModel {

    public function __construct($conn) {
        parent::__construct($conn);
    }

    public function semua() {
        $q = mysqli_query($this->getConn(), "SELECT * FROM users ORDER BY id_user DESC");
        return $q ? mysqli_fetch_all($q, MYSQLI_ASSOC) : [];
    }

    public function cariById($id) {
        $id = (int) $id;
        $q  = mysqli_query($this->getConn(), "SELECT * FROM users WHERE id_user = $id LIMIT 1");
        return $q ? mysqli_fetch_assoc($q) : null;
    }

    public function totalSemua() {
        $q = mysqli_query($this->getConn(), "SELECT COUNT(*) AS total FROM users");
        return $q ? mysqli_fetch_assoc($q)['total'] : 0;
    }

    public function totalByRole($role) {
        $role = mysqli_real_escape_string($this->getConn(), $role);
        $q    = mysqli_query($this->getConn(), "SELECT COUNT(*) AS total FROM users WHERE role='$role'");
        return $q ? mysqli_fetch_assoc($q)['total'] : 0;
    }

    public function usernameAda($username, $kecuali_id = null) {
        $username = mysqli_real_escape_string($this->getConn(), $username);
        $sql = "SELECT id_user FROM users WHERE username='$username'";
        if ($kecuali_id) $sql .= " AND id_user != " . (int) $kecuali_id;
        $q = mysqli_query($this->getConn(), $sql);
        return mysqli_num_rows($q) > 0;
    }

    public function tambah($nama, $username, $password, $role, $divisi) {
        $nama     = mysqli_real_escape_string($this->getConn(), $nama);
        $username = mysqli_real_escape_string($this->getConn(), $username);
        $password = mysqli_real_escape_string($this->getConn(), $password);
        $role     = mysqli_real_escape_string($this->getConn(), $role);
        $divisi   = mysqli_real_escape_string($this->getConn(), $divisi);

        return mysqli_query($this->getConn(),
            "INSERT INTO users (nama, username, password, role, divisi)
            VALUES ('$nama','$username','$password','$role','$divisi')"
        );
    }

    public function edit($id, $nama, $username, $password, $role) {
        $id       = (int) $id;
        $nama     = mysqli_real_escape_string($this->getConn(), $nama);
        $username = mysqli_real_escape_string($this->getConn(), $username);
        $role     = mysqli_real_escape_string($this->getConn(), $role);

        if ($password != '') {
            $password = mysqli_real_escape_string($this->getConn(), $password);
            return mysqli_query($this->getConn(),
                "UPDATE users SET nama='$nama', username='$username', password='$password', role='$role'
                 WHERE id_user=$id"
            );
        }

        return mysqli_query($this->getConn(),
            "UPDATE users SET nama='$nama', username='$username', role='$role'
             WHERE id_user=$id"
        );
    }

    public function hapus($id) {
        $id = (int) $id;
        return mysqli_query($this->getConn(), "DELETE FROM users WHERE id_user = $id");
    }

}

class Peminjaman extends BaseModel {

    public function __construct($conn) {
        parent::__construct($conn);
    }

    public function semua() {
        $q = mysqli_query($this->getConn(),
            "SELECT p.*, u.nama AS nama_user, b.nama_barang
             FROM peminjaman p
             JOIN users u ON p.id_user = u.id_user
             JOIN barang b ON p.id_barang = b.id_barang
             ORDER BY p.id_peminjaman DESC"
        );
        return $q ? mysqli_fetch_all($q, MYSQLI_ASSOC) : [];
    }

    public function milikUser($id_user) {
        $id_user = (int) $id_user;
        $q = mysqli_query($this->getConn(),
            "SELECT p.*, b.nama_barang
             FROM peminjaman p
             JOIN barang b ON p.id_barang = b.id_barang
             WHERE p.id_user = $id_user
             ORDER BY p.id_peminjaman DESC"
        );
        return $q ? mysqli_fetch_all($q, MYSQLI_ASSOC) : [];
    }

    public function cariById($id) {
        $id = (int) $id;
        $q  = mysqli_query($this->getConn(),
            "SELECT p.*, u.nama AS nama_user, b.nama_barang
             FROM peminjaman p
             JOIN users u ON p.id_user = u.id_user
             JOIN barang b ON p.id_barang = b.id_barang
             WHERE p.id_peminjaman = $id LIMIT 1"
        );
        return $q ? mysqli_fetch_assoc($q) : null;
    }

    public function totalSemua() {
        $q = mysqli_query($this->getConn(), "SELECT COUNT(*) AS total FROM peminjaman");
        return $q ? mysqli_fetch_assoc($q)['total'] : 0;
    }

    public function totalByStatus($status) {
        $status = mysqli_real_escape_string($this->getConn(), $status);
        $q = mysqli_query($this->getConn(), "SELECT COUNT(*) AS total FROM peminjaman WHERE status='$status'");
        return $q ? mysqli_fetch_assoc($q)['total'] : 0;
    }

    public function tambah($id_user, $id_barang, $jumlah_pinjam, $tanggal_kembali, $keterangan) {
        $id_user         = (int) $id_user;
        $id_barang       = (int) $id_barang;
        $jumlah_pinjam   = (int) $jumlah_pinjam;
        $tanggal_pinjam  = date('Y-m-d');
        $tanggal_kembali = mysqli_real_escape_string($this->getConn(), $tanggal_kembali);
        $keterangan      = mysqli_real_escape_string($this->getConn(), $keterangan);
        
        // 1. INSERT data peminjaman
        $insert = mysqli_query($this->getConn(),
            "INSERT INTO peminjaman (id_user, id_barang, jumlah_pinjam, tanggal_pinjam, tanggal_kembali, keterangan, status_peminjaman)
             VALUES ($id_user, $id_barang, $jumlah_pinjam, '$tanggal_pinjam', '$tanggal_kembali', '$keterangan', 'pending')"
        );
        
        // 2. UPDATE stok barang (kurangi jumlah)
        if ($insert) {
            $update_stok = mysqli_query($this->getConn(),
                "UPDATE barang SET jumlah = jumlah - $jumlah_pinjam WHERE id_barang = $id_barang"
            );
            return $update_stok;
        }
        
        return false;
    }

    public function kembalikan($id) {
        $id = (int) $id;
        
        // 1. Ambil data peminjaman untuk mendapatkan id_barang dan jumlah_pinjam
        $result = mysqli_query($this->getConn(), "SELECT id_barang, jumlah_pinjam FROM peminjaman WHERE id_peminjaman = $id");
        if (!$result || mysqli_num_rows($result) === 0) {
            return false;
        }
        
        $row = mysqli_fetch_assoc($result);
        $id_barang = (int) $row['id_barang'];
        $jumlah_pinjam = (int) $row['jumlah_pinjam'];
        
        // 2. UPDATE status peminjaman menjadi 'dikembalikan'
        $update_status = mysqli_query($this->getConn(),
            "UPDATE peminjaman SET status='dikembalikan' WHERE id_peminjaman = $id"
        );
        
        // 3. UPDATE stok barang (tambah kembali jumlah yang dipinjam)
        if ($update_status) {
            $update_stok = mysqli_query($this->getConn(),
                "UPDATE barang SET jumlah = jumlah + $jumlah_pinjam WHERE id_barang = $id_barang"
            );
            return $update_stok;
        }
        
        return false;
    }

    public function hapus($id) {
        $id = (int) $id;
        return mysqli_query($this->getConn(), "DELETE FROM peminjaman WHERE id_peminjaman = $id");
    }

}
class Barang extends BaseModel {
 
    public function __construct($conn) {
        parent::__construct($conn);
    }
 
    // READ - Ambil semua barang
    public function semua() {
        $sql = "SELECT * FROM barang ORDER BY id_barang ASC";
        $result = $this->getConn()->query($sql);
        $data = [];
        if ($result && $result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                $data[] = $row;
            }
        }
        return $data;
    }
 
    // READ - Ambil satu barang berdasarkan ID
    public function satu($id) {
        $id = (int) $id;
        $sql = "SELECT * FROM barang WHERE id_barang = $id LIMIT 1";
        $result = $this->getConn()->query($sql);
        if ($result && $result->num_rows > 0) {
            return $result->fetch_assoc();
        }
        return null;
    }
 
    // READ - Cari barang berdasarkan nama atau kategori
    public function cari($keyword) {
        $keyword = $this->getConn()->real_escape_string($keyword);
        $sql = "SELECT * FROM barang 
                WHERE nama_barang LIKE '%$keyword%' 
                   OR kategori LIKE '%$keyword%' 
                ORDER BY id_barang ASC";
        $result = $this->getConn()->query($sql);
        $data = [];
        if ($result && $result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                $data[] = $row;
            }
        }
        return $data;
    }
 
    // READ - Filter barang berdasarkan status
    public function filterStatus($status) {
        $status = $this->getConn()->real_escape_string($status);
        $sql = "SELECT * FROM barang WHERE status = '$status' ORDER BY id_barang ASC";
        $result = $this->getConn()->query($sql);
        $data = [];
        if ($result && $result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                $data[] = $row;
            }
        }
        return $data;
    }
 
    // CREATE - Tambah barang baru
    public function tambah($nama_barang, $kategori, $jumlah, $kondisi, $status) {
        $nama_barang = $this->getConn()->real_escape_string(trim($nama_barang));
        $kategori    = $this->getConn()->real_escape_string(trim($kategori));
        $jumlah      = (int) $jumlah;
        $kondisi     = $this->getConn()->real_escape_string(trim($kondisi));
 
        $sql = "INSERT INTO barang (nama_barang, kategori, jumlah, kondisi)
                VALUES ('$nama_barang', '$kategori', $jumlah, '$kondisi')";
        return $this->getConn()->query($sql);
    }
 
    // UPDATE - Edit data barang
    public function edit($id, $nama_barang, $kategori, $jumlah, $kondisi) {
        $id          = (int) $id;
        $nama_barang = $this->getConn()->real_escape_string(trim($nama_barang));
        $kategori    = $this->getConn()->real_escape_string(trim($kategori));
        $jumlah      = (int) $jumlah;
        $kondisi     = $this->getConn()->real_escape_string(trim($kondisi));
 
        $sql = "UPDATE barang 
                SET nama_barang='$nama_barang', kategori='$kategori', 
                    jumlah=$jumlah, kondisi='$kondisi'
                WHERE id_barang = $id";
        return $this->getConn()->query($sql);
    }
 
    // DELETE - Hapus barang
    public function hapus($id) {
        $id  = (int) $id;
        $sql = "DELETE FROM barang WHERE id_barang = $id";
        return $this->getConn()->query($sql);
    }
 
    // UTILITY - Hitung total barang
    public function total() {
        $result = $this->getConn()->query("SELECT COUNT(*) as total FROM barang");
        if ($result) {
            $row = $result->fetch_assoc();
            return (int) $row['total'];
        }
        return 0;
    }
    // UTILITY - Hitung total jumlah stok keseluruhan
    public function totalStok() {
        $result = $this->getConn()->query("SELECT SUM(jumlah) as total FROM barang");
        if ($result) {
            $row = $result->fetch_assoc();
            return (int) ($row['total'] ?? 0);
        }
        return 0;
    }
}

/* ========================
   CLASS AJUAN ADMIN
   - Mengelola ajuan peminjaman untuk admin
======================== */
class AjuanAdmin extends BaseModel {

    public function __construct($conn) {
        parent::__construct($conn);
    }

    public function getPeminjaman($filter_status = 'semua', $search = '') {
        $where = [];
        $params = [];
        $types = '';

        if ($filter_status !== 'semua' && $filter_status !== '') {
            if ($filter_status === 'menunggu') {
                $filter_status = 'pending';
            }
            $where[] = 'p.status_peminjaman = ?';
            $params[] = $filter_status;
            $types .= 's';
        }

        if ($search !== '') {
            $where[] = '(u.nama LIKE ? OR b.nama_barang LIKE ?)';
            $like = '%' . $search . '%';
            $params[] = $like;
            $params[] = $like;
            $types .= 'ss';
        }

        $where_sql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

        $sql = "
            SELECT 
                p.id_peminjaman,
                u.nama AS nama_user,
                b.nama_barang,
                p.jumlah_pinjam,
                p.tanggal_pinjam,
                p.tanggal_kembali,
                p.keterangan,
                p.status_peminjaman
            FROM peminjaman p
            JOIN users u ON p.id_user = u.id_user
            JOIN barang b ON p.id_barang = b.id_barang
            $where_sql
            ORDER BY p.id_peminjaman DESC
        ";

        $stmt = mysqli_prepare($this->getConn(), $sql);
        if ($params) {
            mysqli_stmt_bind_param($stmt, $types, ...$params);
        }
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $peminjaman = [];
        while ($row = mysqli_fetch_assoc($result)) {
            $peminjaman[] = $row;
        }
        mysqli_stmt_close($stmt);
        return $peminjaman;
    }

    public function updateStatus($id, $aksi) {
        $id = (int) $id;
        $status_map = [
            'approve' => 'disetujui',
            'reject'  => 'ditolak',
            'return'  => 'dikembalikan',
        ];
        if (!isset($status_map[$aksi])) {
            return false;
        }

        $new_status = $status_map[$aksi];
        $stmt = mysqli_prepare($this->getConn(), "UPDATE peminjaman SET status_peminjaman = ? WHERE id_peminjaman = ?");
        mysqli_stmt_bind_param($stmt, 'si', $new_status, $id);
        $result = mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        return $result;
    }

    public function statusBadge($status) {
        $map = [
            'pending'      => ['color' => '#d97706', 'bg' => '#fef3c7', 'label' => 'Menunggu'],
            'menunggu'     => ['color' => '#d97706', 'bg' => '#fef3c7', 'label' => 'Menunggu'],
            'disetujui'    => ['color' => '#16a34a', 'bg' => '#dcfce7', 'label' => 'Disetujui'],
            'ditolak'      => ['color' => '#dc2626', 'bg' => '#fee2e2', 'label' => 'Ditolak'],
            'dikembalikan' => ['color' => '#0284c7', 'bg' => '#e0f2fe', 'label' => 'Dikembalikan'],
        ];
        $d = $map[strtolower($status)] ?? ['color' => '#64748b', 'bg' => '#f1f5f9', 'label' => ucfirst($status)];
        return "<span class='badge-status' style='color:{$d['color']};background:{$d['bg']}'>{$d['label']}</span>";
    }
}

/* ========================
   CLASS RIWAYAT
   - Data riwayat peminjaman user
======================== */
class Riwayat extends BaseModel {

    public function __construct($conn) {
        parent::__construct($conn);
    }

    // Ambil data riwayat user + filter + search + pagination
    public function riwayatUser($id_user, $status = 'semua', $search = '', $limit = 8, $offset = 0) {

        $id_user = (int) $id_user;
        $search  = mysqli_real_escape_string($this->getConn(), $search);

        $where = "WHERE p.id_user = $id_user";

        // Filter status
        if ($status != 'semua') {
            $status = mysqli_real_escape_string($this->getConn(), $status);
            if ($status === 'menunggu') {
                $status = 'pending';
            }
            $where .= " AND p.status_peminjaman = '$status'";
        }

        // Search nama barang
        if ($search != '') {
            $where .= " AND b.nama_barang LIKE '%$search%'";
        }

        $sql = "
            SELECT 
                p.*,
                b.nama_barang,
                b.kategori
            FROM peminjaman p
            JOIN barang b ON p.id_barang = b.id_barang
            $where
            ORDER BY p.id_peminjaman DESC
            LIMIT $limit OFFSET $offset
        ";

        $q = mysqli_query($this->getConn(), $sql);

        return $q ? mysqli_fetch_all($q, MYSQLI_ASSOC) : [];
    }

    // Hitung total data riwayat
    public function totalRiwayatUser($id_user, $status = 'semua', $search = '') {

        $id_user = (int) $id_user;
        $search  = mysqli_real_escape_string($this->getConn(), $search);

        $where = "WHERE p.id_user = $id_user";

        if ($status != 'semua') {
            $status = mysqli_real_escape_string($this->conn, $status);
            if ($status === 'menunggu') {
                $status = 'pending';
            }
            $where .= " AND p.status_peminjaman = '$status'";
        }

        if ($search != '') {
            $where .= " AND b.nama_barang LIKE '%$search%'";
        }

        $sql = "
            SELECT COUNT(*) AS total
            FROM peminjaman p
            JOIN barang b ON p.id_barang = b.id_barang
            $where
        ";

        $q = mysqli_query($this->getConn(), $sql);

        if ($q) {
            $row = mysqli_fetch_assoc($q);
            return (int) $row['total'];
        }

        return 0;
    }

    // Ringkasan jumlah status
    public function ringkasanStatusUser($id_user) {

        $id_user = (int) $id_user;

        $data = [
            'menunggu'     => 0,
            'disetujui'    => 0,
            'ditolak'      => 0,
            'dikembalikan' => 0
        ];

        $sql = "
            SELECT status_peminjaman, COUNT(*) AS total
            FROM peminjaman
            WHERE id_user = $id_user
            GROUP BY status_peminjaman
        ";

        $q = mysqli_query($this->getConn(), $sql);

        if ($q) {
            while ($row = mysqli_fetch_assoc($q)) {

                if ($row['status_peminjaman'] == 'pending') {
                    $data['pending'] = (int) $row['total'];
                }

                if ($row['status_peminjaman'] == 'disetujui') {
                    $data['disetujui'] = (int) $row['total'];
                }

                if ($row['status_peminjaman'] == 'ditolak') {
                    $data['ditolak'] = (int) $row['total'];
                }

                if ($row['status_peminjaman'] == 'dikembalikan') {
                    $data['dikembalikan'] = (int) $row['total'];
                }
            }
        }

        return $data;
    }
}