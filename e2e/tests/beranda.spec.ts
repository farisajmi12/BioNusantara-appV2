import { expect, test } from '@playwright/test';

test.describe('Halaman publik', () => {
    test('beranda menampilkan hero dan tautan masuk', async ({ page }) => {
        await page.goto('/');

        await expect(
            page.getByRole('heading', { level: 1 }).first(),
        ).toContainText('Jelajahi');
        await expect(
            page.getByRole('link', { name: 'Masuk', exact: true }).first(),
        ).toBeVisible();
    });

    test('halaman jelajah terbuka tanpa login dan menampilkan data spesies', async ({
        page,
    }) => {
        // Tanpa parameter, halaman jelajah membuka tab peta.
        await page.goto('/jelajah');
        await expect(
            page.getByRole('heading', { name: 'Jelajah Biodiversitas' }),
        ).toBeVisible();

        // Tab galeri menampilkan pencarian dan daftar spesies hasil seeder E2E.
        await page.goto('/jelajah?tab=galeri');
        await expect(
            page.getByPlaceholder('Cari nama spesies...'),
        ).toBeVisible();
        await expect(page.getByText(/Bubalus|Anoa/i).first()).toBeVisible();
    });
});
