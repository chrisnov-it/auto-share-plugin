<?php
/**
 * Auto Share Plugin Core Class
 *
 * @package AutoSharePlugin
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AutoSharePlugin {

	/**
	 * Constructor
	 */
	public function __construct() {
		// Hook into post publishing.
		add_action( 'publish_post', array( $this, 'share_post' ), 10, 2 );

		// Register settings.
		if ( is_admin() ) {
			add_action( 'admin_menu', array( $this, 'add_plugin_page' ) );
			add_action( 'admin_init', array( $this, 'page_init' ) );
		}
	}

	/**
	 * Run the plugin logic.
	 */
	public function run() {
		// Initialization logic if needed.
	}

	/**
	 * Sharing logic when a post is published.
	 *
	 * @param int     $ID   Post ID.
	 * @param WP_Post $post Post object.
	 */
	public function share_post( $ID, $post ) {
		// Don't share if it's an auto-draft or revision.
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		// Only share new posts, not updates (optional check).
		// if ( $post->post_date !== $post->post_modified ) return;

		$webhook_url = get_option( 'auto_share_webhook_url' );
		$template    = get_option( 'auto_share_message_template', '{title} - {url}' );

		if ( empty( $webhook_url ) ) {
			return;
		}

		$post_url   = get_permalink( $ID );
		$post_title = get_the_title( $ID );
		$excerpt    = get_the_excerpt( $post );

		// Replace placeholders in template.
		$message = str_replace(
			array( '{title}', '{url}', '{excerpt}' ),
			array( $post_title, $post_url, $excerpt ),
			$template
		);

		$this->send_share_request( $webhook_url, $post_url, $post_title, $message );
	}

	/**
	 * Send the webhook request.
	 *
	 * @param string $url      Webhook URL.
	 * @param string $post_url Post URL.
	 * @param string $title    Post title.
	 * @param string $message  Formatted message.
	 */
	private function send_share_request( $url, $post_url, $title, $message ) {
		$body = array(
			'title'   => $title,
			'url'     => $post_url,
			'message' => $message,
			'source'  => 'WordPress Auto-Share',
		);

		wp_remote_post(
			$url,
			array(
				'method'      => 'POST',
				'timeout'     => 45,
				'redirection' => 5,
				'httpversion' => '1.0',
				'blocking'    => false, // Non-blocking so user doesn't wait for social API response.
				'headers'     => array( 'Content-Type' => 'application/json' ),
				'body'        => wp_json_encode( $body ),
				'data_format' => 'body',
			)
		);
	}

	/**
	 * Add administration page.
	 */
	public function add_plugin_page() {
		add_options_page(
			'Auto Share Settings',
			'Auto Share',
			'manage_options',
			'auto-share-plugin',
			array( $this, 'create_admin_page' )
		);
	}

	/**
	 * Options page HTML.
	 */
	public function create_admin_page() {
		?>
		<div class="wrap">
			<h1>Auto Share Settings</h1>
			<p>Connect your WordPress to social media automation tools (Make.com, Zapier, Ayrshare) via Webhook.</p>
			<form method="post" action="options.php">
		<?php
		settings_fields( 'auto_share_option_group' );
		do_settings_sections( 'auto-share-plugin' );
		submit_button();
		?>
			</form>
		</div>
		<?php
	}

	/**
	 * Register and add settings.
	 */
	public function page_init() {
		register_setting(
			'auto_share_option_group',
			'auto_share_webhook_url',
			array( 'sanitize_callback' => 'esc_url_raw' )
		);

		register_setting(
			'auto_share_option_group',
			'auto_share_message_template',
			array( 'sanitize_callback' => 'sanitize_textarea_field' )
		);

		add_settings_section(
			'setting_section_id',
			'Webhook Configuration',
			null,
			'auto-share-plugin'
		);

		add_settings_field(
			'auto_share_webhook_url',
			'Webhook URL',
			array( $this, 'webhook_url_callback' ),
			'auto-share-plugin',
			'setting_section_id'
		);

		add_settings_field(
			'auto_share_message_template',
			'Message Template',
			array( $this, 'message_template_callback' ),
			'auto-share-plugin',
			'setting_section_id'
		);
	}

	/**
	 * Webhook URL field callback.
	 */
	public function webhook_url_callback() {
		$url = get_option( 'auto_share_webhook_url' );
		printf(
			'<input type="text" id="auto_share_webhook_url" name="auto_share_webhook_url" value="%s" class="regular-text" />',
			esc_attr( $url )
		);
		echo '<p class="description">Enter the Webhook URL from your automation platform (Make/Zapier).</p>';
	}

	/**
	 * Message template field callback.
	 */
	public function message_template_callback() {
		$template = get_option( 'auto_share_message_template', '{title} - {url}' );
		printf(
			'<textarea id="auto_share_message_template" name="auto_share_message_template" rows="3" class="large-text">%s</textarea>',
			esc_textarea( $template )
		);
		echo '<p class="description">Available tags: <code>{title}</code>, <code>{url}</code>, <code>{excerpt}</code>.</p>';
	}
}