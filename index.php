<?php
session_start();
$cfgCandidates = [
    '/app/config/config-rahasia.json',
    '/etc/secrets/config-rahasia.json',
    __DIR__ . '/config-rahasia.json',
    'config-rahasia.json',
];
$cfgPath = null;
foreach ($cfgCandidates as $candidate) {
    if (is_readable($candidate)) {
        $cfgPath = $candidate;
        break;
    }
}
$cfg = $cfgPath ? json_decode(file_get_contents($cfgPath), true) : null;
$user = $cfg['admin_user'] ?? 'demo';
$pass = $cfg['admin_pass'] ?? 'demo123';
$dataFile = __DIR__ . '/data/tugas.json';
if (!is_dir(dirname($dataFile))) mkdir(dirname($dataFile), 0777, true);
$tugas = file_exists($dataFile) ? json_decode(file_get_contents($dataFile), true) : [];
function simpan($f, $d) { file_put_contents($f, json_encode(array_values($d))); }
error_log("TugasKu: " . ($_SERVER['REQUEST_METHOD']) . " " . ($_GET['aksi'] ?? 'home'));

$aksi = $_GET['aksi'] ?? '';
if ($aksi === 'health') { echo 'OK'; exit; }
if ($aksi === 'keluar') { session_destroy(); header('Location: index.php'); exit; }

$pesan = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if ($aksi === 'masuk') {
    if ($_POST['u'] === $user && $_POST['p'] === $pass) { $_SESSION['login'] = $user; }
    else { $pesan = 'Username atau password salah'; error_log("Login gagal: " . $_POST['u']); }
  } elseif (!empty($_SESSION['login'])) {
    if ($aksi === 'tambah') $tugas[] = ['nama'=>$_POST['nama'], 'mk'=>$_POST['mk'], 'deadline'=>$_POST['deadline'], 'status'=>'Belum'];
    if ($aksi === 'hapus') unset($tugas[(int)$_POST['i']]);
    if ($aksi === 'selesai') $tugas[(int)$_POST['i']]['status'] = 'Selesai';
    simpan($dataFile, $tugas);
    header('Location: index.php'); exit;
  }
}
usort($tugas, fn($a, $b) => strcmp($a['deadline'], $b['deadline']));
$h = fn($s) => htmlspecialchars($s);

// DEBUG: info diagnosa secret file
$dbgSecret = '/etc/secrets/config-rahasia.json';
$dbgApp = '/app/config/config-rahasia.json';
$dbgEtc = is_readable($dbgSecret) ? 'bisa dibaca' : (file_exists($dbgSecret) ? 'ada tapi tidak bisa dibaca' : 'tidak ada');
$dbgLink = is_readable($dbgApp) ? 'bisa dibaca' : (file_exists($dbgApp) || is_link($dbgApp) ? 'ada tapi tidak bisa dibaca' : 'tidak ada');
$dbgJson = $cfgPath ? json_last_error_msg() : 'file tidak ditemukan';
$dbgUser = function_exists('posix_getpwuid') ? (posix_getpwuid(posix_geteuid())['name'] ?? '-') : '-';
?>
<!DOCTYPE html>
<html lang="id"><head><meta charset="utf-8"><title>TugasKu</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<style>
body{font-family:Arial,sans-serif;margin:0;background:#f1f5f9}
header{background:#1e40af;color:#fff;padding:14px 24px;display:flex;justify-content:space-between}
main{max-width:760px;margin:24px auto;background:#fff;padding:24px;border-radius:10px}
input,button{padding:8px;margin:4px 0}
button{background:#1e40af;color:#fff;border:0;border-radius:6px;cursor:pointer}
table{width:100%;border-collapse:collapse}td,th{padding:8px;border-bottom:1px solid #e2e8f0;text-align:left}
.warn{background:#fef3c7;padding:8px;border-radius:6px;font-size:13px}.err{color:#b91c1c}
</style></head><body>
<header><b>TugasKu</b><?php if (!empty($_SESSION['login'])): ?><span><?=$h($_SESSION['login'])?> | <a style="color:#fff" href="?aksi=keluar">Keluar</a></span><?php endif; ?></header>
<main>
<?php if (!$cfg): ?><p class="warn">Secret file belum terpasang di /app/config/config-rahasia.json (mode demo).<br>
DEBUG: /etc/secrets = <?=$h($dbgEtc)?> | /app/config = <?=$h($dbgLink)?> | json = <?=$h($dbgJson)?> | user = <?=$h($dbgUser)?></p>
<?php else: ?><p class="warn">Mode: <?=$h($cfg['app_env'] ?? '-')?> | Secret file terpasang (<?=$h(basename($cfgPath))?>)</p><?php endif; ?>

<?php if (empty($_SESSION['login'])): ?>
  <h2>Masuk ke Akun</h2>
  <?php if ($pesan): ?><p class="err"><?=$h($pesan)?></p><?php endif; ?>
  <form method="post" action="?aksi=masuk">
    <input name="u" placeholder="Username" required><br>
    <input name="p" type="password" placeholder="Password" required><br>
    <button>MASUK</button>
  </form>
<?php else: ?>
  <h2>Daftar Tugas (urut tanggal)</h2>
  <table><tr><th>Tugas</th><th>Mata Kuliah</th><th>Deadline</th><th>Status</th><th></th></tr>
  <?php foreach ($tugas as $i => $t): ?>
  <tr><td><?=$h($t['nama'])?></td><td><?=$h($t['mk'])?></td><td><?=$h($t['deadline'])?></td><td><?=$h($t['status'])?></td>
  <td><form method="post" style="display:inline" action="?aksi=selesai"><input type="hidden" name="i" value="<?=$i?>"><button>Selesai</button></form>
  <form method="post" style="display:inline" action="?aksi=hapus"><input type="hidden" name="i" value="<?=$i?>"><button style="background:#dc2626">Hapus</button></form></td></tr>
  <?php endforeach; if (!$tugas): ?><tr><td colspan="5">Belum ada tugas.</td></tr><?php endif; ?>
  </table>
  <h3>+ Tambah Tugas</h3>
  <form method="post" action="?aksi=tambah">
    <input name="nama" placeholder="Nama tugas" required>
    <input name="mk" placeholder="Mata kuliah" required>
    <input name="deadline" type="date" required>
    <button>Simpan</button>
  </form>
<?php endif; ?>
</main></body></html>
