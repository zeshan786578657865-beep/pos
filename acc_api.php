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
        // Fetch all accounts or specific account if ID provided
        if (isset($_GET['accid'])) {
            // Get specific account
            $accid = (int)$_GET['accid'];
            $sql = "SELECT accid, subid, accname, status, remarks, ptermday, ccontact, caddress, ctype, 
                           debit, credit, opdate, ntn, strn, entrydate, userid, email, area, city, cnic 
                    FROM acc 
                    WHERE accid = :accid";
            $stid = oci_parse($conn, $sql);
            oci_bind_by_name($stid, ":accid", $accid);
        } else {
            // Get all accounts
            $sql = "SELECT accid, subid, accname, status, remarks, ptermday, ccontact, caddress, ctype, 
                           debit, credit, opdate, ntn, strn, entrydate, userid, email, area, city, cnic 
                    FROM acc 
                    ORDER BY accid";
            $stid = oci_parse($conn, $sql);
        }
        
        if (!oci_execute($stid)) {
            $e = oci_error($stid);
            http_response_code(500);
            echo json_encode(["status" => "error", "message" => $e['message']]);
            exit;
        }
        
        $accounts = [];
        while ($row = oci_fetch_assoc($stid)) {
            $accounts[] = [
                "accid" => (int)$row['ACCID'],
                "subid" => (int)$row['SUBID'],
                "accname" => $row['ACCNAME'],
                "status" => $row['STATUS'] !== null ? (int)$row['STATUS'] : null,
                "remarks" => $row['REMARKS'],
                "ptermday" => $row['PTERMDAY'] !== null ? (int)$row['PTERMDAY'] : null,
                "ccontact" => $row['CCONTACT'],
                "caddress" => $row['CADDRESS'],
                "ctype" => $row['CTYPE'],
                "debit" => $row['DEBIT'] !== null ? (float)$row['DEBIT'] : null,
                "credit" => $row['CREDIT'] !== null ? (float)$row['CREDIT'] : null,
                "opdate" => $row['OPDATE'],
                "ntn" => $row['NTN'],
                "strn" => $row['STRN'],
                "entrydate" => $row['ENTRYDATE'],
                "userid" => $row['USERID'] !== null ? (int)$row['USERID'] : null,
                "email" => $row['EMAIL'],
                "area" => $row['AREA'] !== null ? (int)$row['AREA'] : null,
                "city" => $row['CITY'] !== null ? (int)$row['CITY'] : null,
                "cnic" => $row['CNIC']
            ];
        }
        
        // If specific account requested and not found
        if (isset($_GET['accid']) && count($accounts) === 0) {
            http_response_code(404);
            echo json_encode(["status" => "fail", "message" => "Account not found"]);
            exit;
        }
        
        echo json_encode([
            "status" => "success",
            "data" => $accounts
        ]);
        break;
        
    case 'POST':
        // Insert account
        $required_fields = ['subid', 'accname'];
        foreach ($required_fields as $field) {
            if (!isset($input[$field]) || (is_string($input[$field]) && trim($input[$field]) === '')) {
                http_response_code(400);
                echo json_encode(["status" => "fail", "message" => "Required field missing: $field"]);
                exit;
            }
        }
        
        // Get next ACCID
        $sql = "SELECT NVL(MAX(accid),0)+1 as next_accid FROM acc";
        $stid = oci_parse($conn, $sql);
        oci_execute($stid);
        $row = oci_fetch_assoc($stid);
        $accid = (int)$row['NEXT_ACCID'];
        
        // Prepare SQL with all possible fields
        $sql = "INSERT INTO acc (accid, subid, accname, status, remarks, ptermday, ccontact, 
                                caddress, ctype, debit, credit, opdate, ntn, strn, entrydate, 
                                userid, email, area, city, cnic) 
                VALUES (:accid, :subid, :accname, :status, :remarks, :ptermday, :ccontact, 
                        :caddress, :ctype, :debit, :credit, TO_DATE(:opdate, 'YYYY-MM-DD'), :ntn, :strn, 
                        SYSDATE, :userid, :email, :area, :city, :cnic)";
        
        $stid = oci_parse($conn, $sql);
        
        // Extract values from input array into variables
        $subid = $input['subid'];
        $accname = $input['accname'];
        $status = $input['status'] ?? null;
        $remarks = $input['remarks'] ?? null;
        $ptermday = $input['ptermday'] ?? null;
        $ccontact = $input['ccontact'] ?? null;
        $caddress = $input['caddress'] ?? null;
        $ctype = $input['ctype'] ?? null;
        $debit = $input['debit'] ?? null;
        $credit = $input['credit'] ?? null;
        $opdate = isset($input['opdate']) ? $input['opdate'] : null;
        $ntn = $input['ntn'] ?? null;
        $strn = $input['strn'] ?? null;
        $userid = $input['userid'] ?? null;
        $email = $input['email'] ?? null;
        $area = $input['area'] ?? null;
        $city = $input['city'] ?? null;
        $cnic = $input['cnic'] ?? null;
        
        // Bind parameters using variables
        oci_bind_by_name($stid, ":accid", $accid);
        oci_bind_by_name($stid, ":subid", $subid);
        oci_bind_by_name($stid, ":accname", $accname);
        oci_bind_by_name($stid, ":status", $status);
        oci_bind_by_name($stid, ":remarks", $remarks);
        oci_bind_by_name($stid, ":ptermday", $ptermday);
        oci_bind_by_name($stid, ":ccontact", $ccontact);
        oci_bind_by_name($stid, ":caddress", $caddress);
        oci_bind_by_name($stid, ":ctype", $ctype);
        oci_bind_by_name($stid, ":debit", $debit);
        oci_bind_by_name($stid, ":credit", $credit);
        oci_bind_by_name($stid, ":opdate", $opdate);
        oci_bind_by_name($stid, ":ntn", $ntn);
        oci_bind_by_name($stid, ":strn", $strn);
        oci_bind_by_name($stid, ":userid", $userid);
        oci_bind_by_name($stid, ":email", $email);
        oci_bind_by_name($stid, ":area", $area);
        oci_bind_by_name($stid, ":city", $city);
        oci_bind_by_name($stid, ":cnic", $cnic);
        
        if (oci_execute($stid, OCI_COMMIT_ON_SUCCESS)) {
            echo json_encode([
                "status" => "success",
                "message" => "Account created",
                "accid" => $accid
            ]);
        } else {
            $e = oci_error($stid);
            http_response_code(500);
            echo json_encode(["status" => "error", "message" => $e['message']]);
        }
        break;
        
    case 'PUT':
        // Update account
        if (!isset($input['accid']) || $input['accid'] <= 0) {
            http_response_code(400);
            echo json_encode(["status" => "fail", "message" => "Valid account ID is required"]);
            exit;
        }
        
        $accid = (int)$input['accid'];
        
        // Build dynamic update query based on provided fields
        $update_fields = [];
        
        if (isset($input['subid'])) $update_fields[] = "subid = :subid";
        if (isset($input['accname'])) $update_fields[] = "accname = :accname";
        if (isset($input['status'])) $update_fields[] = "status = :status";
        if (isset($input['remarks'])) $update_fields[] = "remarks = :remarks";
        if (isset($input['ptermday'])) $update_fields[] = "ptermday = :ptermday";
        if (isset($input['ccontact'])) $update_fields[] = "ccontact = :ccontact";
        if (isset($input['caddress'])) $update_fields[] = "caddress = :caddress";
        if (isset($input['ctype'])) $update_fields[] = "ctype = :ctype";
        if (isset($input['debit'])) $update_fields[] = "debit = :debit";
        if (isset($input['credit'])) $update_fields[] = "credit = :credit";
        if (isset($input['opdate'])) $update_fields[] = "opdate = TO_DATE(:opdate, 'YYYY-MM-DD')";
        if (isset($input['ntn'])) $update_fields[] = "ntn = :ntn";
        if (isset($input['strn'])) $update_fields[] = "strn = :strn";
        if (isset($input['userid'])) $update_fields[] = "userid = :userid";
        if (isset($input['email'])) $update_fields[] = "email = :email";
        if (isset($input['area'])) $update_fields[] = "area = :area";
        if (isset($input['city'])) $update_fields[] = "city = :city";
        if (isset($input['cnic'])) $update_fields[] = "cnic = :cnic";
        
        if (empty($update_fields)) {
            http_response_code(400);
            echo json_encode(["status" => "fail", "message" => "No fields to update"]);
            exit;
        }
        
        $sql = "UPDATE acc SET " . implode(", ", $update_fields) . " WHERE accid = :accid";
        $stid = oci_parse($conn, $sql);
        
        // Extract values from input array into variables
        $subid = $input['subid'] ?? null;
        $accname = $input['accname'] ?? null;
        $status = $input['status'] ?? null;
        $remarks = $input['remarks'] ?? null;
        $ptermday = $input['ptermday'] ?? null;
        $ccontact = $input['ccontact'] ?? null;
        $caddress = $input['caddress'] ?? null;
        $ctype = $input['ctype'] ?? null;
        $debit = $input['debit'] ?? null;
        $credit = $input['credit'] ?? null;
        $opdate = $input['opdate'] ?? null;
        $ntn = $input['ntn'] ?? null;
        $strn = $input['strn'] ?? null;
        $userid = $input['userid'] ?? null;
        $email = $input['email'] ?? null;
        $area = $input['area'] ?? null;
        $city = $input['city'] ?? null;
        $cnic = $input['cnic'] ?? null;
        
        // Bind parameters using variables
        oci_bind_by_name($stid, ":accid", $accid);
        if (isset($input['subid'])) oci_bind_by_name($stid, ":subid", $subid);
        if (isset($input['accname'])) oci_bind_by_name($stid, ":accname", $accname);
        if (isset($input['status'])) oci_bind_by_name($stid, ":status", $status);
        if (isset($input['remarks'])) oci_bind_by_name($stid, ":remarks", $remarks);
        if (isset($input['ptermday'])) oci_bind_by_name($stid, ":ptermday", $ptermday);
        if (isset($input['ccontact'])) oci_bind_by_name($stid, ":ccontact", $ccontact);
        if (isset($input['caddress'])) oci_bind_by_name($stid, ":caddress", $caddress);
        if (isset($input['ctype'])) oci_bind_by_name($stid, ":ctype", $ctype);
        if (isset($input['debit'])) oci_bind_by_name($stid, ":debit", $debit);
        if (isset($input['credit'])) oci_bind_by_name($stid, ":credit", $credit);
        if (isset($input['opdate'])) oci_bind_by_name($stid, ":opdate", $opdate);
        if (isset($input['ntn'])) oci_bind_by_name($stid, ":ntn", $ntn);
        if (isset($input['strn'])) oci_bind_by_name($stid, ":strn", $strn);
        if (isset($input['userid'])) oci_bind_by_name($stid, ":userid", $userid);
        if (isset($input['email'])) oci_bind_by_name($stid, ":email", $email);
        if (isset($input['area'])) oci_bind_by_name($stid, ":area", $area);
        if (isset($input['city'])) oci_bind_by_name($stid, ":city", $city);
        if (isset($input['cnic'])) oci_bind_by_name($stid, ":cnic", $cnic);
        
        if (oci_execute($stid, OCI_COMMIT_ON_SUCCESS)) {
            echo json_encode([
                "status" => "success",
                "message" => "Account updated",
                "accid" => $accid
            ]);
        } else {
            $e = oci_error($stid);
            http_response_code(500);
            echo json_encode(["status" => "error", "message" => $e['message']]);
        }
        break;
        
    case 'DELETE':
        // Delete account
        $accid = isset($input['accid']) ? intval($input['accid']) : 0;
        
        if ($accid <= 0) {
            http_response_code(400);
            echo json_encode(["status" => "fail", "message" => "Valid account ID is required"]);
            exit;
        }
        
        $sql = "DELETE FROM acc WHERE accid = :accid";
        $stid = oci_parse($conn, $sql);
        oci_bind_by_name($stid, ":accid", $accid);
        
        if (oci_execute($stid, OCI_COMMIT_ON_SUCCESS)) {
            echo json_encode([
                "status" => "success",
                "message" => "Account deleted",
                "accid" => $accid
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