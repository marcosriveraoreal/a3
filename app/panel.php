<!DOCTYPE html>
<html lang="es">
<head>
  <?php
    // Incluye archivo con funciones auxiliares
    include("funciones.php");
    // Incluye archivo que provee y gestiona el token de acceso
    include("token.php");

    // Obtiene el usuario actual desde la sesión si existe
    $usuarioActual = isset($_SESSION['user']) ? $_SESSION['user'] : '';

    // Clave de suscripción para la API utilizada para obtener empresas
    $subscriptionKey = "k5vvbn77bhu6uewx2ty5fq74xat3e4to";

    // Llama a la función que devuelve lista de empresas disponibles
    $empresas = obtenerEmpresasFiltradas($access_token, $subscriptionKey);
  ?>

  <meta charset="UTF-8">
  <title>Subir archivo</title>

  <!-- Librería para procesar archivos Excel (xlsx y xls) en el navegador -->
  <script src="https://cdn.jsdelivr.net/npm/xlsx/dist/xlsx.full.min.js"></script>

  <style>
    /* Variables de color para mantener coherencia visual */
    :root {
      --primary-color: #007bff;
      --primary-hover: #0056b3;
      --danger-color: #dc3545;
      --danger-hover: #c82333;
      --background: #f4f6f8;
      --text-color: #333;
      --accent: rgb(44, 191, 135);
      --border-color: #ccc;
    }

    /* Estilos globales y estructura visual principal */
    * { box-sizing: border-box; }
    body {
      font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif;
      background: var(--background);
      margin: 0;
      display: flex;
      align-items: center;
      justify-content: center;
      min-height: 100vh;
      padding: 1rem;
    }

    /* Contenedor principal de la interfaz */
    .container {
      background: #fff;
      border-radius: 12px;
      box-shadow: 0 8px 20px rgba(0, 0, 0, 0.08);
      max-width: 450px;
      width: 100%;
      padding: 2rem;
      text-align: center;
      transition: max-width 0.3s ease;
    }
    .container.expanded {
      max-width: 1200px; /* Se expande cuando se muestra vista previa */
    }

    h1 {
      color: var(--text-color);
      margin-bottom: 1rem;
      font-size: 1.8rem;
    }

    /* Diseño de formulario vertical y espaciado */
    form {
      display: flex;
      flex-direction: column;
      gap: 1rem;
    }

    /* Zona interactiva para subir archivos */
    .file-upload {
      border: 3px dashed var(--border-color);
      border-radius: 12px;
      background: #fafafa;
      padding: 1.5rem;
      height: 180px;
      display: flex;
      align-items: center;
      justify-content: center;
      cursor: pointer;
      position: relative;
      overflow: hidden;
      font-size: 1rem;
    }

    /* Input invisible que ocupa toda el área clickeable */
    .file-upload input[type="file"] {
      position: absolute;
      opacity: 0;
      width: 100%;
      height: 100%;
      cursor: pointer;
    }

    /* Texto mostrado cuando no hay archivo seleccionado */
    .file-upload span {
      color: #555;
    }

    /* Estilos de los botones principales */
    input[type="submit"], .remove-btn {
      border: none;
      border-radius: 6px;
      padding: 10px 20px;
      font-size: 14px;
      cursor: pointer;
      transition: background 0.3s ease;
    }

    input[type="submit"] {
      background: var(--primary-color);
      color: #fff;
    }

    input[type="submit"]:hover:enabled { background: var(--primary-hover); }
    input[type="submit"]:disabled { background: #bbb; cursor: not-allowed; }

    .remove-btn {
      background: var(--danger-color);
      color: #fff;
      display: none; /* Solo aparece cuando hay archivo cargado */
    }
    .remove-btn:hover { background: var(--danger-hover); }

    /* Contenedor donde se mostrará vista previa del archivo */
    #file-preview-container {
      margin-top: 1rem;
      display: none;
      max-height: 500px;
      overflow: auto;
    }

    /* Estilos para selectores de empresa y mes */
    select {
      width: 100%;
      padding: 10px 14px;
      border-radius: 8px;
      border: 1px solid var(--border-color);
      background: #fff;
      font-size: 15px;
      color: var(--text-color);
      cursor: pointer;
      transition: border-color 0.2s ease, box-shadow 0.2s ease;
    }

    select:focus {
      border-color: var(--primary-color);
      outline: none;
      box-shadow: 0 0 4px rgba(0, 123, 255, 0.4);
    }

    #empresa-container,
    #mes-container {
      text-align: left;
    }

    #empresa-container label,
    #mes-container label {
      font-weight: bold;
      display: block;
      margin-bottom: 4px;
    }

    .button-group { display: flex; justify-content: center; gap: 10px; }

    /* Modal que indica área de arrastre para subir archivos */
    .drag-modal {
      position: fixed;
      top: 0;
      left: 0;
      width: 100vw;
      height: 100vh;
      background: rgba(0,0,0,0.7);
      color: #fff;
      display: none;
      align-items: center;
      justify-content: center;
      font-size: 1.5rem;
      z-index: 1000;
    }
    .drag-modal.active { display: flex; }

    /* Barra superior con nombre del usuario y botón de logout */
    .top-bar {
      position: fixed;
      top: 15px;
      right: 20px;
      display: flex;
      align-items: center;
      gap: 12px;
      z-index: 1100;
    }

    .user-name {
      font-weight: bold;
      color: var(--text-color);
      background: #fff;
      padding: 8px 14px;
      border-radius: 8px;
      box-shadow: 0 2px 6px rgba(0,0,0,0.1);
    }

    .logout-btn {
      background: var(--danger-color);
      color: #fff;
      border: none;
      padding: 10px 16px;
      border-radius: 8px;
      cursor: pointer;
      font-size: 14px;
      transition: background 0.3s ease;
    }

    /* Overlay mostrado durante el procesamiento del archivo */
    #loading-overlay {
      position: fixed;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      background: rgba(0, 0, 0, 0.7);
      display: none;
      justify-content: center;
      align-items: center;
      z-index: 9999;
      color: #fff;
      font-size: 1.2rem;
    }

    .loading-content {
      display: flex;
      flex-direction: column;
      align-items: center;
      text-align: center;
    }

    /* Animación del indicador de carga */
    .spinner {
      border: 4px solid #f3f3f3;
      border-top: 4px solid var(--primary-color);
      border-radius: 50%;
      width: 50px;
      height: 50px;
      animation: spin 1s linear infinite;
      margin-bottom: 1rem;
    }

    @keyframes spin {
      0% { transform: rotate(0deg); }
      100% { transform: rotate(360deg); }
    }
  </style>
</head>
<body>

<?php if ($usuarioActual): ?>
  <!-- Barra superior con usuario logueado -->
  <div class="top-bar">
    <div class="user-name"><?= htmlspecialchars($usuarioActual) ?></div>
    <form action="logout.php" method="post" style="margin:0;">
      <button type="submit" class="logout-btn">Cerrar sesión</button>
    </form>
  </div>
<?php endif; ?>

<div class="drag-modal" id="drag-modal">Suelta el archivo aquí</div>

<!-- Overlay que aparece mientras el archivo se procesa -->
<div id="loading-overlay">
  <div class="loading-content">
    <div class="spinner"></div>
    <p>Procesando archivo, por favor espera...</p>
  </div>
</div>

<!-- Contenedor principal -->
<div class="container">
  <h1>Subir archivo</h1>
  <form id="upload-form" action="procesar.php" method="POST" enctype="multipart/form-data">
    
    <!-- Zona para seleccionar archivo -->
    <label class="file-upload" id="file-label">
      <span id="file-name">Haz clic aquí para seleccionar un archivo</span>
      <input type="file" id="file-input" name="archivo" accept=".csv,.xlsx,.xls" required onchange="mostrarNombre(this)">
    </label>

    <!-- Selector de empresa -->
    <div id="empresa-container">
      <label>Empresa:</label>
      <select id="empresa" name="empresa" required>
        <option value="" disabled selected>Selecciona una empresa</option>
        <?php foreach ($empresas as $empresa): ?>
          <option value="<?= htmlspecialchars($empresa['companyCode']) ?>">
            <?= htmlspecialchars($empresa['companyName']) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>

    <!-- Selector de mes -->
    <div id="mes-container">
      <label>Mes:</label>
      <select id="mes" name="mes" required>
        <?php
          // Obtiene el mes actual
          $mesActual = date('m');

          // Nombres de los meses
          $nombresMeses = [
            1 => "Enero", 2 => "Febrero", 3 => "Marzo", 4 => "Abril",
            5 => "Mayo", 6 => "Junio", 7 => "Julio", 8 => "Agosto",
            9 => "Septiembre", 10 => "Octubre", 11 => "Noviembre", 12 => "Diciembre"
          ];

          // Rellena el selector, seleccionando el mes actual
          foreach ($nombresMeses as $num => $nombre) {
            $selected = ($num == (int)$mesActual) ? "selected" : "";
            echo "<option value='$num' $selected>$nombre</option>";
          }
        ?>
      </select>
    </div>

    <!-- Contenedor con botones principales -->
    <div class="button-group">
      <input id="submit-button" type="submit" value="Procesar datos" disabled>
      <button type="button" id="remove-button" class="remove-btn" onclick="quitarArchivo()">Quitar archivo</button>
    </div>

    <!-- Contenedor donde se mostrará la vista previa del archivo -->
    <div id="file-preview-container"></div>
  </form>
</div>

<!-- Librería jQuery -->
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>

<script>
/* Variables globales para elementos importantes */
const fileNameSpan = document.getElementById('file-name');
const submitBtn = document.getElementById('submit-button');
const removeBtn = document.getElementById('remove-button');
const fileLabel = document.getElementById('file-label');
const previewContainer = document.getElementById('file-preview-container');
const dragModal = document.getElementById('drag-modal');
const container = document.querySelector('.container');

/* Manejo del arrastre de archivos sobre la ventana */
window.addEventListener('dragover', e => {
  e.preventDefault();
  dragModal.classList.add('active');
});

window.addEventListener('dragleave', e => {
  dragModal.classList.remove('active');
});

window.addEventListener('drop', e => {
  e.preventDefault();
  dragModal.classList.remove('active');
  const file = e.dataTransfer.files[0];

  if (file) {
    const input = document.getElementById('file-input');
    input.files = e.dataTransfer.files; // Asigna archivo arrastrado
    mostrarNombre(input);
  }
});

/* Muestra nombre del archivo y valida su tipo */
function mostrarNombre(input) {
  if (input.files.length > 0) {
    const file = input.files[0];
    const fileName = file.name.toLowerCase();
    const esCSV = fileName.endsWith(".csv");
    const esXLSX = fileName.endsWith(".xlsx") || fileName.endsWith(".xls");

    // Validación del tipo de archivo
    if (!esCSV && !esXLSX) {
      alert("Archivo no compatible. Usa .csv o .xlsx");
      quitarArchivo();
      return;
    }

    // Mostrar nombre del archivo con su tamaño
    const size = (file.size / 1024).toFixed(1);
    fileNameSpan.textContent = `${file.name} (${size} KB)`;
    removeBtn.style.display = 'inline-block';

    if (esCSV) {
      submitBtn.disabled = false;
      verContenido(file); // Muestra vista previa
    } else {
      /* Si es XLSX, se convierte primero a CSV */
      const reader = new FileReader();

      reader.onload = function(e) {
        const data = new Uint8Array(e.target.result);
        const workbook = XLSX.read(data, { type: "array" });
        const sheet = workbook.Sheets[workbook.SheetNames[0]];
        const csv = XLSX.utils.sheet_to_csv(sheet);

        verContenidoDesdeTexto(csv);

        // Crea archivo CSV para subirlo al backend
        const csvBlob = new Blob([csv], { type: "text/csv" });
        const csvFile = new File([csvBlob], file.name.replace(/\.(xlsx|xls)$/i, ".csv"), { type: "text/csv" });

        const dt = new DataTransfer();
        dt.items.add(csvFile);
        input.files = dt.files;

        fileNameSpan.textContent = `${csvFile.name} (${(csvFile.size / 1024).toFixed(1)} KB)`;
        submitBtn.disabled = false;
      };

      reader.readAsArrayBuffer(file);
    }
  } else {
    quitarArchivo();
  }
}

/* Restaura el estado inicial del formulario */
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

/* Detecta automáticamente el delimitador analizando varias líneas */
function detectDelimiter(sampleLines) {
  const candidates = [',', ';', '\t', '|'];
  let best = { delim: ';', score: -1 };

  candidates.forEach(d => {
    const counts = sampleLines.map(line => line.split(d).length);
    const avg = counts.reduce((a, b) => a + b, 0) / counts.length;

    if (avg > best.score) best = { delim: d, score: avg };
  });

  return best.score <= 1 ? /\s{2,}/ : best.delim;
}

/* Lee contenido de archivo CSV para vista previa */
function verContenido(file) {
  const reader = new FileReader();

  reader.onload = e => {
    const text = new TextDecoder('utf-8').decode(e.target.result);
    verContenidoDesdeTexto(text);
  };

  reader.readAsArrayBuffer(file);
}

/* Muestra contenido procesado en vista previa (actualmente oculto por decisión del diseño) */
function verContenidoDesdeTexto(texto) {
  previewContainer.innerHTML = "";
  previewContainer.style.display = "none";
}

/* Habilita envío cuando se elige empresa */
document.getElementById('empresa').addEventListener('change', () => {
  submitBtn.disabled = false;
});

/* Muestra overlay de carga al enviar */
$('#upload-form').on('submit', function(e) {
  $('#loading-overlay').css('display', 'flex');
  submitBtn.disabled = true; // Evita envíos múltiples
});
</script>

</body>
</html>
