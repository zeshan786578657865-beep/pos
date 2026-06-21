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
        // Fetch all purchases
        $sql = "SELECT pid, pdate, party, invno, entrydate, userid FROM purchasemst ORDER BY pid DESC";
        $stid = oci_parse($conn, $sql);
        if (!oci_execute($stid)) {
            $e = oci_error($stid);
            http_response_code(500);
            echo json_encode(["status" => "error", "message" => $e['message']]);
            exit;
        }
        
        $purchases = [];
        while ($row = oci_fetch_assoc($stid)) {
            $purchases[] = [
                "pid" => (int)$row['PID'],
                "pdate" => $row['PDATE'],
                "party" => (int)$row['PARTY'],
                "invno" => $row['INVNO'],
                "entrydate" => $row['ENTRYDATE'],
                "userid" => (int)$row['USERID']
            ];
        }
        
        echo json_encode([
            "status" => "success",
            "data" => $purchases
        ]);
        break;
        
    case 'POST':
        // Insert purchase
        if (!isset($input['pdate']) || !isset($input['party']) || !isset($input['invno']) || !isset($input['userid'])) {
            http_response_code(400);
            echo json_encode(["status" => "fail", "message" => "Required fields: pdate, party, invno, userid"]);
            exit;
        }
        
        $pdate = $input['pdate'];
        $party = (int)$input['party'];
        $invno = $input['invno'];
        $userid = (int)$input['userid'];
        
        // Get next PID
        $sql = "SELECT NVL(MAX(pid),0)+1 as next_pid FROM purchasemst";
        $stid = oci_parse($conn, $sql);
        oci_execute($stid);
        $row = oci_fetch_assoc($stid);
        $pid = (int)$row['NEXT_PID'];
        
        $sql = "INSERT INTO purchasemst (pid, pdate, party, invno, userid) VALUES (:pid, TO_DATE(:pdate, 'YYYY-MM-DD'), :party, :invno, :userid)";
        $stid = oci_parse($conn, $sql);
        oci_bind_by_name($stid, ":pid", $pid);
        oci_bind_by_name($stid, ":pdate", $pdate);
        oci_bind_by_name($stid, ":party", $party);
        oci_bind_by_name($stid, ":invno", $invno);
        oci_bind_by_name($stid, ":userid", $userid);
        
        if (oci_execute($stid, OCI_COMMIT_ON_SUCCESS)) {
            echo json_encode([
                "status" => "success",
                "message" => "Purchase created",
                "pid" => $pid
            ]);
        } else {
            $e = oci_error($stid);
            http_response_code(500);
            echo json_encode(["status" => "error", "message" => $e['message']]);
        }
        break;
        
    case 'PUT':
        // Update purchase
        $pid = isset($input['pid']) ? intval($input['pid']) : 0;
        $pdate = isset($input['pdate']) ? $input['pdate'] : '';
        $party = isset($input['party']) ? intval($input['party']) : 0;
        $invno = isset($input['invno']) ? $input['invno'] : '';
        
        if ($pid <= 0 || empty($pdate) || $party <= 0 || empty($invno)) {
            http_response_code(400);
            echo json_encode(["status" => "fail", "message" => "Valid purchase ID, date, party and invoice number are required"]);
            exit;
        }
        
        $sql = "UPDATE purchasemst SET pdate = TO_DATE(:pdate, 'YYYY-MM-DD'), party = :party, invno = :invno WHERE pid = :pid";
        $stid = oci_parse($conn, $sql);
        oci_bind_by_name($stid, ":pdate", $pdate);
        oci_bind_by_name($stid, ":party", $party);
        oci_bind_by_name($stid, ":invno", $invno);
        oci_bind_by_name($stid, ":pid", $pid);
        
        if (oci_execute($stid, OCI_COMMIT_ON_SUCCESS)) {
            echo json_encode([
                "status" => "success",
                "message" => "Purchase updated",
                "pid" => $pid
            ]);
        } else {
            $e = oci_error($stid);
            http_response_code(500);
            echo json_encode(["status" => "error", "message" => $e['message']]);
        }
        break;
        
    case 'DELETE':
        // Delete purchase (will cascade to purchasedtl due to foreign key constraint)
        $pid = isset($input['pid']) ? intval($input['pid']) : 0;
        
        if ($pid <= 0) {
            http_response_code(400);
            echo json_encode(["status" => "fail", "message" => "Valid purchase ID is required"]);
            exit;
        }
        
        $sql = "DELETE FROM purchasemst WHERE pid = :pid";
        $stid = oci_parse($conn, $sql);
        oci_bind_by_name($stid, ":pid", $pid);
        
        if (oci_execute($stid, OCI_COMMIT_ON_SUCCESS)) {
            echo json_encode([
                "status" => "success",
                "message" => "Purchase deleted",
                "pid" => $pid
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