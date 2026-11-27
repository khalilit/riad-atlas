/**
 * @file
 * Range facets (capacity, price): one free end, accessible handles, exact values.
 *
 * - Each range has a single free end (data-riad-lock names the locked one: the
 *   capacity is a minimum, the price a maximum). The locked handle is disabled
 *   at the bound of the index and its field is hidden, but still submitted:
 *   Facets Exposed Filters needs both ends of a range.
 * - The bounds of a range follow the other filters (after "Suite" the capacity
 *   goes from 2-6 to 3-4). A locked end sent as the current bound would
 *   therefore wrongly cut the range once the other filters change again (a
 *   minimum of 4 with a maximum of 4 would exclude a room for 6). When a range
 *   is active, the form sends the locked end as data-riad-open instead, a value
 *   beyond any room (capacity 999, price 0).
 * - The free handle gets an accessible name (the legend) and a spoken value
 *   (data-riad-valuetext), for example "4 personnes ou plus".
 * - Facets Exposed Filters 3.0.7 snaps a value typed in a field to the nearest
 *   value present in the index (typing 2090 gives 2100, so a room at 2100
 *   would wrongly pass a maximum of 2090). The change event of the fields is
 *   taken over here: the typed value is clamped to the bounds and set as is.
 */

((Drupal, once) => {
  Drupal.behaviors.riadRangeSlider = {
    attach(context) {
      once('riad-range-slider', '.facets-exposed-range-slider', context).forEach(
        (fieldset) => {
          const slider = fieldset.querySelector('[data-facets-exposed-range-slider]');
          if (!slider || !slider.noUiSlider) {
            return;
          }

          const min = Number.parseFloat(slider.dataset.min);
          const max = Number.parseFloat(slider.dataset.max);
          const lock = slider.dataset.riadLock;
          const legend = fieldset.querySelector('legend');
          const title = legend ? legend.textContent.trim() : '';
          const origins = slider.querySelectorAll('.noUi-origin');
          const inputs = [
            fieldset.querySelector('[data-facets-exposed-range-slider-min]'),
            fieldset.querySelector('[data-facets-exposed-range-slider-max]'),
          ];
          const lockedIndex = { min: 0, max: 1 }[lock];
          const freeIndex = lockedIndex === undefined ? undefined : 1 - lockedIndex;

          const name = (handle, label) => {
            if (handle) {
              handle.setAttribute('aria-label', label);
            }
          };

          if (lockedIndex === undefined) {
            // No lock: both handles are free and told apart by their name.
            name(
              origins[0] && origins[0].querySelector('.noUi-handle'),
              Drupal.t('@title : valeur minimale', { '@title': title }),
            );
            name(
              origins[1] && origins[1].querySelector('.noUi-handle'),
              Drupal.t('@title : valeur maximale', { '@title': title }),
            );
          } else {
            const lockedOrigin = origins[lockedIndex];
            const lockedHandle = lockedOrigin && lockedOrigin.querySelector('.noUi-handle');
            const freeHandle = origins[freeIndex] && origins[freeIndex].querySelector('.noUi-handle');
            // The locked end goes back to its bound (a hand-made URL could
            // have moved it), then the handle and its field are taken out.
            slider.noUiSlider.setHandle(lockedIndex, lockedIndex === 0 ? min : max, true, true);
            if (lockedOrigin) {
              lockedOrigin.setAttribute('disabled', 'true');
            }
            if (lockedHandle) {
              lockedHandle.setAttribute('aria-hidden', 'true');
              lockedHandle.setAttribute('tabindex', '-1');
            }
            const lockedInput = inputs[lockedIndex];
            if (lockedInput) {
              lockedInput.readOnly = true;
              const wrapper = lockedInput.closest('.form-item');
              if (wrapper) {
                wrapper.hidden = true;
              }
            }
            const freeWrapper = inputs[freeIndex] && inputs[freeIndex].closest('.form-item');
            if (freeWrapper) {
              freeWrapper.classList.add('riad-range__free');
            }
            name(freeHandle, title);

            const text = slider.dataset.riadValuetext;
            if (text && freeHandle) {
              const speak = () => {
                const value = Number.parseFloat(slider.noUiSlider.get()[freeIndex]);
                freeHandle.setAttribute(
                  'aria-valuetext',
                  value === 1 ? text.replace('personnes', 'personne').replace('@value', value) : text.replace('@value', value),
                );
              };
              slider.noUiSlider.on('update', speak);
              speak();
            }
          }

          const open = slider.dataset.riadOpen;
          const form = fieldset.closest('form');
          if (lockedIndex !== undefined && open !== undefined && form) {
            form.addEventListener('submit', () => {
              const free = inputs[freeIndex];
              if (free && free.value.trim() !== '' && inputs[lockedIndex]) {
                inputs[lockedIndex].value = open;
              }
            });
          }

          // Capture phase on the fieldset: runs before the listeners of the
          // fields themselves, which are stopped.
          fieldset.addEventListener(
            'change',
            (event) => {
              const input = event.target;
              const index = inputs.indexOf(input);
              if (index === -1) {
                return;
              }
              event.stopPropagation();
              let value = Number.parseFloat(input.value);
              if (Number.isNaN(value)) {
                value = index === 0 ? min : max;
              }
              slider.noUiSlider.setHandle(
                index,
                Math.min(Math.max(value, min), max),
                true,
                true,
              );
            },
            true,
          );
        },
      );
    },
  };
})(Drupal, once);
