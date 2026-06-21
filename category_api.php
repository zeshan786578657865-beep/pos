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
        // Fetch all categories
        $sql = "SELECT cid, cname FROM category ORDER BY cid";
        $stid = oci_parse($conn, $sql);
        if (!oci_execute($stid)) {
            $e = oci_error($stid);
            http_response_code(500);
            echo json_encode(["status" => "error", "message" => $e['message']]);
            exit;
        }

        $categories = [];
        while ($row = oci_fetch_assoc($stid)) {
            $categories[] = [
                "cid" => (int)$row['CID'],      // force integer
                "cname" => $row['CNAME']        // keep as string
            ];
        }

        echo json_encode([
            "status" => "success",
            "data" => $categories
        ]);
        break;

    case 'POST':
        // Insert category
        if (!isset($input['cname']) || trim($input['cname']) === '') {
            http_response_code(400);
            echo json_encode(["status" => "fail", "message" => "Category name is required"]);
            exit;
        }

        $cname = trim($input['cname']);

        $sql = "INSERT INTO category (cid, cname)
                VALUES ((SELECT NVL(MAX(cid),0)+1 FROM category), :cname)";
        $stid = oci_parse($conn, $sql);
        oci_bind_by_name($stid, ":cname", $cname);

        if (oci_execute($stid, OCI_COMMIT_ON_SUCCESS)) {
            echo json_encode([
                "status" => "success",
                "message" => "Category created"
            ]);
        } else {
            $e = oci_error($stid);
            http_response_code(500);
            echo json_encode(["status" => "error", "message" => $e['message']]);
        }
        break;

    case 'PUT':
        // Update category
        $cid = isset($input['cid']) ? intval($input['cid']) : 0;
        $cname = isset($input['cname']) ? trim($input['cname']) : '';

        if ($cid <= 0 || $cname === '') {
            http_response_code(400);
            echo json_encode(["status" => "fail", "message" => "Valid category ID and name are required"]);
            exit;
        }

        $sql = "UPDATE category SET cname = :cname WHERE cid = :cid";
        $stid = oci_parse($conn, $sql);
        oci_bind_by_name($stid, ":cname", $cname);
        oci_bind_by_name($stid, ":cid", $cid);

        if (oci_execute($stid, OCI_COMMIT_ON_SUCCESS)) {
            echo json_encode([
                "status" => "success",
                "message" => "Category updated",
                "cid" => $cid
            ]);
        } else {
            $e = oci_error($stid);
            http_response_code(500);
            echo json_encode(["status" => "error", "message" => $e['message']]);
        }
        break;

    case 'DELETE':
        // Delete category
        $cid = isset($input['cid']) ? intval($input['cid']) : 0;
        if ($cid <= 0) {
            http_response_code(400);
            echo json_encode(["status" => "fail", "message" => "Valid category ID is required"]);
            exit;
        }

        $sql = "DELETE FROM category WHERE cid = :cid";
        $stid = oci_parse($conn, $sql);
        oci_bind_by_name($stid, ":cid", $cid);

        if (oci_execute($stid, OCI_COMMIT_ON_SUCCESS)) {
            echo json_encode([
                "status" => "success",
                "message" => "Category deleted",
                "cid" => $cid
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
