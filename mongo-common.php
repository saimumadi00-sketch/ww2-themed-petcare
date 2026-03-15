<?php
declare(strict_types=1);

$autoloadPath = __DIR__ . '/vendor/autoload.php';
if (file_exists($autoloadPath)) {
    require_once $autoloadPath;
}

function mongo_is_ready(): bool
{
    return extension_loaded('mongodb') && class_exists(\MongoDB\Client::class);
}

function mongo_db(): \MongoDB\Database
{
    static $database = null;

    if ($database instanceof \MongoDB\Database) {
        return $database;
    }

    if (!mongo_is_ready()) {
        throw new RuntimeException('MongoDB is not ready. Enable ext-mongodb and install mongodb/mongodb via Composer.');
    }

    $uri = getenv('MONGODB_URI') ?: 'mongodb://127.0.0.1:27017';
    $dbName = getenv('MONGODB_DB') ?: 'hitlerpetcare';

    $client = new \MongoDB\Client($uri);
    $database = $client->selectDatabase($dbName);
    return $database;
}

function mongo_scalar($value, $default = '')
{
    if (is_scalar($value)) {
        return $value;
    }
    return $default;
}

function mongo_int($value, int $default = 0): int
{
    $parsed = filter_var(mongo_scalar($value, $default), FILTER_VALIDATE_INT);
    return ($parsed === false) ? $default : (int) $parsed;
}

function mongo_string($value, string $default = ''): string
{
    return (string) mongo_scalar($value, $default);
}

function mongo_array_from_doc($doc): array
{
    if (is_array($doc)) {
        return $doc;
    }

    if ($doc instanceof ArrayObject) {
        return $doc->getArrayCopy();
    }

    if (is_object($doc)) {
        return (array) $doc;
    }

    return [];
}

function mongo_fetch_vet_appointments(string $veterinarian): array
{
    $collection = mongo_db()->selectCollection('appointments');
    $cursor = $collection->find(
        ['veterinarian' => $veterinarian],
        ['sort' => ['appointment_date' => -1, 'appointment_time' => -1]]
    );

    $rows = [];
    foreach ($cursor as $doc) {
        $row = mongo_array_from_doc($doc);
        $rows[] = [
            'pet_id' => mongo_int($row['pet_id'] ?? 0),
            'appointment_id' => mongo_int($row['appointment_id'] ?? 0),
            'pet_name' => mongo_string($row['pet_name'] ?? ''),
            'species' => mongo_string($row['species'] ?? ''),
            'breed' => mongo_string($row['breed'] ?? ''),
            'owner_email' => mongo_string($row['owner_email'] ?? ''),
            'owner_contact' => mongo_string($row['owner_contact'] ?? ''),
            'appointment_date' => mongo_string($row['appointment_date'] ?? ''),
            'appointment_time' => mongo_string($row['appointment_time'] ?? ''),
            'owner_status' => mongo_int($row['owner_status'] ?? 1, 1),
            'veterinarianStatus' => mongo_int($row['veterinarianStatus'] ?? 1, 1),
        ];
    }

    return $rows;
}

function mongo_search_vet_appointments(string $veterinarian, string $ownerContact): array
{
    $collection = mongo_db()->selectCollection('appointments');
    $cursor = $collection->find(
        [
            'veterinarian' => $veterinarian,
            'owner_contact' => $ownerContact,
        ],
        ['sort' => ['appointment_date' => -1, 'appointment_time' => -1]]
    );

    $rows = [];
    foreach ($cursor as $doc) {
        $row = mongo_array_from_doc($doc);
        $rows[] = [
            'pet_name' => mongo_string($row['pet_name'] ?? ''),
            'species' => mongo_string($row['species'] ?? ''),
            'owner_email' => mongo_string($row['owner_email'] ?? ''),
            'owner_contact' => mongo_string($row['owner_contact'] ?? ''),
            'appointment_date' => mongo_string($row['appointment_date'] ?? ''),
            'appointment_time' => mongo_string($row['appointment_time'] ?? ''),
        ];
    }

    return $rows;
}

function mongo_cancel_vet_appointment(int $appointmentId, string $veterinarian): bool
{
    $collection = mongo_db()->selectCollection('appointments');
    $result = $collection->updateOne(
        [
            'veterinarian' => $veterinarian,
            '$or' => [
                ['appointment_id' => $appointmentId],
                ['appointment_id' => (string) $appointmentId],
            ],
        ],
        ['$set' => ['veterinarianStatus' => 0]]
    );

    return $result->getModifiedCount() > 0;
}

function mongo_find_vet_appointment(int $appointmentId, int $petId, string $veterinarian): ?array
{
    $collection = mongo_db()->selectCollection('appointments');
    $doc = $collection->findOne(
        [
            'veterinarian' => $veterinarian,
            '$or' => [
                ['appointment_id' => $appointmentId, 'pet_id' => $petId],
                ['appointment_id' => (string) $appointmentId, 'pet_id' => (string) $petId],
                ['appointment_id' => $appointmentId, 'pet_id' => (string) $petId],
                ['appointment_id' => (string) $appointmentId, 'pet_id' => $petId],
            ],
        ]
    );

    if ($doc === null) {
        return null;
    }

    $row = mongo_array_from_doc($doc);
    return [
        'pet_id' => mongo_int($row['pet_id'] ?? 0),
        'appointment_id' => mongo_int($row['appointment_id'] ?? 0),
        'pet_name' => mongo_string($row['pet_name'] ?? ''),
        'species' => mongo_string($row['species'] ?? ''),
        'appointment_date' => mongo_string($row['appointment_date'] ?? ''),
        'appointment_time' => mongo_string($row['appointment_time'] ?? ''),
    ];
}

function mongo_upsert_prescription(array $payload): bool
{
    $collection = mongo_db()->selectCollection('prescriptions');
    $result = $collection->updateOne(
        [
            'appointment_id' => $payload['appointment_id'],
            'pet_id' => $payload['pet_id'],
        ],
        [
            '$set' => [
                'veterinarian' => $payload['veterinarian'],
                'pet_name' => $payload['pet_name'],
                'species' => $payload['species'],
                'appointment_date' => $payload['appointment_date'],
                'appointment_time' => $payload['appointment_time'],
                'diagnosis' => $payload['diagnosis'],
                'allergies' => $payload['allergies'],
                'treatment_plan' => $payload['treatment_plan'],
            ],
        ],
        ['upsert' => true]
    );

    return ($result->getModifiedCount() > 0 || $result->getUpsertedCount() > 0);
}

function mongo_fetch_vet_prescriptions(string $veterinarian): array
{
    $collection = mongo_db()->selectCollection('prescriptions');
    $cursor = $collection->find(
        ['veterinarian' => $veterinarian],
        ['sort' => ['appointment_date' => -1, 'appointment_time' => -1]]
    );

    $rows = [];
    foreach ($cursor as $doc) {
        $row = mongo_array_from_doc($doc);
        $rows[] = [
            'pet_id' => mongo_int($row['pet_id'] ?? 0),
            'pet_name' => mongo_string($row['pet_name'] ?? ''),
            'species' => mongo_string($row['species'] ?? ''),
            'appointment_id' => mongo_int($row['appointment_id'] ?? 0),
            'appointment_date' => mongo_string($row['appointment_date'] ?? ''),
            'appointment_time' => mongo_string($row['appointment_time'] ?? ''),
            'diagnosis' => mongo_string($row['diagnosis'] ?? ''),
            'allergies' => mongo_string($row['allergies'] ?? ''),
            'treatment_plan' => mongo_string($row['treatment_plan'] ?? ''),
        ];
    }

    return $rows;
}
