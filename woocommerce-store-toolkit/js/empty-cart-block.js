import { registerBlockType } from '@wordpress/blocks';
import { useBlockProps } from '@wordpress/block-editor';
import { __ } from '@wordpress/i18n';

/**
 * The block's metadata — the single source for its name, its cart area parents, its category
 * and its supports. PHP registers the block from the same file, and the front end bundle
 * reads it too, so none of those values is written down twice.
 */
import metadata from '../block.json';

registerBlockType(metadata.name, {
  apiVersion: metadata.apiVersion,
  category: metadata.category,
  icon: metadata.icon,
  parent: metadata.parent,
  supports: metadata.supports,
  title: __('Empty Cart Button', 'woocommerce-store-toolkit'),
  description: __('Lets customers clear the cart in one click. Place it inside the Cart block.', 'woocommerce-store-toolkit'),
  edit: () => {
    const blockProps = useBlockProps({ className: 'empty-cart-button-block' });

    return <div {...blockProps}>{__('Empty Cart Button', 'woocommerce-store-toolkit')}</div>;
  },
  save: () => {
    // WooCommerce renders the Cart block with React on the front end and maps each saved
    // inner block to its registered component by this data-block-name attribute. Without
    // it the saved markup is rendered verbatim and the button is never hydrated.
    const blockProps = useBlockProps.save({
      className: 'empty-cart-button-block',
      'data-block-name': metadata.name,
    });

    return <div {...blockProps} />;
  },
});
