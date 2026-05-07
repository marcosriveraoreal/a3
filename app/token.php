<?php

$tokenData = cargarToken();

if ($tokenData && isset($tokenData["refresh_token"])) {
    // Si existe un refresh_token válido, se intenta refrescar
    $nuevoTokenData = obtenerAccessTokenDesdeRefreshToken($tokenData["refresh_token"]);
    if ($nuevoTokenData && isset($nuevoTokenData["access_token"])) {
        guardarToken($nuevoTokenData); // Se guarda el nuevo token
        $access_token = $nuevoTokenData["access_token"];
    } else {
        echo '<script>
            setTimeout(function() {
                location.reload();
            }, 20); // espera 2 segundos antes de recargar
        </script>';
        exit;
    }


} else {
    // Si no hay token guardado, se usa un código de autorización manual
    $code = "e30fa438dda27dd0e2c994d22eae197c0304924391feb5a9108ad4aea4cb5e17"; 
    $nuevoTokenData = obtenerAccessToken($code);
    if ($nuevoTokenData && isset($nuevoTokenData["access_token"])) {
        guardarToken($nuevoTokenData);
        $access_token = $nuevoTokenData["access_token"];
    } else {
        echo "No se pudo obtener el token inicial.<br>";
        exit;
    }
}

?>