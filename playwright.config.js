// Browser checks against a running site: SITE_URL (default http://127.0.0.1:8080).
// CI installs WordPress from scratch and serves it; locally, point SITE_URL at any install.
// IGNORE_HTTPS_ERRORS=1 accepts a local site's untrusted certificate (tests/global-setup.js
// reads it from here, so the login honours it too).
const { defineConfig, devices } = require( '@playwright/test' );

module.exports = defineConfig( {
	testDir: 'tests',
	globalSetup: require.resolve( './tests/global-setup.js' ),
	fullyParallel: true,
	retries: process.env.CI ? 1 : 0,
	reporter: process.env.CI ? [ [ 'github' ], [ 'list' ] ] : 'list',
	use: {
		baseURL: process.env.SITE_URL || 'http://127.0.0.1:8080',
		trace: 'off',
		ignoreHTTPSErrors: process.env.IGNORE_HTTPS_ERRORS === '1',
	},
	projects: [
		{ name: 'desktop', use: { ...devices[ 'Desktop Chrome' ] } },
		{ name: 'phone', use: { ...devices[ 'Pixel 7' ] } },
	],
} );
