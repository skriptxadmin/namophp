<?php

namespace App\Helpers;

use Mailgun\Mailgun as MailgunSdk;
use Mailgun\Exception\HttpClientException;
use Mailgun\Model\Message\SendResponse;

class Mailgun
{
    private string $key;

    private string $domain;

    private MailgunSdk $mg;

    public function __construct()
    {
        $this->key = $_ENV['MAILGUN_KEY'] ?? '';
        $this->domain = $_ENV['MAILGUN_DOMAIN'] ?? '';

        if ($this->key === '' || $this->domain === '') {
            throw new \RuntimeException(
                'Mailgun configuration is incomplete.'
            );
        }

        $this->mg = MailgunSdk::create($this->key);
    }

    /**
     * Send an email using Mailgun.
     *
     * Required:
     * - to
     * - subject
     * - text or html
     *
     * Optional:
     * - from
     */
    public function send(array $args): SendResponse|string|false
    {
        if (empty($args['from'])) {
            $args['from'] = 'postmaster@' . $this->domain;
        }

        if (empty($args['to'])) {
            return 'To address is not available';
        }

        try {
            return $this->mg
                ->messages()
                ->send($this->domain, $args);

        } catch (\Throwable $e) {
            return false;
        }
    }
}
