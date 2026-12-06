<!doctype html>
<html lang="en" data-layout="vertical" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <title>Set up | SOLEDAYO Xpro</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="shortcut icon" href="{{ asset('theme/layouts/assets/images/favicon.ico') }}">
    <script src="{{ asset('theme/layouts/assets/js/layout.js') }}"></script>
    <script src="{{ asset('js/portal-theme.js') }}"></script>
    <link href="{{ asset('theme/layouts/assets/css/bootstrap.min.css') }}" rel="stylesheet">
    <link href="{{ asset('theme/layouts/assets/css/icons.min.css') }}" rel="stylesheet">
    <link href="{{ asset('theme/layouts/assets/css/app.min.css') }}" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="{{ asset('css/cb-ui.css') }}" rel="stylesheet">
    <link href="{{ asset('css/portal-theme.css') }}" rel="stylesheet">
    <style>
        body { font-family: var(--cb-font); background: var(--cb-page); }
        .setup-wrap { min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 32px 16px; }
        .setup-card { max-width: 560px; width: 100%; }
        .setup-steps { display: flex; gap: 10px; margin: 0 0 18px; padding: 0; list-style: none; font-size: 12.5px; color: var(--cb-muted); }
        .setup-steps li { display: flex; align-items: center; gap: 6px; }
        .setup-steps b { width: 22px; height: 22px; border-radius: 50%; background: var(--cb-teal); color: #fff; display: inline-flex; align-items: center; justify-content: center; font-size: 11px; }
    </style>
</head>
<body class="cb-ui">
<div class="setup-wrap">
    <div class="setup-card">
        <x-cb.hero title="Welcome to SOLEDAYO Xpro" icon="ri-church-line"
                   subtitle="This is the church server. Create the super admin account: the person who adds everyone else and gives them roles." />

        <x-cb.card title="Create the super admin" icon="ri-shield-star-line">
            <ul class="setup-steps">
                <li><b>1</b> Super admin</li>
                <li><b>2</b> Add people</li>
                <li><b>3</b> Give roles</li>
                <li><b>4</b> Sign in from Xpro</li>
            </ul>

            @include('layouts.inc.flash')

            <form method="POST" action="{{ route('install') }}">
                @csrf
                <div class="mb-3">
                    <label class="form-label">Church name</label>
                    <input name="church" class="form-control" value="{{ old('church', 'THE EXPRESSION CHURCH') }}" maxlength="120">
                </div>
                <div class="mb-3">
                    <label class="form-label">Your name <span class="text-danger">*</span></label>
                    <input name="name" class="form-control" value="{{ old('name') }}" required maxlength="120" autofocus>
                </div>
                <div class="mb-3">
                    <label class="form-label">Email <span class="text-danger">*</span></label>
                    <input name="email" type="email" class="form-control" value="{{ old('email') }}" required maxlength="190">
                </div>
                <div class="row g-3 mb-4">
                    <div class="col-sm-6">
                        <label class="form-label">Password <span class="text-danger">*</span></label>
                        <input name="password" type="password" class="form-control" required minlength="8" autocomplete="new-password">
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label">Password again <span class="text-danger">*</span></label>
                        <input name="password_confirmation" type="password" class="form-control" required minlength="8" autocomplete="new-password">
                    </div>
                </div>
                <p class="text-muted small">Six ready-made roles are added too (Lead Operator, Lyrics Operator, Pastor, Music Director, Choir Member, Usher). You can rename, change or delete them.</p>
                <button class="btn btn-primary w-100"><i class="ri-check-line me-1"></i>Create the super admin</button>
            </form>
        </x-cb.card>

        <p class="text-center text-muted small mt-3">SOLEDAYO Xpro · in loving memory of Pastor Soledayo Ilemobayo · Qudroid Systems</p>
    </div>
</div>
<script src="{{ asset('theme/layouts/assets/libs/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
</body>
</html>
