<?php
/* =========================================================
   AYUSH AYURVEDA - HELPER FUNCTIONS (php/includes/helpers.php)

   Small functions that the two endpoint files share:
     1. Starting up safely (error settings, session)
     2. Sending a JSON answer back to the browser
     3. CSRF protection
     4. Spam protection (rate limit)
     5. Error log
   ========================================================= */

// Stop here if somebody opens this file directly in the browser.
if (!defined('AYUSH_APP')) {
    http_response_code(403);
    exit;
}


/* =========================================================
   1. STARTING UP
   ========================================================= */

// Prepares PHP for an endpoint that answers with JSON.
function startEndpoint()
{
    // Never show PHP error messages to visitors: they can reveal
    // file names and settings. Errors go to the log instead.
    ini_set('display_errors', '0');
    error_reporting(E_ALL);

    // Use Singapore time for dates (error log, test email file names,
    // and the "not in the past" check of the preferred date).
    date_default_timezone_set('Asia/Singapore');

    // Tell the browser: the answer is JSON, and do not keep a copy of it.
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, max-age=0');
    header('X-Content-Type-Options: nosniff');
}

// Starts the "session".
// A session lets the server remember one visitor between two requests.
// The browser gets a cookie with a random id; the data itself (for
// example the CSRF token) stays on the server.
function startSecureSession()
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    // true when the website is opened with https://
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https');

    session_name('ayush_session');
    session_set_cookie_params([
        'lifetime' => 0,          // the cookie is deleted when the browser closes
        'path'     => '/',
        'secure'   => $isHttps,   // on https the cookie is only sent over https
        'httponly' => true,       // JavaScript cannot read the cookie
        'samesite' => 'Lax',      // other websites cannot send it with a form
    ]);
    session_start();
}


/* =========================================================
   2. JSON ANSWERS
   Every answer has the same shape, so the JavaScript in
   assets/js/script.js always knows what to expect:
     { "ok": true,  "message": "..." }
     { "ok": false, "message": "...", "errors": { "email": "..." } }
   ========================================================= */

// Sends a JSON answer and stops the script.
//   $statusCode = the HTTP status number (200 = fine, 422 = form has
//                 mistakes, 403 = not allowed, 429 = too many, 500 = server problem)
function sendJson($statusCode, $data)
{
    http_response_code($statusCode);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function sendSuccess($message)
{
    sendJson(200, ['ok' => true, 'message' => $message]);
}

// Sends a JSON answer and then KEEPS RUNNING (it does not stop the
// script like sendJson does).
// This is what makes the Thank You message fast: the browser gets its
// answer at once, and the slow work (sending the emails through Gmail)
// is done afterwards, while the visitor is already reading the message.
function sendJsonAndContinue($statusCode, $data)
{
    // Keep running even though the browser has its answer and is gone.
    ignore_user_abort(true);
    // Sending emails may take a while; allow up to 2 minutes.
    @set_time_limit(120);

    // Save the session and let go of it. While a session is open, every
    // other request of the same visitor has to wait for it.
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_write_close();
    }

    $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

    // Throw away anything PHP was still holding back for output.
    while (ob_get_level() > 0) {
        ob_end_clean();
    }

    // "Content-Length" tells the browser exactly how long the answer is.
    // When it has received that many letters, it knows the answer is
    // complete and does not wait for the script to finish.
    http_response_code($statusCode);
    header('Content-Length: ' . strlen($json));
    header('Connection: close');
    echo $json;
    flush();

    // Most web hosts have a special function that says "the answer is
    // finished, hand it to the browser now". Use it when it exists.
    if (function_exists('fastcgi_finish_request')) {
        fastcgi_finish_request();
    } elseif (function_exists('litespeed_finish_request')) {
        litespeed_finish_request();
    }
}

// $fieldErrors is optional: a list like ['email' => 'Please enter a valid email address.']
// $developerNote is optional: a technical explanation for the developer.
//   It is NEVER shown on the page. assets/js/script.js only writes it to the
//   browser's console (press F12), and it is only added when the request
//   comes from your own computer, so real visitors never receive it.
function sendError($statusCode, $message, $fieldErrors = [], $developerNote = '')
{
    $data = ['ok' => false, 'message' => $message];
    if (!empty($fieldErrors)) {
        $data['errors'] = $fieldErrors;
    }
    if ($developerNote !== '' && isLocalRequest()) {
        $data['debug'] = $developerNote;
    }
    sendJson($statusCode, $data);
}


/* =========================================================
   3. CSRF PROTECTION
   CSRF ("cross-site request forgery") means: ANOTHER website
   secretly sends our form in the visitor's name.

   Protection: our own page first asks the server for a secret
   random text (the "token"). The form must send the same token
   back. Another website cannot read the token, so it cannot
   send a valid form.
   ========================================================= */

// Returns the visitor's token. Makes a new one if there is none yet.
function getCsrfToken()
{
    if (empty($_SESSION['csrf_token'])) {
        // random_bytes gives numbers nobody can guess;
        // bin2hex turns them into 64 letters and digits.
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        // Remember when the form was handed out (used by the spam check).
        $_SESSION['form_started_at'] = time();
    }
    return $_SESSION['csrf_token'];
}

// Checks the token that came with the form.
function isCsrfTokenValid($sentToken)
{
    if (!is_string($sentToken) || $sentToken === '' || empty($_SESSION['csrf_token'])) {
        return false;
    }
    // hash_equals compares two secrets in a safe way.
    return hash_equals($_SESSION['csrf_token'], $sentToken);
}

// Extra check: a browser tells us which website sent the request
// (the "Origin"). If it is there, it must be our own website.
function isSameOrigin()
{
    if (empty($_SERVER['HTTP_ORIGIN'])) {
        return true;   // some browsers do not send it; the token check still applies
    }
    $originHost = parse_url($_SERVER['HTTP_ORIGIN'], PHP_URL_HOST);
    $ourHost = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : '';
    // Remove a port number such as ":8080" from our own host name.
    $ourHost = preg_replace('/:\d+$/', '', $ourHost);

    return is_string($originHost) && strcasecmp($originHost, $ourHost) === 0;
}


/* =========================================================
   4. SPAM PROTECTION: RATE LIMIT
   One visitor may only send a limited number of enquiries per
   hour. We count per internet address (IP). The counters are
   small files in php/storage/rate-limit/.
   (The other spam checks, the hidden "honeypot" field and the
   minimum fill time, are in php/send-enquiry.php.)
   ========================================================= */

// Returns true when this visitor may send another enquiry,
// and writes the new attempt into the visitor's counter file.
function isWithinRateLimit($config)
{
    $folder = $config['storage_folder'] . '/rate-limit';
    if (!is_dir($folder) && !@mkdir($folder, 0755, true)) {
        // The folder cannot be made. Do not block real customers because of that.
        logError('Rate limit folder could not be created.', $config);
        return true;
    }

    $ip = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : 'unknown';
    // We store a "hash" (a scrambled form) of the address, not the address itself.
    $file = $folder . '/' . hash('sha256', $ip) . '.json';

    $now = time();
    $oneHourAgo = $now - 3600;

    // Open the counter file and lock it, so two requests at the
    // same moment cannot mix up the numbers.
    $handle = @fopen($file, 'c+');
    if ($handle === false) {
        logError('Rate limit file could not be opened.', $config);
        return true;
    }
    flock($handle, LOCK_EX);

    // The file holds a list of times (in seconds) of earlier enquiries.
    $content = stream_get_contents($handle);
    $times = json_decode($content === false ? '' : $content, true);
    if (!is_array($times)) {
        $times = [];
    }

    // Keep only the enquiries of the last hour.
    $recentTimes = [];
    foreach ($times as $time) {
        if (is_int($time) && $time > $oneHourAgo) {
            $recentTimes[] = $time;
        }
    }

    $isAllowed = count($recentTimes) < $config['max_per_hour'];
    if ($isAllowed) {
        $recentTimes[] = $now;
    }

    // Write the list back and unlock the file.
    ftruncate($handle, 0);
    rewind($handle);
    fwrite($handle, json_encode($recentTimes));
    fflush($handle);
    flock($handle, LOCK_UN);
    fclose($handle);

    // Now and then (about 1 request in 50) delete counter files older than a day.
    if (random_int(1, 50) === 1) {
        $oldFiles = glob($folder . '/*.json');
        if (is_array($oldFiles)) {
            foreach ($oldFiles as $oldFile) {
                if (@filemtime($oldFile) < $now - 86400) {
                    @unlink($oldFile);
                }
            }
        }
    }

    return $isAllowed;
}


/* =========================================================
   5. LOGS FOR THE DEVELOPER
   Technical details of a problem are written to
   logs/error.log, and test-mode notes to
   logs/developer.log. Visitors only ever see a short,
   friendly message. Read these files when emails do not arrive.
   ========================================================= */
// Makes a text safe to write into a log file:
//   - the Gmail App Password is replaced by "[hidden]" if it ever
//     appears in the text, so a password can never end up in a log
//   - line breaks are removed, so one problem is always one line
function makeSafeForLog($message, $config)
{
    $message = (string) $message;
    $password = isset($config['smtp_password']) ? $config['smtp_password'] : '';
    if ($password !== '') {
        $message = str_replace($password, '[hidden]', $message);
    }
    return str_replace(["\r", "\n"], ' ', $message);
}

function logError($message, $config)
{
    $folder = $config['logs_folder'];
    if (!is_dir($folder)) {
        @mkdir($folder, 0755, true);
    }
    $message = makeSafeForLog($message, $config);
    $line = '[' . date('Y-m-d H:i:s') . '] ' . $message . PHP_EOL;
    // The "3" means: add the line to the file named in the next value.
    @error_log($line, 3, $folder . '/error.log');
}

// Writes a note for the developer to logs/developer.log.
// Used for things that are not errors, such as "test mode: no email sent".
function logDeveloperNote($message, $config)
{
    $folder = $config['logs_folder'];
    if (!is_dir($folder)) {
        @mkdir($folder, 0755, true);
    }
    $message = makeSafeForLog($message, $config);
    $line = '[' . date('Y-m-d H:i:s') . '] ' . $message . PHP_EOL;
    @error_log($line, 3, $folder . '/developer.log');
}
