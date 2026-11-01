/**
 * The dialog: opening and closing, focus, keyboard-only use, Alt+A, tiles that state their value, and an axe
 * check of the open panel.
 *
 * @package
 * @copyright 2023 Ponlawat Weerapanpisit <ponlawat_w@outlook.co.th>
 * @copyright 2026 Adam Jenkins <adam@wisecat.net>
 * @license   GPL-3.0-or-later
 */
const { test, expect } = require( '@playwright/test' );
const AxeBuilder = require( '@axe-core/playwright' ).default;
const { fixture, watchConsole, openPanel } = require( './helpers' );

test.describe( 'panel', () => {
	test( 'opens from the launcher, focuses the first setting, and Escape returns focus', async ( {
		page,
	} ) => {
		const clean = watchConsole( page );
		await page.goto( fixture() );
		const launcher = page.locator( '.ja11y-launcher' );
		await expect( launcher ).toBeVisible();
		await expect( launcher ).toHaveAttribute( 'aria-expanded', 'false' );
		const dialog = await openPanel( page );
		await expect( dialog ).toHaveAttribute( 'aria-modal', 'true' );
		await expect( launcher ).toHaveAttribute( 'aria-expanded', 'true' );
		await expect( page.locator( ':focus' ) ).toHaveAttribute(
			'data-tile',
			'size'
		);
		await expect(
			dialog.getByRole( 'button', { name: 'Text size, 100%' } )
		).toBeVisible();
		await page.keyboard.press( 'Escape' );
		await expect( dialog ).toBeHidden();
		await expect( launcher ).toBeFocused();
		clean();
	} );

	test( 'keyboard only: Tab to the launcher, choose an alignment with the arrow keys and Enter', async ( {
		page,
	} ) => {
		await page.goto( fixture() );
		await page.locator( '.ja11y-launcher' ).focus();
		await page.keyboard.press( 'Enter' );
		const dialog = page.getByRole( 'dialog', { name: 'Accessibility' } );
		await expect( dialog ).toBeVisible();
		await dialog.getByRole( 'button', { name: /^Alignment,/ } ).focus();
		await page.keyboard.press( 'Enter' );
		await expect(
			page.getByRole( 'radio', { name: 'Site default' } ).first()
		).toBeFocused();
		await page.keyboard.press( 'ArrowRight' );
		await page.keyboard.press( 'ArrowRight' );
		await expect(
			page.getByRole( 'radio', { name: 'Centre' } )
		).toBeFocused();
		await page.keyboard.press( 'Enter' );
		await expect( page.locator( 'html' ) ).toHaveAttribute(
			'data-a11y-align',
			'center'
		);
		await expect(
			dialog.getByRole( 'button', { name: 'Alignment, Centre' } )
		).toBeVisible();
		expect(
			await page
				.locator( '[data-test="li"]' )
				.evaluate( ( el ) => window.getComputedStyle( el ).textAlign )
		).toBe( 'center' );
		// Never the panel itself.
		expect(
			await dialog
				.locator( '.ja11y-grouplabel' )
				.first()
				.evaluate( ( el ) => window.getComputedStyle( el ).textAlign )
		).not.toBe( 'center' );
		// Escape: drawer to its tile, then the dialog closes.
		await page.keyboard.press( 'Escape' );
		await expect(
			dialog.getByRole( 'button', { name: 'Alignment, Centre' } )
		).toBeFocused();
		await page.keyboard.press( 'Escape' );
		await expect( dialog ).toBeHidden();
	} );

	test( 'focus stays inside the dialog', async ( { page } ) => {
		await page.goto( fixture() );
		const dialog = await openPanel( page );
		for ( let i = 0; i < 40; i++ ) {
			await page.keyboard.press( 'Tab' );
			expect(
				await dialog.evaluate( ( d ) =>
					d.contains( d.ownerDocument.activeElement )
				)
			).toBe( true );
		}
		await page.keyboard.press( 'Shift+Tab' );
		expect(
			await dialog.evaluate( ( d ) =>
				d.contains( d.ownerDocument.activeElement )
			)
		).toBe( true );
	} );

	test( 'Alt+A opens and closes; Option-typed characters in fields are left alone', async ( {
		page,
	} ) => {
		await page.goto( fixture() );
		const dialog = page.getByRole( 'dialog', { name: 'Accessibility' } );
		await page.keyboard.press( 'Alt+a' );
		await expect( dialog ).toBeVisible();
		await page.keyboard.press( 'Alt+a' );
		await expect( dialog ).toBeHidden();
		// A key event that produced a character (macOS Option+A types "å") must not open the panel.
		await page.locator( '[data-test="editable"]' ).click();
		await page.dispatchEvent( '[data-test="editable"]', 'keydown', {
			key: 'å',
			code: 'KeyA',
			altKey: true,
			bubbles: true,
		} );
		await expect( dialog ).toBeHidden();
		// No character (key "Unidentified"), not in a field: the physical key counts.
		await page.locator( 'body' ).dispatchEvent( 'keydown', {
			key: 'Unidentified',
			code: 'KeyA',
			altKey: true,
			bubbles: true,
		} );
		await expect( dialog ).toBeVisible();
	} );

	test( 'the open panel has no serious or critical axe violations', async ( {
		page,
	} ) => {
		await page.goto( fixture() );
		const dialog = await openPanel( page );
		await dialog.locator( '.ja11y-tile', { hasText: 'Images' } ).click();
		const results = await new AxeBuilder( { page } )
			.include( '#jalt-accessibility-panel' )
			.analyze();
		const bad = results.violations.filter( ( v ) =>
			[ 'serious', 'critical' ].includes( v.impact )
		);
		expect(
			bad.map(
				( v ) =>
					v.id + ': ' + v.nodes.map( ( n ) => n.target ).join( ' ' )
			)
		).toEqual( [] );
		await dialog.getByRole( 'button', { name: /^Colours,/ } ).click();
		const colours = await new AxeBuilder( { page } )
			.include( '#jalt-accessibility-panel' )
			.analyze();
		expect(
			colours.violations
				.filter( ( v ) =>
					[ 'serious', 'critical' ].includes( v.impact )
				)
				.map( ( v ) => v.id )
		).toEqual( [] );
	} );

	test( 'the spacing steppers step, take a typed value and go back to the site default', async ( {
		page,
	} ) => {
		await page.goto( fixture() );
		const dialog = await openPanel( page );
		await dialog.getByRole( 'button', { name: /^Spacing,/ } ).click();
		const group = dialog.getByRole( 'group', { name: 'Letter spacing' } );
		await group.getByRole( 'button', { name: 'More' } ).click();
		await expect( group.getByRole( 'textbox' ) ).toHaveValue( '0.01' );
		await group.getByRole( 'textbox' ).fill( '0.12' );
		await page.keyboard.press( 'Enter' );
		await expect( page.locator( 'html' ) ).toHaveAttribute(
			'data-a11y-letterspacing',
			'12'
		);
		expect(
			await page
				.locator( '[data-test="li"]' )
				.evaluate(
					( el ) => window.getComputedStyle( el ).letterSpacing
				)
		).not.toBe( 'normal' );
		await group.getByRole( 'textbox' ).fill( 'junk' );
		await page.keyboard.press( 'Enter' );
		await expect( dialog.locator( '.ja11y-live' ) ).toContainText(
			'was not applied to Letter spacing'
		);
		await group.getByRole( 'button', { name: 'Site default' } ).click();
		await expect( page.locator( 'html' ) ).not.toHaveAttribute(
			'data-a11y-letterspacing',
			/.*/
		);
		await dialog.getByRole( 'button', { name: 'All settings' } ).click();
		await expect(
			dialog.getByRole( 'button', { name: 'Spacing, Site default' } )
		).toBeFocused();
	} );
} );
