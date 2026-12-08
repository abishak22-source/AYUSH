<?php
/* =========================================================
   AYUSH AYURVEDA - SENDING EMAIL (php/includes/mailer.php)

   This file sends the emails with PHPMailer through GMAIL.
     PHPMailer = a well-known, free PHP library for sending email.
                 Its files are in php/lib/PHPMailer/ (do not edit them).
     SMTP      = the standard way to hand an email to a mail server,
                 with a username and a password.

   The texts of the emails are in email-templates.php.
   The mail server, the Gmail address and the App Password come
   from the ".env" file (see config.php). They are never written
   in the code.
   ========================================================= */

// Stop here if somebody opens this file directly in the browser.
if (!defined('AYUSH_APP')) {
    http_response_code(403);
    exit;
}

// Load the three PHPMailer files.
require_once dirname(__DIR__) . '/lib/PHPMailer/Exception.php';
require_once dirname(__DIR__) . '/lib/PHPMailer/PHPMailer.php';
require_once dirname(__DIR__) . '/lib/PHPMailer/SMTP.php';

// "use" lets us write the short name PHPMailer instead of the long one.
use PHPMailer\PHPMailer\PHPMailer;

// Makes a new email that is ready to be sent through Gmail.
function createMailer($config)
{
    // "true" means: PHPMailer reports problems as exceptions,
    // which the endpoint catches in one place (try / catch).
    $mail = new PHPMailer(true);

    $mail->isSMTP();                              // send with SMTP
    $mail->Host = $config['smtp_host'];           // smtp.gmail.com
    $mail->Port = $config['smtp_port'];           // 587
    $mail->SMTPAuth = true;                       // log in with username + password
    $mail->Username = $config['smtp_username'];   // the Gmail address
    $mail->Password = $config['smtp_password'];   // the App Password
    $mail->Timeout = 15;                          // give up after 15 seconds

    // The connection is always ENCRYPTED, so the App Password and the
    // emails stay private on the way. MAIL_ENCRYPTION in ".env" picks how:
    //   tls (Gmail, port 587, also called STARTTLS): starts normally, then switches to
    //            encrypted BEFORE the login is sent.
    //   ssl (port 465): encrypted from the very first moment.
    if ($config['smtp_security'] === 'SSL') {
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
    } else {
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    }

    $mail->CharSet = 'UTF-8';                     // all languages and symbols work
    // The sender customers see: MAIL_FROM_ADDRESS with the clinic's name.
    $mail->setFrom($config['from_email'], $config['from_name']);
    $mail->isHTML(true);                          // the email has an HTML version

    return $mail;
}

// TEST MODE ONLY: instead of sending, the two emails are saved as
// files in php/storage/test-emails/. Open a file in the browser to
// see exactly what the email would look like. Nothing leaves this computer.
function saveTestEmails($data, $config)
{
    $folder = $config['storage_folder'] . '/test-emails';
    if (!is_dir($folder)) {
        @mkdir($folder, 0755, true);
    }

    // The file names start with the date and time, e.g. 2026-03-09_14-30-05
    $prefix = $folder . '/' . date('Y-m-d_H-i-s');
    $adminEmail = buildAdminEmail($data);
    $customerEmail = buildCustomerEmail($data, $config);

    // A small note at the top of each file says who would have received it.
    $adminNote = '<!-- TEST MODE - NOT SENT. To: ' . e($config['admin_email']) . ' | Subject: ' . e($adminEmail['subject']) . ' -->';
    $customerNote = '<!-- TEST MODE - NOT SENT. To: ' . e($data['email']) . ' | Subject: ' . e($customerEmail['subject']) . ' -->';

    @file_put_contents($prefix . '_to-admin.html', $adminNote . "\n" . $adminEmail['html']);
    @file_put_contents($prefix . '_to-customer.html', $customerNote . "\n" . $customerEmail['html']);
}

// Empties the "To" and "Reply-To" lines of a mailer, so the same
// mailer (and the same connection to Gmail) can send the next email.
function resetMailer($mail)
{
    $mail->clearAddresses();
    $mail->clearReplyTos();
}

// Sends the enquiry to the clinic (admin).
// "Reply-To" is the customer, so pressing Reply answers the customer.
// $mail is optional: a mailer that is already connected to Gmail
// (see queue.php). Without it, a new one is made.
function sendAdminEmail($data, $config, $mail = null)
{
    $email = buildAdminEmail($data);

    if ($mail === null) {
        $mail = createMailer($config);
    }
    resetMailer($mail);
    $mail->addAddress($config['admin_email']);
    $mail->addReplyTo($data['email'], $data['fullName']);
    $mail->Subject = $email['subject'];
    $mail->Body = $email['html'];       // HTML version
    $mail->AltBody = $email['text'];    // plain text version
    $mail->send();
}

// Sends the automatic confirmation to the customer.
// "Reply-To" is the clinic, so a reply reaches the clinic.
function sendCustomerEmail($data, $config, $mail = null)
{
    $email = buildCustomerEmail($data, $config);

    if ($mail === null) {
        $mail = createMailer($config);
    }
    resetMailer($mail);
    $mail->addAddress($data['email'], $data['fullName']);
    $mail->addReplyTo($config['admin_email'], $config['from_name']);
    $mail->Subject = $email['subject'];
    $mail->Body = $email['html'];
    $mail->AltBody = $email['text'];
    $mail->send();
}
