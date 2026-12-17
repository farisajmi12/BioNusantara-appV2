import { expect, test } from '@playwright/test';
import { AKUN, login } from '../support/auth';

test.describe('Form observasi', () => {
    test('user dapat membuka form pengiriman observasi', async ({ page }) => {
        await login(page, AKUN.warga);
        await page.goto('/user/observasi/buat');

        await expect(page).toHaveURL(/\/user\/observasi\/buat/);
        await expect(
            page.getByRole('heading', { name: 'Form Observasi' }),
        ).toBeVisible();
        await expect(
            page.getByRole('button', { name: /Kirim ke Pakar Sekarang/ }),
        ).toBeVisible();
        await expect(
            page.getByRole('button', { name: /Simpan Draft/ }),
        ).toBeVisible();
    });

    test('mengirim tanpa lokasi dan foto dicegah dengan pesan kesalahan', async ({
        page,
    }) => {
        await login(page, AKUN.warga);
        await page.goto('/user/observasi/buat');

        await page
            .getByRole('button', { name: /Kirim ke Pakar Sekarang/ })
            .click();

        // Pesan muncul di dua tempat (toast dan live region), jadi pakai .first().
        await expect(
            page
                .getByText('Tentukan lokasi pada peta terlebih dahulu!')
                .first(),
        ).toBeVisible();
        await expect(page).toHaveURL(/\/user\/observasi\/buat/);
    });

    test('tamu tidak dapat membuka form observasi', async ({ page }) => {
        await page.goto('/user/observasi/buat');

        await expect(page).toHaveURL(/\/login/);
    });
});
