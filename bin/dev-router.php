<?php

/*
 * Router for PHP's built-in web server. Development only.
 *
 *   php -S 127.0.0.1:8000 -t public bin/dev-router.php
 *
 * Without it, the built-in server answers 404 for every address that contains
 * a dot (the CSS and JavaScript files served by AssetMapper in dev).
 */

$public = realpath(__DIR__.'/../public');
$path = parse_url($_SERVER['REQUEST_URI'], \PHP_URL_PATH) ?: '/';
$file = realpath($public.$path);

// A real file inside public/ is sent as it is.
if (false !== $file && is_file($file) && str_starts_with($file, $public.\DIRECTORY_SEPARATOR)) {
    return false;
}

$_SERVER['SCRIPT_FILENAME'] = $public.\DIRECTORY_SEPARATOR.'index.php';
$_SERVER['SCRIPT_NAME'] = '/index.php';

require $public.'/index.php';
