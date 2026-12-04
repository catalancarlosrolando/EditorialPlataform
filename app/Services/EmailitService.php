<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;

class EmailitService
{
    protected string $apiKey;
    protected string $from;
    protected string $apiUrl;

    public function __construct()
    {
        $this->apiKey = (string) (config('services.emailit.key') ?: getenv('EMAILIT_API_KEY') ?: env('EMAILIT_API_KEY', ''));
        $this->from = (string) (config('services.emailit.from') ?: config('mail.from.address') ?: 'hello@invitacion.me');
        $this->apiUrl = (string) (config('services.emailit.url') ?: 'https://api.emailit.com/v2/emails');
    }

    /**
     * Verifica si el servicio Emailit está configurado correctamente.
     */
    public function isAvailable(): bool
    {
        return !empty(trim($this->apiKey));
    }

    /**
     * Enviar un correo electrónico a través de la API de Emailit.
     *
     * @param string $to Dirección del destinatario
     * @param string $subject Asunto del correo
     * @param string $html Contenido HTML del correo
     * @param string|null $from Dirección del remitente (opcional)
     * @return array Resultado de la operación ['success' => bool, 'data' => mixed, 'error' => mixed]
     */
    public function send(string $to, string $subject, string $html, ?string $from = null): array
    {
        if (!$this->isAvailable()) {
            $msg = 'Emailit API key no configurada. Define EMAILIT_API_KEY en tu .env';
            Log::error($msg);
            return [
                'success' => false,
                'error' => $msg,
            ];
        }

        $sender = $from ?: $this->from;

        $payload = [
            'from' => $sender,
            'to' => $to,
            'subject' => $subject,
            'html' => $html,
        ];

        $ch = curl_init($this->apiUrl);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . $this->apiKey,
                'Content-Type: application/json',
            ],
            CURLOPT_POSTFIELDS => json_encode($payload),
            CURLOPT_TIMEOUT => 15,
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        if ($curlError) {
            Log::error('Error de conexión cURL con Emailit: ' . $curlError);
            return [
                'success' => false,
                'error' => $curlError,
            ];
        }

        $decoded = json_decode($response, true);

        if ($httpCode >= 200 && $httpCode < 300) {
            Log::info("Email enviado exitosamente con Emailit a {$to}", [
                'response' => $decoded,
            ]);
            return [
                'success' => true,
                'data' => $decoded,
            ];
        }

        Log::error("Error devuelto por Emailit al enviar a {$to} (HTTP {$httpCode}): {$response}");
        return [
            'success' => false,
            'code' => $httpCode,
            'error' => $decoded['message'] ?? $decoded['error'] ?? $response,
        ];
    }

    /**
     * Enviar email de verificación para un usuario.
     */
    public function sendVerificationEmail(User $user, ?string $verificationUrl = null): array
    {
        if (!$verificationUrl) {
            $expireMinutes = (int) env('AUTH_VERIFICATION_EXPIRE', 1440);
            $verificationUrl = URL::temporarySignedRoute(
                'verification.verify',
                Carbon::now()->addMinutes($expireMinutes),
                [
                    'id' => $user->getKey(),
                    'hash' => sha1($user->getEmailForVerification()),
                ]
            );
        }

        $subject = '✉️ Verifica tu dirección de email - ' . config('app.name');
        $html = view('emails.verify-email', [
            'user' => $user,
            'verificationUrl' => $verificationUrl,
        ])->render();

        return $this->send($user->email, $subject, $html);
    }

    /**
     * Enviar email de restablecimiento de contraseña para un usuario.
     */
    public function sendPasswordResetEmail(User $user, string $token): array
    {
        $resetUrl = url(config('app.front_url')
            . '/reset-password?token='
            . $token
            . '&email='
            . urlencode($user->email));

        $subject = '🔐 Restablecer Contraseña - ' . config('app.name');
        $html = view('emails.reset-password', [
            'user' => $user,
            'resetUrl' => $resetUrl,
            'token' => $token,
        ])->render();

        return $this->send($user->email, $subject, $html);
    }
}

