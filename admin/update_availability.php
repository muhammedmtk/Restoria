<?php
include('inc/connection.php');

if (isset($_POST['item_id']) && isset($_POST['availability'])) {
    $id = intval($_POST['item_id']);
    $status = intval($_POST['availability']);

    $query = "UPDATE menu_items SET is_available = $status WHERE item_id = $id";
    mysqli_query($conn, $query);
}
?>
