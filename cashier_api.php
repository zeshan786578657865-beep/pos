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
        $sql = "SELECT cid, cname FROM cashier ORDER BY cid";
        $stid = oci_parse($conn, $sql);
        oci_execute($stid);

        $cashiers = [];
        while ($row = oci_fetch_assoc($stid)) {
            $cashiers[] = $row;
        }
        echo json_encode(["status" => "success", "data" => $cashiers]);
        break;

    case 'POST':
        if (empty($input['cname'])) {
            http_response_code(400);
            echo json_encode(["status" => "fail", "message" => "Cashier name is required"]);
            exit;
        }

        $sql = "INSERT INTO cashier (cid, cname) 
                VALUES ((SELECT NVL(MAX(cid),0)+1 FROM cashier), :cname)";
        $stid = oci_parse($conn, $sql);
        oci_bind_by_name($stid, ":cname", $input['cname']);

        if (oci_execute($stid, OCI_COMMIT_ON_SUCCESS)) {
            echo json_encode(["status" => "success", "message" => "Cashier created"]);
        } else {
            $e = oci_error($stid);
            http_response_code(500);
            echo json_encode(["status" => "error", "message" => $e['message']]);
        }
        break;

    case 'PUT':
        $cid = isset($input['cid']) ? intval($input['cid']) : 0;
        if ($cid <= 0) {
            http_response_code(400);
            echo json_encode(["status" => "fail", "message" => "Invalid Cashier ID"]);
            exit;
        }

        $sql = "UPDATE cashier SET cname = :cname WHERE cid = :cid";
        $stid = oci_parse($conn, $sql);
        oci_bind_by_name($stid, ":cname", $input['cname']);
        oci_bind_by_name($stid, ":cid", $cid);

        if (oci_execute($stid, OCI_COMMIT_ON_SUCCESS)) {
            echo json_encode(["status" => "success", "message" => "Cashier updated"]);
        } else {
            $e = oci_error($stid);
            http_response_code(500);
            echo json_encode(["status" => "error", "message" => $e['message']]);
        }
        break;

    case 'DELETE':
        $cid = isset($input['cid']) ? intval($input['cid']) : 0;
        if ($cid <= 0) {
            http_response_code(400);
            echo json_encode(["status" => "fail", "message" => "Invalid Cashier ID"]);
            exit;
        }

        $sql = "DELETE FROM cashier WHERE cid = :cid";
        $stid = oci_parse($conn, $sql);
        oci_bind_by_name($stid, ":cid", $cid);

        if (oci_execute($stid, OCI_COMMIT_ON_SUCCESS)) {
            echo json_encode(["status" => "success", "message" => "Cashier deleted"]);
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
