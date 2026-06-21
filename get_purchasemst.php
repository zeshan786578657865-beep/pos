<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");

include 'conn.php';

// SQL query to fetch purchase master records
$sql = "SELECT 
            pid, 
            TO_CHAR(pdate, 'YYYY-MM-DD') AS pdate, 
            party, 
            invno, 
            TO_CHAR(entrydate, 'YYYY-MM-DD') AS entrydate, 
            userid 
        FROM purchasemst 
        ORDER BY pid";

$stid = oci_parse($conn, $sql);

if (!oci_execute($stid)) {
    $e = oci_error($stid);
    http_response_code(500);
    echo json_encode([
        "status" => "error",
        "message" => $e['message']
    ]);
    exit;
}

$purchases = [];
while ($row = oci_fetch_assoc($stid)) {
    $purchases[] = [
        "pid"       => (int)$row['PID'],
        "pdate"     => $row['PDATE'],
        "party"     => isset($row['PARTY']) ? (int)$row['PARTY'] : null,
        "invno"     => $row['INVNO'],
        "entrydate" => $row['ENTRYDATE'],
        "userid"    => isset($row['USERID']) ? (int)$row['USERID'] : null
    ];
}

echo json_encode([
    "status" => "success",
    "data"   => $purchases
]);

oci_free_statement($stid);
oci_close($conn);
?>
