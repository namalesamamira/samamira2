const { spawn, spawnSync } = require("node:child_process");
const { randomBytes } = require("node:crypto");
const fs = require("node:fs");
const os = require("node:os");
const path = require("node:path");

const url = new URL(process.env.PLAYWRIGHT_BASE_URL || "http://127.0.0.1:8765");
if (
    !["127.0.0.1", "localhost"].includes(url.hostname) ||
    url.protocol !== "http:" ||
    url.pathname !== "/"
) {
    throw new Error("Blog tests must use an isolated local HTTP server.");
}

const directory = fs.mkdtempSync(path.join(os.tmpdir(), "samamira-blog-e2e-"));
const database = path.join(directory, "database.sqlite");
fs.writeFileSync(database, "");
for (const folder of [
    "framework/cache/data",
    "framework/sessions",
    "framework/views",
    "logs",
]) {
    fs.mkdirSync(path.join(directory, folder), { recursive: true });
}

const env = {
    ...process.env,
    APP_ENV: "testing",
    APP_DEBUG: "false",
    APP_URL: url.origin,
    APP_KEY: `base64:${randomBytes(32).toString("base64")}`,
    APP_CONFIG_CACHE: path.join(directory, "config.php"),
    APP_ROUTES_CACHE: path.join(directory, "routes.php"),
    LARAVEL_STORAGE_PATH: directory,
    BLOG_IMAGE_ROOT: path.join(directory, "images"),
    BLOG_EDITOR: process.env.PLAYWRIGHT_BLOG_EDITOR || "markdown",
    DB_CONNECTION: "sqlite",
    DB_DATABASE: database,
    DB_URL: "",
    CACHE_STORE: "file",
    SESSION_DRIVER: "file",
    SESSION_DOMAIN: "",
    SESSION_SECURE_COOKIE: "false",
    QUEUE_CONNECTION: "sync",
    MAIL_MAILER: "array",
    BCRYPT_ROUNDS: "4",
    SENTRY_LARAVEL_DSN: "",
    SENTRY_DSN: "",
    XDEBUG_MODE: "off",
};
const php = process.env.PLAYWRIGHT_PHP_BINARY || "php";
const seed = spawnSync(php, ["tests/e2e/seed.php"], { env, stdio: "inherit" });
if (seed.error || seed.status !== 0) {
    fs.rmSync(directory, { recursive: true });
    throw (
        seed.error ||
        new Error(
            `Blog fixture setup failed (${seed.status}). PHP needs PDO SQLite.`,
        )
    );
}

const server = spawn(
    php,
    [
        "artisan",
        "serve",
        "--host=127.0.0.1",
        `--port=${url.port || 80}`,
        "--tries=1",
        "--no-reload",
    ],
    { env, stdio: "inherit" },
);

server.on("error", (error) => {
    console.error(error);
    fs.rmSync(directory, { recursive: true });
    process.exit(1);
});
server.on("exit", (code) => {
    fs.rmSync(directory, { recursive: true });
    process.exit(code ?? 0);
});
for (const signal of ["SIGINT", "SIGTERM"]) {
    process.on(signal, () => server.kill(signal));
}
