<?php
/** Koneksi database dan helper query. */

function db(): PDO
{
    static $koneksi = null;
    if ($koneksi === null) {
        $c = config('db');
        try {
            $koneksi = new PDO("mysql:host={$c['host']};port={$c['port']};dbname={$c['nama']};charset=utf8mb4", $c['user'], $c['pass'], [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
        } catch (PDOException $e) {
            http_response_code(500);
            exit('Koneksi database gagal: ' . e($e->getMessage()) . '. Pastikan MySQL menyala dan database sudah diimport.');
        }
    }
    return $koneksi;
}

/** Jalankan query berparameter dan kembalikan statement-nya. */
function q(string $sql, array $params = []): PDOStatement
{
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st;
}

/** Jalankan beberapa langkah dalam satu transaksi. Rollback otomatis kalau ada error. */
function transaksi(callable $kerja)
{
    db()->beginTransaction();
    try {
        $hasil = $kerja();
        db()->commit();
        return $hasil;
    } catch (Throwable $e) {
        if (db()->inTransaction()) db()->rollBack();
        throw $e;
    }
}
