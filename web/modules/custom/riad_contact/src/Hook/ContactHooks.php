<?php

declare(strict_types=1);

namespace Drupal\riad_contact\Hook;

use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Messenger\MessengerInterface;

/**
 * Hooks for the site-wide contact form ("contact").
 */
class ContactHooks {

  /**
   * Implements hook_form_FORM_ID_alter().
   *
   * Core's MessageForm::save() always adds the confirmation, even when the mail
   * manager reported a failure (visitors then saw both "Unable to send email"
   * and "Your message has been sent"). The save handler is wrapped so the
   * confirmation only appears when no error was raised while sending.
   */
  #[Hook('form_contact_message_contact_form_alter')]
  public function formAlter(array &$form, FormStateInterface $form_state): void {
    foreach ($form['actions']['submit']['#submit'] ?? [] as $i => $callback) {
      if ($callback === '::save') {
        $form['actions']['submit']['#submit'][$i] = [static::class, 'submitMessage'];
      }
    }
  }

  /**
   * Saves and sends the message, then reports the real outcome.
   *
   * The sending errors are the ones the mail manager adds to the messenger. On
   * failure the form is rebuilt: the visitor keeps what was typed and no
   * confirmation is shown.
   */
  public static function submitMessage(array $form, FormStateInterface $form_state): void {
    $form_object = $form_state->getFormObject();
    $contact_form = $form_object->getEntity()->getContactForm();
    $confirmation = $contact_form->getMessage();
    $messenger = \Drupal::messenger();
    $errors_before = count($messenger->messagesByType(MessengerInterface::TYPE_ERROR));

    // Core adds the confirmation itself: hide it while it runs, restore it after.
    $contact_form->setMessage('');
    try {
      $form_object->save($form, $form_state);
    }
    finally {
      $contact_form->setMessage($confirmation);
    }

    if (count($messenger->messagesByType(MessengerInterface::TYPE_ERROR)) > $errors_before) {
      $form_state->setRebuild();
    }
    elseif ($confirmation) {
      $messenger->addStatus($confirmation);
    }
  }

}
