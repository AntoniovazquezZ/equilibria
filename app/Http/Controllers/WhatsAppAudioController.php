<?php

namespace App\Http\Controllers;

use App\Models\Transcription;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use OpenAI;
use Twilio\Rest\Client;

class WhatsAppAudioController extends Controller
{
    /**
     * Handle incoming WhatsApp messages
     */
    public function webhook(Request $request)
    {
        Log::info('WhatsApp Audio webhook received', $request->all());

        $from = $request->input('From'); // e.g., whatsapp:+5215512345678
        $numMedia = (int) $request->input('NumMedia', 0);
        $messageBody = $request->input('Body', '');

        // Check if message contains media (audio)
        if ($numMedia > 0) {
            $mediaContentType = $request->input('MediaContentType0');
            $mediaUrl = $request->input('MediaUrl0');

            // Check if it's an audio file
            if (str_contains($mediaContentType, 'audio')) {
                try {
                    // Send immediate response
                    $this->sendWhatsAppMessage($from, '🎤 Audio recibido. Transcribiendo... ⏳');

                    // Download and transcribe audio
                    $transcription = $this->processAudio($mediaUrl, $from);

                    // Send transcription back
                    $message = "📝 *Transcripción:*\n\n" . $transcription;
                    $this->sendWhatsAppMessage($from, $message);

                } catch (\Exception $e) {
                    Log::error('Error processing audio', [
                        'error' => $e->getMessage(),
                        'from' => $from
                    ]);
                    $this->sendWhatsAppMessage($from, '❌ Error al transcribir el audio. Por favor intenta de nuevo.');
                }
            } else {
                $this->sendWhatsAppMessage($from, '❌ Solo puedo transcribir archivos de audio. Por favor envía una nota de voz.');
            }
        } else {
            // No media, check for help commands
            if (preg_match('/^(ayuda|help|audio|transcri)/i', trim($messageBody))) {
                $helpMessage = "🎙️ *Sistema de Transcripción de Audio*\n\n"
                    . "📌 *Cómo usar:*\n"
                    . "1. Graba una nota de voz en WhatsApp\n"
                    . "2. Envíamela\n"
                    . "3. Recibirás la transcripción en segundos\n\n"
                    . "💡 *Tip:* Habla claro y en un lugar sin mucho ruido para mejores resultados.\n\n"
                    . "───────────────────\n\n"
                    . "💰 *Sistema de Gastos/Ingresos*\n\n"
                    . "Para registrar gastos o ingresos, envía mensajes como:\n"
                    . "• \"Gasté 150 pesos en gasolina\"\n"
                    . "• \"Compré café por \$45\"\n"
                    . "• \"Ingreso de 5000 por venta\"";
                $this->sendWhatsAppMessage($from, $helpMessage);
            }
        }

        return response()->json(['status' => 'success']);
    }

    /**
     * Download and transcribe audio
     */
    private function processAudio($mediaUrl, $from)
    {
        // Get Twilio credentials
        $twilioSid = config('services.twilio.sid');
        $twilioToken = config('services.twilio.token');

        // Download audio file from Twilio
        $response = Http::withBasicAuth($twilioSid, $twilioToken)
            ->get($mediaUrl);

        if (!$response->successful()) {
            throw new \Exception('Failed to download audio from Twilio');
        }

        // Save audio temporarily
        $audioContent = $response->body();
        $filename = 'whatsapp_audio_' . time() . '.ogg';
        $path = 'transcriptions/whatsapp/' . $filename;
        Storage::disk('public')->put($path, $audioContent);

        try {
            // Transcribe with Whisper
            $client = OpenAI::client(config('services.openai.key'));

            $transcriptionResponse = $client->audio()->transcribe([
                'model' => 'whisper-1',
                'file' => fopen(storage_path('app/public/' . $path), 'r'),
                'response_format' => 'verbose_json',
            ]);

            $transcriptionText = $transcriptionResponse->text;
            $language = $transcriptionResponse->language ?? null;
            $duration = $transcriptionResponse->duration ?? null;

            // Find user by phone number (remove whatsapp: prefix)
            $phoneNumber = str_replace('whatsapp:', '', $from);
            $user = \App\Models\User::where('phone', $phoneNumber)->first();

            // Save transcription to database if user found
            if ($user) {
                Transcription::create([
                    'user_id' => $user->id,
                    'original_filename' => $filename,
                    'audio_path' => $path,
                    'transcription' => $transcriptionText,
                    'language' => $language,
                    'duration' => $duration,
                    'status' => 'completed',
                ]);
            }

            return $transcriptionText;

        } catch (\Exception $e) {
            Log::error('Transcription error', ['error' => $e->getMessage()]);
            throw $e;
        }
    }

    /**
     * Send WhatsApp message via Twilio
     */
    private function sendWhatsAppMessage($to, $message)
    {
        try {
            $twilioSid = config('services.twilio.sid');
            $twilioToken = config('services.twilio.token');
            $twilioWhatsAppNumber = config('services.twilio.whatsapp_number');

            $twilio = new Client($twilioSid, $twilioToken);

            $twilio->messages->create(
                $to,
                [
                    'from' => $twilioWhatsAppNumber,
                    'body' => $message,
                ]
            );

            Log::info('WhatsApp message sent', ['to' => $to, 'message' => substr($message, 0, 50)]);
        } catch (\Exception $e) {
            Log::error('Failed to send WhatsApp message', [
                'error' => $e->getMessage(),
                'to' => $to
            ]);
        }
    }
}
