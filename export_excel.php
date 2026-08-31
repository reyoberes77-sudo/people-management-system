<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/database.php';

/*
|--------------------------------------------------------------------------
| GET PEOPLE + TOTAL RELEASED
|--------------------------------------------------------------------------
*/

$stmt = $db->query("
    SELECT
        p.id,
        p.first_name,
        p.middle_name,
        p.last_name,
        p.birthdate,
        p.gender,
        p.purok,
        p.barangay,
        p.municipality,
        p.province,
        p.contact_number,
        COALESCE(SUM(r.amount), 0) AS total_released
    FROM people p
    LEFT JOIN release_records r
        ON p.id = r.person_id
    GROUP BY p.id
    ORDER BY p.id ASC
");

$people = $stmt->fetchAll(PDO::FETCH_ASSOC);


/*
|--------------------------------------------------------------------------
| GET ALL RELEASE DATES
|--------------------------------------------------------------------------
| Kuhaon nato ang release dates per person.
*/

$releaseStmt = $db->query("
    SELECT
        person_id,
        date_released
    FROM release_records
    ORDER BY person_id ASC, date_released ASC, id ASC
");

$releaseDates = [];

while ($release = $releaseStmt->fetch(PDO::FETCH_ASSOC)) {

    $personId = $release['person_id'];

    if (!isset($releaseDates[$personId])) {
        $releaseDates[$personId] = [];
    }

    $releaseDates[$personId][] = $release['date_released'];
}


/*
|--------------------------------------------------------------------------
| FIND MAXIMUM NUMBER OF RELEASES
|--------------------------------------------------------------------------
*/

$maxReleases = 0;

foreach ($releaseDates as $dates) {

    if (count($dates) > $maxReleases) {
        $maxReleases = count($dates);
    }
}


/*
|--------------------------------------------------------------------------
| EXCEL HEADERS
|--------------------------------------------------------------------------
*/

header('Content-Type: application/vnd.ms-excel');
header('Content-Disposition: attachment; filename="People_Report.xls"');
header('Pragma: no-cache');
header('Expires: 0');


/*
|--------------------------------------------------------------------------
| MAIN HEADER
|--------------------------------------------------------------------------
*/

echo "ID\tFirst Name\tMiddle Name\tLast Name\tBirthdate\tGender\tComplete Address\tContact Number\tTotal Released";


/*
|--------------------------------------------------------------------------
| ADD RELEASE DATE COLUMNS
|--------------------------------------------------------------------------
*/

for ($i = 1; $i <= $maxReleases; $i++) {

    echo "\tRelease Date " . $i;
}

echo "\n";


/*
|--------------------------------------------------------------------------
| DATA
|--------------------------------------------------------------------------
*/

foreach ($people as $person) {

    /*
    | Complete Address
    */

    $address = implode(', ', array_filter([
        $person['purok'] ?? '',
        $person['barangay'] ?? '',
        $person['municipality'] ?? '',
        $person['province'] ?? ''
    ]));


    /*
    | Basic information
    */

 echo
    $person['id'] . "\t" .
    $person['first_name'] . "\t" .
    $person['middle_name'] . "\t" .
    $person['last_name'] . "\t" .
    $person['birthdate'] . "\t" .
    $person['gender'] . "\t" .
    $address . "\t" .
    $person['contact_number'] . "\t" .
    number_format(
        (float)$person['total_released'],
        2,
        '.',
        ''
    );


    /*
    |--------------------------------------------------------------------------
    | RELEASE DATES
    |--------------------------------------------------------------------------
    */

    $dates = $releaseDates[$person['id']] ?? [];

    for ($i = 0; $i < $maxReleases; $i++) {

        if (isset($dates[$i])) {

            echo "\t" . $dates[$i];

        } else {

            echo "\t";
        }
    }

    echo "\n";
}

exit;
?>