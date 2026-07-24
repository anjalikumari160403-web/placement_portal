<?php
include("../db/db_connect.php");

$jobs = mysqli_query($conn, "SELECT * FROM job");

while($row = mysqli_fetch_assoc($jobs)) {
    echo $row['job_title']." ";
    echo "<a href='apply.php?job_id=".$row['job_id']."'>Apply</a><br>";
}
?>
