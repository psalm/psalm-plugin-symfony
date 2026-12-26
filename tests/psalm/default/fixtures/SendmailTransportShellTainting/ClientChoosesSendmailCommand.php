<?php // The client chooses the sendmail command

namespace SendmailTransportShellTainting\ClientChoosesSendmailCommand;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Mailer\Transport\SendmailTransport;

final class MailController
{
    public function __invoke(Request $request): void
    {
        new SendmailTransport('/usr/sbin/sendmail -t -f'.(string) $request->query->get('sender')); // error: TaintedShell
    }
}
