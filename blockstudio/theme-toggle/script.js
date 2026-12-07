// Every switch on the page shares this store, so choosing in the mobile menu
// updates the one in the header too. The head script in inc/color-scheme.php
// has already applied the saved choice before first paint; this keeps the
// switch, <html data-theme> and localStorage in step afterwards.
import { store, getContext } from '@wordpress/interactivity';

const root = document.documentElement;
const media = window.matchMedia( '(prefers-color-scheme: dark)' );

const apply = ( pref ) => {
	const dark = pref === 'dark' || ( pref === 'system' && media.matches );
	root.setAttribute( 'data-theme-pref', pref );
	root.setAttribute( 'data-theme', dark ? 'dark' : 'light' );
};

const { state } = store( 'starter/theme-toggle', {
	state: {
		pref: 'system',
		ready: false,
		// state.key (the localStorage key) comes only from the server,
		// Starter\Color_Scheme\STORAGE_KEY in index.php, so the head script
		// and this store can never disagree.
		get isChosen() {
			return state.pref === getContext().value;
		},
	},
	actions: {
		choose() {
			state.pref = getContext().value;
			try {
				if ( state.pref === 'system' ) {
					window.localStorage.removeItem( state.key );
				} else {
					window.localStorage.setItem( state.key, state.pref );
				}
			} catch ( e ) {}
			apply( state.pref );
		},
	},
	callbacks: {
		init() {
			state.pref = root.getAttribute( 'data-theme-pref' ) || 'system';
			state.ready = true;

			// Follow the operating system while the choice is System.
			const follow = () => {
				if ( state.pref === 'system' ) {
					apply( 'system' );
				}
			};
			media.addEventListener( 'change', follow );

			return () => media.removeEventListener( 'change', follow );
		},
	},
} );
