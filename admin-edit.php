<?php
require_once __DIR__ . '/common.php';

require_admin_login();

// One config entry per table: key column, whether that key is AUTO_INCREMENT, form fields and password columns.
const CRUD_TYPES = [
  'vet' => [
    'label' => 'Veterinarian', 'table' => 'doctb', 'key' => 'email', 'auto' => false, 'tab' => 'tab-vets',
    'fields' => ['username' => 'text', 'email' => 'email', 'spec' => 'text', 'vet_fees' => 'number'],
    'password' => ['password'],
  ],
  'pet' => [
    'label' => 'Pet', 'table' => 'petreg', 'key' => 'pet_id', 'auto' => true, 'tab' => 'tab-pets',
    'fields' => ['pet_name' => 'text', 'species' => 'text', 'breed' => 'text', 'owner_email' => 'email', 'owner_contact' => 'text'],
    'password' => ['password', 'confirm_password'],
  ],
  'app' => [
    'label' => 'Appointment', 'table' => 'appointmenttb', 'key' => 'appointment_id', 'auto' => true, 'tab' => 'tab-apps',
    'fields' => [
      'pet_id' => 'number', 'pet_name' => 'text', 'species' => 'text', 'breed' => 'text',
      'owner_email' => 'email', 'owner_contact' => 'text', 'veterinarian' => 'text', 'vet_fees' => 'number',
      'appointment_date' => 'date', 'appointment_time' => 'time', 'owner_status' => 'status', 'veterinarianStatus' => 'status',
    ],
    'password' => [],
  ],
  'rx' => [
    'label' => 'Prescription', 'table' => 'prescriptions', 'key' => 'appointment_id', 'auto' => false, 'tab' => 'tab-prescriptions',
    'fields' => [
      'appointment_id' => 'number', 'pet_id' => 'number', 'veterinarian' => 'text', 'pet_name' => 'text', 'species' => 'text',
      'appointment_date' => 'date', 'appointment_time' => 'time', 'diagnosis' => 'textarea', 'allergies' => 'textarea', 'treatment_plan' => 'textarea',
    ],
    'password' => [],
  ],
  'msg' => [
    'label' => 'Message', 'table' => 'contact', 'key' => 'id', 'auto' => true, 'tab' => 'tab-queries',
    'fields' => ['name' => 'text', 'email' => 'email', 'contact' => 'text', 'message' => 'textarea'],
    'password' => [],
  ],
  'admin' => [
    'label' => 'Admin', 'table' => 'admintb', 'key' => 'username', 'auto' => false, 'tab' => 'tab-admins',
    'fields' => ['username' => 'text'],
    'password' => ['password'],
  ],
];
const OPTIONAL_FIELDS = ['breed'];

function crud_exec(mysqli $con, string $sql, string $types, array $params): int
{
  $stmt = mysqli_prepare($con, $sql);
  if ($stmt === false) {
    throw new mysqli_sql_exception(mysqli_error($con));
  }
  if ($types !== '') {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
  }
  if (!mysqli_stmt_execute($stmt)) {
    throw new mysqli_sql_exception(mysqli_stmt_error($stmt));
  }
  return mysqli_stmt_affected_rows($stmt);
}

function field_error(string $col, string $kind, string $value): ?string
{
  $label = ucfirst(str_replace('_', ' ', $col));
  if ($value === '') {
    return in_array($col, OPTIONAL_FIELDS, true) ? null : "{$label} is required.";
  }
  $ok = match ($kind) {
    'email' => filter_var($value, FILTER_VALIDATE_EMAIL) !== false,
    'number' => ctype_digit($value),
    'status' => $value === '0' || $value === '1',
    'date' => ($d = DateTime::createFromFormat('Y-m-d', $value)) !== false && $d->format('Y-m-d') === $value,
    'time' => preg_match('/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/', $value) === 1,
    default => true,
  };
  return $ok ? null : "{$label} is not valid.";
}

$typeName = (string) (post('type') ?? get('type', ''));
if (!isset(CRUD_TYPES[$typeName])) {
  http_response_code(404);
  exit('Unknown record type.');
}
$cfg = CRUD_TYPES[$typeName];
$table = $cfg['table'];
$keyCol = $cfg['key'];
$keyType = ($cfg['auto'] || ($cfg['fields'][$keyCol] ?? '') === 'number') ? 'i' : 's';
$id = (string) (post('id') ?? get('id', ''));
$isCreate = $id === '';
$con = db();
$back = 'admin-panel1.php#' . $cfg['tab'];

// Delete
if (post('action') === 'delete') {
  require_csrf();
  if ($typeName === 'admin' && $id === (string) $_SESSION['admin_username']) {
    $_SESSION['flash'] = 'You cannot delete the admin account you are logged in with.';
    redirect($back);
  }
  mysqli_begin_transaction($con);
  try {
    // Remove rows that would be left pointing at the deleted pet or appointment.
    if ($typeName === 'pet') {
      crud_exec($con, 'DELETE FROM prescriptions WHERE pet_id = ?', 'i', [$id]);
      crud_exec($con, 'DELETE FROM appointmenttb WHERE pet_id = ?', 'i', [$id]);
    } elseif ($typeName === 'app') {
      crud_exec($con, 'DELETE FROM prescriptions WHERE appointment_id = ?', 'i', [$id]);
    }
    $deleted = crud_exec($con, "DELETE FROM `{$table}` WHERE `{$keyCol}` = ?", $keyType, [$id]);
    mysqli_commit($con);
    $_SESSION['flash'] = $deleted > 0 ? "{$cfg['label']} deleted." : "{$cfg['label']} not found.";
  } catch (mysqli_sql_exception $ex) {
    mysqli_rollback($con);
    $_SESSION['flash'] = "Could not delete {$cfg['label']}.";
  }
  redirect($back);
}

$errors = [];
$values = [];

// Create / update
if (post('action') === 'save') {
  require_csrf();
  foreach ($cfg['fields'] as $col => $kind) {
    $values[$col] = (string) post($col, '');
    if ($err = field_error($col, $kind, $values[$col])) {
      $errors[] = $err;
    }
  }
  $password = (string) post('new_password', '');
  if ($cfg['password'] && $isCreate && $password === '') {
    $errors[] = 'Password is required.';
  }

  if (!$errors) {
    $cols = array_keys($cfg['fields']);
    $params = array_values($values);
    $types = '';
    foreach ($cfg['fields'] as $kind) {
      $types .= in_array($kind, ['number', 'status'], true) ? 'i' : 's';
    }
    if ($password !== '') {
      $hash = password_hash($password, PASSWORD_DEFAULT);
      foreach ($cfg['password'] as $pwCol) {
        $cols[] = $pwCol;
        $params[] = $hash;
        $types .= 's';
      }
    }

    try {
      if ($isCreate) {
        $sql = "INSERT INTO `{$table}` (`" . implode('`, `', $cols) . '`) VALUES (' . implode(', ', array_fill(0, count($cols), '?')) . ')';
        crud_exec($con, $sql, $types, $params);
      } else {
        $sets = implode(', ', array_map(fn ($c) => "`{$c}` = ?", $cols));
        crud_exec($con, "UPDATE `{$table}` SET {$sets} WHERE `{$keyCol}` = ?", $types . $keyType, [...$params, $id]);
        if ($typeName === 'admin' && $id === (string) $_SESSION['admin_username']) {
          $_SESSION['admin_username'] = $values['username'];
        }
      }
      $_SESSION['flash'] = $cfg['label'] . ($isCreate ? ' added.' : ' updated.');
      redirect($back);
    } catch (mysqli_sql_exception $ex) {
      $errors[] = 'Could not save: a value is too long or already in use.';
    }
  }
} elseif (!$isCreate) {
  $stmt = mysqli_prepare($con, "SELECT * FROM `{$table}` WHERE `{$keyCol}` = ? LIMIT 1");
  mysqli_stmt_bind_param($stmt, $keyType, $id);
  mysqli_stmt_execute($stmt);
  $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
  if (!$row) {
    http_response_code(404);
    exit('Record not found.');
  }
  foreach ($cfg['fields'] as $col => $kind) {
    $values[$col] = (string) ($row[$col] ?? '');
  }
}

$title = ($isCreate ? 'Add ' : 'Edit ') . $cfg['label'];
$inputClass = 'w-full rounded-xl border border-slate-300 px-4 py-2 text-sm focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-cyan-100';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?php echo e($title); ?></title>
  <script src="https://cdn.tailwindcss.com"></script>
  <script>
    tailwind.config = { theme: { extend: { colors: { brand: { 500: '#8b1a1a', 600: '#1a1208' } }, fontFamily: { display: ['"Playfair Display"', 'sans-serif'], body: ['"IM Fell English"', 'sans-serif'] } } } };
  </script>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=UnifrakturMaguntia&family=Playfair+Display:ital,wght@0,400;0,700;1,400&family=IM+Fell+English:ital@0;1&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="css/vintage-theme.css">
  <link rel="stylesheet" href="vendor/fontawesome/css/font-awesome.min.css">
</head>
<body class="vintage-body min-h-screen bg-gradient-to-br from-cyan-100 via-white to-orange-100 font-body text-slate-800">
  <main class="mx-auto max-w-3xl px-4 py-10">
    <a href="<?php echo e($back); ?>" class="text-sm font-semibold text-brand-600 hover:underline"><i class="fa fa-arrow-left mr-1"></i>Back to dashboard</a>
    <div class="mt-4 rounded-2xl border border-slate-200 bg-white p-6 shadow-lg">
      <h1 class="font-display text-2xl font-semibold text-slate-900"><?php echo e($title); ?></h1>

      <?php if ($errors) { ?>
        <ul class="mt-4 list-disc rounded-xl border border-red-300 bg-red-100 py-3 pl-8 pr-4 text-sm text-red-700">
          <?php foreach ($errors as $err) { ?><li><?php echo e($err); ?></li><?php } ?>
        </ul>
      <?php } ?>

      <form method="post" action="admin-edit.php" class="mt-5 grid gap-4 md:grid-cols-2">
        <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
        <input type="hidden" name="type" value="<?php echo e($typeName); ?>">
        <input type="hidden" name="id" value="<?php echo e($id); ?>">
        <?php foreach ($cfg['fields'] as $col => $kind) {
          $label = ucfirst(str_replace('_', ' ', $col));
          $value = $values[$col] ?? '';
          $required = in_array($col, OPTIONAL_FIELDS, true) ? '' : 'required';
          ?>
          <div class="<?php echo $kind === 'textarea' ? 'md:col-span-2' : ''; ?>">
            <label for="f-<?php echo e($col); ?>" class="mb-1 block text-sm font-medium text-slate-700"><?php echo e($label); ?></label>
            <?php if ($kind === 'textarea') { ?>
              <textarea id="f-<?php echo e($col); ?>" name="<?php echo e($col); ?>" rows="3" class="<?php echo $inputClass; ?>" <?php echo $required; ?>><?php echo e($value); ?></textarea>
            <?php } elseif ($kind === 'status') { ?>
              <select id="f-<?php echo e($col); ?>" name="<?php echo e($col); ?>" class="<?php echo $inputClass; ?>">
                <option value="1" <?php echo $value !== '0' ? 'selected' : ''; ?>>Active</option>
                <option value="0" <?php echo $value === '0' ? 'selected' : ''; ?>>Cancelled</option>
              </select>
            <?php } else { ?>
              <input id="f-<?php echo e($col); ?>" type="<?php echo e($kind); ?>" name="<?php echo e($col); ?>" value="<?php echo e($value); ?>" <?php echo $kind === 'number' ? 'min="0"' : ''; ?> <?php echo $kind === 'time' ? 'step="1"' : ''; ?> class="<?php echo $inputClass; ?>" <?php echo $required; ?>>
            <?php } ?>
          </div>
        <?php } ?>
        <?php if ($cfg['password']) { ?>
          <div>
            <label for="f-new-password" class="mb-1 block text-sm font-medium text-slate-700">Password<?php echo $isCreate ? '' : ' (leave blank to keep current)'; ?></label>
            <input id="f-new-password" type="password" name="new_password" autocomplete="new-password" class="<?php echo $inputClass; ?>" <?php echo $isCreate ? 'required' : ''; ?>>
          </div>
        <?php } ?>
        <div class="md:col-span-2 flex justify-end gap-3">
          <a href="<?php echo e($back); ?>" class="rounded-xl border border-slate-300 px-5 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-100">Cancel</a>
          <button type="submit" name="action" value="save" class="rounded-xl bg-brand-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-brand-500"><?php echo $isCreate ? 'Add' : 'Save changes'; ?></button>
        </div>
      </form>
    </div>
  </main>
</body>
</html>
