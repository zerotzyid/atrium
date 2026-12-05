<?php

require __DIR__ . '/../../vendor/autoload.php';

$app = require __DIR__ . '/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Pterodactyl\Services\Plugin\PluginService;

$svc = new PluginService();
$base = sys_get_temp_dir() . '/zxverify-' . uniqid();
@mkdir($base, 0777, true);

$pass = 0;
$fail = 0;
function check(string $name, bool $cond): void
{
    global $pass, $fail;
    if ($cond) {
        $pass++;
        echo "PASS  {$name}\n";
    } else {
        $fail++;
        echo "FAIL  {$name}\n";
    }
}

function makeZip(string $path, array $entries): void
{
    $z = new ZipArchive();
    $z->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);
    foreach ($entries as $n => $c) {
        $z->addFromString($n, $c);
    }
    $z->close();
}

// 1. zip-slip
$z1 = "$base/evil.zx";
makeZip($z1, ['../evil.txt' => 'x']);
try {
    $svc->extractSecure(new UploadedFile($z1, 'evil.zx', 'application/zip', null, true), "$base/out1");
    check('zip-slip ditolak', false);
} catch (\Throwable $e) {
    check('zip-slip ditolak', str_contains($e->getMessage(), 'Path tidak aman'));
}

// 2. valid archive + manifest
$z2 = "$base/good.zx";
makeZip($z2, [
    'plugin.json' => json_encode(['name' => 'Demo', 'version' => '1.0.0', 'id' => 'demo']),
    'plugin.php' => '<?php // ok',
]);
try {
    $svc->extractSecure(new UploadedFile($z2, 'good.zx', 'application/zip', null, true), "$base/out2");
    $m = $svc->manifestFromDir("$base/out2");
    check('arsip valid + manifest', ($m['name'] ?? '') === 'Demo');
} catch (\Throwable $e) {
    check('arsip valid + manifest', false);
}

// 3. incompatible version
try {
    $svc->validateManifest(['name' => 'X', 'version' => '1', 'min_panel' => '999']);
    check('versi tidak kompatibel ditolak', false);
} catch (\Throwable $e) {
    check('versi tidak kompatibel ditolak', true);
}

// 4. checksum
$z3 = "$base/checksum.bin";
file_put_contents($z3, 'hello');
check('checksum sha256', strlen($svc->checksumFile($z3)) === 64);

echo "\n{$pass} lulus, {$fail} gagal\n";
@File::deleteDirectory($base);
exit($fail > 0 ? 1 : 0);