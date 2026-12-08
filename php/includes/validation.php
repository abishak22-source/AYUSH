<?php
/* =========================================================
   AYUSH AYURVEDA - CLEANING AND CHECKING THE FORM
   (php/includes/validation.php)

   The browser already checks the form (assets/js/script.js, section 3).
   But a visitor can switch JavaScript off or send data without
   our page, so the SERVER must check everything again.
   Never trust data that comes from a browser.

   Two steps:
     1. CLEAN ("sanitize"): remove things that do not belong
        in the text, such as HTML tags and invisible characters.
     2. CHECK ("validate"): is the cleaned value acceptable?
   ========================================================= */

// Stop here if somebody opens this file directly in the browser.
if (!defined('AYUSH_APP')) {
    http_response_code(403);
    exit;
}

// Counts the characters of a text. mb_strlen counts letters like
// "é" or "த" correctly; strlen is the fallback on old servers.
function textLength($text)
{
    return function_exists('mb_strlen') ? mb_strlen($text, 'UTF-8') : strlen($text);
}

// Cleans a ONE-LINE text (name, mobile, email, branch, date).
function cleanLine($value)
{
    if (!is_string($value)) {
        return '';
    }
    // Remove HTML tags such as <script>.
    $value = strip_tags($value);
    // Remove line breaks and other invisible control characters.
    // Line breaks in a name or email could be used to add fake email
    // headers ("header injection"), so they must go.
    $value = preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $value);
    if ($value === null) {
        return '';   // the text was not valid UTF-8
    }
    // Turn several spaces into one and cut spaces at both ends.
    $value = preg_replace('/\s+/u', ' ', $value);
    return trim((string) $value);
}

// Cleans the MESSAGE, which may have several lines.
function cleanMultiline($value)
{
    if (!is_string($value)) {
        return '';
    }
    $value = strip_tags($value);
    // Use one kind of line break everywhere.
    $value = str_replace(["\r\n", "\r"], "\n", $value);
    // Remove invisible control characters, but keep line breaks (\n) and tabs (\t).
    $value = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]+/u', '', $value);
    if ($value === null) {
        return '';
    }
    return trim($value);
}

// Takes the raw data from the browser and returns clean values.
// The names on the left (fullName, mobile ...) are the same names
// that assets/js/script.js sends (see getFormData).
function cleanEnquiry($input)
{
    $get = function ($name) use ($input) {
        return isset($input[$name]) ? $input[$name] : '';
    };

    // Mobile: spaces, dashes and brackets are allowed while typing; remove them.
    $mobile = preg_replace('/[\s\-()]/', '', cleanLine($get('mobile')));

    // Consent arrives as true/false from JavaScript, or as "on" from a plain form.
    $consent = $get('consent');
    $hasConsent = ($consent === true || $consent === 'true' || $consent === 'on' || $consent === '1' || $consent === 1);

    return [
        'fullName'      => cleanLine($get('fullName')),
        'mobile'        => (string) $mobile,
        'email'         => cleanLine($get('email')),
        'clinic'        => cleanLine($get('clinic')),
        'preferredDate' => cleanLine($get('preferredDate')),
        'message'       => cleanMultiline($get('message')),
        'consent'       => $hasConsent,
    ];
}

// Checks the cleaned values.
// Returns a list of error messages, one per wrong field, for example
//   ['email' => 'Please enter a valid email address.']
// An empty list means: everything is fine.
// The messages are the same as in assets/js/script.js.
function validateEnquiry($data)
{
    $errors = [];

    // Full name: needed, 2 to 80 characters.
    $nameLength = textLength($data['fullName']);
    if ($nameLength === 0) {
        $errors['fullName'] = 'Please enter your full name.';
    } elseif ($nameLength < 2) {
        $errors['fullName'] = 'Please enter at least 2 characters.';
    } elseif ($nameLength > 80) {
        $errors['fullName'] = 'Please enter a shorter name (80 characters at most).';
    }

    // Mobile: needed, an optional "+" followed by 8 to 15 digits.
    if ($data['mobile'] === '') {
        $errors['mobile'] = 'Please enter your mobile number.';
    } elseif (!preg_match('/^\+?\d{8,15}$/', $data['mobile'])) {
        $errors['mobile'] = 'Please enter a valid mobile number (8 to 15 digits).';
    }

    // Email: needed (the confirmation email goes to this address).
    // filter_var with FILTER_VALIDATE_EMAIL is PHP's own email check.
    if ($data['email'] === '') {
        $errors['email'] = 'Please enter your email address.';
    } elseif (strlen($data['email']) > 254 || filter_var($data['email'], FILTER_VALIDATE_EMAIL) === false) {
        $errors['email'] = 'Please enter a valid email address.';
    }

    // Branch: optional. It comes from a dropdown, so it is a short text.
    // (The list itself lives in assets/js/script.js, section 1. We do not
    // repeat it here, so a name only has to be changed once.)
    if (textLength($data['clinic']) > 80) {
        $errors['clinic'] = 'Please choose a clinic from the list.';
    }

    // Preferred date: optional. If given, it must be a real date
    // written as YYYY-MM-DD and not in the past.
    if ($data['preferredDate'] !== '') {
        $date = DateTime::createFromFormat('!Y-m-d', $data['preferredDate']);
        $isRealDate = $date !== false && $date->format('Y-m-d') === $data['preferredDate'];
        // "yesterday" instead of "today": the visitor may be in a time zone
        // where it is already (or still) another day than on the server.
        $yesterday = new DateTime('yesterday');
        if (!$isRealDate) {
            $errors['preferredDate'] = 'Please choose a valid date.';
        } elseif ($date < $yesterday) {
            $errors['preferredDate'] = 'Please choose today or a future date.';
        }
    }

    // Message: optional, 500 characters at most (same as the form).
    if (textLength($data['message']) > 500) {
        $errors['message'] = 'Please keep your message under 500 characters.';
    }

    // Consent: the box must be ticked.
    if (!$data['consent']) {
        $errors['consent'] = 'Please tick the box so we can contact you.';
    }

    return $errors;
}
