import { spawnSync } from "node:child_process";

const exported = spawnSync(process.execPath, ["--env-file=.env", "tools/export-supabase.mjs"], {
  cwd: process.cwd(),
  encoding: "buffer",
  maxBuffer: 20 * 1024 * 1024,
});

if (exported.status !== 0) {
  process.stderr.write(exported.stderr || Buffer.from("Content export failed.\n"));
  process.exit(exported.status || 1);
}

const imported = spawnSync(
  "C:/wamp64/bin/php/php8.5.0/php.exe",
  ["tools/import-content.php"],
  {
    cwd: process.cwd(),
    input: exported.stdout,
    encoding: "utf8",
    maxBuffer: 20 * 1024 * 1024,
  },
);

if (imported.stdout) process.stdout.write(imported.stdout);
if (imported.stderr) process.stderr.write(imported.stderr);
process.exit(imported.status || 0);
