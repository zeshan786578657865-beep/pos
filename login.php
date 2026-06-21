<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");
header("Content-Type: application/json; charset=UTF-8");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit(); }

include 'conn.php';

// Accept via GET (as in original). Consider switching to POST for credentials.
$uname = isset($_GET['uname']) ? $_GET['uname'] : '';
$upassword = isset($_GET['upassword']) ? $_GET['upassword'] : '';

if ($uname === '' || $upassword === '') {
    echo json_encode(["status" => "error", "message" => "Both username and password are required"]);
    exit;
}

$sql = "SELECT userid, uname, upassword, fullname FROM userinfo WHERE uname = :uname";
$stid = oci_parse($conn, $sql);
oci_bind_by_name($stid, ":uname", $uname);
oci_execute($stid);
$row = oci_fetch_assoc($stid);

if (!$row) {
    echo json_encode(["status" => "fail", "message" => "User not found"]);
    exit;
}

// Plain-text comparison to match your current DB content.
// Recommend hashing in the future.
$dbPassword = $row['UPASSWORD'] ?? '';
if ($dbPassword === $upassword) {
    echo json_encode([
        "status"  => "success",
        "message" => "Login successful",
        "data"    => [
            "userid"   => isset($row['USERID']) ? (int)$row['USERID'] : null,
            "uname"    => $row['UNAME'] ?? null,
            "fullname" => $row['FULLNAME'] ?? null
        ]
    ]);
} else {
    echo json_encode(["status" => "fail", "message" => "Invalid password"]);
}

oci_free_statement($stid);
oci_close($conn);
?>
