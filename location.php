<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");
header("Content-Type: application/json; charset=UTF-8");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit(); }

include 'conn.php';

$method = $_SERVER['REQUEST_METHOD'];
$input = json_decode(file_get_contents('php://input'), true);

switch ($method) {
    case 'POST':
        if (empty($input['latitude']) || empty($input['longitude'])) {
            http_response_code(400);
            echo json_encode(["status" => "fail", "message" => "latitude and longitude are required"]);
            exit;
        }

        $getId = oci_parse($conn, "SELECT NVL(MAX(id),0)+1 AS NEW_ID FROM locations");
        oci_execute($getId);
        $newRow = oci_fetch_assoc($getId);
        $newId = (int)$newRow['NEW_ID'];

        $sql = "INSERT INTO locations (id, latitude, longitude, timestamp_date) VALUES (:id, :latitude, :longitude, SYSDATE)";
        $stid = oci_parse($conn, $sql);
        oci_bind_by_name($stid, ":id", $newId);
        oci_bind_by_name($stid, ":latitude", $input['latitude']);
        oci_bind_by_name($stid, ":longitude", $input['longitude']);

        if (oci_execute($stid, OCI_COMMIT_ON_SUCCESS)) {
            echo json_encode(["status" => "success", "message" => "Location inserted", "id" => $newId]);
        } else {
            $e = oci_error($stid);
            http_response_code(500);
            echo json_encode(["status" => "error", "message" => "Insert failed: ".$e['message']]);
        }
        break;

    default:
        http_response_code(405);
        echo json_encode(["status" => "error", "message" => "Method not allowed"]);
}

oci_close($conn);
?>