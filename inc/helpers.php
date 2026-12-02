<?php
declare(strict_types=1);

function e(?string $s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect(string $url): never
{
    header('Location: ' . $url);
    exit;
}

/* ---------- CSRF ---------- */
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function csrf_check(): void
{
    $sent = $_POST['_csrf'] ?? '';
    if (!is_string($sent) || !hash_equals($_SESSION['csrf'] ?? '', $sent)) {
        http_response_code(419);
        exit('Sesi formulir tidak valid atau kedaluwarsa. Silakan kembali dan muat ulang halaman.');
    }
}

/* ---------- Flash message ---------- */
function flash(string $type, string $msg): void
{
    $_SESSION['flash'][] = ['type' => $type, 'msg' => $msg];
}

function flash_pull(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

/* ---------- Tanggal & waktu (bahasa Indonesia) ---------- */
const HARI_ID  = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
const BULAN_ID = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli',
                  'Agustus', 'September', 'Oktober', 'November', 'Desember'];

function tgl_id(string $date, bool $withDay = true): string
{
    $ts = strtotime($date);
    if ($ts === false) {
        return $date;
    }
    $s = date('j', $ts) . ' ' . BULAN_ID[(int)date('n', $ts)] . ' ' . date('Y', $ts);
    return $withDay ? HARI_ID[(int)date('w', $ts)] . ', ' . $s : $s;
}

function jam(?string $t): string
{
    return $t === null ? '-' : substr($t, 0, 5);
}

function valid_date(string $d): bool
{
    $dt = DateTime::createFromFormat('Y-m-d', $d);
    return $dt !== false && $dt->format('Y-m-d') === $d;
}

function valid_time(string $t): bool
{
    return (bool)preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $t);
}

/** Menit sejak tengah malam dari 'HH:MM[:SS]'. */
function to_min(string $t): int
{
    return (int)substr($t, 0, 2) * 60 + (int)substr($t, 3, 2);
}

const BOOKING_DURATIONS = [30, 60, 90, 120, 150, 180];
const LAMPIRAN_JENIS = [
    'Jadwal Pembelajaran',
    'Surat Persetujuan Ketua Prodi / Kepala Pokja Unit Diklat',
];

function add_minutes_time(string $hhmm, int $minutes): string
{
    $total = to_min($hhmm) + $minutes;
    if ($total < 0) {
        $total = 0;
    }
    $h = intdiv($total, 60);
    $m = $total % 60;
    if ($h > 23) {
        return '23:59';
    }
    return sprintf('%02d:%02d', $h, $m);
}

function min_booking_date(bool $allowH0 = false): string
{
    return $allowH0 ? date('Y-m-d') : date('Y-m-d', strtotime('+1 day'));
}

/**
 * Buat file PDF minimal yang valid untuk simulasi lampiran pada mode uji coba.
 * @return array{0:?string,1:?string,2:?string}
 */
function create_simulated_pdf(string $jenisLampiran): array
{
    if (!is_dir(UPLOAD_DIR) && !mkdir(UPLOAD_DIR, 0775, true)) {
        return [null, null, 'Folder penyimpanan lampiran tidak dapat dibuat.'];
    }
    $slug = strpos($jenisLampiran, 'Surat') !== false
        ? 'Surat_Persetujuan_Kaprodi_Simulasi.pdf'
        : 'Jadwal_Pembelajaran_Simulasi.pdf';
    $label = preg_replace('/[^A-Za-z0-9 \/.,:-]+/', '', $jenisLampiran);
    $text  = "SIM-KELAS PKTJ - Lampiran Simulasi Uji Coba ($label)";
    $stream = "BT /F1 12 Tf 50 740 Td ($text) Tj ET";
    $objs = [
        "1 0 obj << /Type /Catalog /Pages 2 0 R >> endobj\n",
        "2 0 obj << /Type /Pages /Kids [3 0 R] /Count 1 >> endobj\n",
        "3 0 obj << /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >> endobj\n",
        "4 0 obj << /Length " . strlen($stream) . " >> stream\n$stream\nendstream endobj\n",
        "5 0 obj << /Type /Font /Subtype /Type1 /BaseFont /Helvetica >> endobj\n",
    ];
    $pdf = "%PDF-1.4\n";
    $offsets = [0];
    foreach ($objs as $obj) {
        $offsets[] = strlen($pdf);
        $pdf .= $obj;
    }
    $xref = strlen($pdf);
    $pdf .= "xref\n0 6\n0000000000 65535 f \n";
    for ($i = 1; $i <= 5; $i++) {
        $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
    }
    $pdf .= "trailer << /Size 6 /Root 1 0 R >>\nstartxref\n$xref\n%%EOF";

    $name = bin2hex(random_bytes(16)) . '.pdf';
    if (file_put_contents(UPLOAD_DIR . '/' . $name, $pdf) === false) {
        return [null, null, 'Lampiran simulasi tidak dapat disimpan.'];
    }
    return [$name, $slug, null];
}

/* ---------- Tampilan status ---------- */
const STATUS_LABEL = [
    'menunggu'   => 'Menunggu verifikasi',
    'disetujui'  => 'Disetujui',
    'ditolak'    => 'Ditolak',
    'dibatalkan' => 'Dibatalkan',
    'selesai'    => 'Selesai lebih awal',
    'terlaksana' => 'Terlaksana',
    'berlangsung'=> 'Sedang berlangsung',
];

/** Status untuk ditampilkan: turunan dari status DB + waktu sekarang. */
function display_status(array $b): string
{
    if ($b['status'] === 'disetujui') {
        $now   = date('Y-m-d H:i:s');
        $start = $b['tanggal'] . ' ' . $b['jam_mulai'];
        $end   = $b['tanggal'] . ' ' . $b['jam_selesai'];
        if ($now >= $end) {
            return 'terlaksana';
        }
        if ($now >= $start) {
            return 'berlangsung';
        }
    }
    return $b['status'];
}

function status_badge(array $b): string
{
    $s = display_status($b);
    return '<span class="badge badge-' . e($s) . '">' . e(STATUS_LABEL[$s] ?? $s) . '</span>';
}

/* ---------- Upload lampiran ---------- */
/**
 * @return array{0:?string,1:?string,2:?string} [nama tersimpan, nama asli, pesan error]
 */
function handle_upload(string $field): array
{
    if (empty($_FILES[$field]) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) {
        return [null, null, null];
    }
    $f = $_FILES[$field];
    if ($f['error'] !== UPLOAD_ERR_OK) {
        return [null, null, 'Unggah lampiran gagal (kode ' . (int)$f['error'] . ').'];
    }
    if ($f['size'] > MAX_UPLOAD_BYTES) {
        return [null, null, 'Ukuran lampiran maksimal 2 MB.'];
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    $ext  = ['application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png'][$mime] ?? null;
    if ($ext === null) {
        return [null, null, 'Lampiran harus berformat PDF, JPG, atau PNG.'];
    }
    if (!is_dir(UPLOAD_DIR) && !mkdir(UPLOAD_DIR, 0775, true)) {
        return [null, null, 'Folder penyimpanan lampiran tidak dapat dibuat.'];
    }
    $name = bin2hex(random_bytes(16)) . '.' . $ext;
    if (!move_uploaded_file($f['tmp_name'], UPLOAD_DIR . '/' . $name)) {
        return [null, null, 'Lampiran tidak dapat disimpan.'];
    }
    $orig = mb_substr(preg_replace('/[^\w.\- ]+/u', '_', basename($f['name'])), 0, 120);
    return [$name, $orig, null];
}
