<?php // The sendmail command is a literal

namespace SendmailTransportShellTainting\SendmailCommandLiteral;

use Symfony\Component\Mailer\Transport\SendmailTransport;

final class MailController
{
    public function __invoke(): void
    {
        new SendmailTransport('/usr/sbin/sendmail -t');
    }
}
