<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Política de Privacidad — SayPlan</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-50 text-slate-800 antialiased py-10 px-4">
    <main class="max-w-3xl mx-auto bg-white rounded-3xl shadow-sm border border-slate-200 p-6 sm:p-10 space-y-6">
        <div class="border-b border-slate-100 pb-4">
            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900">Política de Privacidad de SayPlan</h1>
            <p class="text-xs text-slate-500 mt-1">Última actualización: {{ date('d/m/Y') }}</p>
        </div>

        <section class="space-y-2 text-sm leading-relaxed">
            <h2 class="text-base font-bold text-slate-900">1. Datos que recopilamos</h2>
            <p>Para ofrecerte el servicio de agenda y listas compartidas, recopilamos únicamente los datos necesarios:</p>
            <ul class="list-disc pl-5 space-y-1 text-slate-600">
                <li><strong>Cuenta:</strong> nombre, correo electrónico y contraseña cifrada.</li>
                <li><strong>Contenido que creas:</strong> eventos, listas, notas, comentarios y archivos adjuntos (fotos/PDFs) que subas a tus calendarios.</li>
                <li><strong>Audio y dictado por voz:</strong> el audio se envía únicamente para su transcripción y clasificación automática y no se almacena de forma permanente.</li>
                <li><strong>Google Calendar (opcional):</strong> si conectas tu cuenta, guardamos los tokens de acceso necesarios para sincronizar tus eventos.</li>
            </ul>
        </section>

        <section class="space-y-2 text-sm leading-relaxed">
            <h2 class="text-base font-bold text-slate-900">2. Uso de los permisos del dispositivo</h2>
            <ul class="list-disc pl-5 space-y-1 text-slate-600">
                <li><strong>Micrófono:</strong> exclusivamente cuando pulsas el botón de dictar para crear eventos o listas por voz.</li>
                <li><strong>Cámara y archivos:</strong> exclusivamente cuando eliges adjuntar una foto o un documento PDF a una entrada.</li>
            </ul>
        </section>

        <section class="space-y-2 text-sm leading-relaxed">
            <h2 class="text-base font-bold text-slate-900">3. Eliminación de cuenta y datos</h2>
            <p>Puedes eliminar tu cuenta y todos tus datos personales en cualquier momento desde la propia aplicación (en el modal de <strong>Cerrar sesión / Mi cuenta</strong>) o escribiendo a nuestro correo de soporte.</p>
        </section>

        <div class="pt-4 border-t border-slate-100">
            <a href="{{ url('/') }}" class="text-sm font-semibold text-blue-600 hover:underline">&larr; Volver a SayPlan</a>
        </div>
    </main>
</body>
</html>