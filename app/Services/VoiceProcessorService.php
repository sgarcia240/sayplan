<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

class VoiceProcessorService
{
    public function processAudio(
        UploadedFile $audioFile,
        string $timezone = 'Europe/Madrid',
        array $existingEvents = []
    ): array {
        $apiKey = (string) config('services.gemini.key');
        if ($apiKey === '') {
            throw new RuntimeException('El servicio de voz no está configurado correctamente.');
        }

        $now = now($timezone)->format('Y-m-d H:i:s (l)');

        $rawContent = file_get_contents($audioFile->getRealPath());
        if ($rawContent === false || strlen($rawContent) < 500) {
            throw new RuntimeException('El audio grabado está vacío o es demasiado corto. Mantén pulsado un segundo más al hablar.');
        }

        $audioBase64 = base64_encode($rawContent);
        $rawMime = trim(explode(';', $audioFile->getMimeType() ?: 'audio/webm')[0]);

        // PHP finfo suele detectar WebM como "video/webm", lo que hace que Gemini busque fotogramas de vídeo
        $mimeType = match ($rawMime) {
            'video/webm', 'application/octet-stream', '' => 'audio/webm',
            'video/mp4' => 'audio/mp4',
            default => $rawMime,
        };

        $eventsContext = empty($existingEvents)
            ? '[]'
            : json_encode($existingEvents, JSON_UNESCAPED_UNICODE);

        $prompt = "Eres el asistente inteligente de SayPlan. Fecha y hora actual del usuario: {$now} ({$timezone}).
Entradas actuales en el calendario del usuario (eventos, listas/tareas y notas):
{$eventsContext}

Escucha el audio adjunto, transcríbelo literalmente y extrae la acción correspondiente.
Devuelve ÚNICAMENTE un objeto JSON válido con esta estructura exacta:
{
  \"action\": \"create\" | \"update\" | \"delete\",
  \"target_entry_id\": 123 | null,
  \"target_entry_ids\": [123, 124],
  \"raw_transcription\": \"Transcripción literal exacta de lo que dice el usuario\",
  \"type\": \"event\" | \"task\" | \"note\",
  \"title\": \"Título corto y claro\",
  \"content\": \"Detalles adicionales o null\",
  \"starts_at\": \"YYYY-MM-DD HH:MM:SS o null (solo si es event)\",
  \"ends_at\": \"YYYY-MM-DD HH:MM:SS o null\",
  \"is_all_day\": true | false,
  \"location\": \"Lugar mencionado o null\",
  \"items\": [\"item 1\", \"item 2\"],
  \"remove_items\": [\"item a quitar 1\"],
  \"comment\": \"Texto del comentario a añadir o null\"
}

Reglas estrictas para crear vs editar vs eliminar:
- NUNCA uses \"action\": \"create\" si la frase expresa intención de borrar o eliminar (ej. \"elimina...\", \"borra...\", \"quita...\", \"suprime...\") refiriéndose a una o varias entradas de la lista de entradas actuales.
- Para borrado múltiple (ej. 'borra todos los eventos', 'elimina todas las notas', 'borra todas las listas', 'elimina los eventos de mañana', 'borra todo'):
  - Usa \"action\": \"delete\".
  - Rellena \"target_entry_ids\" con TODOS los \"id\" de las entradas actuales que cumplan el criterio (por ejemplo, todos los que tengan \"type\": \"event\" si dice 'todos los eventos', o todos los ids si dice 'borra todo').
  - Pon en \"target_entry_id\" el primer id del array (o null si no hay coincidencias).
- Para borrado individual (ej. 'borra la reunión de mañana', 'elimina la lista de la compra', 'borra la lista'):
  - Busca la coincidencia más cercana en \"Entradas actuales en el calendario del usuario\" comparando el título parcial, sinónimos o los elementos de \"items\".
  - Usa \"action\": \"delete\", pon en \"target_entry_id\" el \"id\" exacto y en \"target_entry_ids\" pon [id].
- Cuando NO sea \"delete\", deja \"target_entry_ids\": [].
- Usa \"action\": \"update\" y pon en \"target_entry_id\" el \"id\" exacto de la entrada actual cuando el usuario pida:
  a) Cambiar, mover, retrasar, adelantar, renombrar, modificar o añadir ubicación/detalles a un evento existente (ej. 'cambia la reunión de mañana a las 6', 'mueve el dentista al jueves').
  b) Añadir, apuntar o incluir nuevos elementos a una lista/tarea existente (ej. 'añade pan y queso a la lista de la compra').
  c) Quitar, tachar, eliminar o borrar elementos concretos DENTRO de una lista existente (ej. 'quita la leche de la lista de la compra', 'borra el pan de comprar').
  d) Añadir un comentario o nota de grupo a una lista, tarea o evento existente (ej. 'comenta en la lista de la compra que ya compré el aceite', 'añade un comentario a la lista del viaje: llevar paraguas'). En ese caso pon en \"comment\" el texto del comentario (sin la frase introductoria 'añade un comentario...') y deja \"items\": [] y \"remove_items\": [].
- Si no se pide añadir un comentario a una entrada existente, pon \"comment\": null.
- Cuando sea \"update\":
  - Si es un evento (\"type\": \"event\"): conserva sin cambios los campos previos (title, starts_at, ends_at, location, is_all_day) que el usuario no haya pedido modificar, desplaza 'ends_at' si cambia 'starts_at', y pon \"items\": [] y \"remove_items\": [].
  - Si es una lista/tarea (\"type\": \"task\"): conserva el \"title\" original de la lista. Pon en \"items\" ÚNICAMENTE los elementos nuevos a añadir, y en \"remove_items\" los textos de los elementos existentes que el usuario pide quitar.
- Si la entrada realmente NO existe en la lista actual y el usuario está creando algo nuevo, usa \"action\": \"create\", \"target_entry_id\": null, \"target_entry_ids\": [] y \"remove_items\": [].

Reglas estrictas de formato y fechas:
- Si menciona una fecha, día de la semana o momento ('mañana', 'el viernes', 'el 20 de octubre'), type es 'event'.
- Si NO dice una hora concreta (ej. 'dentista el martes' o 'cumpleaños el viernes'), pon 'is_all_day': true, 'starts_at': 'YYYY-MM-DD 00:00:00' y 'ends_at': null. NUNCA inventes una hora como las 09:00 o las 12:00.
- Si SÍ dice una hora concreta (ej. 'el viernes a las 9' o 'mañana a las 17:30'), pon 'is_all_day': false y 'starts_at' con esa hora exacta.
- Si menciona cosas por hacer o comprar sin fecha concreta ('comprar leche y huevos'), type es 'task' y rellena 'items'.
- Si es una idea o dato suelto sin acción ni fecha, type es 'note' y 'items' es [].
- El campo \"location\" es siempre opcional: si el usuario menciona un lugar, dirección, comercio o restaurante (en un evento, nota o lista, ej. 'apunta comprar taladro en Leroy Merlin' o 'nota: restaurante La Taberna en calle Atocha'), ponlo en \"location\"; si no menciona ningún lugar, pon null.";

        $payload = [
            'contents' => [
                [
                    'parts' => [
                        ['text' => $prompt],
                        [
                            'inline_data' => [
                                'mime_type' => $mimeType,
                                'data' => $audioBase64,
                            ],
                        ],
                    ],
                ],
            ],
            'generationConfig' => [
                'temperature' => 0.1,
                'responseMimeType' => 'application/json',
            ],
        ];

        // Modelos válidos y rápidos en orden de prioridad
        $models = ['gemini-3.5-flash-lite', 'gemini-3-flash-preview'];
        $lastError = '';

        foreach ($models as $model) {
            try {
                $request = Http::withHeaders([
                    'x-goog-api-key' => $apiKey,
                ])->timeout(15)->connectTimeout(5);

                if (app()->environment('local')) {
                    $request = $request->withoutVerifying();
                }

                $response = $request->post(
                    "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent",
                    $payload
                );
            } catch (Throwable $e) {
                $lastError = "Excepción ({$model}): " . $e->getMessage();
                continue;
            }

            if ($response->successful()) {
                $jsonText = (string) $response->json('candidates.0.content.parts.0.text', '');
                $cleanJson = preg_replace('/^```(?:json)?\s*|\s*```$/m', '', trim($jsonText));
                $structured = json_decode($cleanJson, true);

                if (is_array($structured) && isset($structured[0]) && is_array($structured[0])) {
                    $structured = $structured[0];
                }

                if (is_array($structured) && isset($structured['action'])) {
                    return $structured;
                }

                $lastError = "Respuesta JSON inválida de Gemini ({$model})";
                continue;
            }

            $lastError = "HTTP {$response->status()} ({$model}): " . $response->body();

            // Solo pasa al modelo de respaldo si hay saturación temporal (429/503), no encontrado (404) o error de servidor
            if (! in_array($response->status(), [404, 429, 500, 502, 503, 504], true)) {
                break;
            }
        }

        Log::error('Error procesando audio con Gemini: ' . $lastError);

        throw new RuntimeException('No se pudo procesar el audio en este momento. Inténtalo de nuevo en unos segundos.');
    }
}