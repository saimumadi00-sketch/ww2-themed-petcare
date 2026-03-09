<?php
require_once __DIR__ . '/common.php';

if (isset($_POST['patient_search_submit'])) {
    $_POST['pet_search_submit'] = $_POST['patient_search_submit'];
    $_POST['pet_contact'] = post('patient_contact', '');
}

require __DIR__ . '/petsearch.php';

