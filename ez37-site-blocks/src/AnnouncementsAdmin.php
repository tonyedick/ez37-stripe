<?php
/**
 * wp-admin screen for the announcement bar (Site Content > Announcements).
 *
 * Editors and above can change messages. Only administrators can switch which bar is live.
 *
 * @package EZ37\Blocks
 */

declare( strict_types=1 );

namespace EZ37\Blocks;

defined( 'ABSPATH' ) || exit;

final class AnnouncementsAdmin {

	private const SLUG   = 'ez37-announcements';
	private const ACTION = 'ez37_save_announcements';

	public static function boot(): void {
		add_action( 'admin_menu', array( self::class, 'menu' ) );
		add_action( 'admin_post_' . self::ACTION, array( self::class, 'save' ) );
	}

	public static function menu(): void {
		add_menu_page( 'Announcements', 'Site Content', 'edit_pages', self::SLUG, array( self::class, 'render' ), 'dashicons-megaphone', 58 );
		add_submenu_page( self::SLUG, 'Announcements', 'Announcements', 'edit_pages', self::SLUG, array( self::class, 'render' ) );
	}

	public static function save(): void {
		if ( ! current_user_can( 'edit_pages' ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'ez37-site-blocks' ), 403 );
		}
		check_admin_referer( self::ACTION );

		// phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- nonce checked above; each field is sanitised in sanitize_items().
		$raw = isset( $_POST['ann'] ) && is_array( $_POST['ann'] ) ? wp_unslash( $_POST['ann'] ) : array();
		update_option( Announcements::OPT_ITEMS, Announcements::sanitize_items( $raw ), false );

		if ( current_user_can( 'manage_options' ) && isset( $_POST['mode'] ) ) {
			$mode = sanitize_key( wp_unslash( (string) $_POST['mode'] ) );
			update_option( Announcements::OPT_MODE, Announcements::MODE_EDITABLE === $mode ? Announcements::MODE_EDITABLE : Announcements::MODE_LEGACY, false );
		}

		wp_safe_redirect( add_query_arg( array( 'page' => self::SLUG, 'saved' => '1' ), admin_url( 'admin.php' ) ) );
		exit;
	}

	public static function render(): void {
		if ( ! current_user_can( 'edit_pages' ) ) {
			wp_die( esc_html__( 'You do not have permission to view this page.', 'ez37-site-blocks' ), 403 );
		}
		$items = Announcements::items();
		$mode  = get_option( Announcements::OPT_MODE, Announcements::MODE_LEGACY );
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$saved = isset( $_GET['saved'] );
		?>
		<div class="wrap ez37-ann">
			<h1>Announcements</h1>
			<p>These messages scroll along the top bar of every page. Change the words, links and dates here. No HTML needed.</p>
			<?php if ( $saved ) : ?>
				<div class="notice notice-success is-dismissible"><p>Saved.</p></div>
			<?php endif; ?>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="<?php echo esc_attr( self::ACTION ); ?>">
				<?php wp_nonce_field( self::ACTION ); ?>

				<?php if ( current_user_can( 'manage_options' ) ) : ?>
					<div class="ez37-ann__box">
						<h2>Which bar is live?</h2>
						<label><input type="radio" name="mode" value="legacy" <?php checked( $mode !== Announcements::MODE_EDITABLE ); ?>> <strong>Original</strong>: the developer-built block (changed in Elementor)</label><br>
						<label><input type="radio" name="mode" value="editable" <?php checked( $mode, Announcements::MODE_EDITABLE ); ?>> <strong>Editable</strong>: built from the messages below</label>
						<p class="description">Compare them first without switching: <a href="<?php echo esc_url( home_url( '/?ez37_ann=old' ) ); ?>" target="_blank" rel="noopener">view the home page with the Original bar</a> or <a href="<?php echo esc_url( home_url( '/?ez37_ann=new' ) ); ?>" target="_blank" rel="noopener">with the Editable bar</a>. Only people signed in to wp-admin can use these preview links, and they change nothing for visitors.</p>
					</div>
				<?php endif; ?>

				<p class="description">Times use the website time zone (<?php echo esc_html( wp_timezone_string() ); ?>). Leave a date empty for "no limit".</p>

				<div id="ez37-ann-rows">
					<?php
					foreach ( $items as $i => $item ) {
						self::row( (string) $i, is_array( $item ) ? $item : array() );
					}
					?>
				</div>
				<p><button type="button" class="button" id="ez37-ann-add">+ Add an announcement</button></p>

				<template id="ez37-ann-tpl"><?php self::row( '__i__', array( 'active' => true, 'cd_label' => 'Ends in' ) ); ?></template>

				<?php submit_button( 'Save announcements' ); ?>
			</form>
		</div>
		<style>
			.ez37-ann__box{background:#fff;border:1px solid #c3c4c7;padding:12px 18px;margin:16px 0;max-width:900px}
			.ez37-ann-row{background:#fff;border:1px solid #c3c4c7;border-left:4px solid #4338ca;padding:14px 18px;margin:0 0 14px;max-width:900px}
			.ez37-ann-row.is-off{opacity:.65;border-left-color:#999}
			.ez37-ann-row label{display:block;font-weight:600;margin:8px 0 3px}
			.ez37-ann-row input[type=text],.ez37-ann-row input[type=url]{width:100%}
			.ez37-ann-grid{display:grid;grid-template-columns:1fr 1fr;gap:0 18px}
			.ez37-ann-row .inline label{display:inline-block;font-weight:400;margin:0 14px 0 0}
			.ez37-ann-cd{margin-top:8px;padding:8px 12px;background:#f6f7f7}
			.ez37-ann-tools{float:right}
			@media(max-width:782px){.ez37-ann-grid{grid-template-columns:1fr}}
		</style>
		<script>
		(function(){
			var rows=document.getElementById('ez37-ann-rows'),tpl=document.getElementById('ez37-ann-tpl'),n=Date.now();
			function sync(r){r.classList.toggle('is-off',!r.querySelector('.js-active').checked);var cd=r.querySelector('.js-cd'),on=r.querySelector('.js-cdon').checked;cd.style.display=on?'':'none';}
			function init(r){r.querySelectorAll('.js-active,.js-cdon').forEach(function(c){c.addEventListener('change',function(){sync(r);});});sync(r);}
			rows.querySelectorAll('.ez37-ann-row').forEach(init);
			document.getElementById('ez37-ann-add').addEventListener('click',function(){
				var html=tpl.innerHTML.replace(/__i__/g,'n'+(n++));
				var d=document.createElement('div');d.innerHTML=html;var r=d.firstElementChild;rows.appendChild(r);init(r);r.querySelector('input[type=text]').focus();
			});
			rows.addEventListener('click',function(e){
				var b=e.target.closest('button[data-act]');if(!b){return;}
				var r=b.closest('.ez37-ann-row'),a=b.getAttribute('data-act');
				if(a==='up'&&r.previousElementSibling){rows.insertBefore(r,r.previousElementSibling);}
				if(a==='down'&&r.nextElementSibling){rows.insertBefore(r.nextElementSibling,r);}
				if(a==='del'&&window.confirm('Remove this announcement?')){r.remove();}
			});
		})();
		</script>
		<?php
	}

	/**
	 * One editable announcement.
	 *
	 * @param string              $idx  Row key used in the field names.
	 * @param array<string,mixed> $item Stored values.
	 */
	private static function row( string $idx, array $item ): void {
		$n = 'ann[' . $idx . ']';
		?>
		<div class="ez37-ann-row">
			<span class="ez37-ann-tools">
				<button type="button" class="button button-small" data-act="up" aria-label="Move up">&uarr;</button>
				<button type="button" class="button button-small" data-act="down" aria-label="Move down">&darr;</button>
				<button type="button" class="button button-small" data-act="del">Remove</button>
			</span>
			<input type="hidden" name="<?php echo esc_attr( $n ); ?>[active]" value="0">
			<label class="inline" style="margin-top:0"><input type="checkbox" class="js-active" name="<?php echo esc_attr( $n ); ?>[active]" value="1" <?php checked( ! empty( $item['active'] ) ); ?>> Show this announcement</label>

			<label>Message</label>
			<input type="text" maxlength="200" name="<?php echo esc_attr( $n ); ?>[message]" value="<?php echo esc_attr( (string) ( $item['message'] ?? '' ) ); ?>" placeholder="e.g. Registration for our next cohort is open.">

			<div class="ez37-ann-grid">
				<div>
					<label>Link text <span class="description">(an arrow is added automatically)</span></label>
					<input type="text" maxlength="60" name="<?php echo esc_attr( $n ); ?>[link_text]" value="<?php echo esc_attr( (string) ( $item['link_text'] ?? '' ) ); ?>" placeholder="e.g. Register Now">
				</div>
				<div>
					<label>Link address</label>
					<input type="url" name="<?php echo esc_attr( $n ); ?>[link_url]" value="<?php echo esc_attr( (string) ( $item['link_url'] ?? '' ) ); ?>" placeholder="https://...">
				</div>
			</div>
			<input type="hidden" name="<?php echo esc_attr( $n ); ?>[new_tab]" value="0">
			<p class="inline"><label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[new_tab]" value="1" <?php checked( ! empty( $item['new_tab'] ) ); ?>> Open the link in a new tab</label></p>

			<div class="ez37-ann-grid">
				<div>
					<label>Show from <span class="description">(optional)</span></label>
					<input type="datetime-local" name="<?php echo esc_attr( $n ); ?>[start]" value="<?php echo esc_attr( Announcements::from_ts( (int) ( $item['start'] ?? 0 ) ) ); ?>">
				</div>
				<div>
					<label>Hide after <span class="description">(optional)</span></label>
					<input type="datetime-local" name="<?php echo esc_attr( $n ); ?>[end]" value="<?php echo esc_attr( Announcements::from_ts( (int) ( $item['end'] ?? 0 ) ) ); ?>">
				</div>
			</div>

			<input type="hidden" name="<?php echo esc_attr( $n ); ?>[countdown]" value="0">
			<p class="inline"><label><input type="checkbox" class="js-cdon" name="<?php echo esc_attr( $n ); ?>[countdown]" value="1" <?php checked( ! empty( $item['countdown'] ) ); ?>> Add a live countdown timer (the message disappears when it reaches zero)</label></p>
			<div class="ez37-ann-cd js-cd">
				<div class="ez37-ann-grid">
					<div>
						<label style="margin-top:0">Timer label</label>
						<input type="text" maxlength="24" name="<?php echo esc_attr( $n ); ?>[cd_label]" value="<?php echo esc_attr( (string) ( $item['cd_label'] ?? 'Ends in' ) ); ?>">
					</div>
					<div>
						<label style="margin-top:0">Countdown ends</label>
						<input type="datetime-local" name="<?php echo esc_attr( $n ); ?>[cd_end]" value="<?php echo esc_attr( Announcements::from_ts( (int) ( $item['cd_end'] ?? 0 ) ) ); ?>">
					</div>
				</div>
			</div>
		</div>
		<?php
	}
}
