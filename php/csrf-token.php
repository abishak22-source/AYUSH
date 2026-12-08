<?php
/* =========================================================
   AYUSH AYURVEDA - CSRF TOKEN ENDPOINT (php/csrf-token.php)

   The page asks this file for a secret token when it opens
   (assets/js/script.js, section 3). The form later sends the token
   back to php/send-enquiry.php, which proves the form really
   came from our own page. See helpers.php, part 3, for why.

   Answer (JSON):  { "ok": true, "token": "..." }
   ========================================================= */

// This name tells the included files that they were loaded properly.
define('AYUSH_APP', true);

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/queue.php';

startEndpoint();

// Only a normal page request (GET) is allowed here.
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    sendError(405, 'This address only gives out a form token.');
}

try {
    startSecureSession();
    $answer = ['ok' => true, 'token' => getCsrfToken()];
    $config = getConfig();

    // Normal case: nothing is waiting to be emailed. Answer and stop.
    if (empty(getDueEnquiries($config))) {
        sendJson(200, $answer);
    }

    // Rare case: an earlier enquiry could not be emailed (for example
    // Gmail was busy). Give the page its token first, and THEN try the
    // emails again, so this visitor does not wait for it.
    // (The email files are only loaded here, when they are needed.)
    sendJsonAndContinue(200, $answer);
    require_once __DIR__ . '/includes/email-templates.php';
    require_once __DIR__ . '/includes/mailer.php';
    try {
        processPendingEnquiries($config);
    } catch (Throwable $problem) {
        logError('Retrying saved enquiries failed: ' . $problem->getMessage(), $config);
    }
    exit;
} catch (Throwable $problem) {
    // "Throwable" catches every kind of PHP problem.
    logError('Token endpoint: ' . $problem->getMessage(), getConfig());
    sendError(500, 'Sorry, something went wrong. Please try again.');
}
