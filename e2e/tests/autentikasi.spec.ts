import { expect, test } from '@playwright/test';
import { AKUN, login } from '../support/auth';

test.describe('Autentikasi lewat browser', () => {
    test('halaman login menampilkan formulir yang lengkap', async ({
        page,
    }) => {
        await page.goto('/login');

        await expect(
            page.getByText('Masuk ke Akun Anda').first(),
        ).toBeVisible();
        await expect(page.locator('#email')).toBeVisible();
        await expect(page.locator('#password')).toBeVisible();
        await expect(
            page.getByRole('button', { name: 'Masuk', exact: true }),
        ).toBeVisible();
    });

    test('password salah menampilkan pesan error dan tetap di halaman login', async ({
        page,
    }) => {
        await page.goto('/login');
        await page.fill('#email', AKUN.warga);
        await page.fill('#password', 'password-yang-salah');
        await page.getByRole('button', { name: 'Masuk', exact: true }).click();

        await expect(page.getByText(/credentials do not match/i)).toBeVisible();
        await expect(page).toHaveURL(/\/login/);
    });

    test('user terdaftar dapat masuk dan diarahkan ke dashboard', async ({
        page,
    }) => {
        await login(page, AKUN.warga);

        await expect(page).toHaveURL(/\/dashboard/);
        await expect(page.getByText('Dashboard').first()).toBeVisible();
    });

    test('admin masuk dan tetap diarahkan ke dashboard yang sama', async ({
        page,
    }) => {
        await login(page, AKUN.admin);

        await expect(page).toHaveURL(/\/dashboard/);
    });
});
