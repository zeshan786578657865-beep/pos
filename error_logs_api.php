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
    case 'POST':
        if (!isset($input['error_message']) || !isset($input['stack_trace']) || 
            !isset($input['source'])) {
            http_response_code(400);
            echo json_encode(["status" => "fail", "message" => "Required fields: error_message, stack_trace, source"]);
            exit;
        }
        
        $error_message = $input['error_message'];
        $stack_trace = $input['stack_trace'];
        $source = $input['source'];
        $user_id = isset($input['user_id']) ? (int)$input['user_id'] : null;
        $context = isset($input['context']) ? $input['context'] : null;
        
        $sql = "SELECT NVL(MAX(id),0)+1 as next_id FROM Error_logs";
        $stid = oci_parse($conn, $sql);
        oci_execute($stid);
        $row = oci_fetch_assoc($stid);
        $id = (int)$row['NEXT_ID'];
        
        $sql = "INSERT INTO Error_logs (id, error_message, stack_trace, source, timestamp, user_id, context) 
                VALUES (:id, :error_message, :stack_trace, :source, SYSDATE, :user_id, :context)";
        $stid = oci_parse($conn, $sql);
        oci_bind_by_name($stid, ":id", $id);
        oci_bind_by_name($stid, ":error_message", $error_message);
        oci_bind_by_name($stid, ":stack_trace", $stack_trace);
        oci_bind_by_name($stid, ":source", $source);
        oci_bind_by_name($stid, ":user_id", $user_id);
        oci_bind_by_name($stid, ":context", $context);
        
        if (oci_execute($stid, OCI_COMMIT_ON_SUCCESS)) {
            echo json_encode([
                "status" => "success",
                "message" => "Error logged",
                "id" => $id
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