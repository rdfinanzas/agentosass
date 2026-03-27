<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __tr('Guía de Integración con Google Sheets') }} - WhatsJet</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            line-height: 1.6;
            color: #333;
            background: #f5f5f5;
        }
        .header {
            background: linear-gradient(135deg, #34A853 0%, #4285F4 100%);
            color: white;
            padding: 2rem 0;
            text-align: center;
        }
        .header h1 {
            font-size: 2.5rem;
            margin-bottom: 0.5rem;
        }
        .header p {
            font-size: 1.1rem;
            opacity: 0.9;
        }
        .container {
            max-width: 900px;
            margin: 0 auto;
            padding: 2rem;
        }
        .card {
            background: white;
            border-radius: 12px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .card h2 {
            color: #4285F4;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        .card h3 {
            color: #34A853;
            margin: 1.5rem 0 1rem;
        }
        .step-number {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 30px;
            height: 30px;
            background: #4285F4;
            color: white;
            border-radius: 50%;
            font-weight: bold;
            margin-right: 0.5rem;
        }
        ol, ul {
            margin-left: 1.5rem;
        }
        li {
            margin-bottom: 0.75rem;
        }
        code {
            background: #f4f4f4;
            padding: 0.2rem 0.4rem;
            border-radius: 4px;
            font-family: 'Courier New', monospace;
            font-size: 0.9rem;
        }
        .code-block {
            background: #2d2d2d;
            color: #f8f8f2;
            padding: 1.5rem;
            border-radius: 8px;
            overflow-x: auto;
            margin: 1rem 0;
            font-family: 'Courier New', monospace;
            font-size: 0.85rem;
            line-height: 1.5;
        }
        .warning {
            background: #fff3cd;
            border-left: 4px solid #ffc107;
            padding: 1rem;
            margin: 1rem 0;
            border-radius: 4px;
        }
        .info {
            background: #d1ecf1;
            border-left: 4px solid #17a2b8;
            padding: 1rem;
            margin: 1rem 0;
            border-radius: 4px;
        }
        .table-example {
            overflow-x: auto;
            margin: 1rem 0;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th, td {
            border: 1px solid #ddd;
            padding: 0.75rem;
            text-align: left;
        }
        th {
            background: #4285F4;
            color: white;
        }
        .btn {
            display: inline-block;
            padding: 0.75rem 1.5rem;
            background: #4285F4;
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 600;
            margin-top: 1rem;
        }
        .btn:hover {
            background: #3367d6;
        }
        .btn-success {
            background: #34A853;
        }
        .btn-success:hover {
            background: #2d9247;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>📊 Guía de Integración con Google Sheets</h1>
        <p>Conecta tu asistente IA con Google Sheets para consultar datos en tiempo real</p>
    </div>

    <div class="container">
        <!-- Introduction -->
        <div class="card">
            <h2>🤔 ¿Por qué usar Google Sheets?</h2>
            <p>Si no tienes una API externa o tu sistema es manual, puedes usar <strong>Google Sheets</strong> como base de datos para que tu asistente IA consulte información en tiempo real.</p>
            <br>
            <div class="info">
                <strong>✨ Ventajas:</strong>
                <ul style="margin-top: 0.5rem;">
                    <li>No necesitas conocimientos de programación</li>
                    <li>Configuración en minutos</li>
                    <li>Actualiza tus datos directamente en la hoja de cálculo</li>
                    <li>Ideal para productos, precios, stock, menús, etc.</li>
                </ul>
            </div>
        </div>

        <!-- Step 1 -->
        <div class="card">
            <h2>PASO 1: Crear un Service Account en Google Cloud</h2>
            <p>Primero necesitas crear credenciales para que WhatsJet pueda acceder a tus hojas de cálculo.</p>

            <h3>1.1. Crear un proyecto en Google Cloud</h3>
            <ol>
                <li>Ve a <a href="https://console.cloud.google.com/" target="_blank"><strong>Google Cloud Console</strong></a></li>
                <li>Haz clic en el selector de proyecto (arriba a la izquierda)</li>
                <li>Clic en <strong>"NUEVO PROYECTO"</strong></li>
                <li>Dale un nombre (ej: "WhatsJet Integration")</li>
                <li>Clic en <strong>"Crear"</strong></li>
            </ol>

            <h3>1.2. Activar las APIs necesarias</h3>
            <p>Debes activar <strong>DOS APIs</strong> para que todo funcione correctamente:</p>

            <h4>Activar Google Sheets API</h4>
            <ol>
                <li>En el menú izquierdo, busca <strong>"API y servicios"</strong> → <strong>"Biblioteca"</strong></li>
                <li>Busca <strong>"Google Sheets API"</strong></li>
                <li>Haz clic en ella y luego en <strong>"Activar"</strong></li>
            </ol>

            <h4>Activar Google Drive API (IMPORTANTE)</h4>
            <div class="warning">
                <strong>⚠️ Google Drive API es necesaria</strong> para poder listar y acceder a tus hojas de cálculo compartidas.
            </div>
            <ol>
                <li>En la misma sección de <strong>"Biblioteca"</strong></li>
                <li>Busca <strong>"Google Drive API"</strong></li>
                <li>Haz clic en ella y luego en <strong>"Activar"</strong></li>
            </ol>

            <h3>1.3. Crear el Service Account</h3>
            <ol>
                <li>Ve a <strong>"API y servicios"</strong> → <strong>"Credenciales"</strong></li>
                <li>Clic en <strong>"Crear credenciales"</strong> → <strong>"Cuenta de servicio"</strong></li>
                <li>Llena los datos:
                    <ul>
                        <li><strong>Nombre:</strong> WhatsJet Integration</li>
                        <li><strong>Descripción:</strong> Servicio para conectar WhatsJet con Google Sheets</li>
                    </ul>
                </li>
                <li>Clic en <strong>"Crear y continuar"</strong> (puedes omitir los permisos por ahora)</li>
                <li>Clic en <strong>"Listo"</strong></li>
            </ol>

            <h3>1.4. Crear y descargar la clave JSON</h3>
            <ol>
                <li>En la página de "Cuentas de servicio", haz clic en la cuenta que creaste</li>
                <li>Ve a la pestaña <strong>"Claves"</strong></li>
                <li>Clic en <strong>"Agregar clave"</strong> → <strong>"Crear nueva clave"</strong></li>
                <li>Selecciona <strong>"JSON"</strong></li>
                <li>Clic en <strong>"Crear"</strong></li>
                <li>⬇️ <strong>Se descargará un archivo JSON</strong> - ¡GUÁRDALO SEGURO!</li>
            </ol>

            <div class="warning">
                <strong>⚠️ IMPORTANTE:</strong>
                <ul style="margin-top: 0.5rem;">
                    <li>El archivo JSON contiene credenciales sensibles</li>
                    <li>NUNCA lo compartas ni lo subas a repositorios públicos</li>
                    <li>Necesitarás este archivo más adelante</li>
                </ul>
            </div>
        </div>

        <!-- Step 2 -->
        <div class="card">
            <h2>PASO 2: Compartir tu Google Sheet</h2>
            <p>Ahora necesitas dar permiso a la cuenta de servicio para acceder a tu hoja de cálculo.</p>

            <h3>2.1. Obtener el email del Service Account</h3>
            <ol>
                <li>Abre el archivo JSON que descargaste</li>
                <li>Busca el campo <code>"client_email"</code></li>
                <li>Copia el email que está allí</li>
            </ol>

            <div class="code-block">
{
  "type": "service_account",
  "project_id": "tu-proyecto",
  "private_key_id": "...",
  "private_key": "...",
  "client_email": "<strong>este-email@proyecto.iam.gserviceaccount.com</strong>",
  "client_id": "..."
}
            </div>

            <h3>2.2. Compartir la hoja de cálculo</h3>
            <ol>
                <li>Abre tu Google Sheet</li>
                <li>Haz clic en el botón <strong>"Compartir"</strong> (arriba a la derecha)</li>
                <li>Pega el email del Service Account</li>
                <li>Selecciona permiso de <strong>"Editor"</strong></li>
                <li>Clic en <strong>"Enviar"</strong></li>
            </ol>

            <div class="info">
                <strong>💡 Tip:</strong> El email del Service Account suele verse así:<br>
                <code>whatsjet-integration@tu-proyecto.iam.gserviceaccount.com</code>
            </div>
        </div>

        <!-- Step 3 -->
        <div class="card">
            <h2>PASO 3: Obtener el Spreadsheet ID</h2>
            <p>El Spreadsheet ID es el identificador único de tu hoja de cálculo.</p>

            <h3>3.1. Extraer el ID de la URL</h3>
            <p>La URL de tu Google Sheet se ve así:</p>

            <div class="code-block">
https://docs.google.com/spreadsheets/d/<strong>1BxiMVs0XRA5nFMdKvBdB_1234567890abcdef</strong>/edit#gid=0
            </div>

            <p>El <strong>Spreadsheet ID</strong> es la parte en negrita (entre <code>/d/</code> y <code>/edit</code>).</p>

            <p>Ejemplo: <code>1BxiMVs0XRA5nFMdKvBdB_1234567890abcdef</code></p>
        </div>

        <!-- Step 4 -->
        <div class="card">
            <h2>PASO 4: Preparar la estructura de tu hoja</h2>
            <p>Para que el asistente pueda leer tus datos correctamente, la hoja debe tener un formato específico.</p>

            <h3>4.1. Estructura recomendada</h3>
            <p>La <strong>primera fila debe contener los encabezados</strong> (nombres de las columnas).</p>

            <h4>Ejemplo para una Farmacia:</h4>

            <div class="table-example">
                <table>
                    <thead>
                        <tr>
                            <th>A</th>
                            <th>B</th>
                            <th>C</th>
                            <th>D</th>
                            <th>E</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td><strong>Nombre</strong></td>
                            <td><strong>Presentación</strong></td>
                            <td><strong>Precio</strong></td>
                            <td><strong>Stock</strong></td>
                            <td><strong>Laboratorio</strong></td>
                        </tr>
                        <tr>
                            <td>Ibuprofeno</td>
                            <td>600mg 30</td>
                            <td>3500</td>
                            <td>50</td>
                            <td>Bayer</td>
                        </tr>
                        <tr>
                            <td>Paracetamol</td>
                            <td>500mg 20</td>
                            <td>1200</td>
                            <td>100</td>
                            <td>Genérico</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="warning">
                <strong>⚠️ REQUISITOS:</strong>
                <ul style="margin-top: 0.5rem;">
                    <li>La primera fila SIEMPRE debe ser encabezados</li>
                    <li>No dejes filas vacías entre los datos</li>
                    <li>Cada columna debe tener un tipo de dato consistente</li>
                    <li>El nombre de la hoja (pestaña) debe coincidir con lo que configures</li>
                </ul>
            </div>

            <h3>4.2. Configurar los campos en WhatsJet</h3>
            <p>Cuando configures la herramienta en WhatsJet necesitarás:</p>
            <ul>
                <li><strong>URL de la hoja:</strong> La URL completa de tu Google Sheet</li>
                <li><strong>Nombre de la hoja:</strong> El nombre de la pestaña (ej: "Hoja 1", "Productos")</li>
                <li><strong>Columna de búsqueda:</strong> La columna donde el asistente buscará (A, B, C...)</li>
                <li><strong>Credenciales:</strong> El contenido del archivo JSON que descargaste</li>
            </ul>
        </div>

        <!-- Step 5 -->
        <div class="card">
            <h2>PASO 5: Configurar en WhatsJet</h2>
            <p>Ya tienes todo listo. Ahora configura la herramienta en el panel de WhatsJet.</p>

            <ol>
                <li>Ve a <strong>Configuración</strong> → <strong>Agente Inteligente</strong></li>
                <li>Selecciona tu tipo de negocio (ej: Farmacia)</li>
                <li>En la herramienta que quieras conectar, selecciona <strong>"Google Sheets"</strong></li>
                <li>Completa los campos:
                    <ul>
                        <li><strong>URL:</strong> Pega la URL de tu Google Sheet</li>
                        <li><strong>Hoja:</strong> Nombre de la pestaña (ej: "Hoja 1")</li>
                        <li><strong>Columna:</strong> Columna donde buscar (ej: "A" para buscar por nombre)</li>
                        <li><strong>Credenciales:</strong> Pega el contenido del archivo JSON</li>
                    </ul>
                </li>
                <li>Haz clic en <strong>"Probar conexión"</strong></li>
                <li>Si es exitoso, verás un mensaje verde</li>
                <li>Guarda la configuración</li>
            </ol>
        </div>

        <!-- FAQ -->
        <div class="card">
            <h2>❓ Preguntas Frecuentes</h2>

            <h3>¿Es seguro?</h3>
            <p>Sí. Las credenciales se encriptan al guardarlas y solo se usan para conectar con la API de Google Sheets. Nunca compartimos tus datos con terceros.</p>

            <h3>¿Puedo actualizar los datos después?</h3>
            <p>¡Sí! Simplemente edita tu Google Sheet y los cambios se reflejarán inmediatamente en las respuestas del asistente.</p>

            <h3>¿Cuántas filas puedo tener?</h3>
            <p>Google Sheets soporta hasta 10 millones de celdas por hoja. Para la mayoría de los negocios esto es más que suficiente.</p>

            <h3>¿Puedo usar múltiples hojas?</h3>
            <p>Sí, puedes configurar diferentes herramientas para que usen diferentes hojas de cálculo.</p>

            <h3>¿Qué pasa si cambia el formato de mi hoja?</h3>
            <p>El asistente usa los encabezados de la primera fila para identificar las columnas. Si cambias los encabezados, necesitarás actualizar la configuración.</p>
        </div>

        <!-- CTA -->
        <div class="card" style="text-align: center;">
            <h2 style="justify-content: center;">🚀 ¿Listo para configurar?</h2>
            <p>Vuelve al panel de configuración y conecta tu primera herramienta con Google Sheets.</p>
            <a href="javascript:window.close();" class="btn btn-success">
                Volver a WhatsJet
            </a>
        </div>

        <!-- Footer -->
        <div style="text-align: center; padding: 2rem; color: #666;">
            <p>¿Necesitas más ayuda? <a href="mailto:soporte@whatsjet.com">Contacta a soporte</a></p>
            <p style="margin-top: 1rem;">© {{ date('Y') }} WhatsJet - Todos los derechos reservados</p>
        </div>
    </div>
</body>
</html>
