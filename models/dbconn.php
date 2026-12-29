<?php 

function connect() {
	$conn = mysqli_connect("localhost", "root", "", "pharmacy");
	if (!$conn) {
	  die("Connection failed: " . mysqli_connect_error());
	}
	if (!mysqli_set_charset($conn, "utf8mb4")) {
		die("Could not set the database character set: " . mysqli_error($conn));
	}
	return $conn;
}

?>