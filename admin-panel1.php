<?php
require_once __DIR__ . '/common.php';

require_admin_login();
$hasMysqli = function_exists('mysqli_connect')
  && function_exists('mysqli_prepare')
  && function_exists('mysqli_query')
  && function_exists('mysqli_stmt_get_result');

$con = null;
$dbWarning = '';
if ($hasMysqli) {
  $con = db();
} else {
  $dbWarning = 'Database backend is unavailable (MySQLi extension is not enabled).';
}

if (isset($_POST['docsub'])) {
  require_csrf();
  $veterinarian = (string) post('veterinarian', '');
  $dpassword = (string) post('dpassword', '');
  $cdpassword = (string) post('cdpassword', '');
  $demail = (string) post('demail', '');
  $spec = (string) post('special', '');
  $vetFees = (int) post('vet_fees', '0');

  if (!$hasMysqli) {
    echo "<script>alert('Database backend is unavailable. Unable to add veterinarian.');</script>";
  } elseif ($veterinarian === '' || $dpassword === '' || $demail === '' || $spec === '' || $vetFees <= 0) {
    echo "<script>alert('Please fill all veterinarian fields correctly.');</script>";
  } elseif ($dpassword !== $cdpassword) {
    echo "<script>alert('Password confirmation does not match.');</script>";
  } else {
    $dupStmt = mysqli_prepare($con, "SELECT username FROM doctb WHERE email = ? OR username = ? LIMIT 1");
    mysqli_stmt_bind_param($dupStmt, "ss", $demail, $veterinarian);
    mysqli_stmt_execute($dupStmt);
    $dupResult = mysqli_stmt_get_result($dupStmt);

    if (mysqli_fetch_assoc($dupResult)) {
      echo "<script>alert('A veterinarian with this email/username already exists.');</script>";
    } else {
      $hash = password_hash($dpassword, PASSWORD_DEFAULT);
      $stmt = mysqli_prepare($con, "INSERT INTO doctb (username, password, email, spec, vet_fees) VALUES (?, ?, ?, ?, ?)");
      mysqli_stmt_bind_param($stmt, "ssssi", $veterinarian, $hash, $demail, $spec, $vetFees);
      if (mysqli_stmt_execute($stmt)) {
        echo "<script>alert('Veterinarian added successfully.');</script>";
      } else {
        echo "<script>alert('Unable to add veterinarian.');</script>";
      }
    }
  }
}

$flash = (string) ($_SESSION['flash'] ?? '');
unset($_SESSION['flash']);

// Edit link + delete button for one table row; both handled by admin-edit.php.
function crud_actions(string $type, string $id): string
{
  $q = http_build_query(['type' => $type, 'id' => $id]);
  return '<td class="whitespace-nowrap px-3 py-2">'
    . '<a href="admin-edit.php?' . e($q) . '" class="mr-2 font-semibold text-brand-600 hover:underline"><i class="fa fa-pencil"></i> Edit</a>'
    . '<form method="post" action="admin-edit.php" class="inline" onsubmit="return confirm(\'Delete this record?\');">'
    . '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">'
    . '<input type="hidden" name="type" value="' . e($type) . '">'
    . '<input type="hidden" name="id" value="' . e($id) . '">'
    . '<button type="submit" name="action" value="delete" class="font-semibold text-red-600 hover:underline"><i class="fa fa-trash"></i> Delete</button>'
    . '</form></td>';
}

function add_link(string $type, string $label): string
{
  return '<a href="admin-edit.php?type=' . e($type) . '" class="rounded-xl border border-brand-600 px-4 py-2 text-sm font-semibold text-brand-600 hover:bg-slate-100"><i class="fa fa-plus mr-1"></i>' . e($label) . '</a>';
}
?>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Admin Dashboard</title>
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
  <link rel="stylesheet" href="vendor/fontawesome/css/font-awesome.min.css">
</head>
<body class="vintage-body min-h-screen bg-gradient-to-br from-cyan-100 via-white to-orange-100 font-body text-slate-800">
  <header class="sticky top-0 z-30 border-b border-slate-200/70 bg-white/90 backdrop-blur">
    <div class="mx-auto flex max-w-7xl items-center justify-between px-4 py-3 md:px-8">
      <a href="#" class="font-display text-lg font-semibold text-brand-600">
        <i class="fa fa-shield mr-2"></i>Admin Dashboard
      </a>
      <div class="flex items-center gap-3">
        <span class="hidden rounded-xl bg-brand-50 px-3 py-1 text-sm font-medium text-brand-700 md:inline-block"><?php echo e((string) $_SESSION['admin_username']); ?></span>
        <a href="logout1.php" class="rounded-xl border border-slate-300 px-3 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-100">
          <i class="fa fa-sign-out mr-1"></i>Logout
        </a>
      </div>
    </div>
  </header>

  <main class="mx-auto max-w-7xl px-4 py-8 md:px-8">
    <?php if ($dbWarning !== '') { ?>
      <div class="mb-4 rounded-xl border border-red-300 bg-red-100 px-4 py-3 text-sm text-red-700">
        <?php echo e($dbWarning); ?>
      </div>
    <?php } ?>
    <?php if ($flash !== '') { ?>
      <div class="mb-4 rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm font-semibold text-slate-800" role="status">
        <?php echo e($flash); ?>
      </div>
    <?php } ?>
    <div class="grid gap-6 md:grid-cols-12">
      <aside class="md:col-span-3">
        <div class="rounded-2xl border border-slate-200 bg-white p-3 shadow-lg">
          <button class="tab-btn w-full rounded-xl bg-brand-50 px-4 py-2.5 text-left text-sm font-semibold text-brand-700" data-tab="tab-vets">Veterinarians</button>
          <button class="tab-btn mt-2 w-full rounded-xl px-4 py-2.5 text-left text-sm font-semibold text-slate-600 hover:bg-slate-100" data-tab="tab-pets">Pets</button>
          <button class="tab-btn mt-2 w-full rounded-xl px-4 py-2.5 text-left text-sm font-semibold text-slate-600 hover:bg-slate-100" data-tab="tab-apps">Appointments</button>
          <button class="tab-btn mt-2 w-full rounded-xl px-4 py-2.5 text-left text-sm font-semibold text-slate-600 hover:bg-slate-100" data-tab="tab-prescriptions">Prescriptions</button>
          <button class="tab-btn mt-2 w-full rounded-xl px-4 py-2.5 text-left text-sm font-semibold text-slate-600 hover:bg-slate-100" data-tab="tab-queries">Queries</button>
          <button class="tab-btn mt-2 w-full rounded-xl px-4 py-2.5 text-left text-sm font-semibold text-slate-600 hover:bg-slate-100" data-tab="tab-admins">Admins</button>
          <button class="tab-btn mt-2 w-full rounded-xl px-4 py-2.5 text-left text-sm font-semibold text-slate-600 hover:bg-slate-100" data-tab="tab-add-vet">Add Veterinarian</button>
        </div>
      </aside>

      <section class="md:col-span-9 space-y-6">
        <div id="tab-vets" class="tab-panel rounded-2xl border border-slate-200 bg-white p-5 shadow-lg md:p-6">
          <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="font-display text-2xl font-semibold text-slate-900">Veterinarians</h2>
            <form action="doctorsearch.php" method="post" class="flex w-full gap-2 md:w-auto">
              <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
              <input type="email" name="veterinarian_contact" placeholder="Search by email" class="w-full rounded-xl border border-slate-300 px-4 py-2 text-sm focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-cyan-100 md:w-64">
              <button type="submit" name="veterinarian_search_submit" class="rounded-xl bg-brand-600 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-500">Search</button>
            </form>
          </div>
          <div class="mt-5 overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
              <thead class="bg-slate-50">
                <tr>
                  <th class="px-3 py-2 text-left font-semibold text-slate-700">Name</th>
                  <th class="px-3 py-2 text-left font-semibold text-slate-700">Specialization</th>
                  <th class="px-3 py-2 text-left font-semibold text-slate-700">Email</th>
                  <th class="px-3 py-2 text-left font-semibold text-slate-700">Fees</th>
                  <th class="px-3 py-2 text-left font-semibold text-slate-700">Actions</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-100">
                <?php
                if ($hasMysqli) {
                  $result = mysqli_query($con, "SELECT username, spec, email, vet_fees FROM doctb ORDER BY username");
                  while ($row = mysqli_fetch_assoc($result)) {
                    ?>
                    <tr>
                      <td class="px-3 py-2"><?php echo e($row['username']); ?></td>
                      <td class="px-3 py-2"><?php echo e($row['spec']); ?></td>
                      <td class="px-3 py-2"><?php echo e($row['email']); ?></td>
                      <td class="px-3 py-2"><?php echo e((string) $row['vet_fees']); ?></td>
                      <?php echo crud_actions('vet', (string) $row['email']); ?>
                    </tr>
                  <?php }
                } else { ?>
                  <tr>
                    <td class="px-3 py-2 text-center text-slate-500" colspan="5">Database unavailable.</td>
                  </tr>
                <?php } ?>
              </tbody>
            </table>
          </div>
        </div>

        <div id="tab-pets" class="tab-panel hidden rounded-2xl border border-slate-200 bg-white p-5 shadow-lg md:p-6">
          <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="font-display text-2xl font-semibold text-slate-900">Pets</h2>
            <?php echo add_link('pet', 'Add pet'); ?>
            <form action="petsearch.php" method="post" class="flex w-full gap-2 md:w-auto">
              <input type="text" name="pet_contact" placeholder="Search by owner contact" class="w-full rounded-xl border border-slate-300 px-4 py-2 text-sm focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-cyan-100 md:w-64">
              <button type="submit" name="pet_search_submit" class="rounded-xl bg-brand-600 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-500">Search</button>
            </form>
          </div>
          <div class="mt-5 overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
              <thead class="bg-slate-50">
                <tr>
                  <th class="px-3 py-2 text-left font-semibold text-slate-700">Pet ID</th>
                  <th class="px-3 py-2 text-left font-semibold text-slate-700">Pet Name</th>
                  <th class="px-3 py-2 text-left font-semibold text-slate-700">Species</th>
                  <th class="px-3 py-2 text-left font-semibold text-slate-700">Breed</th>
                  <th class="px-3 py-2 text-left font-semibold text-slate-700">Owner Email</th>
                  <th class="px-3 py-2 text-left font-semibold text-slate-700">Owner Contact</th>
                  <th class="px-3 py-2 text-left font-semibold text-slate-700">Actions</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-100">
                <?php
                if ($hasMysqli) {
                  $result = mysqli_query($con, "SELECT pet_id, pet_name, species, breed, owner_email, owner_contact FROM petreg ORDER BY pet_id DESC");
                  while ($row = mysqli_fetch_assoc($result)) {
                    ?>
                    <tr>
                      <td class="px-3 py-2"><?php echo e((string) $row['pet_id']); ?></td>
                      <td class="px-3 py-2"><?php echo e($row['pet_name']); ?></td>
                      <td class="px-3 py-2"><?php echo e($row['species']); ?></td>
                      <td class="px-3 py-2"><?php echo e($row['breed']); ?></td>
                      <td class="px-3 py-2"><?php echo e($row['owner_email']); ?></td>
                      <td class="px-3 py-2"><?php echo e($row['owner_contact']); ?></td>
                      <?php echo crud_actions('pet', (string) $row['pet_id']); ?>
                    </tr>
                  <?php }
                } else { ?>
                  <tr>
                    <td class="px-3 py-2 text-center text-slate-500" colspan="7">Database unavailable.</td>
                  </tr>
                <?php } ?>
              </tbody>
            </table>
          </div>
        </div>

        <div id="tab-apps" class="tab-panel hidden rounded-2xl border border-slate-200 bg-white p-5 shadow-lg md:p-6">
          <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="font-display text-2xl font-semibold text-slate-900">Appointments</h2>
            <?php echo add_link('app', 'Add appointment'); ?>
            <form action="appsearch.php" method="post" class="flex w-full gap-2 md:w-auto">
              <input type="text" name="app_contact" placeholder="Search by owner contact" class="w-full rounded-xl border border-slate-300 px-4 py-2 text-sm focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-cyan-100 md:w-64">
              <button type="submit" name="app_search_submit" class="rounded-xl bg-brand-600 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-500">Search</button>
            </form>
          </div>
          <div class="mt-5 overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
              <thead class="bg-slate-50">
                <tr>
                  <th class="px-3 py-2 text-left font-semibold text-slate-700">Appointment ID</th>
                  <th class="px-3 py-2 text-left font-semibold text-slate-700">Pet ID</th>
                  <th class="px-3 py-2 text-left font-semibold text-slate-700">Pet Name</th>
                  <th class="px-3 py-2 text-left font-semibold text-slate-700">Species</th>
                  <th class="px-3 py-2 text-left font-semibold text-slate-700">Breed</th>
                  <th class="px-3 py-2 text-left font-semibold text-slate-700">Owner Email</th>
                  <th class="px-3 py-2 text-left font-semibold text-slate-700">Contact</th>
                  <th class="px-3 py-2 text-left font-semibold text-slate-700">Veterinarian</th>
                  <th class="px-3 py-2 text-left font-semibold text-slate-700">Fees</th>
                  <th class="px-3 py-2 text-left font-semibold text-slate-700">Date</th>
                  <th class="px-3 py-2 text-left font-semibold text-slate-700">Time</th>
                  <th class="px-3 py-2 text-left font-semibold text-slate-700">Status</th>
                  <th class="px-3 py-2 text-left font-semibold text-slate-700">Actions</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-100">
                <?php
                if ($hasMysqli) {
                  $result = mysqli_query($con, "SELECT * FROM appointmenttb ORDER BY appointment_date DESC, appointment_time DESC");
                  while ($row = mysqli_fetch_assoc($result)) {
                    $status = 'Active';
                    if ((int) $row['owner_status'] === 0) {
                      $status = 'Cancelled by Pet';
                    } elseif ((int) $row['veterinarianStatus'] === 0) {
                      $status = 'Cancelled by Veterinarian';
                    }
                    ?>
                    <tr>
                      <td class="px-3 py-2"><?php echo e((string) $row['appointment_id']); ?></td>
                      <td class="px-3 py-2"><?php echo e((string) $row['pet_id']); ?></td>
                      <td class="px-3 py-2"><?php echo e($row['pet_name']); ?></td>
                      <td class="px-3 py-2"><?php echo e($row['species']); ?></td>
                      <td class="px-3 py-2"><?php echo e($row['breed']); ?></td>
                      <td class="px-3 py-2"><?php echo e($row['owner_email']); ?></td>
                      <td class="px-3 py-2"><?php echo e($row['owner_contact']); ?></td>
                      <td class="px-3 py-2"><?php echo e($row['veterinarian']); ?></td>
                      <td class="px-3 py-2"><?php echo e((string) $row['vet_fees']); ?></td>
                      <td class="px-3 py-2"><?php echo e($row['appointment_date']); ?></td>
                      <td class="px-3 py-2"><?php echo e($row['appointment_time']); ?></td>
                      <td class="px-3 py-2"><?php echo e($status); ?></td>
                      <?php echo crud_actions('app', (string) $row['appointment_id']); ?>
                    </tr>
                  <?php }
                } else { ?>
                  <tr>
                    <td class="px-3 py-2 text-center text-slate-500" colspan="13">Database unavailable.</td>
                  </tr>
                <?php } ?>
              </tbody>
            </table>
          </div>
        </div>

        <div id="tab-prescriptions" class="tab-panel hidden rounded-2xl border border-slate-200 bg-white p-5 shadow-lg md:p-6">
          <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="font-display text-2xl font-semibold text-slate-900">Prescriptions</h2>
            <?php echo add_link('rx', 'Add prescription'); ?>
          </div>
          <div class="mt-5 overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
              <thead class="bg-slate-50">
                <tr>
                  <th class="px-3 py-2 text-left font-semibold text-slate-700">Veterinarian</th>
                  <th class="px-3 py-2 text-left font-semibold text-slate-700">Pet ID</th>
                  <th class="px-3 py-2 text-left font-semibold text-slate-700">Appointment ID</th>
                  <th class="px-3 py-2 text-left font-semibold text-slate-700">Pet Name</th>
                  <th class="px-3 py-2 text-left font-semibold text-slate-700">Species</th>
                  <th class="px-3 py-2 text-left font-semibold text-slate-700">Date</th>
                  <th class="px-3 py-2 text-left font-semibold text-slate-700">Time</th>
                  <th class="px-3 py-2 text-left font-semibold text-slate-700">Diagnosis</th>
                  <th class="px-3 py-2 text-left font-semibold text-slate-700">Allergies</th>
                  <th class="px-3 py-2 text-left font-semibold text-slate-700">Treatment</th>
                  <th class="px-3 py-2 text-left font-semibold text-slate-700">Actions</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-100">
                <?php
                if ($hasMysqli) {
                  $result = mysqli_query($con, "SELECT * FROM prescriptions ORDER BY appointment_date DESC, appointment_time DESC");
                  while ($row = mysqli_fetch_assoc($result)) {
                    ?>
                    <tr>
                      <td class="px-3 py-2"><?php echo e($row['veterinarian']); ?></td>
                      <td class="px-3 py-2"><?php echo e((string) $row['pet_id']); ?></td>
                      <td class="px-3 py-2"><?php echo e((string) $row['appointment_id']); ?></td>
                      <td class="px-3 py-2"><?php echo e($row['pet_name']); ?></td>
                      <td class="px-3 py-2"><?php echo e($row['species']); ?></td>
                      <td class="px-3 py-2"><?php echo e($row['appointment_date']); ?></td>
                      <td class="px-3 py-2"><?php echo e($row['appointment_time']); ?></td>
                      <td class="px-3 py-2"><?php echo e($row['diagnosis']); ?></td>
                      <td class="px-3 py-2"><?php echo e($row['allergies']); ?></td>
                      <td class="px-3 py-2"><?php echo e($row['treatment_plan']); ?></td>
                      <?php echo crud_actions('rx', (string) $row['appointment_id']); ?>
                    </tr>
                  <?php }
                } else { ?>
                  <tr>
                    <td class="px-3 py-2 text-center text-slate-500" colspan="11">Database unavailable.</td>
                  </tr>
                <?php } ?>
              </tbody>
            </table>
          </div>
        </div>

        <div id="tab-queries" class="tab-panel hidden rounded-2xl border border-slate-200 bg-white p-5 shadow-lg md:p-6">
          <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="font-display text-2xl font-semibold text-slate-900">User queries</h2>
            <?php echo add_link('msg', 'Add message'); ?>
            <form action="messearch.php" method="post" class="flex w-full gap-2 md:w-auto">
              <input type="text" name="mes_contact" placeholder="Search by contact" class="w-full rounded-xl border border-slate-300 px-4 py-2 text-sm focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-cyan-100 md:w-64">
              <button type="submit" name="mes_search_submit" class="rounded-xl bg-brand-600 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-500">Search</button>
            </form>
          </div>
          <div class="mt-5 overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
              <thead class="bg-slate-50">
                <tr>
                  <th class="px-3 py-2 text-left font-semibold text-slate-700">Name</th>
                  <th class="px-3 py-2 text-left font-semibold text-slate-700">Email</th>
                  <th class="px-3 py-2 text-left font-semibold text-slate-700">Contact</th>
                  <th class="px-3 py-2 text-left font-semibold text-slate-700">Message</th>
                  <th class="px-3 py-2 text-left font-semibold text-slate-700">Actions</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-100">
                <?php
                if ($hasMysqli) {
                  $result = mysqli_query($con, "SELECT id, name, email, contact, message FROM contact ORDER BY name");
                  while ($row = mysqli_fetch_assoc($result)) {
                    ?>
                    <tr>
                      <td class="px-3 py-2"><?php echo e($row['name']); ?></td>
                      <td class="px-3 py-2"><?php echo e($row['email']); ?></td>
                      <td class="px-3 py-2"><?php echo e($row['contact']); ?></td>
                      <td class="px-3 py-2"><?php echo e($row['message']); ?></td>
                      <?php echo crud_actions('msg', (string) $row['id']); ?>
                    </tr>
                  <?php }
                } else { ?>
                  <tr>
                    <td class="px-3 py-2 text-center text-slate-500" colspan="5">Database unavailable.</td>
                  </tr>
                <?php } ?>
              </tbody>
            </table>
          </div>
        </div>

        <div id="tab-admins" class="tab-panel hidden rounded-2xl border border-slate-200 bg-white p-5 shadow-lg md:p-6">
          <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="font-display text-2xl font-semibold text-slate-900">Admins</h2>
            <?php echo add_link('admin', 'Add admin'); ?>
          </div>
          <div class="mt-5 overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
              <thead class="bg-slate-50">
                <tr>
                  <th class="px-3 py-2 text-left font-semibold text-slate-700">Username</th>
                  <th class="px-3 py-2 text-left font-semibold text-slate-700">Actions</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-100">
                <?php
                if ($hasMysqli) {
                  $result = mysqli_query($con, "SELECT username FROM admintb ORDER BY username");
                  while ($row = mysqli_fetch_assoc($result)) {
                    ?>
                    <tr>
                      <td class="px-3 py-2"><?php echo e($row['username']); ?></td>
                      <?php echo crud_actions('admin', (string) $row['username']); ?>
                    </tr>
                  <?php }
                } else { ?>
                  <tr>
                    <td class="px-3 py-2 text-center text-slate-500" colspan="2">Database unavailable.</td>
                  </tr>
                <?php } ?>
              </tbody>
            </table>
          </div>
        </div>

        <div id="tab-add-vet" class="tab-panel hidden rounded-2xl border border-slate-200 bg-white p-5 shadow-lg md:p-6">
          <h2 class="font-display text-2xl font-semibold text-slate-900">Add veterinarian</h2>
          <form class="mt-5 grid gap-4 md:grid-cols-2" method="post" action="admin-panel1.php">
            <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
            <div>
              <label class="mb-1 block text-sm font-medium text-slate-700">Name</label>
              <input type="text" class="w-full rounded-xl border border-slate-300 px-4 py-2 text-sm focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-cyan-100" name="veterinarian" required>
            </div>
            <div>
              <label class="mb-1 block text-sm font-medium text-slate-700">Specialization</label>
              <select name="special" required class="w-full rounded-xl border border-slate-300 px-4 py-2 text-sm focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-cyan-100">
                <option value="" disabled selected>Select specialization</option>
                <option value="General">General</option>
                <option value="Surgery">Surgery</option>
                <option value="Dentistry">Dentistry</option>
                <option value="Dermatology">Dermatology</option>
              </select>
            </div>
            <div>
              <label class="mb-1 block text-sm font-medium text-slate-700">Email</label>
              <input type="email" class="w-full rounded-xl border border-slate-300 px-4 py-2 text-sm focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-cyan-100" name="demail" required>
            </div>
            <div>
              <label class="mb-1 block text-sm font-medium text-slate-700">Consultancy fee</label>
              <input type="number" min="1" class="w-full rounded-xl border border-slate-300 px-4 py-2 text-sm focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-cyan-100" name="vet_fees" required>
            </div>
            <div>
              <label class="mb-1 block text-sm font-medium text-slate-700">Password</label>
              <input type="password" class="w-full rounded-xl border border-slate-300 px-4 py-2 text-sm focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-cyan-100" name="dpassword" required>
            </div>
            <div>
              <label class="mb-1 block text-sm font-medium text-slate-700">Confirm password</label>
              <input type="password" class="w-full rounded-xl border border-slate-300 px-4 py-2 text-sm focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-cyan-100" name="cdpassword" required>
            </div>
            <div class="md:col-span-2 flex justify-end">
              <button type="submit" name="docsub" class="rounded-xl bg-brand-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-brand-500">Add Veterinarian</button>
            </div>
          </form>
        </div>

      </section>
    </div>
  </main>

  <script>
    const tabButtons = document.querySelectorAll('.tab-btn');
    const tabPanels = document.querySelectorAll('.tab-panel');

    tabButtons.forEach((btn) => {
      btn.addEventListener('click', () => {
        const target = btn.dataset.tab;
        tabButtons.forEach((button) => {
          button.classList.remove('bg-brand-50', 'text-brand-700');
          button.classList.add('text-slate-600');
        });
        btn.classList.add('bg-brand-50', 'text-brand-700');
        btn.classList.remove('text-slate-600');

        tabPanels.forEach((panel) => {
          panel.classList.toggle('hidden', panel.id !== target);
        });
      });
    });

    // Reopen the tab named in the URL (admin-edit.php redirects back to admin-panel1.php#tab-...).
    const hashButton = document.querySelector(`.tab-btn[data-tab="${location.hash.slice(1)}"]`);
    if (hashButton) hashButton.click();
  </script>
</body>
</html>
