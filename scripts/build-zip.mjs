import { existsSync, mkdirSync, rmSync, cpSync } from 'node:fs';
import { join, resolve } from 'node:path';
import { spawnSync } from 'node:child_process';

const root = resolve(process.cwd());
const distDir = join(root, 'dist');
const stageDir = join(distDir, '9heaven-instagram-feed');
const zipPath = join(distDir, '9heaven-instagram-feed.zip');

rmSync(stageDir, { recursive: true, force: true });
rmSync(zipPath, { force: true });
mkdirSync(stageDir, { recursive: true });

const copyTargets = [
  '9heaven-instagram-feed.php',
  'uninstall.php',
  'readme.txt',
  'README.md',
  'includes',
  'assets',
];

for (const item of copyTargets) {
  const src = join(root, item);
  if (existsSync(src)) {
    cpSync(src, join(stageDir, item), { recursive: true });
  }
}

const res = spawnSync('zip', ['-rq', zipPath, '9heaven-instagram-feed'], {
  cwd: distDir,
  stdio: 'inherit',
});

rmSync(stageDir, { recursive: true, force: true });

if (res.status !== 0) {
  console.error('Failed to create dist/9heaven-instagram-feed.zip');
  process.exit(res.status ?? 1);
}

console.log(`Created ${zipPath}`);
