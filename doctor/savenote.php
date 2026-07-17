<?php
session_start();
require('../db.php');

if (!isset($_SESSION['user_id'])) {
    header('Location: ../index.php');
    exit();
}	
echo $date=date("Y-m-d");
 if($_POST){	
	 echo $note=$_POST['Note-text'];
	echo $doctorid=$_SESSION['user_id'];
	echo $patientid=$_SESSION['patient_id'];
	echo $date=date("Y-m-d");
	
    
	$sql="INSERT INTO `notes`( `patient_id`, `doctor_id`, `note_date`, `note`)
	VALUES ('$patientid','$doctorid','$date','$note')";
    if (mysqli_query($conn, $sql)) {
		$_SESSION['message'] = "Note successfully added .";
	  echo'<script>window.history.go(-1);</script>';
	
  
    } else {
    echo "Error: " . $sql . "<br>" . mysqli_error($conn);
           }
 }else{
	 echo $date=date("Y-m-d");
 }
mysqli_close($conn);



?>