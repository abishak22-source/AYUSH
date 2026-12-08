<?php
/* =========================================================
   AYUSH AYURVEDA - EMAIL TEXTS (php/includes/email-templates.php)

   This file writes the two emails:
     1. the enquiry email for the clinic (admin)
     2. the confirmation email for the customer

   Each email is made twice: as HTML (with colours) and as
   plain text. Mail programs that cannot show HTML use the
   plain text version.

   To change the wording of an email, change the text here.
   ========================================================= */

// Stop here if somebody opens this file directly in the browser.
if (!defined('AYUSH_APP')) {
    http_response_code(403);
    exit;
}

// Makes a text safe to put inside HTML.
// Example: "<b>" becomes "&lt;b&gt;", so it is shown as text and
// can never work as real HTML. ("e" is short for "escape".)
function e($text)
{
    return htmlspecialchars((string) $text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// Returns the enquiry details as a list of label => value.
// Optional details that were left empty get the text "Not given".
function getEnquiryRows($data)
{
    $notGiven = 'Not given';

    $rows = [
        'Name'           => $data['fullName'],
        'Email'          => $data['email'],
        'Phone'          => $data['mobile'],
        'Branch'         => $data['clinic'] !== '' ? $data['clinic'] : $notGiven,
        'Preferred date' => $data['preferredDate'] !== '' ? $data['preferredDate'] : $notGiven,
        'Message'        => $data['message'] !== '' ? $data['message'] : $notGiven,
    ];

    return $rows;
}

// Turns the rows into an HTML table.
function buildRowsHtml($rows)
{
    $html = '<table role="presentation" cellpadding="0" cellspacing="0" width="100%" style="border-collapse:collapse;">';
    foreach ($rows as $label => $value) {
        // nl2br turns line breaks in the message into <br> so they show in HTML.
        $html .= '<tr>'
            . '<td style="padding:8px 12px 8px 0;border-bottom:1px solid #e3ead9;font-size:13px;color:#1c6a3a;font-weight:bold;vertical-align:top;width:130px;">' . e($label) . '</td>'
            . '<td style="padding:8px 0;border-bottom:1px solid #e3ead9;font-size:14px;color:#24352b;vertical-align:top;">' . nl2br(e($value)) . '</td>'
            . '</tr>';
    }
    return $html . '</table>';
}

// Turns the rows into plain text, one detail per line.
function buildRowsText($rows)
{
    $text = '';
    foreach ($rows as $label => $value) {
        $text .= $label . ': ' . $value . "\n";
    }
    return $text;
}

// The frame that both HTML emails share: green heading, white box.
// The colours are the website's own greens (see assets/css/style.css, section 1).
function buildEmailFrame($heading, $innerHtml)
{
    return '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"></head>'
        . '<body style="margin:0;padding:24px 12px;background:#f7f4e6;font-family:Arial,Helvetica,sans-serif;">'
        . '<div style="max-width:560px;margin:0 auto;background:#ffffff;border-radius:12px;overflow:hidden;">'
        . '<div style="background:#14532d;color:#ffffff;padding:18px 24px;font-size:20px;font-weight:bold;">' . e($heading) . '</div>'
        . '<div style="padding:20px 24px 24px;color:#24352b;font-size:14px;line-height:1.5;">' . $innerHtml . '</div>'
        . '</div></body></html>';
}

/* ----- 1. Email for the clinic (admin) ----- */
// Returns the subject, the HTML version and the plain text version.
function buildAdminEmail($data)
{
    $rows = getEnquiryRows($data);

    $subject = 'New enquiry from ' . $data['fullName'];
    if ($data['clinic'] !== '') {
        $subject .= ' - ' . $data['clinic'];
    }

    $html = buildEmailFrame(
        'New website enquiry',
        '<p style="margin:0 0 14px;">A visitor sent this enquiry from the website form.</p>'
        . buildRowsHtml($rows)
        . '<p style="margin:16px 0 0;font-size:12px;color:#5c6b61;">Reply to this email to answer the customer directly.</p>'
    );

    $text = "New website enquiry\n\n"
        . buildRowsText($rows)
        . "\nReply to this email to answer the customer directly.\n";

    return ['subject' => $subject, 'html' => $html, 'text' => $text];
}

/* ----- 2. Confirmation email for the customer ----- */
function buildCustomerEmail($data, $config)
{
    $rows = getEnquiryRows($data);
    $clinicName = $config['from_name'];

    $subject = 'We have received your enquiry - ' . $clinicName;

    $html = buildEmailFrame(
        'Thank you for your enquiry',
        '<p style="margin:0 0 10px;">Dear ' . e($data['fullName']) . ',</p>'
        . '<p style="margin:0 0 14px;">Your appointment request has been received. Our team will contact you shortly.</p>'
        . '<p style="margin:0 0 8px;font-weight:bold;color:#14532d;">Your details</p>'
        . buildRowsHtml($rows)
        . '<p style="margin:16px 0 0;">Warm regards,<br>' . e($clinicName) . '</p>'
        . '<p style="margin:14px 0 0;font-size:12px;color:#5c6b61;">You are receiving this email because this address was entered in the enquiry form on our website. If this was not you, please ignore this email.</p>'
    );

    $text = "Dear " . $data['fullName'] . ",\n\n"
        . "Your appointment request has been received. Our team will contact you shortly.\n\n"
        . "Your details\n"
        . buildRowsText($rows)
        . "\nWarm regards,\n" . $clinicName . "\n\n"
        . "You are receiving this email because this address was entered in the enquiry form on our website. If this was not you, please ignore this email.\n";

    return ['subject' => $subject, 'html' => $html, 'text' => $text];
}
