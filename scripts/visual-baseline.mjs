#!/usr/bin/env node
/**
 * Audit visivo locale e read-only delle superfici pubbliche Kairus.
 *
 * Avvia un proprio `php artisan serve` su porta dinamica, cattura screenshot
 * full-page in Chromium e blocca risorse di terze parti. Non usa produzione,
 * non invia form e non modifica database, contenuti o asset.
 *
 * Uso:
 *   npm run audit:visual
 *   npm run audit:visual -- --out=storage/app/visual-baselines/mia-raccolta
 */

import { chromium } from '@playwright/test';
import { spawn } from 'node:child_process';
import { existsSync } from 'node:fs';
import { mkdir, writeFile } from 'node:fs/promises';
import { createServer } from 'node:net';
import { dirname, join, relative, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';

const KNOWN_CHROMIUM_PATHS = ['/opt/pw-browsers/chromium'];
const HOST = '127.0.0.1';
const VIEWPORTS = [
    { width: 390, height: 844 },
    { width: 768, height: 1024 },
    { width: 1440, height: 900 },
];

const SURFACES = {
    home: '/',
    ricerca: '/ricerca?q=turing',
    articolo: '/articolo/browser-turing-article',
    autore: '/autore/1',
    categoria: '/categoria/intelligenza-artificiale',
    notizie: '/notizie',
};

const __dirname = dirname(fileURLToPath(import.meta.url));
const repoRoot = dirname(__dirname);

function resolveChromiumExecutable() {
    if (process.env.PLAYWRIGHT_CHROMIUM_PATH) {
        return process.env.PLAYWRIGHT_CHROMIUM_PATH;
    }

    return KNOWN_CHROMIUM_PATHS.find(path => existsSync(path));
}

function parseArgs(argv) {
    const args = { out: null };

    for (const arg of argv) {
        if (arg.startsWith('--out=')) {
            args.out = arg.slice('--out='.length);
            continue;
        }

        throw new Error(`Argomento non riconosciuto: ${arg}`);
    }

    return args;
}

async function findFreePort() {
    return new Promise((resolvePort, reject) => {
        const probe = createServer();

        probe.unref();
        probe.on('error', reject);
        probe.listen(0, HOST, () => {
            const { port } = probe.address();
            probe.close(() => resolvePort(port));
        });
    });
}


async function waitForServer(url, timeoutMs, serverProcess, startupFailure) {
    const deadline = Date.now() + timeoutMs;
    let serverExited = false;

    serverProcess.once('exit', () => {
        serverExited = true;
    });

    while (Date.now() < deadline) {
        if (serverExited) {
            throw new Error(
                startupFailure() ?? 'Il processo php artisan serve è terminato prima di rispondere.',
            );
        }

        try {
            const response = await fetch(url);

            if (response.status < 500) {
                return;
            }
        } catch {
            // Il server non è ancora pronto.
        }

        await new Promise(resolveTimeout => setTimeout(resolveTimeout, 300));
    }

    throw new Error(
        startupFailure() ?? `Il server di sviluppo non ha risposto entro ${timeoutMs}ms su ${url}`,
    );
}

async function captureSurface(browser, baseUrl, outputDir, surfaceName, path, viewport) {
    const context = await browser.newContext({ viewport });
    const page = await context.newPage();

    // Un audit visivo deve mostrare anche la tipografia e gli stili previsti.
    // Le richieste esterne restano quindi consentite; il runner non usa mai
    // produzione e non invia form.
    try {
        const url = new URL(path, baseUrl).toString();
        const response = await page.goto(url, { waitUntil: 'load' });

        if (!response || !response.ok()) {
            throw new Error(`${url} ha risposto con stato ${response?.status() ?? 'nessuna risposta'}.`);
        }

        await page.waitForTimeout(150);

        const fileName = `${surfaceName}-${viewport.width}.png`;
        const outputPath = join(outputDir, fileName);

        await page.screenshot({
            path: outputPath,
            fullPage: true,
            animations: 'disabled',
        });

        return {
            surface: surfaceName,
            path,
            url,
            viewport,
            http_status: response.status(),
            screenshot: fileName,
        };
    } finally {
        await context.close();
    }
}

async function main() {
    const args = parseArgs(process.argv.slice(2));
    const capturedAt = new Date().toISOString();
    const runId = capturedAt.replace(/[:.]/g, '-');
    const defaultOutput = join(repoRoot, 'storage', 'app', 'visual-baselines', runId);
    const outputDir = resolve(args.out ?? defaultOutput);

    if (existsSync(outputDir)) {
        throw new Error(`La directory di output esiste già: ${outputDir}`);
    }

    await mkdir(outputDir, { recursive: true });

    const port = await findFreePort();
    const baseUrl = `http://${HOST}:${port}`;
    const startupDiagnostics = [];
    let spawnError = null;
    const server = spawn(
        'php',
        ['artisan', 'serve', `--host=${HOST}`, `--port=${port}`, '--no-reload'],
        { cwd: repoRoot, stdio: 'pipe' },
    );

    server.on('error', error => {
        spawnError = error;
    });
    server.stdout?.on('data', chunk => startupDiagnostics.push(chunk.toString()));
    server.stderr?.on('data', chunk => startupDiagnostics.push(chunk.toString()));

    const startupFailure = () => {
        if (spawnError) {
            return `Impossibile avviare php artisan serve: ${spawnError.message}`;
        }

        const output = startupDiagnostics.join('').trim();

        return output ? `php artisan serve non è pronto:` + "`n" + output : null;
    };

    let browser;

    try {
        await waitForServer(baseUrl, 30_000, server, startupFailure);
        browser = await chromium.launch({
            executablePath: resolveChromiumExecutable(),
        });

        const captures = [];

        for (const [surfaceName, path] of Object.entries(SURFACES)) {
            for (const viewport of VIEWPORTS) {
                // Esecuzione sequenziale: screenshot riproducibili e leggibili.
                // eslint-disable-next-line no-await-in-loop
                const capture = await captureSurface(
                    browser,
                    baseUrl,
                    outputDir,
                    surfaceName,
                    path,
                    viewport,
                );

                captures.push(capture);
                console.log(
                    `${surfaceName.padEnd(10)} @${String(viewport.width).padEnd(4)}px  ${capture.http_status}  ${capture.screenshot}`,
                );
            }
        }

        const manifest = {
            collected_at: capturedAt,
            base_url: baseUrl,
            output_directory: relative(repoRoot, outputDir),
            third_party_requests: 'allowed',
            surfaces: captures,
        };

        await writeFile(
            join(outputDir, 'manifest.json'),
            `${JSON.stringify(manifest, null, 2)}\n`,
        );

        console.log(`\nAudit visivo scritto in ${relative(repoRoot, outputDir)}`);
    } finally {
        if (browser) {
            await browser.close();
        }

        server.kill();
    }
}

main().catch(error => {
    console.error(error);
    process.exitCode = 1;
});