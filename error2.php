<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Authentication Error</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <script>
    tailwind.config = { theme: { extend: { colors: { brand: { 500: '#8b1a1a', 600: '#1a1208' } }, fontFamily: { display: ['"Playfair Display"', 'sans-serif'], body: ['"IM Fell English"', 'sans-serif'] } } } };
  </script>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=UnifrakturMaguntia&family=Playfair+Display:ital,wght@0,400;0,700;1,400&family=IM+Fell+English:ital@0;1&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="css/vintage-theme.css">
</head>
<body class="vintage-body min-h-screen bg-gradient-to-br from-red-100 via-white to-orange-100 font-body text-slate-800">
  <main class="mx-auto flex min-h-screen max-w-3xl items-center justify-center px-4">
    <div class="w-full rounded-2xl border border-slate-200 bg-white p-8 text-center shadow-xl">
      <h1 class="font-display text-3xl font-semibold text-slate-900">Invalid username or password</h1>
      <p class="mt-2 text-sm text-slate-600">Please try again with valid credentials.</p>
      <a href="registration.php" class="mt-6 inline-flex rounded-xl bg-brand-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-brand-500">Try again</a>
    </div>
  </main>
</body>
</html>
