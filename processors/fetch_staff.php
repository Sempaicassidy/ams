<?php
// processors/fetch_staff.php
// Exposes: $resultStaff (mysqli_result) listing users with robust full name and department name
// Assumes $conn (mysqli) is already included by the caller

$resultStaff = null;
if (isset($conn) && $conn instanceof mysqli) {
  $sqlStaff = "SELECT 
                  u.id,
                  COALESCE(
                    NULLIF(TRIM(CONCAT(COALESCE(u.firstname,''),' ',COALESCE(u.middlename,''),' ',COALESCE(u.lastname,''))), ''),
                    u.full_name, u.name, u.username, u.email, CONCAT('User#', u.id)
                  ) AS staff_name,
                  COALESCE(d.deptname, u.department) AS department
                FROM users u
                LEFT JOIN department d ON d.id = u.department
                ORDER BY staff_name ASC";
  $resultStaff = @mysqli_query($conn, $sqlStaff);
}
