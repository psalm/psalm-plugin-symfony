<?php // A sendmail transport is still a transport

namespace SendmailTransportShellTainting\SendmailTransportStillTransport;

use Symfony\Component\Mailer\Transport\SendmailTransport;
use Symfony\Component\Mailer\Transport\TransportInterface;

function describe(TransportInterface $transport): string
{
    return (string) $transport;
}

echo describe(new SendmailTransport());
