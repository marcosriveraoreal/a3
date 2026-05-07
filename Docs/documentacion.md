# Documentación de Procesos - Integración API Wolters Kluwer (A3 Nomina)

## Índice

1. [Objetivo](#objetivo)  
2. [Despliegue](#despliege)  
3. [Autenticación y Tokens](#autenticación-y-tokens)  
   - [Proceso de Autenticación](#1-proceso-de-autenticación)  
   - [Estructura del token](#2-estructura-del-token)  
   - [Guardado de Tokens](#3-guardado-de-tokens)  
   - [Refresco del Token](#4-refresco-del-token)  
4. [Entrada de Datos](#entrada-de-datos)  
   - [Formato del Archivo CSV](#formato-del-archivo-csv)  
   - [Obtener code](#obtener-code)  
5. [Llamadas (endpoints) a la API relacionadas](#llamadas-endpoints-a-la-api-relacionadas)  
   - [Ejemplos de uso](#ejemplos-de-uso)  
6. [Filtros](#filtros)  
   - [Expresiones comunes](#expresiones-comunes)  
   - [Expresiones lógicas](#expresiones-lógicas)  
   - [Expresiones con números](#expresiones-con-números)  
   - [Expresiones con textos](#expresiones-con-textos)  
   - [Operaciones con fechas](#operaciones-con-fechas)  
7. [Ordenación de Resultados](#ordenación-de-resultados)  
   - [Sintaxis general](#sintaxis-general)  
   - [Ejemplos](#ejemplos)   
8. [Funciones `Procesar.php`](#funciones-procesarphp)  
   - [_guardarToken_](#funcion-guardartoken)  
   - [_cargarToken_](#funcion-cargartoken)  
   - [_obtenerAccessToken_](#funcion-obteneraccesstoken)  
   - [_obtenerAccessTokenDesdeRefreshToken_](#funcion-obteneraccesstokendesderefreshtoken)  
   - [_obtenerVacacionesEmpleados_](#funcion-obtenervacacionesempleados)  
   - [_obtenerEmpresasFiltradas_](#funcion-obtenerempresasfiltradas)  
   - [_buscarPorCIF_](#funcion-buscarporcif)  
   - [_actualizarAusencia_](#funcion-actualizarausencia)  
9. [Funciones `index.php`](#funciones-indexphp)  
   - [Formulario](#formulario)  
   - [Funciones JavaScript](#funciones-javascript)  
     - [_Eventos: dragover, dragleave y drop_](#eventos-dragover-dragleave-y-drop)  
     - [_mostrarNombre_](#funcion-mostrarnombre)  
     - [_quitarArchivo_](#funcion-quitararchivo)  
     - [_verContenido_](#funcion-vercontenido)  
   - [Imágenes del Formulario](#imagenes-formulario)  
10. [Posibles Errores](#posibles-errores) 


## Objetivo

Gestionar los días de vacaciones de empleados mediante la API de A3 Wolters Kluwer, permitiendo:

- Autenticación OAuth2 con almacenamiento y refresco automático de tokens.
- Obtención y actualización de ausencias (vacaciones) por empleado.
- Lectura de datos desde archivo _CSV_.
- Aplicación de nuevos valores de días de vacaciones de forma dinámica.

---

## Despliege

Para desplegar los contendores docker de la app hay que:

1. Entrar en la carpeta principal de la app.
1. Instala docker y docker-compose en el sistema operativo.
1. Utiliza el comando `sudo docker-compose up --build`.

## Autenticación y Tokens

### 1. Proceso de Autenticación

La autenticación se realiza mediante OAuth2 con `authorization_code`.

- **Parámetros utilizados**:
  - `client_id`: provisto por WK
  - `client_secret`: provisto por WK
  - `redirect_uri`: URI registrada para el flujo de autorización
  - `code`: Código único recibido tras autorizar la app

### 2. Estructura del token

La respuestra dada al pedir el token esta en formato JSON con esta estructura:

```JSON
{
  "id_token": "string",
  "access_token": "string",
  "expires_in": number,
  "token_type": "string",
  "refresh_token": "string"
}
```

### 3. Guardado de Tokens

- Al recibir un `access_token` y `refresh_token`, estos se guardan automáticamente en un archivo `token.json`.
- Este archivo es usado para futuras peticiones, sin necesidad de volver a ingresar el `code`.

### 4. Refresco del Token

- Si el `access_token` ha caducado, se utiliza el `refresh_token` para obtener uno nuevo.
- Este proceso se realiza automáticamente sin intervención del usuario debido a la funcion _`obtenerAccessTokenDesdeRefreshToken`_.

  Ejemplo llamada de refresco de token

  ```PHP
    curl --location --request POST 'https://login.wolterskluwer.eu/auth/core/connect/token' \
    --header 'Content-Type: application/x-www-form-urlencoded' \
    --data-urlencode 'client_id=YOUR_CLIENT_ID' \
    --data-urlencode 'client_secret=YOUR_CLIENT_SECRET'
    --data-urlencode 'grant_type=refresh_token' \
    --data-urlencode 'refresh_token=YOUR_REFRESH_TOKEN' \
  ```

  Esta llamada devolvera un token con la misma estructura que el mencionado anteriormente
---

## Entrada de Datos

### Formato del Archivo CSV

El sistema acepta un archivo CSV con el siguiente formato (separado por `;`):

#### Ejemplo de datos CSV

| ID  |    NIF    |   Apellidos   |  Nombre | Dias |
| --- |   :---:   |     :---:     |  :---:  | :---:|
| 001 | 12345678A |  Pérez García |  Laura  |  15  |

#### Ejemplo de estructura CSV

```CSV
ID;NIF;APELLIDOS;NOMBRE;DIAS
001;12345678A;Pérez García;Laura;15
```

### Obtener code

Para obtener el code primero hay que utilizar este enlace.
Al utilizarlo nos pedira iniciar sesion.

```
https://login.wolterskluwer.eu/auth/core/connect/authorize?client_id=CLIENTE_OAUTH&response_type=code+id_token&response_mode=fragment&redirect_uri=https://spectoa3.atalaya.it:8088&scope=offline_access+openid+IDInfo+WK.ES.A3EquipoContex&state=abc&nonce=xyz
```
- Cambia el parametro `CLIENTE_OAUTH` por el cliente oauth que ha proporcionado _wolters kluwer_

- Crear archivo que recibira el code (en este caso https://spectoa3.atalaya.it:8088)

- Primero hay que solicitar el alta el enlace https://forms.office.com/pages/responsepage.aspx?id=kWzHivHn_0GonDVTstosF9LJZ4ctACBMskZ9JKMrGD5UQzNWT08yRFdOSTcxVU4yWU1DNEFGUEFDWi4u&route=shorturl

  > El enlace `https://spectoa3.atalaya.it:8088` ya esta dada de alta en la API.

- Con el code se saca el access_token y refresh_token, el refresh_token caduca cada 30 dias y el access_token caduca en 1 hora

---

## Llamadas (endpoints) a la API relacionadas

- Obtener lista de empresas: `GET https://api.a3innuva.com/Laboral/api/companies`

- Obtener los detalles de una ausencia por vacaciones específica de un empleado: `GET /api/companies/{CodigoEmpresa}/employees/{CodigoEmpleado}/absenteeisms/holidays/{CodigoAusencia}`

  > _El **CodigoAusencia** hace referencia al codigo de las vacaciones_

- Obtener lista de todas las ausencias por vacaciones de un empleado: `GET /api/companies/{CodigoEmpresa}/employees/{CodigoEmpleado}/absenteeisms/holidays`

- Actualizar un registro existente de ausencia por vacaciones: `PUT /api/companies/{CodigoEmpresa}/employees/{CodigoEmpleado}/absenteeisms/holidays`

### Ejemplos de uso

### GET _Lista de empresas `https://api.a3innuva.com/Laboral/api/companies`_

- Llamada:

    ``` PHP
  curl -X GET "https://api.a3innuva.com/Laboral/api/companies" \
    -H "Authorization: Bearer Access_Token" \
    -H "Ocp-Apim-Subscription-Key: Ejemplo" \
    -H "Content-Type: application/json"
    ```

- Estructura de la respuesta esperada:

    ``` JSON
   [
     {
       "companyCode": 100,
       "companyName": "EMPRESA TEST",
       "identifierNumber": "E2133833T",
       "lastUpdate": "2022-06-30T11:22:59.563Z"
     }
   ]
    ```


### GET _Vacaciones específicas `/api/companies/{CodigoEmpresa}/employees/{CodigoEmpleado}/absenteeisms/holidays/{CodigoAusencia}`_

- Llamada:

    ``` PHP
    curl -X GET https://api.tuempresa.com/api/companies/ABC123/employees/EMP456/absenteeisms/holidays/78910 \
      -H "Authorization: Bearer Access_token" \
      -H "Accept: application/json"
    ```

- Estructura de la respuesta esperada:

    ``` JSON
    {
      "absenteeismID": "78910",
      "employeeCode": "EMP456",
      "companyCode": "ABC123",
      "type": "Holiday",
      "startDate": "2025-08-01",
      "endDate": "2025-08-10",
      "reason": "Vacaciones de verano",
      "status": "Aprobado",
      "createdAt": "2025-06-01T09:00:00Z",
      "updatedAt": "2025-06-05T10:15:00Z"
    }
    ```

### GET _Ausencias por vacaciones de un empleado `/api/companies/{CodigoEmpresa}/employees/{CodigoEmpleado}/absenteeisms/holidays`_

- Llamada:

    ``` PHP
    curl -X GET https://api.tuempresa.com/api/companies/ABC123/employees/EMP456/absenteeisms/holidays \
      -H "Authorization: Bearer Access_Token" \
      -H "Accept: application/json"
    ```

- Estructura de la respuesta esperada:

    ``` JSON
    [
      {
        "absenteeismID": "78910",
        "startDate": "2025-08-01",
        "endDate": "2025-08-10",
        "reason": "Vacaciones de verano",
        "status": "Aprobado"
      },
      {
        "absenteeismID": "78911",
        "startDate": "2025-12-20",
        "endDate": "2026-01-02",
        "reason": "Vacaciones de Navidad",
        "status": "Pendiente"
      }
    ]
    ```

### PUT _`/api/companies/{CodigoEmpresa}/employees/{CodigoEmpleado}/absenteeisms/holidays`_

- Llamada:

    ``` PHP
    curl -X PUT https://api.tuempresa.com/api/companies/ABC123/employees/EMP456/absenteeisms/holidays \
      -H "Authorization: Bearer Access_Token" \
      -H "Content-Type: application/json" \
      -d '{
        "absenteeismID": "78910",
        "startDate": "2025-08-02",
        "endDate": "2025-08-12",
        "reason": "Cambio de fechas por ajustes personales",
        "status": "Aprobado"
      }'
    ```

- Estructura de la respuesta esperada:

    ``` JSON
    {
      "message": "Absence updated successfully",
      "absenteeism": {
        "absenteeismID": "78910",
        "startDate": "2025-08-02",
        "endDate": "2025-08-12",
        "reason": "Cambio de fechas por ajustes personales",
        "status": "Aprobado"
      }
    }
  ```

---

## Filtros

- ### Expresiones comunes

    | Expresión | Descripción | Ejemplo          | Resultado                                      |
    |-----------|-------------|------------------|------------------------------------------------|
    | eq        | Igual a     | ?filter=id eq 1  | Devuelve elementos con `id = 1`                |
    | ne        | No igual a  | ?filter=id ne 5  | Devuelve elementos con `id ≠ 5`                |

    **Ejemplos**  
    - Devuelve el empleado con `id` igual a `1`: _`GET https://api.ejemplo.com/empleados?filter=id eq 1`_  
    - Devuelve empleados que no pertenecen al departamento "**Ventas**": _`GET https://api.ejemplo.com/empleados?filter=departamento ne 'Ventas'`_

- ### Expresiones lógicas

    | Expresión | Descripción | Ejemplo                                   | Resultado                                                   |
    |-----------|-------------|-------------------------------------------|-------------------------------------------------------------|
    | and       | Y           | ?filter=id eq 1 and name eq 'jose'        | Ambos criterios deben cumplirse                             |
    | or        | O           | ?filter=id eq 1 or id eq 2                | Cualquiera de los dos criterios puede cumplirse             |
    | not       | No          | ?filter=not id eq 1                       | Se excluyen los elementos donde `id = 1`                    |

    **Ejemplos**  
    -  Devuelve empleados activos y del departamento "**IT**": _`GET https://api.ejemplo.com/empleados?filter=activo eq true and departamento eq 'IT'`_  
    -  Devuelve empleados que trabajan en **RRHH o Finanzas**: _`GET https://api.ejemplo.com/empleados?filter=departamento eq 'RRHH' or departamento eq 'Finanzas'`_  
    -  Devuelve empleados que **sí están activos**: _`GET https://api.ejemplo.com/empleados?filter=not activo eq false`_

- ### Expresiones con números

    | Expresión | Descripción      | Ejemplo                    |
    |-----------|------------------|----------------------------|
    | lt        | Menor que        | ?filter=id lt 5            |
    | gt        | Mayor que        | ?filter=id gt 5            |
    | ge        | Mayor o igual que| ?filter=id ge 5            |
    | le        | Menor o igual que| ?filter=id le 5            |

    Rango entre valores: `?filter=id gt 5 and id lt 10`

    **Ejemplos** 
    - Devuelve empleados con edad **menor** que 30: _`GET https://api.ejemplo.com/empleados?filter=edad lt 30`_
    - Devuelve empleados con salario **mayor** a 30.000: _`GET https://api.ejemplo.com/empleados?filter=salario gt 30000`_
    - Devuelve empleados con **5 o más** años de antigüedad: _`GET https://api.ejemplo.com/empleados?filter=antigüedad ge 5`_
    - Devuelve empleados con edades **entre** 26 y 34 años: _`GET https://api.ejemplo.com/empleados?filter=edad gt 25 and edad lt 35`_


- ### Expresiones con textos

  | Expresión   | Descripción    | Ejemplo                                       |
  |-------------|----------------|-----------------------------------------------|
  | startswith  | Comienza por   | ?filter=startswith(name, 'José') eq true      |
  | endswith    | Termina en     | ?filter=endswith(name, 'García') eq true      |
  | contains    | Contiene texto | ?filter=contains(name, 'Francisco') eq true   |

  **Ejemplos**
  - Devuelve empleados cuyos nombres **empiezan por "Mar"** (como "María", "Marco"): _`GET https://api.ejemplo.com/empleados?filter=startswith(nombre, 'Mar') eq true`_  
  - Devuelve empleados cuyos apellidos **terminan en "ez"** (como "González", "Martínez"): _`GET https://api.ejemplo.com/empleados?filter=endswith(apellido, 'ez') eq true`_  
  - Devuelve empleados con correos que **contienen "empresa.com"**: _`GET https://api.ejemplo.com/empleados?filter=contains(email, 'empresa.com') eq true`_

- ### Operaciones con fechas

  | Expresión | Descripción       | Ejemplo                          |
  |-----------|-------------------|----------------------------------|
  | day       | Día específico    | ?filter=day(dropdate, 15)        |
  | month     | Mes específico    | ?filter=month(dropdate, 3)       |
  | year      | Año específico    | ?filter=year(dropdate, 2020)     |

  **Ejemplos**
  - Devuelve empleados que ingresaron el **día 1** de cualquier mes: _`GET https://api.ejemplo.com/empleados?filter=day(fechaIngreso, 1)`_
  - Devuelve empleados que ingresaron en el **mes de diciembre**: _`GET https://api.ejemplo.com/empleados?filter=month(fechaIngreso, 12)`_
  - Devuelve empleados que ingresaron en el **año 2023**: _`GET https://api.ejemplo.com/empleados?filter=year(fechaIngreso, 2023)`_

---

## Ordenación de Resultados

Los endpoints que permiten la obtención de múltiples registros pueden ordenarse mediante el parámetro `orderby`, usando la sintaxis OData.  
Por defecto, el orden es **ascendente** si no se especifica lo contrario.

### Sintaxis general

- ?orderby=campo
- ?orderby=campo asc
- ?orderby=campo desc
- ?orderby=campo1, campo2
- ?orderby=campo1 asc, campo2 desc


### Ejemplos

| Consulta                                         | Descripción                                                                |
|--------------------------------------------------|----------------------------------------------------------------------------|
| `?orderby=companycode`                           | Ordena los resultados por `companycode` en orden ascendente (por defecto). |
| `?orderby=companycode asc`                       | Ordena por `companycode` en orden ascendente.                              |
| `?orderby=companycode desc`                      | Ordena por `companycode` en orden descendente.                             |
| `?orderby=companycode, employeecode asc`         | Ordena por `companycode` y luego por `employeecode` en orden ascendente.   |
| `?orderby=companycode asc, employeecode desc`    | Ordena por `companycode` ascendente y luego por `employeecode` descendente.|

### Ejemplo de uso completo

```http
GET https://api.ejemplo.com/empleados?orderby=departamento desc, nombre asc
``` 
Este ejemplo devuelve la lista de empleados ordenados primero por departamento de forma descendente y luego por nombre de forma ascendente.

---

## Funciones `Procesar.php`

### Funcion: _guardarToken_

Guarda el token que se le pasa por parametro en el archivo `token.json`

```PHP
function guardarToken($data) {
    file_put_contents("token.json", json_encode($data));
}
```

### Funcion: _cargarToken_

Carga el token guardado en `token.json`

```PHP
function cargarToken() {
    if (file_exists("token.json")) {
        return json_decode(file_get_contents("token.json"), true);
    }
    return null;
}
```

### Funcion: _obtenerAccessToken_

Realiza el proceso de obtencion del token.  
Hay que pasar por parametro el token y configurar el usuario OAuth y su clave secret

```PHP
function obtenerAccessToken($code = null) {
    $client_id = ""; // usuario OAuth
    $client_secret = ""; // clave secret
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
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/x-www-form-urlencoded'
        ],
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
```

### Funcion: _obtenerAccessTokenDesdeRefreshToken_

Realiza el proceso de obtencion del token a traves del refresh_token obtenido en el token anterior.  
Hay que pasar por parametro el refesh_token y configurar el usuario OAuth y su clave secret.

```PHP
function obtenerAccessTokenDesdeRefreshToken($refresh_token) {
    $client_id = ""; // usuario OAuth
    $client_secret = ""; // clave secret
    $token_url = "https://login.wolterskluwer.eu/auth/core/connect/token";

    $data = [
        'grant_type' => 'refresh_token',
        'refresh_token' => $refresh_token,
        'client_id' => $client_id,
        'client_secret' => $client_secret,
    ];

    $options = [
        CURLOPT_URL => $token_url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => http_build_query($data),
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/x-www-form-urlencoded'
        ],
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
```

### Funcion: _obtenerVacacionesEmpleados_

Hace una petición a la API para obtener la lista de vacaciones de los empleados.  
Hay proporcionar el ID de la empresa a la que pertenecen los empleados, el access_token almacenado en la variable token, y la clave de suscripción (subscription_key)."

```PHP
function obtenerVacacionesEmpleados($companyCode, $access_token, $subscriptionKey) {
    // enlace de la llamada
    $url = "https://a3api.wolterskluwer.es/Laboral/api/companies/{$companyCode}/absences?pageNumber=1&pageSize=100";

    // Cabeceras
    $headers = [
        "Authorization: Bearer {$access_token}",
        "Ocp-Apim-Subscription-Key: {$subscriptionKey}",
        "Content-Type: application/json"
    ];

    // Procesar la llamada
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

    $response = curl_exec($ch);
    $httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    // Error
    if ($httpcode !== 200) {
        echo "Error HTTP $httpcode al obtener vacaciones.<br>";
        return null;
    }

    $data = json_decode($response, true);

    return $data ?: []; // devolver
}
```

### Funcion: _obtenerEmpresasFiltradas_

Hace una petición a la API para obtener la lista de empresas.  
Debes proporcionar el access_token almacenado en la variable token y la clave de suscripción (subscription_key)

```PHP
function obtenerEmpresasFiltradas($access_token, $subscriptionKey) {
    // Parámetros de la llamada
    $pageNumber = 1;
    $pageSize = 25;
    $filter = urlencode("lastUpdate gt 2022-01-01");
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
        return [];
    }

    $data = json_decode($response, true);
    return $data ?: [];
}
```

### Funcion: _buscarPorCIF_ 

Obtiene la informacion de las vacaciones de un empleado proporcionando su CIF

```PHP
function buscarPorCIF($vacaciones, $cif) {
    foreach ($vacaciones as $vacacion) {
        if (isset($vacacion['employeeIdentification']['nif']) &&
            trim($vacacion['employeeIdentification']['nif']) === trim($cif)) {
            return $vacacion; 
        }
    }
    return null;
}
```

### Funcion: _actualizarAusencia_ 

Hace una petición a la API para modificar los datos de las vacaciones de un empleado.  
Hay que proporcionar el id de la ausencia (vacaciones), los dias a actualizar, el access_token y la subscription_key

```PHP
function actualizarAusencia($absenceId, $diasActualizados, $access_token, $subscriptionKey) {

    // enlace de la llamada
    $url = "https://a3api.wolterskluwer.es/Laboral/api/absences/{$absenceId}";

    // Cabeceras
    $headers = [
        "Authorization: Bearer {$access_token}",
        "Ocp-Apim-Subscription-Key: {$subscriptionKey}",
        "Content-Type: application/json"
    ];

    // Nuevos datos
    $data = [
        "daysTaken" => $diasActualizados
    ];

    // Procesar llamada
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "PUT");
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    $response = curl_exec($ch);
    $httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($httpcode === 200 || $httpcode === 204) {
        return true; // Confirmacion 
    } else {
        echo "Error al actualizar días de ausencia ID $absenceId. HTTP $httpcode. Respuesta: $response<br>"; // Mensaje de error
        return false;
    }
}
```
---

## Funciones `index.php`

En el archivo `index.php` encontramos un sistema que recibe un archivo CSV y lo envia a `procesar.php` para su uso.    
Su estructura es:

### _Formulario_:

Esta seccion esta dividida en 2 partes: el **modal** y el **formulario**.  
El modal se despliega cubriendo la pantalla al arrastrar un archivo. 

```HTML
<div class="drag-modal" id="drag-modal">
  <div>Suelta el archivo aquí</div>
</div>

<div class="container">
  <h1>Subir archivo</h1>
  <form action="procesar.php" method="POST" enctype="multipart/form-data">
    <label class="file-upload" id="file-label">
      <span id="file-name">Haz clic o arrastra un archivo aquí</span>
      <input id="file-input" type="file" name="archivo" accept=".csv" required onchange="mostrarNombre(this)">
    </label>
    <div class="button-group">
      <input id="submit-button" type="submit" value="Procesar datos" disabled>
      <button type="button" id="remove-button" class="remove-btn" onclick="quitarArchivo()">Quitar archivo</button>
    </div>
    <div id="file-preview-container"></div>
  </form>
</div>
``` 

---

### Funciones _JavaScript_:

#### Eventos: _dragover_, _dragleave_ y _drop_

Estas funciones se encargan de controlar el despliege del modal y "colocar" el archivo

```JavaScript
  window.addEventListener('dragover', (e) => {
    e.preventDefault();
    dragModal.classList.add('active');
  });

  window.addEventListener('dragleave', (e) => {
    if (e.clientY <= 0 || e.clientX <= 0 || e.clientX >= window.innerWidth || e.clientY >= window.innerHeight) {
      dragModal.classList.remove('active');
    }
  });

  window.addEventListener('drop', (e) => {
    e.preventDefault();
    dragModal.classList.remove('active');
    const file = e.dataTransfer.files[0];
    if (file) {
      const input = document.getElementById('file-input');
      input.files = e.dataTransfer.files;
      mostrarNombre(input);
    }
  });
```

#### Funcion: _mostrarNombre_

Al colocar el archivo se muestra el nombre del mismo en el input.  
Esta funcion tambien comprueba si el archivo es CSV.

```JavaScript
function mostrarNombre(input) {
    if (input.files.length > 0) {
      const file = input.files[0];
      if (!file.name.toLowerCase().endsWith(".csv")) {
        alert("Por favor utiliza un archivo compatible");
        quitarArchivo();
        return;
      }
      const size = (file.size / 1024).toFixed(1);
      fileNameSpan.textContent = `${file.name} (${size} KB)`;
      submitBtn.disabled = false;
      removeBtn.style.display = 'inline-block';
      container.classList.add('expanded'); 
      verContenido(file);
    } else {
      quitarArchivo();
    }
  }
```

#### Funcion: _quitarArchivo_

Al utilizar esta funcion se elimina el input y se crea uno nuevo para reiniciar el proceso.

```JavaScript
  function quitarArchivo() {
    const oldInput = document.getElementById('file-input');
    oldInput.remove();
    const newInput = document.createElement('input');
    newInput.type = 'file';
    newInput.name = 'archivo';
    newInput.id = 'file-input';
    newInput.accept = '.csv';
    newInput.required = true;
    newInput.onchange = function () { mostrarNombre(this); };
    fileLabel.appendChild(newInput);
    fileNameSpan.textContent = "Haz clic o arrastra un archivo aquí";
    submitBtn.disabled = true;
    removeBtn.style.display = 'none';
    previewContainer.style.display = 'none';
    previewContainer.innerHTML = '';
    container.classList.remove('expanded'); 
  }
```

#### Funcion: _verContenido_

Mediante el uso de la libreria Datatables se muestran los datos del archivo CSV.  
[Documentación de Datatables](https://datatables.net/)

```JavaScript
  function verContenido(file) {
    const reader = new FileReader();
    reader.onload = function (e) {
      const text = e.target.result.replace(/\r/g, '');
      const lines = text.split('\n');
      const headers = ["Id de empleado", "CIF", "Apellidos", "Nombre", "días"];
      let html = '<table id="csv-table" class="display"><thead><tr>';
      headers.forEach(header => {
        html += `<th>${header}</th>`;
      });
      html += '</tr></thead><tbody>';
      lines.forEach(line => {
        if (line.trim() !== '') {
          const cells = line.split(';');
          html += '<tr>';
          for (let i = 0; i < headers.length; i++) {
            html += `<td>${cells[i] ? cells[i].trim() : "---"}</td>`;
          }
          html += '</tr>';
        }
      });
      html += '</tbody></table>';
      previewContainer.innerHTML = html;
      previewContainer.style.display = 'block';
      $('#csv-table').DataTable({
        language: {
          url: "//cdn.datatables.net/plug-ins/1.13.7/i18n/es-ES.json"
        },
        pagingType: 'full_numbers'
      });
    };
    reader.readAsText(file);
  }
```

### Imagenes Formulario

Este es el estado basico del formulario del `index.php`  
![Estado basico del formulario](FormIndex1.png)      

Este es el estado del formulario al proporcionar un archivo  
(el archivo que se muestra es un ejemplo)  
![Estado de formulario con archivo](FormIndex2.png)

---

## Posibles Errores

- ### ERROR 400 - Bad Request

  La solicitud está mal formada o contiene parámetros inválidos.

- ### ERROR 401 - Unauthorized

  No se ha proporcionado una autenticación válida o el token ha expirado.

- ### ERROR 403 - Forbidden

  El cliente no tiene permisos suficientes para acceder al recurso solicitado.

- ### ERROR 404 - Not Found

  Se ha construido de forma errónea el enlace de la llamada o el recurso no existe.

- ### ERROR 405 - Method Not Allowed

  La API ha rechazado la llamada porque el método HTTP (GET, POST, etc.) no está permitido para el endpoint solicitado.

- ### ERROR 500 - Internal Server Error

  Error inesperado en el servidor. Intente nuevamente más tarde o contacte con soporte técnico.

- ### ERROR 503 - Service Unavailable

  El servidor no puede responder temporalmente (por mantenimiento o sobrecarga). Intente más tarde.