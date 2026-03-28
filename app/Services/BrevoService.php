<?php

namespace App\Services;

use GuzzleHttp\Client;
use Illuminate\Support\Facades\Log;

class BrevoService
{
    protected $client;
    protected $apiKey;

    public function __construct()
    {
        $this->apiKey = env('BREVO_API_KEY');
        $this->client = new Client([
            'base_uri' => 'https://api.brevo.com/v3/',
            'headers' => [
                'api-key' => $this->apiKey,
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
            ],
            'timeout' => 30,
        ]);
    }

    /**
     * Send a transactional email.
     *
     * @param string $to
     * @param string $subject
     * @param string $htmlContent
     * @param string|null $textContent
     * @param string|null $fromEmail
     * @param string|null $fromName
     * @return array
     */
    public function sendEmail(string $to, string $subject, string $htmlContent, ?string $textContent = null, ?string $fromEmail = null, ?string $fromName = null): array
    {
        try {
            $fromEmail = $fromEmail ?? env('BREVO_FROM_EMAIL', 'ruizdiazhectorf@gmail.com');
            $fromName = $fromName ?? env('BREVO_FROM_NAME', 'Agento');

            $payload = [
                'sender' => [
                    'email' => $fromEmail,
                    'name' => $fromName,
                ],
                'to' => [
                    ['email' => $to]
                ],
                'subject' => $subject,
                'htmlContent' => $htmlContent,
                'textContent' => $textContent ?? '',
                'tags' => ['transactional'],
            ];

            $response = $this->client->post('smtp/email', [
                'json' => $payload
            ]);

            $body = json_decode($response->getBody(), true);

            Log::info('Email sent via Brevo', [
                'to' => $to,
                'subject' => $subject,
                'response' => $body,
            ]);

            return [
                'success' => true,
                'message_id' => $body['messageId'] ?? null,
                'response' => $body,
            ];
        } catch (\Exception $e) {
            Log::error('Failed to send email via Brevo', [
                'to' => $to,
                'subject' => $subject,
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Send email verification link.
     *
     * @param string $to
     * @param string $verificationUrl
     * @return array
     */
    public function sendVerificationEmail(string $to, string $verificationUrl): array
    {
        $subject = 'Verifica tu cuenta de Agento';
        $htmlContent = $this->getVerificationTemplate($verificationUrl);
        $textContent = "Hola,\n\nPor favor verifica tu cuenta haciendo clic en el siguiente enlace:\n\n" . $verificationUrl . "\n\nSi no creaste esta cuenta, puedes ignorar este email.\n\nSaludos,\nEl equipo de Agento";

        return $this->sendEmail($to, $subject, $htmlContent, $textContent);
    }

    /**
     * Send welcome email.
     *
     * @param string $to
     * @param string $name
     * @return array
     */
    public function sendWelcomeEmail(string $to, string $name = ''): array
    {
        $subject = '¡Bienvenido a Agento!';
        $htmlContent = $this->getWelcomeTemplate($name);
        $textContent = "Hola " . $name . ",\n\n¡Bienvenido a Agento! Tu cuenta ha sido creada exitosamente.\n\nRecibirás $5 de crédito gratuito para comenzar a usar la plataforma.\n\nSaludos,\nEl equipo de Agento";

        return $this->sendEmail($to, $subject, $htmlContent, $textContent);
    }

    /**
     * Get verification email template.
     *
     * @param string $verificationUrl
     * @return string
     */
    protected function getVerificationTemplate(string $verificationUrl): string
    {
        return '<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifica tu cuenta</title>
</head>
<body style="font-family: Arial, sans-serif; line-height: 1.6; color: #333; max-width: 600px; margin: 0 auto; padding: 20px;">
    <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); padding: 30px; text-align: center; border-radius: 10px 10px 0 0;">
        <h1 style="color: white; margin: 0; font-size: 28px;">🎉 Agento</h1>
    <p style="color: rgba(255,255,255,0.9); margin: 10px 0 0 0;">Tu plataforma de IA para WhatsApp</p>
    </div>
    <div style="background: #f9f9f9; padding: 40px 30px; border-radius: 0 0 10px 10px;">
        <h2 style="color: #333; margin-top: 0;">Verifica tu cuenta</h2>
        <p>Gracias por registrarte en Agento. Para completar tu registro, por favor verifica tu cuenta haciendo clic en el botón de abajo:</p>

        <div style="text-align: center; margin: 30px 0;">
            <a href="' . $verificationUrl . '" style="display: inline-block; background: #667eea; color: white; padding: 15px 40px; text-decoration: none; border-radius: 50px; font-weight: bold; font-size: 16px;">
                ✓ Verificar mi cuenta
            </a>
        </div>

        <p style="color: #666; font-size: 14px;">O copia y pega este enlace en tu navegador:</p>
        <p style="background: #fff; padding: 15px; border-radius: 5px; word-break: break-all; color: #667eea; margin: 0;">' . $verificationUrl . '</p>

        <p style="color: #666; font-size: 14px; margin-top: 30px;">Si no creaste esta cuenta, puedes ignorar este email de forma segura.</p>

        <hr style="border: none; border-top: 1px solid #e0e0e0; margin: 30px 0;">

        <p style="color: #666; font-size: 14px; margin: 0;">Saludos,<br><strong>El equipo de Agento</strong></p>
    </div>
</body>
</html>';
    }

    /**
     * Get welcome email template.
     *
     * @param string $name
     * @return string
     */
    protected function getWelcomeTemplate(string $name = ''): string
    {
        $greeting = $name ? "Hola {$name}," : "Hola,";

        return '<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>¡Bienvenido a Agento!</title>
</head>
<body style="font-family: Arial, sans-serif; line-height: 1.6; color: #333; max-width: 600px; margin: 0 auto; padding: 20px;">
    <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); padding: 30px; text-align: center; border-radius: 10px 10px 0 0;">
        <h1 style="color: white; margin: 0; font-size: 28px;">🎉 Agento</h1>
        <p style="color: rgba(255,255,255,0.9); margin: 10px 0 0 0;">Tu plataforma de IA para WhatsApp</p>
    </div>
    <div style="background: #f9f9f9; padding: 40px 30px; border-radius: 0 0 10px 10px;">
        <h2 style="color: #333; margin-top: 0;">¡Bienvenido a Agento!</h2>
        <p>' . $greeting . '</p>
        <p>Tu cuenta ha sido creada exitosamente. Estamos emocionados de tenerte con nosotros.</p>

        <div style="background: white; border-left: 4px solid #667eea; padding: 20px; margin: 20px 0; border-radius: 5px;">
            <h3 style="color: #667eea; margin-top: 0;">🎁 ¡Tienes $5 de crédito!</h3>
            <p style="margin: 0;">Hemos agregado <strong>$5 USD de crédito gratuito</strong> a tu cuenta para que puedas comenzar a explorar todas las funcionalidades de nuestra plataforma.</p>
        </div>

        <h3 style="color: #333;">¿Qué puedes hacer ahora?</h3>
        <ul style="color: #666;">
            <li>Configurar tu asistente de IA</li>
            <li>Conectar tu WhatsApp Business</li>
            <li>Crear tus primeros chatbots</li>
            <li>Automatizar tus respuestas</li>
        </ul>

        <div style="text-align: center; margin: 30px 0;">
            <a href="' . url('/vendor/console') . '" style="display: inline-block; background: #667eea; color: white; padding: 15px 40px; text-decoration: none; border-radius: 50px; font-weight: bold; font-size: 16px;">
                → Ir a mi consola
            </a>
        </div>

        <p style="color: #666; font-size: 14px;">Si tienes alguna pregunta, no dudes en contactarnos.</p>

        <hr style="border: none; border-top: 1px solid #e0e0e0; margin: 30px 0;">

        <p style="color: #666; font-size: 14px; margin: 0;">Saludos,<br><strong>El equipo de Agento</strong></p>
    </div>
</body>
</html>';
    }
}
