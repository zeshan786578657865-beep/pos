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
        if (!isset($_GET['sid'])) {
            http_response_code(400);
            echo json_encode(["status" => "fail", "message" => "Sale ID (sid) is required"]);
            exit;
        }
        
        $sid = (int)$_GET['sid'];
        $sql = "SELECT sd.sid, sd.itemcode, sd.barcode, sd.qty, sd.price, sd.stype, i.description
                FROM saledtl sd 
                JOIN items i ON sd.itemcode = i.itemcode 
                WHERE sd.sid = :sid 
                ORDER BY sd.itemcode";
        $stid = oci_parse($conn, $sql);
        oci_bind_by_name($stid, ":sid", $sid);
        
        if (!oci_execute($stid)) {
            $e = oci_error($stid);
            http_response_code(500);
            echo json_encode(["status" => "error", "message" => $e['message']]);
            exit;
        }
        
        $saleDetails = [];
        while ($row = oci_fetch_assoc($stid)) {
            $saleDetails[] = [
                "sid" => (int)$row['SID'],
                "itemcode" => (int)$row['ITEMCODE'],
                "barcode" => $row['BARCODE'],
                "qty" => (float)$row['QTY'],
                "price" => (float)$row['PRICE'],
                "stype" => (int)$row['STYPE'],
                "description" => $row['DESCRIPTION']
            ];
        }
        
        echo json_encode([
            "status" => "success",
            "data" => $saleDetails
        ]);
        break;
        
    case 'POST':
        if (!isset($input['sid']) || !isset($input['itemcode']) || 
            !isset($input['qty']) || !isset($input['price']) || !isset($input['stype'])) {
            http_response_code(400);
            echo json_encode(["status" => "fail", "message" => "Required fields: sid, itemcode, qty, price, stype"]);
            exit;
        }
        
        $sid = (int)$input['sid'];
        $itemcode = (int)$input['itemcode'];
        $barcode = isset($input['barcode']) ? $input['barcode'] : '';
        $qty = (float)$input['qty'];
        $price = (float)$input['price'];
        $stype = (int)$input['stype'];
        
        // Validate stype
        if ($stype != 1 && $stype != 2) {
            http_response_code(400);
            echo json_encode(["status" => "fail", "message" => "stype must be 1 (sale) or 2 (sale return)"]);
            exit;
        }
        
        // Validate quantity based on stype
        if ($stype == 2 && $qty > 0) {
            http_response_code(400);
            echo json_encode(["status" => "fail", "message" => "For sale returns, quantity must be negative"]);
            exit;
        }
        if ($stype == 1 && $qty < 0) {
            http_response_code(400);
            echo json_encode(["status" => "fail", "message" => "For sales, quantity must be positive"]);
            exit;
        }
        
        $sql = "INSERT INTO saledtl (sid, itemcode, barcode, qty, price, stype) 
                VALUES (:sid, :itemcode, :barcode, :qty, :price, :stype)";
        $stid = oci_parse($conn, $sql);
        oci_bind_by_name($stid, ":sid", $sid);
        oci_bind_by_name($stid, ":itemcode", $itemcode);
        oci_bind_by_name($stid, ":barcode", $barcode);
        oci_bind_by_name($stid, ":qty", $qty);
        oci_bind_by_name($stid, ":price", $price);
        oci_bind_by_name($stid, ":stype", $stype);
        
        if (oci_execute($stid, OCI_COMMIT_ON_SUCCESS)) {
            echo json_encode([
                "status" => "success",
                "message" => "Sale detail added",
                "stype" => $stype
            ]);
        } else {
            $e = oci_error($stid);
            http_response_code(500);
            echo json_encode(["status" => "error", "message" => $e['message']]);
        }
        break;
        
    case 'PUT':
        $sid = isset($input['sid']) ? intval($input['sid']) : 0;
        $itemcode = isset($input['itemcode']) ? intval($input['itemcode']) : 0;
        $qty = isset($input['qty']) ? (float)$input['qty'] : 0;
        $price = isset($input['price']) ? (float)$input['price'] : 0;
        $stype = isset($input['stype']) ? intval($input['stype']) : 1;
        
        if ($sid <= 0 || $itemcode <= 0) {
            http_response_code(400);
            echo json_encode(["status" => "fail", "message" => "Valid sale ID and item code are required"]);
            exit;
        }
        
        // Validate stype
        if ($stype != 1 && $stype != 2) {
            http_response_code(400);
            echo json_encode(["status" => "fail", "message" => "stype must be 1 (sale) or 2 (sale return)"]);
            exit;
        }
        
        // Validate quantity based on stype
        if ($stype == 2 && $qty > 0) {
            http_response_code(400);
            echo json_encode(["status" => "fail", "message" => "For sale returns, quantity must be negative"]);
            exit;
        }
        if ($stype == 1 && $qty < 0) {
            http_response_code(400);
            echo json_encode(["status" => "fail", "message" => "For sales, quantity must be positive"]);
            exit;
        }
        
        $sql = "UPDATE saledtl SET qty = :qty, price = :price, stype = :stype 
                WHERE sid = :sid AND itemcode = :itemcode";
        $stid = oci_parse($conn, $sql);
        oci_bind_by_name($stid, ":qty", $qty);
        oci_bind_by_name($stid, ":price", $price);
        oci_bind_by_name($stid, ":stype", $stype);
        oci_bind_by_name($stid, ":sid", $sid);
        oci_bind_by_name($stid, ":itemcode", $itemcode);
        
        if (oci_execute($stid, OCI_COMMIT_ON_SUCCESS)) {
            echo json_encode([
                "status" => "success",
                "message" => "Sale detail updated",
                "stype" => $stype
            ]);
        } else {
            $e = oci_error($stid);
            http_response_code(500);
            echo json_encode(["status" => "error", "message" => $e['message']]);
        }
        break;
        
    case 'DELETE':
        $sid = isset($input['sid']) ? intval($input['sid']) : 0;
        $itemcode = isset($input['itemcode']) ? intval($input['itemcode']) : 0;
        
        if ($sid <= 0 || $itemcode <= 0) {
            http_response_code(400);
            echo json_encode(["status" => "fail", "message" => "Valid sale ID and item code are required"]);
            exit;
        }
        
        $sql = "DELETE FROM saledtl WHERE sid = :sid AND itemcode = :itemcode";
        $stid = oci_parse($conn, $sql);
        oci_bind_by_name($stid, ":sid", $sid);
        oci_bind_by_name($stid, ":itemcode", $itemcode);
        
        if (oci_execute($stid, OCI_COMMIT_ON_SUCCESS)) {
            echo json_encode([
                "status" => "success",
                "message" => "Sale detail deleted"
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