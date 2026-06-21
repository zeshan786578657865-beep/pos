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
        $sql = "SELECT cid, cname, abb FROM uom ORDER BY cid";
        $stid = oci_parse($conn, $sql);
        oci_execute($stid);

        $uom = [];
        while ($row = oci_fetch_assoc($stid)) {
            $uom[] = [
                "cid"   => isset($row['CID']) ? (int)$row['CID'] : null,
                "cname" => $row['CNAME'] ?? null,
                "abb"   => $row['ABB'] ?? null
            ];
        }
        echo json_encode(["status" => "success", "data" => $uom]);
        break;

    case 'POST':
        if (empty($input['cname']) || empty($input['abb'])) {
            http_response_code(400);
            echo json_encode(["status" => "fail", "message" => "cname and abb are required"]);
            exit;
        }

        $getId = oci_parse($conn, "SELECT NVL(MAX(cid),0)+1 AS NEW_ID FROM uom");
        oci_execute($getId);
        $newRow = oci_fetch_assoc($getId);
        $newId = (int)$newRow['NEW_ID'];

        $sql = "INSERT INTO uom (cid, cname, abb) VALUES (:cid, :cname, :abb)";
        $stid = oci_parse($conn, $sql);
        oci_bind_by_name($stid, ":cid", $newId);
        oci_bind_by_name($stid, ":cname", $input['cname']);
        oci_bind_by_name($stid, ":abb", $input['abb']);

        if (oci_execute($stid, OCI_COMMIT_ON_SUCCESS)) {
            echo json_encode(["status" => "success", "message" => "UOM created", "cid" => $newId]);
        } else {
            $e = oci_error($stid);
            http_response_code(500);
            echo json_encode(["status" => "error", "message" => "Create failed: ".$e['message']]);
        }
        break;

    case 'PUT':
        $cid = isset($input['cid']) ? (int)$input['cid'] : 0;
        if ($cid <= 0 || empty($input['cname']) || empty($input['abb'])) {
            http_response_code(400);
            echo json_encode(["status" => "fail", "message" => "Invalid data for update"]);
            exit;
        }

        $sql = "UPDATE uom SET cname = :cname, abb = :abb WHERE cid = :cid";
        $stid = oci_parse($conn, $sql);
        oci_bind_by_name($stid, ":cname", $input['cname']);
        oci_bind_by_name($stid, ":abb", $input['abb']);
        oci_bind_by_name($stid, ":cid", $cid);

        if (oci_execute($stid, OCI_COMMIT_ON_SUCCESS)) {
            echo json_encode(["status" => "success", "message" => "UOM updated", "cid" => $cid]);
        } else {
            $e = oci_error($stid);
            http_response_code(500);
            echo json_encode(["status" => "error", "message" => "Update failed: ".$e['message']]);
        }
        break;

    case 'DELETE':
        $cid = isset($input['cid']) ? (int)$input['cid'] : 0;
        if ($cid <= 0) {
            http_response_code(400);
            echo json_encode(["status" => "fail", "message" => "Invalid UOM"]);
            exit;
        }

        $sql = "DELETE FROM uom WHERE cid = :cid";
        $stid = oci_parse($conn, $sql);
        oci_bind_by_name($stid, ":cid", $cid);

        if (oci_execute($stid, OCI_COMMIT_ON_SUCCESS)) {
            echo json_encode(["status" => "success", "message" => "UOM deleted", "cid" => $cid]);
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
