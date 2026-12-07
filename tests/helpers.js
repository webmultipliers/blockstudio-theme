// Shared by tests/theme.spec.js and tests/demo.spec.js.
const fs = require( 'fs' );
const path = require( 'path' );
const { expect } = require( '@playwright/test' );
const { default: AxeBuilder } = require( '@axe-core/playwright' );

const phpNoise = /(Fatal error|Parse error|Warning|Notice|Deprecated)<\/b>:|There has been a critical error/;

/** URLs tests/fixtures.sh found on this site (posts page, author, attachment). */
function fixtures() {
	const file = path.join( __dirname, 'fixtures.json' );
	if ( ! fs.existsSync( file ) ) {
		throw new Error( 'tests/fixtures.json is missing: run `bash tests/fixtures.sh --path=...` against this site first.' );
	}
	return JSON.parse( fs.readFileSync( file, 'utf8' ) );
}

/** WCAG 2.2 A and AA violations axe finds, as readable lines. */
async function axe( page, exclude = [] ) {
	let builder = new AxeBuilder( { page } ).withTags( [ 'wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa' ] );
	for ( const selector of exclude ) {
		builder = builder.exclude( selector );
	}
	const { violations } = await builder.analyze();
	return violations.map( ( v ) => `${ v.id } (${ v.impact }): ${ v.nodes.map( ( n ) => n.target.join( ' ' ) ).join( ', ' ) }` );
}

/**
 * Visit a URL and check what every page of the theme must have: the status,
 * no PHP noise or script errors, compiled Tailwind, the header and footer
 * parts, no gap between the parts and main, the main landmark, one h1
 * (optionally its text and some body text) and no axe violations.
 */
async function checkPage( page, { path: url, status = 200, h1, text } ) {
	const errors = [];
	page.on( 'pageerror', ( e ) => errors.push( e.message ) );
	page.on( 'console', ( m ) => m.type() === 'error' && ! /404 \(Not Found\)/.test( m.text() ) && errors.push( m.text() ) );

	const response = await page.goto( url, { waitUntil: 'networkidle' } );
	expect( response.status() ).toBe( status );

	const html = await page.content();
	expect( html, 'PHP error in the page' ).not.toMatch( phpNoise );
	expect( html, 'Tailwind was not compiled' ).toContain( 'id="blockstudio-tailwind"' );
	await expect( page.locator( 'header.wp-block-template-part .wp-block-starter-site-header' ) ).toHaveCount( 1 );
	await expect( page.locator( 'footer.wp-block-template-part .wp-block-starter-site-footer' ) ).toHaveCount( 1 );
	await expect( page.locator( 'main#wp--skip-link--target' ) ).toHaveCount( 1 );
	const gaps = await page.locator( '.wp-site-blocks > *' ).evaluateAll( ( parts ) =>
		parts.filter( ( el ) => getComputedStyle( el ).marginBlockStart !== '0px' || getComputedStyle( el ).marginBlockEnd !== '0px' ).map( ( el ) => el.tagName.toLowerCase() )
	);
	expect( gaps, 'gap between template parts' ).toEqual( [] );
	await expect( page.locator( 'h1' ) ).toHaveCount( 1 );
	if ( h1 ) {
		await expect( page.locator( 'h1' ) ).toHaveText( h1 );
	}
	if ( text ) {
		await expect( page.locator( 'main' ) ).toContainText( text );
	}

	expect( await axe( page ) ).toEqual( [] );
	expect( errors ).toEqual( [] );
}

/** Logged in as the admin, with the cookies tests/global-setup.js saved. */
async function logIn( page ) {
	const { statePath } = require( './global-setup' );
	const { cookies } = JSON.parse( require( 'node:fs' ).readFileSync( statePath, 'utf8' ) );
	await page.context().addCookies( cookies );
}

module.exports = { axe, checkPage, fixtures, logIn, phpNoise };
