import express from "express";
import fs from "fs";
import { execSync, spawn, ChildProcess } from "child_process";
import { createProxyMiddleware } from "http-proxy-middleware";

const app = express();
const PORT = 3000;
const PHP_PORT = 8088;

function findPhpBinary(): string | null {
  const candidates = [
    "/usr/bin/php",
    "/usr/local/bin/php",
    "/bin/php"
  ];
  for (const c of candidates) {
    if (fs.existsSync(c)) return c;
  }
  try {
    const which = execSync("which php 2>/dev/null", { encoding: "utf8" }).trim();
    if (which && fs.existsSync(which)) return which;
  } catch {}
  return null;
}

let phpProcess: ChildProcess | null = null;
let isShuttingDown = false;
let isInstallingPhp = false;

function startPhpServer() {
  if (isShuttingDown) return;
  const phpBin = findPhpBinary();

  if (!phpBin) {
    if (isInstallingPhp) return;
    isInstallingPhp = true;
    console.log("PHP binary not found, attempting background installation...");
    const installer = spawn(
      "sh",
      [
        "-c",
        'DEBIAN_FRONTEND=noninteractive apt-get update -qq && DEBIAN_FRONTEND=noninteractive apt-get install -y --no-install-recommends -o Dpkg::Options::="--force-confdef" -o Dpkg::Options::="--force-confold" php-cli php-sqlite3'
      ],
      { stdio: "inherit" }
    );
    installer.on("exit", (code) => {
      isInstallingPhp = false;
      if (!isShuttingDown) {
        if (code === 0) {
          startPhpServer();
        } else {
          setTimeout(startPhpServer, 5000);
        }
      }
    });
    return;
  }

  console.log(`Starting PHP server using: ${phpBin} on 127.0.0.1:${PHP_PORT}...`);

  const envPath = `/usr/local/sbin:/usr/local/bin:/usr/sbin:/usr/bin:/sbin:/bin:${process.env.PATH || ""}`;
  phpProcess = spawn(phpBin, ["-S", `127.0.0.1:${PHP_PORT}`, "-t", process.cwd()], {
    stdio: "inherit",
    env: { ...process.env, PATH: envPath },
  });

  phpProcess.on("error", (err) => {
    console.error("Failed to start PHP server:", err);
    if (!isShuttingDown) {
      setTimeout(startPhpServer, 3000);
    }
  });

  phpProcess.on("exit", (code, signal) => {
    if (!isShuttingDown) {
      console.warn(`PHP server exited (code: ${code}, signal: ${signal}). Restarting in 2s...`);
      setTimeout(startPhpServer, 2000);
    }
  });
}

process.on("exit", () => {
  isShuttingDown = true;
  if (phpProcess && !phpProcess.killed) phpProcess.kill();
});

process.on("SIGINT", () => {
  isShuttingDown = true;
  if (phpProcess && !phpProcess.killed) phpProcess.kill();
  process.exit();
});

process.on("SIGTERM", () => {
  isShuttingDown = true;
  if (phpProcess && !phpProcess.killed) phpProcess.kill();
  process.exit();
});

// Redirect root and convenient aliases to NiKXor application entry
app.get("/", (req, res) => {
  res.redirect("/nikxor/index.php");
});

app.get("/index.html", (req, res) => {
  res.redirect("/nikxor/index.php");
});

app.get("/login", (req, res) => {
  res.redirect("/nikxor/modules/login.php");
});

app.get(["/office3", "/office-3", "/admin", "/secret"], (req, res) => {
  res.redirect("/nikxor/admin/secret_panel_786.php");
});

app.set("trust proxy", true);

// Security: Block direct downloads of sqlite, env, sql dumps, and lock files
app.use((req, res, next) => {
  if (/\.(sqlite|sqlite3|db|lock|env|log|sql)$/i.test(req.path)) {
    return res.status(403).send("Forbidden: Direct access to database and config files is restricted.");
  }
  next();
});

// Proxy all requests directly to the PHP server without stripping URL prefix
app.use(
  createProxyMiddleware({
    target: `http://127.0.0.1:${PHP_PORT}`,
    changeOrigin: true,
    xfwd: true,
    ws: false,
    on: {
      proxyRes: (proxyRes, req) => {
        const isHttps = Boolean((req as any).secure || req.headers["x-forwarded-proto"] === "https");
        const setCookies = proxyRes.headers["set-cookie"];
        if (setCookies && isHttps) {
          const cookiesArray = Array.isArray(setCookies) ? setCookies : [setCookies];
          proxyRes.headers["set-cookie"] = cookiesArray.map((cookieStr) => {
            const parts = cookieStr.split(";").map((s) => s.trim()).filter(Boolean);
            let hasSameSite = false;
            let hasSecure = false;
            let hasPartitioned = false;
            const cleanParts: string[] = [];

            for (const p of parts) {
              if (/^SameSite=/i.test(p)) {
                if (!hasSameSite) {
                  cleanParts.push("SameSite=None");
                  hasSameSite = true;
                }
              } else if (/^Secure$/i.test(p)) {
                if (!hasSecure) {
                  cleanParts.push("Secure");
                  hasSecure = true;
                }
              } else if (/^Partitioned$/i.test(p)) {
                if (!hasPartitioned) {
                  cleanParts.push("Partitioned");
                  hasPartitioned = true;
                }
              } else {
                cleanParts.push(p);
              }
            }
            if (!hasSameSite) cleanParts.push("SameSite=None");
            if (!hasSecure) cleanParts.push("Secure");
            if (!hasPartitioned) cleanParts.push("Partitioned");
            return cleanParts.join("; ");
          });
        }
      },
      error: (err, req, res: any) => {
        console.error("PHP proxy error:", err.message);
        if (res && !res.headersSent) {
          res.writeHead(503, { "Content-Type": "text/html; charset=utf-8" });
          res.end(`
            <!DOCTYPE html>
            <html lang="en" dir="ltr">
            <head>
              <meta charset="UTF-8">
              <meta http-equiv="refresh" content="2">
              <title>Starting NiKXor Server...</title>
              <style>
                body { font-family: system-ui, sans-serif; background: #EEF1FA; color: #0E2172; display: flex; align-items: center; justify-content: center; height: 100vh; margin: 0; }
                .card { background: #FFFFFF; border: 1px solid #E2E6F3; padding: 32px; border-radius: 20px; text-align: center; max-width: 420px; box-shadow: 0 12px 32px rgba(14,33,114,0.08); }
                .spinner { width: 40px; height: 40px; border: 3px solid rgba(82, 113, 255, 0.2); border-top-color: #5271FF; border-radius: 50%; animation: spin 0.8s linear infinite; margin: 0 auto 16px; }
                @keyframes spin { to { transform: rotate(360deg); } }
              </style>
            </head>
            <body>
              <div class="card">
                <div class="spinner"></div>
                <h3 style="font-size: 18px; margin: 0 0 10px; color: #0E2172;">Preparing NiKXor System...</h3>
                <p style="font-size: 13.5px; color: #7C84A3; margin: 0; line-height: 1.6;">The server is starting up. This page will automatically refresh in 2 seconds.</p>
              </div>
            </body>
            </html>
          `);
        }
      },
    },
  })
);

app.listen(PORT, "0.0.0.0", () => {
  console.log(`NiKXor Server running on http://0.0.0.0:${PORT} (PHP target: ${PHP_PORT})`);
  startPhpServer();
});
