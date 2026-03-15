<?php
require_once __DIR__ . '/common.php';
require_once __DIR__ . '/mongo-common.php';

require_vet_login();
$useMongo = mongo_is_ready();
$con = null;
if (!$useMongo) {
  $con = db();
}

if (!isset($_POST['search_submit'])) {
  redirect('veterinarian-panel.php');
}

$ownerContact = (string) post('owner_contact', '');
$docname = (string) $_SESSION['dname'];
$rows = [];

if ($useMongo) {
  $rows = mongo_search_vet_appointments($docname, $ownerContact);
} else {
  $stmt = mysqli_prepare($con, "SELECT pet_name, species, owner_email, owner_contact, appointment_date, appointment_time FROM appointmenttb WHERE owner_contact = ? AND veterinarian = ? ORDER BY appointment_date DESC, appointment_time DESC");
  mysqli_stmt_bind_param($stmt, "ss", $ownerContact, $docname);
  mysqli_stmt_execute($stmt);
  $result = mysqli_stmt_get_result($stmt);
  while ($row = mysqli_fetch_assoc($result)) {
    $rows[] = $row;
  }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Appointment Search</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <script>
    tailwind.config = {
      theme: {
        extend: {
          colors: {
            brand: {
              500: '#8b1a1a',
              600: '#1a1208'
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
</head>
<body class="vintage-body min-h-screen bg-gradient-to-br from-teal-100 via-white to-emerald-100 font-body text-slate-800">
  <main class="mx-auto max-w-6xl px-4 py-10 md:px-8">
    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xl">
      <h1 class="font-display text-2xl font-semibold text-slate-900">Search Results</h1>
      <p class="mt-1 text-sm text-slate-600">Owner contact: <span class="font-semibold"><?php echo e($ownerContact); ?></span></p>
      <div class="mt-5 overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
          <thead class="bg-slate-50">
            <tr>
              <th class="px-3 py-2 text-left font-semibold text-slate-700">Pet Name</th>
              <th class="px-3 py-2 text-left font-semibold text-slate-700">Species</th>
              <th class="px-3 py-2 text-left font-semibold text-slate-700">Email</th>
              <th class="px-3 py-2 text-left font-semibold text-slate-700">Contact</th>
              <th class="px-3 py-2 text-left font-semibold text-slate-700">Appointment Date</th>
              <th class="px-3 py-2 text-left font-semibold text-slate-700">Appointment Time</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100">
            <?php foreach ($rows as $row) { ?>
              <tr>
                <td class="px-3 py-2"><?php echo e($row['pet_name']); ?></td>
                <td class="px-3 py-2"><?php echo e($row['species']); ?></td>
                <td class="px-3 py-2"><?php echo e($row['owner_email']); ?></td>
                <td class="px-3 py-2"><?php echo e($row['owner_contact']); ?></td>
                <td class="px-3 py-2"><?php echo e($row['appointment_date']); ?></td>
                <td class="px-3 py-2"><?php echo e($row['appointment_time']); ?></td>
              </tr>
            <?php } ?>
          </tbody>
        </table>
      </div>
      <div class="mt-6">
        <a href="veterinarian-panel.php" class="rounded-xl bg-brand-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-brand-500">Back to dashboard</a>
      </div>
    </div>
  </main>
</body>
</html>
