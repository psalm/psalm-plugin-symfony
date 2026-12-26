<?php // The client input is escaped before it joins the sendmail command

namespace SendmailTransportShellTainting\ClientInputEscapedBeforeJoinsSendmailCommand;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Mailer\Transport\SendmailTransport;

final class MailController
{
    public function __invoke(Request $request): void
    {
        new SendmailTransport('/usr/sbin/sendmail -t -f'.escapeshellarg((string) $request->query->get('sender')));
    }
}
