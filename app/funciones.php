<?php
// Archivo funciones.php comentado (comentarios breves sin alterar funcionalidad)

// Inicia y gestiona el archivo donde se almacenan usuarios.
$envFile = __DIR__ . '/.env';

function leerUsuarios() {
    global $envFile;
    $usuarios = [];

    // Crea el archivo si no existe
    if (!file_exists($envFile)) {
        file_put_contents($envFile, ""); 
    }

    // Lee el contenido y separa usuario=contraseña
    $contenido = file_get_contents($envFile);
    $pares = explode(';', trim($contenido));

    foreach ($pares as $par) {
        if (empty($par)) continue;
        list($user, $pass) = explode('=', $par);
        $usuarios[trim($user)] = trim($pass);
    }

    return $usuarios;
}

function guardarUsuarios($usuarios) {
    global $envFile;
    $linea = '';

    // Reconstruye el formato user=hash;
    foreach ($usuarios as $user => $hash) {
        $linea .= "$user=$hash;\n";
    }

    file_put_contents($envFile, $linea);
}

function registrarUsuario($usuario, $password) {
    $usuarios = leerUsuarios();

    // Evita duplicados
    if (isset($usuarios[$usuario])) {
        return "❌ El usuario '$usuario' ya existe.";
    }

    // Guarda credenciales usando hash seguro
    $hash = password_hash($password, PASSWORD_BCRYPT);
    $usuarios[$usuario] = $hash;
    guardarUsuarios($usuarios);

    $_SESSION["user"] = $usuario;
    return "✅ Usuario '$usuario' registrado correctamente.";
}

function iniciarSesion($usuario, $password) {
    $usuarios = leerUsuarios();

    // Verifica que exista
    if (!isset($usuarios[$usuario])) {
        return "❌ Usuario no encontrado.";
    }

    // Verifica contraseña
    if (password_verify($password, $usuarios[$usuario])) {
        $_SESSION["user"] = $usuario;
        return "✅ Sesión iniciada correctamente. Bienvenido, $usuario.";
    } else {
        return "❌ Contraseña incorrecta.";
    }
}

function cerrarSesion() {
    session_start();
    unset($_SESSION["user"]);
    session_destroy();

    // Redirige al index
    header("refresh:1;url=index.php");
    exit;
}

// Guarda el token en archivo JSON para uso posterior
function guardarToken($data) {
    file_put_contents("token.json", json_encode($data));
}

// Detecta el delimitador probable de una línea CSV
function detectarDelimitador($linea) {
    $candidatos = [";", "\t", ",", "|"];
    $mejor = ['delim' => ";", 'count' => 0];

    foreach ($candidatos as $d) {
        $c = count(str_getcsv($linea, $d));
        if ($c > $mejor['count']) {
            $mejor = ['delim' => $d, 'count' => $c];
        }
    }

    return $mejor['delim'];
}


// Carga token almacenado localmente
function cargarToken() {
    if (file_exists("token.json")) {
        return json_decode(file_get_contents("token.json"), true);
    }
    return null;
}

// Usa refresh token para generar un nuevo access token
function obtenerAccessTokenDesdeRefreshToken($refresh_token) {
    $client_id = "WK.ES.A3WebApi.44480.S";
    $client_secret = "ktNwW5fh9JPH2uwQhss6eH6cPD8vGX2a";
    $token_url = "https://login.wolterskluwer.eu/auth/core/connect/token";

    // Datos enviados a OAuth
    $data = [
        'grant_type' => 'refresh_token',
        'refresh_token' => $refresh_token,
        'client_id' => $client_id,
        'client_secret' => $client_secret,
    ];

    // Petición CURL estándar
    $options = [
        CURLOPT_URL => $token_url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => http_build_query($data),
        CURLOPT_HTTPHEADER => ['Content-Type: application/x-www-form-urlencoded'],
    ];

    $ch = curl_init();
    curl_setopt_array($ch, $options);
    $response = curl_exec($ch);
    $httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpcode !== 200) {
        echo "Error al refrescar token. Código HTTP $httpcode<br>";
        return null;
    }

    return json_decode($response, true);
}

// Obtiene un nuevo access token usando el código de autorización
function obtenerAccessToken($code = null) {
    $client_id = "WK.ES.A3WebApi.44480.S";
    $client_secret = "ktNwW5fh9JPH2uwQhss6eH6cPD8vGX2a";
    $redirect_uri = "https://spectoa3.atalaya.it:8088";
    $token_url = "https://login.wolterskluwer.eu/auth/core/connect/token";

    $data = [
        'grant_type' => 'authorization_code',
        'code' => $code,
        'redirect_uri' => $redirect_uri,
        'client_id' => $client_id,
        'client_secret' => $client_secret,
    ];

    $options = [
        CURLOPT_URL => $token_url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => http_build_query($data),
        CURLOPT_HTTPHEADER => ['Content-Type: application/x-www-form-urlencoded'],
    ];

    $ch = curl_init();
    curl_setopt_array($ch, $options);
    $response = curl_exec($ch);
    $httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpcode !== 200) {
        echo "Error al obtener token. Código HTTP $httpcode<br>";
        return null;
    }

    return json_decode($response, true);
}

// Consulta vacaciones de un empleado concreto
function obtenerVacacionesPorEmpleado($companyCode, $employeeCode, $access_token, $subscriptionKey, $pageNumber = 1, $pageSize = 20000, $apiVersion = "1.0") {
    $url = "https://a3api.wolterskluwer.es/Laboral/api/companies/{$companyCode}/employees/{$employeeCode}/absenteeisms/holidays?pageNumber={$pageNumber}&pageSize={$pageSize}";

    $headers = [
        "Authorization: Bearer {$access_token}",
        "Ocp-Apim-Subscription-Key: {$subscriptionKey}",
        "Content-Type: application/json",
        "api-version: {$apiVersion}"
    ];

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

    $response = curl_exec($ch);
    $httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpcode !== 200) {
        echo "❌ Error HTTP $httpcode al obtener vacaciones para empleado $employeeCode.<br>";
        echo "Respuesta: $response<br>";
        return [];
    }

    $data = json_decode($response, true);
    return is_array($data) ? $data : [];
}

// Obtiene una lista de empresas con un filtro aplicado
function obtenerEmpresasFiltradas($access_token, $subscriptionKey) {
    $pageNumber = 1;
    $pageSize = 999;
    $filter = urlencode("lastUpdate gt 2012-01-01");
    $orderBy = "companyCode";

    $url = "https://a3api.wolterskluwer.es/Laboral/api/companies"
         . "?pageNumber={$pageNumber}"
         . "&pageSize={$pageSize}"
         . "&filter={$filter}"
         . "&orderBy={$orderBy}";

    $headers = [
        "Authorization: Bearer {$access_token}",
        "Ocp-Apim-Subscription-Key: {$subscriptionKey}",
        "Content-Type: application/json"
    ];

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

    $response = curl_exec($ch);
    $httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpcode !== 200) {
        echo "Error HTTP $httpcode al obtener empresas filtradas.<br>";
        echo "Respuesta: $response<br>";
        echo '<script>
            setTimeout(function() {
                location.reload();
            }, 20); // espera 2 segundos antes de recargar
        </script>';
        return [];
    }

    return json_decode($response, true) ?: [];
}

function obtenerEmpresaPorCodigo($companyCode, $access_token, $subscriptionKey) {
    $empresas = obtenerEmpresasFiltradas($access_token, $subscriptionKey);

    foreach ($empresas as $empresa) {
        if (trim($empresa['companyCode']) == trim($companyCode)) {
            return $empresa;
        }

    }
    return null;
}

function cargarFestivos($rutaArchivo) {
    $festivos = [];

    if (!file_exists($rutaArchivo)) {
        die("El archivo de festivos no existe.");
    }

    $lineas = file($rutaArchivo);
    foreach ($lineas as $linea) {
        $linea = trim($linea);
        if (empty($linea) || str_starts_with($linea, "#")) continue;

        $partes = explode(" ", $linea);
        $fecha = $partes[0]; // Formato: YYYY-MM-DD
        $festivos[] = $fecha;
    }

    return $festivos;
}

// Obtiene la lista de empleados activos de una empresa específica
function obtenerEmpleadosEmpresa($companyCode, $access_token, $subscriptionKey) {
    $filter = urlencode("dropDate eq null");
    $orderBy = urlencode("employeeCode asc");
    $pageSize = 100; 
    $pageNumber = 1;
    $empleadosTotales = [];

    do {
        $url = "https://a3api.wolterskluwer.es/Laboral/api/companies/{$companyCode}/employees"
             . "?filter={$filter}&orderBy={$orderBy}&pageNumber={$pageNumber}&pageSize={$pageSize}";

        $headers = [
            "Authorization: Bearer {$access_token}",
            "Ocp-Apim-Subscription-Key: {$subscriptionKey}",
            "Content-Type: application/json"
        ];

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

        $response = curl_exec($ch);
        $httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpcode !== 200) {
            echo "Error HTTP $httpcode al obtener empleados (página $pageNumber).<br>";
            break;
        }

        $data = json_decode($response, true);
        if (!is_array($data) || empty($data)) break;

        $empleadosTotales = array_merge($empleadosTotales, $data);
        $cantidadObtenida = count($data);
        $pageNumber++;
    } while ($cantidadObtenida === $pageSize); // Si obtuviste menos, ya no hay más

    return $empleadosTotales;
}

// Función para comprobar si un día es festivo o fin de semana
function esFestivoOFinSemana(DateTime $fecha, array $festivos) {
    $fechaStr = $fecha->format('Y-m-d');
    $diaSemana = $fecha->format('N');

    return $diaSemana >= 6 || in_array($fechaStr, $festivos);
}

// Función para generar los días hábiles de vacaciones (lunes a viernes sin festivos)
function generarDiasVacaciones(DateTime $fechaInicio, $diasVacaciones, $festivos = []) {
    $dias = [];
    $fecha = clone $fechaInicio;
    $intentos = 0;
    $maxIntentos = 365; // límite de días que se pueden intentar generar (1 año)

    while (count($dias) < $diasVacaciones && $intentos < $maxIntentos) {
        if (!esFestivoOFinSemana($fecha, $festivos)) {
            $dias[] = $fecha->format('Y-m-d');
        }
        $fecha->modify('+1 day');
        $intentos++;
    }

    if (count($dias) < $diasVacaciones) {
        error_log("Advertencia: No se pudieron generar los {$diasVacaciones} días hábiles desde {$fechaInicio->format('Y-m-d')}");
    }

    return $dias;
}

// Función para construir JSON con períodos de vacaciones de lunes a viernes consecutivos
function construirJSONVacaciones($vacacionesDias, $employeeID, $festivos = []) {
    $jsonVacaciones = [];
    $periodoInicio = null;
    $periodoFin = null;

    foreach ($vacacionesDias as $index => $diaStr) {
        $dia = DateTime::createFromFormat('Y-m-d', $diaStr);
        $errs = DateTime::getLastErrors();
        if ($dia === false || !empty($errs['warning_count']) || !empty($errs['error_count'])) {
            // Fallback: intentar parse genérico
            $dia = parseFecha($diaStr);
            if ($dia === false) {
                error_log("Fecha de día de vacaciones inválida: '$diaStr' (se ignora)");
                continue;
            }
        }

        if ($periodoInicio === null) {
            $periodoInicio = $dia;
            $periodoFin = $dia;
        } else {
            // Calcular diferencia en días entre periodoFin y dia actual
            $interval = $periodoFin->diff($dia);
            $diasDiferencia = (int)$interval->format('%a');

            // Contar si los días entre periodoFin y dia son solo festivos o fines de semana
            $fechaIntermedia = clone $periodoFin;
            $puenteValido = true;

            for ($i = 1; $i < $diasDiferencia; $i++) {
                $tempFecha = clone $periodoFin;
                $tempFecha->modify("+$i day");
                if (!esFestivoOFinSemana($tempFecha, $festivos)) {
                    $puenteValido = false;
                    break;
                }
            }

            if ($diasDiferencia == 1 || $puenteValido) {
                $periodoFin = $dia;
            } else {
                $jsonVacaciones[] = [
                    "absenteeismID" => uniqid('', true),
                    "startDate" => $periodoInicio->format('Y-m-d') . "T00:00:00.0000000+00:00",
                    "endDate" => $periodoFin->format('Y-m-d') . "T00:00:00.0000000+00:00",
                    "indLessThanOneDay" => false,
                    "percentageDayAbsenteeisms" => 100
                ];
                $periodoInicio = $dia;
                $periodoFin = $dia;
            }
        }
    }

    if ($periodoInicio !== null) {
        $jsonVacaciones[] = [
            "absenteeismID" => uniqid('', true),
            "startDate" => $periodoInicio->format('Y-m-d') . "T00:00:00.0000000+00:00",
            "endDate" => $periodoFin->format('Y-m-d') . "T00:00:00.0000000+00:00",
            "indLessThanOneDay" => false,
            "percentageDayAbsenteeisms" => 100
        ];
    }

    return $jsonVacaciones;
}

function crearVacacionesEmpleadoDesdeJson($vacacionesTotales, $access_token, $subscriptionKey) {
    
    foreach ($vacacionesTotales as $companyCode => $empresaData) {
        foreach ($empresaData['employees'] as $employeeCode => $datosEmpleado) {
            $vacaciones = $datosEmpleado['vacations'];

            foreach ($vacaciones as $vacacion) {
                // Preparamos el payload tal cual está en el array
                $payload = [
                    "absenteeismID" => $vacacion['absenteeismID'],
                    "startDate" => $vacacion['startDate'],
                    "endDate" => $vacacion['endDate'],
                    "indLessThanOneDay" => $vacacion['indLessThanOneDay'] ?? false,
                    "percentageDayAbsenteeisms" => $vacacion['percentageDayAbsenteeisms'] ?? 100
                ];

                $url = "https://api.ewincloud.com/a3innuva/api/companies/$companyCode/employees/$employeeCode/absenteeisms/holidays";

                $headers = [
                    "Authorization: Bearer $access_token",
                    "Ocp-Apim-Subscription-Key: $subscriptionKey",
                    "Content-Type: application/json",
                    "api-version: 1"
                ];

                $ch = curl_init($url);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_POST, true);
                curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
                curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

                $response = curl_exec($ch);
                $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

                if (curl_errno($ch)) {
                    continue;
                } elseif ($httpCode >= 200 && $httpCode < 300) {
                    echo "✅ Vacaciones registradas para {$datosEmpleado['name']} ($employeeCode)<br>";
                } else {
                    echo "❌ Error $httpCode al crear vacaciones para {$datosEmpleado['name']} ($employeeCode): $response<br>";
                }

                curl_close($ch);
            }
        }
    }
}

function limpiarCadena(string $s): string {
    // elimina BOM y caracteres invisibles
    $s = trim($s);
    $s = preg_replace('/[\x00-\x1F\x7F\xA0\x{FEFF}]/u', '', $s);
    return $s;
}

function parseFecha($fechaStr) {
    $fechaStr = trim(str_replace(['.', '-'], '/', $fechaStr));
    $fecha = DateTime::createFromFormat('d/m/y', $fechaStr)
        ?: DateTime::createFromFormat('d/m/Y', $fechaStr);
    return $fecha ?: false;
}

function obtenerPrimerLunesDelMes($mes, $año) {
    $fecha = new DateTime("$año-$mes-01");
    while ($fecha->format('N') != 1) { // 1 = lunes
        $fecha->modify('+1 day');
    }
    return $fecha;
}

function construirPeriodosVacacionesDesdeFechas($fechasEmpleado, $festivos, $mesSeleccionado, $añoActual) {
    if (empty($fechasEmpleado)) return [];

    $inicioMes = obtenerPrimerLunesDelMes($mesSeleccionado, $añoActual);
    if (!$inicioMes) {
        error_log("⚠️ No se pudo calcular el primer lunes del mes $mesSeleccionado-$añoActual");
        return [];
    }

    // 1️⃣ Agrupar por periodo según el CSV
    $periodosCSV = [];
    foreach ($fechasEmpleado as $fila) {
        if (is_array($fila)) {
            $periodo = trim(end($fila)); // Última columna si hay varias
            $fechaStr = reset($fila);    // Primer valor del array como fecha
        } else {
            $periodo = 0;                // Sin columna de periodo → asignar 0
            $fechaStr = trim($fila);     // Valor directo
        }

        // Si la fecha es válida, la guardamos
        if ($fechaStr !== '') {
            $periodosCSV[$periodo][] = $fechaStr;
        }
    }


    // 2️⃣ Generar periodos de vacaciones consecutivos
    $periodos = [];
    $fechaActual = clone $inicioMes;

    foreach ($periodosCSV as $numPeriodo => $fechasPeriodo) {
        $diasPeriodo = count($fechasPeriodo);
        if ($diasPeriodo === 0) continue;

        $inicio = clone $fechaActual;
        $fin = clone $fechaActual;
        if ($diasPeriodo > 1) {
            $fin->modify('+' . ($diasPeriodo - 1) . ' day');
        }

        $periodos[] = [
            "absenteeismID" => uniqid('', true),
            "startDate" => $inicio->format('Y-m-d\T00:00:00.0000000+00:00'),
            "endDate" => $fin->format('Y-m-d\T00:00:00.0000000+00:00'),
            "indLessThanOneDay" => false,
            "percentageDayAbsenteeisms" => 100
        ];

        $fechaActual = clone $fin;
        $fechaActual->modify('+1 day');
    }

    return $periodos;
}

function enviarVacacionesA3Innuva($vacacionesTotales, $access_token, $subscriptionKey) {
    foreach ($vacacionesTotales as $companyCode => $empresaData) {
        echo "<h3 style='color:#0066cc;'>Procesando empresa: {$empresaData['companyName']} ($companyCode)</h3>";

        if(empty($empresaData['employees'])) continue;

        foreach ($empresaData['employees'] as $employeeCode => $empleadoData) {
            $nombre = htmlspecialchars($empleadoData['name']);
            $vacaciones = $empleadoData['vacations'];

            foreach($vacaciones as $vac) {
                $payload = [
                    "absenteeismID" => $vac['absenteeismID'],
                    "startDate" => $vac['startDate'],
                    "endDate" => $vac['endDate'],
                    "percentageDayAbsenteeisms" => $vac['percentageDayAbsenteeisms'] ?? 100
                ];

                $url = "https://a3api.wolterskluwer.es/Laboral/api/companies/{$companyCode}/employees/{$employeeCode}/absenteeisms/holidays";

                $headers = [
                    "Authorization: Bearer $access_token",
                    "Ocp-Apim-Subscription-Key: $subscriptionKey",
                    "Content-Type: application/json",
                    "api-version: 1"
                ];

                $ch = curl_init($url);
                curl_setopt_array($ch, [
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_POST => true,
                    CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE),
                    CURLOPT_HTTPHEADER => $headers,
                    CURLOPT_TIMEOUT => 20
                ]);

                $response = curl_exec($ch);
                $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                $curlError = curl_error($ch);
                curl_close($ch);

                if($curlError) {
                    echo "<p style='color:red;'>❌ Error de conexión con $nombre ($employeeCode): $curlError</p>";
                    continue;
                }

                if($httpCode >= 200 && $httpCode < 300) {
                    echo "<p style='color:green;'>✅ Vacaciones creadas para <strong>$nombre</strong> ($employeeCode) del {$vac['startDate']} al {$vac['endDate']}</p>";
                } else {
                    echo "<p style='color:red;'>❌ Error $httpCode al crear vacaciones para <strong>$nombre</strong> ($employeeCode).<br><small>$response</small></p>";
                }
            }
        }
    }
}