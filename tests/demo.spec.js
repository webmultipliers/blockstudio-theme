// The boilerplate's sample content: the pages in pages/ and the links in
// inc/nav.php. A new project replaces this file along with those pages,
// keeping the shape (one checkPage() per page it ships, plus a test for any
// behaviour its content depends on). tests/theme.spec.js stays as it is.
const { test, expect } = require( '@playwright/test' );
const { axe, checkPage, logIn } = require( './helpers' );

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

	test( 'an FAQ answer opens', async ( { page } ) => {
		await page.goto( '/' );
		const faq = page.locator( '.starter-faq details' ).first();
		await faq.locator( 'summary' ).click();
		await expect( faq ).toHaveAttribute( 'open', '' );

	} );

	test( 'a link to a question opens it on a fresh load', async ( { page } ) => {
		await linkedQuestionOpens( page );
	} );
} );

test( 'a link to a question opens it, with JavaScript', async ( { page } ) => {
	await linkedQuestionOpens( page );
} );

// A question that is not the first, loaded fresh from another page, so
// nothing has opened it by hand first. Browsers open a closed <details> only
// when the fragment points inside its hidden content (the FAQ block's
// docblock), so this fails if the id moves back onto <details>.
async function linkedQuestionOpens( page ) {
	await page.goto( '/about/' );
	await page.goto( '/#can-editors-change-pages' );
	const answer = page.locator( '#can-editors-change-pages' );
	await expect( answer.locator( 'xpath=ancestor::details[1]' ) ).toHaveAttribute( 'open', '' );
	await expect( answer ).toBeInViewport();
	await expect( answer.locator( 'xpath=preceding-sibling::summary' ) ).toBeInViewport();
}

test( 'printed, every FAQ answer shows, open or not', async ( { page } ) => {
	await page.emulateMedia( { media: 'print' } );
	await page.goto( '/' );
	const closed = page.locator( '.starter-faq details:not([open])' ).first();
	await expect( closed.locator( ':scope > :not(summary)' ).first() ).toBeVisible();
} );

test( 'the drawn art stands in for images and follows the palette', async ( { page } ) => {
	// One drawing, no second version for dark: its colours are tokens.
	const fill = () => page.locator( '[data-art="files"] .fill-primary' ).first().evaluate( ( el ) => getComputedStyle( el ).fill );
	await page.goto( '/' );
	await expect( page.locator( '[data-art]:visible' ) ).toHaveCount( 2 );
	const light = await fill();
	await page.evaluate( () => localStorage.setItem( 'starter-scheme', 'dark' ) );
	await page.reload();
	expect( await fill() ).not.toBe( light );
} );

test( 'a whole card is its link', async ( { page } ) => {
	await page.goto( '/', { waitUntil: 'networkidle' } );
	const card = page.locator( '.starter-cards li' ).first();
	await card.scrollIntoViewIfNeeded();
	const box = await card.boundingBox();
	// Halfway down the left edge: a corner point falls outside a large radius
	// (the round shape is 28px), where nothing is clickable.
	await page.mouse.click( box.x + 8, box.y + box.height / 2 );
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

// The boilerplate's own stylebook page previews every layout of its header,
// footer, hero and section, in this site's tokens.
test( 'the stylebook previews every layout of the boilerplate\'s blocks', async ( { page } ) => {
	await logIn( page );
	await page.goto( '/stylebook/', { waitUntil: 'networkidle' } );
	const layouts = page.locator( '.starter-stylebook-layouts' );
	for ( const layout of [ 'bar', 'centred', 'minimal' ] ) {
		await expect( layouts.locator( `.starter-header[data-layout="${ layout }"]` ) ).toBeVisible();
	}
	// A header action is on screen at every width, once (the centred preview has one).
	await expect( layouts.locator( '.starter-header[data-layout="centred"] [data-header-action]:visible' ) ).toHaveCount( 1 );
	for ( const layout of [ 'compact', 'columns', 'statement' ] ) {
		await expect( layouts.locator( `.starter-footer[data-layout="${ layout }"]` ) ).toBeVisible();
	}
	for ( const layout of [ 'stack', 'split', 'cover', 'statement' ] ) {
		await expect( page.locator( `.starter-hero[data-layout="${ layout }"]` ) ).toBeVisible();
	}
	for ( const block of [ 'steps', 'media', 'quote', 'gallery', 'placeholder' ] ) {
		await expect( page.locator( `.starter-${ block }` ).first() ).toBeVisible();
	}
	await expect( page.locator( '.starter-section[data-layout="split"]' ).first() ).toBeVisible();
	expect( await axe( page, [ '#wpadminbar' ] ) ).toEqual( [] );
} );
