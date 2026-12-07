// Every template renders cleanly, passes axe (WCAG 2.2 A and AA), and the
// interactive parts work. Runs at desktop and phone width (playwright.config.js).
const { test, expect } = require( '@playwright/test' );
const { default: AxeBuilder } = require( '@axe-core/playwright' );

// One URL per template, and one per voice of a shared template. A new
// template gets a line here. tests/fixtures.sh creates the content.
const pages = [
	{ path: '/', template: 'front-page' },
	{ path: '/about/', template: 'page (Markdown source)' },
	{ path: '/blog/', template: 'home', h1: 'Blog' },
	{ path: '/hello-world/', template: 'single' },
	{ path: '/category/guides/', template: 'archive: category', h1: 'Guides', text: 'Longer pieces that explain' },
	{ path: '/tag/examples/', template: 'archive: tag', h1: 'examples' },
	{ path: '/author/admin/', template: 'archive: author', h1: 'Ada Writer', text: 'author biography' },
	{ path: '/2025/06/', template: 'archive: month', h1: 'Posts from June 2025' },
	{ path: '/?s=hello', template: 'search', h1: 'Results for “hello”' },
	{ path: '/?s=zqxj', template: 'search: no results', text: 'Nothing matched “zqxj”' },
	{ path: '/no-such-page/', template: '404', status: 404, text: 'Try a search' },
];

const phpNoise = /(Fatal error|Parse error|Warning|Notice|Deprecated)<\/b>:|There has been a critical error/;

async function axe( page ) {
	const { violations } = await new AxeBuilder( { page } ).withTags( [ 'wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa' ] ).analyze();
	return violations.map( ( v ) => `${ v.id } (${ v.impact }): ${ v.nodes.map( ( n ) => n.target.join( ' ' ) ).join( ', ' ) }` );
}

for ( const { path, template, status = 200, h1, text } of pages ) {
	test( `${ template }: ${ path }`, async ( { page } ) => {
		const errors = [];
		page.on( 'pageerror', ( e ) => errors.push( e.message ) );
		page.on( 'console', ( m ) => m.type() === 'error' && ! /404 \(Not Found\)/.test( m.text() ) && errors.push( m.text() ) );

		const response = await page.goto( path, { waitUntil: 'networkidle' } );
		expect( response.status() ).toBe( status );

		const html = await page.content();
		expect( html, 'PHP error in the page' ).not.toMatch( phpNoise );
		expect( html, 'Tailwind was not compiled' ).toContain( 'id="blockstudio-tailwind"' );
		await expect( page.locator( 'header.wp-block-template-part .wp-block-starter-site-header' ) ).toHaveCount( 1 );
		await expect( page.locator( 'footer.wp-block-template-part .wp-block-starter-site-footer' ) ).toHaveCount( 1 );
		await expect( page.locator( 'main#wp--skip-link--target' ) ).toHaveCount( 1 );
		await expect( page.locator( 'h1' ) ).toHaveCount( 1 );
		if ( h1 ) {
			await expect( page.locator( 'h1' ) ).toHaveText( h1 );
		}
		if ( text ) {
			await expect( page.locator( 'main' ) ).toContainText( text );
		}

		expect( await axe( page ) ).toEqual( [] );
		expect( errors ).toEqual( [] );
	} );
}

test( 'dark scheme: switch, persist, pass axe', async ( { page, isMobile } ) => {
	await page.goto( '/', { waitUntil: 'networkidle' } );
	if ( isMobile ) {
		await page.getByText( 'Menu', { exact: true } ).click();
	}
	const toggle = page.locator( '.starter-theme-toggle:visible' );
	await toggle.getByRole( 'button', { name: 'Dark' } ).click();
	await expect( page.locator( 'html' ) ).toHaveAttribute( 'data-theme', 'dark' );
	await expect( toggle.getByRole( 'button', { name: 'Dark' } ) ).toHaveAttribute( 'aria-pressed', 'true' );

	await page.reload( { waitUntil: 'networkidle' } );
	await expect( page.locator( 'html' ) ).toHaveAttribute( 'data-theme', 'dark' );
	expect( await axe( page ) ).toEqual( [] );
} );

test.describe( 'without JavaScript', () => {
	test.use( { javaScriptEnabled: false } );

	test( 'the scheme switch stays hidden', async ( { page } ) => {
		await page.goto( '/' );
		await expect( page.locator( '.starter-theme-toggle' ).first() ).toBeHidden();
	} );

	test( 'an FAQ answer opens, and a linked question opens itself', async ( { page } ) => {
		await page.goto( '/' );
		const faq = page.locator( '.starter-faq details' ).first();
		await faq.locator( 'summary' ).click();
		await expect( faq ).toHaveAttribute( 'open', '' );

		await page.goto( '/#do-i-need-a-build-step' );
		await expect( page.locator( '#do-i-need-a-build-step' ) ).toHaveAttribute( 'open', '' );
	} );
} );

test( 'the blog marks a sticky post, and only there', async ( { page } ) => {
	await page.goto( '/blog/' );
	const pinned = page.locator( '.starter-post-list li' ).filter( { hasText: 'A pinned post' } );
	await expect( pinned.getByText( 'Pinned', { exact: true } ) ).toBeVisible();
	await page.goto( '/category/guides/' );
	await expect( page.getByText( 'Pinned', { exact: true } ) ).toHaveCount( 0 );
} );

test( 'a post names its author and links to its neighbours', async ( { page } ) => {
	await page.goto( '/hello-world/' );
	const meta = page.locator( '.starter-post-meta' );
	await expect( meta.getByRole( 'link', { name: 'Ada Writer' } ) ).toHaveAttribute( 'href', /\/author\/admin\/$/ );
	const nav = page.getByRole( 'navigation', { name: 'Posts' } );
	await expect( page.locator( '.starter-comments' ) ).toContainText( 'A WordPress Commenter' );
	await expect( nav.getByRole( 'link' ).first() ).toBeVisible();
} );

test( 'a whole card is its link', async ( { page } ) => {
	await page.goto( '/', { waitUntil: 'networkidle' } );
	const card = page.locator( '.starter-cards li' ).first();
	await card.scrollIntoViewIfNeeded();
	const box = await card.boundingBox();
	await page.mouse.click( box.x + 8, box.y + box.height - 8 );
	await expect( page ).toHaveURL( /\/about\/$/ );
} );

test( 'phone menu opens, and Escape closes it', async ( { page, isMobile } ) => {
	test.skip( ! isMobile, 'The menu folds only below the lg breakpoint.' );
	await page.goto( '/', { waitUntil: 'networkidle' } );
	const menu = page.locator( 'details.starter-menu' );
	await page.getByText( 'Menu', { exact: true } ).click();
	await expect( menu ).toHaveAttribute( 'open', '' );
	await expect( menu.getByRole( 'link', { name: 'About' } ) ).toBeVisible();
	await page.keyboard.press( 'Escape' );
	await expect( menu ).not.toHaveAttribute( 'open', '' );
	await expect( menu.locator( 'summary' ) ).toBeFocused();
} );
