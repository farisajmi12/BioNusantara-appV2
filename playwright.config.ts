import { defineConfig, devices } from '@playwright/test';

// Berkas konfigurasi ini dijalankan sebagai ES module, jadi __dirname tidak
// tersedia dan path basis data E2E dihitung dari import.meta.dirname.
const e2eDatabase = `${import.meta.dirname}/database/e2e.sqlite`;

/**
 * Konfigurasi pengujian browser (end-to-end) dengan Playwright.
 *
 * Menjalankan aplikasi Laravel pada database SQLite khusus E2E
 * (`.env.e2e` -> `database/e2e.sqlite`) lalu menguji halaman lewat
 * browser Chromium sungguhan.
 *
 * Catatan: `php artisan serve` menjalankan proses anak `php -S` yang tidak
 * menerima opsi `--env`, jadi lingkungan E2E dioper lewat variabel APP_ENV,
 * dan path basis data dikirim absolut agar tidak bergantung direktori kerja.
 */
export default defineConfig({
    testDir: './e2e/tests',
    fullyParallel: false,
    forbidOnly: !!process.env.CI,
    retries: process.env.CI ? 1 : 0,
    workers: 1,
    timeout: 30_000,
    expect: { timeout: 7_000 },
    reporter: [
        ['list'],
        ['html', { outputFolder: 'e2e/report', open: 'never' }],
    ],
    use: {
        baseURL: 'http://127.0.0.1:8000',
        screenshot: 'only-on-failure',
        trace: 'retain-on-failure',
    },
    projects: [{ name: 'chromium', use: { ...devices['Desktop Chrome'] } }],
    webServer: {
        command: 'php artisan serve --host=127.0.0.1 --port=8000',
        url: 'http://127.0.0.1:8000/up',
        env: {
            APP_ENV: 'e2e',
            DB_DATABASE: e2eDatabase,
        },
        reuseExistingServer: !process.env.CI,
        timeout: 120_000,
    },
});
