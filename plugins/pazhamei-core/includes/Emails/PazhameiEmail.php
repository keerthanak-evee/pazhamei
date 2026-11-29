<?php
/**
 * PazhameiEmail: one of our emails as a WooCommerce email class.
 *
 * WooCommerce lists every email class in WooCommerce → Settings → Emails,
 * where the owner can switch it off and edit its subject, heading and extra
 * text. One class serves all our emails: the key says which one (see
 * Emails\Messages::catalogue()). The words come from Messages and the HTML from
 * Template, so every email looks the same: brand colours, one button, the
 * kitchen's contact details.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Emails;

use WC_Email;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A Pazhamei email.
 */
final class PazhameiEmail extends WC_Email {

	/** Prefix of the class key WooCommerce lists the email under. */
	public const PREFIX = 'PZ_Email_';

	private string $pz_key;

	/** @var array<string, mixed> */
	private array $pz_data = array();

	/**
	 * @param string $key Email key from Messages::catalogue().
	 */
	public function __construct( string $key ) {
		$spec = Messages::catalogue()[ $key ];

		$this->pz_key            = $key;
		$this->id             = 'pz_' . $key;
		$this->title          = $spec['title'];
		$this->description    = $spec['description'];
		$this->customer_email = 'customer' === $spec['to'];
		$this->template_html  = '';
		$this->template_plain = '';
		$this->placeholders   = array();

		parent::__construct();
	}

	/**
	 * The subject the owner can edit.
	 */
	public function get_default_subject(): string {
		return Messages::catalogue()[ $this->pz_key ]['subject'];
	}

	/**
	 * The heading the owner can edit.
	 */
	public function get_default_heading(): string {
		return Messages::catalogue()[ $this->pz_key ]['heading'];
	}

	/**
	 * Send this email now.
	 *
	 * @param string               $to   Recipient.
	 * @param array<string, mixed> $data What it is about.
	 * @return bool Whether it was handed to the mail system (false when switched off).
	 */
	public function deliver( string $to, array $data ): bool {
		$this->pz_data         = $data;
		$this->recipient    = $to;
		$this->placeholders = array_merge( $this->placeholders, Messages::tokens( $this->pz_key, $data ) );

		if ( ! $this->is_enabled() || ! $this->get_recipient() ) {
			return false;
		}
		return (bool) $this->send( $this->get_recipient(), $this->get_subject(), $this->get_content(), $this->get_headers(), $this->get_attachments() );
	}

	/**
	 * The HTML body.
	 */
	public function get_content_html(): string {
		return Template::render( $this->get_heading(), (string) ( $this->pz_data['name'] ?? '' ), Messages::body( $this->pz_key, $this->pz_data ), $this->get_additional_content() );
	}

	/**
	 * The plain-text body.
	 */
	public function get_content_plain(): string {
		$body = Messages::body( $this->pz_key, $this->pz_data );
		$text = $this->get_heading() . "\n\n";
		if ( ! empty( $this->pz_data['name'] ) ) {
			$text .= 'Vanakkam, ' . $this->pz_data['name'] . "!\n\n";
		}
		$text .= implode( "\n\n", $body['paragraphs'] ) . "\n\n";
		if ( $body['lines'] ) {
			$text .= implode( "\n", $body['lines'] ) . "\n\n";
		}
		if ( '' !== $body['button_url'] ) {
			$text .= $body['button_label'] . ': ' . $body['button_url'] . "\n\n";
		}
		$extra = $this->get_additional_content();
		if ( '' !== trim( $extra ) ) {
			$text .= $extra . "\n\n";
		}
		return $text . 'Pazhamei kitchen, Guindy, Chennai. ' . Messages::PHONE . ' · ' . Messages::EMAIL;
	}

	/**
	 * Our template already has its own inline styles; WooCommerce's stylesheet must not restyle it.
	 *
	 * @param string $content HTML.
	 */
	public function style_inline( $content ): string {
		return (string) $content;
	}
}
