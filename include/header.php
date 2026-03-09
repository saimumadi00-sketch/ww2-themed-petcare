<?php
error_reporting(0);
require_once dirname(__DIR__) . '/common.php';
$con = db();

$fullName = 'User';
$userId = (int) ($_SESSION['id'] ?? 0);
if ($userId > 0) {
    $stmt = mysqli_prepare($con, "SELECT fullName FROM users WHERE id = ? LIMIT 1");
    mysqli_stmt_bind_param($stmt, "i", $userId);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    if ($row = mysqli_fetch_assoc($result)) {
        $fullName = (string) $row['fullName'];
    }
}
?>
<header class="sticky top-0 z-30 border-b border-slate-200/70 bg-white/90 backdrop-blur">
  <div class="mx-auto flex max-w-7xl items-center justify-between px-4 py-3 md:px-6">
    <div class="flex items-center gap-3">
      <img src="assets/images/avatar-1.jpg" alt="Avatar" class="h-10 w-10 rounded-full object-cover ring-2 ring-slate-200">
      <div>
        <p class="text-xs uppercase tracking-widest text-slate-500">Hospital Management</p>
        <h2 class="font-semibold text-slate-900"><?php echo e($fullName); ?></h2>
      </div>
    </div>
    <nav class="flex items-center gap-2 text-sm">
      <a href="edit-profile.php" class="rounded-lg px-3 py-2 text-slate-700 hover:bg-slate-100">My Profile</a>
      <a href="change-password.php" class="rounded-lg px-3 py-2 text-slate-700 hover:bg-slate-100">Change Password</a>
      <a href="logout.php" class="rounded-lg bg-slate-900 px-3 py-2 font-semibold text-white hover:bg-slate-700">Log Out</a>
    </nav>
  </div>
</header>

