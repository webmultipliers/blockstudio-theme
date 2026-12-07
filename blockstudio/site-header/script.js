// The menu is a <details> disclosure, so it opens and closes without this
// script. This adds the one thing a disclosure cannot do by itself: Escape
// closes the open menu and puts focus back on its button.
import { store, getElement } from '@wordpress/interactivity';

store( 'starter/site-header', {
	actions: {
		closeOnEscape( event ) {
			const { ref } = getElement();

			if ( event.key !== 'Escape' || ! ref.open ) {
				return;
			}

			ref.open = false;
			ref.querySelector( 'summary' )?.focus();
		},
	},
} );
