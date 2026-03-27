<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nuevo Pedido #{{ $orderUid }}</title>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
            line-height: 1.6;
            color: #333;
            max-width: 600px;
            margin: 0 auto;
            padding: 20px;
            background-color: #f4f4f4;
        }
        .container {
            background-color: #ffffff;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }
        .header h1 {
            margin: 0;
            font-size: 24px;
        }
        .content {
            padding: 30px;
        }
        .order-info {
            background-color: #f9f9f9;
            border-left: 4px solid #667eea;
            padding: 15px;
            margin: 20px 0;
            border-radius: 4px;
        }
        .order-info pre {
            white-space: pre-wrap;
            word-wrap: break-word;
            margin: 0;
            font-family: 'Courier New', monospace;
            font-size: 13px;
            color: #555;
        }
        .footer {
            background-color: #f9f9f9;
            padding: 20px;
            text-align: center;
            font-size: 12px;
            color: #777;
            border-top: 1px solid #e0e0e0;
        }
        .cta-button {
            display: inline-block;
            padding: 12px 24px;
            background-color: #667eea;
            color: white;
            text-decoration: none;
            border-radius: 4px;
            margin: 20px 0;
        }
        .cta-button:hover {
            background-color: #5568d3;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🛒 Nuevo Pedido Recibido</h1>
        </div>

        <div class="content">
            <p>Hola,</p>

            <p>Has recibido un nuevo pedido en tu sistema. A continuación encontrarás todos los detalles:</p>

            <div class="order-info">
                <strong>Pedido #{{ $orderUid }}</strong>
                <pre>{{ $orderMessage }}</pre>
            </div>

            <p>Por favor, revisa el pedido y procéselo según tus procedimientos habituales.</p>

            <p style="color: #666; font-size: 14px;">
                <em>Este es un mensaje automático generado por el sistema de Agento SaaS.</em>
            </p>
        </div>

        <div class="footer">
            <p>&copy; {{ date('Y') }} Agento SaaS. Todos los derechos reservados.</p>
            <p>Este mensaje fue enviado automáticamente, por favor no respondas a este correo.</p>
        </div>
    </div>
</body>
</html>
