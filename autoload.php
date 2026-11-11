<?php
spl_autoload_register(function ($class) {
    $parts = explode('\\', ltrim($class, '\\'));
    $className = array_pop($parts);
    $directories = array_map('strtolower', $parts);
    $path = array_merge($directories, [$className . '.php']);
    $file = __DIR__ . DIRECTORY_SEPARATOR . implode(DIRECTORY_SEPARATOR, $path);

    if (file_exists($file)) {
        require_once $file;
        return true;
    }
    return false;
});