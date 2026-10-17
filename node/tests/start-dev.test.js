const assert = require('node:assert/strict');
const fs = require('node:fs');
const os = require('node:os');
const path = require('node:path');
const { spawnSync } = require('node:child_process');
const { test } = require('node:test');

function fixture(t, { containers = 'abc123\ndef456\n', failCommand = '', exitCode = 7 } = {}) {
  const dir = fs.mkdtempSync(path.join(os.tmpdir(), 'start-dev-'));
  t.after(() => fs.rmSync(dir, { recursive: true, force: true }));
  fs.mkdirSync(path.join(dir, 'node'));
  fs.mkdirSync(path.join(dir, 'bin'));
  const script = path.join(dir, 'node', 'start-dev.js');
  fs.copyFileSync(path.join(__dirname, '..', 'start-dev.js'), script);
  fs.writeFileSync(path.join(dir, 'bin', 'docker'), `#!${process.execPath}
const fs = require('node:fs');
const args = process.argv.slice(2);
fs.appendFileSync('commands.jsonl', JSON.stringify({ args, cwd: process.cwd() }) + '\\n');
if (args[0] === ${JSON.stringify(failCommand)} || args[1] === ${JSON.stringify(failCommand)}) process.exit(${exitCode});
if (args[0] === 'ps') process.stdout.write(${JSON.stringify(containers)});
`, { mode: 0o755 });
  return {
    dir,
    run: (dockerAvailable = true) => spawnSync(process.execPath, [script], {
      cwd: os.tmpdir(),
      env: { ...process.env, PATH: dockerAvailable ? path.join(dir, 'bin') : '' },
      encoding: 'utf8',
    }),
    commands: () => fs.readFileSync(path.join(dir, 'commands.jsonl'), 'utf8')
      .trim().split('\n').map((line) => JSON.parse(line)),
  };
}

test('predev invokes the startup helper', () => {
  assert.equal(require('../../package.json').scripts.predev, 'node node/start-dev.js');
});

test('stops every running container before starting project services', (t) => {
  const { dir, run, commands } = fixture(t);
  const result = run();
  assert.equal(result.status, 0, result.stderr);
  assert.match(result.stderr, /ALL running containers/);
  assert.deepEqual(commands(), [
    { args: ['ps', '--quiet'], cwd: dir },
    { args: ['stop', 'abc123', 'def456'], cwd: dir },
    { args: ['compose', 'up', '-d', '--force-recreate', 'mysql', 'php-apache'], cwd: dir },
    { args: ['compose', 'exec', '-T', 'php-apache', 'php', 'artisan', 'app:initialize-database', '--no-interaction'], cwd: dir },
  ]);
});

test('skips docker stop when no containers are running', (t) => {
  const { run, commands } = fixture(t, { containers: '' });
  assert.equal(run().status, 0);
  assert.deepEqual(commands().map(({ args }) => args), [
    ['ps', '--quiet'],
    ['compose', 'up', '-d', '--force-recreate', 'mysql', 'php-apache'],
    ['compose', 'exec', '-T', 'php-apache', 'php', 'artisan', 'app:initialize-database', '--no-interaction'],
  ]);
});

for (const [command, count] of [['ps', 1], ['stop', 2], ['compose', 3], ['exec', 4]]) {
  test(`stops startup and propagates ${command} failures`, (t) => {
    const { run, commands } = fixture(t, { failCommand: command });
    const result = run();
    assert.equal(result.status, 7);
    assert.match(result.stderr, new RegExp(`Docker ${command === 'exec' ? 'compose' : command} failed`));
    assert.equal(commands().length, count);
  });
}

test('reports a missing Docker executable', (t) => {
  const { run } = fixture(t);
  const result = run(false);
  assert.equal(result.status, 1);
  assert.match(result.stderr, /Unable to start Docker/);
});
