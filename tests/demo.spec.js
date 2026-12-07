// The boilerplate's sample content: the pages in pages/ and the links in
// inc/nav.php. A new project replaces this file along with those pages,
// keeping the shape (one checkPage() per page it ships, plus a test for any
// behaviour its content depends on). tests/theme.spec.js stays as it is.
const { test, expect } = require( '@playwright/test' );
const { checkPage } = require( './helpers' );

const pages = [
	{ path: '/', name: 'home (front page)' },
	{ path: '/about/', name: 'about (Markdown source)', h1: 'About' },
	{ path: '/blog/', name: 'blog (posts page)', h1: 'Blog' },
];

for ( const entry of pages ) {
	test( `${ entry.name }: ${ entry.path }`, async ( { page } ) => {
		await checkPage( page, entry );
	} );
}

test.describe( 'without JavaScript', () => {
	test.use( { javaScriptEnabled: false } );

	test( 'an FAQ answer opens, and a linked question opens itself', async ( { page } ) => {
		await page.goto( '/' );
		const faq = page.locator( '.starter-faq details' ).first();
		await faq.locator( 'summary' ).click();
		await expect( faq ).toHaveAttribute( 'open', '' );

		await page.goto( '/#do-i-need-a-build-step' );
		await expect( page.locator( '#do-i-need-a-build-step' ) ).toHaveAttribute( 'open', '' );
	} );
} );

test( 'printed, every FAQ answer shows, open or not', async ( { page } ) => {
	await page.emulateMedia( { media: 'print' } );
	await page.goto( '/' );
	const closed = page.locator( '.starter-faq details:not([open])' ).first();
	await expect( closed.locator( ':scope > :not(summary)' ).first() ).toBeVisible();
} );

test( 'a whole card is its link', async ( { page } ) => {
	await page.goto( '/', { waitUntil: 'networkidle' } );
	const card = page.locator( '.starter-cards li' ).first();
	await card.scrollIntoViewIfNeeded();
	const box = await card.boundingBox();
	await page.mouse.click( box.x + 8, box.y + box.height - 8 );
	await expect( page ).toHaveURL( /\/about\/$/ );
} );

test( 'the navigation links the sample pages', async ( { page, isMobile } ) => {
	await page.goto( '/' );
	if ( isMobile ) {
		await page.locator( 'details.starter-menu > summary' ).click();
	}
	const nav = page.locator( 'header' );
	await expect( nav.getByRole( 'link', { name: 'About' } ).locator( 'visible=true' ).first() ).toBeVisible();
	await expect( nav.getByRole( 'link', { name: 'Blog' } ).locator( 'visible=true' ).first() ).toBeVisible();
} );
