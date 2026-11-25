<?php

declare(strict_types=1);

namespace Drupal\riad_service\Plugin\Validation\Constraint;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\Validation\Attribute\Constraint;
use Symfony\Component\Validator\Attribute\HasNamedArguments;
use Symfony\Component\Validator\Constraint as SymfonyConstraint;

/**
 * Checks price/currency consistency against the pricing type of a service.
 *
 * Attached to the node entity type but only acts on the "service" bundle.
 */
#[Constraint(
  id: 'ServicePricing',
  label: new TranslatableMarkup('Service pricing', [], ['context' => 'Validation'])
)]
class ServicePricingConstraint extends SymfonyConstraint {

  public const BUNDLE = 'service';

  public const FIELD_PRICING_TYPE = 'field_pricing_type';

  public const FIELD_PRICE = 'field_price';

  public const FIELD_CURRENCY = 'field_currency';

  /**
   * Fields the pricing rules read; all must exist on the bundle.
   */
  public const FIELDS = [self::FIELD_PRICING_TYPE, self::FIELD_PRICE, self::FIELD_CURRENCY];

  public const PRICING_INCLUDED = 'included';

  public const PRICING_FREE = 'free';

  public const PRICING_FIXED = 'fixed';

  public const PRICING_ON_REQUEST = 'on_request';

  #[HasNamedArguments]
  public function __construct(
    mixed $options = NULL,
    public string $fixedWithoutPriceMessage = 'Le prix est obligatoire pour un service à tarif fixe (0 est accepté).',
    public string $includedWithPriceMessage = 'Un service « Inclus dans le séjour » ne peut pas avoir de prix : videz le champ Prix ou changez le mode de tarification.',
    public string $freeWithPriceMessage = 'Un service gratuit ne peut pas avoir de prix : videz le champ Prix ou changez le mode de tarification.',
    public string $priceWithoutCurrencyMessage = 'La devise est obligatoire lorsqu’un prix est renseigné.',
    ?array $groups = NULL,
    mixed $payload = NULL,
  ) {
    parent::__construct($options, $groups, $payload);
  }

}
