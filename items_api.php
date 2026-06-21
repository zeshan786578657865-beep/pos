<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");
header("Content-Type: application/json; charset=UTF-8");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit(); }

include 'conn.php';

$method = $_SERVER['REQUEST_METHOD'];
$input = json_decode(file_get_contents('php://input'), true);

switch ($method) {
   case 'GET':
    $sql = "SELECT
    i.itemcode,
    i.barcode,
    i.description,
    i.category       AS category_id,
    c.cname          AS category,
    i.subcategory    AS subcategory_id,
    sc.cname         AS subcategory,
    i.brand          AS brand_id,
    b.bname          AS brand,
    i.unit_id,
    u.cname          AS unit_name,
    i.cost_price,
    i.selling_price,
    i.discount_price,
    i.wholesale_price,
    i.min_stock_level,
    i.opening,
    i.reorder_level,
    i.image_path,
    i.is_active,
    i.remarks,
    i.created_by,
    i.created_at,
    i.updated_by,
    i.updated_at
FROM items i,
     category c,
     subcategory sc,
     brand b,
     uom u
WHERE i.category    = c.cid(+)
  AND i.subcategory = sc.cid(+)
  AND i.brand       = b.bid(+)
  AND i.unit_id     = u.cid(+)
ORDER BY i.itemcode DESC";

    $stid = oci_parse($conn, $sql);
    oci_execute($stid);

    $items = [];
    while ($r = oci_fetch_assoc($stid)) {
        $items[] = [
            "itemcode"        => (int)$r['ITEMCODE'],
            "barcode"         => $r['BARCODE'],
            "description"     => $r['DESCRIPTION'],
            
            "category_id"     => (int)$r['CATEGORY_ID'],
            "category"        => $r['CATEGORY'],
            
            "subcategory_id"  => (int)$r['SUBCATEGORY_ID'],
            "subcategory"     => $r['SUBCATEGORY'],
            
            "brand_id"        => (int)$r['BRAND_ID'],
            "brand"           => $r['BRAND'],
            
            "unit_id"         => (int)$r['UNIT_ID'],
            "unit_name"       => $r['UNIT_NAME'],

            "cost_price"      => (float)$r['COST_PRICE'],
            "selling_price"   => (float)$r['SELLING_PRICE'],
            "discount_price"  => (float)$r['DISCOUNT_PRICE'],
            "wholesale_price" => (float)$r['WHOLESALE_PRICE'],
            "min_stock_level" => (float)$r['MIN_STOCK_LEVEL'],
            "opening"         => (float)$r['OPENING'],
            "reorder_level"   => (float)$r['REORDER_LEVEL'],

            "is_active"       => $r['IS_ACTIVE'],
            "remarks"         => $r['REMARKS'],
            "image_path"      => $r['IMAGE_PATH'],

            "created_by"      => (int)$r['CREATED_BY'],
            "created_at"      => $r['CREATED_AT'],
            "updated_by"      => (int)$r['UPDATED_BY'],
            "updated_at"      => $r['UPDATED_AT']
        ];
    }
    echo json_encode(["status" => "success", "data" => $items]);
    break;


    case 'POST':
        $getId = oci_parse($conn, "SELECT NVL(MAX(itemcode),0)+1 AS NEW_ID FROM items");
        oci_execute($getId);
        $newRow = oci_fetch_assoc($getId);
        $newId = (int)$newRow['NEW_ID'];

        $sql = "INSERT INTO items (
                    itemcode, barcode, description, category, subcategory, brand, unit_id,
                    cost_price, selling_price, discount_price, wholesale_price,
                    min_stock_level, opening, reorder_level, is_active,
                    remarks,image_path, created_by, created_at
                ) VALUES (
                    :itemcode, :barcode, :description, :category, :subcategory, :brand, :unit_id,
                    :cost_price, :selling_price, :discount_price, :wholesale_price,
                    :min_stock_level, :opening, :reorder_level, :is_active,
                    :remarks,:image_path, :created_by, SYSTIMESTAMP
                )";
        $stid = oci_parse($conn, $sql);

        oci_bind_by_name($stid, ":itemcode", $newId);
        oci_bind_by_name($stid, ":barcode",        $input['barcode']);
        oci_bind_by_name($stid, ":description",    $input['description']);

        $category    = !empty($input['category']) ? (int)$input['category'] : null;
        $subcategory = !empty($input['subcategory']) ? (int)$input['subcategory'] : null;
        $brand       = !empty($input['brand']) ? (int)$input['brand'] : null;
        $unit_id     = !empty($input['unit_id']) ? (int)$input['unit_id'] : null;
        oci_bind_by_name($stid, ":category",    $category);
        oci_bind_by_name($stid, ":subcategory", $subcategory);
        oci_bind_by_name($stid, ":brand",       $brand);
        oci_bind_by_name($stid, ":unit_id",     $unit_id);

        $cost_price      = isset($input['cost_price']) ? (float)$input['cost_price'] : null;
        $selling_price   = isset($input['selling_price']) ? (float)$input['selling_price'] : null;
        $discount_price  = isset($input['discount_price']) ? (float)$input['discount_price'] : null;
        $wholesale_price = isset($input['wholesale_price']) ? (float)$input['wholesale_price'] : null;
        $min_stock_level = isset($input['min_stock_level']) ? (float)$input['min_stock_level'] : null;
        $opening         = isset($input['opening']) ? (float)$input['opening'] : null;
        $reorder_level   = isset($input['reorder_level']) ? (float)$input['reorder_level'] : null;

        oci_bind_by_name($stid, ":cost_price",      $cost_price);
        oci_bind_by_name($stid, ":selling_price",   $selling_price);
        oci_bind_by_name($stid, ":discount_price",  $discount_price);
        oci_bind_by_name($stid, ":wholesale_price", $wholesale_price);
        oci_bind_by_name($stid, ":min_stock_level", $min_stock_level);
        oci_bind_by_name($stid, ":opening",         $opening);
        oci_bind_by_name($stid, ":reorder_level",   $reorder_level);

        $is_active  = $input['is_active'];
        $remarks    = $input['remarks'];
       $image_path = isset($input['image_path']) ? $input['image_path'] : null;
oci_bind_by_name($stid, ":image_path", $image_path);

        $created_by = isset($input['created_by']) ? (int)$input['created_by'] : null;

        oci_bind_by_name($stid, ":is_active",  $is_active);
        oci_bind_by_name($stid, ":remarks",    $remarks);
        oci_bind_by_name($stid, ":created_by", $created_by);

        if (oci_execute($stid, OCI_COMMIT_ON_SUCCESS)) {
            echo json_encode(["status" => "success", "message" => "Item created", "itemcode" => $newId]);
        } else {
            $e = oci_error($stid);
            http_response_code(500);
            echo json_encode(["status" => "error", "message" => "Create failed: ".$e['message']]);
        }
        break;

    case 'PUT':
        $itemcode = isset($input['itemcode']) ? (int)$input['itemcode'] : 0;
        if ($itemcode <= 0) {
            http_response_code(400);
            echo json_encode(["status" => "fail", "message" => "Invalid itemcode"]);
            exit;
        }

        $sql = "UPDATE items SET
                    barcode = :barcode,
                    description = :description,
                    category = :category,
                    subcategory = :subcategory,
                    brand = :brand,
                    unit_id = :unit_id,
                    cost_price = :cost_price,
                    selling_price = :selling_price,
                    discount_price = :discount_price,
                    wholesale_price = :wholesale_price,
                    min_stock_level = :min_stock_level,
                    opening = :opening,
                    reorder_level = :reorder_level,
                    is_active = :is_active,
                    remarks = :remarks,
                    image_path =:image_path,
                    updated_by = :updated_by,
                    updated_at = SYSTIMESTAMP
                WHERE itemcode = :itemcode";
        $stid = oci_parse($conn, $sql);

        oci_bind_by_name($stid, ":barcode",     $input['barcode']);
        oci_bind_by_name($stid, ":description", $input['description']);
        $category    = isset($input['category']) ? (int)$input['category'] : null;
        $subcategory = isset($input['subcategory']) ? (int)$input['subcategory'] : null;
        $brand       = isset($input['brand']) ? (int)$input['brand'] : null;
        $unit_id     = isset($input['unit_id']) ? (int)$input['unit_id'] : null;
        oci_bind_by_name($stid, ":category",    $category);
        oci_bind_by_name($stid, ":subcategory", $subcategory);
        oci_bind_by_name($stid, ":brand",       $brand);
        oci_bind_by_name($stid, ":unit_id",     $unit_id);

        $cost_price      = isset($input['cost_price']) ? (float)$input['cost_price'] : null;
        $selling_price   = isset($input['selling_price']) ? (float)$input['selling_price'] : null;
        $discount_price  = isset($input['discount_price']) ? (float)$input['discount_price'] : null;
        $wholesale_price = isset($input['wholesale_price']) ? (float)$input['wholesale_price'] : null;
        $min_stock_level = isset($input['min_stock_level']) ? (float)$input['min_stock_level'] : null;
        $opening         = isset($input['opening']) ? (float)$input['opening'] : null;
        $reorder_level   = isset($input['reorder_level']) ? (float)$input['reorder_level'] : null;

        oci_bind_by_name($stid, ":cost_price",      $cost_price);
        oci_bind_by_name($stid, ":selling_price",   $selling_price);
        oci_bind_by_name($stid, ":discount_price",  $discount_price);
        oci_bind_by_name($stid, ":wholesale_price", $wholesale_price);
        oci_bind_by_name($stid, ":min_stock_level", $min_stock_level);
        oci_bind_by_name($stid, ":opening",         $opening);
        oci_bind_by_name($stid, ":reorder_level",   $reorder_level);

        $is_active  = $input['is_active'];
        $remarks    = $input['remarks'];
        $image_path = isset($input['image_path']) ? $input['image_path'] : null;
        oci_bind_by_name($stid, ":image_path", $image_path);

        $updated_by = isset($input['updated_by']) ? (int)$input['updated_by'] : null;

        oci_bind_by_name($stid, ":is_active",  $is_active);
        oci_bind_by_name($stid, ":remarks",    $remarks);
        oci_bind_by_name($stid, ":updated_by", $updated_by);
        oci_bind_by_name($stid, ":itemcode",   $itemcode);

        if (oci_execute($stid, OCI_COMMIT_ON_SUCCESS)) {
            echo json_encode(["status" => "success", "message" => "Item updated", "itemcode" => $itemcode]);
        } else {
            $e = oci_error($stid);
            http_response_code(500);
            echo json_encode(["status" => "error", "message" => "Update failed: ".$e['message']]);
        }
        break;

    case 'DELETE':
        $itemcode = isset($input['itemcode']) ? (int)$input['itemcode'] : 0;
        if ($itemcode <= 0) {
            http_response_code(400);
            echo json_encode(["status" => "fail", "message" => "Invalid itemcode"]);
            exit;
        }

        $sql = "DELETE FROM items WHERE itemcode = :itemcode";
        $stid = oci_parse($conn, $sql);
        oci_bind_by_name($stid, ":itemcode", $itemcode);

        if (oci_execute($stid, OCI_COMMIT_ON_SUCCESS)) {
            echo json_encode(["status" => "success", "message" => "Item deleted", "itemcode" => $itemcode]);
        } else {
            $e = oci_error($stid);
            http_response_code(500);
            echo json_encode(["status" => "error", "message" => "Delete failed: ".$e['message']]);
        }
        break;

    default:
        http_response_code(405);
        echo json_encode(["status" => "error", "message" => "Method not allowed"]);
}

oci_close($conn);
?>
