<?php
/* =========================================================
   AYUSH AYURVEDA - LOCAL TEST SERVER RULES (local-server.php)

   ONLY FOR TESTING ON YOUR OWN COMPUTER.

   PHP has a small web server built in. It is started with:
       php -S localhost:8000 local-server.php
   (or by double-clicking "start-local-server.bat").

   On Hostinger, the ".htaccess" file blocks private files such
   as ".env". PHP's small test server does not read ".htaccess",
   so this file repeats the same blocking rules for it.
   ========================================================= */

// This file only does something inside PHP's built-in test server.
// On a real web server (Hostinger) it refuses to run.
if (php_sapi_name() !== 'cli-server') {
    http_response_code(403);
    exit;
}

// The address that was asked for, e.g. "/css/style.css".
$path = rawurldecode((string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));

// The same private places that ".htaccess" blocks, written as patterns.
$blockedPatterns = [
    '#(^|/)\.#',                              // anything starting with a dot: .env, .git, .htaccess
    '#^/php/(includes|lib|storage)(/|$)#i',   // PHP helper files, PHPMailer, counters
    '#^/logs(/|$)#i',                         // the log files
    '#\.(md|bat)$#i',                         // the guides and the start file
    '#^/local-server\.php$#i',                // this file itself
];

foreach ($blockedPatterns as $pattern) {
    if (preg_match($pattern, $path)) {
        http_response_code(403);
        header('Content-Type: text/plain; charset=utf-8');
        echo '403 Forbidden';
        return true;   // "true" = this file has answered the request
    }
}

// "false" = let the test server answer normally: it shows the
// HTML, CSS, images and runs the two PHP endpoint files.
return false;
