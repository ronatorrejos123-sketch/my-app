<?php
/**
 * PSR-4 Autoloader
 * 
 * Automatically loads classes following PSR-4 standard
 */

spl_autoload_register(function ($class) {
    // Base directory for the namespace prefix
    $baseDir = __DIR__ . '/../app/';
    
    // Does the class use the namespace prefix?
    $len = strlen('App\\');
    if (strncmp('App\\', $class, $len) !== 0) {
        // No, move to the next registered autoloader
        return;
    }
    
    // Get the relative class name
    $relativeClass = substr($class, $len);
    
    // Replace namespace separators with directory separators
    // and append .php
    $file = $baseDir . str_replace('\\', '/', $relativeClass) . '.php';
    
    // If the file exists, require it
    if (file_exists($file)) {
        require $file;
    }
});
