<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles contest form submissions:
 * - input validation
 * - optional reCAPTCHA v3 verification
 * - duplicate checks
 * - file upload & attachment creation
 * - DB insert
 * - email notifications
 * - JSON response
 */
class EWC_Handler {

	/**
	 * Main submission handler (AJAX endpoint).
	 */
	public static function submit() {
		$ip = self::client_ip();

		// ========================================
		// 1) Validate input payload
		// ========================================
		list( $errors, $clean ) = EWC_Validator::validate( $_POST );

		// ========================================
		// 2) Optional reCAPTCHA v3 verification
		//    (only if keys are configured)
		// ========================================
		$site   = get_option( 'ewc_recaptcha_site', '' );
		$secret = get_option( 'ewc_recaptcha_secret', '' );

		if ( $site && $secret ) {
			$token = isset( $_POST['recaptcha_token'] )
				? sanitize_text_field( $_POST['recaptcha_token'] )
				: '';

			if ( ! $token ) {
				self::json(
					[
						'ok'     => false,
						'errors' => [ 'form' => 'reCAPTCHA token nedostaje.' ],
					],
					400
				);
			}

			$res = wp_remote_post(
				'https://www.google.com/recaptcha/api/siteverify',
				[
					'body' => [
						'secret'   => $secret,
						'response' => $token,
					],
				]
			);

			if ( is_wp_error( $res ) ) {
				self::json(
					[
						'ok'     => false,
						'errors' => [ 'form' => 'Greška pri verifikaciji reCAPTCHA.' ],
					],
					400
				);
			}

			$body = json_decode( wp_remote_retrieve_body( $res ), true );

			if (
				empty( $body['success'] )
				|| ( isset( $body['score'] ) && $body['score'] < 0.3 )
			) {
				self::json(
					[
						'ok'     => false,
						'errors' => [ 'form' => 'Verifikacija nije uspješna.' ],
					],
					400
				);
			}
		}

		// If validator found errors, stop early.
		if ( ! empty( $errors ) ) {
			self::json(
				[
					'ok'     => false,
					'errors' => $errors,
				],
				400
			);
		}

		global $wpdb;
		$table = EWC_TABLE;

		// ========================================
		// 3) Duplicate checks (email & receipt)
		// ========================================

		$existsEmail = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(1) FROM {$table} WHERE email = %s",
				$clean['email']
			)
		);

		if ( $existsEmail ) {
			self::json(
				[
					'ok'     => false,
					'errors' => [ 'email' => 'Već postoji prijava s ovom e-mail adresom.' ],
				],
				409
			);
		}

		$existsRec = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(1) FROM {$table} WHERE receipt = %s",
				$clean['receipt']
			)
		);

		if ( $existsRec ) {
			self::json(
				[
					'ok'     => false,
					'errors' => [ 'receipt' => 'Već postoji prijava s ovim brojem računa.' ],
				],
				409
			);
		}

		// ========================================
		// 4) File upload → media library attachment
		// ========================================
		$attach_id = null;

		if ( ! empty( $_FILES['file']['name'] ) ) {
			$file = $_FILES['file'];

			if ( $file['error'] !== UPLOAD_ERR_OK ) {
				self::json(
					[
						'ok'     => false,
						'errors' => [ 'file' => 'Greška pri uploadu.' ],
					],
					400
				);
			}

			// Allow customization via filters (e.g. theme/plugins).
			$allowed = apply_filters(
				'ewc_allowed_mime_types',
				[
					'image/jpeg',
					'image/png',
					'application/pdf',
				]
			);

			$max = apply_filters(
				'ewc_max_file_size',
				5 * 1024 * 1024
			);

			$mime = function_exists( 'mime_content_type' )
				? mime_content_type( $file['tmp_name'] )
				: $file['type'];

			if ( ! in_array( $mime, $allowed, true ) ) {
				self::json(
					[
						'ok'     => false,
						'errors' => [ 'file' => 'Nedozvoljen format.' ],
					],
					415
				);
			}

			if ( $file['size'] > $max ) {
				self::json(
					[
						'ok'     => false,
						'errors' => [ 'file' => 'Datoteka je prevelika.' ],
					],
					413
				);
			}

			require_once ABSPATH . 'wp-admin/includes/file.php';
			require_once ABSPATH . 'wp-admin/includes/media.php';
			require_once ABSPATH . 'wp-admin/includes/image.php';

			$attach_id = media_handle_upload( 'file', 0 );

			if ( is_wp_error( $attach_id ) ) {
				self::json(
					[
						'ok'     => false,
						'errors' => [ 'file' => 'Neuspješno spremanje datoteke.' ],
					],
					500
				);
			}
		} else {
			self::json(
				[
					'ok'     => false,
					'errors' => [ 'file' => 'Potrebno je učitati datoteku.' ],
				],
				400
			);
		}

		// ========================================
		// 5) Persist entry to DB
		// ========================================
		$ok = $wpdb->insert(
			$table,
			[
				'first_name'    => $clean['first'],
				'last_name'     => $clean['last'],
				'email'         => $clean['email'],
				'phone'         => $clean['phone'],
				'city'          => $clean['city'],
				'receipt'       => $clean['receipt'],
				'attachment_id' => $attach_id,
				'ip'            => $ip,
			],
			[
				'%s',
				'%s',
				'%s',
				'%s',
				'%s',
				'%s',
				'%d',
				'%s',
			]
		);

		if ( ! $ok ) {
			self::json(
				[
					'ok'      => false,
					'message' => 'Greška pri spremanju u bazu.',
				],
				500
			);
		}

		// ========================================
		// 6) Email notifications (fire-and-forget)
		// ========================================
		$admin_email   = get_option( 'admin_email' );
		$subject_user  = 'Potvrda prijave - Enterwell nagradna igra';
		$subject_admin = 'Nova prijava - Enterwell nagradna igra';
		$headers_html  = [ 'Content-Type: text/html; charset=UTF-8' ];

		$body_user = '<p>Pozdrav ' . esc_html( $clean['first'] ) . ',</p>'
			. '<p>Hvala na prijavi za Enterwell nagradnu igru.</p>'
			. '<p><strong>Broj računa:</strong> ' . esc_html( $clean['receipt'] ) . '</p>'
			. '<p>Čuvajte ovu potvrdu.</p>'
			. '<p>Lijep pozdrav,<br>Enterwell</p>';

		$body_admin = '<p>Nova prijava je stigla:</p>'
			. '<ul>'
			. '<li>Ime: ' . esc_html( $clean['first'] ) . '</li>'
			. '<li>Prezime: ' . esc_html( $clean['last'] ) . '</li>'
			. '<li>Email: ' . esc_html( $clean['email'] ) . '</li>'
			. '<li>Telefon: ' . esc_html( $clean['phone'] ) . '</li>'
			. '<li>Grad: ' . esc_html( $clean['city'] ) . '</li>'
			. '<li>Broj računa: ' . esc_html( $clean['receipt'] ) . '</li>'
			. '</ul>';

		// We don't block the response on mail failures.
		wp_mail( $clean['email'], $subject_user, $body_user, $headers_html );
		wp_mail( $admin_email, $subject_admin, $body_admin, $headers_html );

		// ========================================
		// 7) Final JSON response
		// ========================================
		self::json( [ 'ok' => true ] );
	}

	/**
	 * Resolve client IP address (best-effort).
	 */
	private static function client_ip() {
		foreach ( [ 'HTTP_CLIENT_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR' ] as $k ) {
			if ( ! empty( $_SERVER[ $k ] ) ) {
				$parts = explode( ',', $_SERVER[ $k ] );
				return trim( $parts[0] );
			}
		}

		return '0.0.0.0';
	}

	/**
	 * Send JSON response with HTTP status code.
	 */
	private static function json( $data, $code = 200 ) {
		status_header( $code );
		wp_send_json( $data );
	}
}
