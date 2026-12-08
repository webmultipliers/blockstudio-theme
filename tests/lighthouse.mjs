/**
 * Lighthouse budget: the theme's weight and speed, held to tests/lighthouse-budget.json.
 *
 *     SITE_URL=http://127.0.0.1:8080 node tests/lighthouse.mjs
 *
 * Mobile emulation (Lighthouse's default: a mid-range phone on slow 4G),
 * each page run several times and the median kept, because one run on a
 * shared CI machine is noisy. Two kinds of limit:
 *
 * - Bytes and requests: exact, the same on every machine. These are the
 *   budget that catches a heavy font, a stray library or an unoptimised
 *   image; keep them tight.
 * - Scores and timings: Lighthouse's own simulation of a slow phone, so
 *   they move a little between runs. The minimums leave room for that and
 *   no more.
 *
 * Uses Playwright's Chromium, so nothing else needs installing. Prints a
 * table, writes the full reports to test-results/lighthouse/, and exits 1
 * on any page over budget. Never raise a limit to get green: find what grew.
 */

import { mkdir, readFile, writeFile } from 'node:fs/promises';
import { chromium } from '@playwright/test';
import * as chromeLauncher from 'chrome-launcher';
import lighthouse from 'lighthouse';

const base = ( process.env.SITE_URL || 'http://127.0.0.1:8080' ).replace( /\/$/, '' );
const budget = JSON.parse( await readFile( new URL( './lighthouse-budget.json', import.meta.url ) ) );
let fixtures = {};
try {
	fixtures = JSON.parse( await readFile( new URL( './fixtures.json', import.meta.url ) ) );
} catch {
	// No fixtures: the pages that need them are skipped below.
}

const pages = budget.pages
	.map( ( path ) => path.replace( /\{(\w+)\}/g, ( _, key ) => fixtures[ key ] ?? '' ) )
	.filter( ( path ) => path.startsWith( '/' ) );

const median = ( values ) => {
	const sorted = [ ...values ].sort( ( a, b ) => a - b );
	return sorted[ Math.floor( sorted.length / 2 ) ];
};

/** Bytes and request count per resource type, from the resource-summary audit. */
const resources = ( lhr ) => {
	const out = {};
	for ( const row of lhr.audits[ 'resource-summary' ].details.items ) {
		out[ row.resourceType ] = { bytes: row.transferSize, requests: row.requestCount };
	}
	return out;
};

const chrome = await chromeLauncher.launch( {
	// CHROME_PATH overrides, for a machine whose Chromium is not Playwright's own.
	chromePath: process.env.CHROME_PATH || chromium.executablePath(),
	// IGNORE_HTTPS_ERRORS=1 accepts a local site's untrusted certificate, as
	// it does for the browser checks.
	chromeFlags: [
		'--headless=new',
		'--no-sandbox',
		'--disable-dev-shm-usage',
		...( process.env.IGNORE_HTTPS_ERRORS ? [ '--ignore-certificate-errors' ] : [] ),
	],
} );

const failures = [];
const skipped = [];
const rows = [];
await mkdir( 'test-results/lighthouse', { recursive: true } );

try {
	for ( const path of pages ) {
		const runs = [];
		for ( let i = 0; i < budget.runs; i++ ) {
			const result = await lighthouse( base + path, {
				port: chrome.port,
				output: 'html',
				logLevel: 'error',
				onlyCategories: Object.keys( budget.scores ),
			} );
			runs.push( result );
			// A page the site does not have (a 404, or no fixtures loaded) has
			// nothing to measure: say so and move on, rather than read audits
			// Lighthouse never ran.
			if ( result.lhr.runtimeError ) {
				break;
			}
		}

		const error = runs[ 0 ].lhr.runtimeError;
		if ( error ) {
			skipped.push( `${ path }: ${ error.code } (${ error.message })` );
			continue;
		}

		// The median run by performance score stands for the page: its scores
		// and its resources (bytes and requests are the same in every run).
		// Timings below are the median of each metric across all runs, so one
		// slow paint in an otherwise median run does not decide them.
		const scoreOf = ( r ) => r.lhr.categories.performance?.score ?? 0;
		const mid = median( runs.map( scoreOf ) );
		const chosen = runs.find( ( r ) => scoreOf( r ) === mid );
		const { lhr } = chosen;
		const name = path.replace( /\W+/g, '-' ).replace( /^-|-$/g, '' ) || 'home';
		await writeFile( `test-results/lighthouse/${ name }.html`, chosen.report );

		const fail = ( what ) => failures.push( `${ path }: ${ what }` );
		const row = { page: path };

		for ( const [ category, min ] of Object.entries( budget.scores ) ) {
			const score = Math.round( ( lhr.categories[ category ]?.score ?? 0 ) * 100 );
			row[ category ] = score;
			if ( score < min ) {
				fail( `${ category } ${ score } < ${ min }` );
			}
		}

		for ( const [ audit, max ] of Object.entries( budget.metrics ) ) {
			const values = runs.map( ( r ) => r.lhr.audits[ audit ]?.numericValue ).filter( ( v ) => typeof v === 'number' );
			if ( ! values.length ) {
				fail( `${ audit } was not measured (see the report)` );
				continue;
			}
			const value = median( values );
			row[ audit ] = audit === 'cumulative-layout-shift' ? value.toFixed( 3 ) : Math.round( value );
			if ( value > max ) {
				fail( `${ audit } ${ row[ audit ] } > ${ max }` );
			}
		}

		const summary = resources( lhr );
		for ( const [ type, limit ] of Object.entries( budget.resources ) ) {
			const used = summary[ type ] ?? { bytes: 0, requests: 0 };
			row[ `${ type } KB` ] = Math.round( used.bytes / 1024 );
			if ( limit.kb !== undefined && used.bytes > limit.kb * 1024 ) {
				fail( `${ type } ${ Math.round( used.bytes / 1024 ) } KB > ${ limit.kb } KB` );
			}
			if ( limit.requests !== undefined && used.requests > limit.requests ) {
				fail( `${ type } ${ used.requests } requests > ${ limit.requests }` );
			}
		}

		rows.push( row );
	}
} finally {
	await chrome.kill();
}

console.table( rows );

if ( skipped.length ) {
	console.warn( `\nNot measured, because the site has no such page (run tests/fixtures.sh for the fixture pages):\n- ${ skipped.join( '\n- ' ) }` );
}
if ( ! rows.length ) {
	console.error( '\nNo page was measured. Check SITE_URL.' );
	process.exit( 1 );
}

if ( failures.length ) {
	console.error( `\nOver budget (tests/lighthouse-budget.json):\n- ${ failures.join( '\n- ' ) }` );
	console.error( 'Reports: test-results/lighthouse/' );
	process.exit( 1 );
}

console.log( `\n${ rows.length } pages within budget.` );
