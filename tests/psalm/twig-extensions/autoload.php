<?php

// The plugin builds the Twig extensions, so PHP has to find their classes. The namespace of a class names its file in
// fixtures/ or support/. A fixture declares its extension before the first call of untrusted() or twig(): these are
// declared for Psalm only, so loading the fixture stops there.
spl_autoload_register(static function (string $class): void {
    $path = strtr($class, '\\', '/');
    foreach ([$path, "library/$path", 'support/'.dirname($path), 'fixtures/'.dirname($path)] as $file) {
        if (is_file(__DIR__."/$file.php")) {
            try {
                require_once __DIR__."/$file.php";
            } catch (Error) {
            }
        }
    }
});
