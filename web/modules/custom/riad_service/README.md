# Riad Service

Business rules for the `service` content type (catalogue of services offered
by the riad). The content type itself, its fields and displays live in
`config/sync`; this module only holds what configuration cannot express.

## Pricing rules (`field_pricing_type`, `field_price`, `field_currency`)

| Mode | Price | Currency |
|---|---|---|
| `included` (Inclus dans le séjour) | forbidden | not kept |
| `free` (Gratuit) | forbidden | not kept |
| `fixed` (Tarif fixe) | required, `>= 0` (0 is valid) | required with the price |
| `on_request` (Sur demande) | optional | required only if a price is set |

* **Validation**: constraint `ServicePricing`, attached to the `node` entity
  type by `hook_entity_type_alter()` and active **only for the `service`
  bundle**. It runs for the node form and for any `$node->validate()` call.
  Errors are attached to `field_price` / `field_currency`. Messages are in French
  (single-language site).
* **Currency normalisation**: `hook_node_presave()` empties `field_currency`
  when a service has no price (the field default is MAD, so it would otherwise
  be stored and rendered next to nothing). Other bundles are never touched.
* **Form**: `#states` show/hide the price and currency widgets according to the
  mode. It is progressive enhancement; the server validation is authoritative.
  The price stays visible while it holds a value.
* No uniqueness is enforced on `field_reference`.

## Reading guide

Read in this order:

| File | Role |
|---|---|
| `riad_service.info.yml` | Declares the module (depends on `node`). |
| `src/Plugin/Validation/Constraint/ServicePricingConstraint.php` | The constraint: field/mode constants shared by the module, and the French messages. No logic. |
| `src/Plugin/Validation/Constraint/ServicePricingConstraintValidator.php` | The rules table above, as code. Returns early for any bundle other than `service`. |
| `src/Hook/ServiceHooks.php` | Three hooks: attaches the constraint, normalises the currency on save, adds `#states` to the form. Every one starts with a bundle guard. |

Drupal mechanisms involved: attribute-based plugin discovery (`#[Constraint]`),
object-oriented hooks (`#[Hook]`, no `.module` file), entity validation (typed
data + Symfony Validator, `Node::validate()`), `hook_entity_type_alter()`,
`hook_node_presave()`, `hook_form_BASE_FORM_ID_alter()` and Form API `#states`.

Checking by hand: add a service in `/node/add/service`; try `fixed` without
price, `included` or `free` with a price, and a price with the currency set to
"- Aucun -". Each must be refused with its own message.

## Scope limits

* A service without associated rooms (`field_rooms` empty) is global; with
  rooms it only concerns those rooms. This module does not implement any
  filtering logic.
* `field_service_status` is independent from the Drupal publication status.
