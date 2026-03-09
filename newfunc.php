<?php
require_once __DIR__ . '/common.php';

function display_specs(): void
{
    $con = db();
    $query = "SELECT DISTINCT spec FROM doctb WHERE spec <> '' ORDER BY spec";
    $result = mysqli_query($con, $query);
    if (!$result) {
        return;
    }

    while ($row = mysqli_fetch_assoc($result)) {
        $spec = (string) ($row['spec'] ?? '');
        echo '<option value="' . e($spec) . '">' . e($spec) . '</option>';
    }
}

function display_docs(?string $selectedSpec = null): void
{
    $con = db();
    if ($selectedSpec !== null && $selectedSpec !== '') {
        $stmt = mysqli_prepare($con, "SELECT username, vet_fees, spec FROM doctb WHERE spec = ? ORDER BY username");
        mysqli_stmt_bind_param($stmt, "s", $selectedSpec);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
    } else {
        $result = mysqli_query($con, "SELECT username, vet_fees, spec FROM doctb ORDER BY username");
    }

    if (!$result) {
        return;
    }

    while ($row = mysqli_fetch_assoc($result)) {
        $username = (string) ($row['username'] ?? '');
        $fees = (string) ($row['vet_fees'] ?? '');
        $spec = (string) ($row['spec'] ?? '');
        echo '<option value="' . e($username) . '" data-value="' . e($fees) . '" data-spec="' . e($spec) . '">' . e($username) . '</option>';
    }
}

