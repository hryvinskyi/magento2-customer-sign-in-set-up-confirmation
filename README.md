# Email confirmation before the first second sign-in step

A customer who has no passkey, authenticator app or phone yet confirms their email address before they add one: they open a link sent to the address, in the browser where they are setting up. Someone who knows only the password can sign in, but cannot set up the second step for the account and so take it over. The link does not sign anyone in.

## What the customer sees

While **Confirm Email Before the First Second Step** is **Yes** for the website, and the signed-in customer has no second step:

1. **Sign-in & Security** shows `Confirm your email address before you add a sign-in method.` in place of the method sections, then `We will send a link to <address>. Open it in this browser, then add your sign-in method.` and the button **Send the link** (**Send a new link** once a link was sent from this browser).
2. After the click the page says `We sent a link to <address>. Open it in this browser. It works for <N> minutes.` The email `Confirm your email address to set up your sign-in` holds the button **Confirm my email address**.
3. The link, opened in the same browser while the customer is signed in, shows **Sign-in & Security** with `Your email address is confirmed. Add a sign-in method now.` and the method sections.

### Messages

| Message | When |
|---|---|
| `Open the link in the browser where you are setting up your sign-in, while you are signed in.` | The link was opened in another browser, or where nobody is signed in. Nothing is confirmed, and the link still works in the right browser. |
| `This link no longer works. Send a new one.` | The link expired, was used, was replaced by a newer one, or was sent before the account's email address changed. |
| `We sent you several links in the last hour. Use the latest one, or try again later.` | A fourth link within an hour. |
| `Your email address changed recently. You can confirm it for a new sign-in method after <date and time>.` | The account's email address changed less than **Pause After an Email Change (hours)** ago. No link is sent, and none of the three links of the hour is used. The time is shown in the store view's time zone. |
| `We could not send the link. Try again in a few minutes.` | The store could not send the email. The attempt counts as one of the three links of the hour. |

## Configuration

**Stores** > **Configuration** > **Customers** > **Sign-in Methods** > **First Second Step**.

| Setting | Scope | Default | What it does |
|---|---|---|---|
| **Confirm Email Before the First Second Step** | Website | No | Holds a customer with no second step back from adding a method until they open the link. |
| **Confirmation Window (minutes)** | Website | 30 | How long the link works, and how long the customer may add a method after opening it. A value that is not a whole number of 1 or more written with digits alone (`30m`, ` 30 `, `0`) is refused on save, in the admin and through `bin/magento config:set`; written into `app/etc/env.php` by hand, it gives the default of 30. |
| **Pause After an Email Change (hours)** | Website | 24 | How long after the account's email address changes the new address cannot be confirmed. 0 turns the pause off. A value that is not a whole number of 0 or more written with digits alone (`24h`, ` 24 `, `-1`) is refused on save, in the admin and through `bin/magento config:set`; written into `app/etc/env.php` by hand, it gives the default of 24. |
| **Confirmation Email Template** | Store view | Sign-in Set-up Confirmation Link | The email of the link. |
| **Email Sender** | Store view | General Contact | Who the email comes from. |

## Security behaviour

- **Only the browser that asked.** The session that sent the link keeps a SHA-256 hash of its token, for that customer. A link opened anywhere else is not used up: a mail scanner or a second device confirms nothing.
- **Only the current address.** A link names the account and the address it was sent to. After the address changes, it no longer works.
- **Not a brand-new address.** A signed-in customer can change the account's email address with the password alone. Someone who knows only the password could put in their own address and confirm it at once. So a new address cannot be confirmed for the **Pause After an Email Change (hours)**. The store emails the old address about the change, and the owner has that time to act. Every change saved through the customer repository counts: the storefront account page, the admin and the web API. A new account does not start a pause, and neither does a change of letter case only.
- **Only for a while, only in this session.** The confirmation lasts the confirmation window and ends when the customer signs out.
- **Never for a customer with a second step.** They prove themselves with it; a new method needs their recent sign-in as before.
- **One link at a time.** A new link replaces the earlier ones of the customer.
- The hold is an enrolment admission of the sign-in engine: every way to add a method is refused while it holds, not only the page.

## Requirements

- Magento Open Source or Adobe Commerce 2.4.x with a Luma-based theme. The suite is built and tested on 2.4.9.
- PHP 8.1 to 8.5.
- `hryvinskyi/magento2-customer-sign-in-api`, `-customer-sign-in` and `-customer-sign-in-frontend` ^1.1, `hryvinskyi/magento2-verification-code` ^1.0, `hryvinskyi/magento2-rate-limit` ^1.1 and `hryvinskyi/magento2-clock` ^1.0.
- The platform's Config, Customer, Email and Store modules.

## Installation

Run from the Magento root.

```bash
composer require hryvinskyi/magento2-customer-sign-in-set-up-confirmation
bin/magento module:enable Hryvinskyi_CustomerSignInSetUpConfirmation
bin/magento setup:upgrade
bin/magento setup:di:compile  # production mode only
bin/magento cache:flush
```

Then set **Confirm Email Before the First Second Step** to **Yes**. Verify on the storefront: sign in as a customer with no second step and open **Sign-in & Security**. It shows **Send the link** and no method sections.

## Registrations

| Where | What |
|---|---|
| Enrolment admissions | Item `set_up_confirmation` in the `admissions` argument of `Hryvinskyi\CustomerSignIn\Model\EnrolmentAdmissions`, global `etc/di.xml`: `Model\SetUpHold`. |
| Storefront route | Added to frontName `customersignin` before `Hryvinskyi_CustomerSignInFrontend`: `confirmation/send` (POST, form key), `confirmation/confirm` (GET, `token`). |
| Layout | `customersignin_security_index`: `customer.signin.security.set_up_confirmation` in `customer.signin.security.held`. |
| Email template | `customer_sign_in_set_up_confirmation_template`, label **Sign-in Set-up Confirmation Link**, file `set_up_confirmation_link.html`. |
| Rate-limit bucket | `customer_sign_in_set_up_link`: 3 links per customer, sliding hour. |
| Verification codes | Purpose `customer_sign_in_set_up`, subject `<customer id>:<address>`, one entry, with a link token; it lives the confirmation window. |
| Event observer | `hryvinskyi_customer_sign_in_set_up_address_change` on `customer_save_after_data_object`, global `etc/events.xml`: `Observer\RecordAddressChange`. |
| Session keys | `hryvinskyi_customer_sign_in_set_up_link` (the hash of the link sent), `hryvinskyi_customer_sign_in_set_up_confirmed` (when the customer confirmed). |
| Table | `hryvinskyi_customer_sign_in_set_up_address_change`: `customer_id` (primary key, deleted with the customer) and `changed_at` (UTC), the last change of each customer's email address. |

The package registers no cron job, command or ACL resource.

## Tests

Run from the Magento root.

- Unit: `vendor/bin/phpunit -c app/code/Hryvinskyi/CustomerSignInSetUpConfirmation/phpunit.xml.dist`.
- Integration: the platform's harness in `dev/tests/integration`, against its own database, one run at a time. `cd dev/tests/integration && php -d memory_limit=4G ../../../vendor/bin/phpunit -c phpunit.xml ../../../app/code/Hryvinskyi/CustomerSignInSetUpConfirmation/Test/Integration`.
- Static analysis: PHPStan 2.x at level 10 with the package's `phpstan.neon.dist` and `vendor/bin/phpcs --standard=app/code/Hryvinskyi/CustomerSignInSetUpConfirmation/phpcs.xml.dist app/code/Hryvinskyi/CustomerSignInSetUpConfirmation`.
