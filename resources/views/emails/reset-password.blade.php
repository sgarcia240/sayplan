<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Restablecer contraseña — SayPlan</title>
</head>
<body style="margin:0; padding:0; background-color:#f8fafc; font-family:-apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color:#0f172a;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#f8fafc; padding:36px 16px;">
        <tr>
            <td align="center">
                <!-- CABECERA LOGO SAYPLAN -->
                <table role="presentation" width="100%" style="max-width:480px; margin-bottom:20px;">
                    <tr>
                        <td align="center">
                            <div style="display:inline-block; background-color:#2563eb; color:#ffffff; font-weight:800; font-size:18px; padding:10px 18px; border-radius:14px; letter-spacing:-0.3px;">
                                🎙️ SayPlan
                            </div>
                        </td>
                    </tr>
                </table>

                <!-- TARJETA PRINCIPAL -->
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:480px; background-color:#ffffff; border-radius:24px; border:1px solid #e2e8f0; box-shadow:0 4px 12px rgba(15, 23, 42, 0.04);">
                    <tr>
                        <td style="padding:32px 28px;">
                            <h1 style="margin:0 0 12px 0; font-size:21px; font-weight:800; color:#0f172a; text-align:center;">
                                Restablecer contraseña
                            </h1>

                            <p style="margin:0 0 16px 0; font-size:14px; line-height:1.6; color:#475569;">
                                Hola <strong>{{ $user->name }}</strong>,
                            </p>

                            <p style="margin:0 0 24px 0; font-size:14px; line-height:1.6; color:#475569;">
                                Has recibido este correo porque hemos recibido una solicitud para restablecer la contraseña de tu cuenta en <strong>SayPlan</strong>.
                            </p>

                            <!-- BOTÓN AZUL -->
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="margin:0 0 24px 0;">
                                <tr>
                                    <td align="center">
                                        <a href="{{ $url }}" target="_blank"
                                           style="display:inline-block; background-color:#2563eb; color:#ffffff; font-size:14px; font-weight:700; text-decoration:none; padding:13px 28px; border-radius:12px;">
                                            Crear nueva contraseña
                                        </a>
                                    </td>
                                </tr>
                            </table>

                            <p style="margin:0 0 16px 0; font-size:13px; line-height:1.5; color:#64748b;">
                                Este enlace caducará en <strong>{{ $expireMinutes }} minutos</strong>. Si no solicitaste el cambio de contraseña, puedes ignorar este mensaje con total tranquilidad.
                            </p>

                            <hr style="border:none; border-top:1px solid #f1f5f9; margin:22px 0;">

                            <p style="margin:0; font-size:11px; line-height:1.5; color:#94a3b8; word-break:break-all;">
                                Si tienes problemas para pulsar el botón, copia y pega esta dirección en tu navegador:<br>
                                <a href="{{ $url }}" style="color:#2563eb; text-decoration:underline;">{{ $url }}</a>
                            </p>
                        </td>
                    </tr>
                </table>

                <!-- PIE -->
                <table role="presentation" width="100%" style="max-width:480px; margin-top:18px;">
                    <tr>
                        <td align="center" style="font-size:12px; color:#94a3b8;">
                            © {{ date('Y') }} SayPlan · Tu agenda compartida por voz
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>