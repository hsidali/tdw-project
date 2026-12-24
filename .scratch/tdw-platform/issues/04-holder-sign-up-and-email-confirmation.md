# 04: Holder sign-up and email confirmation

**What to build:** A visitor signs up as a holder by choosing their institution, receives a confirmation email, and clicks the link to confirm the account. Unconfirmed accounts disappear after 24 hours, so the same email address can sign up again.

**Blocked by:** 02, 03

**Status:** ready-for-agent

- [x] The sign-up form asks for a username, email, full name, password and an institution from a list. Errors (taken username or email, weak password) are shown without losing what was typed
- [x] A new account starts as `pending_email`, and a confirmation email is sent through the mailer interface (PHPMailer over SMTP in production, configured in a config file; the fake mailer in tests)
- [x] The token is random, stored only as a hash, single use, and valid for 24 hours
- [x] Confirming makes the account `active` if the institution's validation mode is `auto`, or `pending_manager` if it is `manager`, and the page tells the holder which one applies
- [x] An expired or already-used link shows a clear message
- [x] At the start of every sign-up request, accounts still `pending_email` after more than 24 hours are physically deleted with one indexed delete, and each deletion is audit-logged. This is the only physical delete in the system
- [x] Tests use the fake mailer to read the link, the fake clock to cross the 24-hour mark, and check both validation modes, reuse of the email after cleanup, and refusal of an expired or reused token
