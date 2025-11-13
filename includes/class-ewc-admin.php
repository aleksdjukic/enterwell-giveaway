<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Admin UI for contest entries: menu, settings, list, CSV export.
 */
class EWC_Admin {

	/**
	 * Register top-level and settings submenu pages.
	 */
	public static function menu() {
		add_menu_page(
			'Contest prijave',
			'Contest prijave',
			'manage_options',
			'ewc-entries',
			[ __CLASS__, 'screen' ],
			'dashicons-groups',
			26
		);

		add_submenu_page(
			'ewc-entries',
			'Postavke',
			'Postavke',
			'manage_options',
			'ewc-settings',
			[ __CLASS__, 'settings' ]
		);
	}

	/**
	 * Export entries to CSV.
	 *
	 * This is hooked into admin_init so headers can be sent
	 * before any HTML output is printed.
	 */
	public static function maybe_export_csv() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		// Only run on our admin page.
		$page = isset( $_GET['page'] ) ? sanitize_text_field( wp_unslash( $_GET['page'] ) ) : '';
		if ( $page !== 'ewc-entries' ) {
			return;
		}

		// Check if export is requested.
		$export = isset( $_GET['ewc_export'] ) ? sanitize_text_field( wp_unslash( $_GET['ewc_export'] ) ) : '';
		if ( $export !== '1' ) {
			return;
		}

		global $wpdb;
		$table = EWC_TABLE;

		$rows = $wpdb->get_results( "SELECT * FROM {$table} ORDER BY created_at DESC", ARRAY_A );

		// Make sure the response is not cached.
		nocache_headers();

		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename=ewc_entries.csv' );

		$out = fopen( 'php://output', 'w' );

		// CSV header row.
		fputcsv(
			$out,
			[
				'ID',
				'Created',
				'First name',
				'Last name',
				'Email',
				'Phone',
				'City',
				'Receipt',
				'Attachment ID',
				'IP',
			]
		);

		// CSV data rows.
		foreach ( $rows as $r ) {
			fputcsv(
				$out,
				[
					$r['id'],
					$r['created_at'],
					$r['first_name'],
					$r['last_name'],
					$r['email'],
					$r['phone'],
					$r['city'],
					$r['receipt'],
					$r['attachment_id'],
					$r['ip'],
				]
			);
		}

		fclose( $out );
		exit;
	}

	/**
	 * Settings screen (reCAPTCHA keys configuration).
	 */
	public static function settings() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		// Handle form submit.
		if ( isset( $_POST['ewc_save'] ) ) {
			check_admin_referer( 'ewc_settings' );

			update_option(
				'ewc_recaptcha_site',
				sanitize_text_field( $_POST['ewc_recaptcha_site'] ?? '' )
			);

			update_option(
				'ewc_recaptcha_secret',
				sanitize_text_field( $_POST['ewc_recaptcha_secret'] ?? '' )
			);

			echo '<div class="updated"><p>Spremljeno.</p></div>';
		}

		$site   = get_option( 'ewc_recaptcha_site', '' );
		$secret = get_option( 'ewc_recaptcha_secret', '' );
		?>
		<div class="wrap">
			<h1>Enterwell Contest — Postavke</h1>

			<form method="post">
				<?php wp_nonce_field( 'ewc_settings' ); ?>

				<table class="form-table" role="presentation">
					<tr>
						<th scope="row">
							<label for="ewc_recaptcha_site">reCAPTCHA v3 Site key</label>
						</th>
						<td>
							<input
								type="text"
								class="regular-text"
								id="ewc_recaptcha_site"
								name="ewc_recaptcha_site"
								value="<?php echo esc_attr( $site ); ?>"
							>
						</td>
					</tr>

					<tr>
						<th scope="row">
							<label for="ewc_recaptcha_secret">reCAPTCHA v3 Secret key</label>
						</th>
						<td>
							<input
								type="password"
								class="regular-text"
								id="ewc_recaptcha_secret"
								name="ewc_recaptcha_secret"
								value="<?php echo esc_attr( $secret ); ?>"
							>
						</td>
					</tr>
				</table>

				<p class="submit">
					<button class="button button-primary" name="ewc_save" value="1">Sačuvaj</button>
				</p>
			</form>
		</div>
		<?php
	}

	/**
	 * Main entries screen (last 200 submissions).
	 */
	public static function screen() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		global $wpdb;
		$table = EWC_TABLE;

		// Simple list of last 200 entries (newest first).
		$rows = $wpdb->get_results(
			"SELECT * FROM {$table} ORDER BY created_at DESC LIMIT 200",
			ARRAY_A
		);
		?>
		<div class="wrap">
			<h1>Prijave (zadnjih 200)</h1>

			<p>
				<a
					class="button button-primary"
					href="<?php echo esc_url( admin_url( 'admin.php?page=ewc-entries&ewc_export=1' ) ); ?>"
				>
					Export CSV
				</a>

				<a
					class="button"
					href="<?php echo esc_url( admin_url( 'admin.php?page=ewc-settings' ) ); ?>"
				>
					Postavke
				</a>
			</p>

			<table class="widefat fixed striped">
				<thead>
					<tr>
						<th>ID</th>
						<th>Datum</th>
						<th>Ime</th>
						<th>Prezime</th>
						<th>Email</th>
						<th>Telefon</th>
						<th>Grad</th>
						<th>Broj računa</th>
						<th>Prilog</th>
						<th>IP</th>
					</tr>
				</thead>
				<tbody>
				<?php if ( empty( $rows ) ) : ?>
					<tr>
						<td colspan="10">Nema prijava.</td>
					</tr>
				<?php else : ?>
					<?php foreach ( $rows as $r ) : ?>
						<tr>
							<td><?php echo (int) $r['id']; ?></td>
							<td><?php echo esc_html( $r['created_at'] ); ?></td>
							<td><?php echo esc_html( $r['first_name'] ); ?></td>
							<td><?php echo esc_html( $r['last_name'] ); ?></td>
							<td>
								<a href="mailto:<?php echo esc_attr( $r['email'] ); ?>">
									<?php echo esc_html( $r['email'] ); ?>
								</a>
							</td>
							<td><?php echo esc_html( $r['phone'] ); ?></td>
							<td><?php echo esc_html( $r['city'] ); ?></td>
							<td><?php echo esc_html( $r['receipt'] ); ?></td>
							<td>
								<?php if ( $r['attachment_id'] ) : ?>
									<a
										href="<?php echo esc_url( wp_get_attachment_url( $r['attachment_id'] ) ); ?>"
										target="_blank"
									>
										Pogledaj
									</a>
								<?php else : ?>
									— 
								<?php endif; ?>
							</td>
							<td><?php echo esc_html( $r['ip'] ); ?></td>
						</tr>
					<?php endforeach; ?>
				<?php endif; ?>
				</tbody>
			</table>
		</div>
		<?php
	}
}
