<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex">
    <title>Documento no disponible - LegalWeb</title>
    <link rel="icon" href="/images/logo-icon.svg" type="image/svg+xml">
    <link rel="icon" href="/favicon.ico" sizes="any">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Inter', system-ui, sans-serif; }
        body { background: #F5F7FA; min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 20px; color: #1f2937; }
        .card { background: #fff; border-radius: 14px; padding: 36px; max-width: 520px; width: 100%; border: 1px solid #E2E8F0; }
        h1 { font-size: 21px; font-weight: 700; color: #1E3A5F; margin-bottom: 12px; text-wrap: balance; }
        p { color: #334155; line-height: 1.6; font-size: 15px; margin-bottom: 12px; }
        .reason { padding: 12px 14px; border-radius: 10px; background: #FFFBEB; color: #92400E; font-size: 14px; }
        .actions { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 20px; }
        .btn { display: inline-block; padding: 11px 18px; border-radius: 10px; font-size: 14.5px; font-weight: 600; text-decoration: none; border: 1px solid #1E3A5F; color: #1E3A5F; background: #fff; cursor: pointer; }
        .btn.primary { background: #1E3A5F; color: #fff; }
        .btn:focus-visible { outline: 2px solid #3A86FF; outline-offset: 2px; }
    </style>
</head>
<body>
    <div class="card">
        <h1>La Rama Judicial no entregó este documento</h1>
        <p class="reason">{{ $reason }}</p>
        <p>Suele pasar cuando el despacho publicó la actuación pero el archivo aún no está disponible, o cuando el servidor de documentos de la Rama está fallando. No es un problema de su cuenta.</p>
        <p>Intente de nuevo más tarde o búsquelo en la consulta de procesos de la Rama con el radicado.</p>
        <div class="actions">
            <a class="btn primary" href="{{ url()->current() }}">Intentar de nuevo</a>
            <a class="btn" href="https://consultaprocesos.ramajudicial.gov.co/Procesos/NumeroRadicacion" target="_blank" rel="noopener">Abrir la consulta de la Rama</a>
        </div>
    </div>
</body>
</html>
