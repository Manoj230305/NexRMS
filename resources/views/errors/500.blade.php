<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Server Error — NexRent</title>
  <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
  <style>
    body { margin:0; font-family: system-ui, -apple-system, sans-serif; background:#f6f8f7; color:#111827; min-height:100vh; display:flex; align-items:center; justify-content:center; padding:24px; }
    .card { max-width:460px; width:100%; background:#fff; border:1px solid #e2e8f0; border-radius:18px; padding:36px 30px; text-align:center; box-shadow:0 12px 32px rgba(17,24,39,0.07); }
    .code { display:inline-block; font-size:0.8rem; font-weight:700; color:#92400e; background:#fef3c7; padding:5px 12px; border-radius:999px; margin-bottom:14px; }
    h1 { font-size:1.5rem; margin:0 0 10px; }
    p { color:#4b5563; font-size:0.95rem; line-height:1.6; margin:0 0 24px; }
    .btn { display:inline-block; background:#1b6b4a; color:#fff; text-decoration:none; font-weight:600; padding:11px 22px; border-radius:10px; font-size:0.92rem; }
  </style>
</head>
<body>
  <div class="card">
    <span class="code">500 · Server Error</span>
    <h1>Something Went Wrong</h1>
    <p>An unexpected error occurred on our side. Please try again in a moment.</p>
    <a href="{{ url('/') }}" class="btn">Return to Home</a>
  </div>
</body>
</html>
