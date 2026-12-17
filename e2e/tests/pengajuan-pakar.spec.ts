import { expect, test } from '@playwright/test';

/** PNG 1x1 yang sah, dipakai sebagai berkas kredensial pada pengujian. */
const PNG = Buffer.from(
    'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8DwHwAFAAH/q842iQAAAABJRU5ErkJggg==',
    'base64',
);

test.describe('Pengajuan menjadi pakar', () => {
    test('tamu dapat membuka form pengajuan pakar', async ({ page }) => {
        await page.goto('/ajukan-pakar');

        await expect(
            page.getByText('Ajukan Diri Sebagai Pakar').first(),
        ).toBeVisible();
        await expect(page.locator('#full_name')).toBeVisible();
        await expect(page.locator('#institution')).toBeVisible();
        await expect(page.locator('#credential')).toBeAttached();
    });

    test('bio yang terlalu pendek ditolak validasi', async ({ page }) => {
        await page.goto('/ajukan-pakar');

        await page.fill('#full_name', 'Dr. Rina Wijaya');
        await page.fill('#email', 'rina.wijaya@bionusantara.test');
        await page.fill('#password', 'RahasiaKuat123!');
        await page.fill('#password_confirmation', 'RahasiaKuat123!');
        await page.fill('#institution', 'Universitas Nusantara');
        await page.fill('#bio', 'Peneliti.');
        await page.setInputFiles('#credential', {
            name: 'kredensial.png',
            mimeType: 'image/png',
            buffer: PNG,
        });

        await page.getByRole('button', { name: 'Kirim Pengajuan' }).click();

        await expect(
            page.getByText(/bio field must be at least 20 characters/i),
        ).toBeVisible();
        await expect(page).toHaveURL(/\/ajukan-pakar/);
    });
});
