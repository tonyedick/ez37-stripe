# Lead forms and Brevo (brochure request, ICE2028 interest)

Code: `ez37-site-blocks/src/Leads.php` (REST routes `ez37/v1/brochure` and `ez37/v1/ice2028`), `ez37-site-blocks/assets/leads.js`,
form markup in `bin/lib/ezh-lib.php` (`ezh_brochure_form_html`, `ezh_section_brochure`, `ezh_section_ice`).

## What happens
- **Brochure form (Home and footer):** the brochure PDF is always emailed to the visitor (never opened on the page). Every request is saved
  in Brevo (list "Brochure requests"). Only people who tick the box are also added to the "Mailing list".
- **ICE2028 pop-up (Home):** name, email and organisation go to the Brevo list "ICE2028 interest". No email is sent.
- Protection: hidden honeypot field, 6 submissions per IP per hour, server-side validation. A Brevo outage never blocks the brochure email.

## Settings (never commit these; put them in wp-config.php or the server environment)
| Name | Meaning |
|---|---|
| `EZ37_BREVO_API_KEY` | Brevo API key (v3) |
| `EZ37_BREVO_LIST_BROCHURE` | numeric id of the list "Brochure requests" |
| `EZ37_BREVO_LIST_MAILING` | numeric id of the list "Mailing list" |
| `EZ37_BREVO_LIST_ICE2028` | numeric id of the list "ICE2028 interest" |
| `EZ37_BREVO_ORG_ATTRIBUTE` | optional; Brevo attribute for the organisation (default `COMPANY`). If it does not exist in Brevo the contact is still saved, without the organisation. |

## Files to replace before go-live
- `ez37-site-blocks/assets/docs/ez37-services-brochure.pdf` is a PLACEHOLDER (copied from a sample resource). Replace it with the real services brochure.
- `ez37-site-blocks/assets/docs/from-coaching-to-business-impact-2026.pdf` is the ICE2026 report (announcement bar and Expo section link to it).
- Local DDEV cannot reach Brevo without a key: the form still emails the brochure (check Mailpit) and logs a line.
