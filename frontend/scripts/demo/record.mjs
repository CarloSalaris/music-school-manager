// Records the README demo: drives the running app through its main features,
// saves a few screenshots and turns the video into a GIF.
//
// Needs: the API on :8000 with freshly seeded data (`php artisan migrate:fresh
// --seed`: the seed is fixed, so every run shows the same students, and it
// creates the admin user the script signs in with), the dev
// server on :3000, and ffmpeg on PATH for the GIF. Nothing is saved: the edit
// in the modal is discarded.
//
// Run from frontend/: npm run demo

import { spawnSync } from "node:child_process";
import { mkdtempSync } from "node:fs";
import { tmpdir } from "node:os";
import { join, resolve } from "node:path";
import { chromium } from "@playwright/test";

const BASE_URL = process.env.DEMO_URL ?? "http://localhost:3000";
const ASSETS = resolve(import.meta.dirname, "../../../.github/assets");
const SIZE = {
  width: 1280,
  height: 720,
};

// Headless video has no mouse pointer: draw one, so viewers see what is clicked
const fakeCursor = () => {
  window.addEventListener("DOMContentLoaded", () => {
    const style = document.createElement("style");
    style.textContent = `
      #demo-cursor { position: fixed; z-index: 2147483647; pointer-events: none;
        width: 22px; height: 22px; margin: -11px 0 0 -11px; border-radius: 50%;
        background: rgb(239 68 68 / 0.35); border: 2px solid rgb(239 68 68);
        transition: transform 0.1s; }
      #demo-cursor.down { transform: scale(0.7); }
      #nuxt-devtools-container { display: none !important; }`;
    document.head.append(style);
    const cursor = document.createElement("div");
    cursor.id = "demo-cursor";
    document.body.append(cursor);
    window.addEventListener("mousemove", (e) => {
      cursor.style.left = `${e.clientX}px`;
      cursor.style.top = `${e.clientY}px`;
    });
    window.addEventListener("mousedown", () => cursor.classList.add("down"));
    window.addEventListener("mouseup", () => cursor.classList.remove("down"));
  });
};

const browser = await chromium.launch();
const videoDir = mkdtempSync(join(tmpdir(), "msm-demo-"));
const context = await browser.newContext({
  viewport: SIZE,
  colorScheme: "light",
  locale: "it-IT",
  recordVideo: {
    dir: videoDir,
    size: SIZE,
  },
});
const recordingStart = Date.now();
await context.addInitScript(fakeCursor);
const page = await context.newPage();

const pause = (ms) => page.waitForTimeout(ms);

// Glide to the element and click it, like a person would
async function click(locator) {
  await locator.scrollIntoViewIfNeeded();
  const box = await locator.boundingBox();
  if (!box) throw new Error(`Not visible: ${locator}`);
  await page.mouse.move(box.x + box.width / 2, box.y + box.height / 2, {
    steps: 20,
  });
  await pause(150);
  await page.mouse.down();
  await page.mouse.up();
}

// Quick wheel flick: smooth enough to follow, short because every scrolled
// frame is a whole new picture in the GIF
async function scroll(dy) {
  for (let i = 0; i < 5; i++) {
    await page.mouse.wheel(0, dy / 5);
    await pause(40);
  }
}

// Runs an action that reloads the list and waits for the new page of data
async function reloadsList(action) {
  // GET only: the CORS preflight (OPTIONS) hits the same URL first
  const response = page.waitForResponse(
    (r) =>
      r.request().method() === "GET" &&
      new URL(r.url()).pathname.endsWith("/api/students"),
  );
  await action();
  await response;
  await pause(300);
}

// README screenshots, without the fake cursor
async function shot(name) {
  const cursor = page.locator("#demo-cursor");
  await cursor.evaluate((el) => (el.style.visibility = "hidden"));
  await page.screenshot({
    path: join(ASSETS, `${name}.png`),
  });
  await cursor.evaluate((el) => (el.style.visibility = ""));
}

// --- Sign in as the seeded admin: trimmed out of the GIF, like the page load
await page.goto(BASE_URL);
await page.getByLabel("Email").fill("admin@scuola.test");
await page.getByLabel("Password").fill("password");
await page.getByRole("button", { name: "Accedi" }).click();

// --- Dashboard → list pre-filtered from a counter (deep link)
await page.getByText("Iscritti attivi").waitFor();
await page.mouse.move(SIZE.width / 2, SIZE.height / 2);
const trimStart = (Date.now() - recordingStart) / 1000;
await pause(1200);
await reloadsList(() => click(page.getByText("Iscritti attivi")));
await pause(1200);

// --- Search, debounced while typing
const search = page.getByLabel("Cerca per nome o cognome");
await click(search);
await reloadsList(() => search.pressSequentially("ros", { delay: 150 }));
await pause(1500);

// --- Reset, then an advanced filter
await reloadsList(() => click(page.getByRole("button", { name: "Reimposta" })));
await pause(600);
await click(page.getByRole("button", { name: /Filtri avanzati/ }));
await pause(500);
// Exact: "Fascia d'età" contains "età" too
await click(page.getByLabel("Età", { exact: true }));
await pause(400);
await reloadsList(() =>
  click(page.getByRole("option", { name: "Maggiorenni" })),
);
await pause(1200);
await shot("demo-list");

// --- Server-side sort
await reloadsList(() =>
  click(page.getByRole("columnheader", { name: /^Nome/ })),
);
await pause(1200);

// --- Server-side pagination: down to the paginator, page 2, back up
await scroll(3000);
await pause(800);
await reloadsList(() => click(page.getByRole("button", { name: "Page 2" })));
await pause(1000);
await scroll(-3000);
await pause(800);

// --- Edit in the modal: changed fields, validation, unsaved-changes guard
await click(page.locator("tbody tr").first());
const nome = page.getByLabel("Nome *", { exact: true });
await nome.waitFor();
await pause(1000);
// By id: the parent's section has a "Telefono" too
const telefono = page.locator("#students-telefono");
await click(telefono);
await telefono.press("Control+a");
await telefono.pressSequentially("347 555 0101", { delay: 80 });
await pause(500);
await click(nome);
await nome.press("Control+a");
await nome.press("Backspace");
await pause(800);
await click(page.getByRole("button", { name: "Conferma" }));
await page.getByText("Il campo nome è obbligatorio.").waitFor();
await pause(1200);
await shot("demo-form");
await nome.pressSequentially("Luca", { delay: 120 });
await pause(1000);
await page.keyboard.press("Escape");
await page.getByText("Chiudere senza salvare?").waitFor();
await pause(1500);
await click(page.getByRole("button", { name: "Chiudi senza salvare" }));
await pause(1000);

// --- Dark mode
await click(page.getByRole("button", { name: "Attiva tema scuro" }));
await pause(1800);
await shot("demo-dark");

const video = await page.video().path();
await context.close();
await browser.close();

// --- GIF: trimmed to the first scene, 10 fps, palette built from the video
const gif = join(ASSETS, "demo.gif");
const ffmpeg = spawnSync(
  "ffmpeg",
  [
    "-y",
    "-loglevel",
    "error",
    "-ss",
    trimStart.toFixed(2),
    "-i",
    video,
    "-vf",
    "fps=10,scale=960:-1:flags=lanczos,split[a][b];[a]palettegen=stats_mode=diff[p];[b][p]paletteuse=dither=bayer:bayer_scale=5:diff_mode=rectangle",
    gif,
  ],
  { stdio: "inherit" },
);
if (ffmpeg.error || ffmpeg.status !== 0) {
  console.error(`GIF not created (is ffmpeg on PATH?). Video: ${video}`);
  process.exit(1);
}
console.log(`Saved ${gif} and the screenshots in ${ASSETS}`);
