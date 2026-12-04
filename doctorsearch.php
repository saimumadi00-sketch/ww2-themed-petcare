<?php
require_once __DIR__ . '/common.php';
require_admin_login();
$con = db();

if (!isset($_POST['veterinarian_search_submit'])) {
  redirect('admin-panel1.php#list-doc');
}

require_csrf();

$email = (string) post('veterinarian_contact', '');
if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
  echo "<script>alert('Please enter a valid email address.');window.location.href='admin-panel1.php#list-doc';</script>";
  exit;
}

$stmt = mysqli_prepare($con, "SELECT username, email, spec, vet_fees FROM doctb WHERE email = ? LIMIT 1");
if (!$stmt) {
  http_response_code(500);
  exit('Something went wrong. Please try again.');
}

mysqli_stmt_bind_param($stmt, "s", $email);
if (!mysqli_stmt_execute($stmt)) {
  http_response_code(500);
  exit('Something went wrong. Please try again.');
}

$result = mysqli_stmt_get_result($stmt);
if (!$result) {
  http_response_code(500);
  exit('Something went wrong. Please try again.');
}

$row = mysqli_fetch_assoc($result);
mysqli_free_result($result);
mysqli_stmt_close($stmt);

if (!$row) {
  echo "<script>alert('No entries found.');window.location.href='admin-panel1.php#list-doc';</script>";
  exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Veterinarian Details</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <script>
    tailwind.config = { theme: { extend: { colors: { brand: { 500: '#8b1a1a', 600: '#1a1208' } }, fontFamily: { display: ['"Playfair Display"', 'sans-serif'], body: ['"IM Fell English"', 'sans-serif'] } } } };
  </script>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=UnifrakturMaguntia&family=Playfair+Display:ital,wght@0,400;0,700;1,400&family=IM+Fell+English:ital@0;1&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="css/vintage-theme.css">
</head>
<body class="vintage-body min-h-screen bg-gradient-to-br from-cyan-100 via-white to-emerald-100 font-body text-slate-800">
  <main class="mx-auto max-w-4xl px-4 py-10 md:px-8">
    <div class="vintage-card vintage-animate-in vintage-delay-1 rounded-2xl border border-slate-200 bg-white p-6 shadow-xl">
      <h1 class="vintage-title font-display text-2xl font-semibold text-slate-900">Veterinarian details</h1>
      <div class="mt-5 overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
          <thead class="bg-slate-50">
            <tr>
              <th class="px-3 py-2 text-left font-semibold text-slate-700">Username</th>
              <th class="px-3 py-2 text-left font-semibold text-slate-700">Specialization</th>
              <th class="px-3 py-2 text-left font-semibold text-slate-700">Email</th>
              <th class="px-3 py-2 text-left font-semibold text-slate-700">Consultancy Fees</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100">
            <tr class="vintage-row">
              <td class="px-3 py-2"><?php echo e($row['username']); ?></td>
              <td class="px-3 py-2"><?php echo e($row['spec']); ?></td>
              <td class="px-3 py-2"><?php echo e($row['email']); ?></td>
              <td class="px-3 py-2"><?php echo e((string) $row['vet_fees']); ?></td>
            </tr>
          </tbody>
        </table>
      </div>
      <a href="admin-panel1.php#list-doc" class="vintage-button vintage-animate-in vintage-delay-2 mt-6 inline-flex rounded-xl bg-brand-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-brand-500">Back to dashboard</a>
    </div>
  </main>
</body>
</html>
