<!DOCTYPE html>
<html lang="id">
<body style="margin:0;padding:24px;background:#f4f4f5;font-family:Arial,sans-serif;color:#18181b;">
    <div style="max-width:520px;margin:0 auto;background:#ffffff;border-radius:12px;padding:32px;">
        <h1 style="margin:0 0 16px;color:#157f53;font-size:22px;">Selamat, {{ $reward->user->name }}!</h1>

        <p>Anda meraih <strong>peringkat {{ $reward->rank }}</strong> Leaderboard BioNusantara periode
            <strong>{{ $periodLabel }}</strong> dengan <strong>{{ $reward->photos_count }}</strong>
            foto hewan yang disetujui pakar.</p>

        <p style="background:#ecfdf5;border-radius:8px;padding:16px;">
            <strong>Hadiah Anda:</strong> {{ $reward->prize }}
        </p>

        @if ($reward->message)
            <p style="white-space:pre-line;">{{ $reward->message }}</p>
        @endif

        <p style="margin-top:24px;color:#71717a;font-size:13px;">Terima kasih sudah ikut mendata keanekaragaman hayati Indonesia.<br>Tim BioNusantara</p>
    </div>
</body>
</html>
