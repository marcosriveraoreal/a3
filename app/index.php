<?php
session_start();


if (isset($_SESSION["user"])) {
    // Panel de archivo
    include("panel.php");

}
else{
    // Formulario de login
    include("login.php");

}

?>
