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
        $sql = "SELECT sid, sdate, party, invno, entrydate, userid, flat_disc FROM salemst ORDER BY sid DESC";
        $stid = oci_parse($conn, $sql);
        if (!oci_execute($stid)) {
            $e = oci_error($stid);
            http_response_code(500);
            echo json_encode(["status" => "error", "message" => $e['message']]);
            exit;
        }
        
        $sales = [];
        while ($row = oci_fetch_assoc($stid)) {
            $sales[] = [
                "sid" => (int)$row['SID'],
                "sdate" => $row['SDATE'],
                "party" => (int)$row['PARTY'],
                "invno" => $row['INVNO'],
                "entrydate" => $row['ENTRYDATE'],
                "userid" => (int)$row['USERID'],
                "flat_disc" => (float)$row['FLAT_DISC']
            ];
        }
        
        echo json_encode([
            "status" => "success",
            "data" => $sales
        ]);
        break;
        
    case 'POST':
        if (!isset($input['sdate']) || !isset($input['party']) || 
            !isset($input['invno']) || !isset($input['userid']) || 
            !isset($input['flat_disc'])) {
            http_response_code(400);
            echo json_encode(["status" => "fail", "message" => "Required fields: sdate, party, invno, userid, flat_disc"]);
            exit;
        }
        
        $sdate = $input['sdate'];
        $party = (int)$input['party'];
        $invno = $input['invno'];
        $userid = (int)$input['userid'];
        $flat_disc = (float)$input['flat_disc'];
        
        // Get next sid
        $sql = "SELECT NVL(MAX(sid),0)+1 as next_sid FROM salemst";
        $stid = oci_parse($conn, $sql);
        oci_execute($stid);
        $row = oci_fetch_assoc($stid);
        $sid = (int)$row['NEXT_SID'];
        
        $sql = "INSERT INTO salemst (sid, sdate, party, invno, userid, flat_disc) 
                VALUES (:sid, TO_DATE(:sdate, 'YYYY-MM-DD'), :party, :invno, :userid, :flat_disc)";
        $stid = oci_parse($conn, $sql);
        oci_bind_by_name($stid, ":sid", $sid);
        oci_bind_by_name($stid, ":sdate", $sdate);
        oci_bind_by_name($stid, ":party", $party);
        oci_bind_by_name($stid, ":invno", $invno);
        oci_bind_by_name($stid, ":userid", $userid);
        oci_bind_by_name($stid, ":flat_disc", $flat_disc);
        
        if (oci_execute($stid, OCI_COMMIT_ON_SUCCESS)) {
            echo json_encode([
                "status" => "success",
                "message" => "Sale created",
                "sid" => $sid
            ]);
        } else {
            $e = oci_error($stid);
            http_response_code(500);
            echo json_encode(["status" => "error", "message" => $e['message']]);
        }
        break;
        
    case 'PUT':
        $sid = isset($input['sid']) ? intval($input['sid']) : 0;
        $sdate = isset($input['sdate']) ? $input['sdate'] : '';
        $party = isset($input['party']) ? intval($input['party']) : 0;
        $invno = isset($input['invno']) ? $input['invno'] : '';
        $flat_disc = isset($input['flat_disc']) ? floatval($input['flat_disc']) : 0;
        
        if ($sid <= 0 || empty($sdate) || $party <= 0 || empty($invno)) {
            http_response_code(400);
            echo json_encode(["status" => "fail", "message" => "Valid Sale ID, date, party and invoice number are required"]);
            exit;
        }
        
        $sql = "UPDATE salemst SET sdate = TO_DATE(:sdate, 'YYYY-MM-DD'), party = :party, 
                invno = :invno, flat_disc = :flat_disc 
                WHERE sid = :sid";
        $stid = oci_parse($conn, $sql);
        oci_bind_by_name($stid, ":sdate", $sdate);
        oci_bind_by_name($stid, ":party", $party);
        oci_bind_by_name($stid, ":invno", $invno);
        oci_bind_by_name($stid, ":flat_disc", $flat_disc);
        oci_bind_by_name($stid, ":sid", $sid);
        
        if (oci_execute($stid, OCI_COMMIT_ON_SUCCESS)) {
            echo json_encode([
                "status" => "success",
                "message" => "Sale updated",
                "sid" => $sid
            ]);
        } else {
            $e = oci_error($stid);
            http_response_code(500);
            echo json_encode(["status" => "error", "message" => $e['message']]);
        }
        break;
        
    case 'DELETE':
        $sid = isset($input['sid']) ? intval($input['sid']) : 0;
        
        if ($sid <= 0) {
            http_response_code(400);
            echo json_encode(["status" => "fail", "message" => "Valid sale ID is required"]);
            exit;
        }
        
        $sql = "DELETE FROM salemst WHERE sid = :sid";
        $stid = oci_parse($conn, $sql);
        oci_bind_by_name($stid, ":sid", $sid);
        
        if (oci_execute($stid, OCI_COMMIT_ON_SUCCESS)) {
            echo json_encode([
                "status" => "success",
                "message" => "Sale deleted",
                "sid" => $sid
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