<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lumina</title>
    <script src="https://unpkg.com/htmx.org@2"></script>
    <style>
        * { margin:0; padding:0; box-sizing:border-box; }
        body { font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif; background:#f8f9fa; color:#333; display:flex; align-items:center; justify-content:center; height:100vh; }
        .container { text-align:center; }
        h1 { font-size:48px; font-weight:700; color:#2c3e50; margin-bottom:10px; }
        p { color:#888; font-size:18px; margin-bottom:30px; }
        .nav { display:flex; gap:15px; justify-content:center; }
        .nav a { background:#3498db; color:#fff; padding:12px 24px; border-radius:6px; text-decoration:none; font-size:16px; }
        .nav a:hover { background:#2980b9; }
    </style>
</head>
<body>
    <div class="container">
        <h1>Lumina</h1>
        <p>Ultra-light PHP microframework</p>
        <div class="nav">
            <a href="/users">Users</a>
        </div>
    </div>
</body>
</html>
