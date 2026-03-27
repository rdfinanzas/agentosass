<?php

namespace App\Services;

use GuzzleHttp\Exception\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;

class HomeService
{
    /**
     * Get home page data.
     */
    public function getHomePageData(): array
    {
        try {
            return [
                'success' => true,
                'data' => [
                    'pageTitle' => getAppSettings('name', 'WhatsJet SaaS'),
                    'pageDescription' => 'WhatsApp Marketing Platform',
                ],
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage(),
                'status' => 500,
            ];
        }
    }

    /**
     * Process contact email.
     */
    public function processContactEmail($inputData): array
    {
        try {
            if (getAppSettings('enable_recaptcha') && !$this->verifyRecaptcha($inputData)) {
                return [
                    'success' => false,
                    'message' => __tr('Invalid Recaptcha'),
                    'status' => 400,
                ];
            }

            $emailData = [
                'userName' => $inputData['full_name'],
                'senderEmail' => $inputData['email'],
                'subject' => $inputData['subject'],
                'messageText' => $inputData['message'],
            ];

            $contactEmail = getAppSettings('contact_email', config('mail.from.address'));

            Mail::raw($emailData['messageText'], function ($message) use ($emailData, $contactEmail) {
                $message->to($contactEmail)
                    ->subject($emailData['subject'])
                    ->from($emailData['senderEmail'], $emailData['userName']);
            });

            return [
                'success' => true,
                'message' => __tr('Thank you for contacting us, your request has been submitted successfully, we will get back to you soon.'),
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => __tr('Failed to send email'),
                'status' => 500,
            ];
        }
    }

    /**
     * Verify reCAPTCHA.
     */
    public function verifyRecaptcha($inputData): bool
    {
        $recaptchaToken = $inputData['g-recaptcha-response'] ?? null;

        if (!$recaptchaToken) {
            return false;
        }

        try {
            $response = Http::asForm()->post('https://www.google.com/recaptcha/api/siteverify', [
                'secret' => getAppSettings('recaptcha_secret_key'),
                'response' => $recaptchaToken,
                'remoteip' => request()->ip(),
            ]);

            $responseData = $response->json();

            return isset($responseData['success']) && $responseData['success'] === true;
        } catch (RequestException $e) {
            return false;
        }
    }

    /**
     * Generate QR code data.
     */
    public function generateQrCode($request): array
    {
        try {
            $upiAddress = base64_decode($request['url'] ?? '');

            if (!$upiAddress) {
                return [
                    'success' => false,
                    'message' => __tr('Invalid URL'),
                    'status' => 400,
                ];
            }

            return [
                'success' => true,
                'data' => [
                    'qrData' => $upiAddress,
                ],
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage(),
                'status' => 500,
            ];
        }
    }
}