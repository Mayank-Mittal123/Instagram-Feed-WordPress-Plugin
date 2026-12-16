import { existsSync } from 'node:fs';
import { join, resolve } from 'node:path';
import { spawnSync } from 'node:child_process';

const root = resolve(process.cwd());
const envWasm = process.env.PHP_WASM_BIN;
const localWasm = join(root, 'node_modules/@php-wasm/cli/php-wasm.js');

const phpCode = `
$root = getcwd();
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root));
$files = [];
foreach ($it as $file) {
	if (!$file->isFile() || $file->getExtension() !== 'php') {
		continue;
	}
	$path = str_replace('\\\\', '/', $file->getPathname());
	if (preg_match('#/(node_modules|dist|vendor|\\.git)/#', $path)) {
		continue;
	}
	$files[] = $path;
}
sort($files);
if (empty($files)) {
	fwrite(STDERR, "No PHP files found.\\n");
	exit(1);
}
$failed = 0;
foreach ($files as $path) {
	$code = file_get_contents($path);
	try {
		token_get_all($code, TOKEN_PARSE);
	} catch (ParseError $e) {
		$failed++;
		$rel = ltrim(str_replace(str_replace('\\\\', '/', $root), '', $path), '/');
		fwrite(STDERR, sprintf("FAIL %s:%d: %s\\n", $rel, $e->getLine(), $e->getMessage()));
	}
}
if ($failed > 0) {
	fwrite(STDERR, sprintf("\\n%d PHP file(s) failed syntax check.\\n", $failed));
	exit(1);
}
echo sprintf("OK: %d PHP files passed syntax check.\\n", count($files));
`;

let cmd = 'php';
let args = ['-r', phpCode];

const wasmBin = envWasm && existsSync(envWasm) ? envWasm : existsSync(localWasm) ? localWasm : null;
if (wasmBin) {
  cmd = process.execPath;
  args = [wasmBin, '-r', phpCode];
}

const res = spawnSync(cmd, args, {
  cwd: root,
  stdio: 'inherit',
});

process.exit(res.status ?? 1);
