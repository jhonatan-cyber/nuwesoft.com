<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>500 - Server Error | NUWESOFT Engineering</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@300..700&family=Outfit:wght@100..900&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Outfit', sans-serif; background: #000; color: #fff; min-height: 100vh; display: flex; align-items: center; justify-content: center; overflow: hidden; }
        .container { text-align: center; position: relative; z-index: 10; padding: 2rem; }
        .code { font-family: 'Space Grotesk', sans-serif; font-size: clamp(8rem, 20vw, 16rem); font-weight: 900; font-style: italic; line-height: 0.8; color: transparent; -webkit-text-stroke: 4px #FF2E63; }
        .title { font-size: clamp(1.5rem, 3vw, 2.5rem); font-weight: 900; text-transform: uppercase; letter-spacing: 0.2em; margin: 2rem 0; color: #fff; }
        .desc { font-size: 1rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.15em; color: rgba(255,255,255,0.6); margin-bottom: 3rem; max-width: 500px; }
        .btn { display: inline-block; padding: 1.25rem 3rem; background: #F4FF5E; color: #000; font-weight: 900; font-size: 1.1rem; text-transform: uppercase; letter-spacing: 0.2em; text-decoration: none; border: 4px solid #fff; box-shadow: 8px 8px 0px 0px rgba(255,255,255,1); transition: all 0.2s; }
        .btn:hover { transform: translate(4px, 4px); box-shadow: 4px 4px 0px 0px rgba(255,255,255,1); background: #FF2E63; color: #fff; }
        .bg-shape { position: absolute; border: 4px solid rgba(255,255,255,0.1); }
        .shape1 { width: 200px; height: 200px; top: 10%; right: 5%; transform: rotate(-15deg); border-color: rgba(255,46,99,0.2); }
        .shape2 { width: 150px; height: 150px; bottom: 15%; left: 10%; transform: rotate(20deg); border-color: rgba(244,255,94,0.2); }
    </style>
</head>
<body>
    <div class="bg-shape shape1"></div>
    <div class="bg-shape shape2"></div>
    <div class="container">
        <div class="code">500</div>
        <h1 class="title">Server Error</h1>
        <p class="desc">Something went wrong on our end. Our team has been notified.</p>
        <a href="/" class="btn">Back to Home</a>
    </div>
</body>
</html>
