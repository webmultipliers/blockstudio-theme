// The theme's own checks: they hold on any site built from this theme,
// whatever its pages/ and navigation say, because they visit only WordPress
// URLs and the content tests/fixtures.sh creates. A new project keeps this
// file as it is (adding a line per template it adds) and replaces
// tests/demo.spec.js, which checks the boilerplate's sample pages.
//
// Every template renders cleanly and passes axe (WCAG 2.2 A and AA); comments,
// post states, the colour scheme, the phone menu and the keyboard work. Runs
// at desktop and phone width (playwright.config.js).
const { test, expect } = require( '@playwright/test' );
const { axe, checkPage, fixtures, logIn, menuControl, openMenu, phpNoise, siteHeader } = require( './helpers' );

const site = fixtures();

// How the site uses its palettes (design.json palette.scheme, landed in theme.json).
const SCHEME = require( '../theme.json' ).settings?.custom?.scheme ?? 'light-dark';

// One URL per template, and one per voice of a shared template.
const pages = [
	{ path: '/', template: 'front-page' },
	{ path: '/fixture-page/', template: 'page', h1: 'A plain page' },
	{ path: site.postsPage, template: 'home', h1: site.postsPageTitle || undefined },
	{ path: '/fixture-comments/', template: 'single', h1: 'A post with comments' },
	{ path: '/fixture-protected/', template: 'single: password protected', h1: 'Protected: A protected post' },
	{ path: site.attachment, template: 'attachment', h1: 'Fixture image', text: 'Back to “A post from June 2025”' },
	{ path: '/fixture-landing/', template: 'full-width', h1: 'A landing page in its own words' },
	{ path: '/category/guides/', template: 'term-hierarchical', h1: 'Guides', text: 'Longer pieces that explain' },
	{ path: '/category/guides/setup/', template: 'term-hierarchical: child', h1: 'Setup', text: 'filed under Setup' },
	{ path: '/tag/examples/', template: 'term-flat', h1: 'examples', text: 'Often with' },
	{ path: site.author, template: 'author', h1: 'Ada Writer', text: 'author biography' },
	{ path: '/2025/', template: 'date: year', h1: 'Posts from 2025' },
	{ path: '/2025/06/', template: 'date: month', h1: 'Posts from June 2025' },
	{ path: '/2025/06/15/', template: 'date: day', h1: 'Posts from June 15, 2025' },
	{ path: '/type/aside/', template: 'archive', h1: 'Asides', text: 'A post with comments closed' },
	{ path: '/?s=fixture', template: 'search', h1: /^Results for “fixture”/ },
	{ path: '/?s=zqxj', template: 'search: no results', text: 'Nothing matched “zqxj”' },
	{ path: '/no-such-page/', template: '404', status: 404, h1: 'Page not found', text: 'Try a search' },
];

for ( const entry of pages ) {
	test( `${ entry.template }: ${ entry.path }`, async ( { page } ) => {
		await checkPage( page, entry );
	} );
}

test( 'dark scheme: switch, persist, pass axe', async ( { page, isMobile } ) => {
	// Only a site whose palette has a switch (design.json palette.scheme
	// "light-dark") shows one; its header or footer places the theme toggle.
	test.skip( 'light-dark' !== SCHEME, `The scheme is "${ SCHEME }": no switch.` );
	await page.goto( '/', { waitUntil: 'networkidle' } );
	if ( isMobile ) {
		// The menu's control, not its text: a site may have a page called Menu.
		await openMenu( page );
	}
	const toggle = page.locator( '.starter-theme-toggle:visible' );
	await toggle.getByRole( 'button', { name: 'Dark' } ).click();
	await expect( page.locator( 'html' ) ).toHaveAttribute( 'data-theme', 'dark' );
	await expect( toggle.getByRole( 'button', { name: 'Dark' } ) ).toHaveAttribute( 'aria-pressed', 'true' );

	await page.reload( { waitUntil: 'networkidle' } );
	await expect( page.locator( 'html' ) ).toHaveAttribute( 'data-theme', 'dark' );
	expect( await axe( page ) ).toEqual( [] );
} );

test( 'core full-width blocks meet edge to edge, and core block colours follow the scheme', async ( { page } ) => {
	// A visitor's stored choice of dark, on a site that has a dark palette.
	// A light-only site (design.json palette.scheme "light") has none, and
	// the same assertions then hold for its one palette.
	await page.addInitScript( () => localStorage.setItem( 'starter-scheme', 'dark' ) );
	await page.goto( '/fixture-landing/', { waitUntil: 'networkidle' } );
	if ( 'light' !== SCHEME ) {
		await expect( page.locator( 'html' ) ).toHaveAttribute( 'data-theme', 'dark' );
	}

	const seams = await page.locator( '.alignfull + .alignfull' ).evaluateAll( ( bands ) =>
		bands.filter( ( el ) => Math.round( el.getBoundingClientRect().top - el.previousElementSibling.getBoundingClientRect().bottom ) !== 0 ).map( ( el ) => el.className )
	);
	expect( seams, 'gap between full-width blocks' ).toEqual( [] );
	await expect( page.locator( '.alignfull + .alignfull' ) ).toHaveCount( 2 );

	// Striped rows and the search field kept WordPress's light literals.
	expect( await axe( page ) ).toEqual( [] );
} );

test( 'print: content in the light palette, no navigation or forms', async ( { page } ) => {
	const light = require( '../theme.json' ).settings.color.palette.find( ( c ) => c.slug === 'contrast' ).color;
	// The visitor chose dark: paper still gets the light palette.
	await page.addInitScript( () => localStorage.setItem( 'starter-scheme', 'dark' ) );
	await page.emulateMedia( { media: 'print' } );
	await page.goto( '/fixture-comments/', { waitUntil: 'networkidle' } );

	if ( 'light' !== SCHEME ) {
		await expect( page.locator( 'html' ) ).toHaveAttribute( 'data-theme', 'dark' );
	}
	const ink = await page.evaluate( () => getComputedStyle( document.documentElement ).getPropertyValue( '--wp--preset--color--contrast' ).trim() );
	expect( ink.toLowerCase() ).toBe( light.toLowerCase() );

	await expect( page.locator( 'main h1' ) ).toBeVisible();
	await expect( page.locator( '.wp-block-comment-content' ).first() ).toBeVisible();
	for ( const hidden of [ 'header.wp-block-template-part nav', '.starter-theme-toggle', '.starter-post-nav', '.comment-respond' ] ) {
		await expect( page.locator( hidden ).first(), hidden ).toBeHidden();
	}
} );

test.describe( 'without JavaScript', () => {
	test.use( { javaScriptEnabled: false } );

	test( 'the scheme switch stays hidden', async ( { page } ) => {
		await page.goto( '/' );
		await expect( page.locator( '.starter-theme-toggle' ).first() ).toBeHidden();
	} );
} );

test( 'the posts page marks a sticky post, and archives do not', async ( { page } ) => {
	await page.goto( site.postsPage );
	const pinned = page.locator( '.starter-post-list li' ).filter( { hasText: 'A pinned post' } );
	await expect( pinned.getByText( 'Pinned', { exact: true } ) ).toBeVisible();
	await page.goto( '/category/guides/' );
	await expect( page.getByText( 'Pinned', { exact: true } ) ).toHaveCount( 0 );
} );

// Each kind of archive is its own visit; what differs is the top.
test( 'an author archive introduces the person', async ( { page } ) => {
	await page.goto( site.author );
	const intro = page.locator( '.starter-author-intro' );
	await expect( intro.locator( 'img.avatar' ) ).toHaveCount( 1 );
	await expect( intro ).toContainText( /\d+ posts?/ );
	await expect( intro ).toContainText( 'Writing here since November 2024' );
	await expect( intro.getByRole( 'link', { name: 'example.test' } ) ).toHaveAttribute( 'rel', 'me' );
} );

test( 'a hierarchical term shows the way up and the way down', async ( { page } ) => {
	await page.goto( '/category/guides/' );
	const down = page.getByRole( 'navigation', { name: 'Inside Guides' } );
	await expect( down.getByRole( 'link', { name: 'Setup' } ) ).toHaveAttribute( 'href', /\/category\/guides\/setup\/?$/ );
	await page.goto( '/category/guides/setup/' );
	const up = page.getByRole( 'navigation', { name: 'Parents' } );
	await expect( up.getByRole( 'link', { name: 'Guides' } ) ).toHaveAttribute( 'href', /\/category\/guides\/?$/ );
} );

test( 'a flat term links the terms that appear beside it', async ( { page } ) => {
	await page.goto( '/tag/examples/' );
	const related = page.getByRole( 'navigation', { name: 'Often with' } );
	await expect( related.getByRole( 'link', { name: 'notes' } ) ).toHaveAttribute( 'href', /\/tag\/notes\/?$/ );
	await expect( related.getByRole( 'link', { name: 'examples' } ) ).toHaveCount( 0 );
} );

test( 'a date archive moves through time, skipping empty periods', async ( { page } ) => {
	await page.goto( '/2025/' );
	const months = page.getByRole( 'navigation', { name: 'Months' } );
	await expect( months.getByRole( 'link' ) ).toHaveText( [ 'March 2025', 'June 2025' ] );
	await expect( page.getByRole( 'navigation', { name: 'Other dates' } ).locator( 'a[rel="prev"]' ) ).toHaveText( /2024$/ );

	await page.goto( '/2025/06/' );
	const month = page.getByRole( 'navigation', { name: 'Other dates' } );
	await expect( month.locator( 'a[rel="prev"]' ) ).toHaveText( /March 2025$/ );
	await expect( month.getByRole( 'link', { name: 'All of 2025' } ) ).toHaveAttribute( 'href', /\/2025\/?$/ );

	await page.goto( '/2025/06/15/' );
	const day = page.getByRole( 'navigation', { name: 'Other dates' } );
	await expect( day.locator( 'a[rel="prev"]' ) ).toHaveText( /March 2, 2025$/ );
	await expect( day.getByRole( 'link', { name: 'All of June 2025' } ) ).toHaveAttribute( 'href', /\/2025\/06\/?$/ );
} );

test( 'a post names its author and links to its neighbours', async ( { page } ) => {
	await page.goto( '/fixture-comments/' );
	const meta = page.locator( '.starter-post-meta' );
	await expect( meta.getByRole( 'link', { name: 'Ada Writer' } ) ).toHaveAttribute( 'href', new RegExp( `${ site.author }$` ) );
	const nav = page.getByRole( 'navigation', { name: 'Posts' } );
	await expect( nav.getByRole( 'link' ).first() ).toBeVisible();
} );

test( 'a post with tags lists them under its content, and one without says nothing', async ( { page } ) => {
	await page.goto( '/fixture-dated/' );
	const tags = page.locator( '.starter-post-meta', { hasText: 'Tagged' } );
	await expect( tags.getByRole( 'link', { name: 'examples' } ) ).toHaveAttribute( 'href', /\/tag\/examples\/?$/ );
	await page.goto( '/fixture-comments/' );
	await expect( page.getByText( /^Tagged / ) ).toHaveCount( 0 );
} );

test( 'comments: a threaded reply sits inside its parent, and the form is there', async ( { page } ) => {
	await page.goto( '/fixture-comments/' );
	const comments = page.locator( '.starter-comments' );
	await expect( comments ).toContainText( 'A first comment, from someone without an account.' );
	const reply = comments.locator( '.wp-block-comment-template li ol li' );
	await expect( reply ).toContainText( 'A reply, so threaded comments show their indent.' );
	await expect( reply.locator( '.wp-block-avatar img' ) ).toHaveCount( 1 );
	await expect( page.getByRole( 'textbox', { name: /Comment/ } ) ).toBeVisible();
} );

test( 'comments closed: no form, nothing broken', async ( { page } ) => {
	await page.goto( '/fixture-closed/' );
	await expect( page.locator( 'main' ) ).toContainText( 'Nobody can comment here.' );
	await expect( page.locator( '#commentform' ) ).toHaveCount( 0 );
} );

test( 'a protected post asks for its password, then shows the post', async ( { page } ) => {
	await page.goto( '/fixture-protected/' );
	await expect( page.locator( 'main' ) ).not.toContainText( 'Only readers with the password' );
	await expect( page.locator( '#commentform' ) ).toHaveCount( 0 );
	await page.getByLabel( 'Password' ).fill( 'fixture' );
	await page.getByRole( 'button', { name: /Enter|Submit/ } ).click();
	await expect( page.locator( 'main' ) ).toContainText( 'Only readers with the password see this sentence.' );
	expect( await axe( page ) ).toEqual( [] );
} );

test( 'the stylebook shows tokens and core blocks to an editor', async ( { page } ) => {
	await logIn( page );
	const response = await page.goto( '/stylebook/', { waitUntil: 'networkidle' } );
	expect( response.status() ).toBe( 200 );
	expect( await page.content(), 'PHP error in the page' ).not.toMatch( phpNoise );
	await expect( page.locator( 'h1' ) ).toContainText( 'Stylebook' ); // "Private: Stylebook"
	await expect( page.locator( '.starter-stylebook' ) ).toContainText( 'Passes' );
	for ( const block of [ 'quote', 'pullquote', 'table', 'code', 'buttons', 'details', 'columns', 'search' ] ) {
		await expect( page.locator( `.starter-stylebook-core .wp-block-${ block }` ).first() ).toBeVisible();
	}
	expect( await axe( page, [ '#wpadminbar' ] ) ).toEqual( [] );
} );

// The header, whatever block a site wrote for it (tests/helpers.js has the
// contract). A header that cannot meet it adapts these tests in the site's
// own spec, with a comment saying what changed and why; none is skipped
// silently.
test.describe( 'the header', () => {
	test( 'is the banner, and names its navigation', async ( { page } ) => {
		await page.goto( '/', { waitUntil: 'networkidle' } );
		await expect( page.getByRole( 'banner' ) ).toHaveCount( 1 );
		const navs = siteHeader( page ).locator( 'nav' );
		expect( await navs.count(), 'the header has a <nav>' ).toBeGreaterThan( 0 );
		const unnamed = await navs.evaluateAll( ( all ) => all.filter( ( nav ) => ! nav.getAttribute( 'aria-label' ) && ! nav.getAttribute( 'aria-labelledby' ) ).length );
		expect( unnamed, 'a <nav> in the header without a name' ).toBe( 0 );
	} );

	test( 'a folded menu opens, shows its links, and Escape closes it', async ( { page } ) => {
		await page.goto( '/', { waitUntil: 'networkidle' } );
		const control = menuControl( page );
		const link = siteHeader( page ).locator( 'nav a:visible' ).first();
		if ( ! ( await control.count() ) ) {
			// Nothing folds at this width: the links are simply there.
			await expect( link ).toBeVisible();
			return;
		}
		await control.click();
		await expect( link ).toBeVisible();
		await page.keyboard.press( 'Escape' );
		await expect( siteHeader( page ).locator( 'details[open], button[aria-expanded="true"]' ) ).toHaveCount( 0 );
		await expect( control ).toBeFocused();
	} );

	test( 'the main action is on screen without opening the menu', async ( { page } ) => {
		await page.goto( '/', { waitUntil: 'networkidle' } );
		const actions = siteHeader( page ).locator( '[data-header-action]' );
		test.skip( ! ( await actions.count() ), 'This site puts no action in its header.' );
		await expect( siteHeader( page ).locator( '[data-header-action]:visible' ) ).toHaveCount( 1 );
		const tag = await siteHeader( page ).locator( '[data-header-action]:visible' ).evaluate( ( el ) => el.tagName );
		expect( [ 'A', 'BUTTON' ], 'the action is a link or a button' ).toContain( tag );
	} );

	test.describe( 'without JavaScript', () => {
		test.use( { javaScriptEnabled: false } );

		test( 'the links can still be reached', async ( { page } ) => {
			await page.goto( '/' );
			const folded = siteHeader( page ).locator( 'details > summary:visible' ).first();
			if ( await folded.count() ) {
				await folded.click();
			}
			// A button with aria-expanded needs JavaScript; a header that folds
			// its menu behind one must show the links some other way without it.
			await expect( siteHeader( page ).locator( 'nav a:visible' ).first() ).toBeVisible();
		} );
	} );
} );

// Axe cannot see keyboard behaviour; these can. Reduced motion, so focus
// scrolls into view at once instead of animating (global-styles.css).
test.describe( 'keyboard', () => {
	test.use( { reducedMotion: 'reduce' } );

	test( 'the first Tab reaches the skip link, which moves focus to the content', async ( { page } ) => {
		await page.goto( site.postsPage, { waitUntil: 'networkidle' } );
		await page.keyboard.press( 'Tab' );
		const skip = page.locator( '.skip-link' );
		await expect( skip ).toBeFocused();
		await expect( skip ).toBeVisible();
		await page.keyboard.press( 'Enter' );
		await expect( page ).toHaveURL( /#wp--skip-link--target$/ );
		await page.keyboard.press( 'Tab' );
		const inMain = await page.evaluate( () => !! document.activeElement?.closest( 'main' ) );
		expect( inMain, 'the Tab after the skip link should land inside main' ).toBe( true );
	} );

	test( 'every focused control shows a focus ring, and none is covered', async ( { page } ) => {
		await page.goto( site.postsPage, { waitUntil: 'networkidle' } );
		const seen = [];
		for ( let i = 0; i < 25; i++ ) {
			await page.keyboard.press( 'Tab' );
			const state = await page.evaluate( () => {
				const el = document.activeElement;
				if ( ! el || el === document.body ) {
					return null;
				}
				const style = getComputedStyle( el );
				const box = el.getBoundingClientRect();
				const x = Math.min( Math.max( box.left + box.width / 2, 0 ), innerWidth - 1 );
				const y = Math.min( Math.max( box.top + box.height / 2, 0 ), innerHeight - 1 );
				const top = document.elementFromPoint( x, y );
				return {
					name: `${ el.tagName.toLowerCase() } ${ ( el.textContent || el.getAttribute( 'aria-label' ) || '' ).trim().slice( 0, 30 ) }`,
					ring: ( style.outlineStyle !== 'none' && parseFloat( style.outlineWidth ) > 0 ) || style.boxShadow !== 'none',
					// WCAG 2.4.11: the focused control is not hidden behind something else.
					covered: !! top && top !== el && ! el.contains( top ) && ! top.contains( el ),
				};
			} );
			if ( ! state ) {
				break;
			}
			seen.push( state );
		}
		expect( seen.length ).toBeGreaterThan( 3 );
		expect( seen.filter( ( s ) => ! s.ring ).map( ( s ) => s.name ), 'focused without a visible ring' ).toEqual( [] );
		expect( seen.filter( ( s ) => s.covered ).map( ( s ) => s.name ), 'focused but covered' ).toEqual( [] );
	} );
} );
