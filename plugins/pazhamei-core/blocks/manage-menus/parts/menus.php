<?php
/**
 * Dated menus tab: this week and the next three, with publish / unpublish for a
 * day or a whole week, "Generate drafts", and a form to edit one day's menu
 * (?date=&type=). Customers see published menus only.
 *
 * Variables: $pz_engine, $pz_base, $pz_gaps.
 *
 * @package Pazhamei
 */

use Pazhamei\Cron\JobStatus;
use Pazhamei\Cron\Scheduler;
use Pazhamei\Domain\Dates;
use Pazhamei\Domain\MealSlots;
use Pazhamei\Domain\MenuBoard;
use Pazhamei\Domain\MenuRotation;
use Pazhamei\Domain\Plans;
use Pazhamei\Manage\ManageUi;
use Pazhamei\Repositories\MenuRepository;
use Pazhamei\Services\MealCatalog;
use Pazhamei\Services\MenuService;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only; the form goes through the REST route with a nonce.
$pz_date = isset( $_GET['date'] ) ? sanitize_text_field( wp_unslash( $_GET['date'] ) ) : '';
$pz_type = isset( $_GET['type'] ) ? sanitize_text_field( wp_unslash( $_GET['type'] ) ) : '';
// phpcs:enable

if ( Dates::is_valid( $pz_date ) && Plans::is_meal_type( $pz_type ) ) :
	$pz_menu  = MenuRepository::find( $pz_date, $pz_type );
	$pz_meals = MealCatalog::all();
	$pz_form  = '<input type="hidden" name="date" value="' . esc_attr( $pz_date ) . '"><input type="hidden" name="meal_type" value="' . esc_attr( $pz_type ) . '">';
	foreach ( MealSlots::ALL as $pz_slot => $pz_label ) {
		$pz_form .= ManageUi::field( 'slot_' . $pz_slot, $pz_label, ManageUi::meal_select( 'slot_' . $pz_slot, $pz_meals, $pz_slot, $pz_type, (int) ( $pz_menu['items'][ $pz_slot ] ?? 0 ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built and escaped in ManageUi.
	}
	$pz_form .= '<div class="pz-m-field"><span>' . esc_html__( 'Lunch photo (the filled tray for this day)', 'pazhamei-core' ) . '</span>' . ManageUi::photo( 'photo_id', (int) ( $pz_menu['photo_id'] ?? 0 ) ) . '<small class="pz-m-hint">' . esc_html__( 'Empty means the photo from the rotation, then a sample tray.', 'pazhamei-core' ) . '</small></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built and escaped in ManageUi.
	if ( ! $pz_menu || MenuBoard::PUBLISHED !== $pz_menu['status'] ) {
		$pz_form .= '<label class="pz-m-field"><span><input type="checkbox" name="publish" value="1"> ' . esc_html__( 'Publish it after saving (customers can see it)', 'pazhamei-core' ) . '</span></label>';
	}
	?>
	<p><a href="<?php echo esc_url( $pz_base ); ?>"><?php esc_html_e( 'Back to all menus', 'pazhamei-core' ); ?></a></p>
	<section class="pz-m-card">
		<h2><?php echo esc_html( Plans::MEAL_TYPES[ $pz_type ] . ' menu, ' . Dates::weekday_name( $pz_date ) . ' ' . Dates::display( $pz_date ) ); ?></h2>
		<p>
			<?php echo ManageUi::chip( $pz_menu ? ( MenuBoard::PUBLISHED === $pz_menu['status'] ? 'Published: customers see it' : 'Draft: customers do not see it' ) : 'No menu yet', $pz_menu && MenuBoard::PUBLISHED === $pz_menu['status'] ? 'ok' : 'warn' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside. ?>
			<?php if ( $pz_engine->is_locked( $pz_date ) ) : ?>
				<?php echo ManageUi::chip( 'Locked: the kitchen\'s orders are fixed, so this only changes what customers read', 'warn' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside. ?>
			<?php endif; ?>
		</p>
		<?php echo ManageUi::form( 'manage/menu', 'save_day', $pz_form, __( 'Save', 'pazhamei-core' ), array( 'class' => 'pz-m-form--wide' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built and escaped above. ?>
	</section>
	<?php
	return;
endif;

$pz_first  = MenuRotation::monday( $pz_engine->today() );
$pz_weeks  = MenuService::rotation_weeks();
$pz_anchor = MenuService::rotation_anchor();
$pz_all    = MenuRepository::menus_between( $pz_first, Dates::add_days( $pz_first, 27 ) );
$pz_by_day = array();
$pz_ids    = array();
foreach ( $pz_all as $pz_m ) {
	$pz_by_day[ $pz_m['menu_date'] ][ $pz_m['meal_type'] ] = $pz_m;
	$pz_ids = array_merge( $pz_ids, array_values( $pz_m['items'] ) );
}
$pz_names  = MealCatalog::get( $pz_ids );
$pz_hole   = array_column( $pz_gaps['days'], 'menu_id', 'menu_id' );
$pz_job    = JobStatus::all()[ Scheduler::DRAFTS_HOOK ] ?? null;
?>
<section class="pz-m-card">
	<p class="pz-m-intro"><?php esc_html_e( 'Customers see published menus only, on the Meals page and the Plans page. A day with no published menu shows "Menu coming soon".', 'pazhamei-core' ); ?></p>
	<?php echo ManageUi::form( 'manage/menu', 'generate', '', __( 'Generate drafts for the next 2 weeks', 'pazhamei-core' ), array( 'class' => 'pz-m-form--wide' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built and escaped in ManageUi. ?>
	<small class="pz-m-hint"><?php echo esc_html( 'Made from the rotation; days that already have a menu are left alone. The same runs every Saturday at 10:00 IST' . ( $pz_job ? ' (last run ' . Dates::display( substr( (string) $pz_job['at'], 0, 10 ) ) . ', ' . substr( (string) $pz_job['at'], 11, 5 ) . ')' : '' ) . '.' ); ?></small>
</section>

<?php for ( $pz_w = 0; $pz_w < 4; $pz_w++ ) : ?>
	<?php
	$pz_monday = Dates::add_days( $pz_first, 7 * $pz_w );
	$pz_title  = 0 === $pz_w ? 'This week' : ( 1 === $pz_w ? 'Next week' : 'Week of ' . Dates::display( $pz_monday ) );
	?>
	<section class="pz-m-card">
		<div class="pz-m-head">
			<h2><?php echo esc_html( $pz_title ); ?></h2>
			<span class="pz-m-sub" style="margin:0"><?php echo esc_html( Dates::display( $pz_monday ) . ' to ' . Dates::display( Dates::add_days( $pz_monday, 5 ) ) . ( $pz_weeks > 1 ? ' · rotation week ' . MenuRotation::week_for( $pz_monday, $pz_anchor, $pz_weeks ) . ' of ' . $pz_weeks : '' ) ); ?></span>
		</div>
		<div class="pz-m-acts">
			<?php echo ManageUi::form( 'manage/menu', 'publish', '<input type="hidden" name="week" value="' . esc_attr( $pz_monday ) . '">', __( 'Publish this week', 'pazhamei-core' ), array( 'class' => 'pz-m-form--inline', 'confirm' => __( 'Publish every menu of this week? Customers will see them.', 'pazhamei-core' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built and escaped in ManageUi. ?>
			<?php echo ManageUi::form( 'manage/menu', 'unpublish', '<input type="hidden" name="week" value="' . esc_attr( $pz_monday ) . '">', __( 'Unpublish this week', 'pazhamei-core' ), array( 'class' => 'pz-m-form--inline', 'confirm' => __( 'Unpublish every menu of this week? Customers will see "Menu coming soon".', 'pazhamei-core' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built and escaped in ManageUi. ?>
		</div>
		<div class="pz-m-scroll">
			<table class="pz-m-table">
				<thead><tr>
					<th><?php esc_html_e( 'Day', 'pazhamei-core' ); ?></th>
					<?php foreach ( Plans::MEAL_TYPES as $pz_label ) : ?><th><?php echo esc_html( $pz_label ); ?></th><?php endforeach; ?>
				</tr></thead>
				<tbody>
				<?php for ( $pz_d = 0; $pz_d < 6; $pz_d++ ) : ?>
					<?php $pz_day = Dates::add_days( $pz_monday, $pz_d ); ?>
					<tr>
						<th scope="row" style="text-transform:none;letter-spacing:0">
							<?php echo esc_html( Dates::weekday_name( $pz_day ) . ' ' . Dates::display( $pz_day ) ); ?>
							<?php if ( ! $pz_engine->calendar()->is_service_day( $pz_day ) ) : ?><br><small>Holiday</small><?php elseif ( $pz_engine->is_locked( $pz_day ) ) : ?><br><small>Locked</small><?php endif; ?>
						</th>
						<?php foreach ( array_keys( Plans::MEAL_TYPES ) as $pz_code ) : ?>
							<?php $pz_menu = $pz_by_day[ $pz_day ][ $pz_code ] ?? null; ?>
							<td>
								<?php if ( $pz_menu ) : ?>
									<?php echo ManageUi::chip( MenuBoard::PUBLISHED === $pz_menu['status'] ? 'Published' : 'Draft', MenuBoard::PUBLISHED === $pz_menu['status'] ? 'ok' : 'warn' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside. ?>
									<?php echo isset( $pz_hole[ $pz_menu['id'] ] ) ? ManageUi::chip( 'Placeholder photo', 'mute' ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside. ?>
									<ul style="margin:6px 0;padding-left:18px">
										<?php foreach ( MenuBoard::in_plate_order( $pz_menu['items'] ) as $pz_meal_id ) : ?>
											<li><?php echo esc_html( ( $pz_names[ $pz_meal_id ]['name'] ?? '#' . $pz_meal_id . ' (missing)' ) . ( ! empty( $pz_names[ $pz_meal_id ]['unavailable'] ) ? ' (unavailable)' : '' ) ); ?></li>
										<?php endforeach; ?>
									</ul>
									<a href="<?php echo esc_url( add_query_arg( array( 'date' => $pz_day, 'type' => $pz_code ), $pz_base ) ); ?>"><?php esc_html_e( 'Edit', 'pazhamei-core' ); ?></a>
									<?php
									echo ManageUi::form( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built and escaped in ManageUi.
										'manage/menu',
										MenuBoard::PUBLISHED === $pz_menu['status'] ? 'unpublish' : 'publish',
										'<input type="hidden" name="menu_id" value="' . esc_attr( (string) $pz_menu['id'] ) . '">',
										MenuBoard::PUBLISHED === $pz_menu['status'] ? __( 'Unpublish', 'pazhamei-core' ) : __( 'Publish', 'pazhamei-core' ),
										array( 'class' => 'pz-m-form--inline' )
									);
									?>
								<?php else : ?>
									<span class="pz-m-sub" style="display:inline">No menu</span>
									<a href="<?php echo esc_url( add_query_arg( array( 'date' => $pz_day, 'type' => $pz_code ), $pz_base ) ); ?>"><?php esc_html_e( 'Add', 'pazhamei-core' ); ?></a>
								<?php endif; ?>
							</td>
						<?php endforeach; ?>
					</tr>
				<?php endfor; ?>
				</tbody>
			</table>
		</div>
	</section>
<?php endfor; ?>

<?php
$pz_log = array_slice(
	array_values(
		array_filter(
			$pz_engine->stores->change_log->latest( 300 ),
			static fn( $r ) => in_array( $r['entity_type'] ?? '', array( 'menu', 'menu_template', 'meal' ), true )
		)
	),
	0,
	12
);
?>
<section class="pz-m-card">
	<h2><?php esc_html_e( 'Latest menu changes', 'pazhamei-core' ); ?></h2>
	<?php if ( ! $pz_log ) : ?>
		<p class="pz-m-empty"><?php esc_html_e( 'No menu changes yet.', 'pazhamei-core' ); ?></p>
	<?php else : ?>
		<div class="pz-m-scroll">
			<table class="pz-m-table">
				<thead><tr><th><?php esc_html_e( 'When', 'pazhamei-core' ); ?></th><th><?php esc_html_e( 'What', 'pazhamei-core' ); ?></th><th><?php esc_html_e( 'Who', 'pazhamei-core' ); ?></th></tr></thead>
				<tbody>
				<?php foreach ( $pz_log as $pz_row ) : ?>
					<?php $pz_user = (int) $pz_row['actor_id'] > 0 ? get_userdata( (int) $pz_row['actor_id'] ) : false; ?>
					<tr>
						<td><?php echo esc_html( (string) $pz_row['created_at'] ); ?></td>
						<td><?php echo esc_html( str_replace( '_', ' ', (string) $pz_row['action'] ) . ' #' . $pz_row['entity_id'] ); ?></td>
						<td><?php echo esc_html( $pz_user ? $pz_user->display_name : 'System' ); ?></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	<?php endif; ?>
</section>
