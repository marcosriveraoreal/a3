<?php

include("funciones.php");
include("token.php");

$subscriptionKey = "k5vvbn77bhu6uewx2ty5fq74xat3e4to";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'procesar') {
    $companyCodeSeleccionado = $_POST['empresa'] ?? null;
    if (!$companyCodeSeleccionado) {
        die("No se ha seleccionado una empresa.");
    }

    $vacacionesTotales = json_decode($_POST['json_vacaciones'] ?? '', true);
    if (!$vacacionesTotales) {
        die("No se encontró el JSON de vacaciones para procesar.");
    }

    echo "<h2 style='text-align:center;'>Procesando vacaciones...</h2>";
    enviarVacacionesA3Innuva($vacacionesTotales, $access_token, $subscriptionKey);
    exit;
}

$festivos = cargarFestivos("festivos_espana.conf");

$companyCodeSeleccionado = $_POST['empresa'] ?? null;
if (!$companyCodeSeleccionado) {
    die("No se ha seleccionado una empresa.");
}


$empresa = obtenerEmpresaPorCodigo($companyCodeSeleccionado, $access_token, $subscriptionKey);
if (!$empresa) {
    die("No se encontró la empresa seleccionada.");
    echo '<script>
            setTimeout(function() {
                location.reload();
            }, 20); 
        </script>';
}
$companyName = $empresa['companyName'];

// 🔹 Contador: total empleados en CSV
$totalCsv = 0;

if (!isset($_FILES['archivo']) || $_FILES['archivo']['error'] !== UPLOAD_ERR_OK) {
    die("Error al subir el archivo CSV.");
}

$archivoTmp = $_FILES['archivo']['tmp_name'];
$firstLine = fgets(fopen($archivoTmp, "r"));
$delim = detectarDelimitador($firstLine);
$empleadosCsv = [];

$empleadosCsv = [];

if (($handle = fopen($archivoTmp, "r")) !== false) {
    $headers = fgetcsv($handle, 1000, $delim);
    if (!$headers) {
        die("El CSV no tiene cabecera válida.");
    }

    // Mapeo de columnas
    $map = [];
    foreach ($headers as $i => $col) {
        $col = trim(mb_strtolower($col));
        if ($col === "dni") $map['DNI'] = $i;
        if ($col === "apellidos") $map['apellidos'] = $i;
        if ($col === "nombre") $map['nombre'] = $i;
        if ($col === "vacaciones") $map['vacaciones'] = $i; // columna con “1” o “-”
        if ($col === "fecha") $map['fecha'] = $i;
        if ($col === "departamento") $map['departamento'] = $i;
        if ($col === "calendario") $map['calendario'] = $i;
    }

    while (($row = fgetcsv($handle, 1000, $delim)) !== false) {
        if (count($row) < count($headers)) continue;

        $dni = trim($row[$map['DNI']] ?? '');
        $fecha = trim($row[$map['fecha']] ?? '');
        $vacFlag = trim($row[$map['vacaciones']] ?? '');

        // Solo guardar si tiene DNI, fecha válida y vacaciones = "1"
        if ($dni === '' || $fecha === '' || $vacFlag !== '1') continue;

        $nombre = trim(($row[$map['apellidos']] ?? '') . ' ' . ($row[$map['nombre']] ?? ''));

        if (!isset($empleadosCsv[$dni])) {
            $empleadosCsv[$dni] = [
                'nif' => $dni,
                'nombre' => $nombre,
                'fechas' => []
            ];
        }

        $empleadosCsv[$dni]['fechas'][] = $fecha;
    }
    fclose($handle);
} else {
    die("No se pudo leer el archivo CSV.");
}

// 🔹 Contador: empleados en empresa (API)
$empleados = obtenerEmpleadosEmpresa($companyCodeSeleccionado, $access_token, $subscriptionKey);
$totalEmpresa = count($empleados);

if ($totalEmpresa === 0) {
    die("No se encontraron empleados para la empresa seleccionada.");
}

// 🔹 Contador: empleados a actualizar
$totalActualizar = 0;

$vacacionesTotales = [];
$totalActualizar = 0;

$mes = (int)$_POST['mes'];
$añoActual = (int)date('Y');

foreach ($empleados as $empleado) {
    $employeeCode = $empleado['employeeCode'] ?? null;
    $nombreApi = $empleado['completeName'] ?? 'N/A';
    $nif = $empleado['identifierNumber'] ?? null;

    if (!$employeeCode || !$nif) continue;
    if (!isset($empleadosCsv[$nif])) continue;

    $fechasEmpleado = $empleadosCsv[$nif]['fechas'];
    if (empty($fechasEmpleado)) continue;

    // 🔹 Construimos los periodos de vacaciones a partir del CSV y el mes elegido
    $jsonVacacionesEmpleado = construirPeriodosVacacionesDesdeFechas($fechasEmpleado, $festivos, $mes, $añoActual);

    $fechasOriginalesEmpleado = $fechasEmpleado;

    $vacacionesTotales[$companyCodeSeleccionado]['companyName'] = $companyName;
    $vacacionesTotales[$companyCodeSeleccionado]['employees'][$employeeCode] = [
        "name" => $nombreApi,
        "nif" => $nif,
        "vacations" => $jsonVacacionesEmpleado,
        "original_dates" => $fechasOriginalesEmpleado // 👈 NUEVO
    ];  

    $totalActualizar++;
}

// 🔹 Crear vacaciones en la API
crearVacacionesEmpleadoDesdeJson($vacacionesTotales, $access_token, $subscriptionKey);



// 🔹 Botón Volver (esquina superior izquierda)
echo "
<div style='position:fixed; top:20px; left:20px;'>
    <button onclick='history.back()' 
        style='background-color:#007bff; color:white; border:none; padding:8px 16px; 
               border-radius:5px; cursor:pointer; font-family:Arial, sans-serif;'>
        ⬅ Volver
    </button>
</div>
";

// 🔹 Mostrar resumen en tabla horizontal
echo "<h2 style='text-align:center; font-family:Arial, sans-serif;'>Resumen</h2>";

echo "<table border='1' cellspacing='0' cellpadding='8' 
        style='border-collapse:collapse; width:70%; margin:auto; font-family:Arial, sans-serif; text-align:center;'>
        <tr style='background-color:#efefef;'>
            <th>Empleados en CSV</th>
            <th>Empleados en la empresa</th>
            <th>Empleados a actualizar</th>
        </tr>
        <tr>
            <td><strong>" . count($empleadosCsv) . "</strong></td>
            <td><strong>$totalEmpresa</strong></td>
            <td><strong>$totalActualizar</strong></td>
        </tr>
    </table>
    <br>";

// 🔹 Mostrar JSON bonito
echo "<h2 style='text-align:center; font-family:Arial, sans-serif;'>Detalle de Vacaciones Generadas</h2>";

foreach ($vacacionesTotales as $codigoEmpresa => $dataEmpresa) {
    echo "<h3 style='text-align:center; font-family:Arial, sans-serif; margin-bottom:10px;'>
            Empresa: {$dataEmpresa['companyName']} ({$codigoEmpresa})
          </h3>";

    // 🔹 Botón Procesar debajo del título de la empresa
    echo "<div style='text-align:center; margin-bottom:15px;'>
        <form method='POST'>
            <input type='hidden' name='accion' value='procesar'>
            <input type='hidden' name='empresa' value='$companyCodeSeleccionado'>
            <input type='hidden' name='json_vacaciones' value='" . htmlspecialchars(json_encode($vacacionesTotales, JSON_UNESCAPED_UNICODE)) . "'>
            <button type='submit' 
                style='background-color:#28a745; color:white; border:none; padding:8px 18px; 
                       border-radius:5px; cursor:pointer; font-family:Arial, sans-serif; font-size:14px;'>
                ⚙️ Procesar
            </button>
        </form>
      </div>";



    if (!isset($dataEmpresa['employees']) || empty($dataEmpresa['employees'])) {
        echo "<p style='color:gray; text-align:center;'>No hay empleados con vacaciones para esta empresa.</p>";
        continue;
    }

    echo "<table border='1' cellspacing='0' cellpadding='5' 
            style='border-collapse: collapse; width:70%; margin:auto; text-align:left; font-family:Arial, sans-serif;'>";
        echo "<tr style='background-color:#efefef; text-align:center;'>
            <th>Empleado</th>
            <th>NIF</th>
            <th>Nº de dias</th>
            <th>Fechas Originales (CSV)</th>
            <th>Periodo de Vacaciones Generado</th>
        </tr>";


    foreach ($dataEmpresa['employees'] as $codigoEmpleado => $empleadoData) {
    echo "<tr>";
    echo "<td style='width:25%;'><strong>{$empleadoData['name']}</strong></td>";
    echo "<td style='width:15%;'>{$empleadoData['nif']}</td>";

    // Calcular total de días de vacaciones
$totalDias = 0;
if (!empty($empleadoData['vacations'])) {
    foreach ($empleadoData['vacations'] as $vac) {
        $dias = (strtotime($vac['endDate']) - strtotime($vac['startDate'])) / 86400 + 1;
        $totalDias += $dias;
    }
}

    // Columna con total de días

    $totalDias = 0;
    if (!empty($empleadoData['vacations'])) {
        foreach ($empleadoData['vacations'] as $vac) {
            $dias = (strtotime($vac['endDate']) - strtotime($vac['startDate'])) / 86400 + 1;
            $totalDias += $dias;
        }
    }

    echo "<td style='width:10%; text-align:center; font-weight:bold;'>";
    echo $totalDias > 0 ? $totalDias . " días" : "<em>0</em>";
    echo "</td>";


    // Columna: Fechas originales
    echo "<td style='width:30%;'>";
    if (!empty($empleadoData['original_dates'])) {
        $fechasFormateadas = [];

        foreach ($empleadoData['original_dates'] as $fechaOriginal) {
            // Detectar si el año tiene 2 o 4 dígitos
            if (preg_match('/\d{1,2}\/\d{1,2}\/\d{4}/', $fechaOriginal)) {
                $formatoEntrada = 'm/d/Y';
            } else {
                $formatoEntrada = 'm/d/y';
            }

            // Convertir la fecha al formato d/m/Y
            $fechaObj = date_create_from_format($formatoEntrada, $fechaOriginal);
            if ($fechaObj) {
                $fechasFormateadas[] = date_format($fechaObj, 'd/m/Y');
            } else {
                $fechasFormateadas[] = htmlspecialchars($fechaOriginal);
            }
        }

        // Unir las fechas con coma y espacio
        echo "<strong>" . implode(' - ', $fechasFormateadas) . "</strong>";
    } else {
        echo "<em>Sin fechas CSV</em>";
    }
    echo "</td>";

    // Columna: Periodos generados
    echo "<td style='width:30%;'>";
    if (!empty($empleadoData['vacations'])) {
        echo "<ul style='margin:0; padding-left:15px;'>";
        foreach ($empleadoData['vacations'] as $vac) {
            $inicio = date("d/m/Y", strtotime($vac['startDate']));
            $fin = date("d/m/Y", strtotime($vac['endDate']));
            echo "<li>Del <strong>$inicio</strong> al <strong>$fin</strong></li>";
        }
        echo "</ul>";
    } else {
        echo "<em>Sin periodos generados</em>";
    }
    echo "</td>";

    echo "</tr>";
}

    echo "</table><br>";
}

// 🔹 Mostrar JSON completo formateado (para copia o depuración)
echo "<h2 style='text-align:center; font-family:Arial, sans-serif;'>JSON Generado</h2>";
echo "<pre style='background:#f7f7f7; padding:10px; border:1px solid #ccc; border-radius:8px; width:70%; margin:auto; overflow-x:auto;'>";
echo htmlspecialchars(json_encode($vacacionesTotales, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
echo "</pre>";


?>