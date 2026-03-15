<?php
require_once __DIR__ . '/common.php';
require_once __DIR__ . '/newfunc.php';

require_pet_login();
$con = db();

$petId = (int) $_SESSION['pet_id'];
$username = (string) ($_SESSION['username'] ?? '');
$petName = (string) ($_SESSION['pet_name'] ?? '');
$species = (string) ($_SESSION['species'] ?? '');

if (isset($_POST['app-submit'])) {
  require_csrf();

  $veterinarian = (string) post('veterinarian', '');
  $vetFees = (int) post('vet_fees', '0');
  $appointmentDate = (string) post('appointment_date', '');
  $appointmentTime = (string) post('appointment_time', '');

  $curDate = date("Y-m-d");
  date_default_timezone_set('Asia/Dhaka');
  $curTime = date("H:i:s");
  $appointmentTimeUnix = strtotime($appointmentTime);
  $appointmentDateUnix = strtotime($appointmentDate);

  $isFutureDate = $appointmentDateUnix && date("Y-m-d", $appointmentDateUnix) > $curDate;
  $isTodayFutureTime = $appointmentDateUnix && $appointmentTimeUnix &&
    date("Y-m-d", $appointmentDateUnix) === $curDate &&
    date("H:i:s", $appointmentTimeUnix) > $curTime;

  if (!($isFutureDate || $isTodayFutureTime)) {
    echo "<script>alert('Select a time and date in the future.');</script>";
  } else {
    $checkStmt = mysqli_prepare($con, "SELECT appointment_id FROM appointmenttb WHERE veterinarian = ? AND appointment_date = ? AND appointment_time = ? LIMIT 1");
    mysqli_stmt_bind_param($checkStmt, "sss", $veterinarian, $appointmentDate, $appointmentTime);
    mysqli_stmt_execute($checkStmt);
    $checkResult = mysqli_stmt_get_result($checkStmt);

    if (mysqli_fetch_assoc($checkResult)) {
      echo "<script>alert('The veterinarian is not available for that slot.');</script>";
    } else {
      $ownerEmail = (string) $_SESSION['owner_email'];
      $ownerContact = (string) $_SESSION['owner_contact'];
      $breed = (string) $_SESSION['breed'];

      $insertStmt = mysqli_prepare(
        $con,
        "INSERT INTO appointmenttb (pet_id, pet_name, species, breed, owner_email, owner_contact, veterinarian, vet_fees, appointment_date, appointment_time, owner_status, veterinarianStatus) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, 1)"
      );
      mysqli_stmt_bind_param(
        $insertStmt,
        "issssssiss",
        $petId,
        $petName,
        $species,
        $breed,
        $ownerEmail,
        $ownerContact,
        $veterinarian,
        $vetFees,
        $appointmentDate,
        $appointmentTime
      );
      $ok = mysqli_stmt_execute($insertStmt);
      if ($ok) {
        echo "<script>alert('Appointment booked successfully.');</script>";
      } else {
        echo "<script>alert('Unable to process your request. Please try again.');</script>";
      }
    }
  }
}

if (isset($_POST['cancel_appointment'])) {
  require_csrf();
  $appointmentId = (int) post('appointment_id', '0');
  if ($appointmentId > 0) {
    $cancelStmt = mysqli_prepare($con, "UPDATE appointmenttb SET owner_status = 0 WHERE appointment_id = ? AND pet_id = ?");
    mysqli_stmt_bind_param($cancelStmt, "ii", $appointmentId, $petId);
    mysqli_stmt_execute($cancelStmt);
    if (mysqli_stmt_affected_rows($cancelStmt) > 0) {
      echo "<script>alert('Appointment cancelled successfully.');</script>";
    } else {
      echo "<script>alert('Unable to cancel this appointment.');</script>";
    }
  }
}

function generate_bill_html(mysqli $con, int $petId, int $appointmentId): string
{
  $stmt = mysqli_prepare(
    $con,
    "SELECT a.pet_id, a.appointment_id, a.pet_name, a.species, a.veterinarian, a.appointment_date, a.appointment_time, p.diagnosis, p.allergies, p.treatment_plan, a.vet_fees
     FROM appointmenttb a
     LEFT JOIN prescriptions p ON p.appointment_id = a.appointment_id AND p.pet_id = a.pet_id
     WHERE a.pet_id = ? AND a.appointment_id = ?
     LIMIT 1"
  );
  mysqli_stmt_bind_param($stmt, "ii", $petId, $appointmentId);
  mysqli_stmt_execute($stmt);
  $result = mysqli_stmt_get_result($stmt);
  $row = mysqli_fetch_assoc($result);

  if (!$row) {
    return '<p>Bill data not found.</p>';
  }

  $diagnosis = (string) ($row['diagnosis'] ?? 'N/A');
  $allergies = (string) ($row['allergies'] ?? 'N/A');
  $treatment = (string) ($row['treatment_plan'] ?? 'N/A');

  $output = '';
  $output .= '<label>Pet ID:</label> ' . e($row['pet_id']) . '<br/><br/>';
  $output .= '<label>Appointment ID:</label> ' . e($row['appointment_id']) . '<br/><br/>';
  $output .= '<label>Pet Name:</label> ' . e($row['pet_name']) . ' ' . e($row['species']) . '<br/><br/>';
  $output .= '<label>Veterinarian:</label> ' . e($row['veterinarian']) . '<br/><br/>';
  $output .= '<label>Appointment Date:</label> ' . e($row['appointment_date']) . '<br/><br/>';
  $output .= '<label>Appointment Time:</label> ' . e($row['appointment_time']) . '<br/><br/>';
  $output .= '<label>Diagnosis:</label> ' . e($diagnosis) . '<br/><br/>';
  $output .= '<label>Allergies:</label> ' . e($allergies) . '<br/><br/>';
  $output .= '<label>Treatment Plan:</label> ' . e($treatment) . '<br/><br/>';
  $output .= '<label>Fees Paid:</label> ' . e((string) $row['vet_fees']) . '<br/>';
  return $output;
}

if (isset($_GET['generate_bill'])) {
  $appointmentId = (int) get('appointment_id', '0');
  if ($appointmentId > 0) {
    require_once("TCPDF/tcpdf.php");
    $objPdf = new TCPDF('P', PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);
    $objPdf->SetCreator(PDF_CREATOR);
    $objPdf->SetTitle("Bill");
    $objPdf->SetPrintHeader(false);
    $objPdf->SetPrintFooter(false);
    $objPdf->SetMargins(PDF_MARGIN_LEFT, '5', PDF_MARGIN_RIGHT);
    $objPdf->SetAutoPageBreak(true, 10);
    $objPdf->SetFont('helvetica', '', 12);
    $objPdf->AddPage();
    $content = '<h3 align="center">Bill</h3><br/>' . generate_bill_html($con, $petId, $appointmentId);
    $objPdf->writeHTML($content);
    if (ob_get_length()) {
      ob_end_clean();
    }
    $objPdf->Output("bill.pdf", 'I');
    exit;
  }
}
?>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Pet Dashboard</title>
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
<body class="vintage-body min-h-screen bg-gradient-to-br from-teal-100 via-white to-orange-100 font-body text-slate-800">
  <header class="sticky top-0 z-30 border-b border-slate-200/70 bg-white/90 backdrop-blur">
    <div class="mx-auto flex max-w-7xl items-center justify-between px-4 py-3 md:px-8">
      <a href="#" class="font-display text-lg font-semibold text-brand-600">
        <i class="fa fa-paw mr-2"></i>Pet Dashboard
      </a>
      <div class="flex items-center gap-3">
        <span class="hidden rounded-xl bg-brand-50 px-3 py-1 text-sm font-medium text-brand-700 md:inline-block"><?php echo e($username); ?></span>
        <a href="logout.php" class="rounded-xl border border-slate-300 px-3 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-100">
          <i class="fa fa-sign-out mr-1"></i>Logout
        </a>
      </div>
    </div>
  </header>

  <main class="mx-auto max-w-7xl px-4 py-8 md:px-8">
    <div class="grid gap-6 md:grid-cols-12">
      <aside class="md:col-span-3">
        <div class="rounded-2xl border border-slate-200 bg-white p-3 shadow-lg">
          <button class="tab-btn w-full rounded-xl bg-brand-50 px-4 py-2.5 text-left text-sm font-semibold text-brand-700" data-tab="tab-book">Book Appointment</button>
          <button class="tab-btn mt-2 w-full rounded-xl px-4 py-2.5 text-left text-sm font-semibold text-slate-600 hover:bg-slate-100" data-tab="tab-history">Appointment History</button>
          <button class="tab-btn mt-2 w-full rounded-xl px-4 py-2.5 text-left text-sm font-semibold text-slate-600 hover:bg-slate-100" data-tab="tab-prescriptions">Prescription History</button>
        </div>
      </aside>

      <section class="md:col-span-9">
        <div id="tab-book" class="tab-panel rounded-2xl border border-slate-200 bg-white p-5 shadow-lg md:p-6">
          <h2 class="font-display text-2xl font-semibold text-slate-900">Create an appointment</h2>
          <p class="mt-1 text-sm text-slate-600">Pick specialization, veterinarian, and a future time slot.</p>
          <form class="mt-6 grid gap-4 md:grid-cols-2" method="post" action="admin-panel.php">
            <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
            <div>
              <label class="mb-1 block text-sm font-medium text-slate-700">Specialization</label>
              <select name="spec" id="spec" class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-teal-100">
                <option value="" disabled selected>Select Specialization</option>
                <?php display_specs(); ?>
              </select>
            </div>
            <div>
              <label class="mb-1 block text-sm font-medium text-slate-700">Veterinarian</label>
              <select name="veterinarian" id="veterinarian" required class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-teal-100">
                <option value="" disabled selected>Select veterinarian</option>
                <?php display_docs(); ?>
              </select>
            </div>
            <div>
              <label class="mb-1 block text-sm font-medium text-slate-700">Consultancy Fee</label>
              <input type="text" name="vet_fees" id="vet_fees" readonly class="w-full rounded-xl border border-slate-300 bg-slate-50 px-4 py-2.5 text-sm">
            </div>
            <div>
              <label class="mb-1 block text-sm font-medium text-slate-700">Appointment Date</label>
              <input type="date" name="appointment_date" required class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-teal-100">
            </div>
            <div>
              <label class="mb-1 block text-sm font-medium text-slate-700">Appointment Time</label>
              <select name="appointment_time" required class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-teal-100">
                <option value="" disabled selected>Select Time</option>
                <option value="08:00:00">8:00 AM</option>
                <option value="10:00:00">10:00 AM</option>
                <option value="12:00:00">12:00 PM</option>
                <option value="14:00:00">2:00 PM</option>
                <option value="16:00:00">4:00 PM</option>
              </select>
            </div>
            <div class="md:col-span-2 flex justify-end pt-2">
              <button type="submit" name="app-submit" class="rounded-xl bg-brand-600 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-brand-500">Create Appointment</button>
            </div>
          </form>
        </div>

        <div id="tab-history" class="tab-panel hidden rounded-2xl border border-slate-200 bg-white p-5 shadow-lg md:p-6">
          <h2 class="font-display text-2xl font-semibold text-slate-900">Appointment history</h2>
          <div class="mt-5 overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
              <thead class="bg-slate-50">
                <tr>
                  <th class="px-3 py-2 text-left font-semibold text-slate-700">Veterinarian</th>
                  <th class="px-3 py-2 text-left font-semibold text-slate-700">Fees</th>
                  <th class="px-3 py-2 text-left font-semibold text-slate-700">Date</th>
                  <th class="px-3 py-2 text-left font-semibold text-slate-700">Time</th>
                  <th class="px-3 py-2 text-left font-semibold text-slate-700">Status</th>
                  <th class="px-3 py-2 text-left font-semibold text-slate-700">Action</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-100">
                <?php
                $histStmt = mysqli_prepare($con, "SELECT appointment_id, veterinarian, vet_fees, appointment_date, appointment_time, owner_status, veterinarianStatus FROM appointmenttb WHERE pet_id = ? ORDER BY appointment_date DESC, appointment_time DESC");
                mysqli_stmt_bind_param($histStmt, "i", $petId);
                mysqli_stmt_execute($histStmt);
                $histResult = mysqli_stmt_get_result($histStmt);
                while ($row = mysqli_fetch_assoc($histResult)) {
                  $status = 'Active';
                  if ((int) $row['owner_status'] === 0) {
                    $status = 'Cancelled by You';
                  } elseif ((int) $row['veterinarianStatus'] === 0) {
                    $status = 'Cancelled by Veterinarian';
                  }
                  ?>
                  <tr>
                    <td class="px-3 py-2"><?php echo e($row['veterinarian']); ?></td>
                    <td class="px-3 py-2"><?php echo e((string) $row['vet_fees']); ?></td>
                    <td class="px-3 py-2"><?php echo e($row['appointment_date']); ?></td>
                    <td class="px-3 py-2"><?php echo e($row['appointment_time']); ?></td>
                    <td class="px-3 py-2"><?php echo e($status); ?></td>
                    <td class="px-3 py-2">
                      <?php if ((int) $row['owner_status'] === 1 && (int) $row['veterinarianStatus'] === 1) { ?>
                        <form method="post" action="admin-panel.php" onsubmit="return confirm('Cancel this appointment?');">
                          <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                          <input type="hidden" name="appointment_id" value="<?php echo e((string) $row['appointment_id']); ?>">
                          <button type="submit" name="cancel_appointment" class="rounded-lg bg-red-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-red-500">Cancel</button>
                        </form>
                      <?php } else { ?>
                        <span class="text-xs text-slate-500">Cancelled</span>
                      <?php } ?>
                    </td>
                  </tr>
                <?php } ?>
              </tbody>
            </table>
          </div>
        </div>

        <div id="tab-prescriptions" class="tab-panel hidden rounded-2xl border border-slate-200 bg-white p-5 shadow-lg md:p-6">
          <h2 class="font-display text-2xl font-semibold text-slate-900">Prescription history</h2>
          <div class="mt-5 overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
              <thead class="bg-slate-50">
                <tr>
                  <th class="px-3 py-2 text-left font-semibold text-slate-700">Veterinarian</th>
                  <th class="px-3 py-2 text-left font-semibold text-slate-700">Appointment ID</th>
                  <th class="px-3 py-2 text-left font-semibold text-slate-700">Date</th>
                  <th class="px-3 py-2 text-left font-semibold text-slate-700">Time</th>
                  <th class="px-3 py-2 text-left font-semibold text-slate-700">Diagnosis</th>
                  <th class="px-3 py-2 text-left font-semibold text-slate-700">Allergies</th>
                  <th class="px-3 py-2 text-left font-semibold text-slate-700">Treatment</th>
                  <th class="px-3 py-2 text-left font-semibold text-slate-700">Bill</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-100">
                <?php
                $presStmt = mysqli_prepare($con, "SELECT veterinarian, appointment_id, appointment_date, appointment_time, diagnosis, allergies, treatment_plan FROM prescriptions WHERE pet_id = ? ORDER BY appointment_date DESC, appointment_time DESC");
                mysqli_stmt_bind_param($presStmt, "i", $petId);
                mysqli_stmt_execute($presStmt);
                $presResult = mysqli_stmt_get_result($presStmt);
                while ($row = mysqli_fetch_assoc($presResult)) {
                  ?>
                  <tr>
                    <td class="px-3 py-2"><?php echo e($row['veterinarian']); ?></td>
                    <td class="px-3 py-2"><?php echo e((string) $row['appointment_id']); ?></td>
                    <td class="px-3 py-2"><?php echo e($row['appointment_date']); ?></td>
                    <td class="px-3 py-2"><?php echo e($row['appointment_time']); ?></td>
                    <td class="px-3 py-2"><?php echo e($row['diagnosis']); ?></td>
                    <td class="px-3 py-2"><?php echo e($row['allergies']); ?></td>
                    <td class="px-3 py-2"><?php echo e($row['treatment_plan']); ?></td>
                    <td class="px-3 py-2">
                      <a href="admin-panel.php?generate_bill=1&appointment_id=<?php echo e((string) $row['appointment_id']); ?>" class="rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-emerald-500">Generate Bill</a>
                    </td>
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

    document.getElementById('spec').addEventListener('change', function () {
      const spec = this.value;
      const docs = Array.from(document.getElementById('veterinarian').options);
      docs.forEach((option) => {
        if (!option.value) {
          return;
        }
        option.style.display = option.getAttribute('data-spec') === spec ? '' : 'none';
      });
      document.getElementById('veterinarian').value = '';
      document.getElementById('vet_fees').value = '';
    });

    document.getElementById('veterinarian').addEventListener('change', function () {
      const selectedOption = this.options[this.selectedIndex];
      document.getElementById('vet_fees').value = selectedOption.getAttribute('data-value') || '';
    });
  </script>
</body>
</html>
