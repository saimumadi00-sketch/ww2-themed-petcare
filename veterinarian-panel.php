<?php
require_once __DIR__ . '/common.php';
require_once __DIR__ . '/mongo-common.php';

require_vet_login();
$veterinarian = (string) $_SESSION['dname'];
$useMongo = mongo_is_ready();

$con = null;
if (!$useMongo) {
  $con = db();
}

if (isset($_POST['cancel_appointment'])) {
  require_csrf();
  $appointmentId = (int) post('appointment_id', '0');
  if ($appointmentId > 0) {
    $cancelled = false;

    if ($useMongo) {
      $cancelled = mongo_cancel_vet_appointment($appointmentId, $veterinarian);
    } else {
      $stmt = mysqli_prepare($con, "UPDATE appointmenttb SET veterinarianStatus = 0 WHERE appointment_id = ? AND veterinarian = ?");
      mysqli_stmt_bind_param($stmt, "is", $appointmentId, $veterinarian);
      mysqli_stmt_execute($stmt);
      $cancelled = mysqli_stmt_affected_rows($stmt) > 0;
    }

    if ($cancelled) {
      echo "<script>alert('Appointment cancelled successfully.');</script>";
    } else {
      echo "<script>alert('Unable to cancel this appointment.');</script>";
    }
  }
}

$appointments = [];
$prescriptions = [];

if ($useMongo) {
  $appointments = mongo_fetch_vet_appointments($veterinarian);
  $prescriptions = mongo_fetch_vet_prescriptions($veterinarian);
} else {
  $stmt = mysqli_prepare($con, "SELECT pet_id, appointment_id, pet_name, species, breed, owner_email, owner_contact, appointment_date, appointment_time, owner_status, veterinarianStatus FROM appointmenttb WHERE veterinarian = ? ORDER BY appointment_date DESC, appointment_time DESC");
  mysqli_stmt_bind_param($stmt, "s", $veterinarian);
  mysqli_stmt_execute($stmt);
  $result = mysqli_stmt_get_result($stmt);
  while ($row = mysqli_fetch_assoc($result)) {
    $appointments[] = $row;
  }

  $presStmt = mysqli_prepare($con, "SELECT pet_id, pet_name, species, appointment_id, appointment_date, appointment_time, diagnosis, allergies, treatment_plan FROM prescriptions WHERE veterinarian = ? ORDER BY appointment_date DESC, appointment_time DESC");
  mysqli_stmt_bind_param($presStmt, "s", $veterinarian);
  mysqli_stmt_execute($presStmt);
  $presResult = mysqli_stmt_get_result($presStmt);
  while ($row = mysqli_fetch_assoc($presResult)) {
    $prescriptions[] = $row;
  }
}
?>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Veterinarian Dashboard</title>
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
  <link rel="stylesheet" href="vendor/fontawesome/css/font-awesome.min.css">
</head>
<body class="vintage-body min-h-screen bg-gradient-to-br from-emerald-100 via-white to-sky-100 font-body text-slate-800">
  <header class="sticky top-0 z-30 border-b border-slate-200/70 bg-white/90 backdrop-blur">
    <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-3 px-4 py-3 md:px-8">
      <a href="#" class="font-display text-lg font-semibold text-brand-600">
        <i class="fa fa-stethoscope mr-2"></i>Veterinarian Dashboard
      </a>
      <form class="flex flex-1 justify-end gap-2 md:max-w-md" method="post" action="search.php">
        <input type="text" name="owner_contact" required placeholder="Search owner contact" class="w-full rounded-xl border border-slate-300 px-4 py-2 text-sm focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-emerald-100">
        <button type="submit" name="search_submit" class="rounded-xl bg-brand-600 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-500">Search</button>
      </form>
      <a href="logout1.php" class="rounded-xl border border-slate-300 px-3 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-100">
        <i class="fa fa-sign-out mr-1"></i>Logout
      </a>
    </div>
  </header>

  <main class="mx-auto max-w-7xl px-4 py-8 md:px-8">
    <div class="mb-4 rounded-xl bg-white/70 px-4 py-3 text-sm text-slate-700 shadow">
      Welcome, Dr. <span class="font-semibold text-brand-700"><?php echo e($veterinarian); ?></span>
    </div>

    <div class="grid gap-6 md:grid-cols-12">
      <aside class="md:col-span-3">
        <div class="rounded-2xl border border-slate-200 bg-white p-3 shadow-lg">
          <button class="tab-btn w-full rounded-xl bg-brand-50 px-4 py-2.5 text-left text-sm font-semibold text-brand-700" data-tab="tab-app">Appointments</button>
          <button class="tab-btn mt-2 w-full rounded-xl px-4 py-2.5 text-left text-sm font-semibold text-slate-600 hover:bg-slate-100" data-tab="tab-pres">Prescription List</button>
        </div>
      </aside>

      <section class="md:col-span-9">
        <div id="tab-app" class="tab-panel rounded-2xl border border-slate-200 bg-white p-5 shadow-lg md:p-6">
          <h2 class="font-display text-2xl font-semibold text-slate-900">Appointments</h2>
          <div class="mt-5 overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
              <thead class="bg-slate-50">
                <tr>
                  <th class="px-3 py-2 text-left font-semibold text-slate-700">Pet ID</th>
                  <th class="px-3 py-2 text-left font-semibold text-slate-700">Appointment ID</th>
                  <th class="px-3 py-2 text-left font-semibold text-slate-700">Pet Name</th>
                  <th class="px-3 py-2 text-left font-semibold text-slate-700">Species</th>
                  <th class="px-3 py-2 text-left font-semibold text-slate-700">Breed</th>
                  <th class="px-3 py-2 text-left font-semibold text-slate-700">Email</th>
                  <th class="px-3 py-2 text-left font-semibold text-slate-700">Contact</th>
                  <th class="px-3 py-2 text-left font-semibold text-slate-700">Date</th>
                  <th class="px-3 py-2 text-left font-semibold text-slate-700">Time</th>
                  <th class="px-3 py-2 text-left font-semibold text-slate-700">Status</th>
                  <th class="px-3 py-2 text-left font-semibold text-slate-700">Action</th>
                  <th class="px-3 py-2 text-left font-semibold text-slate-700">Prescribe</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-100">
                <?php
                foreach ($appointments as $row) {
                  $active = ((int) $row['owner_status'] === 1 && (int) $row['veterinarianStatus'] === 1);
                  $status = 'Active';
                  if ((int) $row['owner_status'] === 0) {
                    $status = 'Cancelled by Pet';
                  } elseif ((int) $row['veterinarianStatus'] === 0) {
                    $status = 'Cancelled by You';
                  }
                  ?>
                  <tr>
                    <td class="px-3 py-2"><?php echo e((string) $row['pet_id']); ?></td>
                    <td class="px-3 py-2"><?php echo e((string) $row['appointment_id']); ?></td>
                    <td class="px-3 py-2"><?php echo e($row['pet_name']); ?></td>
                    <td class="px-3 py-2"><?php echo e($row['species']); ?></td>
                    <td class="px-3 py-2"><?php echo e($row['breed']); ?></td>
                    <td class="px-3 py-2"><?php echo e($row['owner_email']); ?></td>
                    <td class="px-3 py-2"><?php echo e($row['owner_contact']); ?></td>
                    <td class="px-3 py-2"><?php echo e($row['appointment_date']); ?></td>
                    <td class="px-3 py-2"><?php echo e($row['appointment_time']); ?></td>
                    <td class="px-3 py-2"><?php echo e($status); ?></td>
                    <td class="px-3 py-2">
                      <?php if ($active) { ?>
                        <form method="post" action="veterinarian-panel.php" onsubmit="return confirm('Cancel this appointment?');">
                          <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                          <input type="hidden" name="appointment_id" value="<?php echo e((string) $row['appointment_id']); ?>">
                          <button type="submit" name="cancel_appointment" class="rounded-lg bg-red-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-red-500">Cancel</button>
                        </form>
                      <?php } else { ?>
                        <span class="text-xs text-slate-500">Cancelled</span>
                      <?php } ?>
                    </td>
                    <td class="px-3 py-2">
                      <?php if ($active) { ?>
                        <a class="rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-emerald-500"
                          href="prescribe.php?pet_id=<?php echo e((string) $row['pet_id']); ?>&appointment_id=<?php echo e((string) $row['appointment_id']); ?>&pet_name=<?php echo e($row['pet_name']); ?>&species=<?php echo e($row['species']); ?>&appointment_date=<?php echo e($row['appointment_date']); ?>&appointment_time=<?php echo e($row['appointment_time']); ?>">
                          Prescribe
                        </a>
                      <?php } else { ?>
                        <span class="text-xs text-slate-400">-</span>
                      <?php } ?>
                    </td>
                  </tr>
                <?php } ?>
              </tbody>
            </table>
          </div>
        </div>

        <div id="tab-pres" class="tab-panel hidden rounded-2xl border border-slate-200 bg-white p-5 shadow-lg md:p-6">
          <h2 class="font-display text-2xl font-semibold text-slate-900">Prescription list</h2>
          <div class="mt-5 overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
              <thead class="bg-slate-50">
                <tr>
                  <th class="px-3 py-2 text-left font-semibold text-slate-700">Pet ID</th>
                  <th class="px-3 py-2 text-left font-semibold text-slate-700">Pet Name</th>
                  <th class="px-3 py-2 text-left font-semibold text-slate-700">Species</th>
                  <th class="px-3 py-2 text-left font-semibold text-slate-700">Appointment ID</th>
                  <th class="px-3 py-2 text-left font-semibold text-slate-700">Date</th>
                  <th class="px-3 py-2 text-left font-semibold text-slate-700">Time</th>
                  <th class="px-3 py-2 text-left font-semibold text-slate-700">Diagnosis</th>
                  <th class="px-3 py-2 text-left font-semibold text-slate-700">Allergies</th>
                  <th class="px-3 py-2 text-left font-semibold text-slate-700">Treatment</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-100">
                <?php
                foreach ($prescriptions as $row) {
                  ?>
                  <tr>
                    <td class="px-3 py-2"><?php echo e((string) $row['pet_id']); ?></td>
                    <td class="px-3 py-2"><?php echo e($row['pet_name']); ?></td>
                    <td class="px-3 py-2"><?php echo e($row['species']); ?></td>
                    <td class="px-3 py-2"><?php echo e((string) $row['appointment_id']); ?></td>
                    <td class="px-3 py-2"><?php echo e($row['appointment_date']); ?></td>
                    <td class="px-3 py-2"><?php echo e($row['appointment_time']); ?></td>
                    <td class="px-3 py-2"><?php echo e($row['diagnosis']); ?></td>
                    <td class="px-3 py-2"><?php echo e($row['allergies']); ?></td>
                    <td class="px-3 py-2"><?php echo e($row['treatment_plan']); ?></td>
                  </tr>
                <?php } ?>
              </tbody>
            </table>
          </div>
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
  </script>
</body>
</html>
