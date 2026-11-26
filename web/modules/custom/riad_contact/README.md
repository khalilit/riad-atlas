# Riad Contact

Fixes one core behaviour of the site-wide contact form (`contact`): `MessageForm::save()` sends the e-mail and then
**always** adds the confirmation, ignoring the result. When the transport failed, the visitor saw "Impossible
d'envoyer le courriel" **and** "Votre message a bien été envoyé".

The module wraps the form's save handler (`ContactHooks::submitMessage()`):

* mail accepted by the transport: the confirmation (from the form's *message* setting) is shown once;
* mail refused (the mail manager raised an error): only the error is shown, the form is rebuilt and keeps what the
  visitor typed, no confirmation.

Nothing else changes: recipients, Honeypot, flood control and validation stay core's. A failed attempt still counts
for the flood limit.
