import { existsSync } from 'node:fs';
import { join, resolve } from 'node:path';
import { spawnSync } from 'node:child_process';

const root = resolve(process.cwd());
const envWasm = process.env.PHP_WASM_BIN;
const localWasm = join(root, 'node_modules/@php-wasm/cli/php-wasm.js');

let cmd = 'php';
let args = ['-f', 'tests/php/run.php'];

const wasmBin = envWasm && existsSync(envWasm) ? envWasm : existsSync(localWasm) ? localWasm : null;
if (wasmBin) {
  cmd = process.execPath;
  args = [wasmBin, '-f', 'tests/php/run.php'];
}

const res = spawnSync(cmd, args, {
  cwd: root,
  stdio: 'inherit',
});

process.exit(res.status ?? 1);
