#!/usr/bin/env node
/**
 * The studio's eyes: `npm run studio -- <command> <studio folder>`.
 *
 *     npm run studio -- refs DIR     screenshot each reference in DIR/refs.json and hand the pictures to the designers
 *     npm run studio -- render DIR   render and measure every candidate, make the contact sheet and the critic's pairs
 *
 * DIR is the folder `composer design -- --roll` printed. It is outside the
 * theme on purpose (see scripts/design.php).
 *
 * `refs` never fails a run: a page that does not load is marked, and the
 * record says how many did. Designers are handed pictures, not notes, and
 * each a different two: when every designer saw the same references, every
 * designer drew the picture one of them showed. The critic is handed all
 * of them, so it can cut a design that follows one too closely.
 *
 * `render` draws each candidate's `thumb.html` (and `thumb-dark.html`) with
 * the two device profiles the browser tests use (playwright.config.js) and
 * measures what a machine measures better than an eye: contrast (axe),
 * sideways scroll on the phone, and the element marked `data-action` inside
 * the phone's first screen. A candidate that fails is not shown to the
 * critic. One whose fonts did not load is `unmeasured`, not passed: the
 * numbers would be those of a fallback font. Run it again after the critic
 * has written `critic/verdict.json` to put the verdicts on the sheet.
 */
import fs from 'node:fs';
import path from 'node:path';
import { createRequire } from 'node:module';
import { pathToFileURL } from 'node:url';

const require = createRequire( import.meta.url );
const { chromium } = require( '@playwright/test' );
const AxeBuilder = require( '@axe-core/playwright' ).default;
const config = require( '../../playwright.config.js' );

const [ command, given ] = process.argv.slice( 2 );
const studio = given ? path.resolve( given ) : '';
const recordPath = path.join( studio, 'studio.json' );

if ( ! [ 'refs', 'render' ].includes( command ) || ! studio || ! fs.existsSync( recordPath ) ) {
	console.error( 'Usage: npm run studio -- refs|render DIR, where DIR is the studio folder `composer design -- --roll` printed' + ( studio ? ` (no studio.json in ${ studio })` : '' ) + '.' );
	process.exit( 1 );
}

const readJson = ( file, fallback ) => {
	try {
		return JSON.parse( fs.readFileSync( file, 'utf8' ) );
	} catch {
		return fallback;
	}
};
const writeJson = ( file, data ) => fs.writeFileSync( file, JSON.stringify( data, null, '\t' ) + '\n' );
const record = readJson( recordPath, null );

/** The two profiles the theme is tested at, by the names playwright.config.js gives them. */
const profiles = Object.fromEntries(
	config.projects.map( ( project ) => {
		const { defaultBrowserType, ...use } = project.use;
		return [ project.name, use ];
	} )
);

const browser = await chromium.launch();

if ( 'refs' === command ) {
	const refs = readJson( path.join( studio, 'refs.json' ), [] );
	fs.mkdirSync( path.join( studio, 'refs' ), { recursive: true } );
	const context = await browser.newContext( { viewport: { width: 1280, height: 800 } } );

	for ( const ref of refs ) {
		ref.loaded = false;
		if ( ! ref.id || ! /^https?:\/\//.test( ref.url || '' ) ) {
			continue;
		}
		const page = await context.newPage();
		try {
			const response = await page.goto( ref.url, { waitUntil: 'load', timeout: 20000 } );
			if ( response && response.ok() ) {
				await page.screenshot( { path: path.join( studio, 'refs', `${ ref.id }.png` ) } );
				ref.loaded = true;
			}
		} catch {
			// Marked as not loaded; the run goes on.
		}
		await page.close();
	}
	await context.close();

	writeJson( path.join( studio, 'refs.json' ), refs );
	const loaded = refs.filter( ( ref ) => ref.loaded );

	// Deal two to each designer: no two designers the same pair while pairs
	// last, and each reference handed out as evenly as the count allows.
	const pairs = loaded.flatMap( ( one, at ) => loaded.slice( at + 1 ).map( ( two ) => [ one, two ] ) );
	const used = new Map( loaded.map( ( ref ) => [ ref.id, 0 ] ) );
	for ( const candidate of record.candidates.filter( ( one ) => ! one.control ) ) {
		let dealt = loaded;
		if ( pairs.length ) {
			const load = ( pair ) => used.get( pair[ 0 ].id ) + used.get( pair[ 1 ].id );
			const pick = pairs.reduce( ( best, pair ) => ( load( pair ) < load( best ) ? pair : best ) );
			pairs.splice( pairs.indexOf( pick ), 1 );
			if ( ! pairs.length ) {
				pairs.push( ...loaded.flatMap( ( one, at ) => loaded.slice( at + 1 ).map( ( two ) => [ one, two ] ) ) );
			}
			dealt = pick;
		}
		for ( const ref of dealt ) {
			used.set( ref.id, used.get( ref.id ) + 1 );
		}
		candidate.dealt = dealt.map( ( ref ) => ref.id );

		const folder = path.join( studio, candidate.id );
		fs.rmSync( path.join( folder, 'refs' ), { recursive: true, force: true } );
		fs.mkdirSync( path.join( folder, 'refs' ), { recursive: true } );
		writeJson( path.join( folder, 'refs.json' ), dealt );
		for ( const ref of dealt ) {
			fs.copyFileSync( path.join( studio, 'refs', `${ ref.id }.png` ), path.join( folder, 'refs', `${ ref.id }.png` ) );
		}
	}
	// The critic sees every reference, to cut a design that follows one.
	const criticRefs = path.join( studio, 'critic', 'refs' );
	fs.rmSync( criticRefs, { recursive: true, force: true } );
	fs.mkdirSync( criticRefs, { recursive: true } );
	for ( const ref of loaded ) {
		fs.copyFileSync( path.join( studio, 'refs', `${ ref.id }.png` ), path.join( criticRefs, `${ ref.id }.png` ) );
	}

	record.references = { asked: refs.length, loaded: loaded.length };
	writeJson( recordPath, record );

	console.log( `${ loaded.length } of ${ refs.length } references loaded; each designer was handed a different two.` );
	for ( const ref of refs.filter( ( one ) => ! one.loaded ) ) {
		console.log( `  not loaded: ${ ref.id || '(no id)' } ${ ref.url || '(no url)' }` );
	}
	if ( loaded.length < 3 ) {
		console.log( 'Fewer than three: the references are thin. Replace the ones that did not load, or the designers work from the brief and their rolls, and the record says so.' );
	}
}

/**
 * Draw one file with one profile, save the first screen and measure it.
 *
 * @param {string} file    The thumbnail.
 * @param {string} profile desktop or phone.
 * @param {string} shot    Where the picture goes.
 */
async function measure( file, profile, shot ) {
	const context = await browser.newContext( profiles[ profile ] );
	const page = await context.newPage();
	let fontsFailed = 0;
	page.on( 'requestfailed', ( request ) => {
		fontsFailed += [ 'font', 'stylesheet' ].includes( request.resourceType() ) ? 1 : 0;
	} );
	page.on( 'response', ( response ) => {
		fontsFailed += response.status() >= 400 && [ 'font', 'stylesheet' ].includes( response.request().resourceType() ) ? 1 : 0;
	} );

	await page.goto( pathToFileURL( file ).href, { waitUntil: 'load', timeout: 30000 } );
	const fontsLoaded = await page.evaluate( async () => {
		await Promise.race( [ document.fonts.ready, new Promise( ( done ) => setTimeout( done, 8000 ) ) ] );
		return [ ...document.fonts ].every( ( face ) => 'error' !== face.status );
	} );
	await page.screenshot( { path: shot } );

	const axe = await new AxeBuilder( { page } ).withRules( [ 'color-contrast' ] ).analyze();
	const contrast = axe.violations.flatMap( ( violation ) => violation.nodes.map( ( node ) => ( node.failureSummary.split( '\n' ).pop().trim().match( /contrast of [\d.]+/ ) || [ 'contrast too low' ] )[ 0 ] + ` on "${ node.html.replace( /<[^>]+>/g, '' ).trim().slice( 0, 40 ) }"` ) );
	const layout = await page.evaluate( () => {
		const root = document.documentElement;
		const action = document.querySelector( '[data-action]' );
		const box = action ? action.getBoundingClientRect() : null;
		return {
			overflow: root.scrollWidth > root.clientWidth + 1,
			action: ! action ? 'missing' : box.width > 0 && box.height > 0 && box.top >= 0 && box.left >= 0 && box.bottom <= window.innerHeight + 1 && box.right <= window.innerWidth + 1 ? 'in view' : 'out of view',
		};
	} );
	await context.close();
	return { contrast, ...layout, fonts: fontsLoaded && 0 === fontsFailed };
}

if ( 'render' === command ) {
	const critic = path.join( studio, 'critic' );
	fs.mkdirSync( critic, { recursive: true } );
	for ( const old of fs.readdirSync( critic ).filter( ( name ) => name.endsWith( '.png' ) ) ) {
		fs.rmSync( path.join( critic, old ) );
	}
	const verdict = readJson( path.join( critic, 'verdict.json' ), null );

	for ( const candidate of record.candidates ) {
		const folder = path.join( studio, candidate.id );
		const files = [ [ 'thumb.html', '' ], [ 'thumb-dark.html', '-dark' ] ].filter( ( [ name ] ) => fs.existsSync( path.join( folder, name ) ) );
		if ( ! files.length ) {
			candidate.measured = { result: 'missing', why: [ 'no thumb.html' ] };
			continue;
		}

		const why = [];
		let fonts = true;
		for ( const [ name, suffix ] of files ) {
			for ( const profile of Object.keys( profiles ) ) {
				const got = await measure( path.join( folder, name ), profile, path.join( folder, `${ profile }${ suffix }.png` ) );
				fonts = fonts && got.fonts;
				if ( got.contrast.length ) {
					why.push( `${ name } at ${ profile } width: ${ got.contrast.length } text below its contrast floor (${ got.contrast[ 0 ] })` );
				}
				if ( 'phone' === profile && got.overflow ) {
					why.push( `${ name } scrolls sideways at phone width` );
				}
				if ( 'phone' === profile && 'in view' !== got.action ) {
					why.push( 'missing' === got.action ? `${ name } marks no element data-action` : `${ name }: the main action is not on the phone's first screen` );
				}
			}
		}
		candidate.measured = { result: why.length ? 'fail' : fonts ? 'pass' : 'unmeasured', why: why.length || fonts ? why : [ 'a font or stylesheet did not load, so the numbers are a fallback font\'s' ] };
		writeJson( path.join( folder, 'measured.json' ), candidate.measured );

		const notes = readJson( path.join( folder, 'notes.json' ), {} );
		for ( const key of [ 'idea', 'kept', 'broke', 'refs', 'fonts' ] ) {
			if ( key in notes ) {
				candidate[ key ] = notes[ key ];
			}
		}

		// The critic sees what passed, and the control whatever it measured:
		// it is there to be measured against, not chosen.
		if ( candidate.control || 'pass' === candidate.measured.result ) {
			for ( const profile of Object.keys( profiles ) ) {
				fs.copyFileSync( path.join( folder, `${ profile }.png` ), path.join( critic, `${ candidate.id }-${ profile }.png` ) );
			}
		}

		const judged = verdict && Array.isArray( verdict.candidates ) ? verdict.candidates.find( ( one ) => one.id === candidate.id ) : null;
		if ( judged ) {
			candidate.group = judged.group;
			candidate.verdict = judged.verdict;
			candidate.reason = judged.reason;
		}
		fs.writeFileSync(
			path.join( folder, 'REFINE.md' ),
			"# Look, then change\n\nWork only in this folder. Read nothing outside it and ask for nothing else.\n\n`desktop.png` and `phone.png` are your `thumb.html` as a browser drew it, and `measured.json` is what was measured on it. Look at both pictures before you read your own file again.\n\n"
				+ ( judged && 'refine' === judged.verdict && judged.reason ? `Someone who saw only the pictures said: ${ judged.reason } Fix that first, and keep what makes this design unlike the others.\n\n` : '' )
				+ "Say what a designer from another field (a poster, a book, a building's signs) would change, then change it in `thumb.html`. Fix anything `measured.json` reports as failing. Keep what `roll.json` asked for and what `notes.json` says you kept; update `notes.json` if either changes.\n"
		);
	}
	if ( verdict ) {
		record.critic = { picked: verdict.picked || [], apart: verdict.apart || '' };
	}
	writeJson( recordPath, record );

	// The contact sheet: every candidate, cut ones included, with its record.
	const escape = ( text ) => String( text ?? '' ).replace( /[&<>"]/g, ( char ) => ( { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' } )[ char ] );
	const rows = record.candidates
		.map( ( candidate ) => {
			const folder = path.join( studio, candidate.id );
			const shots = Object.keys( profiles )
				.filter( ( profile ) => fs.existsSync( path.join( folder, `${ profile }.png` ) ) )
				.map( ( profile ) => `<img class="${ profile }" src="${ pathToFileURL( path.join( folder, `${ profile }.png` ) ).href }" alt="">` )
				.join( '' );
			const roll = candidate.roll ? `headline cell ${ candidate.roll.headline.join( ',' ) } · field ${ Math.round( candidate.roll.field * 100 ) }% · type ×${ candidate.roll.type_ratio }` : 'no roll: the page anyone would make';
			const kept = candidate.kept ? Object.entries( candidate.kept ).map( ( [ axis, held ] ) => `${ axis } ${ held ? 'kept' : 'broken' }` ).join( ', ' ) : '';
			const lines = [
				roll,
				kept,
				candidate.broke ? `Broke: ${ candidate.broke }` : '',
				candidate.idea ? `Idea: ${ candidate.idea }` : '',
				`Measured: ${ candidate.measured.result }${ candidate.measured.why.length ? ` (${ candidate.measured.why.join( '; ' ) })` : '' }`,
				candidate.verdict ? `Critic: ${ candidate.verdict }${ candidate.group ? `, group "${ candidate.group }"` : '' }. ${ candidate.reason || '' }` : '',
			].filter( Boolean );
			const picked = record.critic && record.critic.picked.includes( candidate.id );
			return `<section${ picked ? ' class="picked"' : '' }><h2>${ escape( candidate.id ) }${ picked ? ' · chosen by the critic' : '' }</h2><div class="shots">${ shots }</div>${ lines.map( ( line ) => `<p>${ escape( line ) }</p>` ).join( '' ) }</section>`;
		} )
		.join( '' );
	const sheet = `<!doctype html><meta charset="utf-8"><title>Contact sheet</title><style>
body{margin:24px;font:15px/1.45 system-ui,sans-serif;color:CanvasText;background:Canvas}
h1{font-size:20px;margin:0 0 4px}h2{font-size:16px;margin:0 0 8px}p{margin:2px 0;max-width:110ch}
section{border-top:1px solid GrayText;padding:16px 0}section.picked{border-top:4px solid CanvasText}
.shots{display:flex;gap:16px;align-items:flex-start;margin-bottom:8px}
img{border:1px solid GrayText;display:block}img.desktop{width:880px}img.phone{width:230px}
</style><h1>Contact sheet · seed ${ escape( record.seed ) } · isolation: ${ escape( record.isolation ) } · references ${ escape( record.references.loaded ) } of ${ escape( record.references.asked ) }</h1>${ record.critic ? `<p>${ escape( record.critic.apart ) }</p>` : '' }${ rows }`;
	fs.writeFileSync( path.join( studio, 'contact-sheet.html' ), sheet );
	const context = await browser.newContext( { viewport: { width: 1200, height: 900 } } );
	const page = await context.newPage();
	await page.goto( pathToFileURL( path.join( studio, 'contact-sheet.html' ) ).href );
	await page.screenshot( { path: path.join( studio, 'contact-sheet.png' ), fullPage: true } );
	await context.close();

	for ( const candidate of record.candidates ) {
		console.log( `${ candidate.id.padEnd( 8 ) } ${ candidate.measured.result }${ candidate.measured.why.length ? `: ${ candidate.measured.why.join( '; ' ) }` : '' }` );
	}
	const shown = record.candidates.filter( ( candidate ) => ! candidate.control && 'pass' === candidate.measured.result ).length;
	console.log( `\n${ shown } candidate(s) and the control are in ${ critic } for the critic. Contact sheet: ${ path.join( studio, 'contact-sheet.png' ) }` );
}

await browser.close();
