<!doctype html>
<html lang="en">
<body style="margin: 0; background: #F4F5F8; font-family: Arial, sans-serif; color: #111827">
<div style="max-width: 560px; margin: 0 auto; padding: 32px 20px">
    <div style="background: #FFFFFF; border-radius: 14px; padding: 28px">
        <div style="font-size: 18px; letter-spacing: 3px">SOLEDAYO <b style="color: #C88A14">X</b>@if ($license->product !== 'timer') <span style="color: #C88A14">PRO</span>@endif</div>
        @if ($renewal)
            <h1 style="font-size: 22px">Your updates are renewed</h1>
            <p>Thank you. Licence <b>{{ $license->key }}</b> now gets new versions until <b>{{ $license->updates_until?->format('j F Y') }}</b>. Nothing to do in the app.</p>
        @else
            <h1 style="font-size: 22px">Your licence key</h1>
            <p>Thank you for choosing {{ $license->productName() }}{{ $license->customer->church ? ' for ' . $license->customer->church : '' }}.</p>
            <div style="font-family: Menlo, monospace; font-size: 24px; letter-spacing: 3px; background: #F4F5F8; border-radius: 10px; padding: 16px; text-align: center">{{ $license->key }}</div>
            <p><b>To activate:</b> open {{ $license->productName() }}, press <b>Activate</b>, enter the key and press Activate. It works on {{ $license->seats }} computers; you can move it from your account on the website.</p>
            <p style="color: #6B7280; font-size: 14px">{{ $license->productName() }}{{ $license->planName() !== $license->productName() ? ' ' . $license->planName() : '' }} · updates until {{ $license->updates_until?->format('j F Y') }}</p>
        @endif
        <p><a href="{{ route('site.account') }}" style="color: #C88A14">Open your account</a></p>
    </div>
</div>
</body>
</html>
