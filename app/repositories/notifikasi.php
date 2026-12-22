<?php
/** Notifikasi: kanal app (lonceng), email, dan wa. Status 'gagal' = kredensial belum diisi. */

function notif_simpan(?int $id_user, string $judul, string $isi, string $kanal = 'app', ?string $tujuan = null, string $status = 'terkirim'): void
{
    q('INSERT INTO notifikasi (id_user, kanal, tujuan, judul, isi, status) VALUES (?,?,?,?,?,?)',
      [$id_user, $kanal, $tujuan, $judul, $isi, $status]);
}

function notif_inbox(int $id_user): array
{
    return q("SELECT n.*, u.nama FROM notifikasi n LEFT JOIN users u ON u.id_user = n.id_user
              WHERE n.id_user = ? AND n.kanal = 'app' ORDER BY n.id_notif DESC LIMIT 100", [$id_user])->fetchAll();
}

/** Semua notifikasi semua kanal, untuk Log Notifikasi admin. */
function notif_log_semua(): array
{
    return q('SELECT n.*, u.nama FROM notifikasi n LEFT JOIN users u ON u.id_user = n.id_user
              ORDER BY n.id_notif DESC LIMIT 100')->fetchAll();
}

function notif_tandai_dibaca(int $id_user): void { q("UPDATE notifikasi SET dibaca = 1 WHERE id_user = ? AND kanal = 'app'", [$id_user]); }

function notif_belum_dibaca(int $id_user): int
{
    return (int)q("SELECT COUNT(*) FROM notifikasi WHERE id_user = ? AND kanal = 'app' AND dibaca = 0", [$id_user])->fetchColumn();
}
