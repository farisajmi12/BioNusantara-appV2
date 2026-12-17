<?php

use App\Mail\ExpertApplicationApproved;
use App\Mail\ExpertApplicationRejected;
use App\Mail\ExpertApplicationSubmitted;
use App\Models\ExpertApplication;

/*
|--------------------------------------------------------------------------
| Unit test isi email (template) - tanpa database, tanpa kirim email nyata
|--------------------------------------------------------------------------
*/

function aplikasiPakarContoh(array $overrides = []): ExpertApplication
{
    return new ExpertApplication(array_merge([
        'full_name' => 'Dr. Rina Wijaya',
        'email' => 'rina.wijaya@univ-nusantara.ac.id',
        'institution' => 'Universitas Nusantara',
        'bio' => 'Peneliti mamalia endemik Sulawesi dengan pengalaman sepuluh tahun.',
        'credential_path' => 'credentials/sk-rina.pdf',
        'status' => 'pending',
    ], $overrides));
}

test('email konfirmasi pengajuan memuat nama pendaftar dan institusi asalnya', function () {
    $mailable = new ExpertApplicationSubmitted(aplikasiPakarContoh());
    $html = $mailable->render();

    expect($mailable->envelope()->subject)->toBe('Pengajuan Pakar Anda Telah Kami Terima')
        ->and($html)->toContain('Dr. Rina Wijaya')
        ->toContain('Universitas Nusantara');
});

test('email penolakan memuat alasan penolakan yang ditulis admin', function () {
    $mailable = new ExpertApplicationRejected(aplikasiPakarContoh([
        'status' => 'rejected',
        'rejection_reason' => 'Kredensial tidak dapat diverifikasi.',
    ]));

    expect($mailable->envelope()->subject)->toBe('Pengajuan Pakar Anda Ditolak')
        ->and($mailable->render())->toContain('Kredensial tidak dapat diverifikasi.');
});

test('email persetujuan memberi tahu bahwa fitur pakar sudah terbuka', function () {
    $mailable = new ExpertApplicationApproved(aplikasiPakarContoh(['status' => 'approved']));

    expect($mailable->envelope()->subject)->toBe('Pengajuan Pakar Anda Disetujui')
        ->and($mailable->render())->toContain('disetujui');
});
