import http, { type IncomingMessage, type ServerResponse } from 'node:http';
import path from 'node:path';
import { runCLI, type RunCLIServer } from '@wp-playground/cli';
import { createWordPressBlueprint } from './scripts/wp-setup.ts';

const PUBLIC_PORT = Number(process.env.PORT || 3000);
const PUBLIC_HOST = '0.0.0.0';
const WP_INTERNAL_PORT = 9400;
const WP_INTERNAL_ORIGIN = `http://127.0.0.1:${WP_INTERNAL_PORT}`;

let wpServer: RunCLIServer | null = null;
let wpReady = false;
let wpBootError: string | null = null;

function getPublicOrigin(req: IncomingMessage): string {
  const rawHost =
    (req.headers['x-forwarded-host'] as string | undefined) ||
    req.headers.host ||
    `localhost:${PUBLIC_PORT}`;
  const host = rawHost.split(',')[0].trim();

  const rawProto = req.headers['x-forwarded-proto'] as string | undefined;
  let proto = rawProto ? rawProto.split(',')[0].trim().toLowerCase() : 'http';
  if (!rawProto && (host.endsWith('.run.app') || host.endsWith('.googleusercontent.com'))) {
    proto = 'https';
  }

  return `${proto}://${host}`;
}

function escapeJsonSlashes(url: string): string {
  return url.replace(/\//g, '\\/');
}

function rewriteBodyUrls(text: string, publicOrigin: string): string {
  const internalVariants = [
    `https://127.0.0.1:${WP_INTERNAL_PORT}`,
    `http://127.0.0.1:${WP_INTERNAL_PORT}`,
    `https://localhost:${WP_INTERNAL_PORT}`,
    `http://localhost:${WP_INTERNAL_PORT}`,
  ];
  let out = text;
  const escapedPublic = escapeJsonSlashes(publicOrigin);
  const encodedPublic = encodeURIComponent(publicOrigin);
  for (const internal of internalVariants) {
    if (out.includes(internal)) {
      out = out.split(internal).join(publicOrigin);
    }
    const escapedInternal = escapeJsonSlashes(internal);
    if (out.includes(escapedInternal)) {
      out = out.split(escapedInternal).join(escapedPublic);
    }
    const encodedInternal = encodeURIComponent(internal);
    if (out.includes(encodedInternal)) {
      out = out.split(encodedInternal).join(encodedPublic);
    }
  }
  return out;
}

function isTextContentType(contentType: string): boolean {
  const lower = contentType.toLowerCase();
  return (
    lower.includes('text/') ||
    lower.includes('application/json') ||
    lower.includes('application/javascript') ||
    lower.includes('application/x-javascript') ||
    lower.includes('application/xml') ||
    lower.includes('image/svg+xml')
  );
}

function renderBootPage(errorMsg: string | null): string {
  const statusTitle = errorMsg
    ? 'WordPress failed to start'
    : 'Starting local WordPress environment…';
  const statusDetail = errorMsg
    ? errorMsg
    : 'Booting PHP 8.3 (WebAssembly), SQLite database, and activating the Mimrot Wallpapers theme.';

  return `<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Mimrot Wallpapers — Local WordPress</title>
  ${errorMsg ? '' : '<meta http-equiv="refresh" content="2" />'}
  <style>
    :root { --bg:#0d0c10; --s:#17151c; --t:#f3f0f7; --m:#9a94a8; --a:#ff6a1a; --l:#ffffff1a; }
    * { box-sizing:border-box; margin:0; }
    body {
      min-height:100vh; display:grid; place-items:center; padding:24px;
      background:var(--bg); color:var(--t);
      font:15px/1.6 ui-monospace, SFMono-Regular, Menlo, monospace;
    }
    .card {
      max-width:520px; width:100%; padding:32px; border-radius:20px;
      background:var(--s); border:1px solid var(--l);
    }
    h1 { font:800 24px/1.2 system-ui, sans-serif; margin-bottom:12px; }
    h1 i { color:var(--a); font-style:normal; margin-right:6px; }
    p { color:var(--m); word-break:break-word; }
    .bar {
      margin-top:22px; height:4px; border-radius:99px; background:#ffffff14; overflow:hidden;
    }
    .bar::after {
      content:""; display:block; width:40%; height:100%; background:var(--a);
      animation:slide 1.2s ease-in-out infinite alternate;
    }
    @keyframes slide { from { transform:translateX(-10%); } to { transform:translateX(170%); } }
  </style>
</head>
<body>
  <div class="card">
    <h1><i>&#9889;</i>${statusTitle}</h1>
    <p>${statusDetail}</p>
    ${errorMsg ? '' : '<div class="bar"></div>'}
  </div>
  ${
    errorMsg
      ? ''
      : `<script>
    setInterval(async () => {
      try {
        const res = await fetch('/__wp_status');
        const data = await res.json();
        if (data.ready) window.location.reload();
      } catch {}
    }, 1200);
  </script>`
  }
</body>
</html>`;
}

function proxyToWordPress(req: IncomingMessage, res: ServerResponse): void {
  const publicOrigin = getPublicOrigin(req);
  const publicUrl = new URL(publicOrigin);
  const isHttps = publicUrl.protocol === 'https:';

  const forwardHeaders: Record<string, string | string[] | undefined> = {
    ...req.headers,
    host: `127.0.0.1:${WP_INTERNAL_PORT}`,
    'accept-encoding': 'identity',
  };
  delete forwardHeaders['x-forwarded-proto'];
  delete forwardHeaders['x-forwarded-host'];

  if (typeof forwardHeaders.origin === 'string') {
    forwardHeaders.origin = forwardHeaders.origin.replace(publicOrigin, WP_INTERNAL_ORIGIN);
  }
  if (typeof forwardHeaders.referer === 'string') {
    forwardHeaders.referer = forwardHeaders.referer.replace(publicOrigin, WP_INTERNAL_ORIGIN);
  }

  const upstreamReq = http.request(
    {
      hostname: '127.0.0.1',
      port: WP_INTERNAL_PORT,
      path: req.url || '/',
      method: req.method,
      headers: forwardHeaders,
    },
    (upstreamRes) => {
      const statusCode = upstreamRes.statusCode || 200;
      const contentType = String(upstreamRes.headers['content-type'] || '');
      const outHeaders: Record<string, string | string[]> = {};

      for (const [key, value] of Object.entries(upstreamRes.headers)) {
        if (value === undefined) continue;
        const lower = key.toLowerCase();
        if (
          lower === 'content-length' ||
          lower === 'transfer-encoding' ||
          lower === 'x-frame-options' ||
          lower === 'content-security-policy'
        ) {
          continue;
        }
        if ((lower === 'location' || lower === 'link') && typeof value === 'string') {
          outHeaders[key] = rewriteBodyUrls(value, publicOrigin);
          continue;
        }
        if (lower === 'set-cookie') {
          const cookies = Array.isArray(value) ? value : [value];
          outHeaders[key] = cookies.map((cookie) => {
            let updated = cookie.replace(/;\s*domain=[^;]+/gi, '');
            if (isHttps) {
              if (!/;\s*samesite=/i.test(updated)) {
                updated += '; SameSite=None';
              } else {
                updated = updated.replace(/;\s*samesite=[^;]+/gi, '; SameSite=None');
              }
              if (!/;\s*secure\b/i.test(updated)) {
                updated += '; Secure';
              }
            }
            return updated;
          });
          continue;
        }
        outHeaders[key] = value;
      }

      if (isTextContentType(contentType)) {
        const chunks: Buffer[] = [];
        upstreamRes.on('data', (chunk: Buffer) => chunks.push(chunk));
        upstreamRes.on('end', () => {
          const rawBody = Buffer.concat(chunks).toString('utf8');
          const rewritten = rewriteBodyUrls(rawBody, publicOrigin);
          const bodyBuf = Buffer.from(rewritten, 'utf8');
          outHeaders['content-length'] = String(bodyBuf.byteLength);
          res.writeHead(statusCode, outHeaders);
          res.end(bodyBuf);
        });
      } else {
        if (upstreamRes.headers['content-length']) {
          outHeaders['content-length'] = upstreamRes.headers['content-length'];
        }
        res.writeHead(statusCode, outHeaders);
        upstreamRes.pipe(res);
      }
    }
  );

  upstreamReq.on('error', (err) => {
    console.error('[Mimrot WP Proxy] Upstream error:', err.message);
    if (!res.headersSent) {
      res.writeHead(502, { 'content-type': 'text/plain; charset=utf-8' });
      res.end('WordPress upstream unavailable: ' + err.message);
    }
  });

  req.pipe(upstreamReq);
}

const proxyServer = http.createServer((req, res) => {
  if (req.url === '/__wp_status') {
    res.writeHead(200, { 'content-type': 'application/json; charset=utf-8' });
    res.end(JSON.stringify({ ready: wpReady, error: wpBootError }));
    return;
  }

  if (!wpReady) {
    res.writeHead(wpBootError ? 500 : 200, {
      'content-type': 'text/html; charset=utf-8',
      'cache-control': 'no-store',
    });
    res.end(renderBootPage(wpBootError));
    return;
  }

  proxyToWordPress(req, res);
});

proxyServer.listen(PUBLIC_PORT, PUBLIC_HOST, () => {
  console.log(`[Mimrot WP] Dev server listening on http://${PUBLIC_HOST}:${PUBLIC_PORT}`);
  console.log('[Mimrot WP] Booting local WordPress Playground environment...');
});

async function bootWordPress(): Promise<void> {
  const themeRoot = path.resolve(process.cwd());
  const maxAttempts = 3;

  for (let attempt = 1; attempt <= maxAttempts; attempt++) {
    try {
      wpServer = await runCLI({
        command: 'server',
        port: WP_INTERNAL_PORT,
        'site-url': WP_INTERNAL_ORIGIN,
        php: '8.3',
        wp: 'latest',
        login: false,
        quiet: false,
        mount: [
          {
            hostPath: themeRoot,
            vfsPath: '/wordpress/wp-content/themes/mimrot-wallpapers',
          },
        ],
        blueprint: createWordPressBlueprint(),
      });
      // Warm up the first PHP request before signaling ready to browsers.
      await fetch(`${WP_INTERNAL_ORIGIN}/`).catch(() => {});
      wpBootError = null;
      wpReady = true;
      console.log(`[Mimrot WP] Local WordPress ready (internal: ${wpServer.serverUrl})`);
      console.log('[Mimrot WP] Admin login: admin / password (/wp-admin)');
      return;
    } catch (err) {
      const msg = err instanceof Error ? err.message : String(err);
      console.error(`[Mimrot WP] Boot attempt ${attempt}/${maxAttempts} failed:`, err);
      if (attempt === maxAttempts) {
        wpBootError = msg;
      } else {
        await new Promise((r) => setTimeout(r, 1500));
      }
    }
  }
}

void bootWordPress();

async function shutdown(): Promise<void> {
  proxyServer.close();
  if (wpServer) {
    await wpServer[Symbol.asyncDispose]().catch(() => {});
  }
  process.exit(0);
}

process.on('SIGINT', () => {
  void shutdown();
});
process.on('SIGTERM', () => {
  void shutdown();
});
