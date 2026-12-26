<?php

// Psalm builds the Twig extensions, so their classes have to load: support/ and library/ follow PSR-4.
spl_autoload_register(static function (string $class): void {
    foreach (['support', 'library'] as $directory) {
        $file = __DIR__.'/'.$directory.'/'.strtr($class, '\\', '/').'.php';
        if (is_file($file)) {
            require_once $file;
        }
    }
});
