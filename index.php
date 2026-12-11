<?php
// CATAT KAS - PHP Native + MySQL, untuk penggunaan lokal.
declare(strict_types=1);
date_default_timezone_set('Asia/Jakarta');
session_start();

// 1. Konfigurasi database (sesuaikan dengan Laragon jika berbeda).
$host = '127.0.0.1';
$user = 'root';
$password = '';
$database = 'db_kas_umkm';
$port = 3306;

function e(string $value): string {
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
function rupiah($value): string {
    return ($value < 0 ? '-Rp' : 'Rp') . number_format(abs($value), 0, ',', '.');
}
function redirectWith(string $type, string $message): void {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
    header('Location: ./', true, 303);
    exit;
}

$_SESSION['csrf'] ??= bin2hex(random_bytes(32));
$token = $_SESSION['csrf'];
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);
$old = $_SESSION['old'] ?? [];
unset($_SESSION['old']);

$totalMasuk = $totalKeluar = 0;
$transaksi = [];
$dbError = false;

try {
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $conn = new mysqli($host, $user, $password, $database, $port);
    $conn->set_charset('utf8mb4');

    // 2. CREATE dan DELETE menggunakan POST, prepared statement dan CSRF.
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!is_string($_POST['csrf'] ?? null) || !hash_equals($token, $_POST['csrf'])) {
            redirectWith('danger', 'Permintaan tidak valid. Silakan coba lagi.');
        }
        $action = $_POST['action'] ?? '';
        if ($action === 'create') {
            $tanggal = is_string($_POST['tanggal'] ?? null) ? $_POST['tanggal'] : '';
            $keterangan = is_string($_POST['keterangan'] ?? null) ? trim($_POST['keterangan']) : '';
            $jenis = is_string($_POST['jenis'] ?? null) ? $_POST['jenis'] : '';
            $rawNominal = $_POST['nominal'] ?? '';
            $nominal = is_string($rawNominal) ? filter_var($rawNominal, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 2147483647]]) : false;
            $date = DateTimeImmutable::createFromFormat('!Y-m-d', $tanggal);
            $validDate = $date && $date->format('Y-m-d') === $tanggal && (int)$date->format('Y') >= 1000;
            if (!$validDate || !preg_match('/\A.{1,255}\z/us', $keterangan) || !in_array($jenis, ['masuk', 'keluar'], true) || $nominal === false) {
                $_SESSION['old'] = ['tanggal' => $tanggal, 'keterangan' => $keterangan, 'jenis' => $jenis, 'nominal' => is_string($rawNominal) ? $rawNominal : ''];
                redirectWith('danger', 'Isi tanggal, keterangan (1–255 karakter), jenis, dan nominal rupiah bulat positif dengan benar.');
            }
            $nominal = (int)$nominal;
            $stmt = $conn->prepare('INSERT INTO transaksi (tanggal, keterangan, jenis, nominal) VALUES (?, ?, ?, ?)');
            $stmt->bind_param('sssi', $tanggal, $keterangan, $jenis, $nominal);
            $stmt->execute();
            $stmt->close();
            redirectWith('success', 'Transaksi berhasil disimpan.');
        } elseif ($action === 'delete') {
            $rawId = $_POST['id'] ?? '';
            $id = is_string($rawId) ? filter_var($rawId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 2147483647]]) : false;
            if ($id === false) redirectWith('danger', 'ID transaksi tidak valid.');
            $id = (int)$id;
            $stmt = $conn->prepare('DELETE FROM transaksi WHERE id = ?');
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $deleted = $stmt->affected_rows;
            $stmt->close();
            redirectWith($deleted ? 'success' : 'danger', $deleted ? 'Transaksi berhasil dihapus.' : 'Transaksi tidak ditemukan.');
        }
        redirectWith('danger', 'Aksi tidak dikenali.');
    }

    // 3. READ: agregasi saldo dan riwayat terbaru.
    $summary = $conn->query("SELECT COALESCE(SUM(CASE WHEN jenis = 'masuk' THEN nominal ELSE 0 END), 0) AS total_masuk,
        COALESCE(SUM(CASE WHEN jenis = 'keluar' THEN nominal ELSE 0 END), 0) AS total_keluar FROM transaksi")->fetch_assoc();
    $totalMasuk = (int)$summary['total_masuk'];
    $totalKeluar = (int)$summary['total_keluar'];
    $result = $conn->query('SELECT id, tanggal, keterangan, jenis, nominal FROM transaksi ORDER BY tanggal DESC, id DESC');
    while ($row = $result->fetch_assoc()) $transaksi[] = $row;
    $conn->close();
} catch (Throwable $error) {
    error_log('Catat Kas: ' . $error->getMessage());
    $dbError = true;
    http_response_code(503);
}
$saldo = $totalMasuk - $totalKeluar;
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Catat Kas | Keuangan UMKM</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
<style>
/* CSS mandiri menjaga tampilan tetap berfungsi meskipun CDN tidak tersedia. */
*{box-sizing:border-box}body{margin:0;background:#f4f7f6;color:#1b3028;font-family:system-ui,-apple-system,"Segoe UI",sans-serif;font-size:15px;line-height:1.55}button,input,select{font:inherit}button{cursor:pointer}button:disabled,input:disabled,select:disabled{opacity:.55;cursor:not-allowed}.wrap{max-width:1120px;margin:auto;padding:0 24px}.topbar{background:#123c30;color:#fff;padding:19px 0}.navinner{display:flex;align-items:center;justify-content:space-between;gap:16px}.brand{display:flex;align-items:center;gap:12px}.logo{width:44px;height:44px;background:#d9f5e4;color:#12563c;border-radius:13px;display:grid;place-items:center}.brand strong{font-size:21px;display:block;line-height:1.2}.brand small{color:#bddacf;font-size:12px}.local{font-size:12px;color:#d9f5e4;display:flex;gap:7px;align-items:center}.dot{height:8px;width:8px;border-radius:50%;background:#87e6ac}.main{padding-top:34px;padding-bottom:30px}.eyebrow{font-size:11px;font-weight:750;color:#467264;letter-spacing:1.5px;text-transform:uppercase;margin:0 0 7px}h1{font-size:30px;letter-spacing:-.9px;line-height:1.2;margin:0 0 8px;font-weight:750}.intro{color:#66766f;margin:0 0 25px}.metrics{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:16px;margin-bottom:25px}.metric{border-radius:16px;padding:22px;min-width:0}.metric.in{background:#e2f5e9;color:#155f39;border:1px solid #c4e8d1}.metric.out{background:#fcecee;color:#a12d3c;border:1px solid #f3d1d6}.metric.balance{background:#20372f;color:white;border:1px solid #20372f}.metric-label{font-size:13px;font-weight:600;margin-bottom:12px;display:flex;align-items:center;gap:8px}.metric-value{font-size:clamp(19px,2.6vw,29px);font-weight:750;letter-spacing:-.7px;overflow-wrap:anywhere;font-variant-numeric:tabular-nums;line-height:1.25}.metric-note{margin-top:9px;font-size:12px;opacity:.85}.panel{background:#fff;border:1px solid #dce6e0;border-radius:16px;margin-bottom:20px;padding:23px;box-shadow:0 3px 12px #183c2910}.panel h2{font-size:19px;margin:0 0 4px;letter-spacing:-.35px;font-weight:700}.muted{font-size:13px;color:#65776e;margin:0}.entry{display:grid;grid-template-columns:1fr 1.65fr 1.15fr 1.15fr auto;gap:12px;align-items:end;margin-top:19px}.field{min-width:0}.field label{display:block;font-size:12px;font-weight:650;color:#3e5448;margin-bottom:6px}.field input,.field select{width:100%;min-width:0;min-height:44px;border:1px solid #cddbd3;border-radius:8px;background:#fff;color:#20372f;padding:10px 11px;outline-offset:2px}.field input:focus,.field select:focus{outline:2px solid #2a895d}.save{min-height:44px;padding:10px 17px;background:#19744b;border:1px solid #19744b;color:#fff;border-radius:8px;font-size:14px;font-weight:700;white-space:nowrap}.save:hover{background:#125c3a}.history-head{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:17px}.count{background:#eef3ef;border-radius:20px;padding:5px 12px;font-size:12px;font-weight:650;white-space:nowrap}.table-scroll{overflow-x:auto}table{border-collapse:collapse;width:100%;min-width:650px;text-align:left;vertical-align:middle}th{background:#f4f7f5;padding:12px 13px;color:#60736a;font-size:12px;font-weight:650}td{border-bottom:1px solid #e8eee9;padding:15px 13px;font-size:14px}tbody tr:last-child td{border-bottom:0}.desc{font-weight:600;max-width:350px;overflow-wrap:anywhere}.num{text-align:right;white-space:nowrap;font-variant-numeric:tabular-nums;font-weight:700}.cash-in{color:#187444}.cash-out{color:#ad3444}.tag{display:inline-block;border-radius:20px;font-size:12px;font-weight:650;padding:4px 10px;white-space:nowrap}.tag.in{color:#14633a;background:#e2f5e9}.tag.out{color:#a12d3c;background:#fcecee}.delete{border:1px solid #ebcdd1;background:white;color:#ad3444;border-radius:7px;padding:6px 10px;font-size:12px;font-weight:650}.delete:hover{background:#fcecee}.empty{text-align:center;padding:35px 12px;color:#66766f}.empty strong{display:block;color:#263f33;margin-bottom:4px}.notice{padding:13px 15px;border-radius:9px;margin-bottom:18px;font-size:14px}.notice.success{background:#e2f5e9;color:#155f39;border:1px solid #c4e8d1}.notice.danger{background:#fcecee;color:#9d2634;border:1px solid #f3d1d6}.foot{font-size:12px;color:#63756b;display:flex;justify-content:space-between;flex-wrap:wrap;gap:8px;padding-top:4px}.sr-only{position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0}button:focus-visible{outline:3px solid #488f6b;outline-offset:3px}@media(max-width:900px){.entry{grid-template-columns:repeat(2,minmax(0,1fr))}.save{grid-column:1/-1}}@media(max-width:580px){.wrap{padding-left:15px;padding-right:15px}.main{padding-top:23px}h1{font-size:25px}.metrics{grid-template-columns:1fr;gap:10px}.metric{padding:15px 17px}.metric-label{margin-bottom:5px}.metric-value{font-size:24px}.panel{padding:16px}.entry{grid-template-columns:1fr}.local{font-size:11px}.brand small{font-size:10px}.foot{display:block}}
</style>
</head>
<body>
<header class="topbar"><div class="wrap navinner">
<div class="brand"><div class="logo" aria-hidden="true"><svg width="25" height="25" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="3"/><path d="M3 9h18M15 12h6v4h-6a2 2 0 0 1 0-4Z"/></svg></div><div><strong>Catat Kas</strong><small>Pencatatan keuangan UMKM</small></div></div>
<div class="local"><span class="dot"></span> Aplikasi lokal</div>
</div></header>
<main class="wrap main">
<p class="eyebrow">Dashboard keuangan</p>
<h1>Kelola kas usahamu.</h1>
<p class="intro">Catat pemasukan dan pengeluaran, pantau saldo kas dalam satu tempat.</p>
<?php if ($dbError): ?>
<div class="notice danger" role="alert"><strong>Database belum terhubung.</strong> Pastikan MySQL berjalan, import <code>database.sql</code>, dan periksa konfigurasi database di awal file <code>index.php</code>. Ringkasan belum tersedia.</div>
<?php elseif ($flash): ?>
<div class="notice <?= e($flash['type']) ?>" role="status"><?= e($flash['message']) ?></div>
<?php endif; ?>
<section class="metrics" aria-label="Ringkasan keuangan">
<div class="metric in"><div class="metric-label"><span aria-hidden="true">↗</span> Total pemasukan</div><div class="metric-value"><?= $dbError ? '—' : e(rupiah($totalMasuk)) ?></div><div class="metric-note">Seluruh kas masuk</div></div>
<div class="metric out"><div class="metric-label"><span aria-hidden="true">↘</span> Total pengeluaran</div><div class="metric-value"><?= $dbError ? '—' : e(rupiah($totalKeluar)) ?></div><div class="metric-note">Seluruh kas keluar</div></div>
<div class="metric balance"><div class="metric-label"><span aria-hidden="true">=</span> Saldo akhir kas</div><div class="metric-value"><?= $dbError ? '—' : e(rupiah($saldo)) ?></div><div class="metric-note">Pemasukan dikurangi pengeluaran</div></div>
</section>
<section class="panel" aria-labelledby="form-title">
<h2 id="form-title">Tambah transaksi</h2><p class="muted">Isi informasi transaksi keuangan harian.</p>
<form method="post" action="" class="entry">
<input type="hidden" name="action" value="create"><input type="hidden" name="csrf" value="<?= e($token) ?>">
<div class="field"><label for="tanggal">Tanggal</label><input class="form-control" type="date" id="tanggal" name="tanggal" value="<?= e($old['tanggal'] ?? date('Y-m-d')) ?>" required <?= $dbError ? 'disabled' : '' ?>></div>
<div class="field"><label for="keterangan">Keterangan</label><input class="form-control" type="text" id="keterangan" name="keterangan" maxlength="255" placeholder="Contoh: Penjualan harian" value="<?= e($old['keterangan'] ?? '') ?>" required <?= $dbError ? 'disabled' : '' ?>></div>
<div class="field"><label for="jenis">Jenis transaksi</label><select class="form-select" id="jenis" name="jenis" required <?= $dbError ? 'disabled' : '' ?>><option value="masuk" <?= ($old['jenis'] ?? '') === 'masuk' ? 'selected' : '' ?>>Pemasukan</option><option value="keluar" <?= ($old['jenis'] ?? '') === 'keluar' ? 'selected' : '' ?>>Pengeluaran</option></select></div>
<div class="field"><label for="nominal">Nominal (Rp)</label><input class="form-control" type="number" id="nominal" name="nominal" min="1" max="2147483647" step="1" placeholder="50000" value="<?= e($old['nominal'] ?? '') ?>" required <?= $dbError ? 'disabled' : '' ?>></div>
<button type="submit" class="btn save" <?= $dbError ? 'disabled' : '' ?>>+ Simpan</button>
</form>
</section>
<section class="panel" aria-labelledby="history-title">
<div class="history-head"><div><h2 id="history-title">Riwayat transaksi</h2><p class="muted">Diurutkan dari tanggal terbaru.</p></div><span class="count"><?= $dbError ? 'Tidak tersedia' : count($transaksi) . ' transaksi' ?></span></div>
<div class="table-responsive table-scroll"><table><thead><tr><th scope="col">Tanggal</th><th scope="col">Keterangan</th><th scope="col">Jenis</th><th scope="col" class="num">Nominal</th><th scope="col" style="text-align:right">Aksi</th></tr></thead><tbody>
<?php if ($dbError || !$transaksi): ?>
<tr><td colspan="5" class="empty"><strong><?= $dbError ? 'Riwayat tidak tersedia' : 'Belum ada transaksi' ?></strong><?= $dbError ? 'Periksa koneksi database.' : 'Tambahkan transaksi pertamamu melalui form di atas.' ?></td></tr>
<?php else: foreach ($transaksi as $t): $masuk = $t['jenis'] === 'masuk'; ?>
<tr><td><?= e(date('d/m/Y', strtotime($t['tanggal']))) ?></td><td class="desc"><?= e($t['keterangan']) ?></td><td><span class="tag <?= $masuk ? 'in' : 'out' ?>"><?= $masuk ? 'Masuk' : 'Keluar' ?></span></td><td class="num <?= $masuk ? 'cash-in' : 'cash-out' ?>"><?= $masuk ? '+' : '−' ?><?= e(rupiah((int)$t['nominal'])) ?></td><td style="text-align:right"><form method="post" action="" onsubmit="return confirm('Yakin ingin menghapus transaksi ini? Data yang dihapus tidak dapat dikembalikan.');"><input type="hidden" name="action" value="delete"><input type="hidden" name="csrf" value="<?= e($token) ?>"><input type="hidden" name="id" value="<?= (int)$t['id'] ?>"><button type="submit" class="delete" aria-label="Hapus transaksi <?= e($t['keterangan']) ?>">Hapus</button></form></td></tr>
<?php endforeach; endif; ?>
</tbody></table></div>
</section>
<footer class="foot"><span>Catat Kas · Sistem pencatatan arus kas sederhana</span><span>Saldo kas bukan laba bersih akuntansi.</span></footer>
</main>
</body>
</html>
