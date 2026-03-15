<?php
require_once __DIR__ . '/common.php';
require_admin_login();
$con = db();

if (!isset($_POST['pet_search_submit'])) {
  redirect('admin-panel1.php#list-pat');
}

$ownerContact = (string) post('pet_contact', '');
$stmt = mysqli_prepare($con, "SELECT pet_name, species, owner_email, owner_contact FROM petreg WHERE owner_contact = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, "s", $ownerContact);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$row = mysqli_fetch_assoc($result);

if (!$row) {
  echo "<script>alert('No entries found. Please enter valid details.');window.location.href='admin-panel1.php#list-pat';</script>";
  exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Pet Details</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <script>
    tailwind.config = { theme: { extend: { colors: { brand: { 500: '#8b1a1a', 600: '#1a1208' } }, fontFamily: { display: ['"Playfair Display"', 'sans-serif'], body: ['"IM Fell English"', 'sans-serif'] } } } };
  </script>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=UnifrakturMaguntia&family=Playfair+Display:ital,wght@0,400;0,700;1,400&family=IM+Fell+English:ital@0;1&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="css/vintage-theme.css">
</head>
<body class="vintage-body min-h-screen bg-gradient-to-br from-cyan-100 via-white to-orange-100 font-body text-slate-800">
  <main class="mx-auto max-w-4xl px-4 py-10 md:px-8">
    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xl">
      <h1 class="font-display text-2xl font-semibold text-slate-900">Pet details</h1>
      <div class="mt-5 overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
          <thead class="bg-slate-50">
            <tr>
              <th class="px-3 py-2 text-left font-semibold text-slate-700">Pet Name</th>
              <th class="px-3 py-2 text-left font-semibold text-slate-700">Species</th>
              <th class="px-3 py-2 text-left font-semibold text-slate-700">Owner Email</th>
              <th class="px-3 py-2 text-left font-semibold text-slate-700">Owner Contact</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100">
            <tr>
              <td class="px-3 py-2"><?php echo e($row['pet_name']); ?></td>
              <td class="px-3 py-2"><?php echo e($row['species']); ?></td>
              <td class="px-3 py-2"><?php echo e($row['owner_email']); ?></td>
              <td class="px-3 py-2"><?php echo e($row['owner_contact']); ?></td>
            </tr>
          </tbody>
        </table>
      </div>
      <a href="admin-panel1.php#list-pat" class="mt-6 inline-flex rounded-xl bg-brand-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-brand-500">Back to dashboard</a>
    </div>
  </main>
</body>
</html>

