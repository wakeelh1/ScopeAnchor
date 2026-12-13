<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') | ScopeAnchor</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
    {{-- Inline styles on purpose: an error page must work even when the app or the build is broken. --}}
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
            background: #f9fafb;
            color: #111827;
            font-family: 'Poppins', ui-sans-serif, system-ui, sans-serif;
            font-size: 15px;
            line-height: 1.6;
        }
        .box { width: 100%; max-width: 420px; text-align: center; }
        .brand { color: #2563eb; font-size: 20px; font-weight: 600; margin-bottom: 32px; }
        .card {
            background: #ffffff;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            padding: 36px 28px;
        }
        .code { margin: 0; font-size: 44px; font-weight: 600; color: #2563eb; line-height: 1.1; }
        h1 { margin: 8px 0 8px; font-size: 18px; font-weight: 600; }
        p { margin: 0 0 24px; color: #6b7280; font-size: 14px; }
        .btn {
            display: inline-block;
            padding: 9px 20px;
            border-radius: 6px;
            background: #2563eb;
            color: #ffffff;
            font-size: 14px;
            font-weight: 500;
            text-decoration: none;
        }
        .btn:hover { background: #1d4ed8; }
    </style>
</head>
<body>
    <div class="box">
        <div class="brand">ScopeAnchor</div>
        <div class="card">
            <p class="code">@yield('code')</p>
            <h1>@yield('heading')</h1>
            <p>@yield('message')</p>
            <a href="{{ url('/') }}" class="btn">Go to the home page</a>
        </div>
    </div>
</body>
</html>
