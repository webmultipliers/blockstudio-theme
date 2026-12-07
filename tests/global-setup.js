// Logs in once before the browser checks and keeps the cookies for logIn().
//
// Logging in from each test raced: two projects (desktop and phone) logging
// the same user in at the same moment both rewrite that user's session
// tokens, and on a slow or SQLite site one write can drop the other's
// token, so that test is quietly logged out. One login, shared, can't race.
const fs = require( 'node:fs' );
const os = require( 'node:os' );
const path = require( 'node:path' );
const { chromium } = require( '@playwright/test' );

const statePath = path.join( os.tmpdir(), 'starter-playwright-admin.json' );

module.exports = async ( config ) => {
	const { baseURL, ignoreHTTPSErrors } = config.projects[ 0 ].use;
	const browser = await chromium.launch();
	const page = await browser.newPage( { baseURL, ignoreHTTPSErrors } );
	await page.goto( '/wp-login.php' );
	await page.fill( '#user_login', process.env.WP_USER || 'admin' );
	await page.fill( '#user_pass', process.env.WP_PASS || 'admin' );
	await page.click( '#wp-submit' );
	await page.waitForURL( /wp-admin/ );
	fs.writeFileSync( statePath, JSON.stringify( await page.context().storageState() ) );
	await browser.close();
};

module.exports.statePath = statePath;
