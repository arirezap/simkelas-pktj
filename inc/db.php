<?php
declare(strict_types=1);

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', DB_HOST, DB_PORT, DB_NAME);
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
            ensure_schema($pdo);
        } catch (PDOException $e) {
            http_response_code(500);
            exit('<h1>Koneksi database gagal</h1><p>Periksa pengaturan di <code>config.php</code> '
               . 'dan pastikan <code>database.sql</code> sudah diimpor.</p>');
        }
    }
    return $pdo;
}

/** Pastikan kolom tambahan tersedia bila database diimpor sebelum pembaruan. */
function ensure_schema(PDO $pdo): void
{
    static $checked = false;
    if ($checked || !empty($_SESSION['_schema_v2'])) {
        $checked = true;
        return;
    }
    $checked = true;

    try {
        if (!$pdo->query("SHOW COLUMNS FROM rooms LIKE 'gedung'")->fetch()) {
            $pdo->exec('ALTER TABLE rooms ADD COLUMN gedung VARCHAR(100) NULL AFTER nama');
            $defaults = [
                'PRT-101' => 'Gedung Kuliah A Lt. 1',
                'PRT-102' => 'Gedung Kuliah A Lt. 1',
                'PRT-103' => 'Gedung Kuliah B Lt. 1',
                'PRT-201' => 'Gedung Kuliah A Lt. 2',
                'PRT-LK'  => 'Gedung Laboratorium Terpadu',
                'MGD-101' => 'Gedung Diklat Utama Lt. 1',
                'MGD-102' => 'Gedung Diklat Utama Lt. 1',
                'MGD-201' => 'Gedung Diklat Utama Lt. 2',
                'MGD-202' => 'Gedung Bengkel & Praktik',
            ];
            $st = $pdo->prepare('UPDATE rooms SET gedung = ? WHERE kode = ? AND gedung IS NULL');
            foreach ($defaults as $kode => $gedung) {
                $st->execute([$gedung, $kode]);
            }
        }
        if (!$pdo->query("SHOW COLUMNS FROM bookings LIKE 'jenis_lampiran'")->fetch()) {
            $pdo->exec('ALTER TABLE bookings ADD COLUMN jenis_lampiran VARCHAR(100) NULL AFTER keperluan');
        }
        if (session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION['_schema_v2'] = true;
        }
    } catch (Throwable $e) {
        // Abaikan jika tabel belum ada atau hak ALTER terbatas; error query utama akan menanganinya.
    }
}

/** Jalankan query dan kembalikan statement. */
function q(string $sql, array $params = []): PDOStatement
{
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st;
}
