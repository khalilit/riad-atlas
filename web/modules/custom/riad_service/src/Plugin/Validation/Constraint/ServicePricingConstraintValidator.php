<?php

declare(strict_types=1);

namespace Drupal\riad_service\Plugin\Validation\Constraint;

use Drupal\node\NodeInterface;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;

/**
 * Validates the ServicePricing constraint.
 */
class ServicePricingConstraintValidator extends ConstraintValidator {

  /**
   * {@inheritdoc}
   */
  public function validate(mixed $entity, Constraint $constraint): void {
    if (!$entity instanceof NodeInterface || $entity->bundle() !== ServicePricingConstraint::BUNDLE) {
      return;
    }
    if (!$constraint instanceof ServicePricingConstraint) {
      return;
    }
    // ContentEntityBase::get() throws on an unknown field: a field removed from
    // the bundle must not make every service fail to validate or save.
    foreach (ServicePricingConstraint::FIELDS as $field_name) {
      if (!$entity->hasField($field_name)) {
        return;
      }
    }

    // An unknown or empty mode matches no rule below: the field's own
    // validation (allowed values, required) reports it.
    $mode = $entity->get(ServicePricingConstraint::FIELD_PRICING_TYPE)->value;
    // A price of 0 is a real price: FieldItemList::isEmpty() treats "0" as set.
    $has_price = !$entity->get(ServicePricingConstraint::FIELD_PRICE)->isEmpty();
    $has_currency = !$entity->get(ServicePricingConstraint::FIELD_CURRENCY)->isEmpty();

    if ($has_price && $mode === ServicePricingConstraint::PRICING_INCLUDED) {
      $this->addPriceViolation($constraint->includedWithPriceMessage);
    }
    elseif ($has_price && $mode === ServicePricingConstraint::PRICING_FREE) {
      $this->addPriceViolation($constraint->freeWithPriceMessage);
    }
    elseif (!$has_price && $mode === ServicePricingConstraint::PRICING_FIXED) {
      $this->addPriceViolation($constraint->fixedWithoutPriceMessage);
    }

    if ($has_price && !$has_currency) {
      $this->context->buildViolation($constraint->priceWithoutCurrencyMessage)
        ->atPath(ServicePricingConstraint::FIELD_CURRENCY)
        ->addViolation();
    }
  }

  /**
   * Adds a violation on the price field.
   */
  private function addPriceViolation(string $message): void {
    $this->context->buildViolation($message)
      ->atPath(ServicePricingConstraint::FIELD_PRICE)
      ->addViolation();
  }

}
