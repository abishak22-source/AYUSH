# Ayush Ayurveda Singapore – Website

A one-page website with an enquiry form. The page is made with HTML, CSS
and JavaScript. A small PHP program sends the enquiry emails through Gmail.

## 1. Folder structure

```
AUSH/
│
├── index.html              the page itself (all the content)
├── README.md               this file
├── start-local-server.bat  double-click to run the website on your computer
├── local-server.php        rules for that local test server
├── .env                    all email settings, incl. the Gmail login (secret)
├── .env.example            a copy of .env with empty values (safe to share)
├── .gitignore              keeps .env out of GitHub
├── .htaccess               stops visitors from opening private files
│
├── assets/                 everything the page shows and runs
│   ├── css/
│   │   └── style.css       all styles: colours, fonts, layout, animations
│   ├── js/
│   │   └── script.js       all behaviour: form, popups, animations
│   └── images/             all pictures used on the page
│       ├── favicons/       the small logo shown in the browser tab
│       └── CREDITS.txt     where each picture came from
│
├── php/                    the server code that sends the emails
│   ├── send-enquiry.php    receives the form and sends the two emails
│   ├── csrf-token.php      gives the page its security token
│   ├── includes/           the working parts
│   │   ├── config.php            reads all settings from .env
│   │   ├── helpers.php           answers, security checks, error log
│   │   ├── validation.php        cleans and checks the form values
│   │   ├── email-templates.php   the texts of the two emails
│   │   └── mailer.php            sends with PHPMailer through Gmail
│   ├── lib/PHPMailer/      the PHPMailer library (do not edit)
│   └── storage/            made by the code: counters, saved test emails
│
├── logs/                   error.log is written here when an email fails
│   └── .gitkeep            empty file; only keeps the folder in GitHub
│
└── docs/                   longer guides
    ├── CODE-GUIDE.md       how the HTML, CSS and JavaScript are organised
    └── EMAIL-SETUP.md      how the emails work, Gmail setup, going live
```

## 2. How to run the project on your computer

1. Double-click **`start-local-server.bat`**.
   A black window opens and your browser shows `http://localhost:8000`.
2. Keep the black window open while you use the website.
3. To stop, close the black window.

**Important:** do not use VS Code "Live Server" or double-click
`index.html` to test the form. They show the page, but they cannot run
PHP, so the form cannot send.

If the black window says "PHP was not found", install PHP first: see
`docs/EMAIL-SETUP.md`, section 8.

## 3. What happens when a visitor sends the form

1. The clinic receives an email with the enquiry details.
2. The visitor receives a Thank You confirmation email.
3. The page shows "Thank you! Your appointment request has been received.
   Our team will contact you shortly."

The page shows the Thank You message as soon as the enquiry is saved on the
server; the two emails are sent a few seconds later (see section 6).

If the enquiry could not be saved, or the email settings are missing, the
page shows an error message instead, and the reason is written to
`logs/error.log`.

## 4. How to change the email address that receives enquiries

The address is written in **one place only**: the file `.env`, on the
line that starts with `MAIL_TO_ADDRESS=`.

```
MAIL_TO_ADDRESS=the address that should receive the enquiries
```

**Steps**

1. Open `.env` (in the project folder, next to `index.html`).
2. Replace the address after `MAIL_TO_ADDRESS=` with the new one.
   No spaces around the `=`.
3. Save the file.
4. Send a test enquiry and check that it arrives at the new address.

Nothing else has to be changed. No PHP file and no JavaScript file
contains the address.

**This is not the Gmail login.** `MAIL_USERNAME` is the Gmail account
that *sends* the emails; `MAIL_TO_ADDRESS` is who *receives* the enquiries.

## 5. The email settings (`.env`)

Every email setting is kept in the file `.env`:

```
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_ENCRYPTION=tls
MAIL_USERNAME=your Gmail address
MAIL_PASSWORD=your 16-letter Google App Password
MAIL_FROM_ADDRESS=your Gmail address
MAIL_TO_ADDRESS=the address that should receive the enquiries
```

**Adding your Gmail App Password**

1. Sign in to the Gmail account that should send the emails.
2. Switch on **2-Step Verification** in the Google Account's Security
   settings (App Passwords only exist when this is on).
3. Open `https://myaccount.google.com/apppasswords`, type a name such as
   `Ayush website`, and create it.
4. Google shows 16 letters. Copy them.
5. Open `.env`, paste them after `MAIL_PASSWORD=` and save.
   Use the App Password, never your normal Gmail password.

**Keeping it secret**

- Never put the password in `index.html`, `assets/js/script.js` or any other file.
- Never upload `.env` to GitHub (`.gitignore` already prevents this).
- `.env.example` shows which settings exist, without the real login.

## 6. Why the Thank You message is fast

Sending an email through Gmail takes a few seconds. The visitor does not
wait for that:

1. `php/send-enquiry.php` checks the form and **saves** the enquiry as a
   small file in `php/storage/enquiries/`.
2. The page gets its answer at once and shows the Thank You message.
   (If saving fails, the page shows an error instead - never a Thank You.)
3. **After** the answer, the server sends the two emails and deletes the file.

If Gmail cannot be reached, the file stays and is tried again later (up to
5 times, at least 5 minutes apart, whenever somebody opens the website).
Every problem is written to `logs/error.log`. An enquiry that could not be
emailed after all attempts is kept in `php/storage/enquiries/failed/` -
open the file and contact the customer yourself.

The code for this is in `php/includes/queue.php`.

## 7. Where to change things

| I want to change… | Open this file |
|---|---|
| Text, images, form fields | `index.html` |
| Colours, fonts, spacing | `assets/css/style.css` (section 1 has the colours) |
| Clinic branch names and details | `assets/js/script.js` (section 1) |
| Who receives the enquiries | `.env` (`MAIL_TO_ADDRESS`) |
| The wording of the emails | `php/includes/email-templates.php` |
| The Gmail account that sends | `.env` |

More detail: `docs/CODE-GUIDE.md` and `docs/EMAIL-SETUP.md`.
