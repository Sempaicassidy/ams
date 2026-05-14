<?php
$hostname= "localhost";
$username="root";
$password="";
$databasename="pmctemo";

$conn = mysqli_connect($hostname, $username, $password, $databasename);
if(!$conn) {
   die("connection failed:" . mysqli_connect_error());
}


define('BASE_URL', 'http://' . $_SERVER['HTTP_HOST'] . '/pmctemo');