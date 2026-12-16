# Changelog

All notable changes to this project are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.0.1] - 2026-12-16

### Fixed
- **Stores > Configuration > Customers > Sign-in Methods** opens again. With this package installed, the page failed
  with `Email template is not defined.`: the **Confirmation Email Template** field looks for its default template under
  the name of its configuration path, and the template was declared under another one. The template's identifier is now
  `customer_sign_in_set_up_confirmation_template` (it was `customer_sign_in_set_up_confirmation_link`). Its label, file
  and content are the same.

## [1.0.0] - 2026-12-10

### Added
- **Confirm Email Before the First Second Step** (website scope, default No): a customer with no passkey,
  authenticator app or phone opens a link sent to their email address, in the same browser, before they add one.
  While they have not, the sign-in engine refuses every enrolment and **Sign-in & Security** shows the reason and
  **Send the link**.
- The link works once, for the **Confirmation Window (minutes)** (default 30; a value that is not a whole number of 1 or
  more gives 30), only in the browser session that sent it and only for the account's current address. A link
  opened elsewhere is not used up. The confirmation lasts the same window and ends at sign-out.
- At most three links per customer within any hour.
- **Pause After an Email Change (hours)** (website scope, default 24, 0 turns it off, a value that is not a whole
  number of 0 or more gives 24): an email address set less than that long ago cannot be confirmed. The customer
  reads when it can, in the store view's time zone, and no link of the hour is used. Every change of a customer's
  email address saved through the customer repository is recorded in the table
  `hryvinskyi_customer_sign_in_set_up_address_change`.
- Both numbers are read by the sign-in engine's rule for number settings
  (`Hryvinskyi\CustomerSignIn\Api\SettingNumberInterface`): a whole number written with digits alone, at least the
  setting's least value. The admin and `bin/magento config:set` refuse any other value on save, through the engine's
  backend models `NumberOfOneOrMore` and `NumberOfZeroOrMore`.
- A link the store could not email is reported as not sent: `We could not send the link. Try again in a few
  minutes.`
