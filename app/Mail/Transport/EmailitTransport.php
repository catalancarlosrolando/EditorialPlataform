<?php

namespace App\Mail\Transport;

use App\Services\EmailitService;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Symfony\Component\Mime\MessageConverter;

class EmailitTransport extends AbstractTransport
{
    public function __construct(protected EmailitService $emailitService)
    {
        parent::__construct();
    }

    protected function doSend(SentMessage $message): void
    {
        $email = MessageConverter::toEmail($message->getOriginalMessage());

        $recipients = [];
        foreach ($email->getTo() as $address) {
            $recipients[] = $address->getAddress();
        }
        $to = implode(', ', $recipients);

        $fromAddress = null;
        $froms = $email->getFrom();
        if (!empty($froms)) {
            $fromAddress = $froms[0]->getAddress();
        }

        $subject = $email->getSubject() ?? '';

        $html = $email->getHtmlBody();
        if (is_resource($html)) {
            $html = stream_get_contents($html);
        }

        $body = $html ?: $email->getTextBody() ?: '';

        $result = $this->emailitService->send(
            to: $to,
            subject: $subject,
            html: $body,
            from: $fromAddress
        );

        if (!$result['success']) {
            throw new \RuntimeException('Error enviando correo a través de Emailit: ' . ($result['error'] ?? 'Error desconocido'));
        }
    }

    public function __toString(): string
    {
        return 'emailit';
    }
}

