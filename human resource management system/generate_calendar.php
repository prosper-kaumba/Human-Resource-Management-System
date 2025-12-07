<?php
include 'dbconnect.php';

$year = date('Y'); // current year
$start = new DateTime("$year-01-01");
$end = new DateTime("$year-12-31");

$insert = $conn->prepare("INSERT INTO calendar (date, is_working_day) VALUES (?, ?) ON DUPLICATE KEY UPDATE is_working_day = VALUES(is_working_day)");

$workdays = 0;
$holidays = 0;

while ($start <= $end) {
    $date = $start->format('Y-m-d');
    $dayOfWeek = $start->format('N'); // 1 (Mon) to 7 (Sun)

    $isWorkingDay = ($dayOfWeek < 6) ? 1 : 0; // Mon–Fri = 1, Sat/Sun = 0

    $insert->bind_param("si", $date, $isWorkingDay);
    $insert->execute();

    if ($isWorkingDay) $workdays++; else $holidays++;

    $start->modify('+1 day');
}

echo "✅ Calendar generated for $year<br>";
echo "Workdays: $workdays<br>Holidays/weekends: $holidays";
?>