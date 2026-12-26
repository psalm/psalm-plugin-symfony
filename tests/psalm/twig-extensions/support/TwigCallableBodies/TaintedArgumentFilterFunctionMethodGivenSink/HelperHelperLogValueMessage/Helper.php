<?php

namespace TwigCallableBodies\TaintedArgumentFilterFunctionMethodGivenSink\HelperHelperLogValueMessage;

/**
 * @psalm-api
 */
final class Helper
{
    public function helperLog105(string $value, string $message = '', string $file = 'app.log'): string
    {
        file_put_contents($file, $message); // error: TaintedFile

        return htmlspecialchars($value, ENT_QUOTES);
    }
}
