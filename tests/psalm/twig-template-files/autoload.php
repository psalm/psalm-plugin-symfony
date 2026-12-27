<?php

// The plugin builds the extension, and Psalm loads the classes that it names
spl_autoload_register(static function (string $class): void {
    $file = __DIR__.'/'.strtr($class, ['Library\\' => 'library/']).'.php';
    if (is_file($file)) {
        require_once $file;
    }
});
