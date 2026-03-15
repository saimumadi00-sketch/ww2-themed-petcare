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

$petId = (int) get('pet_id', '0');
$appointmentId = (int) get('appointment_id', '0');
$petName = (string) get('pet_name', '');
$species = (string) get('species', '');
$appointmentDate = (string) get('appointment_date', '');
$appointmentTime = (string) get('appointment_time', '');

if (isset($_POST['prescribe'])) {
    require_csrf();

    $petId = (int) post('pet_id', '0');
    $appointmentId = (int) post('appointment_id', '0');
    $petName = (string) post('pet_name', '');
    $species = (string) post('species', '');
    $appointmentDate = (string) post('appointment_date', '');
    $appointmentTime = (string) post('appointment_time', '');
    $diagnosis = (string) post('diagnosis', '');
    $allergies = (string) post('allergies', '');
    $treatment = (string) post('treatment', '');

    if ($petId <= 0 || $appointmentId <= 0 || $petName === '' || $species === '' || $diagnosis === '' || $treatment === '') {
        echo "<script>alert('Missing required fields.');</script>";
    } else {
        $ok = false;

        if ($useMongo) {
            $appointment = mongo_find_vet_appointment($appointmentId, $petId, $veterinarian);
            if (!$appointment) {
                echo "<script>alert('Invalid appointment selected.');</script>";
            } else {
                $payload = [
                    'veterinarian' => $veterinarian,
                    'pet_id' => $appointment['pet_id'],
                    'appointment_id' => $appointment['appointment_id'],
                    'pet_name' => ($petName !== '') ? $petName : $appointment['pet_name'],
                    'species' => ($species !== '') ? $species : $appointment['species'],
                    'appointment_date' => ($appointmentDate !== '') ? $appointmentDate : $appointment['appointment_date'],
                    'appointment_time' => ($appointmentTime !== '') ? $appointmentTime : $appointment['appointment_time'],
                    'diagnosis' => $diagnosis,
                    'allergies' => $allergies,
                    'treatment_plan' => $treatment,
                ];
                $ok = mongo_upsert_prescription($payload);
            }
        } else {
            $checkStmt = mysqli_prepare($con, "SELECT appointment_id FROM appointmenttb WHERE appointment_id = ? AND pet_id = ? AND veterinarian = ? LIMIT 1");
            mysqli_stmt_bind_param($checkStmt, "iis", $appointmentId, $petId, $veterinarian);
            mysqli_stmt_execute($checkStmt);
            $checkResult = mysqli_stmt_get_result($checkStmt);

            if (!mysqli_fetch_assoc($checkResult)) {
                echo "<script>alert('Invalid appointment selected.');</script>";
            } else {
                $existsStmt = mysqli_prepare($con, "SELECT appointment_id FROM prescriptions WHERE appointment_id = ? AND pet_id = ? LIMIT 1");
                mysqli_stmt_bind_param($existsStmt, "ii", $appointmentId, $petId);
                mysqli_stmt_execute($existsStmt);
                $existsResult = mysqli_stmt_get_result($existsStmt);

                if (mysqli_fetch_assoc($existsResult)) {
                    $updateStmt = mysqli_prepare($con, "UPDATE prescriptions SET diagnosis = ?, allergies = ?, treatment_plan = ? WHERE appointment_id = ? AND pet_id = ? AND veterinarian = ?");
                    mysqli_stmt_bind_param($updateStmt, "sssiis", $diagnosis, $allergies, $treatment, $appointmentId, $petId, $veterinarian);
                    $ok = mysqli_stmt_execute($updateStmt);
                } else {
                    $insertStmt = mysqli_prepare(
                        $con,
                        "INSERT INTO prescriptions (veterinarian, pet_id, appointment_id, pet_name, species, appointment_date, appointment_time, diagnosis, allergies, treatment_plan) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
                    );
                    mysqli_stmt_bind_param($insertStmt, "siisssssss", $veterinarian, $petId, $appointmentId, $petName, $species, $appointmentDate, $appointmentTime, $diagnosis, $allergies, $treatment);
                    $ok = mysqli_stmt_execute($insertStmt);
                }
            }
        }

        if (!empty($ok)) {
            echo "<script>alert('Prescription saved successfully.');window.location.href='veterinarian-panel.php';</script>";
            exit;
        }
        echo "<script>alert('Unable to process your request. Try again.');</script>";
    }
}
?>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Prescribe Treatment</title>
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
<body class="vintage-body min-h-screen bg-gradient-to-br from-emerald-100 via-white to-teal-100 font-body text-slate-800">
    <header class="sticky top-0 z-30 border-b border-slate-200/70 bg-white/90 backdrop-blur">
        <div class="mx-auto flex max-w-5xl items-center justify-between px-4 py-3 md:px-8">
            <a href="#" class="font-display text-lg font-semibold text-brand-600">
                <i class="fa fa-file-text-o mr-2"></i>Prescription Form
            </a>
            <div class="flex gap-2">
                <a href="veterinarian-panel.php" class="rounded-xl border border-slate-300 px-3 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-100">
                    <i class="fa fa-arrow-left mr-1"></i>Back
                </a>
                <a href="logout1.php" class="rounded-xl border border-slate-300 px-3 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-100">
                    <i class="fa fa-sign-out mr-1"></i>Logout
                </a>
            </div>
        </div>
    </header>

    <main class="mx-auto max-w-5xl px-4 py-8 md:px-8">
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-lg md:p-8">
            <h1 class="font-display text-2xl font-semibold text-slate-900">Prescription for <?php echo e($petName); ?> (<?php echo e($species); ?>)</h1>
            <p class="mt-2 text-sm text-slate-600">Veterinarian: Dr. <?php echo e($veterinarian); ?> | Date: <?php echo e($appointmentDate); ?> | Time: <?php echo e($appointmentTime); ?></p>

            <form class="mt-6 space-y-4" method="post" action="prescribe.php">
                <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                <input type="hidden" name="pet_name" value="<?php echo e($petName); ?>">
                <input type="hidden" name="species" value="<?php echo e($species); ?>">
                <input type="hidden" name="appointment_date" value="<?php echo e($appointmentDate); ?>">
                <input type="hidden" name="appointment_time" value="<?php echo e($appointmentTime); ?>">
                <input type="hidden" name="pet_id" value="<?php echo e((string) $petId); ?>">
                <input type="hidden" name="appointment_id" value="<?php echo e((string) $appointmentId); ?>">

                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">Diagnosis</label>
                    <textarea name="diagnosis" required class="h-28 w-full rounded-xl border border-slate-300 px-4 py-2 text-sm focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-emerald-100"></textarea>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">Allergies</label>
                    <textarea name="allergies" class="h-24 w-full rounded-xl border border-slate-300 px-4 py-2 text-sm focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-emerald-100"></textarea>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">Treatment plan</label>
                    <textarea name="treatment" required class="h-40 w-full rounded-xl border border-slate-300 px-4 py-2 text-sm focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-emerald-100"></textarea>
                </div>
                <div class="flex justify-end">
                    <button type="submit" name="prescribe" class="rounded-xl bg-brand-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-brand-500">Save Prescription</button>
                </div>
            </form>
        </div>
    </main>
</body>
</html>
