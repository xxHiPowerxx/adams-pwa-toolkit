<?php
/**
 * Admin settings screen.
 *
 * Top-level "PWA Toolkit" menu with a Settings submenu, matching the sibling
 * Adams plugins' placement. One screen, posted back to itself, nonce and
 * capability checked, everything persisted through the schema.
 *
 * @package AdamsPWAToolkit
 * @since   1.0.0
 */

namespace AdamsPWAToolkit;

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) :
	exit;
endif;

/**
 * Adams_PWA_Settings_Page class.
 */
class Adams_PWA_Settings_Page {

	/**
	 * Menu and page slug.
	 *
	 * @var string
	 */
	const SLUG = 'adams-pwa-toolkit';

	/**
	 * Nonce action.
	 *
	 * @var string
	 */
	const NONCE_ACTION = 'adams_pwa_save_settings';

	/**
	 * Nonce field name.
	 *
	 * @var string
	 */
	const NONCE_NAME = 'adams_pwa_nonce';

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'admin_menu', [ $this, 'add_menu' ] );
		add_action( 'admin_enqueue_scripts', [ $this, 'enqueue_assets' ] );
		add_filter( 'plugin_action_links_' . ADAMS_PWA_BASENAME, [ $this, 'add_action_link' ] );
	}

	/**
	 * Register the admin menu.
	 *
	 * @return void
	 */
	public function add_menu() {
		add_menu_page(
			__( 'PWA Toolkit', 'adams-pwa-toolkit' ),
			__( 'PWA Toolkit', 'adams-pwa-toolkit' ),
			'manage_options',
			self::SLUG,
			[ $this, 'render_page' ],
			'dashicons-smartphone',
			82
		);

		// Renames the auto-created first submenu item from "PWA Toolkit" to
		// "Settings" so the submenu reads properly once later phases add screens.
		add_submenu_page(
			self::SLUG,
			__( 'PWA Settings', 'adams-pwa-toolkit' ),
			__( 'Settings', 'adams-pwa-toolkit' ),
			'manage_options',
			self::SLUG,
			[ $this, 'render_page' ]
		);
	}

	/**
	 * Add a Settings link to the plugin row.
	 *
	 * @param  string[] $links Existing action links.
	 * @return string[]
	 */
	public function add_action_link( $links ) {
		$link = sprintf(
			'<a href="%s">%s</a>',
			esc_url( admin_url( 'admin.php?page=' . self::SLUG ) ),
			esc_html__( 'Settings', 'adams-pwa-toolkit' )
		);

		array_unshift( $links, $link );

		return $links;
	}

	/**
	 * Enqueue settings-screen assets, scoped to this screen only.
	 *
	 * @param  string $hook Current admin page hook.
	 * @return void
	 */
	public function enqueue_assets( $hook ) {
		if ( 'toplevel_page_' . self::SLUG !== $hook ) :
			return;
		endif;

		$js = ADAMS_PWA_PATH . 'assets/js/admin-settings.js';

		// The media picker needs the media modal available on this screen.
		wp_enqueue_media();

		wp_enqueue_script(
			'adams-pwa-admin-settings',
			ADAMS_PWA_URI . 'assets/js/admin-settings.js',
			[ 'jquery' ],
			Adams_PWA_Toolkit::cache_bust_version( $js ),
			true
		);

		wp_localize_script(
			'adams-pwa-admin-settings',
			'adamsPWAAdmin',
			[
				'chooseImage' => __( 'Choose image', 'adams-pwa-toolkit' ),
				'useImage'    => __( 'Use this image', 'adams-pwa-toolkit' ),
			]
		);
	}

	/**
	 * Handle a settings POST and render the screen.
	 *
	 * @return void
	 */
	public function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) :
			wp_die( esc_html__( 'You do not have permission to access this page.', 'adams-pwa-toolkit' ) );
		endif;

		$notice   = $this->maybe_save();
		$settings = Adams_PWA_Settings::all();

		?>
		<div class="wrap adams-pwa-settings">
			<h1><?php esc_html_e( 'PWA Settings', 'adams-pwa-toolkit' ); ?></h1>
			<p class="description">
				<?php
				printf(
					/* translators: %s: manifest URL. */
					esc_html__( 'These settings build the web app manifest served at %s. Nothing is written to disk.', 'adams-pwa-toolkit' ),
					'<code>' . esc_html( Adams_PWA_Manifest::url() ) . '</code>'
				);
				?>
			</p>

			<?php if ( $notice ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php echo esc_html( $notice ); ?></p></div>
			<?php endif; ?>

			<form method="post" id="adams-pwa-form">
				<?php wp_nonce_field( self::NONCE_ACTION, self::NONCE_NAME ); ?>

				<h2><?php esc_html_e( 'Identity', 'adams-pwa-toolkit' ); ?></h2>
				<table class="form-table" role="presentation">
					<tbody>
						<?php
						$this->text_row(
							'name',
							__( 'App name', 'adams-pwa-toolkit' ),
							$settings['name'],
							__( 'Shown on the install prompt and the app listing.', 'adams-pwa-toolkit' )
						);

						$this->text_row(
							'short_name',
							__( 'Short name', 'adams-pwa-toolkit' ),
							$settings['short_name'],
							__( 'Used as the home screen label. Keep it to about 12 characters so launchers do not truncate it.', 'adams-pwa-toolkit' )
						);
						?>
						<tr>
							<th scope="row">
								<label for="adams-pwa-description"><?php esc_html_e( 'Description', 'adams-pwa-toolkit' ); ?></label>
							</th>
							<td>
								<textarea id="adams-pwa-description" name="adams_pwa[description]" rows="3" class="large-text"><?php echo esc_textarea( $settings['description'] ); ?></textarea>
								<p class="description"><?php esc_html_e( 'Shown in the browser install dialog on browsers that support the richer install UI.', 'adams-pwa-toolkit' ); ?></p>
							</td>
						</tr>
					</tbody>
				</table>

				<h2><?php esc_html_e( 'Appearance', 'adams-pwa-toolkit' ); ?></h2>
				<table class="form-table" role="presentation">
					<tbody>
						<?php
						$this->color_row( 'theme_color', __( 'Theme color', 'adams-pwa-toolkit' ), $settings['theme_color'], __( 'Colors the browser and app chrome.', 'adams-pwa-toolkit' ) );
						$this->color_row( 'background_color', __( 'Background color', 'adams-pwa-toolkit' ), $settings['background_color'], __( 'Shown on the splash screen while the app loads.', 'adams-pwa-toolkit' ) );
						$this->select_row( 'display', __( 'Display mode', 'adams-pwa-toolkit' ), $settings['display'], Adams_PWA_Schema::DISPLAY_MODES, '' );
						$this->select_row( 'orientation', __( 'Orientation', 'adams-pwa-toolkit' ), $settings['orientation'], Adams_PWA_Schema::ORIENTATIONS, __( 'Leave as "any" unless the app genuinely only works one way up.', 'adams-pwa-toolkit' ) );
						?>
					</tbody>
				</table>

				<h2><?php esc_html_e( 'Behavior', 'adams-pwa-toolkit' ); ?></h2>
				<table class="form-table" role="presentation">
					<tbody>
						<?php
						$this->text_row(
							'start_url',
							__( 'Start URL', 'adams-pwa-toolkit' ),
							$settings['start_url'],
							__( 'Site-relative path the app opens on. A tracking query string here lets analytics separate app launches from ordinary visits.', 'adams-pwa-toolkit' )
						);

						$this->text_row(
							'app_id',
							__( 'App ID', 'adams-pwa-toolkit' ),
							$settings['app_id'],
							__( 'Leave empty to mirror the start URL. Once people have installed the app this value is its identity: changing it makes browsers treat it as a different app and strands every existing install.', 'adams-pwa-toolkit' )
						);

						$this->text_row(
							'install_button_text',
							__( 'Install button text', 'adams-pwa-toolkit' ),
							$settings['install_button_text'],
							sprintf(
								/* translators: %s: shortcode. */
								__( 'Default label for the %s shortcode.', 'adams-pwa-toolkit' ),
								'<code>[' . Adams_PWA_Install_UI::SHORTCODE . ']</code>'
							)
						);
						?>
					</tbody>
				</table>

				<h2><?php esc_html_e( 'Icons', 'adams-pwa-toolkit' ); ?></h2>
				<p class="description">
					<?php esc_html_e( 'Declare the size and type that each file actually is. A 512 pixel image declared as 192 will install, but it degrades installability audits and can render blurry. Add a separate "maskable" entry so Android launchers can crop the icon edge to edge instead of boxing it.', 'adams-pwa-toolkit' ); ?>
				</p>
				<div class="adams-pwa-repeater" data-repeater="icons">
					<?php
					foreach ( $settings['icons'] as $index => $icon ) :
						$this->render_icon_row( $index, $icon );
					endforeach;
					?>
				</div>
				<p>
					<button type="button" class="button" data-repeater-add="icons"><?php esc_html_e( '+ Add icon', 'adams-pwa-toolkit' ); ?></button>
				</p>

				<table class="form-table" role="presentation">
					<tbody>
						<tr>
							<th scope="row"><?php esc_html_e( 'Apple touch icon', 'adams-pwa-toolkit' ); ?></th>
							<td>
								<?php $this->render_image_field( 'adams_pwa[apple_touch_icon]', $settings['apple_touch_icon'] ); ?>
								<p class="description"><?php esc_html_e( 'A 180 by 180 pixel icon. iOS ignores the manifest icons and uses this instead.', 'adams-pwa-toolkit' ); ?></p>
							</td>
						</tr>
					</tbody>
				</table>

				<h2><?php esc_html_e( 'Screenshots', 'adams-pwa-toolkit' ); ?></h2>
				<p class="description">
					<?php esc_html_e( 'Optional. Real raster screenshots (PNG, JPEG or WebP, 320 to 3840 pixels per side) unlock the richer app-store-style install dialog. Add at least one narrow entry for phones and one wide entry for desktop. A vector file will not work here no matter what type it is declared as.', 'adams-pwa-toolkit' ); ?>
				</p>
				<div class="adams-pwa-repeater" data-repeater="screenshots">
					<?php
					foreach ( $settings['screenshots'] as $index => $screenshot ) :
						$this->render_screenshot_row( $index, $screenshot );
					endforeach;
					?>
				</div>
				<p>
					<button type="button" class="button" data-repeater-add="screenshots"><?php esc_html_e( '+ Add screenshot', 'adams-pwa-toolkit' ); ?></button>
				</p>

				<?php submit_button( __( 'Save settings', 'adams-pwa-toolkit' ) ); ?>
			</form>

			<script type="text/html" id="tmpl-adams-pwa-icon-row">
				<?php $this->render_icon_row( '__INDEX__', Adams_PWA_Schema::sanitize_image( [] ) ); ?>
			</script>
			<script type="text/html" id="tmpl-adams-pwa-screenshot-row">
				<?php $this->render_screenshot_row( '__INDEX__', Adams_PWA_Schema::sanitize_image( [] ) ); ?>
			</script>
		</div>
		<?php
	}

	/**
	 * Validate and persist a submission.
	 *
	 * @return string Success notice text, or an empty string when nothing was saved.
	 */
	private function maybe_save() {
		if ( ! isset( $_POST[ self::NONCE_NAME ] ) ) :
			return '';
		endif;

		$nonce = sanitize_text_field( wp_unslash( $_POST[ self::NONCE_NAME ] ) );

		if ( ! wp_verify_nonce( $nonce, self::NONCE_ACTION ) ) :
			wp_die( esc_html__( 'Security check failed. Please try again.', 'adams-pwa-toolkit' ) );
		endif;

		if ( ! current_user_can( 'manage_options' ) ) :
			wp_die( esc_html__( 'You do not have permission to save these settings.', 'adams-pwa-toolkit' ) );
		endif;

		// Every value is sanitized by the schema on the next line.
		$raw = isset( $_POST['adams_pwa'] ) ? wp_unslash( $_POST['adams_pwa'] ) : []; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized

		Adams_PWA_Settings::save( $raw );

		return __( 'Settings saved.', 'adams-pwa-toolkit' );
	}

	/**
	 * Render a text input row.
	 *
	 * @param  string $key         Setting key.
	 * @param  string $label       Field label.
	 * @param  string $value       Current value.
	 * @param  string $description Help text. May contain a code tag.
	 * @return void
	 */
	private function text_row( $key, $label, $value, $description ) {
		$id = 'adams-pwa-' . str_replace( '_', '-', $key );
		?>
		<tr>
			<th scope="row"><label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $label ); ?></label></th>
			<td>
				<input type="text" id="<?php echo esc_attr( $id ); ?>" name="adams_pwa[<?php echo esc_attr( $key ); ?>]" value="<?php echo esc_attr( $value ); ?>" class="regular-text">
				<?php if ( $description ) : ?>
					<p class="description"><?php echo wp_kses( $description, [ 'code' => [] ] ); ?></p>
				<?php endif; ?>
			</td>
		</tr>
		<?php
	}

	/**
	 * Render a color input row.
	 *
	 * @param  string $key         Setting key.
	 * @param  string $label       Field label.
	 * @param  string $value       Current value.
	 * @param  string $description Help text.
	 * @return void
	 */
	private function color_row( $key, $label, $value, $description ) {
		$id = 'adams-pwa-' . str_replace( '_', '-', $key );
		?>
		<tr>
			<th scope="row"><label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $label ); ?></label></th>
			<td>
				<input type="color" id="<?php echo esc_attr( $id ); ?>" name="adams_pwa[<?php echo esc_attr( $key ); ?>]" value="<?php echo esc_attr( $value ); ?>">
				<code><?php echo esc_html( $value ); ?></code>
				<?php if ( $description ) : ?>
					<p class="description"><?php echo esc_html( $description ); ?></p>
				<?php endif; ?>
			</td>
		</tr>
		<?php
	}

	/**
	 * Render a select row.
	 *
	 * @param  string   $key         Setting key.
	 * @param  string   $label       Field label.
	 * @param  string   $value       Current value.
	 * @param  string[] $options     Allowed values.
	 * @param  string   $description Help text.
	 * @return void
	 */
	private function select_row( $key, $label, $value, $options, $description ) {
		$id = 'adams-pwa-' . str_replace( '_', '-', $key );
		?>
		<tr>
			<th scope="row"><label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $label ); ?></label></th>
			<td>
				<select id="<?php echo esc_attr( $id ); ?>" name="adams_pwa[<?php echo esc_attr( $key ); ?>]">
					<?php foreach ( $options as $option ) : ?>
						<option value="<?php echo esc_attr( $option ); ?>" <?php selected( $value, $option ); ?>><?php echo esc_html( $option ); ?></option>
					<?php endforeach; ?>
				</select>
				<?php if ( $description ) : ?>
					<p class="description"><?php echo esc_html( $description ); ?></p>
				<?php endif; ?>
			</td>
		</tr>
		<?php
	}

	/**
	 * Render the media picker control for one image reference.
	 *
	 * @param  string $name_base Field name prefix, for example `adams_pwa[icons][0]`.
	 * @param  array  $image     Image reference.
	 * @return void
	 */
	private function render_image_field( $name_base, $image ) {
		$url = Adams_PWA_Schema::resolve_image_url( $image );
		?>
		<span class="adams-pwa-image-field">
			<input type="hidden" name="<?php echo esc_attr( $name_base ); ?>[id]" value="<?php echo esc_attr( (string) $image['id'] ); ?>" data-image-id>
			<input type="url" name="<?php echo esc_attr( $name_base ); ?>[src]" value="<?php echo esc_attr( $image['src'] ); ?>" class="regular-text" placeholder="<?php esc_attr_e( 'Image URL', 'adams-pwa-toolkit' ); ?>" data-image-src>
			<button type="button" class="button" data-image-choose><?php esc_html_e( 'Choose', 'adams-pwa-toolkit' ); ?></button>
			<button type="button" class="button-link" data-image-clear><?php esc_html_e( 'Clear', 'adams-pwa-toolkit' ); ?></button>
			<?php if ( $url ) : ?>
				<br><img src="<?php echo esc_url( $url ); ?>" alt="" style="max-width:64px;height:auto;margin-top:6px;" data-image-preview>
			<?php else : ?>
				<img src="" alt="" style="display:none;max-width:64px;height:auto;margin-top:6px;" data-image-preview>
			<?php endif; ?>
		</span>
		<?php
	}

	/**
	 * Render one icon repeater row.
	 *
	 * @param  int|string $index Row index, or the template placeholder.
	 * @param  array      $icon  Icon row.
	 * @return void
	 */
	private function render_icon_row( $index, $icon ) {
		$icon = wp_parse_args(
			$icon,
			[
				'sizes'   => '',
				'type'    => '',
				'purpose' => 'any',
			]
		);

		$base = 'adams_pwa[icons][' . $index . ']';
		?>
		<div class="adams-pwa-repeater-row" style="border:1px solid #ccd0d4;background:#fff;padding:12px;margin-bottom:10px;">
			<p><?php $this->render_image_field( $base, $icon ); ?></p>
			<p>
				<label><?php esc_html_e( 'Sizes', 'adams-pwa-toolkit' ); ?>
					<input type="text" name="<?php echo esc_attr( $base ); ?>[sizes]" value="<?php echo esc_attr( $icon['sizes'] ); ?>" placeholder="512x512" size="12">
				</label>
				<label><?php esc_html_e( 'Type', 'adams-pwa-toolkit' ); ?>
					<input type="text" name="<?php echo esc_attr( $base ); ?>[type]" value="<?php echo esc_attr( $icon['type'] ); ?>" placeholder="image/png" size="14">
				</label>
				<label><?php esc_html_e( 'Purpose', 'adams-pwa-toolkit' ); ?>
					<select name="<?php echo esc_attr( $base ); ?>[purpose]">
						<?php foreach ( Adams_PWA_Schema::ICON_PURPOSES as $purpose ) : ?>
							<option value="<?php echo esc_attr( $purpose ); ?>" <?php selected( $icon['purpose'], $purpose ); ?>><?php echo esc_html( $purpose ); ?></option>
						<?php endforeach; ?>
					</select>
				</label>
				<button type="button" class="button-link delete" data-repeater-remove><?php esc_html_e( 'Remove', 'adams-pwa-toolkit' ); ?></button>
			</p>
		</div>
		<?php
	}

	/**
	 * Render one screenshot repeater row.
	 *
	 * @param  int|string $index      Row index, or the template placeholder.
	 * @param  array      $screenshot Screenshot row.
	 * @return void
	 */
	private function render_screenshot_row( $index, $screenshot ) {
		$screenshot = wp_parse_args(
			$screenshot,
			[
				'sizes'       => '',
				'type'        => '',
				'form_factor' => 'narrow',
				'label'       => '',
			]
		);

		$base = 'adams_pwa[screenshots][' . $index . ']';
		?>
		<div class="adams-pwa-repeater-row" style="border:1px solid #ccd0d4;background:#fff;padding:12px;margin-bottom:10px;">
			<p><?php $this->render_image_field( $base, $screenshot ); ?></p>
			<p>
				<label><?php esc_html_e( 'Sizes', 'adams-pwa-toolkit' ); ?>
					<input type="text" name="<?php echo esc_attr( $base ); ?>[sizes]" value="<?php echo esc_attr( $screenshot['sizes'] ); ?>" placeholder="540x720" size="12">
				</label>
				<label><?php esc_html_e( 'Type', 'adams-pwa-toolkit' ); ?>
					<input type="text" name="<?php echo esc_attr( $base ); ?>[type]" value="<?php echo esc_attr( $screenshot['type'] ); ?>" placeholder="image/png" size="14">
				</label>
				<label><?php esc_html_e( 'Form factor', 'adams-pwa-toolkit' ); ?>
					<select name="<?php echo esc_attr( $base ); ?>[form_factor]">
						<?php foreach ( Adams_PWA_Schema::FORM_FACTORS as $factor ) : ?>
							<option value="<?php echo esc_attr( $factor ); ?>" <?php selected( $screenshot['form_factor'], $factor ); ?>><?php echo esc_html( $factor ); ?></option>
						<?php endforeach; ?>
					</select>
				</label>
				<label><?php esc_html_e( 'Label', 'adams-pwa-toolkit' ); ?>
					<input type="text" name="<?php echo esc_attr( $base ); ?>[label]" value="<?php echo esc_attr( $screenshot['label'] ); ?>" size="20">
				</label>
				<button type="button" class="button-link delete" data-repeater-remove><?php esc_html_e( 'Remove', 'adams-pwa-toolkit' ); ?></button>
			</p>
		</div>
		<?php
	}
}
