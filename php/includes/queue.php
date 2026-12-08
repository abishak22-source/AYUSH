<?php
/* =========================================================
   AYUSH AYURVEDA - SAVED ENQUIRIES (php/includes/queue.php)

   WHY THIS FILE EXISTS
   Sending an email through Gmail takes a few seconds. Before,
   the visitor had to wait all that time for the Thank You
   message. Now the work is split in two:

     1. SAVE   The enquiry is written to a small file on the
               server. This takes a few thousandths of a second.
               As soon as it is saved, the visitor gets the
               Thank You message.
     2. SEND   AFTER the answer has gone to the browser, the two
               emails (clinic + customer) are sent from the saved
               file. The visitor does not wait for this.

   This list of saved files waiting to be sent is called a "queue".

   WHAT HAPPENS IF GMAIL IS DOWN FOR A MOMENT?
   The saved file simply stays in the folder. It is tried again
   later (see processPendingEnquiries below), up to
   "max_send_attempts" times (config.php). So an enquiry is never
   lost just because one sending attempt failed.

   WHERE THE FILES ARE
     php/storage/enquiries/          waiting to be sent
     php/storage/enquiries/failed/   could not be sent after all
                                     attempts - READ THESE BY HAND
   Visitors cannot open these folders (see ".htaccess").
   A file is deleted as soon as its emails have been sent.
   ========================================================= */

// Stop here if somebody opens this file directly in the browser.
if (!defined('AYUSH_APP')) {
    http_response_code(403);
    exit;
}

// The folder that holds the enquiries waiting to be sent.
function getQueueFolder($config)
{
    return $config['storage_folder'] . '/enquiries';
}

// STEP 1: saves one enquiry as a file.
// Returns the path of the file, or an empty text "" when saving failed.
// The endpoint only shows the Thank You message when this worked.
function saveEnquiry($data, $config)
{
    $folder = getQueueFolder($config);
    if (!is_dir($folder) && !@mkdir($folder, 0755, true)) {
        return '';
    }

    // A file name nobody can guess, starting with the date and time,
    // for example: 20261208-143005-a1b2c3d4e5f6.json
    $id = date('Ymd-His') . '-' . bin2hex(random_bytes(6));

    // Everything we need to send the emails later.
    $record = [
        'id'            => $id,
        'createdAt'     => time(),
        'data'          => $data,     // the cleaned and checked form values
        'adminSent'     => false,     // becomes true when the clinic email was sent
        'customerSent'  => false,     // becomes true when the confirmation was sent
        'attempts'      => 0,         // how often sending was tried
    ];

    $json = json_encode($record, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($json === false) {
        return '';
    }

    // Write to a temporary name first and rename it afterwards.
    // Renaming happens in one step, so no other request can ever
    // see a half-written file.
    $path = $folder . '/' . $id . '.json';
    $tempPath = $path . '.tmp';
    if (@file_put_contents($tempPath, $json, LOCK_EX) !== strlen($json)) {
        @unlink($tempPath);
        return '';
    }
    if (!@rename($tempPath, $path)) {
        @unlink($tempPath);
        return '';
    }
    return $path;
}

// STEP 2: sends the emails of ONE saved enquiry.
// Needs mailer.php and email-templates.php to be loaded.
function deliverSavedEnquiry($path, $config)
{
    $handle = @fopen($path, 'r+');
    if ($handle === false) {
        return;   // the file is gone: another request has already sent it
    }

    // Lock the file, so two requests can never send the same enquiry
    // twice. LOCK_NB means "do not wait": if it is already locked,
    // somebody else is sending it right now and we leave it alone.
    if (!flock($handle, LOCK_EX | LOCK_NB)) {
        fclose($handle);
        return;
    }

    $content = stream_get_contents($handle);
    $record = json_decode($content === false ? '' : $content, true);
    $failedFolder = getQueueFolder($config) . '/failed';

    // A file we cannot read is moved aside instead of being tried forever.
    if (!is_array($record) || empty($record['data']) || !is_array($record['data'])) {
        flock($handle, LOCK_UN);
        fclose($handle);
        moveToFailed($path, $failedFolder);
        logError('A saved enquiry could not be read and was moved to php/storage/enquiries/failed/: ' . basename($path), $config);
        return;
    }

    $data = $record['data'];
    $record['attempts'] = (isset($record['attempts']) ? (int) $record['attempts'] : 0) + 1;

    // ONE connection to Gmail is used for both emails ("keep alive").
    // Logging in to Gmail is the slow part, so doing it once instead
    // of twice makes sending about twice as fast.
    $mail = null;
    try {
        $mail = createMailer($config);
        $mail->SMTPKeepAlive = true;
    } catch (Throwable $problem) {
        logError('Mailer could not be prepared: ' . $problem->getMessage(), $config);
    }

    if ($mail !== null) {
        // Email 1: the enquiry for the clinic.
        if (empty($record['adminSent'])) {
            try {
                sendAdminEmail($data, $config, $mail);
                $record['adminSent'] = true;
            } catch (Throwable $problem) {
                $note = 'Admin email failed (attempt ' . $record['attempts'] . ', enquiry ' . basename($path) . '): ' . $problem->getMessage();
                // Add a hint for the most common Gmail problem: a wrong login.
                if (stripos($problem->getMessage(), 'authenticate') !== false) {
                    $note .= ' Check MAIL_USERNAME and MAIL_PASSWORD in .env.'
                        . ' It must be a Google App Password, not the normal Gmail password.';
                }
                logError($note, $config);
            }
        }

        // Email 2: the confirmation for the customer. Only after the
        // clinic has the enquiry, so the customer is never told
        // "received" while the clinic knows nothing.
        if (!empty($record['adminSent']) && empty($record['customerSent'])) {
            try {
                sendCustomerEmail($data, $config, $mail);
                $record['customerSent'] = true;
            } catch (Throwable $problem) {
                logError('Customer confirmation failed (attempt ' . $record['attempts'] . ', enquiry ' . basename($path) . '): ' . $problem->getMessage(), $config);
            }
        }

        // Say goodbye to Gmail.
        try {
            $mail->smtpClose();
        } catch (Throwable $problem) {
            // Closing failed: nothing to do, the emails are already out.
        }
    }

    $isDone = !empty($record['adminSent']) && !empty($record['customerSent']);
    $gaveUp = !$isDone && $record['attempts'] >= $config['max_send_attempts'];

    if (!$isDone && !$gaveUp) {
        // Not finished: write the new state back, so the next attempt
        // knows what was already sent. Writing also renews the file's
        // "last changed" time, which the retry timer uses.
        rewind($handle);
        ftruncate($handle, 0);
        fwrite($handle, json_encode($record, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        fflush($handle);
    }

    flock($handle, LOCK_UN);
    fclose($handle);

    if ($isDone) {
        @unlink($path);   // both emails are out: the file is no longer needed
        return;
    }

    if ($gaveUp) {
        if (!empty($record['adminSent'])) {
            // The clinic has the enquiry; only the confirmation could not
            // be delivered (usually a mistyped email address).
            logError('Customer confirmation given up after ' . $record['attempts'] . ' attempts (the clinic did receive the enquiry): ' . basename($path), $config);
            @unlink($path);
        } else {
            // The clinic never got this enquiry by email. Keep the file!
            moveToFailed($path, $failedFolder);
            logError('IMPORTANT: an enquiry could NOT be emailed after ' . $record['attempts'] . ' attempts. '
                . 'It is kept in php/storage/enquiries/failed/' . basename($path) . ' - please read it and contact the customer.', $config);
        }
    }
}

// Moves a file into the "failed" folder.
function moveToFailed($path, $failedFolder)
{
    if (!is_dir($failedFolder)) {
        @mkdir($failedFolder, 0755, true);
    }
    @rename($path, $failedFolder . '/' . basename($path));
}

// Returns the saved enquiries that are due for another attempt:
// files that were last touched more than "retry_minutes" ago.
// (A brand-new file is not in this list. It is being sent right now
// by the request that saved it.)
function getDueEnquiries($config)
{
    $files = glob(getQueueFolder($config) . '/*.json');
    if (!is_array($files)) {
        return [];
    }
    $due = [];
    $limit = time() - $config['retry_minutes'] * 60;
    foreach ($files as $file) {
        $changedAt = @filemtime($file);
        if ($changedAt !== false && $changedAt < $limit) {
            $due[] = $file;
        }
    }
    return $due;
}

// Tries again to send enquiries whose earlier attempt failed.
// It runs AFTER a visitor has received their answer (see the two
// endpoint files), so nobody waits for it. At most 3 per run.
// Needs mailer.php and email-templates.php to be loaded.
function processPendingEnquiries($config)
{
    $due = array_slice(getDueEnquiries($config), 0, 3);
    foreach ($due as $file) {
        deliverSavedEnquiry($file, $config);
    }
}
