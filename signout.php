<?php
session_start();
session_destroy();
$folder = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\');
$sistem = 'http://'.$_SERVER['HTTP_HOST'].$folder;
header("Location: $sistem/signin?success=logout");
exit;
