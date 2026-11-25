<?php

declare(strict_types=1);

namespace Drupal\riad_service\Hook;

use Drupal\Core\Entity\EntityFormInterface;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\node\NodeInterface;
use Drupal\riad_service\Plugin\Validation\Constraint\ServicePricingConstraint as Pricing;

/**
 * Hooks for the "service" content type. Every hook is scoped to that bundle.
 */
class ServiceHooks {

  /**
   * Implements hook_entity_type_alter().
   *
   * Server-side validation: applies to forms, Entity API and any other caller
   * of $node->validate(). The validator ignores every other bundle.
   *
   * @see \Drupal\Core\Entity\EntityTypeInterface::addConstraint()
   * @see \Drupal\riad_service\Plugin\Validation\Constraint\ServicePricingConstraintValidator
   */
  #[Hook('entity_type_alter')]
  public function entityTypeAlter(array &$entity_types): void {
    if (isset($entity_types['node'])) {
      $entity_types['node']->addConstraint('ServicePricing');
    }
  }

  /**
   * Implements hook_node_presave().
   *
   * A currency only makes sense next to a price: drop the default one when
   * the service has no price. Services only, never other bundles.
   */
  #[Hook('node_presave')]
  public function nodePresave(NodeInterface $node): void {
    if ($node->bundle() !== Pricing::BUNDLE) {
      return;
    }
    foreach (Pricing::FIELDS as $field_name) {
      if (!$node->hasField($field_name)) {
        return;
      }
    }
    if ($node->get(Pricing::FIELD_PRICE)->isEmpty() && !$node->get(Pricing::FIELD_CURRENCY)->isEmpty()) {
      $node->set(Pricing::FIELD_CURRENCY, NULL);
    }
  }

  /**
   * Implements hook_form_BASE_FORM_ID_alter() for node forms.
   *
   * Progressive enhancement only (#states): the server validation above stays
   * the source of truth. The price stays visible while it holds a value, so a
   * validation error is never attached to a hidden field.
   */
  #[Hook('form_node_form_alter')]
  public function formNodeFormAlter(array &$form, FormStateInterface $form_state): void {
    $form_object = $form_state->getFormObject();
    if (!$form_object instanceof EntityFormInterface) {
      return;
    }
    $node = $form_object->getEntity();
    if (!$node instanceof NodeInterface || $node->bundle() !== Pricing::BUNDLE) {
      return;
    }
    if (!isset($form[Pricing::FIELD_PRICE], $form[Pricing::FIELD_CURRENCY])) {
      return;
    }

    $states = $this->pricingStates();
    $form[Pricing::FIELD_PRICE]['#states'] = $states[Pricing::FIELD_PRICE];
    $form[Pricing::FIELD_CURRENCY]['#states'] = $states[Pricing::FIELD_CURRENCY];
  }

  /**
   * Builds the #states rules of the price and currency widgets.
   *
   * Price and currency are shown for a fixed price, a price on request, or as
   * soon as the price holds a value. The price is required for a fixed price,
   * the currency as soon as a price is entered. Selectors target the widgets'
   * HTML names, so they must follow the field names and the widget types
   * (select for the mode, single number input for the price).
   *
   * @return array<string, array<string, array<mixed>>>
   *   #states arrays keyed by field name.
   *
   * @see \Drupal\Core\Form\FormHelper::processStates()
   */
  private function pricingStates(): array {
    $mode = ':input[name="' . Pricing::FIELD_PRICING_TYPE . '"]';
    $price = ':input[name="' . Pricing::FIELD_PRICE . '[0][value]"]';
    // An "or" list: Drupal #states uses the literal string 'or' as separator.
    $visible = [
      [$mode => ['value' => Pricing::PRICING_FIXED]],
      'or',
      [$mode => ['value' => Pricing::PRICING_ON_REQUEST]],
      'or',
      [$price => ['filled' => TRUE]],
    ];

    return [
      Pricing::FIELD_PRICE => [
        'visible' => $visible,
        'required' => [$mode => ['value' => Pricing::PRICING_FIXED]],
      ],
      Pricing::FIELD_CURRENCY => [
        'visible' => $visible,
        'required' => [$price => ['filled' => TRUE]],
      ],
    ];
  }

}
