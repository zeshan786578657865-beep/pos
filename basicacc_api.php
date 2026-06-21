<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");
header("Content-Type: application/json; charset=UTF-8");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

include 'conn.php';

$method = $_SERVER['REQUEST_METHOD'];
$input = json_decode(file_get_contents('php://input'), true);

switch ($method) {
    case 'GET':
        // Fetch all Basic Accounts
        $sql = "SELECT basicid, accname, case 
        when status = 'Y' 
        then 'Active' 
        else 'De-Active'
        end as status  FROM basicacc ORDER BY basicid";
        $stid = oci_parse($conn, $sql);
        if (!oci_execute($stid)) {
            $e = oci_error($stid);
            http_response_code(500);
            echo json_encode(["status" => "error", "message" => $e['message']]);
            exit;
        }

        $basicacc = [];
        while ($row = oci_fetch_assoc($stid)) {
            $basicacc[] = [
                "basicid" => (int)$row['BASICID'],
                "accname" => $row['ACCNAME'],
                "status"  => $row['STATUS']
            ];
        }

        echo json_encode([
            "status" => "success",
            "data" => $basicacc
        ]);
        break;

    case 'POST':
        // Insert BasicAcc
        if (!isset($input['accname']) || trim($input['accname']) === '') {
            http_response_code(400);
            echo json_encode(["status" => "fail", "message" => "accname is required"]);
            exit;
        }

        $accname = trim($input['accname']);
        $status  = isset($input['status']) ? trim($input['status']) : null;

        $sql = "INSERT INTO basicacc (basicid, accname, status)
                VALUES ((SELECT NVL(MAX(basicid),0)+1 FROM basicacc), :accname, :status)";
        $stid = oci_parse($conn, $sql);
        oci_bind_by_name($stid, ":accname", $accname);
        oci_bind_by_name($stid, ":status", $status);

        if (oci_execute($stid, OCI_COMMIT_ON_SUCCESS)) {
            echo json_encode(["status" => "success", "message" => "BasicAcc created"]);
        } else {
            $e = oci_error($stid);
            http_response_code(500);
            echo json_encode(["status" => "error", "message" => $e['message']]);
        }
        break;

    case 'PUT':
        // Update BasicAcc
        $basicid = isset($input['basicid']) ? intval($input['basicid']) : 0;
        $accname = isset($input['accname']) ? trim($input['accname']) : '';
        $status  = isset($input['status']) ? trim($input['status']) : null;

        if ($basicid <= 0 || $accname === '') {
            http_response_code(400);
            echo json_encode(["status" => "fail", "message" => "Valid basicid and accname are required"]);
            exit;
        }

        $sql = "UPDATE basicacc 
                   SET accname = :accname, status = :status 
                 WHERE basicid = :basicid";
        $stid = oci_parse($conn, $sql);
        oci_bind_by_name($stid, ":accname", $accname);
        oci_bind_by_name($stid, ":status", $status);
        oci_bind_by_name($stid, ":basicid", $basicid);

        if (oci_execute($stid, OCI_COMMIT_ON_SUCCESS)) {
            echo json_encode([
                "status" => "success",
                "message" => "BasicAcc updated",
                "basicid" => $basicid
            ]);
        } else {
            $e = oci_error($stid);
            http_response_code(500);
            echo json_encode(["status" => "error", "message" => $e['message']]);
        }
        break;

    case 'DELETE':
        // Delete BasicAcc
        $basicid = isset($input['basicid']) ? intval($input['basicid']) : 0;
        if ($basicid <= 0) {
            http_response_code(400);
            echo json_encode(["status" => "fail", "message" => "Valid BasicAcc ID is required"]);
            exit;
        }

        $sql = "DELETE FROM basicacc WHERE basicid = :basicid";
        $stid = oci_parse($conn, $sql);
        oci_bind_by_name($stid, ":basicid", $basicid);

        if (oci_execute($stid, OCI_COMMIT_ON_SUCCESS)) {
            echo json_encode([
                "status" => "success",
                "message" => "BasicAcc deleted",
                "basicid" => $basicid
            ]);
        } else {
            $e = oci_error($stid);
            http_response_code(500);
            echo json_encode(["status" => "error", "message" => $e['message']]);
        }
        break;

    default:
        http_response_code(405);
        echo json_encode(["status" => "error", "message" => "Method not allowed"]);
        break;
}

oci_close($conn);
?>
