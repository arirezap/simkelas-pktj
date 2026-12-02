<?php
declare(strict_types=1);

/** Status yang dianggap "menempati" ruang. Sesi 'selesai' menempati hanya sampai jam_selesai_aktual. */
const OCCUPY_STATUSES = ['disetujui', 'selesai'];
/** Status aktif yang mencegah double booking pada pengajuan baru. */
const BOOKING_ACTIVE_STATUSES = ['menunggu', 'disetujui', 'selesai'];

function norm_time(string $t): string
{
    return substr($t, 0, 5) . ':00';
}

/**
 * Cari pemesanan yang bentrok pada ruang yang sama ATAU kelompok belajar yang sama.
 * Memakai jam_selesai_aktual (bila ada) sehingga kelas yang dikosongkan lebih awal
 * langsung bisa dipesan kelompok lain.
 */
function find_conflicts(
    int $roomId,
    string $tanggal,
    string $mulai,
    string $selesai,
    ?int $groupId = null,
    ?int $excludeId = null,
    array $statuses = OCCUPY_STATUSES
): array {
    $in  = implode(',', array_fill(0, count($statuses), '?'));
    $sql = "SELECT b.*, r.kode AS room_kode, r.nama AS room_nama, g.nama AS group_nama
            FROM bookings b
            JOIN rooms r ON r.id = b.room_id
            JOIN study_groups g ON g.id = b.group_id
            WHERE b.tanggal = ?
              AND b.status IN ($in)
              AND b.jam_mulai < ?
              AND COALESCE(b.jam_selesai_aktual, b.jam_selesai) > ?";
    $params = array_merge([$tanggal], $statuses, [norm_time($selesai), norm_time($mulai)]);

    if ($groupId !== null) {
        $sql .= ' AND (b.room_id = ? OR b.group_id = ?)';
        array_push($params, $roomId, $groupId);
    } else {
        $sql .= ' AND b.room_id = ?';
        $params[] = $roomId;
    }
    if ($excludeId !== null) {
        $sql .= ' AND b.id <> ?';
        $params[] = $excludeId;
    }
    $sql .= ' ORDER BY b.jam_mulai';

    $rows = q($sql, $params)->fetchAll();
    foreach ($rows as &$r) {
        $r['jenis'] = ((int)$r['room_id'] === $roomId) ? 'ruang' : 'kelompok';
    }
    return $rows;
}

function conflict_text(array $c): string
{
    $who = $c['jenis'] === 'ruang'
        ? 'Ruang ' . $c['room_kode'] . ' sudah dipakai ' . $c['group_nama']
        : 'Kelompok ' . $c['group_nama'] . ' sudah terjadwal di ' . $c['room_kode'];
    $end = $c['jam_selesai_aktual'] ?? $c['jam_selesai'];
    return $who . ' (' . jam($c['jam_mulai']) . '–' . jam($end) . ')';
}

/** Daftar ruang aktif pada satu kampus beserta status ketersediaannya untuk slot tertentu. */
function room_availability(int $campusId, string $tanggal, string $mulai, string $selesai, ?int $groupId = null): array
{
    $rooms = q("SELECT id, kode, nama, gedung, kapasitas, fasilitas FROM rooms
                WHERE campus_id = ? AND status = 'aktif' ORDER BY kode", [$campusId])->fetchAll();

    $groupSize = null;
    if ($groupId !== null) {
        $groupSize = q('SELECT jumlah FROM study_groups WHERE id = ?', [$groupId])->fetchColumn();
        $groupSize = $groupSize === false ? null : (int)$groupSize;
    }

    foreach ($rooms as &$r) {
        $conf = find_conflicts((int)$r['id'], $tanggal, $mulai, $selesai, null, null, BOOKING_ACTIVE_STATUSES);
        $r['id']        = (int)$r['id'];
        $r['kapasitas'] = (int)$r['kapasitas'];
        $r['gedung']    = $r['gedung'] ?: '-';
        $r['terpakai']  = count($conf) > 0;
        $r['status_ruang'] = $conf ? ($conf[0]['status'] === 'menunggu' ? 'menunggu' : 'terpakai') : 'tersedia';
        $r['dipakai_oleh'] = $conf ? $conf[0]['group_nama'] . ' ' . jam($conf[0]['jam_mulai'])
                                     . '–' . jam($conf[0]['jam_selesai_aktual'] ?? $conf[0]['jam_selesai']) : null;
        $r['cukup']     = $groupSize === null || $r['kapasitas'] >= $groupSize;
        $r['tersedia']  = !$r['terpakai'] && $r['cukup'];
    }
    return $rooms;
}

function log_booking(int $bookingId, ?int $userId, string $aksi, ?string $catatan = null): void
{
    q('INSERT INTO booking_logs (booking_id, user_id, aksi, catatan) VALUES (?, ?, ?, ?)',
      [$bookingId, $userId, $aksi, $catatan !== null ? mb_substr($catatan, 0, 500) : null]);
}

function new_booking_code(): string
{
    return 'KLS-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
}

/** Satu pemesanan lengkap dengan relasi (untuk halaman detail). */
function get_booking(int $id): ?array
{
    $b = q("SELECT b.*, r.kode AS room_kode, r.nama AS room_nama, r.gedung AS room_gedung,
                   r.fasilitas AS room_fasilitas, r.kapasitas, r.campus_id,
                   c.nama AS campus_nama, g.nama AS group_nama, g.jumlah AS group_jumlah,
                   u.nama AS pemesan_nama, u.jabatan AS pemesan_jabatan,
                   v.nama AS verifikator_nama, rl.nama AS released_nama
            FROM bookings b
            JOIN rooms r ON r.id = b.room_id
            JOIN campuses c ON c.id = r.campus_id
            JOIN study_groups g ON g.id = b.group_id
            JOIN users u ON u.id = b.user_id
            LEFT JOIN users v ON v.id = b.verified_by
            LEFT JOIN users rl ON rl.id = b.released_by
            WHERE b.id = ?", [$id])->fetch();
    return $b ?: null;
}

/** Hitung ruang sedang dipakai / kosong per kampus pada saat ini. */
function campus_live_status(): array
{
    $today = date('Y-m-d');
    $now   = date('H:i:s');
    return q("SELECT c.id, c.nama, c.kode,
                     COUNT(r.id) AS total,
                     SUM(CASE WHEN EXISTS (
                           SELECT 1 FROM bookings b
                           WHERE b.room_id = r.id AND b.tanggal = ?
                             AND b.status IN ('disetujui','selesai')
                             AND b.jam_mulai <= ?
                             AND COALESCE(b.jam_selesai_aktual, b.jam_selesai) > ?
                         ) THEN 1 ELSE 0 END) AS dipakai
              FROM campuses c
              LEFT JOIN rooms r ON r.campus_id = c.id AND r.status = 'aktif'
              GROUP BY c.id, c.nama, c.kode
              ORDER BY FIELD(c.kode, 'PRT', 'MGD'), c.nama", [$today, $now, $now])->fetchAll();
}

function min_to_hhmm(int $min): string
{
    return sprintf('%02d:%02d', intdiv($min, 60), $min % 60);
}

/** Hitung total menit terpakai (disetujui/selesai) pada satu ruang dalam rentang jam operasional. */
function compute_room_occupied_minutes(array $bookings, int $openMin, int $closeMin): int
{
    $intervals = [];
    foreach ($bookings as $b) {
        if (!in_array($b['status'], OCCUPY_STATUSES, true)) {
            continue;
        }
        $s = max($openMin, to_min($b['jam_mulai']));
        $e = min($closeMin, to_min($b['jam_selesai_aktual'] ?? $b['jam_selesai']));
        if ($e > $s) {
            $intervals[] = [$s, $e];
        }
    }
    if (!$intervals) {
        return 0;
    }
    usort($intervals, static function (array $a, array $b): int {
        return $a[0] <=> $b[0];
    });
    $merged = [$intervals[0]];
    for ($i = 1, $n = count($intervals); $i < $n; $i++) {
        $lastIdx = count($merged) - 1;
        if ($intervals[$i][0] <= $merged[$lastIdx][1]) {
            $merged[$lastIdx][1] = max($merged[$lastIdx][1], $intervals[$i][1]);
        } else {
            $merged[] = $intervals[$i];
        }
    }
    $sum = 0;
    foreach ($merged as $iv) {
        $sum += ($iv[1] - $iv[0]);
    }
    return $sum;
}

/**
 * Hitung daftar slot kosong yang dapat diklik per jam pada satu ruang.
 * Mengakomodasi slot pecahan akibat rilis kelas lebih awal (minimal 30 menit).
 */
function compute_free_hourly_slots(array $bookings, int $openMin, int $closeMin): array
{
    $busy = [];
    foreach ($bookings as $b) {
        if (!in_array($b['status'], BOOKING_ACTIVE_STATUSES, true)) {
            continue;
        }
        $s = max($openMin, to_min($b['jam_mulai']));
        $e = min($closeMin, to_min($b['jam_selesai_aktual'] ?? $b['jam_selesai']));
        if ($e > $s) {
            $busy[] = [$s, $e];
        }
    }
    usort($busy, static function (array $a, array $b): int {
        return $a[0] <=> $b[0];
    });

    // Gabungkan interval sibuk lalu ambil selisihnya sebagai interval kosong.
    $mergedBusy = [];
    foreach ($busy as $iv) {
        $last = count($mergedBusy) - 1;
        if ($last >= 0 && $iv[0] <= $mergedBusy[$last][1]) {
            $mergedBusy[$last][1] = max($mergedBusy[$last][1], $iv[1]);
        } else {
            $mergedBusy[] = $iv;
        }
    }

    $freeGaps = [];
    $cursor = $openMin;
    foreach ($mergedBusy as $iv) {
        if ($iv[0] > $cursor) {
            $freeGaps[] = [$cursor, $iv[0]];
        }
        $cursor = max($cursor, $iv[1]);
    }
    if ($cursor < $closeMin) {
        $freeGaps[] = [$cursor, $closeMin];
    }

    $slots = [];
    foreach ($freeGaps as $gap) {
        [$gStart, $gEnd] = $gap;
        if (($gEnd - $gStart) < 30) {
            continue;
        }
        $cur = $gStart;
        while ($cur < $gEnd) {
            $nextHour = intdiv($cur, 60) * 60 + 60;
            $segEnd   = min($gEnd, $nextHour);
            $remain   = $gEnd - $cur;
            if (($segEnd - $cur) >= 30 || $remain >= 30) {
                $sugDur = 120;
                if ($remain < 120) {
                    $sugDur = $remain >= 90 ? 90 : ($remain >= 60 ? 60 : 30);
                }
                if (($segEnd - $cur) >= 30) {
                    $slots[] = [
                        'start_min' => $cur,
                        'end_min'   => $segEnd,
                        'jam_mulai' => min_to_hhmm($cur),
                        'jam_akhir' => min_to_hhmm($segEnd),
                        'durasi'    => $sugDur,
                    ];
                }
            }
            $cur = $nextHour;
        }
    }
    return $slots;
}

function get_dashboard_data(int $campusId, string $tanggal, string $statusKelas, string $jenisPengguna): array
{
    $openMin  = to_min(JAM_BUKA);
    $closeMin = to_min(JAM_TUTUP);
    $isToday  = ($tanggal === date('Y-m-d'));
    $nowMin   = to_min(date('H:i'));

    $roomSql = "SELECT r.*, c.nama AS campus_nama, c.kode AS campus_kode
                FROM rooms r
                JOIN campuses c ON c.id = r.campus_id
                WHERE r.status = 'aktif'";
    $roomParams = [];
    if ($campusId > 0) {
        $roomSql .= ' AND r.campus_id = ?';
        $roomParams[] = $campusId;
    }
    $roomSql .= " ORDER BY FIELD(c.kode, 'PRT', 'MGD'), c.nama, r.kode";
    $rooms = q($roomSql, $roomParams)->fetchAll();

    $inactiveSql = "SELECT COUNT(*) FROM rooms r WHERE r.status = 'nonaktif'" . ($campusId > 0 ? ' AND r.campus_id = ?' : '');
    $inactiveCount = (int)q($inactiveSql, $campusId > 0 ? [$campusId] : [])->fetchColumn();

    // Semua booking aktif pada tanggal & kampus terpilih (untuk KPI okupansi dan deteksi slot kosong yang akurat)
    $allSql = "SELECT b.*, r.kode AS room_kode, r.nama AS room_nama, r.gedung AS room_gedung,
                      r.campus_id, c.nama AS campus_nama,
                      g.nama AS group_nama, g.prodi AS group_prodi, g.jumlah AS group_jumlah,
                      u.nama AS pemesan_nama, u.jabatan AS pemesan_jabatan,
                      v.nama AS verifikator_nama, rl.nama AS released_nama
               FROM bookings b
               JOIN rooms r ON r.id = b.room_id
               JOIN campuses c ON c.id = r.campus_id
               JOIN study_groups g ON g.id = b.group_id
               JOIN users u ON u.id = b.user_id
               LEFT JOIN users v ON v.id = b.verified_by
               LEFT JOIN users rl ON rl.id = b.released_by
               WHERE b.tanggal = ?";
    $allParams = [$tanggal];
    if ($campusId > 0) {
        $allSql .= ' AND r.campus_id = ?';
        $allParams[] = $campusId;
    }
    $allSql .= ' ORDER BY b.jam_mulai ASC, r.kode ASC, b.id ASC';
    $allBookings = q($allSql, $allParams)->fetchAll();

    // Kelompokkan booking aktif per ruang (untuk matriks & KPI akurat walau filter status/pengguna aktif)
    $activeByRoom = [];
    $pendingDaily = 0;
    foreach ($allBookings as $b) {
        if (in_array($b['status'], BOOKING_ACTIVE_STATUSES, true)) {
            $activeByRoom[(int)$b['room_id']][] = $b;
        }
        if ($b['status'] === 'menunggu') {
            $pendingDaily++;
        }
    }

    // Hitung KPI Harian dari seluruh ruang aktif pada kampus terpilih
    $totalRooms    = count($rooms);
    $busyCount     = 0;
    $freeCount     = 0;
    $occupiedMins  = 0;
    $totalCapMins  = $totalRooms * max(1, $closeMin - $openMin);

    $roomMeta = [];
    foreach ($rooms as $r) {
        $rid  = (int)$r['id'];
        $list = $activeByRoom[$rid] ?? [];
        $occupiedMins += compute_room_occupied_minutes($list, $openMin, $closeMin);

        $liveBusy = null;
        $hasApproved = false;
        $hasPending  = false;
        $hasEarly    = false;
        foreach ($list as $b) {
            if ($b['status'] === 'menunggu') {
                $hasPending = true;
            }
            if ($b['status'] === 'selesai') {
                $hasEarly = true;
            }
            if ($b['status'] === 'disetujui') {
                $hasApproved = true;
            }
            if (in_array($b['status'], OCCUPY_STATUSES, true)) {
                $bStart = to_min($b['jam_mulai']);
                $bEnd   = to_min($b['jam_selesai_aktual'] ?? $b['jam_selesai']);
                if ($isToday && $bStart <= $nowMin && $bEnd > $nowMin) {
                    $liveBusy = $b;
                }
            }
        }

        $freeSlots = compute_free_hourly_slots($list, $openMin, $closeMin);
        if ($isToday) {
            if ($liveBusy !== null) {
                $busyCount++;
            } else {
                $freeCount++;
            }
        } else {
            if ($hasApproved) {
                $busyCount++;
            }
            if (count($freeSlots) > 0) {
                $freeCount++;
            }
        }

        $roomMeta[$rid] = [
            'room'         => $r,
            'bookings'     => $list,
            'free_slots'   => $freeSlots,
            'live_busy'    => $liveBusy,
            'has_approved' => $hasApproved,
            'has_pending'  => $hasPending,
            'has_early'    => $hasEarly,
        ];
    }

    $menungguTotal = (int)q(
        "SELECT COUNT(*) FROM bookings b JOIN rooms r ON r.id = b.room_id
         WHERE b.status = 'menunggu'" . ($campusId > 0 ? ' AND r.campus_id = ?' : ''),
        $campusId > 0 ? [$campusId] : []
    )->fetchColumn();

    $okupansiPersen = $totalCapMins > 0 ? round($occupiedMins / $totalCapMins * 100, 1) : 0.0;

    // Terapkan filter Jenis Pengguna & Status Kelas untuk Matriks & Tabel Log Harian
    $filteredBookings = [];
    $matchedRoomIdsByUser = [];
    foreach ($allBookings as $b) {
        if ($jenisPengguna === 'role:prodi') {
            $ok = stripos((string)$b['pemesan_jabatan'], 'Prodi') !== false
               || stripos((string)$b['pemesan_jabatan'], 'Program Studi') !== false;
            if (!$ok) { continue; }
        } elseif ($jenisPengguna === 'role:diklat') {
            $ok = stripos((string)$b['pemesan_jabatan'], 'Diklat') !== false
               || stripos((string)$b['group_nama'], 'DIKLAT') !== false
               || stripos((string)$b['group_prodi'], 'Diklat') !== false;
            if (!$ok) { continue; }
        } elseif ($jenisPengguna === 'role:dosen') {
            if (stripos((string)$b['pemesan_jabatan'], 'Dosen') === false) { continue; }
        } elseif (strpos($jenisPengguna, 'prodi:') === 0) {
            $prodi = substr($jenisPengguna, 6);
            if ((string)$b['group_prodi'] !== $prodi) { continue; }
        }
        $matchedRoomIdsByUser[(int)$b['room_id']] = true;

        if ($statusKelas === 'digunakan') {
            if ($b['status'] !== 'disetujui') { continue; }
        } elseif ($statusKelas === 'menunggu') {
            if ($b['status'] !== 'menunggu') { continue; }
        } elseif ($statusKelas === 'selesai') {
            if ($b['status'] !== 'selesai') { continue; }
        } elseif ($statusKelas === 'tersedia') {
            if (!in_array($b['status'], ['selesai', 'dibatalkan'], true)) { continue; }
        }
        $filteredBookings[] = $b;
    }

    $matrixRooms = [];
    foreach ($roomMeta as $rid => $meta) {
        if ($jenisPengguna !== '' && empty($matchedRoomIdsByUser[$rid])) {
            continue;
        }
        if ($statusKelas === 'tersedia') {
            if ($isToday && $meta['live_busy'] !== null) {
                continue;
            }
            if (count($meta['free_slots']) === 0) {
                continue;
            }
        } elseif ($statusKelas === 'digunakan') {
            if ($isToday ? ($meta['live_busy'] === null) : !$meta['has_approved']) {
                continue;
            }
        } elseif ($statusKelas === 'menunggu') {
            if (!$meta['has_pending']) {
                continue;
            }
        } elseif ($statusKelas === 'selesai') {
            if (!$meta['has_early']) {
                continue;
            }
        }
        $matrixRooms[] = $meta;
    }

    return [
        'kpi' => [
            'total_ruang'         => $totalRooms,
            'ruang_nonaktif'      => $inactiveCount,
            'tersedia_sekarang'   => $freeCount,
            'sedang_digunakan'    => $busyCount,
            'menunggu_verifikasi' => $pendingDaily,
            'menunggu_total'      => $menungguTotal,
            'okupansi_persen'     => $okupansiPersen,
            'jam_terpakai'        => round($occupiedMins / 60, 1),
            'jam_kapasitas'       => round($totalCapMins / 60, 1),
        ],
        'matrix_rooms' => $matrixRooms,
        'logs'         => $filteredBookings,
        'is_today'     => $isToday,
        'now_min'      => $nowMin,
        'open_min'     => $openMin,
        'close_min'    => $closeMin,
    ];
}
