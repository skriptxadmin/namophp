<?php

namespace App\Helpers;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;

class Fast2Sms
{
    private string $key;

    private Client $client;

    private const BASE_URL = 'https://www.fast2sms.com';

    public function __construct()
    {
        $this->key = $_ENV['FAST2SMS_KEY'] ?? '';

        if ($this->key === '') {
            throw new \RuntimeException('FAST2SMS_KEY is not configured.');
        }

        $this->client = new Client([
            'base_uri' => self::BASE_URL,
            'timeout'  => 15,
        ]);
    }

    /**
     * Send OTP using Fast2SMS bulkV2 API.
     */
    public function send(string $mobile, string|int $otp): array
    {
        $response = $this->client->get('/dev/bulkV2', [
            'headers' => $this->getHeaders(),
            'query' => [
                'variables_values' => $otp,
                'route'            => 'otp',
                'numbers'          => $mobile,
            ],
        ]);

        return json_decode(
            $response->getBody()->getContents(),
            true
        ) ?? [];
    }

    /**
     * Send OTP using Fast2SMS OTP API.
     */
    public function send_post(string $mobile, string|int $otp): bool
    {
        $body = [
            'mobile' => $mobile,
            'otp'    => $otp,
            'otp_id' => uniqid('ezpze'),
        ];

        $this->client->post('/dev/otp/send', [
            'headers' => $this->getHeaders(true),
            'json'    => $body,
        ]);

        return true;
    }

    /**
     * Common API headers.
     */
    private function getHeaders(bool $json = false): array
    {
        $headers = [
            'Authorization' => $this->key,
            'Accept'        => 'application/json',
        ];

        if ($json) {
            $headers['Content-Type'] = 'application/json';
        }

        return $headers;
    }
}
