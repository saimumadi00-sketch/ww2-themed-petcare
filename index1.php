<?php
require_once __DIR__ . '/common.php';
no_cache_headers();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Pet Login</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <script>
    tailwind.config = {
      theme: {
        extend: {
          colors: {
            brand: {
              500: '#8b1a1a',
              600: '#1a1208'
            },
            accent: {
              500: '#4a4a1f'
            }
          },
          fontFamily: {
            display: ['"Playfair Display"', 'sans-serif'],
            body: ['"IM Fell English"', 'sans-serif']
          }
        }
      }
    };
  </script>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=UnifrakturMaguntia&family=Playfair+Display:ital,wght@0,400;0,700;1,400&family=IM+Fell+English:ital@0;1&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="css/vintage-theme.css">
  <link rel="shortcut icon" type="image/x-icon" href="images/favicon.jpg" />
  <link rel="stylesheet" href="vendor/fontawesome/css/font-awesome.min.css">
</head>
<body class="vintage-body min-h-screen bg-gradient-to-br from-teal-100 via-white to-orange-100 font-body">
  <header class="sticky top-0 z-30 border-b border-slate-200/70 bg-white/85 backdrop-blur">
    <div class="mx-auto flex max-w-6xl items-center justify-between px-4 py-3 md:px-8">
      <a href="index.php" class="font-display text-lg font-semibold text-brand-600">
        <i class="fa fa-paw mr-2"></i>Pet Care Portal
      </a>
      <nav class="flex gap-2 text-sm md:gap-4">
        <a href="index.php" class="rounded-lg px-3 py-2 text-brand-600 hover:bg-teal-50">Home</a>
        <a href="services.html" class="rounded-lg px-3 py-2 text-slate-700 hover:bg-slate-100">About</a>
        <a href="contact.html" class="rounded-lg px-3 py-2 text-slate-700 hover:bg-slate-100">Contact</a>
      </nav>
    </div>
  </header>

  <main class="mx-auto grid max-w-6xl items-center gap-8 px-4 py-10 md:grid-cols-2 md:px-8">
    <section class="rounded-3xl border border-white/60 bg-white/70 p-6 shadow-xl backdrop-blur md:p-8">
      <h1 class="font-display text-3xl font-bold text-slate-900">Welcome back</h1>
      <p class="mt-2 text-sm text-slate-600">Sign in to manage your pet appointments, bills, and prescriptions.</p>
      <ul class="mt-6 space-y-3 text-sm text-slate-700">
        <li class="flex items-center gap-2"><span class="h-2.5 w-2.5 rounded-full bg-brand-500"></span>Book slots with available veterinarians</li>
        <li class="flex items-center gap-2"><span class="h-2.5 w-2.5 rounded-full bg-accent-500"></span>Track prescription history in one dashboard</li>
        <li class="flex items-center gap-2"><span class="h-2.5 w-2.5 rounded-full bg-brand-500"></span>Generate bills directly from your records</li>
      </ul>
    </section>

    <section class="rounded-3xl border border-slate-200 bg-white p-6 shadow-xl md:p-8">
      <h2 class="font-display text-2xl font-semibold text-slate-900">Pet owner login</h2>
      <form class="mt-6 space-y-4" method="POST" action="func.php">
        <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
        <div>
          <label class="mb-1 block text-sm font-medium text-slate-700">Email</label>
          <input type="email" name="owner_email" class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-teal-100" placeholder="Enter your email" required>
        </div>
        <div>
          <label class="mb-1 block text-sm font-medium text-slate-700">Password</label>
          <input type="password" name="password2" class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-teal-100" placeholder="Enter your password" required>
        </div>
        <div class="flex items-center justify-between pt-2">
          <a href="registration.php" class="text-sm font-medium text-brand-600 hover:text-brand-500">Create new account</a>
          <button type="submit" id="inputbtn" name="patsub" class="rounded-xl bg-brand-600 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-brand-500">
            Login
          </button>
        </div>
      </form>
    </section>
  </main>
</body>
</html>
