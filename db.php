<?php
$conn=mysqli_connect("localhost","root","","finalproject17");//create connection
date_default_timezone_set('Africa/Addis_Ababa');

if(!$conn){
	echo "database is not connected";
}

?>