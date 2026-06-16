<?php
session_start();
$folder = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\');
$sistem = 'http://'.$_SERVER['HTTP_HOST'].$folder;
if (isset($_SESSION['user_id'])) { header("Location: $sistem/home"); }
else { header("Location: $sistem/signin"); }
exit;
