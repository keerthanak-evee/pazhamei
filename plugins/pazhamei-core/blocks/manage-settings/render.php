<?php
/**
 * Front end of the pz/manage-settings block: /manage/settings.
 *
 * Tabs (?tab=): Operations (cut-off time, Store open, Auto-mark delivered,
 * reminder numbers, and the overnight jobs' last runs), Contact (phone,
 * WhatsApp, support email and hours, delivery window, social links, FSSAI,
 * grievance officer, Google Maps link), Sharing and story (link-preview
 * description and image, the Kitchen story card), Holidays, and Pages (links
 * to edit the site's pages in the block editor: administrators only). Each
 * form saves only its own settings, through POST /pz/v1/manage/settings.
 *
 * Variables WordPress provides: $attributes, $content, $block.
 *
 * @package Pazhamei
 */

use Pazhamei\Cron\JobStatus;
use Pazhamei\Cron\Scheduler;
use Pazhamei\Domain\Dates;
use Pazhamei\Domain\SiteInfo;
use Pazhamei\Manage\ManageUi;
use Pazhamei\Services\Engine;
use Pazhamei\Services\HolidayImpact;
use Pazhamei\Services\ManageDashboard;
use Pazhamei\Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( wp_is_serving_rest_request() ) {
	echo '<p>' . esc_html__( 'The admin Settings screen shows here.', 'pazhamei-core' ) . '</p>';
	return;
}
if ( ! ManageUi::allowed() || ! current_user_can( 'pz_manage_settings' ) ) {
	return;
}

ManageUi::boot();
$pz_engine = Engine::live();
$pz_base   = home_url( '/manage/settings/' );
// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only; changes go through the REST route with a nonce.
$pz_tab  = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'operations';
$pz_tabs = array(
	'operations' => __( 'Operations', 'pazhamei-core' ),
	'contact'    => __( 'Contact', 'pazhamei-core' ),
	'sharing'    => __( 'Sharing and story', 'pazhamei-core' ),
	'holidays'   => __( 'Holidays', 'pazhamei-core' ),
);
if ( current_user_can( 'administrator' ) ) {
	$pz_tabs['pages'] = __( 'Pages', 'pazhamei-core' );
}
if ( ! isset( $pz_tabs[ $pz_tab ] ) ) {
	$pz_tab = 'operations';
}
$pz_hdate  = isset( $_GET['date'] ) ? sanitize_text_field( wp_unslash( $_GET['date'] ) ) : '';
$pz_hlabel = isset( $_GET['label'] ) ? sanitize_text_field( wp_unslash( $_GET['label'] ) ) : '';
// phpcs:enable

/**
 * A plain text field.
 *
 * @param string $key   Setting key.
 * @param string $label Label.
 * @param string $hint  Small text under it.
 * @param string $type  Input type.
 */
$pz_text = static function ( string $key, string $label, string $hint = '', string $type = 'text' ): string {
	return ManageUi::field( $key, $label, '<input type="' . esc_attr( $type ) . '" name="' . esc_attr( $key ) . '" value="' . esc_attr( (string) Settings::get( $key ) ) . '" maxlength="300">' ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped here.
		. ( '' !== $hint ? '<small class="pz-m-hint">' . esc_html( $hint ) . '</small>' : '' );
};
?>
<div <?php echo get_block_wrapper_attributes( array( 'class' => 'pz-m pz-m-settings pz-portal-block' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core escapes this. ?>
	data-wp-interactive="pz/manage" data-wp-init="callbacks.start">
	<?php echo ManageUi::messages(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed markup. ?>

	<ul class="pz-m-tabs" aria-label="<?php esc_attr_e( 'Settings sections', 'pazhamei-core' ); ?>">
		<?php foreach ( $pz_tabs as $pz_key => $pz_label ) : ?>
			<li><a href="<?php echo esc_url( 'operations' === $pz_key ? $pz_base : add_query_arg( 'tab', $pz_key, $pz_base ) ); ?>"<?php echo $pz_key === $pz_tab ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $pz_label ); ?></a></li>
		<?php endforeach; ?>
	</ul>

	<?php if ( 'operations' === $pz_tab ) : ?>
		<?php
		$pz_fields = ManageUi::field( 'cutoff_time', __( 'Cut-off time (IST)', 'pazhamei-core' ), '<input type="text" name="cutoff_time" pattern="([01][0-9]|2[0-3]):[0-5][0-9]" placeholder="20:00" required value="' . esc_attr( (string) Settings::get( 'cutoff_time' ) ) . '">' ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped here.
			. '<small class="pz-m-hint">' . esc_html__( 'A change for a day is allowed until this time on the day before. After it, the day is locked.', 'pazhamei-core' ) . '</small>'
			. '<label class="pz-m-field"><span><input type="checkbox" name="auto_mark_delivered" value="1"' . checked( (bool) Settings::get( 'auto_mark_delivered' ), true, false ) . '> ' . esc_html__( 'Close the day at 23:30: lunches the kitchen did not mark count as served ("Unconfirmed")', 'pazhamei-core' ) . '</span></label>'
			. '<label class="pz-m-field"><span><input type="checkbox" name="store_open" value="1"' . checked( (bool) Settings::get( 'store_open' ), true, false ) . '> <strong>' . esc_html__( 'Store open: customers can buy plans', 'pazhamei-core' ) . '</strong></span></label>'
			. '<small class="pz-m-hint">' . esc_html__( 'Leave this off until go-live. While it is off, the cart and checkout are closed to everyone except administrators.', 'pazhamei-core' ) . '</small>'
			. ManageUi::field( 'renewal_reminder_meals', __( 'Renewal reminder: send when this many meals are left', 'pazhamei-core' ), '<input type="number" name="renewal_reminder_meals" min="1" max="10" required value="' . esc_attr( (string) Settings::get( 'renewal_reminder_meals' ) ) . '">' ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped here.
			. ManageUi::field( 'paused_first_days', __( '"Paused a while" reminder: first after (days)', 'pazhamei-core' ), '<input type="number" name="paused_first_days" min="1" max="365" required value="' . esc_attr( (string) Settings::get( 'paused_first_days' ) ) . '">' ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped here.
			. ManageUi::field( 'paused_repeat_days', __( 'then again every (days)', 'pazhamei-core' ), '<input type="number" name="paused_repeat_days" min="1" max="365" required value="' . esc_attr( (string) Settings::get( 'paused_repeat_days' ) ) . '">' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped here.
		?>
		<section class="pz-m-card">
			<h2><?php esc_html_e( 'Operations', 'pazhamei-core' ); ?></h2>
			<?php echo ManageUi::form( 'manage/settings', 'operations', $pz_fields, __( 'Save operations', 'pazhamei-core' ), array( 'class' => 'pz-m-form--wide', 'confirm' => __( 'Save these settings? The cut-off time and the Store open switch change what customers can do.', 'pazhamei-core' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built and escaped above. ?>
			<p class="pz-m-sub"><?php esc_html_e( 'Prices, the trial switch and the order rules are on the Plans page; the menu rotation is on the Menus page.', 'pazhamei-core' ); ?></p>
		</section>
		<section class="pz-m-card">
			<h2><?php esc_html_e( 'Overnight jobs', 'pazhamei-core' ); ?></h2>
			<ul class="pz-m-stats pz-m-list">
				<?php foreach ( ManageDashboard::JOBS as $pz_hook => $pz_name ) : ?>
					<?php $pz_run = JobStatus::all()[ $pz_hook ] ?? null; ?>
					<li><?php echo ManageUi::chip( ! $pz_run ? '–' : ( $pz_run['ok'] ? 'OK' : 'Check' ), ! $pz_run ? 'mute' : ( $pz_run['ok'] ? 'ok' : 'bad' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside. ?> <?php echo esc_html( $pz_name ); ?> <span class="pz-m-sub"><?php echo esc_html( $pz_run ? ( $pz_run['ok'] ? 'Ran ' : 'Failed ' ) . Dates::display( substr( (string) $pz_run['at'], 0, 10 ) ) . ', ' . substr( (string) $pz_run['at'], 11, 5 ) . ( $pz_run['ok'] || '' === (string) $pz_run['note'] ? '' : ': ' . $pz_run['note'] ) : 'Not run yet' ); ?></span></li>
				<?php endforeach; ?>
			</ul>
		</section>

	<?php elseif ( 'contact' === $pz_tab ) : ?>
		<?php
		$pz_fields = $pz_text( 'delivery_window', __( 'Delivery window', 'pazhamei-core' ), 'e.g. by 11:30 AM. Pages read "Monday to Saturday, by 11:30 AM". Empty means ' . SiteInfo::DEFAULT_WINDOW . '.' )
			. $pz_text( 'support_email', __( 'Support email', 'pazhamei-core' ), 'Footer, emails, policies, and the From and Reply-To of site emails. Empty means ' . SiteInfo::DEFAULT_EMAIL . '.', 'email' )
			. $pz_text( 'phone', __( 'Phone', 'pazhamei-core' ), 'e.g. 98842 10108. Footer, About Us, FAQ, policies and the call icon on phones. Empty hides it.' )
			. $pz_text( 'whatsapp', __( 'WhatsApp number', 'pazhamei-core' ), 'With the country code, e.g. 919884210108 (a https://wa.me/... link also works, but cannot carry the message below). Empty hides the WhatsApp button.' )
			. $pz_text( 'whatsapp_message', __( 'WhatsApp message', 'pazhamei-core' ), 'Already typed in when a visitor opens a WhatsApp chat from the site (up to 100 characters). Empty means "' . SiteInfo::WHATSAPP_MESSAGE . '"' )
			. $pz_text( 'support_hours', __( 'Support hours', 'pazhamei-core' ), 'e.g. 8:00 AM to 6:00 PM. About Us and the FAQ. Empty hides it.' )
			. $pz_text( 'fssai', __( 'FSSAI licence number', 'pazhamei-core' ), 'Shown as "FSSAI Lic. No. ..." in the footer. Empty hides it.' )
			. $pz_text( 'instagram_url', __( 'Instagram link', 'pazhamei-core' ), 'https://www.instagram.com/...', 'url' )
			. $pz_text( 'facebook_url', __( 'Facebook link', 'pazhamei-core' ), 'https://www.facebook.com/...', 'url' )
			. $pz_text( 'maps_url', __( 'Google Maps link', 'pazhamei-core' ), 'The registered office on Google Maps, never the kitchen. About Us and the Delivery Policy.', 'url' )
			. '<h3>' . esc_html__( 'Grievance officer', 'pazhamei-core' ) . '</h3><small class="pz-m-hint">' . esc_html__( 'Shown on the Terms and the Privacy Policy only when all three are filled.', 'pazhamei-core' ) . '</small>'
			. $pz_text( 'grievance_name', __( 'Name', 'pazhamei-core' ) )
			. $pz_text( 'grievance_designation', __( 'Designation', 'pazhamei-core' ), 'e.g. Director.' )
			. $pz_text( 'grievance_email', __( 'Email', 'pazhamei-core' ), 'Where complaints go.', 'email' );
		?>
		<section class="pz-m-card">
			<h2><?php esc_html_e( 'Contact details', 'pazhamei-core' ); ?></h2>
			<p class="pz-m-intro"><?php esc_html_e( 'Shown in the footer, the header, the Home page, the FAQ and the emails. Leave a box empty to hide that item.', 'pazhamei-core' ); ?></p>
			<?php echo ManageUi::form( 'manage/settings', 'contact', $pz_fields, __( 'Save contact details', 'pazhamei-core' ), array( 'class' => 'pz-m-form--wide' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built and escaped above. ?>
		</section>

	<?php elseif ( 'sharing' === $pz_tab ) : ?>
		<?php
		$pz_fields = '<h3>' . esc_html__( 'When the site is shared', 'pazhamei-core' ) . '</h3>'
			. ManageUi::field( 'share_description', __( 'Link-preview description', 'pazhamei-core' ), '<textarea name="share_description" rows="3" maxlength="300">' . esc_textarea( (string) Settings::get( 'share_description' ) ) . '</textarea>' ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped here.
			. '<small class="pz-m-hint">' . esc_html( 'The text under the link in WhatsApp and social posts. Empty means: ' . SiteInfo::DEFAULT_DESCRIPTION ) . '</small>'
			. '<div class="pz-m-field"><span>' . esc_html__( 'Link-preview image (empty means the Home hero photo)', 'pazhamei-core' ) . '</span>' . ManageUi::photo( 'share_image_id', (int) Settings::get( 'share_image_id' ) ) . '</div>' // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built and escaped in ManageUi.
			. '<h3>' . esc_html__( 'Kitchen story (a card on every customer Dashboard)', 'pazhamei-core' ) . '</h3><small class="pz-m-hint">' . esc_html__( 'Leave the title empty to hide the card.', 'pazhamei-core' ) . '</small>'
			. ManageUi::field( 'story_title', __( 'Title', 'pazhamei-core' ), '<input type="text" name="story_title" maxlength="80" value="' . esc_attr( (string) Settings::get( 'story_title' ) ) . '">' ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped here.
			. ManageUi::field( 'story_text', __( 'Short text (a line or two)', 'pazhamei-core' ), '<input type="text" name="story_text" maxlength="160" value="' . esc_attr( (string) Settings::get( 'story_text' ) ) . '">' ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped here.
			. ManageUi::field( 'story_link', __( 'Link for "Read the story" (empty means no link)', 'pazhamei-core' ), '<input type="url" name="story_link" value="' . esc_attr( (string) Settings::get( 'story_link' ) ) . '">' ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped here.
			. '<div class="pz-m-field"><span>' . esc_html__( 'Picture', 'pazhamei-core' ) . '</span>' . ManageUi::photo( 'story_image_id', (int) Settings::get( 'story_image_id' ) ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built and escaped in ManageUi.
		?>
		<section class="pz-m-card">
			<h2><?php esc_html_e( 'Sharing and story', 'pazhamei-core' ); ?></h2>
			<?php echo ManageUi::form( 'manage/settings', 'sharing', $pz_fields, __( 'Save sharing and story', 'pazhamei-core' ), array( 'class' => 'pz-m-form--wide' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built and escaped above. ?>
		</section>

	<?php elseif ( 'holidays' === $pz_tab ) : ?>
		<?php
		$pz_preview  = '' !== $pz_hdate ? HolidayImpact::preview( $pz_engine, $pz_hdate ) : null;
		$pz_upcoming = $pz_engine->stores->holidays->list_from( $pz_engine->today() );
		?>
		<section class="pz-m-card">
			<h2><?php esc_html_e( 'Holidays', 'pazhamei-core' ); ?></h2>
			<p class="pz-m-intro"><?php esc_html_e( 'Days the kitchen is closed (Sundays are always closed). Adding a holiday moves every affected customer\'s end date by one service day and emails them.', 'pazhamei-core' ); ?></p>
			<form class="pz-m-search" method="get" action="<?php echo esc_url( $pz_base ); ?>">
				<input type="hidden" name="tab" value="holidays">
				<input type="date" name="date" value="<?php echo esc_attr( $pz_hdate ); ?>" required aria-label="<?php esc_attr_e( 'Date', 'pazhamei-core' ); ?>">
				<input type="text" name="label" value="<?php echo esc_attr( $pz_hlabel ); ?>" placeholder="<?php esc_attr_e( 'Name, e.g. Pongal', 'pazhamei-core' ); ?>" maxlength="100" aria-label="<?php esc_attr_e( 'Name', 'pazhamei-core' ); ?>">
				<button type="submit" class="pz-m-btn"><?php esc_html_e( 'Preview the impact', 'pazhamei-core' ); ?></button>
			</form>
			<?php if ( $pz_preview ) : ?>
				<ul class="pz-m-alerts"><li class="is-warn">
					<?php if ( ! $pz_preview['valid'] ) : ?>
						<?php echo esc_html( $pz_preview['error'] ); ?>
					<?php else : ?>
						<strong><?php echo esc_html( Dates::weekday_name( $pz_hdate ) . ' ' . Dates::display( $pz_hdate ) ); ?>:</strong> <?php echo esc_html( $pz_preview['message'] ); ?>
						<?php echo $pz_preview['sunday'] ? ' ' . esc_html__( 'This is a Sunday: the kitchen is closed anyway, so nobody is affected.', 'pazhamei-core' ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped here. ?>
						<?php echo $pz_preview['already_holiday'] ? ' ' . esc_html__( 'This date is already a holiday.', 'pazhamei-core' ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped here. ?>
					<?php endif; ?>
				</li></ul>
				<?php if ( $pz_preview['valid'] && ! $pz_preview['already_holiday'] && ! $pz_preview['sunday'] ) : ?>
					<?php
					$pz_add = '<input type="hidden" name="date" value="' . esc_attr( $pz_hdate ) . '"><input type="hidden" name="label" value="' . esc_attr( $pz_hlabel ) . '">'
						. ( $pz_preview['locked'] ? '<label class="pz-m-field"><span><input type="checkbox" name="confirm_locked" value="1" required> ' . esc_html__( 'This date is already locked. Cancel its locked lunches and their kitchen orders, give the meals back and move every end date.', 'pazhamei-core' ) . '</span></label>' : '' );
					echo ManageUi::form( 'manage/settings', 'holiday_add', $pz_add, __( 'Save the holiday', 'pazhamei-core' ), array( 'class' => 'pz-m-form--wide', 'confirm' => __( 'Save this holiday? Customers will be emailed.', 'pazhamei-core' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built and escaped above.
					?>
				<?php endif; ?>
			<?php endif; ?>
		</section>
		<section class="pz-m-card">
			<h2><?php esc_html_e( 'Upcoming holidays', 'pazhamei-core' ); ?></h2>
			<?php if ( ! $pz_upcoming ) : ?>
				<p class="pz-m-empty"><?php esc_html_e( 'No upcoming holidays.', 'pazhamei-core' ); ?></p>
			<?php else : ?>
				<ul class="pz-m-people">
					<?php foreach ( $pz_upcoming as $pz_holiday ) : ?>
						<li class="pz-m-person">
							<div><strong><?php echo esc_html( Dates::weekday_name( $pz_holiday['holiday_date'] ) . ' ' . Dates::display( $pz_holiday['holiday_date'] ) ); ?></strong></div>
							<div><?php echo esc_html( $pz_holiday['label'] ); ?></div>
							<div>
								<?php if ( $pz_engine->is_locked( $pz_holiday['holiday_date'] ) ) : ?>
									<small><?php esc_html_e( 'Locked: cannot be removed', 'pazhamei-core' ); ?></small>
								<?php else : ?>
									<?php echo ManageUi::form( 'manage/settings', 'holiday_remove', '<input type="hidden" name="date" value="' . esc_attr( $pz_holiday['holiday_date'] ) . '">', __( 'Remove', 'pazhamei-core' ), array( 'class' => 'pz-m-form--inline', 'confirm' => __( 'Remove this holiday? End dates move back.', 'pazhamei-core' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built and escaped in ManageUi. ?>
								<?php endif; ?>
							</div>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
		</section>

	<?php elseif ( 'pages' === $pz_tab ) : ?>
		<section class="pz-m-card">
			<h2><?php esc_html_e( 'Edit a page', 'pazhamei-core' ); ?></h2>
			<p class="pz-m-intro"><?php esc_html_e( 'These open the WordPress block editor (administrators only).', 'pazhamei-core' ); ?></p>
			<ul class="pz-m-people">
				<?php
				foreach ( array( 'home' => 'Home', 'plans' => 'Plans', 'about-us' => 'Our story', 'contact' => 'Contact us', 'faq' => 'FAQ', 'terms' => 'Terms and conditions', 'privacy-policy' => 'Privacy policy', 'refund-policy' => 'Refund and cancellation policy', 'delivery-policy' => 'Delivery policy' ) as $pz_path => $pz_name ) :
					$pz_page = get_page_by_path( $pz_path, OBJECT, 'page' );
					if ( ! $pz_page ) {
						continue;
					}
					?>
					<li class="pz-m-person">
						<div><strong><?php echo esc_html( $pz_name ); ?></strong></div>
						<div><a href="<?php echo esc_url( get_permalink( $pz_page ) ); ?>"><?php esc_html_e( 'View', 'pazhamei-core' ); ?></a></div>
						<div><a class="pz-m-link-btn" href="<?php echo esc_url( get_edit_post_link( $pz_page->ID, 'raw' ) ); ?>"><?php esc_html_e( 'Edit page', 'pazhamei-core' ); ?></a></div>
					</li>
				<?php endforeach; ?>
			</ul>
		</section>
	<?php endif; ?>
</div>
