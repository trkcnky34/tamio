// Panel sayfalarında yatay taşma kontrolü (390 px ve 1280 px).
// Kullanım: node tests/overflow.mjs
// Tarayıcı bulunamazsa SKIP ile 0 döner. TAMIO_BROWSER ile tarayıcı yolu verilebilir.
// Harici bağımlılık yoktur; Chromium DevTools Protocol (CDP) kullanılır.
import { spawn, spawnSync } from 'node:child_process';
import fs from 'node:fs';
import os from 'node:os';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');
const candidates = [
  process.env.TAMIO_BROWSER,
  '/Applications/Brave Browser.app/Contents/MacOS/Brave Browser',
  '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome',
  '/Applications/Chromium.app/Contents/MacOS/Chromium',
  '/usr/bin/google-chrome',
  '/usr/bin/chromium',
  '/usr/bin/chromium-browser'
].filter(Boolean);
const browserPath = candidates.find((p) => fs.existsSync(p));
if (!browserPath) {
  console.log('SKIP: Tarayıcı bulunamadı (TAMIO_BROWSER ile yol verebilirsiniz).');
  process.exit(0);
}

const port = 18000 + (process.pid % 500);
const base = 'http://127.0.0.1:' + port;
const tmp = fs.mkdtempSync(path.join(os.tmpdir(), 'tamio-overflow-'));
const env = {
  ...process.env,
  DB_PATH: tmp + '/database.sqlite',
  TAMIO_STORAGE_DIR: tmp,
  UPLOADS_DIR: tmp + '/uploads',
  APP_URL: base,
  APP_ENV: 'local',
  APP_DEBUG: '1',
  ADMIN_USERNAME: 'admin',
  ADMIN_PASSWORD: 'GucluSifre!2026',
  ADMIN_EMAIL: 'admin@example.com',
  CRON_KEY: 'overflow-test-key',
  PHP_CLI_SERVER_WORKERS: '4'
};
fs.mkdirSync(tmp + '/uploads', { recursive: true });
const seed = spawnSync('php', [root + '/database/seed.php'], { cwd: root, env, encoding: 'utf8' });
if (seed.status !== 0) {
  console.error('SKIP: Seed başarısız oldu.');
  process.exit(0);
}
const server = spawn('php', ['-S', '127.0.0.1:' + port, '-t', root + '/public', root + '/public/router.php'], { cwd: root, env, stdio: 'ignore' });
const browser = spawn(browserPath, [
  '--headless=new', '--remote-debugging-port=0', '--user-data-dir=' + tmp + '/browser',
  '--no-first-run', '--no-default-browser-check', '--disable-gpu', '--hide-scrollbars', 'about:blank'
], { stdio: 'ignore' });
const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
let ws = null;

async function cleanup(code) {
  try { ws?.close(); } catch (e) {}
  try { browser.kill(); } catch (e) {}
  try { server.kill(); } catch (e) {}
  await sleep(300);
  try { fs.rmSync(tmp, { recursive: true, force: true }); } catch (e) {}
  process.exit(code);
}

try {
  let ready = false;
  for (let i = 0; i < 60; i++) {
    try { const r = await fetch(base + '/admin/login'); if (r.status > 0) { ready = true; break; } } catch (e) {}
    await sleep(150);
  }
  if (!ready) throw new Error('PHP sunucusu başlamadı');

  const getLogin = await fetch(base + '/admin/login');
  const loginHtml = await getLogin.text();
  const token = (loginHtml.match(/name="_token" value="([^"]+)"/) || [])[1];
  let session = '';
  for (const sc of getLogin.headers.getSetCookie()) {
    const m = sc.match(/tamio_session=([^;]+)/);
    if (m) session = m[1];
  }
  const loginRes = await fetch(base + '/admin/login', {
    method: 'POST',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded', Cookie: 'tamio_session=' + session },
    body: new URLSearchParams({ username: 'admin', password: 'GucluSifre!2026', _token: token }).toString(),
    redirect: 'manual'
  });
  for (const sc of loginRes.headers.getSetCookie()) {
    const m = sc.match(/tamio_session=([^;]+)/);
    if (m) session = m[1];
  }
  if (!session || (loginRes.headers.get('location') || '').includes('/admin/login')) {
    throw new Error('Yönetici girişi başarısız');
  }
  const authCookie = 'tamio_session=' + session;

  // WXR önizleme işi oluştur (ekranın taşma kontrolü için).
  const icerikHtml = await (await fetch(base + '/admin/icerik', { headers: { Cookie: authCookie } })).text();
  const wxrToken = (icerikHtml.match(/name="_token" value="([^"]+)"/) || [])[1];
  const xml = '<?xml version="1.0"?><rss version="2.0" xmlns:wp="http://wordpress.org/export/1.2/" xmlns:content="http://purl.org/rss/1.0/modules/content/" xmlns:dc="http://purl.org/dc/elements/1.1/"><channel><title>Taşma</title><link>https://eski.example</link><item><title>Taşma WXR</title><link>https://eski.example/tasma-wxr/</link><dc:creator>admin</dc:creator><content:encoded><![CDATA[<p>Deneme</p>]]></content:encoded><wp:post_name>tasma-wxr</wp:post_name><wp:status>publish</wp:status><wp:post_type>post</wp:post_type></item></channel></rss>';
  const form = new FormData();
  form.append('_token', wxrToken);
  form.append('wxr_file', new Blob([xml], { type: 'text/xml' }), 'overflow.xml');
  const upRes = await fetch(base + '/admin/icerik/wxr/onizleme', { method: 'POST', body: form, headers: { Cookie: authCookie }, redirect: 'manual' });
  const job = ((upRes.headers.get('location') || '').match(/job=([a-f0-9]+)/) || [])[1] || '';

  // Paneldeki GET bağlantılarını topla.
  const pages = new Set([
    '/admin', '/admin/posts', '/admin/pages', '/admin/posts/new', '/admin/pages/new', '/admin/kategoriler',
    '/admin/yorumlar', '/admin/mesajlar', '/admin/medya', '/admin/reklamlar', '/admin/eklentiler',
    '/admin/eklentiler/ayarlar', '/admin/temalar', '/admin/tema-ozellestir', '/admin/menuler',
    '/admin/bilesenler', '/admin/kullanicilar', '/admin/ayarlar', '/admin/icerik', '/admin/yedekler',
    '/admin/guncelleme', '/admin/denetim', '/admin/api-tokenler', '/admin/webhooks', '/admin/hesap',
    '/admin/icerik-turleri', '/admin/seo', '/admin/saglik/icerik', '/admin/saglik/medya',
    '/admin/baglantilar', '/admin/yonlendirmeler', '/admin/bot', '/admin/bot/kaynaklar',
    '/admin/bot/yazarlar', '/admin/posts/takvim', '/admin/bulten', '/admin/ara?q=test'
  ]);
  if (job) pages.add('/admin/icerik/wxr?job=' + job);
  for (const p of ['/admin', '/admin/posts', '/admin/icerik', '/admin/temalar', '/admin/ayarlar', '/admin/kullanicilar']) {
    const html = await (await fetch(base + p, { headers: { Cookie: authCookie } })).text();
    for (const m of html.matchAll(/href="([^"]+)"/g)) {
      let href = m[1].replace(/&amp;/g, '&');
      if (href.startsWith(base)) href = href.slice(base.length);
      if (!href.startsWith('/admin') || /\/(sil|delete|cikis|logout)/.test(href) || href.includes('/edit') || href.includes('?')) continue;
      if (/\.(zip|sqlite|csv|json|log)$/.test(href)) continue;
      pages.add(href);
    }
  }

  let devPort = 0;
  for (let i = 0; i < 80; i++) {
    const f = path.join(tmp, 'browser', 'DevToolsActivePort');
    if (fs.existsSync(f)) {
      devPort = Number(fs.readFileSync(f, 'utf8').trim().split('\n')[0]);
      if (devPort) break;
    }
    await sleep(200);
  }
  if (!devPort) throw new Error('Tarayıcı hata ayıklama portu açılmadı');
  let target = null;
  for (let i = 0; i < 40; i++) {
    const list = await (await fetch('http://127.0.0.1:' + devPort + '/json/list')).json();
    target = list.find((t) => t.type === 'page');
    if (target) break;
    await sleep(150);
  }
  if (!target) throw new Error('CDP sayfa hedefi yok');
  ws = new WebSocket(target.webSocketDebuggerUrl);
  await new Promise((res, rej) => { ws.addEventListener('open', res); ws.addEventListener('error', rej); });
  let msgId = 0;
  const pending = new Map();
  const events = [];
  ws.addEventListener('message', (ev) => {
    const msg = JSON.parse(ev.data);
    if (msg.id && pending.has(msg.id)) {
      const { resolve, reject } = pending.get(msg.id);
      pending.delete(msg.id);
      msg.error ? reject(new Error(JSON.stringify(msg.error))) : resolve(msg.result);
    } else if (msg.method) {
      events.push(msg);
    }
  });
  const send = (method, params = {}) => new Promise((resolve, reject) => {
    const id = ++msgId;
    pending.set(id, { resolve, reject });
    ws.send(JSON.stringify({ id, method, params }));
  });
  await send('Page.enable');
  await send('Network.enable');
  await send('Network.setCookie', { name: 'tamio_session', value: session, url: base, path: '/' });
  const evaluate = async (expression) => {
    const r = await send('Runtime.evaluate', { expression, returnByValue: true, awaitPromise: true });
    if (r.exceptionDetails) throw new Error(JSON.stringify(r.exceptionDetails));
    return r.result.value;
  };
  const navigate = async (url) => {
    events.length = 0;
    await send('Page.navigate', { url });
    for (let i = 0; i < 100; i++) {
      if (events.some((e) => e.method === 'Page.loadEventFired')) break;
      await sleep(100);
    }
    await sleep(300);
  };
  const setViewport = (width) => send('Emulation.setDeviceMetricsOverride', { width, height: 900, deviceScaleFactor: 1, mobile: width < 600 });

  let failures = 0;
  for (const width of [390, 1280]) {
    await setViewport(width);
    for (const p of pages) {
      await navigate(base + p);
      const m = await evaluate(`(() => ({ sw: document.documentElement.scrollWidth, iw: window.innerWidth, isLogin: !!document.querySelector('form[action$="/admin/login"]') }))()`);
      if (m.isLogin) {
        console.log(`FAIL ${width}px ${p}: oturum açılmadı`);
        failures++;
        continue;
      }
      if (m.sw > width + 1 || m.iw > width + 1) {
        failures++;
        console.log(`FAIL ${width}px ${p}: taşma (scrollWidth=${m.sw}, innerWidth=${m.iw})`);
      } else {
        console.log(`PASS ${width}px ${p}`);
      }
    }
  }

  // Mobil menü tek düğmeyle açılıp kapanmalı.
  await setViewport(390);
  await navigate(base + '/admin');
  const menuState = () => evaluate(`(() => { const nav = document.querySelector('.admin-nav'); const btn = document.getElementById('mobile-nav-toggle'); return { display: nav ? getComputedStyle(nav).display : 'yok', expanded: btn ? btn.getAttribute('aria-expanded') : 'yok' }; })()`);
  const before = await menuState();
  await evaluate(`document.getElementById('mobile-nav-toggle')?.click()`);
  await sleep(150);
  const opened = await menuState();
  await evaluate(`document.getElementById('mobile-nav-toggle')?.click()`);
  await sleep(150);
  const closed = await menuState();
  if (!(before.display === 'none' && before.expanded === 'false' && opened.display === 'flex' && opened.expanded === 'true' && closed.display === 'none' && closed.expanded === 'false')) {
    failures++;
    console.log('FAIL Mobil menü tek düğmeyle açılıp kapanmıyor: ' + JSON.stringify({ before, opened, closed }));
  } else {
    console.log('PASS Mobil menü tek düğmeyle açılıp kapanır');
  }

  if (job) {
    await fetch(base + '/admin/icerik/wxr/iptal', {
      method: 'POST',
      headers: { Cookie: authCookie, 'Content-Type': 'application/x-www-form-urlencoded' },
      body: new URLSearchParams({ _token: wxrToken, job }).toString(),
      redirect: 'manual'
    });
  }
  console.log(failures === 0 ? '\nTaşma kontrolü başarılı.' : `\n${failures} taşma/menü hatası bulundu.`);
  await cleanup(failures === 0 ? 0 : 1);
} catch (err) {
  console.error('HATA:', err && err.message ? err.message : err);
  await cleanup(1);
}
