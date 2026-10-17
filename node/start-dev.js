#!/usr/bin/env node
const path = require('path');
const { spawnSync } = require('child_process');

const projectDir = path.resolve(__dirname, '..');

function docker(args, captureOutput = false) {
  const result = spawnSync('docker', args, {
    cwd: projectDir,
    encoding: 'utf8',
    stdio: captureOutput ? ['inherit', 'pipe', 'inherit'] : 'inherit',
  });
  if (result.error) {
    console.error(`Unable to start Docker: ${result.error.message}`);
    process.exit(1);
  }
  if (result.status !== 0) {
    console.error(`Docker ${args[0]} failed (${result.signal || `exit code ${result.status}`}).`);
    process.exit(result.status || 1);
  }
  return result.stdout;
}

console.warn('Development startup stops ALL running containers on the current Docker daemon, including other projects.');
const containers = docker(['ps', '--quiet'], true).trim().split(/\s+/).filter(Boolean);
if (containers.length) {
  console.log(`Stopping ${containers.length} running container(s) to free published ports...`);
  docker(['stop', ...containers]);
}
docker(['compose', 'up', '-d', '--force-recreate', 'mysql', 'php-apache']);
docker(['compose', 'exec', '-T', 'php-apache', 'php', 'artisan', 'app:initialize-database', '--no-interaction']);
