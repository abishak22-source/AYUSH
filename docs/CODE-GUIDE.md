# Code Guide – Ayush Ayurveda Singapore

This guide explains how the website is organised, so you can find and
change things without getting lost. Read it once, then keep it open
next to the code.

## 1. The three languages

A web page is made from three kinds of code. Each one has its own file.

| File | Language | Its job | Think of it as |
|---|---|---|---|
| `index.html` | HTML | The **content**: text, images, form, buttons | The walls and rooms of a house |
| `assets/css/style.css` | CSS | The **look**: colours, fonts, sizes, layout | The paint and furniture |
| `assets/js/script.js` | JavaScript | The **behaviour**: what happens on a click | The light switches |

To see the website, double-click `start-local-server.bat`. It opens the
page in your browser with the enquiry form working (see `README.md`).
Double-clicking `index.html` also shows the page, but the form cannot
send from there.

## 2. Folder structure

```
AUSH/
│
├── index.html              the page itself
├── README.md               start here: folder structure + how to run
├── start-local-server.bat  double-click to run the website with PHP
├── local-server.php        rules for that local test server
├── .env                    the REAL secret Gmail settings (never shared)
├── .env.example            list of the secret settings (no real values)
├── .gitignore              keeps the real .env file out of GitHub
├── .htaccess               blocks visitors from opening private files
│
├── assets/                 everything the page shows and runs
│   ├── css/
│   │   └── style.css       all styles
│   ├── js/
│   │   └── script.js       all JavaScript
│   └── images/
│       ├── logo.webp               logo in the header
│       ├── hero-background.png     big banner picture at the top
│       ├── therapy-abhyangam.jpg   ┐
│       ├── therapy-kativasthi.jpg  │
│       ├── therapy-elakizhi.jpg    │ the six therapy
│       ├── therapy-shirodhara.jpg  │ card photos
│       ├── therapy-nasyam.jpg      │
│       ├── therapy-steam-bath.jpg  ┘
│       ├── cta-herbs.jpg           photo in the dark-green pill banner
│       ├── faq-herbs.jpg           photo next to the FAQ
│       ├── clinic-lobby.png        photo in the clinic locations banner
│       ├── CREDITS.txt             where each image came from
│       └── favicons/               the small logo in the browser tab,
│           ├── favicon.ico         in bookmarks and on phones (all made
│           ├── favicon-16x16.png   from logo.webp; linked in the <head>
│           ├── favicon-32x32.png   of index.html)
│           ├── favicon-48x48.png
│           ├── favicon.png
│           └── apple-touch-icon.png
│
├── php/                    the server code that sends the emails
│   ├── send-enquiry.php    receives the form, sends the emails
│   ├── csrf-token.php      gives the page its secret token
│   ├── includes/           settings, checks, email texts, sending
│   ├── lib/PHPMailer/      the PHPMailer library (do not edit)
│   └── storage/            counters (made automatically)
│
├── logs/                   error.log is written here when an email fails
│
└── docs/                   the guides
    ├── CODE-GUIDE.md       this guide
    └── EMAIL-SETUP.md      how the form sends emails + Gmail setup
```

## 3. How the three files are connected

`index.html` is the boss. It loads the other two files:

```html
<link rel="stylesheet" href="assets/css/style.css">   <!-- near the top, inside <head> -->
<script src="assets/js/script.js"></script>           <!-- at the bottom, before </body> -->
```

The files talk to each other through **names**:

- HTML gives an element a name: `<section class="hero">`
- CSS styles that name with a dot in front: `.hero { ... }`
- JavaScript finds elements by name: `document.getElementById("consultation-form")`

So if you see `class="care-card"` in the HTML and want to know how it is
styled, search for `.care-card` in `style.css`
(press **Ctrl + F** in VS Code).

## 4. Image paths (important!)

A path tells the browser where a file is. The path always starts from
**the file you are writing in**.

| Written in | Path | Why |
|---|---|---|
| `index.html` | `assets/images/logo.webp` | `index.html` sits next to the `assets` folder |
| `assets/css/style.css` | `../images/hero-background.png` | `style.css` is inside `assets/css/`, so `../` first goes **up one folder** (to `assets/`) |

If an image does not show, the path is almost always the reason.
Check the spelling: `Logo.webp` and `logo.webp` are different names.

## 5. Page sections and where to find them

The page is built from top to bottom. All three files use the same
order and the same section names in their comments.

| Section on the page | In `index.html` search for | In `style.css` section |
|---|---|---|
| Header (logo, Call, WhatsApp) | `HEADER` | 4 |
| Banner + booking form | `HERO` | 5 |
| Cream strip with three facts | `TRUST HIGHLIGHTS` | 6 |
| Four green cards | `AREAS OF CARE` | 8 |
| Six photo cards | `THERAPIES` | 9 |
| Dark-green pill banner | `CONSULTATION CTA` | 10 |
| Three steps + three reasons | `WHAT TO EXPECT` | 11 |
| Questions and answers | `FAQ` | 12 |
| Clinic locations banner | `CLINIC LOCATIONS` | 13 |
| Bottom green banner | `FOOTER CTA` | 14 |

| Enquiry popup (the form in a popup) | `ENQUIRY POPUP` | 19 |
| Extra form fields, compact form on laptops | `HERO` | 21 |
| Branch popup (four clinic branches) | `BRANCH POPUP` | 19 + 20 |

Other `style.css` sections: 1 = colours and fonts, 2 = base rules,
3 = buttons, 7 = headings, 15–17 = tablet and phone layouts,
18 = animations.

## 6. What the JavaScript does

`assets/js/script.js` has these jobs:

1. **Form checking.** When the visitor presses *Request Appointment*, it
   checks the name, mobile number, date and consent box. If something is
   wrong, it shows a red message under that field. If all is fine, it
   sends the form to `php/send-enquiry.php`, which saves the enquiry and
   answers at once, so the "Thank you" message appears immediately. The
   server emails the clinic and the customer right after answering
   (see `php/includes/queue.php`).
2. **FAQ.** Clicking a question opens or closes its answer.
3. **Find Your Nearest Clinic (branch popup).** Opens a popup with the four
   branches. Clicking a branch name shows its address, phone, email,
   directions, MRT and bus details, plus a Google Maps link. All of this
   text comes from the `BRANCHES` list (section 1). The *Enquire* button
   opens the enquiry popup with that branch already chosen.

4. **Animations.** Hides the page loader when the page is ready, and makes
   headings, texts, photos and cards fade in when you scroll to them.
   The list `REVEAL_TARGETS` (section 6) says which elements animate.
   The movement itself is written in `style.css`, section 18.

JavaScript does not change styles directly. It only adds or removes a
class name, and the CSS does the rest:

| JavaScript adds this class | CSS then… |
|---|---|
| `has-error` | makes the field border red and shows the error text |
| `is-success` / `is-error` | shows the green / red message box under the form |
| `is-sent` (on the form card) | hides the form and shows the Thank You message |
| `is-open` | opens the FAQ answer |
| `page-loaded` (on `<html>`) | fades out the page loader |
| `reveal` + `is-visible` | fades and slides an element into place |
| `is-open` (on a `.modal`) | fades a popup in |
| `popup-open` (on `<html>`) | stops the page behind a popup from scrolling |
| `is-active` (on a branch button) | makes the chosen branch dark green |
| `is-scrolled` / `is-hidden` (on the header) | shows the header shadow / slides the header away |

5. **Enquiry popup.** *Book a Consultation* and *Request Appointment* open
   the enquiry form in a popup. There is only **one** form on the page:
   the script moves the form card from the banner into the popup and moves
   it back when the popup closes (section 7).
6. **Header on scroll.** The header stays at the top of the screen, slides
   away when you scroll down and comes back when you scroll up. A thin
   green line under it shows how far the page is scrolled (section 8).

**Note:** sending needs PHP. VS Code Live Server and a double-clicked
`index.html` cannot run PHP, so the form shows a red message there.
Use `start-local-server.bat` to test on your own computer.
`EMAIL-SETUP.md` explains it step by step.

## 7. How to make common changes

| I want to… | Do this |
|---|---|
| Change a colour everywhere | `style.css`, section 1: change the value after the colour name, e.g. `--green-800` |
| Change some text | Find the text in `index.html` and type the new text |
| Change the phone / WhatsApp number | `index.html`, `HEADER`: replace `6500000000` in both links |
| Change a branch name, address, phone, email, directions, MRT or bus text | `script.js`, section 1: edit the `BRANCHES` list (used by the dropdown **and** the branch popup) |
| Set the exact Google Maps link of a branch | `script.js`, section 1: paste the link into `mapUrl` of that branch |
| Stop the header from hiding on scroll | `style.css`, section 18.5: delete the `.site-header.is-hidden` rule |
| Remove the thin green scroll line | `style.css`, section 18.5: delete the `.site-header::after` rule |
| Replace a photo | Put the new photo in `assets/images/` with the **same file name** as the old one |
| Change an FAQ question or answer | `index.html`, `FAQ`: edit the text inside the `<button>` or the `<p>` |
| Change who receives enquiries, or an email's wording | See `EMAIL-SETUP.md`, section 7 |
| Change a form error message | `script.js`, section 3: edit the text inside the `validate...` functions |
| Change the look on phones only | `style.css`, section 16 |
| Make the animations slower or faster | `style.css`, section 18.1: change `--reveal-time` |
| Animate a new element on scroll | `script.js`, section 6: add one line to `REVEAL_TARGETS` |
| Remove the page loader | `style.css`, section 18.2: delete that part |

## 8. Things still to finish (marked `TODO` in the code)

- Real phone and WhatsApp numbers (`index.html`, header)
- Real branch details: address, phone, email, directions, MRT, bus and
  Google Maps link for all four branches (`script.js`, `BRANCHES` list)
- Fill in the Gmail address and App Password in the `.env` file
  (`EMAIL-SETUP.md`, section 3)

## 9. Small word list

| Word | Meaning |
|---|---|
| Tag | An HTML element, like `<p>` or `<img>` |
| Class | A name given to an element so CSS and JavaScript can find it |
| Selector | The part of a CSS rule that says which element to style, e.g. `.btn` |
| Property | What a CSS rule changes, e.g. `color` or `font-size` |
| Variable | A value with a name, e.g. `--green-800` in CSS or `const CLINICS` in JavaScript |
| Flexbox | `display: flex` – puts items in one row or one column |
| Grid | `display: grid` – puts items in rows **and** columns |
| Media query | `@media (max-width: …)` – rules used only on smaller screens |
| Responsive | The page changes its layout to fit the screen size |
| Function | A named block of JavaScript that does one job |
| Event | Something that happens, like a `click` or a form `submit` |
| CTA | "Call to action" – a part that asks the visitor to do something |
| SVG | A picture made from drawing instructions; used for the icons |

## 10. Tips for learning

- Change **one small thing**, save, and refresh the browser to see what happened.
- Press **F12** in the browser to open the developer tools. Right-click any
  part of the page and choose **Inspect** to see its HTML and CSS.
- If something breaks, press **Ctrl + Z** in VS Code to undo.
