<!doctype html>
<html lang="en">
<body style="margin: 0; background: #F4F4F4; font-family: Arial, sans-serif; color: #111111">
<div style="max-width: 560px; margin: 0 auto; padding: 32px 20px">
    <div style="background: #FFFFFF; border-radius: 14px; padding: 28px">
        <div style="font-size: 18px; letter-spacing: 1px">Sole<b>Xpro</b></div>
        <h1 style="font-size: 22px">{{ $heading }}</h1>
        <p style="line-height: 1.6">{{ $body }}</p>
        <p><a href="{{ $url }}" style="display: inline-block; background: #111111; color: #FFFFFF; padding: 12px 20px; border-radius: 10px; text-decoration: none">{{ $button }}</a></p>
    </div>
    <p style="font-size: 12px; color: #737373; text-align: center">Developed by {{ config('xpro.brand.developer') }} · Owned by {{ config('xpro.brand.owner') }}</p>
</div>
</body>
</html>
