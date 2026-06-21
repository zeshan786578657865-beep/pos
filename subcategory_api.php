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
        $sql = "SELECT cid, cname FROM subcategory ORDER BY cid";
        $stid = oci_parse($conn, $sql);
        oci_execute($stid);

        $subcategories = [];
        while ($row = oci_fetch_assoc($stid)) {
            $subcategories[] = [
                "cid"   => isset($row['CID']) ? (int)$row['CID'] : null,
                "cname" => $row['CNAME'] ?? null
            ];
        }
        echo json_encode(["status" => "success", "data" => $subcategories]);
        break;

    case 'POST':
        if (empty($input['cname'])) {
            http_response_code(400);
            echo json_encode(["status" => "fail", "message" => "Sub Category name is required"]);
            exit;
        }

        $getId = oci_parse($conn, "SELECT NVL(MAX(cid),0)+1 AS NEW_ID FROM subcategory");
        oci_execute($getId);
        $newRow = oci_fetch_assoc($getId);
        $newId = (int)$newRow['NEW_ID'];

        $sql = "INSERT INTO subcategory (cid, cname) VALUES (:cid, :cname)";
        $stid = oci_parse($conn, $sql);
        oci_bind_by_name($stid, ":cid", $newId);
        oci_bind_by_name($stid, ":cname", $input['cname']);

        if (oci_execute($stid, OCI_COMMIT_ON_SUCCESS)) {
            echo json_encode(["status" => "success", "message" => "Sub Category created", "cid" => $newId]);
        } else {
            $e = oci_error($stid);
            http_response_code(500);
            echo json_encode(["status" => "error", "message" => "Create failed: ".$e['message']]);
        }
        break;

    case 'PUT':
        $cid = isset($input['cid']) ? (int)$input['cid'] : 0;
        if ($cid <= 0) {
            http_response_code(400);
            echo json_encode(["status" => "fail", "message" => "Invalid Sub category ID"]);
            exit;
        }

        $sql = "UPDATE subcategory SET cname = :cname WHERE cid = :cid";
        $stid = oci_parse($conn, $sql);
        oci_bind_by_name($stid, ":cname", $input['cname']);
        oci_bind_by_name($stid, ":cid", $cid);

        if (oci_execute($stid, OCI_COMMIT_ON_SUCCESS)) {
            echo json_encode(["status" => "success", "message" => "Sub Category updated", "cid" => $cid]);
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
            echo json_encode(["status" => "fail", "message" => "Invalid Sub category ID"]);
            exit;
        }

        $sql = "DELETE FROM subcategory WHERE cid = :cid";
        $stid = oci_parse($conn, $sql);
        oci_bind_by_name($stid, ":cid", $cid);

        if (oci_execute($stid, OCI_COMMIT_ON_SUCCESS)) {
            echo json_encode(["status" => "success", "message" => "Sub Category deleted", "cid" => $cid]);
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
