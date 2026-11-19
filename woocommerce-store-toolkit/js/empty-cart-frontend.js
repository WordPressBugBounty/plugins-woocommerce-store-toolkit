import { createRoot, useState } from '@wordpress/element';
import { subscribe, useDispatch } from '@wordpress/data';
import { __ } from '@wordpress/i18n';
import domReady from '@wordpress/dom-ready';

/**
 * The block's metadata — the single source for its name and its cart area parents, shared
 * with the editor registration in empty-cart-block.js and with the PHP registration, which
 * reads the same file.
 */
import metadata from '../block.json';

/**
 * The parameters PHP attaches to this handle.
 *
 * Read defensively: if the localisation never landed the button cannot work, and failing
 * quietly here is better than throwing and taking the Quick Enhancement down with it.
 */
const params = window.woo_st_empty_cart_params || {};

const EmptyCartButton = () => {
  const [isLoading, setIsLoading] = useState(false);
  const { invalidateResolutionForStore } = useDispatch('wc/store/cart');

  const handleClick = async () => {
    if (isLoading) {
      return;
    }

    setIsLoading(true);

    try {
      const response = await fetch(params.ajax_url, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
        },
        body: new URLSearchParams({
          action: 'woo_st_empty_cart',
          security: params.empty_cart_nonce,
        }),
      });

      const result = await response.json();

      if (result.success) {
        invalidateResolutionForStore();

        // The Cart block reads the cart from its own store, but a classic theme's header
        // mini-cart is a WooCommerce fragment and would otherwise keep showing the old
        // count until the next full page load.
        if (window.jQuery) {
          window.jQuery(document.body).trigger('wc_fragment_refresh');
        }
      } else {
        console.error('Error:', result);
        alert(__('Error emptying cart. Please try again.', 'woocommerce-store-toolkit'));
      }
    } catch (error) {
      console.error('Fetch error:', error);
      alert(__('Error emptying cart. Please try again.', 'woocommerce-store-toolkit'));
    } finally {
      setIsLoading(false);
    }
  };

  return (
    <button className='button wc-empty-cart' onClick={handleClick} disabled={isLoading}>
      {isLoading ? __('Emptying Cart...', 'woocommerce-store-toolkit') : __('Empty Cart', 'woocommerce-store-toolkit')}
    </button>
  );
};

/**
 * Register the placed block with WooCommerce so it renders the button where the merchant
 * put it, instead of leaving the saved markup as inert markup.
 *
 * Retried because WooCommerce's cart bundle reads the component registry eagerly: the
 * registration has to land before it does. Mirrors the guard in place-order-button-frontend.js.
 */
const registerEmptyCartBlock = (attemptsLeft = 50) => {
  const blocksCheckout = window.wc && window.wc.blocksCheckout;

  if (!blocksCheckout || typeof blocksCheckout.registerCheckoutBlock !== 'function') {
    if (attemptsLeft > 0) {
      setTimeout(() => registerEmptyCartBlock(attemptsLeft - 1), 100);
    } else {
      console.error('Store Toolkit: wc.blocksCheckout is unavailable, so the Empty Cart Button block cannot render.');
    }
    return;
  }

  try {
    blocksCheckout.registerCheckoutBlock({
      metadata: {
        name: metadata.name,
        parent: metadata.parent,
      },
      component: EmptyCartButton,
    });
  } catch (error) {
    // Never let this take down the Quick Enhancement below: registerCheckoutBlock throws if
    // WooCommerce ever renames the cart inner block areas, which are internal constants.
    console.error('Store Toolkit: could not register the Empty Cart Button block.', error);
  }
};

/**
 * Append the button to the Cart block for the "Add Empty Cart Button" Quick Enhancement.
 *
 * @return {boolean} True once the Cart block has rendered its items and there is nothing
 *                   left to do — either because the button was appended, or because one is
 *                   already on the page.
 */
const addEmptyCartButton = () => {
  const target = document.querySelector('.wp-block-woocommerce-cart-items-block');

  if (!target || target.children.length === 0) {
    return false;
  }

  // The merchant's placed block renders through WooCommerce's own React tree, in the same
  // pass that fills the items area — so by the time there is anything to append to, a
  // placed button is already in the DOM. One runtime check is therefore enough to keep the
  // Quick Enhancement from adding a second one.
  if (document.querySelector('.wc-empty-cart')) {
    return true;
  }

  createRoot(target.appendChild(document.createElement('div'))).render(<EmptyCartButton />);

  return true;
};

domReady(() => {
  // Compared as a string: wp_localize_script() stringifies everything it is given, and "0"
  // would be truthy.
  if ('1' !== String(params.auto_inject)) {
    return;
  }

  const unsubscribe = subscribe(() => {
    const cartItemsLoaded = addEmptyCartButton();
    if (cartItemsLoaded) {
      unsubscribe();
    }
  });
});

registerEmptyCartBlock();
