<?php
require_once '../includes/db.php';
require_once '../includes/auth.php';
requireAdmin();

if (isset($_POST['export_csv'])) {
    $filename = "lost_found_report_" . date('Y-m-d_H-i') . ".csv";
    
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    
    $output = fopen('php://output', 'w');
    
    // Header Row
    fputcsv($output, ['ID', 'Type', 'Title', 'Category', 'Location', 'Status', 'Date Reported', 'User ID']);
    
    // Lost Items
    $lost_query = "SELECT item_id, 'lost' as type, title, category, location, status, created_at, user_id FROM lost_items";
    $result = mysqli_query($conn, $lost_query);
    while ($row = mysqli_fetch_assoc($result)) {
        fputcsv($output, $row);
    }
    
    // Found Items
    $found_query = "SELECT item_id, 'found' as type, title, category, location, status, created_at, user_id FROM found_items";
    $result = mysqli_query($conn, $found_query);
    while ($row = mysqli_fetch_assoc($result)) {
        fputcsv($output, $row);
    }
    
    fclose($output);
    exit();
}

header("Location: reports.php");
exit();
