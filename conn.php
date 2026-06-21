<?php
$conn = oci_connect("pos", "pos", "//localhost/xe");

if (!$conn) {
    $e = oci_error();
    die("Database connection failed: " . $e['message']);
}
?>
