<?php
/* =========================================================
   AYUSH AYURVEDA - ENQUIRY ENDPOINT (php/send-enquiry.php)

   An "endpoint" is an address on the server that a program
   (here: assets/js/script.js) sends data to.

   WHAT THIS FILE DOES
   The enquiry form sends its data here. This file:
     1. makes sure the request is allowed (POST, own website, CSRF token)
     2. stops spam (honeypot, minimum fill time, rate limit)
     3. cleans and checks every value
     4. SAVES the enquiry in a file (very fast)
     5. answers the browser with JSON right away (the Thank You message)
     6. AFTER the answer: emails the enquiry to the clinic and a
        confirmation to the customer. The visitor does not wait for this.

   Answers (JSON):
     { "ok": true,  "message": "..." }
     { "ok": false, "message": "...", "errors": { "email": "..." } }

   The work is done by the files in php/includes/:
     config.php           all settings (read from the secret ".env" file)
     helpers.php          JSON answers, CSRF, rate limit, error log
     validation.php       cleaning and checking the values
     email-templates.php  the texts of the two emails
     queue.php            saving the enquiry and sending it afterwards
     mailer.php           sending with PHPMailer through Gmail
   ========================================================= */

// This name tells the included files that they were loaded properly.
define('AYUSH_APP', true);

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/validation.php';
require_once __DIR__ . '/includes/email-templates.php';
require_once __DIR__ . '/includes/mailer.php';
require_once __DIR__ . '/includes/queue.php';

startEndpoint();
$config = getConfig();

// The message the visitor sees after the enquiry was saved successfully.
// (The same words are in the Thank You panel in index.html.)
$thankYouMessage = 'Thank you! Your appointment request has been received. Our team will contact you shortly.';

// The message every visitor sees when the enquiry could not be sent,
// whatever the reason (Gmail login not set up, Gmail refused, test mode ...).
// It never contains technical details; those go to the log files in
// php/storage/ and, on your own computer, to the browser console (F12).
$generalError = 'Sorry, we could not send your enquiry right now. Please try again, or contact us by call or WhatsApp.';

// "try" runs the code; if anything inside fails, "catch" at the
// bottom of this file takes over instead of showing a PHP error.
try {

    /* ----- 1. IS THE REQUEST ALLOWED? ----- */

    // A form is sent with the method POST. Anything else is refused.
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        sendError(405, 'Please use the enquiry form on the website.');
    }

    // The request must come from our own website.
    if (!isSameOrigin()) {
        sendError(403, 'This request was not sent from our website.');
    }

    // Read the data. assets/js/script.js sends it as JSON text.
    // 20000 characters is far more than a real enquiry needs.
    $rawBody = file_get_contents('php://input', false, null, 0, 20000);
    $input = json_decode($rawBody === false ? '' : $rawBody, true);
    if (!is_array($input)) {
        // Not JSON: accept a normally posted form as well.
        $input = $_POST;
    }

    // CSRF check: the token must match the one this visitor was given.
    startSecureSession();
    $sentToken = isset($_SERVER['HTTP_X_CSRF_TOKEN']) ? $_SERVER['HTTP_X_CSRF_TOKEN'] : '';
    if (!isCsrfTokenValid($sentToken)) {
        sendError(403, 'Your session has expired. Please try again.');
    }


    /* ----- 2. SPAM PROTECTION ----- */

    // HONEYPOT: the form has a field named "website" that people cannot
    // see. Robots fill in every field, so if it has a value, a robot sent
    // the form. We answer "success" (so the robot learns nothing) but
    // send no email.
    if (!empty($input['website'])) {
        sendSuccess($thankYouMessage);
    }

    // MINIMUM TIME: a person needs a few seconds to fill in the form.
    $startedAt = isset($_SESSION['form_started_at']) ? (int) $_SESSION['form_started_at'] : 0;
    if ($startedAt === 0 || (time() - $startedAt) < $config['min_seconds_to_fill']) {
        sendError(429, 'Please wait a moment and try again.');
    }


    /* ----- 3. CLEAN AND CHECK THE VALUES ----- */

    $data = cleanEnquiry($input);
    $errors = validateEnquiry($data);
    if (!empty($errors)) {
        // 422 = "the data was understood but has mistakes".
        sendError(422, 'Please check the highlighted fields.', $errors);
    }

    // TEST MODE (only on your own computer with MAIL_MODE=test in ".env"):
    // the enquiry passed every check above, but NO email is sent.
    // The emails are saved as files so the developer can look at them.
    // Because nothing was sent, the page must not show the Thank You
    // message: the answer is "not ok" with the normal error message.
    // The explanation goes to logs/developer.log and to the
    // browser console (F12), never onto the page.
    if (isTestMode($config)) {
        saveTestEmails($data, $config);
        $note = 'TEST MODE (MAIL_MODE=test): the form passed every check, but NO email was sent. '
            . 'The two emails were saved in php/storage/test-emails/.';
        logDeveloperNote($note . ' Enquiry from: ' . $data['email'], $config);
        sendError(503, $generalError, [], $note);
    }

    // DUPLICATE CHECK: if this visitor sent exactly the same enquiry a
    // moment ago (a double click, or pressing the button twice), it is
    // already saved. Answer "success" without saving and emailing it again.
    // md5 turns the whole enquiry into one short "fingerprint" to compare.
    $fingerprint = md5(json_encode($data));
    $lastFingerprint = isset($_SESSION['last_enquiry']) ? $_SESSION['last_enquiry'] : '';
    $lastSentAt = isset($_SESSION['last_enquiry_at']) ? (int) $_SESSION['last_enquiry_at'] : 0;
    if ($fingerprint === $lastFingerprint && (time() - $lastSentAt) < $config['duplicate_seconds']) {
        sendSuccess($thankYouMessage);
    }

    // RATE LIMIT: only a few enquiries per visitor per hour.
    // (Checked after validation, so typing mistakes do not use up the limit.)
    if (!isWithinRateLimit($config)) {
        sendError(429, 'You have sent several enquiries already. Please try again later, or contact us by call or WhatsApp.');
    }


    /* ----- 4. CAN EMAILS BE SENT AT ALL? ----- */
    // These two checks take no time. If the email settings are missing,
    // the enquiry could never reach the clinic, so the visitor must see
    // an error (and can call instead) rather than a Thank You message.

    // Without the Gmail login no email can be sent.
    $missing = getMissingSettings($config);
    if (!empty($missing)) {
        $note = 'Email is not set up: ' . implode('; ', $missing) . '. Check the .env file. No email was sent.';
        logError($note, $config);
        // The page shows the general message. The exact reason is in the
        // error log (and in the browser console on your own computer).
        sendError(500, $generalError, [], $note);
    }

    // Gmail only accepts an ENCRYPTED connection, and PHP needs its
    // "openssl" extension for that. If it is switched off, stop here with
    // a clear note in the log instead of a puzzling PHPMailer message.
    if (!extension_loaded('openssl')) {
        $note = 'PHP cannot make an encrypted connection: the "openssl" extension is switched off. '
            . 'No email was sent. On your own computer: close the server window and start it again '
            . 'with start-local-server.bat. On a web host: switch on "openssl" in the PHP settings.';
        logError($note, $config);
        sendError(500, $generalError, [], $note);
    }


    /* ----- 5. SAVE THE ENQUIRY ----- */

    // The enquiry is written to a file in php/storage/enquiries/.
    // This is very fast. If it does NOT work, the visitor sees an error:
    // a Thank You message is never shown for an enquiry that was not saved.
    $savedFile = saveEnquiry($data, $config);
    if ($savedFile === '') {
        $note = 'The enquiry could not be saved in php/storage/enquiries/. '
            . 'Check that the folder php/storage/ exists and that PHP may write into it. No email was sent.';
        logError($note, $config);
        sendError(500, $generalError, [], $note);
    }

    // Remember this enquiry for the duplicate check above.
    $_SESSION['last_enquiry'] = $fingerprint;
    $_SESSION['last_enquiry_at'] = time();


    /* ----- 6. ANSWER THE BROWSER RIGHT AWAY ----- */

    // The enquiry is safely saved, so the visitor gets the Thank You
    // message NOW. Unlike sendSuccess(), this function does not stop the
    // script: the code below still runs, but the visitor no longer waits.
    sendJsonAndContinue(200, ['ok' => true, 'message' => $thankYouMessage]);


    /* ----- 7. SEND THE EMAILS (the visitor is not waiting any more) ----- */

    // Email 1 goes to the clinic, email 2 (the confirmation) to the
    // customer. If Gmail does not answer, the saved file stays where it
    // is and is tried again later. Every problem is written to
    // logs/error.log. See php/includes/queue.php.
    try {
        deliverSavedEnquiry($savedFile, $config);
        // Also try again any older enquiry whose sending failed earlier.
        processPendingEnquiries($config);
    } catch (Throwable $problem) {
        // The browser already has its answer, so only write to the log.
        logError('Sending after the answer failed: ' . $problem->getMessage(), $config);
    }
    exit;

} catch (Throwable $problem) {
    // Anything unexpected ends up here.
    logError('Enquiry endpoint: ' . $problem->getMessage(), $config);
    sendError(500, $generalError);
}
