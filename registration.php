<?php
require_once __DIR__ . '/common.php';
no_cache_headers();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pet Care Portal</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        brand: {
                            50: '#effcf6',
                            100: '#d8f7e8',
                            500: '#8b1a1a',
                            600: '#1a1208',
                            700: '#0a4c48'
                        },
                        accent: {
                            500: '#4a4a1f',
                            600: '#1a1208'
                        }
                    },
                    fontFamily: {
                        display: ['"Playfair Display"', 'sans-serif'],
                        body: ['"IM Fell English"', 'sans-serif']
                    },
                    boxShadow: {
                        panel: '0 18px 40px -24px rgba(15, 118, 110, 0.45)'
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
<body class="vintage-body min-h-screen bg-gradient-to-br from-brand-100 via-white to-orange-100 font-body text-slate-800">
    <div class="absolute inset-0 -z-10 bg-[radial-gradient(circle_at_18%_18%,rgba(15,118,110,0.15),transparent_40%),radial-gradient(circle_at_88%_10%,rgba(234,88,12,0.2),transparent_30%)]"></div>

    <header class="sticky top-0 z-30 border-b border-slate-200/70 bg-white/85 backdrop-blur">
        <div class="mx-auto flex max-w-7xl items-center justify-between px-4 py-3 md:px-8">
            <a href="index.php" class="font-display text-lg font-semibold text-brand-700">
                <i class="fa fa-paw mr-2"></i>Pet Care Portal
            </a>
            <nav class="flex items-center gap-2 text-sm font-medium md:gap-4">
                <a href="index.php" class="rounded-lg px-3 py-2 text-brand-700 transition hover:bg-brand-50">Home</a>
                <a href="services.html" class="rounded-lg px-3 py-2 text-slate-700 transition hover:bg-slate-100">About</a>
                <a href="contact.html" class="rounded-lg px-3 py-2 text-slate-700 transition hover:bg-slate-100">Contact</a>
            </nav>
        </div>
    </header>

    <main class="mx-auto grid w-full max-w-7xl gap-8 px-4 py-8 md:grid-cols-12 md:px-8 md:py-12">
        <section class="md:col-span-4 lg:col-span-5">
            <div class="rounded-3xl border border-white/60 bg-white/70 p-6 shadow-panel backdrop-blur md:p-8">
                <img src="images/hitlercat.jpg" alt="Pet care" class="h-48 w-full rounded-2xl object-cover md:h-60">
                <h1 class="mt-5 font-display text-3xl font-bold text-brand-700 md:text-4xl">Care starts here</h1>
                <p class="mt-3 text-sm leading-relaxed text-slate-600 md:text-base">
                    Create pet profiles, book appointments, manage veterinarian records, and keep prescriptions organized in one place.
                </p>
                <div class="mt-5 grid grid-cols-2 gap-3 text-xs md:text-sm">
                    <div class="rounded-xl bg-brand-50 p-3">
                        <p class="font-semibold text-brand-700">Fast onboarding</p>
                        <p class="mt-1 text-slate-600">Register pet owners in minutes.</p>
                    </div>
                    <div class="rounded-xl bg-orange-50 p-3">
                        <p class="font-semibold text-accent-600">Clear workflows</p>
                        <p class="mt-1 text-slate-600">Separate dashboards for each role.</p>
                    </div>
                </div>
            </div>
        </section>

        <section class="md:col-span-8 lg:col-span-7">
            <div class="overflow-hidden rounded-3xl border border-white/60 bg-white/85 shadow-panel backdrop-blur">
                <div class="grid grid-cols-3 border-b border-slate-200 bg-slate-50">
                    <button type="button" class="tab-btn border-b-2 border-brand-600 px-4 py-3 text-sm font-semibold text-brand-700" data-tab="pet-tab">Pet</button>
                    <button type="button" class="tab-btn border-b-2 border-transparent px-4 py-3 text-sm font-semibold text-slate-500" data-tab="vet-tab">Veterinarian</button>
                    <button type="button" class="tab-btn border-b-2 border-transparent px-4 py-3 text-sm font-semibold text-slate-500" data-tab="admin-tab">Admin</button>
                </div>

                <div class="p-5 md:p-8">
                    <div id="pet-tab" class="tab-panel">
                        <h2 class="font-display text-2xl font-semibold text-slate-900">Register pet owner</h2>
                        <p class="mt-1 text-sm text-slate-600">Create an account to access appointment booking and treatment history.</p>
                        <form method="post" action="func2.php" class="mt-6 grid gap-4 md:grid-cols-2">
                            <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                            <input type="text" class="rounded-xl border border-slate-300 px-4 py-2.5 text-sm focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-100" placeholder="Pet name" name="pet_name" required>
                            <input type="text" class="rounded-xl border border-slate-300 px-4 py-2.5 text-sm focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-100" placeholder="Species" name="species" required>
                            <input type="email" class="rounded-xl border border-slate-300 px-4 py-2.5 text-sm focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-100 md:col-span-2" placeholder="Owner email" name="owner_email" required>
                            <input type="tel" minlength="10" maxlength="10" class="rounded-xl border border-slate-300 px-4 py-2.5 text-sm focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-100" placeholder="Owner contact" name="owner_contact" required>
                            <div class="rounded-xl border border-slate-300 px-4 py-2.5">
                                <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Breed</p>
                                <div class="mt-2 flex gap-4 text-sm">
                                    <label class="inline-flex items-center gap-2">
                                        <input type="radio" name="breed" value="Male" checked class="accent-brand-600">
                                        <span>Male</span>
                                    </label>
                                    <label class="inline-flex items-center gap-2">
                                        <input type="radio" name="breed" value="Female" class="accent-brand-600">
                                        <span>Female</span>
                                    </label>
                                </div>
                            </div>
                            <input type="password" id="password" class="rounded-xl border border-slate-300 px-4 py-2.5 text-sm focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-100" placeholder="Password (min 6 chars)" name="password" required>
                            <div>
                                <input type="password" id="cpassword" class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-100" placeholder="Confirm password" name="cpassword" required>
                                <p id="password-message" class="mt-1 text-xs text-slate-500"></p>
                            </div>
                            <div class="md:col-span-2 flex items-center justify-between pt-2">
                                <a href="index1.php" class="text-sm font-medium text-brand-700 hover:text-brand-600">Already have an account?</a>
                                <button type="submit" name="patsub1" class="rounded-xl bg-brand-600 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-brand-700">Register</button>
                            </div>
                        </form>
                    </div>

                    <div id="vet-tab" class="tab-panel hidden">
                        <h2 class="font-display text-2xl font-semibold text-slate-900">Veterinarian login</h2>
                        <p class="mt-1 text-sm text-slate-600">Access appointment queue and prescription tools.</p>
                        <form method="post" action="func1.php" class="mt-6 grid gap-4 md:max-w-md">
                            <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                            <input type="text" class="rounded-xl border border-slate-300 px-4 py-2.5 text-sm focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-100" placeholder="Username" name="username3" required>
                            <input type="password" class="rounded-xl border border-slate-300 px-4 py-2.5 text-sm focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-100" placeholder="Password" name="password3" required>
                            <button type="submit" class="rounded-xl bg-brand-600 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-brand-700" name="docsub1">Login</button>
                        </form>
                    </div>

                    <div id="admin-tab" class="tab-panel hidden">
                        <h2 class="font-display text-2xl font-semibold text-slate-900">Admin login</h2>
                        <p class="mt-1 text-sm text-slate-600">Manage veterinarians, appointments, and contact queries.</p>
                        <p class="mt-1 text-xs text-slate-600">Built-in admin: <span class="font-semibold">admin</span> / <span class="font-semibold">admin123</span></p>
                        <form method="post" action="func3.php" class="mt-6 grid gap-4 md:max-w-md">
                            <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                            <input type="text" class="rounded-xl border border-slate-300 px-4 py-2.5 text-sm focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-100" placeholder="Username" name="username1" required>
                            <input type="password" class="rounded-xl border border-slate-300 px-4 py-2.5 text-sm focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-100" placeholder="Password" name="password2" required>
                            <button type="submit" class="rounded-xl bg-accent-500 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-accent-600" name="adsub">Login</button>
                        </form>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <script>
        const tabButtons = document.querySelectorAll('.tab-btn');
        const tabPanels = document.querySelectorAll('.tab-panel');
        tabButtons.forEach((btn) => {
            btn.addEventListener('click', () => {
                const target = btn.dataset.tab;
                tabButtons.forEach((button) => {
                    button.classList.remove('text-brand-700', 'border-brand-600');
                    button.classList.add('text-slate-500', 'border-transparent');
                });
                btn.classList.add('text-brand-700', 'border-brand-600');
                btn.classList.remove('text-slate-500', 'border-transparent');

                tabPanels.forEach((panel) => {
                    panel.classList.toggle('hidden', panel.id !== target);
                });
            });
        });

        const passwordInput = document.getElementById('password');
        const confirmInput = document.getElementById('cpassword');
        const message = document.getElementById('password-message');

        function validatePasswords() {
            if (!confirmInput.value) {
                message.textContent = '';
                return;
            }
            if (passwordInput.value.length < 6) {
                message.textContent = 'Password must be at least 6 characters.';
                message.className = 'mt-1 text-xs text-red-600';
                return;
            }
            if (passwordInput.value === confirmInput.value) {
                message.textContent = 'Passwords match.';
                message.className = 'mt-1 text-xs text-brand-700';
            } else {
                message.textContent = 'Passwords do not match.';
                message.className = 'mt-1 text-xs text-red-600';
            }
        }

        passwordInput.addEventListener('input', validatePasswords);
        confirmInput.addEventListener('input', validatePasswords);
    </script>
</body>
</html>
