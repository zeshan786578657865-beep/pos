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

switch ($method) {
    case 'GET':
        // Fetch all stock quantities from the view
        $sql = "SELECT itemcode, avqty FROM stock ORDER BY itemcode";
        $stid = oci_parse($conn, $sql);
        
        if (!oci_execute($stid)) {
            $e = oci_error($stid);
            http_response_code(500);
            echo json_encode(["status" => "error", "message" => $e['message']]);
            exit;
        }

        $stock = [];
        while ($row = oci_fetch_assoc($stid)) {
            $stock[] = [
                "itemcode" => (int)$row['ITEMCODE'],      // force integer
                "avqty" => (int)$row['AVQTY']             // force integer
            ];
        }

        echo json_encode([
            "status" => "success",
            "data" => $stock
        ]);
        break;

    default:
        http_response_code(405);
        echo json_encode(["status" => "error", "message" => "Method not allowed"]);
        break;
}

oci_close($conn);
?>