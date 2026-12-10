<?php
/**
 * Template: the HTML of a Pazhamei email.
 *
 * Plain, short and mobile-friendly: one column at most 560 px wide, 16 px text,
 * a large button, inline styles only (email apps ignore stylesheets). Brand
 * colours: oxblood, cream and gold. Every email has the customer's name, the key
 * dates (from the message), one button and the kitchen's contact details.
 *
 * Plain PHP (it escapes by itself), unit-tested.
 *
 * @package Pazhamei
 */

namespace Pazhamei\Emails;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Email HTML.
 */
final class Template {

	public const OXBLOOD = '#5b090b';
	public const CREAM   = '#fff8e9';
	public const GOLD    = '#c9a24b';
	public const INK     = '#33241a';

	/**
	 * Escape for HTML.
	 *
	 * @param string $text Text.
	 */
	private static function e( string $text ): string {
		return htmlspecialchars( $text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8' );
	}

	/**
	 * "Call us on … or write to …" with the settings' phone (if any) and support email.
	 */
	private static function contact_html(): string {
		$c    = Messages::contact();
		$mail = '<a href="mailto:' . self::e( $c['email'] ) . '" style="color:' . self::OXBLOOD . ';">' . self::e( $c['email'] ) . '</a>';
		return '' !== $c['phone'] ? 'Call us on ' . self::e( $c['phone'] ) . ' or write to ' . $mail : 'Write to us at ' . $mail;
	}

	/**
	 * Build the email.
	 *
	 * @param string                                                                                $heading  Heading.
	 * @param string                                                                                $greeting Customer's name ('' for none).
	 * @param array{paragraphs: string[], lines: string[], button_label: string, button_url: string} $body     From Messages::body().
	 * @param string                                                                                $extra    Extra text from WooCommerce's "additional content" box.
	 */
	public static function render( string $heading, string $greeting, array $body, string $extra = '' ): string {
		$p = 'margin:0 0 14px;font-size:16px;line-height:1.5;color:' . self::INK . ';';

		$html  = '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>' . self::e( $heading ) . '</title></head>';
		$html .= '<body style="margin:0;padding:0;background:' . self::CREAM . ';font-family:Arial,Helvetica,sans-serif;">';
		$html .= '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:' . self::CREAM . ';"><tr><td align="center" style="padding:16px 10px;">';
		$html .= '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:#ffffff;border:1px solid #e6dac1;border-radius:10px;">';
		$html .= '<tr><td style="background:' . self::OXBLOOD . ';padding:18px 22px;border-radius:10px 10px 0 0;"><span style="font-family:Georgia,serif;font-size:22px;letter-spacing:2px;color:' . self::CREAM . ';">PAZHAMEI</span></td></tr>';
		$html .= '<tr><td style="height:4px;background:' . self::GOLD . ';font-size:0;line-height:0;">&nbsp;</td></tr>';
		$html .= '<tr><td style="padding:22px;">';
		$html .= '<h1 style="margin:0 0 14px;font-family:Georgia,serif;font-size:24px;line-height:1.25;color:' . self::OXBLOOD . ';">' . self::e( $heading ) . '</h1>';

		if ( '' !== $greeting ) {
			$html .= '<p style="' . $p . '">Vanakkam, ' . self::e( $greeting ) . '!</p>';
		}
		foreach ( $body['paragraphs'] as $paragraph ) {
			$html .= '<p style="' . $p . '">' . nl2br( self::e( $paragraph ) ) . '</p>';
		}
		if ( $body['lines'] ) {
			$html .= '<p style="' . $p . 'padding:10px 12px;background:' . self::CREAM . ';border-left:3px solid ' . self::GOLD . ';">' . implode( '<br>', array_map( array( self::class, 'e' ), $body['lines'] ) ) . '</p>';
		}
		if ( '' !== $body['button_url'] && '' !== $body['button_label'] ) {
			$html .= '<p style="margin:20px 0;"><a href="' . self::e( $body['button_url'] ) . '" style="display:inline-block;padding:14px 26px;background:' . self::OXBLOOD . ';color:' . self::CREAM . ';text-decoration:none;font-weight:bold;font-size:16px;border-radius:30px;">' . self::e( $body['button_label'] ) . '</a></p>';
		}
		if ( '' !== trim( $extra ) ) {
			$html .= '<p style="' . $p . '">' . nl2br( self::e( $extra ) ) . '</p>';
		}

		$html .= '</td></tr>';
		$html .= '<tr><td style="padding:14px 22px;border-top:1px solid #e6dac1;font-size:13px;line-height:1.5;color:#6a5439;">Pazhamei kitchen, Guindy, Chennai<br>' . self::contact_html() . '</td></tr>';
		$html .= '</table></td></tr></table></body></html>';

		return $html;
	}
}
