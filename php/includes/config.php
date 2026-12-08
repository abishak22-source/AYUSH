<?php
/* =========================================================
   AYUSH AYURVEDA - SETTINGS (php/includes/config.php)

   WHAT THIS FILE DOES
   It collects every setting the email code needs in ONE place.

   The emails are sent through GMAIL with SMTP.

   NO email setting is written in this file. They are all read
   from a separate file called ".env", which is never uploaded
   to GitHub:
     MAIL_HOST, MAIL_PORT, MAIL_ENCRYPTION   Gmail's mail server
     MAIL_USERNAME, MAIL_PASSWORD            the Gmail login (SECRET)
     MAIL_FROM_ADDRESS, MAIL_FROM_NAME       the sender customers see
     MAIL_TO_ADDRESS                         who receives the enquiries
   See ".env.example" in the project folder for the full list.

   WORDS YOU WILL SEE A LOT IN PHP
     $name     a variable (a named value). PHP names start with "$".
     function  a named block of code we can run when needed
     array     a list of values, written with [ ]
     //        a one-line comment (PHP ignores it)
   ========================================================= */

// Stop here if somebody opens this file directly in the browser.
// (The endpoint files define AYUSH_APP before they load this file.)
if (!defined('AYUSH_APP')) {
    http_response_code(403);
    exit;
}

// Reads a ".env" file and returns its settings as an array.
// Each line of the file looks like this:   NAME=value
// Lines that start with "#" are comments and are skipped.
function readEnvFile($path)
{
    $settings = [];
    if (!is_file($path) || !is_readable($path)) {
        return $settings;
    }

    // file() reads the whole file into a list of lines.
    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines === false) {
        return $settings;
    }

    foreach ($lines as $line) {
        $line = trim($line);
        // Skip comments and lines without an "=" sign.
        if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) {
            continue;
        }
        // Split at the FIRST "=" only, so a password may contain "=".
        list($name, $value) = explode('=', $line, 2);
        $name = trim($name);
        $value = trim($value);

        // Remove quotes around the value:  "abc"  or  'abc'  becomes  abc
        $length = strlen($value);
        if ($length >= 2) {
            $first = $value[0];
            $last = $value[$length - 1];
            if (($first === '"' && $last === '"') || ($first === "'" && $last === "'")) {
                $value = substr($value, 1, -1);
            }
        }
        $settings[$name] = $value;
    }
    return $settings;
}

// Finds the ".env" file and returns its settings.
// It looks in two places and uses the first file it finds:
//   1. ONE FOLDER ABOVE the website folder (best: this folder can
//      never be opened from the internet). On Hostinger that is the
//      folder that contains "public_html".
//   2. The website folder itself (next to index.html). The ".htaccess"
//      file blocks visitors from opening it there.
function loadEnvSettings()
{
    $websiteFolder = dirname(__DIR__, 2);          // .../public_html
    $folderAbove = dirname($websiteFolder);        // one level higher

    $possiblePaths = [
        $folderAbove . '/.env',
        $websiteFolder . '/.env',
    ];

    foreach ($possiblePaths as $path) {
        $settings = readEnvFile($path);
        if (!empty($settings)) {
            return $settings;
        }
    }
    return [];
}

// Some settings also have an OLDER name. If the normal name is not
// in ".env", the older name is tried, so an older ".env" keeps working.
//   normal name          =>  older name
function getOlderSettingName($name)
{
    $olderNames = [
        'MAIL_HOST'         => 'SMTP_HOST',
        'MAIL_PORT'         => 'SMTP_PORT',
        'MAIL_ENCRYPTION'   => 'SMTP_ENCRYPTION',
        'MAIL_USERNAME'     => 'SMTP_USERNAME',
        'MAIL_PASSWORD'     => 'SMTP_PASSWORD',
        'MAIL_FROM_ADDRESS' => 'SMTP_FROM_EMAIL',
        'MAIL_TO_ADDRESS'   => 'ADMIN_EMAIL',
    ];
    return isset($olderNames[$name]) ? $olderNames[$name] : '';
}

// Returns ONE setting.
// A real server environment variable wins; otherwise the value from
// the ".env" file is used; otherwise the older name is tried;
// otherwise the default value.
function getSetting($env, $name, $default = '')
{
    $serverValue = getenv($name);
    if ($serverValue !== false && $serverValue !== '') {
        return $serverValue;
    }
    if (isset($env[$name]) && $env[$name] !== '') {
        return $env[$name];
    }
    $olderName = getOlderSettingName($name);
    if ($olderName !== '') {
        return getSetting($env, $olderName, $default);
    }
    return $default;
}

// Returns ALL settings as one array. The rest of the code calls
// this once and then reads values like $config['smtp_username'].
function getConfig()
{
    $env = loadEnvSettings();

    // The Gmail address is needed twice below, so read it once here.
    $username = trim(getSetting($env, 'MAIL_USERNAME'));

    return [
        // ----- Gmail's mail server -----
        // SMTP is the standard way to hand an email to a mail server.
        // If a line is missing in ".env", Gmail's normal value is used
        // (the third value in each line below).
        'smtp_host'       => trim(getSetting($env, 'MAIL_HOST', 'smtp.gmail.com')),
        'smtp_port'       => (int) getSetting($env, 'MAIL_PORT', '587'),
        // "STARTTLS" (port 587): the connection starts normally and then
        // switches to encrypted before the login is sent.
        'smtp_security'   => strtoupper(trim(getSetting($env, 'MAIL_ENCRYPTION', 'tls'))),

        // ----- The Gmail login (SECRET: comes from the ".env" file) -----
        // MAIL_USERNAME = the full Gmail address that sends the emails
        // MAIL_PASSWORD = a 16-letter "App Password" made in the Google
        //                 account. NOT the normal Gmail password.
        // Google shows the App Password in four groups ("abcd efgh ijkl mnop").
        // The spaces are not part of it, so they are removed here.
        'smtp_username'   => $username,
        'smtp_password'   => str_replace(' ', '', getSetting($env, 'MAIL_PASSWORD')),

        // ----- Who the emails are from and who receives enquiries -----
        // MAIL_FROM_ADDRESS = the sender address customers see. If the line
        // is missing, the Gmail address itself is used.
        'from_email'      => trim(getSetting($env, 'MAIL_FROM_ADDRESS', $username)),
        'from_name'       => getSetting($env, 'MAIL_FROM_NAME', 'Ayush Ayurveda Singapore'),
        // MAIL_TO_ADDRESS = the address that receives every enquiry.
        'admin_email'     => trim(getSetting($env, 'MAIL_TO_ADDRESS')),

        // ----- Test mode -----
        // "smtp" = really send the emails (the normal setting).
        // "test" = do NOT send emails; see isTestMode() below.
        'mail_mode'       => strtolower(getSetting($env, 'MAIL_MODE', 'smtp')),

        // ----- Spam protection (safe to change here) -----
        // A real visitor needs a few seconds to fill in the form.
        // A form that is sent faster than this is treated as a robot.
        'min_seconds_to_fill' => 3,
        // How many enquiries one visitor (one internet address) may send per hour.
        'max_per_hour'        => 10,
        // If exactly the same enquiry arrives again within this many seconds
        // (for example a double click), it is not emailed a second time.
        'duplicate_seconds'   => 120,

        // ----- Sending the emails (see php/includes/queue.php) -----
        // If sending fails (for example Gmail is busy), it is tried again
        // later. After this many attempts the enquiry is moved to
        // php/storage/enquiries/failed/ and a note is written to the error log.
        'max_send_attempts'   => 5,
        // How many minutes to wait before a failed enquiry is tried again.
        'retry_minutes'       => 5,

        // ----- Folders -----
        // Small working files (rate-limit counters, enquiries waiting to be
        // emailed, saved test emails).
        'storage_folder'  => dirname(__DIR__) . '/storage',
        // The log files (error.log, developer.log): the "logs" folder
        // next to index.html. dirname(__DIR__, 2) = two folders up from here.
        'logs_folder'     => dirname(__DIR__, 2) . '/logs',
    ];
}

// Returns true when the request comes from THIS computer, which is
// the case when you test with the local server (http://localhost:8000).
// "127.0.0.1" and "::1" are the two ways a computer names itself.
function isLocalRequest()
{
    $address = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '';
    return $address === '127.0.0.1' || $address === '::1';
}

// TEST MODE: the form is checked exactly as usual, but no email is
// sent. It lets you test the form without any Gmail login.
// Two things must BOTH be true:
//   1. the ".env" file says  MAIL_MODE=test
//   2. the request comes from your own computer
// Because of rule 2, test mode can never be active for real visitors
// on the live website, even if MAIL_MODE=test is left in ".env".
function isTestMode($config)
{
    return $config['mail_mode'] === 'test' && isLocalRequest();
}

// Checks that the settings in ".env" were filled in correctly.
// Returns a list of the problems (empty list = all good).
// The list only ever contains setting NAMES, never their values.
function getMissingSettings($config)
{
    $missing = [];

    // The mail server must be named, with a sensible port number.
    if ($config['smtp_host'] === '') {
        $missing[] = 'MAIL_HOST is empty';
    }
    if ($config['smtp_port'] < 1 || $config['smtp_port'] > 65535) {
        $missing[] = 'MAIL_PORT is not a valid port number (Gmail uses 587)';
    }
    // Only encrypted connections are allowed.
    if (!in_array($config['smtp_security'], ['STARTTLS', 'TLS', 'SSL'], true)) {
        $missing[] = 'MAIL_ENCRYPTION must be tls (Gmail, port 587) or ssl (port 465)';
    }

    // The Gmail address must be there and must look like an email address.
    if ($config['smtp_username'] === '') {
        $missing[] = 'MAIL_USERNAME is empty';
    } elseif (filter_var($config['smtp_username'], FILTER_VALIDATE_EMAIL) === false) {
        $missing[] = 'MAIL_USERNAME is not a valid email address';
    }

    // The App Password must be there.
    if ($config['smtp_password'] === '') {
        $missing[] = 'MAIL_PASSWORD is empty';
    }

    // The sender address must be a real email address.
    if (filter_var($config['from_email'], FILTER_VALIDATE_EMAIL) === false) {
        $missing[] = 'MAIL_FROM_ADDRESS is not a valid email address';
    }

    // The admin address must be a real email address, otherwise the
    // enquiry could not be delivered.
    if ($config['admin_email'] === '') {
        $missing[] = 'MAIL_TO_ADDRESS is empty';
    } elseif (filter_var($config['admin_email'], FILTER_VALIDATE_EMAIL) === false) {
        $missing[] = 'MAIL_TO_ADDRESS is not a valid email address';
    }
    return $missing;
}
