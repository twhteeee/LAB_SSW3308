// Starts Vitest from "C:\..." even when the terminal opened in "c:\...".
// Vitest 4 loads itself twice (and finds no tests) when the drive letter is lowercase.
import { spawnSync } from "node:child_process";

const cwd = process.cwd().replace(/^[a-z]:/, (drive) => drive.toUpperCase());
const args = ["node_modules/vitest/vitest.mjs", "run", ...process.argv.slice(2)];

const result = spawnSync(process.execPath, args, { cwd, stdio: "inherit" });
process.exit(result.status ?? 1);
