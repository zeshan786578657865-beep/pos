<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");
header("Content-Type: application/json; charset=UTF-8");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit(); }

include 'conn.php';

$method = $_SERVER['REQUEST_METHOD'];
$input = json_decode(file_get_contents('php://input'), true);

switch ($method) {
    case 'GET':
        $sql = "SELECT bid, bname FROM brand ORDER BY bid";
        $stid = oci_parse($conn, $sql);
        oci_execute($stid);

        $brands = [];
        while ($row = oci_fetch_assoc($stid)) {
            $brands[] = [
                "bid"   => isset($row['BID']) ? (int)$row['BID'] : null,
                "bname" => $row['BNAME'] ?? null
            ];
        }
        echo json_encode(["status" => "success", "data" => $brands]);
        break;

    case 'POST':
        if (empty($input['bname'])) {
            http_response_code(400);
            echo json_encode(["status" => "fail", "message" => "bname is required"]);
            exit;
        }

        $getId = oci_parse($conn, "SELECT NVL(MAX(bid),0)+1 AS NEW_ID FROM brand");
        oci_execute($getId);
        $newRow = oci_fetch_assoc($getId);
        $newId = (int)$newRow['NEW_ID'];

        $sql = "INSERT INTO brand (bid, bname) VALUES (:bid, :bname)";
        $stid = oci_parse($conn, $sql);
        oci_bind_by_name($stid, ":bid", $newId);
        oci_bind_by_name($stid, ":bname", $input['bname']);

        if (oci_execute($stid, OCI_COMMIT_ON_SUCCESS)) {
            echo json_encode(["status" => "success", "message" => "Brand created", "bid" => $newId]);
        } else {
            $e = oci_error($stid);
            http_response_code(500);
            echo json_encode(["status" => "error", "message" => "Create failed: ".$e['message']]);
        }
        break;

    case 'PUT':
        $bid = isset($input['bid']) ? (int)$input['bid'] : 0;
        if ($bid <= 0 || empty($input['bname'])) {
            http_response_code(400);
            echo json_encode(["status" => "fail", "message" => "Invalid data for update"]);
            exit;
        }

        $sql = "UPDATE brand SET bname = :bname WHERE bid = :bid";
        $stid = oci_parse($conn, $sql);
        oci_bind_by_name($stid, ":bname", $input['bname']);
        oci_bind_by_name($stid, ":bid", $bid);

        if (oci_execute($stid, OCI_COMMIT_ON_SUCCESS)) {
            echo json_encode(["status" => "success", "message" => "Brand updated", "bid" => $bid]);
        } else {
            $e = oci_error($stid);
            http_response_code(500);
            echo json_encode(["status" => "error", "message" => "Update failed: ".$e['message']]);
        }
        break;

    case 'DELETE':
        $bid = isset($input['bid']) ? (int)$input['bid'] : 0;
        if ($bid <= 0) {
            http_response_code(400);
            echo json_encode(["status" => "fail", "message" => "Invalid brand"]);
            exit;
        }

        $sql = "DELETE FROM brand WHERE bid = :bid";
        $stid = oci_parse($conn, $sql);
        oci_bind_by_name($stid, ":bid", $bid);

        if (oci_execute($stid, OCI_COMMIT_ON_SUCCESS)) {
            echo json_encode(["status" => "success", "message" => "Brand deleted", "bid" => $bid]);
        } else {
            $e = oci_error($stid);
            http_response_code(500);
            echo json_encode(["status" => "error", "message" => "Delete failed: ".$e['message']]);
        }
        break;

    default:
        http_response_code(405);
        echo json_encode(["status" => "error", "message" => "Method not allowed"]);
}

oci_close($conn);
?>
