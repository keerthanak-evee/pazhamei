<?php
/**
 * SettingsPage: "Pazhamei → Settings" in wp-admin (the owner only).
 *
 * - cutoff time, "auto-mark delivered", delivery pincodes;
 * - the reminder numbers from Phase 6;
 * - "Run lock now" (safe to rerun: it only locks what is still unlocked);
 * - when each scheduled job last ran, with a red warning if the lock job has
 *   not run in the last 24 hours;
 * - a link to Plans & Prices, where the trial switch stays.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Admin;

use Pazhamei\Domain\Dates;
use Pazhamei\Domain\MenuRotation;
use Pazhamei\Domain\Plans;
use DateTimeImmutable;
use Pazhamei\Cron\JobStatus;
use Pazhamei\Cron\Scheduler;
use Pazhamei\Domain\Actor;
use Pazhamei\Domain\SiteInfo;
use Pazhamei\Services\Engine;
use Pazhamei\Settings;
use Throwable;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Settings screen.
 */
final class SettingsPage {

	/** Page slug. */
	public const SLUG = 'pazhamei-settings';

	/** admin-post.php actions. */
	private const SAVE = 'pz_settings_save';
	private const LOCK = 'pz_run_lock_now';

	/**
	 * Add the hooks.
	 */
	public static function register(): void {
		add_action( 'admin_menu', array( self::class, 'menu' ), 24 );
		add_action( 'admin_post_' . self::SAVE, array( self::class, 'save' ) );
		add_action( 'admin_post_' . self::LOCK, array( self::class, 'run_lock' ) );
	}

	/**
	 * Submenu item.
	 */
	public static function menu(): void {
		if ( AdminUi::allowed() ) {
			add_submenu_page( EnquiriesPage::SLUG, 'Settings', 'Settings', AdminUi::CAP, self::SLUG, array( self::class, 'render' ) );
		}
	}

	/**
	 * Save the settings, after checking every value.
	 */
	public static function save(): void {
		AdminUi::require_access();
		check_admin_referer( self::SAVE );

		$cutoff = AdminUi::post( 'cutoff_time' );
		if ( ! preg_match( '/^([01]\d|2[0-3]):[0-5]\d$/', $cutoff ) ) {
			AdminUi::back( self::SLUG, array(), '', 'The cutoff time must look like 20:00.' );
		}
		$meals  = (int) AdminUi::post( 'renewal_reminder_meals' );
		$max_lunches = (int) AdminUi::post( 'max_lunches_per_order' );
		$start_days  = (int) AdminUi::post( 'start_max_days' );
		if ( $max_lunches < 1 || $max_lunches > Plans::MAX_QUANTITY || $start_days < 1 || $start_days > 90 ) {
			AdminUi::back( self::SLUG, array(), '', 'Orders: lunches per order must be 1 to ' . Plans::MAX_QUANTITY . ', and the latest start 1 to 90 days ahead.' );
		}
		$first  = (int) AdminUi::post( 'paused_first_days' );
		$repeat = (int) AdminUi::post( 'paused_repeat_days' );
		if ( $meals < 1 || $meals > 10 || $first < 1 || $first > 365 || $repeat < 1 || $repeat > 365 ) {
			AdminUi::back( self::SLUG, array(), '', 'The reminder numbers must be whole numbers: meals left 1 to 10, days 1 to 365.' );
		}

		$rotation = (int) AdminUi::post( 'menu_rotation_weeks' );
		$anchor   = AdminUi::post( 'menu_rotation_anchor' );
		if ( $rotation < MenuRotation::MIN_WEEKS || $rotation > MenuRotation::MAX_WEEKS || ! Dates::is_valid( $anchor ) ) {
			AdminUi::back( self::SLUG, array(), '', 'Menu rotation: pick 1 to 4 weeks and a start date.' );
		}

		// Contact details: each is optional; SiteInfo hides anything empty or invalid.
		$site = array();
		foreach ( SiteInfo::KEYS as $key ) {
			$site[ $key ] = sanitize_text_field( AdminUi::post( $key ) );
		}
		$site['support_email']  = sanitize_email( $site['support_email'] );
		$site['instagram_url']  = esc_url_raw( $site['instagram_url'], array( 'https', 'http' ) );
		$site['facebook_url']   = esc_url_raw( $site['facebook_url'], array( 'https', 'http' ) );
		$site['maps_url']       = esc_url_raw( $site['maps_url'], array( 'https', 'http' ) );
		$site['grievance_email'] = sanitize_email( $site['grievance_email'] );
		$clean                  = SiteInfo::from( $site );
		foreach ( array( 'phone', 'whatsapp', 'support_hours', 'fssai', 'instagram_url', 'facebook_url', 'maps_url', 'grievance_name', 'grievance_designation', 'grievance_email' ) as $key ) {
			if ( '' !== $site[ $key ] && '' === $clean[ $key ] ) {
				AdminUi::back( self::SLUG, array(), '', 'Contact details: "' . $site[ $key ] . '" doesn’t look right. Phone numbers need 10 digits (or +91 and 10 digits); WhatsApp takes a number or a https://wa.me/… link; other links must start with https://; emails must be valid; text at most 100 characters.' );
			}
		}
		$share_image = absint( AdminUi::post( 'share_image_id' ) );
		if ( $share_image && ! wp_attachment_is_image( $share_image ) ) {
			AdminUi::back( self::SLUG, array(), '', 'Share image: that Media Library ID is not an image.' );
		}
		foreach ( $site as $key => $value ) {
			Settings::set( $key, $value );
		}
		Settings::set( 'share_image_id', $share_image );

		$menu_pdf = absint( AdminUi::post( 'menu_pdf_id' ) );
		if ( $menu_pdf && 'application/pdf' !== get_post_mime_type( $menu_pdf ) ) {
			AdminUi::back( self::SLUG, array(), '', 'Menu PDF: that Media Library ID is not a PDF file.' );
		}
		Settings::set( 'menu_pdf_id', $menu_pdf );
		Settings::set( 'serving_sizes', mb_substr( AdminUi::post( 'serving_sizes' ), 0, 600 ) );

		// Kitchen story card on the customer Dashboard (an empty title hides it).
		$story_image = absint( AdminUi::post( 'story_image_id' ) );
		Settings::set( 'story_title', mb_substr( sanitize_text_field( AdminUi::post( 'story_title' ) ), 0, 80 ) );
		Settings::set( 'story_text', mb_substr( sanitize_text_field( AdminUi::post( 'story_text' ) ), 0, 160 ) );
		Settings::set( 'story_link', esc_url_raw( AdminUi::post( 'story_link' ), array( 'https', 'http' ) ) );
		Settings::set( 'story_image_id', $story_image && wp_attachment_is_image( $story_image ) ? $story_image : 0 );

		Settings::set( 'store_open', '' !== AdminUi::post( 'store_open' ) );
		Settings::set( 'cutoff_time', $cutoff );
		Settings::set( 'auto_mark_delivered', '' !== AdminUi::post( 'auto_mark_delivered' ) );
		Settings::set( 'renewal_reminder_meals', $meals );
		Settings::set( 'max_lunches_per_order', $max_lunches );
		Settings::set( 'start_max_days', $start_days );
		Settings::set( 'paused_first_days', $first );
		Settings::set( 'paused_repeat_days', $repeat );
		Settings::set( 'menu_rotation_weeks', $rotation );
		Settings::set( 'menu_rotation_anchor', $anchor );
		AdminUi::back( self::SLUG, array(), 'Settings saved.' );
	}

	/**
	 * Run the lock job now. Safe to rerun.
	 */
	public static function run_lock(): void {
		AdminUi::require_access();
		check_admin_referer( self::LOCK );

		try {
			JobStatus::run( Scheduler::LOCK_HOOK, static fn() => Engine::live()->lock_job()->run( Actor::cli( get_current_user_id() ) ) );
		} catch ( Throwable $error ) {
			AdminUi::back( self::SLUG, array(), '', 'The lock job failed: ' . $error->getMessage() );
		}
		AdminUi::back( self::SLUG, array(), 'The lock job ran. Running it again is safe: it only locks what is still unlocked.' );
	}

	/**
	 * Draw the screen.
	 */
	public static function render(): void {
		AdminUi::require_access();
		$runs     = JobStatus::all();
		$now      = new DateTimeImmutable( 'now', wp_timezone() );
		$lock_old = JobStatus::is_stale( $runs[ Scheduler::LOCK_HOOK ]['at'] ?? null, $now );
		$names    = array(
			Scheduler::LOCK_HOOK   => 'Lock tomorrow (creates the kitchen orders)',
			Scheduler::CLOSE_HOOK  => 'Close the day (23:30)',
			Scheduler::STATUS_HOOK => 'Pack status (00:10)',
			Scheduler::EVENING_HOOK => 'Reminders: tomorrow’s lunch (18:00)',
			Scheduler::MORNING_HOOK => 'Reminders: renewal (09:00)',
			Scheduler::SUMMARY_HOOK => 'Kitchen summary email (20:05)',
			Scheduler::DRAFTS_HOOK  => 'Draft menus for the next 2 weeks (Saturdays)',
		);
		foreach ( Scheduler::jobs() as $hook => $time ) {
			$names[ $hook ] = $names[ $hook ] ?? $hook;
		}
		?>
		<div class="wrap">
			<h1>Settings</h1>
			<?php AdminUi::notices(); ?>

			<?php if ( $lock_old ) : ?>
				<div class="notice notice-error"><p><strong style="color:#b32d2e">The lock job has not run in the last 24 hours.</strong> The kitchen may have no orders for tomorrow. Press "Run lock now" below, then check that WordPress cron is running.</p></div>
			<?php endif; ?>

			<?php AdminUi::form_open( self::SAVE ); ?>
				<table class="form-table"><tbody>
					<tr><th>Store open</th><td><label><input type="checkbox" name="store_open" value="1" <?php checked( (bool) Settings::get( 'store_open' ) ); ?>> Customers can buy plans.</label><p class="description"><strong>Leave this off until go-live.</strong> While it is off, Buy shows "Opening soon" and the cart and checkout are closed to everyone except administrators (you can still test the whole flow). Registration and sign-in still work.</p></td></tr>
					<tr><th><label for="pz-cutoff">Cutoff time (IST)</label></th><td><input type="text" id="pz-cutoff" name="cutoff_time" value="<?php echo esc_attr( (string) Settings::get( 'cutoff_time' ) ); ?>" size="6"> <span class="description">Changes for a day close at this time on the day before.</span></td></tr>
					<tr><th>Auto-mark delivered</th><td><label><input type="checkbox" name="auto_mark_delivered" value="1" <?php checked( (bool) Settings::get( 'auto_mark_delivered' ) ); ?>> At 23:30, lunches the kitchen has not marked close as “Unconfirmed”: they count as served, and the customer is not told “Delivered”.</label></td></tr>
					<tr><th>Delivery areas</th><td><a href="<?php echo esc_url( AdminUi::url( DeliveryAreasPage::SLUG ) ); ?>">Pazhamei → Delivery areas</a><p class="description">Pincodes we deliver to, with each area's delivery charge per day.</p></td></tr>
					<tr><th><label for="pz-max-lunches">Lunches per order</label></th><td>At most <input type="number" min="1" max="<?php echo esc_attr( (string) Plans::MAX_QUANTITY ); ?>" id="pz-max-lunches" name="max_lunches_per_order" value="<?php echo esc_attr( (string) Settings::max_lunches() ); ?>" size="3"> lunches a day in one order (any mix of Veg, Non-Veg and Mixed). The trial is always 1.</td></tr>
					<tr><th><label for="pz-start-days">Latest start date</label></th><td><input type="number" min="1" max="90" id="pz-start-days" name="start_max_days" value="<?php echo esc_attr( (string) Settings::start_max_days() ); ?>" size="3"> days from today.</td></tr>
					<tr><th><label for="pz-meals">Renewal reminder</label></th><td>Send when <input type="number" min="1" max="10" id="pz-meals" name="renewal_reminder_meals" value="<?php echo esc_attr( (string) Settings::get( 'renewal_reminder_meals' ) ); ?>" size="3"> meals are left (09:00 IST).</td></tr>
					<tr><th>Paused-a-while reminder</th><td>First after <input type="number" min="1" max="365" name="paused_first_days" value="<?php echo esc_attr( (string) Settings::get( 'paused_first_days' ) ); ?>"> days paused, then every <input type="number" min="1" max="365" name="paused_repeat_days" value="<?php echo esc_attr( (string) Settings::get( 'paused_repeat_days' ) ); ?>"> days.</td></tr>
					<tr><th><label for="pz-rotation">Menu rotation</label></th><td>
						<select id="pz-rotation" name="menu_rotation_weeks">
							<?php for ( $w = MenuRotation::MIN_WEEKS; $w <= MenuRotation::MAX_WEEKS; $w++ ) : ?>
								<option value="<?php echo esc_attr( (string) $w ); ?>" <?php selected( MenuRotation::clamp_weeks( Settings::get( 'menu_rotation_weeks' ) ), $w ); ?>><?php echo esc_html( 1 === $w ? '1 week (the same menu every week)' : $w . ' weeks' ); ?></option>
							<?php endfor; ?>
						</select>
						starting the week of <input type="date" name="menu_rotation_anchor" value="<?php echo esc_attr( (string) Settings::get( 'menu_rotation_anchor' ) ); ?>" aria-label="Rotation start date">
						<p class="description">The week holding this date is week 1 of the <a href="<?php echo esc_url( AdminUi::url( MenuTemplatePage::SLUG ) ); ?>">weekly menu</a>; then week 2, and so on, starting again after the last week.</p>
					</td></tr>
					<tr><th>Trial</th><td>The trial on/off switch and prices are on <a href="<?php echo esc_url( AdminUi::url( PlansPricesPage::SLUG ) ); ?>">Plans &amp; Prices</a>.</td></tr>
				</tbody></table>

				<h2>Contact details and sharing</h2>
				<p>Shown in the footer, the header, the Home page, the FAQ and the emails. <strong>Leave a box empty to hide that item.</strong></p>
				<?php
				$pz_text = static function ( string $key, string $label, string $hint, string $type = 'text' ): void {
					?>
					<tr><th><label for="pz-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></label></th><td><input type="<?php echo esc_attr( $type ); ?>" class="regular-text" id="pz-<?php echo esc_attr( $key ); ?>" name="<?php echo esc_attr( $key ); ?>" value="<?php echo esc_attr( (string) Settings::get( $key ) ); ?>"><p class="description"><?php echo esc_html( $hint ); ?></p></td></tr>
					<?php
				};
				?>
				<table class="form-table"><tbody>
					<?php
					$pz_text( 'delivery_window', 'Delivery window', 'e.g. by 11:30 AM. Pages read "Monday to Saturday, by 11:30 AM". Empty = ' . SiteInfo::DEFAULT_WINDOW . '.' );
					$pz_text( 'support_email', 'Support email', 'Footer, emails, policies, and the From / Reply-To of site emails. Empty = ' . SiteInfo::DEFAULT_EMAIL . '.', 'email' );
					$pz_text( 'phone', 'Phone', 'e.g. 98842 10108. Footer, About Us, FAQ, policies and the call icon on phones.' );
					$pz_text( 'whatsapp', 'WhatsApp', 'The WhatsApp number with the country code, e.g. 919884210108 (a chat link https://wa.me/… also works, but can\'t carry the message below). Footer, Contact us and the floating WhatsApp button.' );
					$pz_text( 'whatsapp_message', 'WhatsApp message', 'Already typed in when a visitor opens a WhatsApp chat from the site (at most 100 characters). Empty = "' . SiteInfo::WHATSAPP_MESSAGE . '"' );
					$pz_text( 'support_hours', 'Support hours', 'e.g. 8:00 AM to 6:00 PM. About Us and the FAQ.' );
					$pz_text( 'fssai', 'FSSAI licence number', 'Shown as "FSSAI Lic. No. …" in the footer.' );
					$pz_text( 'instagram_url', 'Instagram URL', 'https://www.instagram.com/…', 'url' );
					$pz_text( 'facebook_url', 'Facebook URL', 'https://www.facebook.com/…', 'url' );
					$pz_text( 'maps_url', 'Google Maps link', 'Link to the registered office on Google Maps (never the kitchen). About Us and the Delivery Policy.', 'url' );
					?>
					<tr><th colspan="2"><h3 style="margin:0">Grievance officer</h3><p class="description" style="font-weight:normal">Shown on the Terms and the Privacy Policy only when all three boxes are filled.</p></th></tr>
					<?php
					$pz_text( 'grievance_name', 'Name', 'The person who handles complaints.' );
					$pz_text( 'grievance_designation', 'Designation', 'e.g. Director.' );
					$pz_text( 'grievance_email', 'Email', 'Where complaints go.', 'email' );
					$pz_text( 'share_description', 'Share description', 'The text under the link when someone shares the site. Empty = "' . SiteInfo::DEFAULT_DESCRIPTION . '"' );
					$pz_image = (int) Settings::get( 'share_image_id' );
					?>
					<?php
					$pz_pdf = (int) Settings::get( 'menu_pdf_id' );
					?>
					<tr><th colspan="2"><h3 style="margin:0">Meals page (signed-in customers)</h3><p class="description" style="font-weight:normal">Both are optional: leave empty to hide the item.</p></th></tr>
					<tr><th><label for="pz-serving_sizes">Serving sizes</label></th><td><textarea id="pz-serving_sizes" name="serving_sizes" rows="4" class="large-text" maxlength="600"><?php echo esc_textarea( (string) Settings::get( 'serving_sizes' ) ); ?></textarea><p class="description">The text in the "Serving sizes" popover next to each day’s lunch, e.g. the grams in each compartment. At most 600 characters.</p></td></tr>
					<tr><th><label for="pz-menu_pdf_id">Menu PDF (Media Library ID)</label></th><td><input type="number" min="0" id="pz-menu_pdf_id" name="menu_pdf_id" value="<?php echo esc_attr( $pz_pdf ? (string) $pz_pdf : '' ); ?>"> <?php echo $pz_pdf ? esc_html( basename( (string) get_attached_file( $pz_pdf ) ) ) : ''; ?><p class="description">The "All weeks (PDF)" download. Upload the PDF in Media → Add New, open it, and put the ID from the address bar here.</p></td></tr>
					<tr><th colspan="2"><h3 style="margin:0">Kitchen story (customer Dashboard)</h3><p class="description" style="font-weight:normal">A small card on every customer’s Dashboard. Leave the title empty to hide the card.</p></th></tr>
					<tr><th><label for="pz-story_title">Title</label></th><td><input type="text" class="regular-text" id="pz-story_title" name="story_title" maxlength="80" value="<?php echo esc_attr( (string) Settings::get( 'story_title' ) ); ?>"></td></tr>
					<tr><th><label for="pz-story_text">Short text</label></th><td><input type="text" class="large-text" id="pz-story_text" name="story_text" maxlength="160" value="<?php echo esc_attr( (string) Settings::get( 'story_text' ) ); ?>"><p class="description">One or two lines, at most 160 characters.</p></td></tr>
					<tr><th><label for="pz-story_link">Link</label></th><td><input type="url" class="regular-text" id="pz-story_link" name="story_link" value="<?php echo esc_attr( (string) Settings::get( 'story_link' ) ); ?>"><p class="description">Where "Read the story" goes (a page of this site, or any https:// address). Empty = no link.</p></td></tr>
					<tr><th>Picture</th><td><?php AdminUi::photo_field( 'story_image_id', (int) Settings::get( 'story_image_id' ), 96 ); ?></td></tr>
					<tr><th><label for="pz-share_image_id">Share image (Media Library ID)</label></th><td><input type="number" min="0" id="pz-share_image_id" name="share_image_id" value="<?php echo esc_attr( $pz_image ? (string) $pz_image : '' ); ?>"> <?php echo $pz_image ? wp_get_attachment_image( $pz_image, array( 80, 80 ) ) : ''; ?><p class="description">The picture shown when someone shares a link (open the image in Media → Library; the ID is in the address bar). Empty = the Home hero photo.</p></td></tr>
				</tbody></table>
				<?php submit_button( 'Save settings' ); ?>
			</form>

			<h2>Scheduled jobs</h2>
			<table class="widefat striped" style="max-width:820px">
				<thead><tr><th>Job</th><th>Runs at (IST)</th><th>Last run</th><th>Result</th></tr></thead>
				<tbody>
				<?php foreach ( $names as $hook => $label ) : ?>
					<?php $run = $runs[ $hook ] ?? null; ?>
					<tr>
						<td><?php echo esc_html( $label ); ?></td>
						<td><?php echo esc_html( Scheduler::jobs()[ $hook ] ?? ( isset( Scheduler::weekly_jobs()[ $hook ] ) ? 'Sat ' . Scheduler::weekly_jobs()[ $hook ][1] : '—' ) ); ?></td>
						<td><?php echo esc_html( $run ? $run['at'] : 'Never' ); ?></td>
						<td><?php echo esc_html( $run ? ( $run['ok'] ? 'OK' : 'Failed: ' . $run['note'] ) : '—' ); ?></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>

			<h2>Run the lock job now</h2>
			<p>Use it if the server was down at the cutoff. It locks tomorrow's lunches and creates their kitchen orders. Running it again changes nothing that is already done.</p>
			<?php AdminUi::form_open( self::LOCK ); ?><button class="button button-primary">Run lock now</button></form>
		</div>
		<?php
	}
}
