<?php
/**
 * DeliveryAreasPage: "Pazhamei → Delivery areas" in wp-admin (the owner only).
 *
 * The pincodes we deliver to: area name, delivery charge per day (₹, can be
 * 0) and active yes/no. Add or edit one area, turn an area off or on, and
 * import or export the list as CSV. Areas are never deleted, because old
 * orders name them; turn them off instead.
 *
 * Temporary screen: it moves into the /manage portal later, so every rule
 * lives in Services\DeliveryAreaService and Domain\DeliveryAreas.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Admin;

use Pazhamei\Domain\Money;
use Pazhamei\Services\DeliveryAreaService;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Delivery areas screen.
 */
final class DeliveryAreasPage {

	/** Page slug. */
	public const SLUG = 'pazhamei-delivery-areas';

	/** admin-post.php actions. */
	private const SAVE   = 'pz_area_save';
	private const TOGGLE = 'pz_area_toggle';
	private const IMPORT = 'pz_area_import';
	private const EXPORT = 'pz_area_export';

	/**
	 * Add the hooks.
	 */
	public static function register(): void {
		add_action( 'admin_menu', array( self::class, 'menu' ), 24 );
		add_action( 'admin_post_' . self::SAVE, array( self::class, 'save' ) );
		add_action( 'admin_post_' . self::TOGGLE, array( self::class, 'toggle' ) );
		add_action( 'admin_post_' . self::IMPORT, array( self::class, 'import' ) );
		add_action( 'admin_post_' . self::EXPORT, array( self::class, 'export' ) );
	}

	/**
	 * Submenu item.
	 */
	public static function menu(): void {
		if ( AdminUi::allowed() ) {
			add_submenu_page( EnquiriesPage::SLUG, 'Delivery areas', 'Delivery areas', AdminUi::CAP, self::SLUG, array( self::class, 'render' ) );
		}
	}

	/**
	 * Add or change one area.
	 */
	public static function save(): void {
		AdminUi::require_access();
		check_admin_referer( self::SAVE );

		$input  = array(
			'pincode'        => AdminUi::post( 'pincode' ),
			'area'           => AdminUi::post( 'area' ),
			'charge_per_day' => AdminUi::post( 'charge_per_day' ),
			'active'         => '' !== AdminUi::post( 'active' ) ? '1' : '0',
		);
		$result = DeliveryAreaService::save( $input );
		if ( $result['errors'] ) {
			AdminUi::back( self::SLUG, $input + array( 'edit' => '1' ), '', implode( ' ', $result['errors'] ) );
		}
		AdminUi::back( self::SLUG, array(), 'Pincode ' . $input['pincode'] . ' ' . $result['result'] . '.' );
	}

	/**
	 * Turn an area off or on.
	 */
	public static function toggle(): void {
		AdminUi::require_access();
		check_admin_referer( self::TOGGLE );

		$pincode = AdminUi::post( 'pincode' );
		$on      = '1' === AdminUi::post( 'active' );
		DeliveryAreaService::set_active( $pincode, $on );
		AdminUi::back( self::SLUG, array(), 'Pincode ' . $pincode . ' is now ' . ( $on ? 'active' : 'off (not served)' ) . '.' );
	}

	/**
	 * Import a CSV file.
	 */
	public static function import(): void {
		AdminUi::require_access();
		check_admin_referer( self::IMPORT );

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- A temporary upload, read as text and checked line by line.
		$file = $_FILES['csv'] ?? null;
		if ( ! is_array( $file ) || UPLOAD_ERR_OK !== ( $file['error'] ?? UPLOAD_ERR_NO_FILE ) || ! is_uploaded_file( (string) $file['tmp_name'] ) ) {
			AdminUi::back( self::SLUG, array(), '', 'Please choose a CSV file to import.' );
		}
		if ( (int) $file['size'] > 512 * 1024 ) {
			AdminUi::back( self::SLUG, array(), '', 'That file is too big (at most 512 KB).' );
		}
		$report = DeliveryAreaService::import_csv( (string) file_get_contents( (string) $file['tmp_name'] ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Uploaded temp file.
		$ok     = sprintf( 'Import: %d added, %d updated.', $report['added'], $report['updated'] );
		AdminUi::back( self::SLUG, array(), $ok, $report['errors'] ? 'Skipped: ' . implode( ' ', array_slice( $report['errors'], 0, 10 ) ) : '' );
	}

	/**
	 * Download the list as CSV.
	 */
	public static function export(): void {
		AdminUi::require_access();
		check_admin_referer( self::EXPORT );

		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="pazhamei-delivery-areas.csv"' );
		echo DeliveryAreaService::export_csv(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSV download, not HTML.
		exit;
	}

	/**
	 * Draw the screen.
	 */
	public static function render(): void {
		AdminUi::require_access();
		$areas   = DeliveryAreaService::all();
		$editing = '' !== AdminUi::get( 'edit' );
		$form    = array(
			'pincode'        => AdminUi::get( 'pincode' ),
			'area'           => AdminUi::get( 'area' ),
			'charge_per_day' => AdminUi::get( 'charge_per_day' ),
			'active'         => $editing ? AdminUi::get( 'active' ) : '1',
		);
		?>
		<div class="wrap">
			<h1>Delivery areas</h1>
			<?php AdminUi::notices(); ?>
			<p>The pincodes we deliver to. Checkout accepts only <strong>active</strong> pincodes here. The delivery charge is charged once per day per order, however many lunches arrive together: <em>charge per day × plan days</em> (Trial 1, 6-day 6, 26-day 26). Customers see it only at checkout; the public pincode checker only says "Yes, we deliver to &lt;area&gt;" or "Not yet".</p>
			<?php if ( ! $areas ) : ?>
				<div class="notice notice-warning inline"><p><strong>No delivery areas yet.</strong> Checkout refuses every pincode until you add one. Sign-up and the profile accept any pincode while this list is empty, and the public pincode checker stays hidden.</p></div>
			<?php endif; ?>

			<h2 id="pz-area-form"><?php echo $editing ? 'Edit an area' : 'Add an area'; ?></h2>
			<?php AdminUi::form_open( self::SAVE ); ?>
				<table class="form-table"><tbody>
					<tr><th><label for="pz-area-pin">Pincode</label></th><td><input id="pz-area-pin" name="pincode" type="text" inputmode="numeric" pattern="[1-9][0-9]{5}" maxlength="6" size="8" required value="<?php echo esc_attr( $form['pincode'] ); ?>"> <span class="description">Saving a pincode that is already in the list updates it.</span></td></tr>
					<tr><th><label for="pz-area-name">Area name</label></th><td><input id="pz-area-name" name="area" type="text" maxlength="100" size="30" required value="<?php echo esc_attr( $form['area'] ); ?>" placeholder="e.g. Porur"></td></tr>
					<tr><th><label for="pz-area-charge">Delivery charge per day (₹)</label></th><td><input id="pz-area-charge" name="charge_per_day" type="number" min="0" max="1000" step="1" size="6" required value="<?php echo esc_attr( '' === $form['charge_per_day'] ? '0' : $form['charge_per_day'] ); ?>"> <span class="description">Whole rupees; 0 for free delivery.</span></td></tr>
					<tr><th>Active</th><td><label><input type="checkbox" name="active" value="1" <?php checked( '1' === $form['active'] ); ?>> We deliver here now.</label></td></tr>
				</tbody></table>
				<button class="button button-primary">Save area</button>
				<?php if ( $editing ) : ?>
					<a class="button" href="<?php echo esc_url( AdminUi::url( self::SLUG ) ); ?>">Cancel</a>
				<?php endif; ?>
			</form>

			<h2>Areas (<?php echo esc_html( (string) count( $areas ) ); ?>)</h2>
			<table class="widefat striped" style="max-width:860px">
				<thead><tr><th>Pincode</th><th>Area</th><th>Charge per day</th><th>6-day / 26-day</th><th>Status</th><th></th></tr></thead>
				<tbody>
				<?php foreach ( $areas as $area ) : ?>
					<tr>
						<td><?php echo esc_html( $area['pincode'] ); ?></td>
						<td><?php echo esc_html( $area['area'] ); ?></td>
						<td><?php echo esc_html( Money::rupees( $area['charge_per_day'] ) ); ?></td>
						<td><?php echo esc_html( Money::rupees( $area['charge_per_day'] * 6 ) . ' / ' . Money::rupees( $area['charge_per_day'] * 26 ) ); ?></td>
						<td><?php echo $area['active'] ? '<strong>Active</strong>' : 'Off'; ?></td>
						<td>
							<a class="button" href="<?php echo esc_url( AdminUi::url( self::SLUG, array( 'edit' => '1', 'pincode' => $area['pincode'], 'area' => $area['area'], 'charge_per_day' => (string) $area['charge_per_day'], 'active' => (string) $area['active'] ) ) . '#pz-area-form' ); ?>">Edit</a>
							<?php AdminUi::form_open( self::TOGGLE, array( 'pincode' => $area['pincode'], 'active' => $area['active'] ? '0' : '1' ), 'pz-inline' ); ?>
								<button class="button"><?php echo $area['active'] ? 'Turn off' : 'Turn on'; ?></button>
							</form>
						</td>
					</tr>
				<?php endforeach; ?>
				<?php if ( ! $areas ) : ?>
					<tr><td colspan="6">No areas yet.</td></tr>
				<?php endif; ?>
				</tbody>
			</table>

			<h2>Import or export (CSV)</h2>
			<p>Columns: <code>pincode,area,charge_per_day,active</code> (active = yes or no). Importing adds new pincodes and updates existing ones; lines with mistakes are skipped and listed. Nothing is deleted.</p>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data" style="margin-bottom:12px">
				<input type="hidden" name="action" value="<?php echo esc_attr( self::IMPORT ); ?>">
				<?php wp_nonce_field( self::IMPORT ); ?>
				<input type="file" name="csv" accept=".csv,text/csv" required>
				<button class="button">Import CSV</button>
			</form>
			<?php AdminUi::form_open( self::EXPORT ); ?><button class="button">Export CSV</button></form>
		</div>
		<style>.pz-inline{display:inline}</style>
		<?php
	}
}
