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
        // Fetch purchase details by purchase ID
        if (!isset($_GET['pid'])) {
            http_response_code(400);
            echo json_encode(["status" => "fail", "message" => "Purchase ID (pid) is required"]);
            exit;
        }
        
        $pid = (int)$_GET['pid'];
        $sql = "SELECT pd.pid, pd.itemcode, pd.barcode, pd.qty, pd.price, i.description 
                FROM purchasedtl pd 
                JOIN items i ON pd.itemcode = i.itemcode 
                WHERE pd.pid = :pid 
                ORDER BY pd.itemcode";
        $stid = oci_parse($conn, $sql);
        oci_bind_by_name($stid, ":pid", $pid);
        
        if (!oci_execute($stid)) {
            $e = oci_error($stid);
            http_response_code(500);
            echo json_encode(["status" => "error", "message" => $e['message']]);
            exit;
        }
        
        $purchaseDetails = [];
        while ($row = oci_fetch_assoc($stid)) {
            $purchaseDetails[] = [
                "pid" => (int)$row['PID'],
                "itemcode" => (int)$row['ITEMCODE'],
                "barcode" => $row['BARCODE'],
                "qty" => (float)$row['QTY'],
                "price" => (float)$row['PRICE'],
                "description" => $row['DESCRIPTION']
            ];
        }
        
        echo json_encode([
            "status" => "success",
            "data" => $purchaseDetails
        ]);
        break;
        
    case 'POST':
        // Insert purchase details
        if (!isset($input['pid']) || !isset($input['itemcode']) || !isset($input['qty']) || !isset($input['price'])) {
            http_response_code(400);
            echo json_encode(["status" => "fail", "message" => "Required fields: pid, itemcode, qty, price"]);
            exit;
        }
        
        $pid = (int)$input['pid'];
        $itemcode = (int)$input['itemcode'];
        $barcode = isset($input['barcode']) ? $input['barcode'] : '';
        $qty = (float)$input['qty'];
        $price = (float)$input['price'];
        
        $sql = "INSERT INTO purchasedtl (pid, itemcode, barcode, qty, price) 
                VALUES (:pid, :itemcode, :barcode, :qty, :price)";
        $stid = oci_parse($conn, $sql);
        oci_bind_by_name($stid, ":pid", $pid);
        oci_bind_by_name($stid, ":itemcode", $itemcode);
        oci_bind_by_name($stid, ":barcode", $barcode);
        oci_bind_by_name($stid, ":qty", $qty);
        oci_bind_by_name($stid, ":price", $price);
        
        if (oci_execute($stid, OCI_COMMIT_ON_SUCCESS)) {
            echo json_encode([
                "status" => "success",
                "message" => "Purchase detail added"
            ]);
        } else {
            $e = oci_error($stid);
            http_response_code(500);
            echo json_encode(["status" => "error", "message" => $e['message']]);
        }
        break;
        
    case 'PUT':
        // Update purchase detail
        $pid = isset($input['pid']) ? intval($input['pid']) : 0;
        $itemcode = isset($input['itemcode']) ? intval($input['itemcode']) : 0;
        $qty = isset($input['qty']) ? (float)$input['qty'] : 0;
        $price = isset($input['price']) ? (float)$input['price'] : 0;
        
        if ($pid <= 0 || $itemcode <= 0 || $qty <= 0 || $price <= 0) {
            http_response_code(400);
            echo json_encode(["status" => "fail", "message" => "Valid purchase ID, item code, quantity and price are required"]);
            exit;
        }
        
        $sql = "UPDATE purchasedtl SET qty = :qty, price = :price WHERE pid = :pid AND itemcode = :itemcode";
        $stid = oci_parse($conn, $sql);
        oci_bind_by_name($stid, ":qty", $qty);
        oci_bind_by_name($stid, ":price", $price);
        oci_bind_by_name($stid, ":pid", $pid);
        oci_bind_by_name($stid, ":itemcode", $itemcode);
        
        if (oci_execute($stid, OCI_COMMIT_ON_SUCCESS)) {
            echo json_encode([
                "status" => "success",
                "message" => "Purchase detail updated"
            ]);
        } else {
            $e = oci_error($stid);
            http_response_code(500);
            echo json_encode(["status" => "error", "message" => $e['message']]);
        }
        break;
        
    case 'DELETE':
        // Delete purchase detail
        $pid = isset($input['pid']) ? intval($input['pid']) : 0;
        $itemcode = isset($input['itemcode']) ? intval($input['itemcode']) : 0;
        
        if ($pid <= 0 || $itemcode <= 0) {
            http_response_code(400);
            echo json_encode(["status" => "fail", "message" => "Valid purchase ID and item code are required"]);
            exit;
        }
        
        $sql = "DELETE FROM purchasedtl WHERE pid = :pid AND itemcode = :itemcode";
        $stid = oci_parse($conn, $sql);
        oci_bind_by_name($stid, ":pid", $pid);
        oci_bind_by_name($stid, ":itemcode", $itemcode);
        
        if (oci_execute($stid, OCI_COMMIT_ON_SUCCESS)) {
            echo json_encode([
                "status" => "success",
                "message" => "Purchase detail deleted"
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