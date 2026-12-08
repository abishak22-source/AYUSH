# Email Setup – Ayush Ayurveda Singapore

This guide explains how the enquiry form sends emails through Gmail and
how to switch it on. Do the steps in section 3 once.

## 1. What happens when a visitor sends the form

1. The page opens. `assets/js/script.js` asks `php/csrf-token.php` for a secret
   **token** (a random text that proves the form comes from our own page).
2. The visitor fills in the form and presses *Request Appointment*.
3. `assets/js/script.js` checks the fields, then sends them to
   `php/send-enquiry.php` together with the token.
4. `send-enquiry.php` checks everything again on the server, then sends
   two emails with **PHPMailer** through **Gmail**:
   - the enquiry to the admin address (`MAIL_TO_ADDRESS` in the `.env` file)
   - a confirmation to the customer
5. It answers with JSON. Only when the answer is "ok" does the page swap
   the form for the **Thank You** message ("Thank you! Your appointment
   request has been received. Our team will contact you shortly.").
   Otherwise the form stays and a red error message is shown.
6. While an enquiry is on its way, the button is switched off and shows
   "Sending...", so it cannot be sent twice. The server also ignores an
   identical enquiry that arrives again within two minutes.

PHP only runs on a web server. If you double-click `index.html` or use
VS Code Live Server, the form shows a red error message. To test on your
own computer, see section 8.

## 2. The files

```
AUSH/
├── .env.example            list of the secret settings (no real values)
├── .env                    the REAL secret settings – you create this file
├── .gitignore              keeps .env out of GitHub
├── .htaccess               blocks visitors from opening private files
├── start-local-server.bat  double-click to test on your own computer
├── local-server.php        blocking rules for that local test server
├── docs/                   the guides (this file is in here)
├── logs/                   error.log and developer.log (made by the code)
│
└── php/
    ├── send-enquiry.php    receives the form, sends the emails
    ├── csrf-token.php      gives the page its secret token
    │
    ├── includes/           the working parts (never opened by visitors)
    │   ├── config.php            reads the settings from .env
    │   ├── helpers.php           JSON answers, CSRF, rate limit, error log
    │   ├── validation.php        cleans and checks the form values
    │   ├── email-templates.php   the texts of the two emails
    │   └── mailer.php            sends with PHPMailer through Gmail
    │
    ├── lib/PHPMailer/      the PHPMailer library (version 7.2.0) – do not edit
    │
    └── storage/            made by the code: rate-limit counters, saved test emails
```

## 3. Setting up Gmail (do this once)

The emails are sent through a **Gmail account**. Every email setting is
in the `.env` file; none is written in the code.

### Step 1: make a Google App Password

Google does not allow programs to log in with your normal Gmail
password. Instead you make a separate **App Password**: 16 letters that
only work for sending email, and that you can delete at any time.

1. Sign in to the Gmail account that should send the emails.
2. Open your Google Account's **Security** settings and switch on
   **2-Step Verification** (App Passwords only exist when this is on).
3. Open `https://myaccount.google.com/apppasswords`.
4. Type a name, for example `Ayush website`, and create it.
5. Google shows 16 letters in four groups, like `abcd efgh ijkl mnop`.
   Copy them now; Google shows them only once.

### Step 2: put the values into `.env`

Open the file `.env` in the website folder (next to `index.html`). It
has one setting per line, written as `NAME=value`:

| Setting | What to write |
|---|---|
| `MAIL_HOST` | `smtp.gmail.com` |
| `MAIL_PORT` | `587` |
| `MAIL_ENCRYPTION` | `tls` |
| `MAIL_USERNAME` | the full Gmail address, e.g. `yourname@gmail.com` |
| `MAIL_PASSWORD` | the 16 letters from step 1 (with or without the spaces) |
| `MAIL_FROM_ADDRESS` | the sender address; normally the same Gmail address |
| `MAIL_TO_ADDRESS` | the address that receives the enquiries |
| `MAIL_FROM_NAME` | optional: the name customers see as sender |
| `MAIL_MODE` | optional: `smtp` = really send. `test` = send nothing (section 8) |

The first three lines and the two optional ones may be left out; the
code then uses the values shown above (`Ayush Ayurveda Singapore` as
the name, and `smtp` as the mode).

Never write the App Password anywhere else: not in a PHP or JavaScript
file, not in a chat, not on GitHub. `.gitignore` keeps `.env` out of Git.

If `.env` is missing, copy `.env.example` and name the copy `.env`.

### Step 3: on the live website

1. Upload the website so that `index.html`, `.htaccess` and the `php`
   folder are in the web folder (`public_html` on Hostinger hosting).
   Files that start with a dot are hidden in some file managers: switch
   on "show hidden files" to check they arrived.
2. Upload `.env` too. The code looks in two places:
   - **Best:** the folder *above* the web folder. Nobody can reach that
     folder from the internet. (Only when the website is directly in the
     web folder, not in a sub-folder of it.)
   - **Also works:** next to `index.html`. The `.htaccess` file blocks it.
3. PHP 7.4 or newer is needed (8.x is best), with the `openssl` extension
   (normally on at web hosts).
4. Use https: switch on the SSL certificate for the domain.

### Good to know about Gmail

- Customers see the **Gmail address** as the sender. Gmail does not let
  you send as a different address.
- A normal Gmail account may send about 500 emails per day. Each enquiry
  uses two (one to the admin, one to the customer).
- If the App Password is ever seen by someone else, delete it on the
  App Passwords page and make a new one.

## 4. Testing after upload

Do these four checks on the real website:

| Check | Expected result |
|---|---|
| Send the form with your own email address | Green "Thank you" message; one email at the admin address, one confirmation in your inbox (look in spam too) |
| Open `your-domain/.env` in the browser | "403 Forbidden" – **never** the file's text |
| Open `your-domain/logs/error.log` | "403 Forbidden" |
| Open `your-domain/php/includes/config.php` | "403 Forbidden" |

If the `.env` check shows the file's text, move `.env` to the folder above
the web folder straight away, delete the App Password in your Google
account and make a new one.

## 5. When something does not work

Look at `logs/error.log` with the file manager. Each line is one
problem with its date and time.

| What you see | Likely reason |
|---|---|
| Red message on the page, log says `Email is not set up` | `.env` is missing, is in the wrong folder, or one of its settings is empty or wrong (the log names the setting, never its value) |
| Log says `Admin email failed … Could not authenticate` | Wrong `MAIL_USERNAME` or `MAIL_PASSWORD`, the normal Gmail password was used instead of an App Password, or the App Password was deleted |
| Log says `SMTP connect() failed` | The server cannot reach Gmail: no internet, port 587 blocked by the host, or PHP's `openssl` extension is off |
| Log says `Customer confirmation failed` | The customer typed an address that does not exist; the clinic still got the enquiry |
| "Your session has expired" | The page was open for a long time; pressing the button again works |
| "You have sent several enquiries already" | The rate limit: 10 per hour per visitor (`config.php`, `max_per_hour`) |
| Emails arrive in spam | Mark one as "Not spam" in the receiving mailbox so later ones go to the inbox |

## 6. How the form is protected

| Protection | What it does | Where |
|---|---|---|
| Secrets in `.env` | Password is never in the HTML, CSS or JavaScript, and never on GitHub | `config.php`, `.gitignore` |
| Server-side validation | Every value is checked again on the server | `validation.php` |
| Sanitising | HTML tags and invisible characters are removed; values are escaped in the emails | `validation.php`, `email-templates.php` |
| CSRF token | Other websites cannot send the form in a visitor's name | `helpers.php` part 3 |
| Honeypot | A hidden field only robots fill in | `index.html`, `send-enquiry.php` |
| Minimum time | A form sent within 3 seconds is refused | `send-enquiry.php` |
| Rate limit | 10 enquiries per hour per visitor | `helpers.php` part 4 |
| Safe errors | Visitors see a short message; details go to `error.log` | `send-enquiry.php` |

## 7. Common changes

| I want to… | Do this |
|---|---|
| Change who receives enquiries | `.env`: change the address after `MAIL_TO_ADDRESS=` (see `README.md`) |
| Change the Thank You words | `index.html`: search for `THANK YOU MESSAGE`. Also change `$thankYouMessage` in `php/send-enquiry.php` |
| Change the wording of an email | `php/includes/email-templates.php` |
| Change the branch names | `assets/js/script.js`, section 1: `BRANCHES` list |
| Allow more enquiries per hour | `php/includes/config.php`: `max_per_hour` |
| Update PHPMailer later | Replace the three `.php` files in `php/lib/PHPMailer/` with the ones from the `src` folder of a newer PHPMailer release |

## 8. Testing on your own computer

**VS Code Live Server cannot run PHP.** It only shows HTML, CSS and
JavaScript. With Live Server (or a double-clicked `index.html`) the form
can never be sent. Use PHP's own small test server instead.

### One-time setup

PHP 8.3 is installed on this computer (with `winget`, Windows' own
installer). On another computer, install it once by typing this in a
terminal, then close and reopen the terminal:

```
winget install PHP.PHP.8.3
```

### Start the website

1. Stop Live Server if it is running.
2. Double-click **`start-local-server.bat`** in the website folder.
   A black window opens and the browser shows `http://localhost:8000`.
   This file also switches on PHP's `openssl` extension, which the
   encrypted connection to Gmail needs.
3. Keep the black window open while you test. Close it to stop the server.

### Test mode: check the form without sending email

Add the line `MAIL_MODE=test` to `.env`. In test
mode the form is checked exactly as on the live website, but **no email
is sent** and no Gmail login is needed.

Because no email is sent, the page does **not** show the Thank You
message. It shows the normal red message ("Sorry, we could not send your
enquiry right now…"), exactly what a visitor would see if sending failed.
The reason is written for the developer only, in two places:

- the browser **console**: press **F12** and click *Console*
- the file `logs/developer.log`

| Try this | What you should see |
|---|---|
| Press *Request Appointment* with empty fields | Red messages under Name, Mobile, Email and the consent box |
| Type `abc` as the email | "Please enter a valid email address." |
| Fill in everything correctly and send | The red "Sorry, we could not send your enquiry right now…" message, and **no** Thank You message, because nothing was sent. In the console (F12): "TEST MODE … the form passed every check, but NO email was sent" |
| Look in `php/storage/test-emails/` | Two new `.html` files: the email for the admin and the one for the customer. Double-click one to see how the email would look |

Test mode only works on your own computer. The live website ignores
`MAIL_MODE=test`.

### What the page shows, and where the reason is

The page only ever shows two results after sending: the Thank You message
(the enquiry email really was sent) or the red "Sorry, we could not send
your enquiry right now…" message. Technical reasons are never on the page.

| Developer note (console F12, or the log files) | Meaning |
|---|---|
| "The form could not reach PHP…" (console) | The page was opened with Live Server or by double-click. Use `start-local-server.bat` |
| "TEST MODE … NO email was sent" (console, `developer.log`) | The form works. No email was sent, on purpose |
| "Email is not set up: MAIL_USERNAME is empty…" (console, `error.log`) | The Gmail login in `.env` is empty, or `.env` is missing |
| "Admin email failed … Could not authenticate" (console, `error.log`) | The Gmail address or App Password is wrong |

The console notes only appear on your own computer. On the live website
the reasons are only in `logs/error.log`.

One page message is not about email: "Please wait a moment and try
again." means the form was sent within 3 seconds of opening the page
(spam protection). Wait and press again.

### Going live

On the live website, `.env` needs the values from section 3, and must
not contain `MAIL_MODE=test`. Do not upload `start-local-server.bat`; `local-server.php` is harmless there (it
refuses to run on a real server), but is not needed.
