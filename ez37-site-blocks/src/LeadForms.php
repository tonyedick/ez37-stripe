<?php
/**
 * Shortcode for the "Get our services brochure" form, so the page around it can be native Elementor widgets while the form
 * itself keeps working with assets/leads.js and the /ez37/v1/brochure route. Every visible word is a shortcode attribute.
 *
 *   [ez37_brochure_form submit_text="Submit" consent_text="..." privacy_url="/privacy-policy/"]
 *
 * @package EZ37\Blocks
 */

declare( strict_types=1 );

namespace EZ37\Blocks;

defined( 'ABSPATH' ) || exit;

final class LeadForms {

	public static function boot(): void {
		add_shortcode( 'ez37_brochure_form', array( self::class, 'brochure' ) );
	}

	/**
	 * @param array<string,string>|string $atts Shortcode attributes.
	 */
	public static function brochure( $atts ): string {
		static $n = 0;
		++$n;
		$a = shortcode_atts(
			array(
				'name_label'         => 'Name',
				'name_placeholder'   => 'Your full name',
				'email_label'        => 'Work email',
				'email_placeholder'  => 'you@yourorganisation.com',
				'org_label'          => 'Organisation',
				'org_placeholder'    => 'Your organisation',
				'source_label'       => 'How did you hear about us?',
				'source_placeholder' => '- Select',
				'consent_text'       => 'Yes, please also send me news about EZ37 programmes and events. I can unsubscribe at any time.',
				'submit_text'        => 'Submit',
				'link_text'          => 'How we use your details',
				'privacy_url'        => '/privacy-policy/',
			),
			is_array( $atts ) ? $atts : array(),
			'ez37_brochure_form'
		);
		$id = 'ezlead-home-sc-' . $n;

		$opts = '<option value="">' . esc_html( $a['source_placeholder'] ) . '</option>';
		foreach ( Leads::sources() as $o ) {
			$opts .= '<option value="' . esc_attr( $o ) . '">' . esc_html( $o ) . '</option>';
		}

		return '<form class="ezlead__form ezlead__form--home" data-ez37-lead="brochure" novalidate>'
			. '<div class="ezlead__fields">'
			. '<label for="' . $id . '-n"><span>' . esc_html( $a['name_label'] ) . '</span><input id="' . $id . '-n" type="text" name="name" placeholder="' . esc_attr( $a['name_placeholder'] ) . '" autocomplete="name" required maxlength="100"></label>'
			. '<label for="' . $id . '-e"><span>' . esc_html( $a['email_label'] ) . '</span><input id="' . $id . '-e" type="email" name="email" placeholder="' . esc_attr( $a['email_placeholder'] ) . '" autocomplete="email" required maxlength="190"></label>'
			. '<label for="' . $id . '-o"><span>' . esc_html( $a['org_label'] ) . '</span><input id="' . $id . '-o" type="text" name="org" placeholder="' . esc_attr( $a['org_placeholder'] ) . '" autocomplete="organization" maxlength="150"></label>'
			. '</div>'
			. '<div class="ezlead__source"><label for="' . $id . '-s"><span>' . esc_html( $a['source_label'] ) . '</span><select id="' . $id . '-s" name="source" required>' . $opts . '</select></label>'
			. '<div class="ezlead__more ezlead__more--two" data-for="Referral" hidden><label for="' . $id . '-rf"><span>Who referred you? First name</span><input id="' . $id . '-rf" type="text" name="ref_first" maxlength="60" autocomplete="off"></label>'
			. '<label for="' . $id . '-rl"><span>Last name</span><input id="' . $id . '-rl" type="text" name="ref_last" maxlength="60" autocomplete="off"></label></div>'
			. '<div class="ezlead__more" data-for="Other" hidden><label for="' . $id . '-so"><span>Please tell us how you heard about us</span><input id="' . $id . '-so" type="text" name="source_other" maxlength="100" autocomplete="off"></label></div></div>'
			. '<input class="ezlead__hp" type="text" name="website" tabindex="-1" autocomplete="off" aria-hidden="true">'
			. '<label class="ezlead__check" for="' . $id . '-c"><input id="' . $id . '-c" type="checkbox" name="consent" value="1"><span>' . esc_html( $a['consent_text'] ) . '</span></label>'
			. '<div class="ezlead__row"><button type="submit" class="ez37-btn-outline">' . esc_html( $a['submit_text'] ) . '</button><a class="ezs-link ezlead__link" href="' . esc_url( $a['privacy_url'] ) . '">' . esc_html( $a['link_text'] ) . '</a></div>'
			. '<p class="ezlead__msg" role="status" aria-live="polite"></p></form>';
	}
}
