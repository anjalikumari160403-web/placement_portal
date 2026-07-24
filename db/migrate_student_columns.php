<?php
/**
 * Migration script: Adds course, registration_date, and application_status columns
 * to student_users table if they don't already exist.
 * 
 * Run this once, or it's called automatically from the dashboard.
 */
include('db_connect.php');

$columns_to_add = [
    'course' => "ALTER TABLE student_users ADD COLUMN course VARCHAR(255) DEFAULT NULL",
    'registration_date' => "ALTER TABLE student_users ADD COLUMN registration_date DATETIME DEFAULT CURRENT_TIMESTAMP",
    'application_status' => "ALTER TABLE student_users ADD COLUMN application_status ENUM('Pending', 'Approved', 'Rejected') DEFAULT 'Pending'"
];

$results = [];

foreach($columns_to_add as $column => $sql) {
    // Check if column exists
    $check = $conn->query("SHOW COLUMNS FROM student_users LIKE '$column'");
    if($check && $check->num_rows == 0) {
        if($conn->query($sql)) {
            $results[] = "✅ Added column: $column";
        } else {
            $results[] = "❌ Failed to add column $column: " . $conn->error;
        }
    } else {
        $results[] = "ℹ️ Column already exists: $column";
    }
}

// If run directly, show results
if(basename($_SERVER['SCRIPT_FILENAME']) === 'migrate_student_columns.php') {
    echo "<h2>Migration Results</h2>";
    foreach($results as $r) {
        echo "<p>$r</p>";
    }
}

return $results;
?>
