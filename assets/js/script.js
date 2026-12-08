/* =========================================================
   AYUSH AYURVEDA SINGAPORE - PAGE BEHAVIOUR (assets/js/script.js)

   WHAT THIS FILE DOES
   HTML is the content, CSS is the look, and JavaScript is
   the BEHAVIOUR: what happens when the visitor clicks or
   types. This file does these jobs:
     - checks the consultation form and sends it to the server (php/ folder)
     - opens and closes the FAQ answers
     - opens the branch popup ("Find Your Nearest Clinic")
     - starts the animations (page loader and scroll reveals)
     - opens the enquiry form in a popup
     - shows and hides the header while scrolling

   WORDS YOU WILL SEE A LOT
     const     a named value that does not change
     let       a named value that CAN change
     function  a named block of code we can run when needed
     //        a one-line comment (the browser ignores it)

   SECTIONS IN THIS FILE
   1. Settings (branch list)
   2. Small helper functions
   3. Consultation form: setup, validation and submission
   4. FAQ accordion
   5. "Find Your Nearest Clinic" button (branch popup)
   6. Animations (page loader and scroll reveals)
   7. Popups (the enquiry form and the branch details open in a modal)
   8. Header on scroll
   9. Start everything when the page has loaded
   ========================================================= */


/* =========================================================
   1. SETTINGS
   Values you may want to change later are kept together
   here, at the top, so they are easy to find.
   ========================================================= */

// The four clinic branches. This ONE list is used in two places:
//   - the "Preferred Clinic" dropdown in the enquiry form
//   - the branch popup ("Find Your Nearest Clinic")
// The square brackets [ ] make a list (called an "array").
// Each { } is one branch (called an "object") with named values.
//
// TODO: fill in the real details between the quotes "".
// A detail that is left empty is simply not shown in the popup.
//   name       shown on the branch button and in the dropdown
//   mapSearch  the place name used for the Google Maps search
//   address    full postal address
//   phone      e.g. "+65 6123 4567"
//   email      e.g. "name@example.com"
//   directions how to find the clinic
//   mrt        nearest MRT station
//   bus        bus numbers / bus stop
//   mapUrl     the exact Google Maps link (optional; if empty, a
//              Google Maps search for the clinic is used instead)
const BRANCHES = [
  {
    name: "Little India",
    mapSearch: "Little India Singapore",
    address: "",
    phone: "",
    email: "",
    directions: "",
    mrt: "",
    bus: "",
    mapUrl: ""
  },
  {
    name: "Yishun",
    mapSearch: "Yishun Singapore",
    address: "",
    phone: "",
    email: "",
    directions: "",
    mrt: "",
    bus: "",
    mapUrl: ""
  },
  {
    name: "Tampines",
    mapSearch: "Tampines Singapore",
    address: "",
    phone: "",
    email: "",
    directions: "",
    mrt: "",
    bus: "",
    mapUrl: ""
  },
  {
    name: "JB (Johor Bahru)",
    mapSearch: "Johor Bahru",
    address: "",
    phone: "",
    email: "",
    directions: "",
    mrt: "",
    bus: "",
    mapUrl: ""
  }
];

// The addresses of the two PHP files on the server (see the php/ folder).
//   ENQUIRY_URL     receives the form and sends the emails
//   CSRF_TOKEN_URL  gives the page a secret token that proves the form
//                   was sent from our own page (explained in section 3)
const ENQUIRY_URL = "php/send-enquiry.php";
const CSRF_TOKEN_URL = "php/csrf-token.php";

// The message shown when the form could not be sent.
const SEND_ERROR_MESSAGE = "Sorry, we could not send your enquiry right now. Please try again, or contact us by call or WhatsApp.";

// How long the page waits for the server's answer (in milliseconds;
// 20000 = 20 seconds). The server normally answers in well under a
// second. If no answer comes in this time (for example the visitor's
// internet connection dropped), the error message is shown instead of
// a button that says "Sending..." forever.
const SEND_TIMEOUT_MS = 20000;

// A note for the DEVELOPER. It is never shown on the page. It is written
// to the browser console (press F12) on your own computer, when the page
// is opened in a way that cannot run PHP (a double-clicked file, or
// VS Code Live Server).
const NO_PHP_NOTE = "The form could not reach PHP. VS Code Live Server and double-clicked files cannot run PHP. Start the local PHP server (start-local-server.bat) and open http://localhost:8000 instead. No email was sent.";

// Writes a note for the developer to the browser console (press F12).
// Nothing appears on the page itself.
function logDeveloperNote(note) {
  console.warn("[Enquiry form - developer note] " + note);
}

// true when the page is opened on your own computer (not the live website).
const IS_LOCAL_PAGE = window.location.protocol === "file:" ||
  window.location.hostname === "localhost" ||
  window.location.hostname === "127.0.0.1";

// An email address must look like  name@example.com :
// some text, an "@", some text, a dot, some text, and no spaces.
const EMAIL_PATTERN = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

// A mobile number may start with "+" and must have 8 to 15 digits.
// The text between the two slashes is a "regular expression":
// a pattern used to check text.
//   ^        start of the text
//   \+?      an optional "+" sign
//   \d{8,15} between 8 and 15 digits
//   $        end of the text
const MOBILE_PATTERN = /^\+?\d{8,15}$/;


/* =========================================================
   2. SMALL HELPER FUNCTIONS
   Short functions that are used by the bigger functions
   further down.
   ========================================================= */

// Returns today's date as "YYYY-MM-DD" (the format date inputs use).
// Example: "2026-03-09".
function getTodayString() {
  const today = new Date();
  const year = today.getFullYear();
  // getMonth() counts from 0 (January = 0), so we add 1.
  // padStart(2, "0") adds a zero in front when needed: "3" becomes "03".
  const month = String(today.getMonth() + 1).padStart(2, "0");
  const day = String(today.getDate()).padStart(2, "0");
  return year + "-" + month + "-" + day;
}

// Removes spaces, dashes and brackets from a mobile number.
// Example: "+65 (9123)-4567" becomes "+6591234567".
function cleanMobileNumber(value) {
  return value.replace(/[\s\-()]/g, "");
}

// Shows an error message under a field and marks it red.
//   input   = the form field with the problem
//   message = the text to show under it
function showFieldError(input, message) {
  // closest() looks upwards in the HTML for the box around the input.
  const wrapper = input.closest(".field, .consent");
  // The error <p> has the same id as the input plus "-error",
  // for example "mobile" and "mobile-error".
  const errorText = document.getElementById(input.id + "-error");

  // The class "has-error" switches on the red style (see assets/css/style.css).
  wrapper.classList.add("has-error");
  // aria-invalid tells screen readers that this field has a problem.
  input.setAttribute("aria-invalid", "true");
  if (errorText) {
    errorText.textContent = message;
  }
}

// Removes the error message from a field (the opposite of showFieldError).
function clearFieldError(input) {
  const wrapper = input.closest(".field, .consent");
  const errorText = document.getElementById(input.id + "-error");

  wrapper.classList.remove("has-error");
  input.removeAttribute("aria-invalid");
  if (errorText) {
    errorText.textContent = "";
  }
}

// Shows the message box below the form.
//   type = "success" (green box) or "error" (red box)
function showFormStatus(statusBox, type, message) {
  statusBox.textContent = message;
  // Becomes "form-status is-success" or "form-status is-error".
  statusBox.className = "form-status is-" + type;
}

// Empties and hides the message box below the form.
function hideFormStatus(statusBox) {
  statusBox.textContent = "";
  statusBox.className = "form-status";
}


/* =========================================================
   3. CONSULTATION FORM
   ========================================================= */

// Adds the branch names from the BRANCHES list (section 1) to the dropdown.
function fillClinicOptions(select) {
  // forEach runs the code inside once for every clinic name.
  BRANCHES.forEach(function (branch) {
    const option = document.createElement("option");  // make a new <option>
    option.value = branch.name;
    option.textContent = branch.name;
    select.appendChild(option);                       // put it in the dropdown
  });
}

// The date field looks like a normal text box (so its placeholder shows)
// and turns into a real date picker when the visitor clicks into it.
function setupDateField(dateInput) {
  // "focus" happens when the visitor clicks into the field.
  dateInput.addEventListener("focus", function () {
    dateInput.type = "date";
    dateInput.min = getTodayString();   // past dates cannot be picked
  });

  // "blur" happens when the visitor leaves the field.
  // If no date was chosen, go back to a text box so the placeholder shows again.
  dateInput.addEventListener("blur", function () {
    if (dateInput.value === "") {
      dateInput.type = "text";
    }
  });
}

/* ----- Validation -----
   "Validation" means checking that the visitor typed something sensible.
   Each function below checks ONE field.
   It returns an error message, or an empty string "" when the value is fine. */

function validateName(value) {
  // trim() removes spaces from the start and the end of the text.
  const name = value.trim();
  if (name === "") {
    return "Please enter your full name.";
  }
  if (name.length < 2) {
    return "Please enter at least 2 characters.";
  }
  return "";
}

function validateMobile(value) {
  // Spaces, dashes and brackets are allowed while typing, so remove them first.
  const digitsOnly = cleanMobileNumber(value);
  if (digitsOnly === "") {
    return "Please enter your mobile number.";
  }
  // test() checks the number against the pattern from section 1.
  // The "!" in front means "not".
  if (!MOBILE_PATTERN.test(digitsOnly)) {
    return "Please enter a valid mobile number (8 to 15 digits).";
  }
  return "";
}

function validateEmail(value) {
  const email = value.trim();
  if (email === "") {
    return "Please enter your email address.";
  }
  if (!EMAIL_PATTERN.test(email)) {
    return "Please enter a valid email address.";
  }
  return "";
}

function validateDate(value) {
  // The date is optional, so an empty value is fine.
  // Dates written as "YYYY-MM-DD" can be compared with "<" like normal text.
  if (value !== "" && value < getTodayString()) {
    return "Please choose today or a future date.";
  }
  return "";
}

function validateConsent(isChecked) {
  if (!isChecked) {
    return "Please tick the box so we can contact you.";
  }
  return "";
}

// Checks one input and shows or clears its error.
// Returns true when the value is valid, false when it is not.
function checkField(input) {
  let message = "";

  // Pick the right check by looking at the id of the input.
  if (input.id === "full-name") {
    message = validateName(input.value);
  } else if (input.id === "mobile") {
    message = validateMobile(input.value);
  } else if (input.id === "email") {
    message = validateEmail(input.value);
  } else if (input.id === "preferred-date") {
    message = validateDate(input.value);
  } else if (input.id === "consent") {
    message = validateConsent(input.checked);
  }

  // A message that is not empty means there is a problem.
  if (message) {
    showFieldError(input, message);
    return false;
  }
  clearFieldError(input);
  return true;
}

// Collects the form values into one simple object.
// "form.elements.fullName" finds the field with name="fullName" in the HTML.
function getFormData(form) {
  return {
    fullName: form.elements.fullName.value.trim(),
    mobile: cleanMobileNumber(form.elements.mobile.value),
    email: form.elements.email.value.trim(),
    clinic: form.elements.clinic.value,
    preferredDate: form.elements.preferredDate.value,
    message: form.elements.message.value.trim(),
    consent: form.elements.consent.checked,
    // The hidden spam-trap field (see index.html). It is empty for real visitors.
    website: form.elements.website.value
  };
}

/* ----- Sending the form to the server -----
   The form is sent to php/send-enquiry.php, which checks everything
   again, SAVES the enquiry and answers at once with JSON (a simple
   text format for data). Only after answering does the server email
   the enquiry to the clinic and a confirmation to the customer, so
   the visitor never waits for the (slow) email sending:
     { "ok": true,  "message": "Thank you ..." }
     { "ok": false, "message": "...", "errors": { "email": "..." } }

   No email password is in this file. Everything secret stays on the
   server (in the ".env" file), where visitors cannot see it.

   NOTE: PHP only runs on a web server. If you open index.html by
   double-clicking it, the form cannot be sent and shows the error
   message. That is normal; test sending on the real website. */

// The secret token from the server (empty until it has arrived).
let csrfToken = "";

// Asks the server for the CSRF token and remembers it.
// CSRF protection stops OTHER websites from sending our form in a
// visitor's name: only our own page can read this token, and the
// server refuses a form that comes without it.
// "fetch" sends a request to the server and gives back a Promise.
// (A Promise is JavaScript's way of saying "the result will come later".)
function loadCsrfToken() {
  return fetch(CSRF_TOKEN_URL, { credentials: "same-origin" })
    .then(function (response) {
      return response.json();
    })
    .then(function (result) {
      csrfToken = result.token || "";
      return csrfToken;
    })
    .catch(function () {
      // The token could not be loaded (for example: no internet,
      // or the page was opened without a server).
      csrfToken = "";
      return csrfToken;
    });
}

// Sends the enquiry to the server.
// It returns a Promise:
//   success -> the server's answer, e.g. { ok: true, message: "Thank you ..." }
//   failure -> an object with a "message" and maybe field "errors"
function submitEnquiry(data) {
  // Use the token we already have, or ask for it now.
  const tokenReady = csrfToken ? Promise.resolve(csrfToken) : loadCsrfToken();

  // An AbortController can cancel a fetch. The timer below uses it to
  // stop waiting after SEND_TIMEOUT_MS. (Very old browsers do not have
  // it; there the form simply waits as long as the browser allows.)
  const canAbort = "AbortController" in window;
  const controller = canAbort ? new AbortController() : null;
  const timeoutTimer = setTimeout(function () {
    if (controller) {
      controller.abort();
    }
  }, SEND_TIMEOUT_MS);

  return tokenReady
    .then(function (token) {
      return fetch(ENQUIRY_URL, {
        method: "POST",                           // POST = "here is some data"
        credentials: "same-origin",               // send the session cookie along
        headers: {
          "Content-Type": "application/json",     // the data is JSON
          "X-CSRF-Token": token                   // the secret token
        },
        body: JSON.stringify(data),               // turn the object into JSON text
        signal: controller ? controller.signal : undefined   // lets the timer cancel it
      });
    })
    .then(function (response) {
      // The answer has arrived: the timer is no longer needed.
      clearTimeout(timeoutTimer);
      // 403 means the token was not accepted (for example the page was
      // open for a very long time). Get a fresh one for the next try.
      if (response.status === 403) {
        loadCsrfToken();
      }
      // Read the server's JSON answer.
      return response.json();
    })
    .then(function (result) {
      // On your own computer the server may add a technical explanation
      // ("debug"). It goes to the console only, never onto the page.
      if (result && result.debug) {
        logDeveloperNote(result.debug);
      }
      // "ok" is only true when the server has really SAVED the enquiry.
      // (The emails are sent right after that; see php/send-enquiry.php.)
      if (result && result.ok) {
        return result;
      }
      // The server said no: pass its message and field errors on to ".catch".
      throw {
        message: (result && result.message) || SEND_ERROR_MESSAGE,
        errors: (result && result.errors) || null
      };
    })
    .catch(function (problem) {
      clearTimeout(timeoutTimer);
      // Problems made above already have a message. Anything else
      // (no connection, an answer that is not JSON) gets the general one.
      if (problem && problem.message && !(problem instanceof Error)) {
        throw problem;
      }
      // On your own computer an unreadable answer nearly always means
      // "PHP is not running". Note that in the console for the developer.
      // The page itself always shows the same clean message.
      if (IS_LOCAL_PAGE) {
        logDeveloperNote(NO_PHP_NOTE);
      }
      throw { message: SEND_ERROR_MESSAGE, errors: null };
    });
}

// Shows the mistakes the SERVER found under the right fields.
//   errors = for example { email: "Please enter a valid email address." }
// The names (fullName, mobile ...) are the "name" values of the fields.
function showServerFieldErrors(form, errors) {
  if (!errors) {
    return;
  }
  // Object.keys gives the list of names inside the object.
  Object.keys(errors).forEach(function (fieldName) {
    const input = form.elements[fieldName];
    if (input && input.id) {
      showFieldError(input, errors[fieldName]);
    }
  });
}

// Connects everything above to the real form on the page.
function setupConsultationForm() {
  const form = document.getElementById("consultation-form");
  // If the page has no form, stop here so nothing breaks.
  if (!form) {
    return;
  }

  // Find the parts of the form we need.
  const statusBox = document.getElementById("form-status");
  const submitButton = form.querySelector(".btn-submit");
  const formCard = form.closest(".form-card");
  const thanksBox = document.getElementById("form-thanks");
  const thanksAgainButton = document.getElementById("form-thanks-again");

  // The words on the button are its first piece of text ("Request Appointment").
  // We remember them so we can show "Sending..." and put them back afterwards.
  const buttonLabel = submitButton.firstChild;
  const buttonText = buttonLabel.textContent;

  // true while an enquiry is on its way to the server.
  // It stops the same enquiry from being sent twice (a double click,
  // or pressing Enter twice). The server has a second check of its own:
  // see "DUPLICATE CHECK" in php/send-enquiry.php.
  let isSending = false;
  const dateInput = form.elements.preferredDate;

  // The fields that must be checked. (Clinic and message are
  // optional and accept anything, so they are not in this list.)
  const checkedInputs = [
    form.elements.fullName,
    form.elements.mobile,
    form.elements.email,
    dateInput,
    form.elements.consent
  ];

  fillClinicOptions(form.elements.clinic);
  setupDateField(dateInput);

  // Ask the server for the secret token now, so it is ready
  // by the time the visitor has filled in the form.
  loadCsrfToken();

  // Checks a field again, but only if it is currently showing an error.
  // This makes the red message disappear as soon as the visitor fixes it.
  function recheckIfInvalid(input) {
    if (input.closest(".has-error")) {
      checkField(input);
    }
  }

  checkedInputs.forEach(function (input) {
    // When the visitor leaves a text field that has something in it, check it.
    input.addEventListener("blur", function () {
      if (input.type !== "checkbox" && input.value !== "") {
        checkField(input);
      }
    });
    // "input" fires on every key press; "change" fires when a
    // checkbox is ticked or a date is picked.
    input.addEventListener("input", function () {
      recheckIfInvalid(input);
    });
    input.addEventListener("change", function () {
      recheckIfInvalid(input);
    });
  });

  // Shows the Thank You message in place of the form.
  // The class "is-sent" on the card does the swap (assets/css/style.css, section 21).
  function showThanks() {
    // Keep the card the same height, so the page does not jump.
    formCard.style.minHeight = formCard.offsetHeight + "px";
    formCard.classList.add("is-sent");
    // Move the focus to the message, so screen readers read it aloud.
    thanksBox.focus({ preventScroll: true });
  }

  // "Send Another Enquiry": hide the message and show the empty form again.
  thanksAgainButton.addEventListener("click", function () {
    formCard.classList.remove("is-sent");
    formCard.style.minHeight = "";
    form.elements.fullName.focus({ preventScroll: true });
  });

  // This runs when the visitor presses "Request Appointment".
  form.addEventListener("submit", function (event) {
    // Stop the browser from reloading the page (its normal form behaviour).
    event.preventDefault();

    // An enquiry is already being sent: ignore a second press.
    if (isSending) {
      return;
    }
    hideFormStatus(statusBox);

    // Check every field and remember the first one with a problem.
    let firstInvalidInput = null;
    checkedInputs.forEach(function (input) {
      const isValid = checkField(input);
      if (!isValid && !firstInvalidInput) {
        firstInvalidInput = input;
      }
    });

    // If something is wrong, put the cursor in that field and stop.
    if (firstInvalidInput) {
      firstInvalidInput.focus();
      return;
    }

    // Everything is valid: send the enquiry.
    const data = getFormData(form);
    isSending = true;
    submitButton.disabled = true;               // stops the visitor from sending twice
    submitButton.setAttribute("aria-busy", "true");
    // LOADING INDICATOR: the words change to "Sending..." and the class
    // "is-loading" swaps the arrow for a small spinning circle
    // (the circle is drawn in assets/css/style.css, section 22.5).
    submitButton.classList.add("is-loading");
    buttonLabel.textContent = "Sending... ";

    submitEnquiry(data)
      // .then runs ONLY when the server answered "ok": the enquiry is saved.
      .then(function () {
        form.reset();               // empty all the fields
        dateInput.type = "text";    // show the date placeholder again
        showThanks();               // show the Thank You message
      })
      // .catch runs when sending failed. "problem" says what went wrong.
      .catch(function (problem) {
        // If the server found a mistake in a field, show it under that field.
        showServerFieldErrors(form, problem.errors);
        showFormStatus(statusBox, "error", problem.message || SEND_ERROR_MESSAGE);
      })
      // .finally runs in both cases: make the button usable again.
      .finally(function () {
        isSending = false;
        submitButton.disabled = false;
        submitButton.removeAttribute("aria-busy");
        submitButton.classList.remove("is-loading");
        buttonLabel.textContent = buttonText;
      });
  });
}


/* =========================================================
   4. FAQ ACCORDION
   An "accordion" is a list where each item opens and
   closes when you click it.
   ========================================================= */

// Each question opens and closes its own answer when clicked.
function setupFaqAccordion() {
  // querySelectorAll finds ALL elements with the class "faq-question".
  const questions = document.querySelectorAll(".faq-question");

  questions.forEach(function (question) {
    question.addEventListener("click", function () {
      const item = question.closest(".faq-item");
      // toggle() adds the class if it is missing and removes it if it is there.
      // It gives back true when the item is now open.
      // The CSS does the actual opening and closing (see section 12 of style.css).
      const isOpen = item.classList.toggle("is-open");
      // Tell screen readers whether the answer is open ("true") or closed ("false").
      question.setAttribute("aria-expanded", String(isOpen));
    });
  });
}


/* =========================================================
   5. "FIND YOUR NEAREST CLINIC" BUTTON (branch popup)
   The button (data-open-branches in index.html) opens a popup
   with the four branches. Clicking a branch name shows that
   branch's details. All the texts come from the BRANCHES list
   in section 1; nothing is typed into index.html.

   The popup's open/close behaviour is shared with the enquiry
   popup: see createPopup() in section 7.
   ========================================================= */

// Which details are shown for a branch, in this order.
//   key   = the name of the value in the BRANCHES list
//   label = the small heading shown above the value
//   icon  = the icon from the icon library in index.html
const BRANCH_FIELDS = [
  { key: "address",    label: "Address",     icon: "pin" },
  { key: "phone",      label: "Phone",       icon: "phone" },
  { key: "email",      label: "Email",       icon: "mail" },
  { key: "directions", label: "Directions",  icon: "compass" },
  { key: "mrt",        label: "Nearest MRT", icon: "train" },
  { key: "bus",        label: "Bus",         icon: "bus" }
];

// Makes one icon, the same as writing this in HTML:
//   <svg class="icon"><use href="#icon-pin"></use></svg>
// SVG elements must be made with createElementNS (not createElement).
function makeIcon(name) {
  const svgType = "http://www.w3.org/2000/svg";
  const svg = document.createElementNS(svgType, "svg");
  const use = document.createElementNS(svgType, "use");
  svg.setAttribute("class", "icon");
  svg.setAttribute("aria-hidden", "true");
  use.setAttribute("href", "#icon-" + name);
  svg.appendChild(use);
  return svg;
}

// Returns the Google Maps link for a branch.
// If the branch has its own mapUrl, that one is used. Otherwise we
// build a Google Maps search link from the clinic name and address.
function getBranchMapUrl(branch) {
  if (branch.mapUrl) {
    return branch.mapUrl;
  }
  const searchText = "Ayush Ayurveda " + branch.mapSearch + " " + branch.address;
  // replace(/\s+/g, " ") turns line breaks and double spaces into one space.
  // ("\s" means "any kind of space"; "+" means "one or more of them".)
  // encodeURIComponent makes the text safe to use inside a link.
  const cleanText = searchText.replace(/\s+/g, " ").trim();
  return "https://www.google.com/maps/search/?api=1&query=" + encodeURIComponent(cleanText);
}

// Makes the value part of one detail row.
// Phone numbers and email addresses become links that can be tapped.
function makeBranchValue(key, value) {
  let element;
  if (key === "phone") {
    element = document.createElement("a");
    element.href = "tel:" + value.replace(/[^\d+]/g, "");   // keep only digits and "+"
  } else if (key === "email") {
    element = document.createElement("a");
    element.href = "mailto:" + value;
  } else {
    element = document.createElement("span");
  }
  element.className = "branch-detail-value";
  element.textContent = value;
  return element;
}

// openEnquiry = the function that opens the enquiry popup (from section 7).
function setupBranchPopup(openEnquiry) {
  const modal = document.getElementById("branch-modal");
  // If the page has no branch popup, stop here so nothing breaks.
  if (!modal) {
    return;
  }

  // Find the parts of the popup we need.
  const tabsBox = document.getElementById("branch-tabs");
  const nameText = document.getElementById("branch-name");
  const detailsList = document.getElementById("branch-details");
  const pendingNote = document.getElementById("branch-pending");
  const mapLink = document.getElementById("branch-map");
  const enquireButton = document.getElementById("branch-enquire");
  const openButtons = document.querySelectorAll("[data-open-branches]");

  const popup = createPopup(modal);
  let currentBranch = BRANCHES[0];   // the branch that is showing
  let opener = null;                 // the button that opened the popup
  const tabs = [];                   // the four branch buttons

  // Fills the popup with the details of one branch.
  function showBranch(branch) {
    currentBranch = branch;

    // Mark the chosen branch button.
    tabs.forEach(function (tab, index) {
      const isActive = BRANCHES[index] === branch;
      tab.classList.toggle("is-active", isActive);
      tab.setAttribute("aria-pressed", String(isActive));
    });

    nameText.textContent = "Ayush Ayurveda – " + branch.name;

    // Empty the list, then add one row for every detail that has a value.
    detailsList.textContent = "";
    BRANCH_FIELDS.forEach(function (field) {
      const value = branch[field.key];
      if (!value) {
        return;   // nothing to show for this detail
      }
      const row = document.createElement("li");
      const textBox = document.createElement("div");
      const label = document.createElement("span");
      label.className = "branch-detail-label";
      label.textContent = field.label;
      textBox.appendChild(label);
      textBox.appendChild(makeBranchValue(field.key, value));
      row.appendChild(makeIcon(field.icon));
      row.appendChild(textBox);
      detailsList.appendChild(row);
    });

    // The note is only shown while a branch has no details yet.
    pendingNote.hidden = detailsList.children.length > 0;
    mapLink.href = getBranchMapUrl(branch);
  }

  // Make one button for every branch.
  BRANCHES.forEach(function (branch) {
    const tab = document.createElement("button");
    tab.type = "button";
    tab.className = "branch-tab";
    tab.textContent = branch.name;
    tab.addEventListener("click", function () {
      showBranch(branch);
    });
    tabsBox.appendChild(tab);
    tabs.push(tab);
  });

  showBranch(currentBranch);

  // "Find Your Nearest Clinic" opens the popup.
  openButtons.forEach(function (button) {
    button.addEventListener("click", function (event) {
      // Stop the link from scrolling up to the form (its normal behaviour).
      event.preventDefault();
      opener = button;
      popup.open(button);
    });
  });

  // "Enquire": close this popup and open the enquiry form
  // with this branch already chosen in the dropdown.
  enquireButton.addEventListener("click", function () {
    if (!openEnquiry) {
      return;
    }
    popup.close(false);
    openEnquiry(opener, currentBranch.name);
  });
}


/* =========================================================
   6. ANIMATIONS (page loader and scroll reveals)
   JavaScript does not animate anything itself. It only adds
   and removes class names at the right moment. The movement
   is written in assets/css/style.css, section 18.

   Classes used here:
     has-motion      on <html>: animations are switched on
     page-loaded     on <html>: the page is ready, hide the loader
     reveal          the element starts hidden and waits
     reveal-...      how it comes in (down, left, right, zoom, image)
     reveal-delay-N  how long it waits (for the one-after-another effect)
     is-visible      the element is on screen: play the animation
   ========================================================= */

// Which elements animate when they scroll into view, and how.
//   selector = which elements (written like in CSS)
//   effect   = "up" (default), "down", "left", "right", "zoom" or "image"
// To animate something new, add one line here. No HTML change is needed.
const REVEAL_TARGETS = [
  // Header
  { selector: ".site-header .logo, .header-actions .btn", effect: "down" },
  // Hero: the form card and everything inside it
  { selector: ".form-card", effect: "up" },
  { selector: ".form-leaf", effect: "zoom" },
  { selector: ".form-title, .consult-form .field, .btn-submit, .consent", effect: "up" },
  // Trust highlights
  { selector: ".trust-item", effect: "up" },
  // Headings and the text under them
  { selector: ".section-title, .section-subtitle, .block-title", effect: "up" },
  // Areas of care and therapy cards
  // (the care cards use "zoom": their section cuts off anything that moves outside it)
  { selector: ".care-card", effect: "zoom" },
  { selector: ".therapy-card", effect: "up" },
  // Consultation banner
  { selector: ".cta-banner", effect: "zoom" },
  { selector: ".cta-image", effect: "image" },
  { selector: ".cta-text h2, .cta-text p, .cta-banner .btn", effect: "up" },
  // What to Expect + Why Ayush
  { selector: ".steps > li", effect: "up" },
  { selector: ".why-list li", effect: "right" },
  // FAQ
  { selector: ".faq-image", effect: "left" },
  { selector: ".faq-item", effect: "up" },
  // Clinic locations
  { selector: ".locations-banner", effect: "zoom" },
  { selector: ".locations-info, .locations-action", effect: "up" },
  { selector: ".locations-image", effect: "image" },
  // Footer
  { selector: ".footer-cta-text h2, .footer-cta-text p, .footer-cta .btn", effect: "up" }
];

// The biggest delay class that exists in the CSS (reveal-delay-8).
const MAX_REVEAL_DELAY = 8;
// Time between two elements that appear together.
// Keep this the same as --reveal-step in assets/css/style.css.
const REVEAL_STEP_MS = 80;
// The loader is hidden after this time even if a photo is still loading.
const LOADER_MAX_WAIT_MS = 2500;

// Removes all animation classes from an element, so it is
// exactly as it was written in index.html.
function removeRevealClasses(element) {
  // Array.from makes a copy of the class list, so we can safely
  // remove classes while going through it.
  Array.from(element.classList).forEach(function (className) {
    // startsWith("reveal") matches "reveal", "reveal-down", "reveal-delay-2" ...
    if (className.startsWith("reveal") || className === "is-visible") {
      element.classList.remove(className);
    }
  });
}

function setupAnimations() {
  // document.documentElement is the <html> element.
  const page = document.documentElement;

  // true when the visitor asked their device for less movement.
  const prefersLessMotion = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
  // Very old browsers do not have IntersectionObserver.
  const canObserve = "IntersectionObserver" in window;

  // In both cases: show the page normally, without animations.
  if (prefersLessMotion || !canObserve) {
    page.classList.add("page-loaded");
    return;
  }

  // Switch the animations on (the hidden start state in the CSS needs this class).
  page.classList.add("has-motion");

  // Step 1: give every chosen element its start classes.
  REVEAL_TARGETS.forEach(function (target) {
    document.querySelectorAll(target.selector).forEach(function (element) {
      element.classList.add("reveal");
      if (target.effect !== "up") {
        element.classList.add("reveal-" + target.effect);
      }
    });
  });

  // All elements that wait for their animation, in page order (top to bottom).
  const revealElements = Array.from(document.querySelectorAll(".reveal"));

  // Step 2: an IntersectionObserver watches the elements and calls this
  // function whenever one of them scrolls into (or out of) view.
  // "entries" is the list of elements whose visibility just changed.
  const observer = new IntersectionObserver(function (entries) {
    const nowVisible = [];

    entries.forEach(function (entry) {
      if (entry.isIntersecting) {
        nowVisible.push(entry.target);
      } else if (entry.boundingClientRect.bottom < 0) {
        // The element is ABOVE the screen (the page was opened or
        // reloaded further down). Nobody would see its animation,
        // so show it right away.
        observer.unobserve(entry.target);
        removeRevealClasses(entry.target);
      }
    });

    // Sort from top of the page to bottom, so the stagger runs in reading order.
    nowVisible.sort(function (a, b) {
      return revealElements.indexOf(a) - revealElements.indexOf(b);
    });

    // Step 3: play the animations. Elements that appear together
    // get a growing delay: the 1st starts now, the 2nd after 80 ms,
    // the 3rd after 160 ms, and so on.
    nowVisible.forEach(function (element, index) {
      // Math.min keeps the delay from growing past the biggest CSS class.
      const delaySteps = Math.min(index, MAX_REVEAL_DELAY);
      if (delaySteps > 0) {
        element.classList.add("reveal-delay-" + delaySteps);
      }
      element.classList.add("is-visible");
      observer.unobserve(element);   // each element animates only once

      // Step 4: when the animation is surely finished, remove the classes
      // again so the normal hover effects work as usual.
      setTimeout(function () {
        removeRevealClasses(element);
      }, delaySteps * REVEAL_STEP_MS + 1700);
    });
  }, {
    threshold: 0.12   // start when 12% of the element is on screen
  });

  // Hides the loader and starts watching the elements.
  let hasStarted = false;
  function startAnimations() {
    if (hasStarted) {
      return;   // already running, do nothing the second time
    }
    hasStarted = true;
    page.classList.add("page-loaded");
    revealElements.forEach(function (element) {
      observer.observe(element);
    });
  }

  // Start when the page and its pictures have loaded...
  if (document.readyState === "complete") {
    startAnimations();
  } else {
    window.addEventListener("load", startAnimations);
    // ...or after 2.5 seconds at the latest, so a slow picture
    // never keeps the visitor waiting.
    setTimeout(startAnimations, LOADER_MAX_WAIT_MS);
  }
}


/* =========================================================
   7. POPUPS (modals)
   A "modal" is a box that opens on top of the page with a
   dark layer behind it. The page has two of them:
     - the enquiry popup  (id="enquiry-modal")
     - the branch popup   (id="branch-modal", see section 5)

   Both work the same way, so the shared part is written once
   in createPopup(). The look and the fade/slide movement are
   in assets/css/style.css, section 19. JavaScript only adds and
   removes the classes "is-open" (on the popup) and
   "popup-open" (on <html>).
   ========================================================= */

// How long the closing animation takes.
// Keep this the same as --popup-time in assets/css/style.css.
const POPUP_CLOSE_TIME_MS = 300;

// Stops the page behind a popup from scrolling.
function lockPageScroll() {
  const page = document.documentElement;   // the <html> element
  if (page.classList.contains("popup-open")) {
    return;   // already locked
  }
  // Hiding the scrollbar makes the page a little wider,
  // so we add the same space back as padding.
  const scrollbarWidth = window.innerWidth - page.clientWidth;
  document.body.style.paddingRight = scrollbarWidth + "px";
  page.classList.add("popup-open");
}

// Lets the page scroll again, but only when no popup is open any more.
function unlockPageScroll() {
  if (document.querySelector(".modal.is-open")) {
    return;
  }
  document.documentElement.classList.remove("popup-open");
  document.body.style.paddingRight = "";
}

// Gives one popup its open and close behaviour.
//   modal    = the popup element (class="modal" in index.html)
//   onClosed = a function that runs after the closing animation (optional)
// It gives back two functions: open(trigger) and close().
function createPopup(modal, onClosed) {
  const dialog = modal.querySelector(".modal-dialog");
  const closeButtons = modal.querySelectorAll("[data-close-modal]");

  let lastTrigger = null;   // the button that opened the popup
  let closeTimer = null;    // the timer that waits for the closing animation

  function open(trigger) {
    // If the popup was just closing, cancel that.
    clearTimeout(closeTimer);
    lastTrigger = trigger;

    lockPageScroll();
    modal.classList.add("is-open");   // the CSS fades the popup in
    modal.setAttribute("aria-hidden", "false");
    // Put the keyboard focus inside the popup.
    dialog.focus({ preventScroll: true });
  }

  // returnFocus = false is used when another popup opens right after this one.
  function close(returnFocus) {
    if (!modal.classList.contains("is-open")) {
      return;
    }
    modal.classList.remove("is-open");   // the CSS fades the popup out
    modal.setAttribute("aria-hidden", "true");

    // Wait until the fade-out has finished, then tidy up.
    closeTimer = setTimeout(function () {
      if (onClosed) {
        onClosed();
      }
      unlockPageScroll();
    }, POPUP_CLOSE_TIME_MS);

    // Give the focus back to the button that opened the popup.
    if (returnFocus !== false && lastTrigger) {
      lastTrigger.focus({ preventScroll: true });
    }
  }

  // The close button and the dark background both close the popup.
  closeButtons.forEach(function (button) {
    button.addEventListener("click", function () {
      close();
    });
  });

  document.addEventListener("keydown", function (event) {
    if (!modal.classList.contains("is-open")) {
      return;
    }

    // The Escape key closes the popup.
    if (event.key === "Escape") {
      close();
      return;
    }

    // The Tab key stays inside the popup: after the last item it goes
    // back to the first one (and the other way round with Shift + Tab).
    if (event.key === "Tab") {
      const focusable = dialog.querySelectorAll("a[href], button:not(:disabled), input, select, textarea");
      const first = focusable[0];
      const last = focusable[focusable.length - 1];
      const current = document.activeElement;

      if (event.shiftKey && (current === first || current === dialog)) {
        event.preventDefault();
        last.focus();
      } else if (!event.shiftKey && current === last) {
        event.preventDefault();
        first.focus();
      }
    }
  });

  return { open: open, close: close };
}

/* ----- The enquiry popup -----
   "Book a Consultation" and "Request Appointment" (the links with
   data-open-enquiry in index.html) open the enquiry form in a popup.

   IMPORTANT: there is only ONE form on the page. We do not copy it.
   We MOVE the existing form card (id="book") from the hero into the
   popup, and move it back when the popup closes. Because it is the
   same element, its fields, styles, validation and submission
   (section 3) keep working as before. */

// Sets up the enquiry popup and gives back a function that opens it:
//   openEnquiry(trigger, branchName)
// branchName is optional: when given, that branch is chosen in the
// "Preferred Clinic" dropdown (used by the branch popup, section 5).
function setupEnquiryPopup() {
  const modal = document.getElementById("enquiry-modal");
  const formCard = document.getElementById("book");
  // If the page has no popup or no form, stop here so nothing breaks.
  if (!modal || !formCard) {
    return null;
  }

  const dialog = modal.querySelector(".modal-dialog");
  const clinicSelect = document.getElementById("clinic");
  const openButtons = document.querySelectorAll("[data-open-enquiry]");

  // An invisible box that keeps the form's place in the hero while
  // the form is in the popup, so the page behind does not jump.
  const placeholder = document.createElement("div");
  placeholder.className = "form-card-placeholder";

  // After the closing animation: the form returns to the hero.
  const popup = createPopup(modal, function () {
    placeholder.replaceWith(formCard);
  });

  function openEnquiry(trigger, branchName) {
    popup.open(trigger);

    // Move the form card into the popup (only if it is not there already).
    if (!dialog.contains(formCard)) {
      // Give the placeholder the same size as the card, then swap them.
      placeholder.style.width = formCard.offsetWidth + "px";
      placeholder.style.height = formCard.offsetHeight + "px";
      formCard.parentNode.insertBefore(placeholder, formCard);
      dialog.appendChild(formCard);

      // If a scroll animation (section 6) was still waiting on the card
      // or its fields, remove it so nothing is invisible in the popup.
      removeRevealClasses(formCard);
      formCard.querySelectorAll(".reveal").forEach(removeRevealClasses);
    }

    // Choose the branch in the dropdown when one was given.
    if (branchName && clinicSelect) {
      clinicSelect.value = branchName;
    }
  }

  openButtons.forEach(function (button) {
    button.addEventListener("click", function (event) {
      // Stop the link from scrolling up to the form (its normal behaviour).
      event.preventDefault();
      openEnquiry(button);
    });
  });

  return openEnquiry;
}


/* =========================================================
   8. HEADER ON SCROLL
   The header stays at the top of the screen. While the
   visitor scrolls, this function adds and removes two
   classes; the movement is in assets/css/style.css, section 18.5.
     is-scrolled  the page is not at the very top: show a soft shadow
     is-hidden    the visitor scrolls down: slide the header away
                  (it comes back as soon as they scroll up)
   It also sets --scroll-progress (a number from 0 to 1) for
   the thin green line that shows how far the page is scrolled.
   ========================================================= */

// The header only hides after the page is scrolled this far (in pixels).
const HEADER_HIDE_AFTER_PX = 200;

function setupHeaderOnScroll() {
  const header = document.querySelector(".site-header");
  if (!header) {
    return;
  }

  let lastScrollY = window.scrollY;   // where the page was last time
  let isWaiting = false;              // true while an update is already planned

  function update() {
    const scrollY = window.scrollY;
    const isGoingDown = scrollY > lastScrollY;

    // toggle(name, condition) adds the class when the condition is true
    // and removes it when it is false.
    header.classList.toggle("is-scrolled", scrollY > 10);
    header.classList.toggle("is-hidden", isGoingDown && scrollY > HEADER_HIDE_AFTER_PX);

    // How far the page is scrolled: 0 = top, 1 = bottom.
    const maxScroll = document.documentElement.scrollHeight - window.innerHeight;
    const progress = maxScroll > 0 ? Math.min(scrollY / maxScroll, 1) : 0;
    header.style.setProperty("--scroll-progress", progress);

    lastScrollY = scrollY;
    isWaiting = false;
  }

  // "scroll" fires very often. requestAnimationFrame makes sure we only
  // update once per screen refresh, which keeps scrolling smooth.
  window.addEventListener("scroll", function () {
    if (!isWaiting) {
      isWaiting = true;
      requestAnimationFrame(update);
    }
  }, { passive: true });

  update();
}


/* =========================================================
   9. START EVERYTHING
   "DOMContentLoaded" fires when the browser has finished
   reading index.html. Only then do all the elements exist,
   so only then is it safe to run our setup functions.
   ========================================================= */
document.addEventListener("DOMContentLoaded", function () {
  setupConsultationForm();
  setupFaqAccordion();
  setupAnimations();
  setupHeaderOnScroll();
  // The enquiry popup gives back the function that opens it,
  // and the branch popup needs that function for its "Enquire" button.
  const openEnquiry = setupEnquiryPopup();
  setupBranchPopup(openEnquiry);
});
