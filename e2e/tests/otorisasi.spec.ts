import { expect, test } from '@playwright/test';
import { AKUN, login } from '../support/auth';

test.describe('Otorisasi berbasis peran lewat browser', () => {
    test('tamu yang membuka area admin dialihkan ke halaman login', async ({
        page,
    }) => {
        await page.goto('/admin/users');

        await expect(page).toHaveURL(/\/login/);
        await expect(page.locator('#email')).toBeVisible();
    });

    test('user biasa ditolak dari area admin', async ({ page }) => {
        await login(page, AKUN.warga);
        await page.goto('/admin/users');

        await expect(page).toHaveURL(/\/dashboard/);
    });

    test('pakar juga ditolak dari area admin', async ({ page }) => {
        await login(page, AKUN.pakar);
        await page.goto('/admin/users');

        await expect(page).toHaveURL(/\/dashboard/);
    });

    test('admin dapat membuka halaman manajemen pengguna', async ({ page }) => {
        await login(page, AKUN.admin);
        await page.goto('/admin/users');

        await expect(page).toHaveURL(/\/admin\/users/);
        await expect(page.getByText('Manajemen Pengguna')).toBeVisible();
    });

    test('user biasa tidak dapat membuka area verifikasi pakar', async ({
        page,
    }) => {
        await login(page, AKUN.warga);
        await page.goto('/expert/verifikasi');

        await expect(page).toHaveURL(/\/dashboard/);
    });

    test('pakar dapat membuka area verifikasi pakar', async ({ page }) => {
        await login(page, AKUN.pakar);
        await page.goto('/expert/verifikasi');

        await expect(page).toHaveURL(/\/expert\/verifikasi/);
    });
});
