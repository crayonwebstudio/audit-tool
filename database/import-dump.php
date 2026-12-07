<?php
/**
 * One-off import of the seed DB dump from the source Google Drive zip.
 *
 * Guarded by IMPORT_DUMP=1: with the env var unset it exits immediately and
 * does nothing, so the file is inert in normal deploys. Run once via the
 * post-deployment command, verify, then delete this file and the env var.
 *
 * Steps: fetch the Drive interstitial, follow its confirm form to download
 * the zip, extract the .sql, import it statement by statement through PDO
 * (the app's own DB env vars), record the renamed 2024_02_02 migration so
 * the next migrate does not re-run it, and print row counts.
 */
if (getenv('IMPORT_DUMP') !== '1') {
    echo "IMPORT_DUMP not set, skipping dump import.\n";
    exit(0);
}

$driveId = '1NEqfd9-H0etZk--NxScPcRB0O4tCDscA';
$tmp = sys_get_temp_dir() . '/audit-import';
if (!is_dir($tmp)) {
    mkdir($tmp, 0777, true);
}
$ctx = stream_context_create([
    'http' => ['timeout' => 300, 'header' => "User-Agent: Mozilla/5.0\r\n"],
]);

// 1. Fetch the virus-scan interstitial and read its confirm form.
$html = @file_get_contents("https://drive.google.com/uc?export=download&id={$driveId}", false, $ctx);
if ($html === false || stripos($html, 'download-form') === false) {
    fwrite(STDERR, "IMPORT FAILED: could not fetch Drive interstitial\n");
    exit(1);
}
preg_match_all('/<input type="hidden" name="([^"]+)" value="([^"]*)"/', $html, $m, PREG_SET_ORDER);
$params = [];
foreach ($m as $row) {
    $params[$row[1]] = $row[2];
}
if (empty($params['confirm'])) {
    fwrite(STDERR, "IMPORT FAILED: no confirm token in interstitial\n");
    exit(1);
}
$zipPath = $tmp . '/audit.zip';
$url = 'https://drive.usercontent.google.com/download?' . http_build_query($params);
if (!@copy($url, $zipPath, $ctx) || filesize($zipPath) < 1000000) {
    fwrite(STDERR, "IMPORT FAILED: zip download failed or too small\n");
    exit(1);
}
echo 'downloaded ' . filesize($zipPath) . " bytes\n";

// 2. Extract the inner .sql.zip, then the .sql (ZipArchive, else unzip binary).
$sqlPath = $tmp . '/webranking_2026-12-07_12-20-10.sql';
$extracted = false;
if (class_exists('ZipArchive')) {
    $z = new ZipArchive();
    if ($z->open($zipPath) === true) {
        $z->extractTo($tmp, ['webranking-main/webranking_2026-12-07_12-20-10.sql.zip']);
        $z->close();
        $inner = $tmp . '/webranking-main/webranking_2026-12-07_12-20-10.sql.zip';
        $z2 = new ZipArchive();
        if ($z2->open($inner) === true) {
            $z2->extractTo($tmp);
            $z2->close();
            $extracted = file_exists($sqlPath);
        }
    }
}
if (!$extracted) {
    $inner = $tmp . '/webranking-main/webranking_2026-12-07_12-20-10.sql.zip';
    $out = [];
    $r = 0;
    exec('unzip -o ' . escapeshellarg($zipPath) . ' ' . escapeshellarg('webranking-main/webranking_2026-12-07_12-20-10.sql.zip') . ' -d ' . escapeshellarg($tmp) . ' 2>&1; unzip -o ' . escapeshellarg($inner) . ' -d ' . escapeshellarg($tmp) . ' 2>&1', $out, $r);
    $extracted = file_exists($sqlPath);
}
if (!$extracted) {
    fwrite(STDERR, "IMPORT FAILED: could not extract the .sql file\n");
    exit(1);
}
@unlink($zipPath);

// 3. Split the dump into statements, respecting quotes and comments.
function splitSqlStatements(string $sql): array
{
    $stmts = [];
    $buf = '';
    $len = strlen($sql);
    $inSingle = $inDouble = $inBacktick = $inLine = $inBlock = false;
    for ($i = 0; $i < $len; $i++) {
        $c = $sql[$i];
        $n = $i + 1 < $len ? $sql[$i + 1] : '';
        if ($inLine) {
            $buf .= $c;
            if ($c === "\n") {
                $inLine = false;
            }
            continue;
        }
        if ($inBlock) {
            $buf .= $c;
            if ($c === '*' && $n === '/') {
                $buf .= $n;
                $i++;
                $inBlock = false;
            }
            continue;
        }
        if ($inSingle) {
            $buf .= $c;
            if ($c === '\\' && $n !== '') {
                $buf .= $n;
                $i++;
            } elseif ($c === "'") {
                $inSingle = false;
            }
            continue;
        }
        if ($inDouble) {
            $buf .= $c;
            if ($c === '\\' && $n !== '') {
                $buf .= $n;
                $i++;
            } elseif ($c === '"') {
                $inDouble = false;
            }
            continue;
        }
        if ($inBacktick) {
            $buf .= $c;
            if ($c === '`') {
                $inBacktick = false;
            }
            continue;
        }
        if ($c === '-' && $n === '-' && ($i + 2 >= $len || $sql[$i + 2] === ' ' || $sql[$i + 2] === "\t")) {
            $inLine = true;
            $buf .= $c;
            continue;
        }
        if ($c === '#') {
            $inLine = true;
            $buf .= $c;
            continue;
        }
        if ($c === '/' && $n === '*') {
            $inBlock = true;
            $buf .= $c;
            continue;
        }
        if ($c === "'") {
            $inSingle = true;
            $buf .= $c;
            continue;
        }
        if ($c === '"') {
            $inDouble = true;
            $buf .= $c;
            continue;
        }
        if ($c === '`') {
            $inBacktick = true;
            $buf .= $c;
            continue;
        }
        if ($c === ';') {
            $stmts[] = $buf;
            $buf = '';
            continue;
        }
        $buf .= $c;
    }
    if (trim($buf) !== '') {
        $stmts[] = $buf;
    }
    return $stmts;
}

$pdo = new PDO(
    'mysql:host=' . getenv('DB_HOST') . ';port=' . getenv('DB_PORT') . ';dbname=' . getenv('DB_DATABASE'),
    getenv('DB_USERNAME'),
    getenv('DB_PASSWORD'),
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);
$sql = file_get_contents($sqlPath);
$stmts = splitSqlStatements($sql);
$ran = 0;
foreach ($stmts as $s) {
    $s = trim($s);
    if ($s === '') {
        continue;
    }
    // Skip statements that contain no real SQL (only comments). NOTE: do NOT
    // skip mysqldump conditional comments /*!...*/: MySQL executes those,
    // and the dump relies on them (the header SETs @OLD_TIME_ZONE etc. that
    // the footer restores). Skipping them made the footer SET TIME_ZONE fail
    // with "can't be set to the value of 'NULL'".
    $code = preg_replace('/--[^\n]*\n/', '', $s);
    $code = preg_replace('/#[^\n]*\n/', '', $code);
    $code = preg_replace('/\/\*.*?\*\//s', '', $code);
    if (trim($code) === '') {
        continue;
    }
    $pdo->exec($s);
    $ran++;
}
echo "executed {$ran} statements\n";

// 4. Record the renamed migration so the next migrate does not re-run it.
$pdo->exec("INSERT INTO migrations (migration, batch) VALUES ('2024_02_02_000000_add_verified_by_admin_to_users_table', 1) ON DUPLICATE KEY UPDATE batch=batch");
foreach (['users', 'settings', 'reports', 'report_data', 'password_resets', 'migrations'] as $t) {
    $n = $pdo->query("SELECT COUNT(*) FROM `{$t}`")->fetchColumn();
    echo "{$t}: {$n}\n";
}
echo "IMPORT DONE\n";
