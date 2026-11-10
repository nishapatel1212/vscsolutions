<?php

namespace App\Mail\Transport;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Symfony\Component\Mime\Email;
use Symfony\Component\Mime\MessageConverter;

/**
 * Sends mail through Hostinger's Mail API (https://api.mail.hostinger.com)
 * over HTTPS instead of raw SMTP. Used because this app's SMTP traffic is
 * blocked on the deployment network's egress (port 465/587/2525 all refuse
 * connections to mail.hostinger.com, confirmed via direct TCP test) — the
 * HTTPS-based Mail API is unaffected since port 443 is open.
 */
class HostingerMailTransport extends AbstractTransport
{
    public function __construct(
        private readonly string $apiToken,
        private readonly ?string $mailboxResourceId = null,
    ) {
        parent::__construct();
    }

    protected function doSend(SentMessage $message): void
    {
        $email = MessageConverter::toEmail($message->getOriginalMessage());

        $payload = [
            'to' => $this->addressList($email->getTo()),
            'subject' => $email->getSubject() ?? '',
        ];

        if ($cc = $this->addressList($email->getCc())) {
            $payload['cc'] = $cc;
        }

        if ($bcc = $this->addressList($email->getBcc())) {
            $payload['bcc'] = $bcc;
        }

        if ($text = $email->getTextBody()) {
            $payload['text'] = $text;
        }

        if ($html = $email->getHtmlBody()) {
            $payload['html'] = $html;
        }

        if ($fromName = $this->fromDisplayName($email)) {
            $payload['displayName'] = $fromName;
        }

        $attachments = $this->attachments($email);
        if ($attachments) {
            $payload['attachments'] = $attachments;
        }

        $mailboxResourceId = $this->mailboxResourceId ?? $this->resolveMailboxResourceId();

        $response = Http::withToken($this->apiToken)
            ->acceptJson()
            ->post("https://api.mail.hostinger.com/api/v1/mailboxes/{$mailboxResourceId}/send", $payload);

        if ($response->failed()) {
            throw new TransportException(
                'Hostinger Mail API send failed: ' . $response->status() . ' ' . $response->body()
            );
        }
    }

    /**
     * @return string[]
     */
    private function addressList(array $addresses): array
    {
        return array_map(fn ($address) => $address->getAddress(), $addresses);
    }

    private function fromDisplayName(Email $email): ?string
    {
        $from = $email->getFrom()[0] ?? null;

        return $from?->getName() ?: null;
    }

    private function attachments(Email $email): array
    {
        return array_map(function ($attachment) {
            $headers = $attachment->getPreparedHeaders();
            $filename = $headers->getHeaderParameter('Content-Disposition', 'filename') ?? 'attachment';

            return [
                'filename' => $filename,
                'content' => base64_encode($attachment->getBody()),
                'contentType' => $attachment->getMediaType() . '/' . $attachment->getMediaSubtype(),
                'encoding' => 'base64',
            ];
        }, $email->getAttachments());
    }

    /**
     * Looks up this token's mailbox resource id via GET /api/v1/me and
     * caches it — the Mail API's send endpoint is scoped to a specific
     * mailbox resource id, not just the token.
     */
    private function resolveMailboxResourceId(): string
    {
        return Cache::remember('hostinger_mail_mailbox_resource_id:' . md5($this->apiToken), now()->addDay(), function () {
            $response = Http::withToken($this->apiToken)->acceptJson()
                ->get('https://api.mail.hostinger.com/api/v1/me');

            if ($response->failed()) {
                throw new RuntimeException('Hostinger Mail API: could not resolve mailbox resource id — ' . $response->status() . ' ' . $response->body());
            }

            $mailboxes = $response->json('data.mailboxes', []);

            if (empty($mailboxes)) {
                throw new RuntimeException('Hostinger Mail API: token has no mailboxes.');
            }

            $fromAddress = config('mail.from.address');
            $match = collect($mailboxes)->first(fn ($mailbox) => ($mailbox['address'] ?? null) === $fromAddress);

            return ($match ?? $mailboxes[0])['resourceId'];
        });
    }

    public function __toString(): string
    {
        return 'hostinger';
    }
}
