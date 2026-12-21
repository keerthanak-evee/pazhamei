<?php
/**
 * Messages: the words of every email, as plain data.
 *
 * Each email has a key, a default subject and heading (with {tokens}, which the
 * owner can edit in WooCommerce → Settings → Emails), and a body built from the
 * data of the event: short paragraphs and at most one button. Plain, short and
 * mobile-friendly. Emails/Template turns the result into HTML.
 *
 * Plain PHP, unit-tested.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Emails;

use Pazhamei\Domain\SiteInfo;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Email content.
 */
final class Messages {

	/**
	 * Kitchen contact shown in every email: phone ('' = left out), support email and
	 * delivery window. Set from Pazhamei → Settings by Emails\Boot; the defaults are
	 * Domain\SiteInfo's.
	 *
	 * @var array{phone: string, email: string, window: string}
	 */
	private static array $contact = array(
		'phone'  => '',
		'email'  => SiteInfo::DEFAULT_EMAIL,
		'window' => SiteInfo::DEFAULT_WINDOW,
	);

	/**
	 * Use these contact details in emails.
	 *
	 * @param string $phone  Phone ('' = none).
	 * @param string $email  Support email.
	 * @param string $window Delivery window.
	 */
	public static function set_contact( string $phone, string $email, string $window ): void {
		self::$contact = array(
			'phone'  => $phone,
			'email'  => '' !== $email ? $email : SiteInfo::DEFAULT_EMAIL,
			'window' => '' !== $window ? $window : SiteInfo::DEFAULT_WINDOW,
		);
	}

	/**
	 * The contact details in use.
	 *
	 * @return array{phone: string, email: string, window: string}
	 */
	public static function contact(): array {
		return self::$contact;
	}

	/**
	 * The one-line kitchen contact for the bottom of an email (plain text).
	 */
	public static function contact_line(): string {
		$c = self::$contact;
		return '' !== $c['phone'] ? 'Call us on ' . $c['phone'] . ' or write to ' . $c['email'] : 'Write to us at ' . $c['email'];
	}

	/**
	 * The emails: key => title, description, default subject, default heading, who gets it.
	 *
	 * @return array<string, array{title: string, description: string, subject: string, heading: string, to: string}>
	 */
	public static function catalogue(): array {
		return array(
			'verify_email'    => array(
				'title'       => 'Pazhamei: confirm your email (to a new customer)',
				'description' => 'Sent when someone signs up, and when they ask for a new link. The link works once, for 24 hours.',
				'subject'     => 'Confirm your email for Pazhamei',
				'heading'     => 'One last step',
				'to'          => 'customer',
			),
			'enquiry_thanks'  => array(
				'title'       => 'Pazhamei: enquiry received (to the visitor)',
				'description' => 'A thank-you sent to a visitor who left an email address in the enquiry form.',
				'subject'     => 'We got your enquiry, {customer_name}',
				'heading'     => 'Thank you, {customer_name}',
				'to'          => 'customer',
			),
			'pack_activated'  => array(
				'title'       => 'Pazhamei: pack activated (to the customer)',
				'description' => 'Sent when a pack is paid for (or recorded by the owner), with all the lunch dates.',
				'subject'     => 'Your {plan_label} starts {start_date}',
				'heading'     => 'Your lunches are booked',
				'to'          => 'customer',
			),
			'change_confirmed' => array(
				'title'       => 'Pazhamei: change confirmed (to the customer)',
				'description' => 'Sent after a skip, undo skip, pause or resume (including when the owner does it for the customer), with the new end date.',
				'subject'     => '{change_title}',
				'heading'     => '{change_title}',
				'to'          => 'customer',
			),
			'reminder_tomorrow' => array(
				'title'       => 'Pazhamei: tomorrow’s lunch reminder (to the customer)',
				'description' => 'Sent at 18:00 IST to customers who asked for it, when tomorrow’s lunch can still be changed.',
				'subject'     => 'Tomorrow’s lunch: {meal_type}',
				'heading'     => 'Tomorrow’s lunch',
				'to'          => 'customer',
			),
			'renewal_reminder' => array(
				'title'       => 'Pazhamei: renewal reminder (to the customer)',
				'description' => 'Sent at 09:00 IST when a pack is nearly finished. Customers can switch it off in their profile.',
				'subject'     => '{meals_left} lunches left in your pack',
				'heading'     => 'Time to renew?',
				'to'          => 'customer',
			),
			'pack_completed'  => array(
				'title'       => 'Pazhamei: pack completed (to the customer)',
				'description' => 'Sent when the last lunch of a pack is done, with a link to renew.',
				'subject'     => 'Your {plan_label} is complete',
				'heading'     => 'That was your last lunch',
				'to'          => 'customer',
			),
			'holiday_declared' => array(
				'title'       => 'Pazhamei: holiday declared (to affected customers)',
				'description' => 'Sent to customers who lose a lunch when the owner declares a kitchen holiday, with the new end date.',
				'subject'     => 'Kitchen closed on {holiday_date}',
				'heading'     => 'Kitchen closed on {holiday_date}',
				'to'          => 'customer',
			),
			'paused_a_while'  => array(
				'title'       => 'Pazhamei: paused a while (to the customer)',
				'description' => 'A gentle reminder for customers whose pack has been paused for a long time.',
				'subject'     => 'Your lunches are paused',
				'heading'     => 'Still paused',
				'to'          => 'customer',
			),
			'ticket_reply'    => array(
				'title'       => 'Pazhamei: support reply (to the customer)',
				'description' => 'Sent when the owner answers a support ticket in Pazhamei → Support (once per reply).',
				'subject'     => 'Re: {ticket_subject}',
				'heading'     => 'The kitchen replied',
				'to'          => 'customer',
			),
			'kitchen_summary' => array(
				'title'       => 'Pazhamei: tomorrow’s kitchen summary (to the admin)',
				'description' => 'Sent at 20:05 IST after the lock: tomorrow’s Veg / Non-Veg / Mixed counts and the allergy list (allergies with severity and special instructions), the same as the kitchen dashboard.',
				'subject'     => 'Kitchen summary for {summary_date}',
				'heading'     => 'Tomorrow in the kitchen',
				'to'          => 'admin',
			),
		);
	}

	/**
	 * The {tokens} for the subject and heading of an email.
	 *
	 * @param string               $key  Email key.
	 * @param array<string, mixed> $data Event data.
	 * @return array<string, string>
	 */
	public static function tokens( string $key, array $data ): array {
		$tokens = array(
			'{customer_name}' => (string) ( $data['name'] ?? '' ),
			'{plan}'          => (string) ( $data['plan'] ?? '' ),
			'{plan_label}'    => (string) ( $data['plan_label'] ?? 'pack' ),
			'{start_date}'    => (string) ( $data['start'] ?? '' ),
			'{meal_type}'     => (string) ( $data['meal_type'] ?? '' ),
			'{meals_left}'    => (string) ( $data['meals_left'] ?? '' ),
			'{holiday_date}'  => (string) ( $data['holiday_date'] ?? '' ),
			'{ticket_subject}' => (string) ( $data['ticket_subject'] ?? '' ),
			'{summary_date}'  => (string) ( $data['date'] ?? '' ),
			'{change_title}'  => self::change_title( (string) ( $data['kind'] ?? '' ), $data ),
		);
		return $tokens;
	}

	/**
	 * Fill the tokens in a subject or heading template.
	 *
	 * @param string               $template Text with {tokens}.
	 * @param array<string, string> $tokens   Token => value.
	 */
	public static function fill( string $template, array $tokens ): string {
		return strtr( $template, $tokens );
	}

	/**
	 * What happened, for the change email's title.
	 *
	 * @param string               $kind skip, undo, pause or resume.
	 * @param array<string, mixed> $data Event data.
	 */
	private static function change_title( string $kind, array $data ): string {
		switch ( $kind ) {
			case 'skip':
				return 'Skipped: ' . ( $data['date'] ?? '' );
			case 'undo':
				return 'Skip undone: ' . ( $data['date'] ?? '' );
			case 'pause':
				return 'Your lunches are paused';
			case 'resume':
				return 'Your lunches have resumed';
		}
		return 'Your plan was updated';
	}

	/**
	 * The body: paragraphs and one button.
	 *
	 * @param string               $key  Email key.
	 * @param array<string, mixed> $data Event data. Common keys: name, dashboard_url, plans_url.
	 * @return array{paragraphs: string[], lines: string[], button_label: string, button_url: string}
	 */
	public static function body( string $key, array $data ): array {
		$dash  = (string) ( $data['dashboard_url'] ?? '' );
		$plans = (string) ( $data['plans_url'] ?? '' );
		$p     = array();
		$lines = array();
		$label = 'Open my dashboard';
		$url   = $dash;

		switch ( $key ) {
			case 'verify_email':
				$p[]   = 'Thank you for signing up. Please confirm your email address to finish creating your Pazhamei account.';
				$p[]   = 'The button works once and expires in 24 hours. If you did not sign up, you can ignore this email.';
				$label = 'Confirm my email';
				$url   = (string) ( $data['verify_url'] ?? '' );
				break;

			case 'enquiry_thanks':
				$p[]   = 'Thank you for asking about Pazhamei lunches. Our kitchen will call you on ' . ( $data['mobile'] ?? 'your number' ) . ' to help you choose a plan.';
				$p[]   = 'Lunches are cooked fresh each morning in Porur and delivered Monday to Saturday (lunch delivery: ' . self::$contact['window'] . ').';
				$label = 'See our plans';
				$url   = (string) ( $data['site_url'] ?? '' );
				break;

			case 'pack_activated':
				$p[] = ( (int) ( $data['lunches'] ?? 1 ) > 1
					? 'Your ' . ( $data['plan_label'] ?? 'plan' ) . ' is confirmed: ' . ( $data['meal_type'] ?? '' ) . ', delivered together every day.'
					: 'Your ' . ( $data['plan_label'] ?? 'plan' ) . ' (' . ( $data['meal_type'] ?? '' ) . ') is confirmed.' )
					. ' First delivery: ' . ( $data['start'] ?? '' ) . '. Last delivery: ' . ( $data['end'] ?? '' ) . '.';
				if ( ! empty( $data['money'] ) ) {
					$p[] = ucfirst( implode( ', ', array_map( 'strval', (array) $data['money'] ) ) ) . '.';
				}
				$lines = array_map( 'strval', (array) ( $data['dates'] ?? array() ) );
				$p[]   = 'Lunch delivery: ' . self::$contact['window'] . '. You can skip or pause any lunch until 8 pm the evening before. Skipped days move to the end of your pack.';
				break;

			case 'change_confirmed':
				$p[] = self::change_sentence( (string) ( $data['kind'] ?? '' ), $data );
				$p[] = 'Your pack now ends on ' . ( $data['end'] ?? 'a date we will confirm' ) . '.';
				break;

			case 'reminder_tomorrow':
				$p[] = 'Tomorrow, ' . ( $data['date'] ?? '' ) . ': ' . ( $data['meal_type'] ?? '' ) . ' lunch.';
				$p[] = 'You can still skip it until ' . ( $data['lock_time'] ?? '8:00 PM' ) . ' tonight. After that it is cooked for you.';
				$label = 'Skip or keep my lunch';
				break;

			case 'renewal_reminder':
				$p[]   = 'Only ' . ( $data['meals_left'] ?? '' ) . ' lunches are left in your ' . ( $data['plan'] ?? 'pack' ) . ', which ends on ' . ( $data['end'] ?? '' ) . '.';
				$p[]   = 'Buy your next pack now and it starts the day after this one ends. You can choose a different meal type.';
				$label = 'Choose my next pack';
				$url   = $plans;
				break;

			case 'pack_completed':
				$p[]   = 'You have had every lunch in your ' . ( $data['plan'] ?? 'pack' ) . '. We hope you enjoyed them.';
				$p[]   = 'Ready for more? Your next pack can start on the next lunch day.';
				$label = 'Renew my plan';
				$url   = $plans;
				break;

			case 'holiday_declared':
				$p[] = 'The kitchen will be closed on ' . ( $data['holiday_date'] ?? '' ) . ( ! empty( $data['holiday_label'] ) ? ' (' . $data['holiday_label'] . ')' : '' ) . '.';
				$p[] = 'Your lunch for that day moves to the end of your pack, which now ends on ' . ( $data['end'] ?? '' ) . '. You do not need to do anything.';
				break;

			case 'paused_a_while':
				$p[]   = 'Your lunches have been paused for ' . ( $data['days'] ?? '' ) . ' days.';
				$p[]   = 'Whenever you are ready, resume from your dashboard and we will start cooking again.';
				$label = 'Resume my lunches';
				break;

			case 'ticket_reply':
				$p[] = 'The kitchen replied to your message "' . ( $data['ticket_subject'] ?? '' ) . '":';
				$p[] = (string) ( $data['reply'] ?? '' );
				$label = 'Open my support page';
				$url   = (string) ( $data['support_url'] ?? $dash );
				break;

			case 'kitchen_summary':
				$p[]   = 'Tomorrow, ' . ( $data['date'] ?? '' ) . ': ' . ( $data['total'] ?? 0 ) . ' lunches' . ( isset( $data['confirmed'] ) && ! $data['confirmed'] ? ' (provisional: the lock has not run yet).' : '.' );
				$lines = array_map( 'strval', (array) ( $data['counts'] ?? array() ) );
				if ( ! empty( $data['alerts'] ) ) {
					$p[] = 'Allergies and special instructions:';
					foreach ( (array) $data['alerts'] as $alert ) {
						$p[] = '⚠ ' . $alert;
					}
				} else {
					$p[] = 'No allergies or special instructions.';
				}
				if ( ! empty( $data['follow_up'] ) ) {
					$p[] = 'Needs your attention (settle offline; nothing is credited automatically):';
					foreach ( (array) $data['follow_up'] as $item ) {
						$p[] = '• ' . $item;
					}
				}
				$label = 'Open the kitchen allergy list';
				$url   = (string) ( $data['orders_url'] ?? '' );
				break;
		}

		return array(
			'paragraphs'   => $p,
			'lines'        => $lines,
			'button_label' => $label,
			'button_url'   => $url,
		);
	}

	/**
	 * One sentence about a change.
	 *
	 * @param string               $kind skip, undo, pause or resume.
	 * @param array<string, mixed> $data Event data.
	 */
	private static function change_sentence( string $kind, array $data ): string {
		switch ( $kind ) {
			case 'skip':
				return 'We have skipped your lunch on ' . ( $data['date'] ?? '' ) . '. It moves to the end of your pack.';
			case 'undo':
				return 'We have put your lunch on ' . ( $data['date'] ?? '' ) . ' back.';
			case 'pause':
				return ! empty( $data['until'] ) ? 'Your lunches are paused until ' . $data['until'] . '.' : 'Your lunches are paused until you resume them.';
			case 'resume':
				return 'Your lunches have resumed' . ( ! empty( $data['from'] ) ? ' from ' . $data['from'] : '' ) . '.';
		}
		return 'Your plan was updated.';
	}
}
