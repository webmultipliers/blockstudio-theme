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
const { axe, checkPage, fixtures, logIn, phpNoise } = require( './helpers' );

const site = fixtures();

// One URL per template, and one per voice of a shared template.
const pages = [
	{ path: '/', template: 'front-page' },
	{ path: '/fixture-page/', template: 'page', h1: 'A plain page' },
	{ path: site.postsPage, template: 'home', h1: site.postsPageTitle || undefined },
	{ path: '/fixture-comments/', template: 'single', h1: 'A post with comments' },
	{ path: '/fixture-protected/', template: 'single: password protected', h1: 'Protected: A protected post' },
	{ path: site.attachment, template: 'attachment', h1: 'Fixture image', text: 'Back to “A post from June 2025”' },
	{ path: '/fixture-landing/', template: 'full-width', h1: 'A landing page in its own words' },
	{ path: '/category/guides/', template: 'archive: category', h1: 'Guides', text: 'Longer pieces that explain' },
	{ path: '/tag/examples/', template: 'archive: tag', h1: 'examples' },
	{ path: site.author, template: 'archive: author', h1: 'Ada Writer', text: 'author biography' },
	{ path: '/2025/06/', template: 'archive: month', h1: 'Posts from June 2025' },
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
	await page.goto( '/', { waitUntil: 'networkidle' } );
	if ( isMobile ) {
		// The menu's summary, not its text: a site may have a page called Menu.
		await page.locator( 'details.starter-menu > summary' ).click();
	}
	const toggle = page.locator( '.starter-theme-toggle:visible' );
	await toggle.getByRole( 'button', { name: 'Dark' } ).click();
	await expect( page.locator( 'html' ) ).toHaveAttribute( 'data-theme', 'dark' );
	await expect( toggle.getByRole( 'button', { name: 'Dark' } ) ).toHaveAttribute( 'aria-pressed', 'true' );

	await page.reload( { waitUntil: 'networkidle' } );
	await expect( page.locator( 'html' ) ).toHaveAttribute( 'data-theme', 'dark' );
	expect( await axe( page ) ).toEqual( [] );
} );

test( 'print: content in the light palette, no navigation or forms', async ( { page } ) => {
	const light = require( '../theme.json' ).settings.color.palette.find( ( c ) => c.slug === 'contrast' ).color;
	// The visitor chose dark: paper still gets the light palette.
	await page.addInitScript( () => localStorage.setItem( 'starter-scheme', 'dark' ) );
	await page.emulateMedia( { media: 'print' } );
	await page.goto( '/fixture-comments/', { waitUntil: 'networkidle' } );

	await expect( page.locator( 'html' ) ).toHaveAttribute( 'data-theme', 'dark' );
	const ink = await page.evaluate( () => getComputedStyle( document.documentElement ).getPropertyValue( '--wp--preset--color--contrast' ).trim() );
	expect( ink.toLowerCase() ).toBe( light.toLowerCase() );

	await expect( page.locator( 'main h1' ) ).toBeVisible();
	await expect( page.locator( '.wp-block-comment-content' ).first() ).toBeVisible();
	for ( const hidden of [ '.starter-header nav', '.starter-theme-toggle', '.starter-post-nav', '.comment-respond' ] ) {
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

test( 'phone menu opens, and Escape closes it', async ( { page, isMobile } ) => {
	test.skip( ! isMobile, 'The menu folds only below the lg breakpoint.' );
	await page.goto( '/', { waitUntil: 'networkidle' } );
	const menu = page.locator( 'details.starter-menu' );
	await menu.locator( 'summary' ).click();
	await expect( menu ).toHaveAttribute( 'open', '' );
	await expect( menu.locator( 'a, button' ).first() ).toBeVisible();
	await page.keyboard.press( 'Escape' );
	await expect( menu ).not.toHaveAttribute( 'open', '' );
	await expect( menu.locator( 'summary' ) ).toBeFocused();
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
