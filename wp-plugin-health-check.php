<?php
/**
 * Plugin Name:       Plugin-Zustandsprüfung
 * Plugin URI:        https://github.com/Michele64/wp-plugin-health-check
 * Update URI:        https://github.com/Michele64/wp-plugin-health-check
 * Description:       Prüft alle installierten Plugins gegen das WordPress.org-Verzeichnis und meldet geschlossene, verwaiste oder lange nicht mehr gepflegte Plugins.
 * Version:           1.5.6
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Michele Chesi
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wp-plugin-health-check
 * Domain Path:       /languages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Automatic updates via the public GitHub repo.
 *
 * Only called in the backend, on cron and in WP-CLI (see below): updates are only
 * checked and installed there, so the frontend does not load the updater files.
 */
function pzp_init_updater() {
	if ( ! file_exists( __DIR__ . '/vendor/plugin-update-checker/plugin-update-checker.php' ) ) {
		return;
	}
	require_once __DIR__ . '/vendor/plugin-update-checker/plugin-update-checker.php';

	$pzp_update_checker = YahnisElsts\PluginUpdateChecker\v5\PucFactory::buildUpdateChecker(
		'https://github.com/Michele64/wp-plugin-health-check/',
		__FILE__,
		'wp-plugin-health-check'
	);

	// Optionales GitHub-Token gegen 403-Fehler (Rate-Limit/Abuse-Detection bei
	// Shared-Hosting-IPs). Token je Seite über wp-config.php-Konstante setzen:
	// define( 'WPHC_GITHUB_TOKEN', 'github_pat_...' );
	if ( defined( 'WPHC_GITHUB_TOKEN' ) && WPHC_GITHUB_TOKEN ) {
		$pzp_update_checker->setAuthentication( WPHC_GITHUB_TOKEN );
	}

	// Das "Details anzeigen"-Popup speist sich aus der readme.txt (Description,
	// Installation, Changelog, Upgrade Notice) — die aber nur auf Deutsch
	// existiert. Liegt für die aktuelle Website-Sprache eine eigene
	// readme-{locale}.txt im selben Format daneben, wird sie stattdessen
	// geparst (mit dem ohnehin schon geladenen PucReadmeParser) und ersetzt
	// diese Abschnitte. Fehlt die Datei (z. B. für Deutsch selbst oder eine
	// nicht übersetzte Locale), bleibt es beim deutschen Original aus PUC.
	$pzp_update_checker->addResultFilter(
		function ( $info ) {
			$locale = function_exists( 'get_user_locale' ) ? get_user_locale() : get_locale();
			$file   = __DIR__ . '/readme-' . $locale . '.txt';

			if ( ! file_exists( $file ) || ! class_exists( 'PucReadmeParser' ) ) {
				return $info;
			}

			$parser = new PucReadmeParser();
			$parsed = $parser->parse_readme_contents( file_get_contents( $file ) );

			if ( ! empty( $parsed['sections'] ) ) {
				$info->sections = array_merge( (array) $info->sections, $parsed['sections'] );
			}
			if ( isset( $parsed['upgrade_notice'][ $info->version ] ) ) {
				$info->upgrade_notice = $parsed['upgrade_notice'][ $info->version ];
			}

			return $info;
		}
	);
}

if ( is_admin() || wp_doing_cron() || ( defined( 'WP_CLI' ) && WP_CLI ) ) {
	pzp_init_updater();
}

final class PZP_Plugin_Health {

	/** Bis 1.1.x: Bericht als Transient (verfiel nach einer Woche). Nur noch zum Übernehmen. */
	const TRANSIENT = 'pzp_report';
	const OPTION    = 'pzp_settings';
	/** Ab 1.2.0: Bericht dauerhaft als Option, damit er auch bei monatlicher Prüfung nicht verfällt. */
	const REPORT_OPTION = 'pzp_report_data';
	const STATE_OPTION  = 'pzp_state';
	const CRON_HOOK     = 'pzp_weekly_scan';
	/** Einmaliger Erstlauf kurz nach der Einrichtung. */
	const INITIAL_HOOK  = 'pzp_initial_scan';
	/** Zwischenstand der schrittweisen Prüfung mit Fortschrittsanzeige. */
	const PARTIAL       = 'pzp_scan_partial';
	/** Verhindert, dass Cron und manueller Lauf gleichzeitig prüfen. */
	const LOCK          = 'pzp_scan_lock';
	const CAP       = 'activate_plugins';
	const SLUG      = 'plugin-zustandspruefung';
	const TD        = 'wp-plugin-health-check';

	/** Severity levels, ascending. */
	const LEVELS = array( 'ok' => 0, 'info' => 1, 'warnung' => 2, 'kritisch' => 3 );

	/** @var PZP_Plugin_Health|null */
	private static $instance = null;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Liest die Versionsnummer direkt aus dem Plugin-Header, statt sie ein
	 * zweites Mal fest im Code zu hinterlegen — so gibt es nur noch eine
	 * Stelle (den Header) plus die readme.txt, die bei einem Release
	 * synchron gehalten werden müssen.
	 */
	public static function version() {
		static $version = null;
		if ( null === $version ) {
			$data    = get_file_data( __FILE__, array( 'Version' => 'Version' ) );
			$version = $data['Version'];
		}
		return $version;
	}

	private function __construct() {
		add_action( 'init', array( $this, 'load_textdomain' ) );

		add_action( 'admin_menu', array( $this, 'register_page' ) );
		add_action( 'admin_init', array( $this, 'handle_actions' ) );

		add_filter( 'manage_plugins_columns', array( $this, 'add_column' ) );
		add_action( 'manage_plugins_custom_column', array( $this, 'render_column' ), 10, 3 );
		add_action( 'after_plugin_row', array( $this, 'render_warning_row' ), 10, 2 );
		add_action( 'admin_enqueue_scripts', array( $this, 'admin_styles' ) );

		add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), array( $this, 'action_links' ) );

		add_filter( 'cron_schedules', array( $this, 'add_cron_interval' ) );
		add_action( self::CRON_HOOK, array( $this, 'run_cron_scan' ) );
		add_action( self::INITIAL_HOOK, array( $this, 'run_cron_scan' ) );

		// Migration und Selbstheilung des Zeitplans (siehe maybe_upgrade()).
		add_action( 'admin_init', array( $this, 'maybe_upgrade' ) );

		// Schrittweise Prüfung mit Fortschrittsanzeige.
		add_action( 'wp_ajax_pzp_scan_start', array( $this, 'ajax_scan_start' ) );
		add_action( 'wp_ajax_pzp_scan_step', array( $this, 'ajax_scan_step' ) );
		add_action( 'wp_ajax_pzp_scan_finish', array( $this, 'ajax_scan_finish' ) );
	}

	/**
	 * Loads the translation files from /languages, since this plugin
	 * isn't hosted on WordPress.org (where this happens automatically).
	 */
	public function load_textdomain() {
		load_plugin_textdomain( self::TD, false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
	}

	/**
	 * Custom intervals instead of the core schedules, so availability
	 * doesn't depend on the WordPress version.
	 */
	public function add_cron_interval( $schedules ) {
		$schedules['pzp_daily'] = array(
			'interval' => DAY_IN_SECONDS,
			'display'  => __( 'Täglich (Plugin-Zustandsprüfung)', self::TD ),
		);
		$schedules['pzp_weekly'] = array(
			'interval' => WEEK_IN_SECONDS,
			'display'  => __( 'Wöchentlich (Plugin-Zustandsprüfung)', self::TD ),
		);
		$schedules['pzp_monthly'] = array(
			'interval' => MONTH_IN_SECONDS,
			'display'  => __( 'Monatlich (Plugin-Zustandsprüfung)', self::TD ),
		);
		return $schedules;
	}

	/** Selectable frequencies: key = cron interval suffix. */
	public function frequencies() {
		return array(
			'daily'   => __( 'Täglich', self::TD ),
			'weekly'  => __( 'Wöchentlich', self::TD ),
			'monthly' => __( 'Monatlich', self::TD ),
		);
	}

	/* ---------------------------------------------------------------------
	 * Settings
	 * ------------------------------------------------------------------ */

	public function settings() {
		$stored = get_option( self::OPTION, array() );
		$stored = is_array( $stored ) ? $stored : array();

		// Einstellungen aus Version < 1.2.0: Die automatische Prüfung hing damals
		// am E-Mail-Haken und nutzte dessen Intervall. Das Verhalten bleibt
		// erhalten, bis es auf der Einstellungsseite geändert wird.
		if ( $stored && ! isset( $stored['auto_scan'] ) ) {
			$stored['auto_scan'] = empty( $stored['email_notify'] ) ? 0 : 1;
			if ( isset( $stored['email_frequency'] ) ) {
				$stored['scan_frequency'] = $stored['email_frequency'];
			}
		}

		$defaults = array(
			'stale_months'    => 24,
			'notice_months'   => 12,
			'auto_scan'       => 1,
			'scan_frequency'  => 'weekly',
			'scan_time'       => '03:00',
			'scan_weekday'    => 1,
			'scan_monthday'   => 1,
			'email_notify'    => 1,
			'email_only_new'  => 1,
			'email_to'        => get_option( 'admin_email' ),
		);

		$settings = wp_parse_args( $stored, $defaults );

		if ( ! array_key_exists( $settings['scan_frequency'], $this->frequencies() ) ) {
			$settings['scan_frequency'] = 'weekly';
		}
		$settings['scan_time']     = $this->sanitize_time( $settings['scan_time'] );
		$settings['scan_weekday']  = min( 7, max( 1, (int) $settings['scan_weekday'] ) );
		$settings['scan_monthday'] = min( 28, max( 1, (int) $settings['scan_monthday'] ) );

		return $settings;
	}

	/** Gültige Uhrzeit "HH:MM" oder der Standard 03:00. */
	private function sanitize_time( $time ) {
		return preg_match( '/^([01]\d|2[0-3]):[0-5]\d$/', (string) $time ) ? (string) $time : '03:00';
	}

	/** Interner Zustand (Version, letzter Auto-Lauf, bereits gemeldete Plugins). */
	private function state() {
		return wp_parse_args(
			(array) get_option( self::STATE_OPTION, array() ),
			array(
				'version'  => '',
				'last_auto' => 0,
				'notified' => array(),
				'schedule_sig' => '',
			)
		);
	}

	private function update_state( array $patch ) {
		update_option( self::STATE_OPTION, array_merge( $this->state(), $patch ), false );
	}

	/* ---------------------------------------------------------------------
	 * Scan
	 * ------------------------------------------------------------------ */

	/**
	 * Runs the full scan in one go (cron and the non-JavaScript fallback)
	 * and stores the result.
	 * Calls the WordPress.org API once per plugin — with many plugins
	 * this takes a while, so it never runs on page load.
	 *
	 * @param string $source 'auto' (cron) or 'manual'.
	 * @return array|null Null if another scan is already running.
	 */
	public function scan( $source = 'manual' ) {
		if ( get_transient( self::LOCK ) ) {
			return null;
		}
		set_transient( self::LOCK, time(), 10 * MINUTE_IN_SECONDS );

		@set_time_limit( 300 );

		$context = $this->scan_context();
		$report  = array();

		foreach ( $this->installed_plugins() as $file => $data ) {
			$report[ $file ] = $this->scan_item( $file, $data, $context );
		}

		$result = $this->save_report( $report, $source );

		delete_transient( self::LOCK );

		return $result;
	}

	private function installed_plugins() {
		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		return get_plugins();
	}

	/** Data shared by all single-plugin checks of one scan. */
	private function scan_context() {
		if ( ! function_exists( 'plugins_api' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin-install.php';
		}

		return array(
			'active'   => (array) get_option( 'active_plugins', array() ),
			'known'    => $this->slugs_known_to_wporg(),
			'settings' => $this->settings(),
		);
	}

	/**
	 * Checks one plugin against the WordPress.org directory.
	 *
	 * @param string $file    Plugin file relative to the plugins directory.
	 * @param array  $data    Plugin header data from get_plugins().
	 * @param array  $context See scan_context().
	 * @return array
	 */
	private function scan_item( $file, $data, $context ) {
		$settings = $context['settings'];
		$slug     = $this->slug_from_file( $file );

		$item = array(
			'file'         => $file,
			'name'         => isset( $data['Name'] ) ? $data['Name'] : $file,
			'slug'         => $slug,
			'version'      => isset( $data['Version'] ) ? $data['Version'] : '',
			'active'       => in_array( $file, $context['active'], true ),
			'last_updated' => '',
			'tested'       => '',
			'in_repo'      => false,
			'level'        => 'ok',
			'messages'     => array(),
		);

		// Plugins mit eigenem Update-Weg (Header "Update URI" auf einen anderen
		// Host) bezieht WordPress nicht von WordPress.org; ein Treffer mit
		// gleichem Ordnernamen wäre ohnehin ein anderes Plugin. Liegt das
		// Plugin auf GitHub, wird es anhand von letztem Release und readme.txt
		// nach denselben Kriterien bewertet wie ein Verzeichnis-Plugin.
		$update_host = $this->update_uri_host( $data );
		if ( '' !== $update_host ) {
			$item['source'] = 'custom';

			$repo = 'github.com' === $update_host ? $this->github_repo( $data ) : null;

			if ( ! $repo ) {
				$this->flag(
					$item,
					'info',
					sprintf( __( 'Aktualisiert sich über %s (Update URI) und nicht über WordPress.org. Die Aktualität wird nicht gegen das Verzeichnis geprüft.', self::TD ), $update_host )
				);
				return $item;
			}

			$github = $this->github_info( $repo[0], $repo[1] );

			if ( is_wp_error( $github ) ) {
				$this->flag( $item, 'info', __( 'Aktualisiert sich über GitHub (Update URI), aber GitHub war nicht abrufbar. Die Aktualität konnte nicht geprüft werden.', self::TD ) );
				return $item;
			}

			$item['source']       = 'github';
			$item['last_updated'] = $github['last_updated'];
			$item['tested']       = $github['tested'];

			$this->evaluate_age( $item, $settings );
			return $item;
		}

		$info = plugins_api(
			'plugin_information',
			array(
				'slug'   => $slug,
				'fields' => array(
					'last_updated'      => true,
					'tested'            => true,
					'active_installs'   => true,
					'sections'          => false,
					'short_description' => false,
					'banners'           => false,
					'icons'             => false,
					'screenshots'       => false,
					'ratings'           => false,
					'reviews'           => false,
					'contributors'      => false,
					'versions'          => false,
					'tags'              => false,
					'homepage'          => false,
					'donate_link'       => false,
				),
			)
		);

		if ( is_wp_error( $info ) ) {
			if ( in_array( $file, $context['known'], true ) ) {
				// WordPress still recognizes the plugin as a directory plugin, but the API no longer does.
				$this->flag( $item, 'kritisch', __( 'Nicht mehr im Verzeichnis abrufbar. Das Plugin wurde vermutlich geschlossen — als Grund kommen ein Rückzug durch den Autor, ein Richtlinienverstoß oder eine Sicherheitslücke infrage.', self::TD ) );
			} else {
				$this->flag( $item, 'info', __( 'Stammt nicht aus dem WordPress.org-Verzeichnis. Bei Premium-Plugins ist das normal; die Aktualität muss dann beim Anbieter geprüft werden.', self::TD ) );
			}
			return $item;
		}

		$item['in_repo']      = true;
		$item['last_updated'] = isset( $info->last_updated ) ? $info->last_updated : '';
		$item['tested']       = isset( $info->tested ) ? $info->tested : '';

		$this->evaluate_age( $item, $settings );

		return $item;
	}

	/**
	 * Bewertet Alter des letzten Updates und „Getestet bis" — für Verzeichnis-
	 * und GitHub-Plugins nach denselben Kriterien.
	 */
	private function evaluate_age( &$item, $settings ) {
		$months = $this->months_since( $item['last_updated'] );

		if ( null !== $months ) {
			if ( $months >= (int) $settings['stale_months'] ) {
				$this->flag(
					$item,
					'kritisch',
					sprintf( __( 'Seit %d Monaten kein Update. Für ein Plugin auf einer produktiven Seite ist das ein Ersatzkandidat.', self::TD ), $months )
				);
			} elseif ( $months >= (int) $settings['notice_months'] ) {
				$this->flag(
					$item,
					'warnung',
					sprintf( __( 'Seit %d Monaten kein Update.', self::TD ), $months )
				);
			}
		}

		if ( $item['tested'] && version_compare( $item['tested'], $this->wp_major(), '<' ) ) {
			$this->flag(
				$item,
				'warnung',
				sprintf(
					__( 'Nur bis WordPress %1$s getestet, installiert ist %2$s.', self::TD ),
					$item['tested'],
					$this->wp_major()
				)
			);
		}
	}

	/** Owner und Repository aus der Update URI (github.com/<owner>/<repo>) oder null. */
	private function github_repo( $data ) {
		$path  = trim( (string) wp_parse_url( (string) $data['UpdateURI'], PHP_URL_PATH ), '/' );
		$parts = explode( '/', $path );

		if ( count( $parts ) < 2 ) {
			return null;
		}

		$owner = $parts[0];
		$repo  = preg_replace( '/\.git$/', '', $parts[1] );

		if ( ! preg_match( '/^[A-Za-z0-9_.-]+$/', $owner ) || ! preg_match( '/^[A-Za-z0-9_.-]+$/', $repo ) ) {
			return null;
		}

		return array( $owner, $repo );
	}

	/**
	 * Holt Datum des letzten Releases und „Tested up to" aus der readme.txt.
	 *
	 * Der Release-Feed und raw.githubusercontent.com zählen nicht gegen das
	 * strenge Abfragelimit der GitHub-API (60/Stunde je IP); nur ohne Release
	 * wird die API als Rückfall genutzt (mit Token, falls definiert).
	 *
	 * @return array|WP_Error array( 'last_updated' => string, 'tested' => string )
	 */
	private function github_info( $owner, $repo ) {
		$args = array(
			'timeout'    => 10,
			'user-agent' => 'wp-plugin-health-check',
		);

		$last_updated = '';
		$ref          = 'HEAD';

		$feed = wp_remote_get( sprintf( 'https://github.com/%s/%s/releases.atom', $owner, $repo ), $args );
		if ( is_wp_error( $feed ) ) {
			return $feed;
		}
		if ( 200 !== (int) wp_remote_retrieve_response_code( $feed ) ) {
			return new WP_Error( 'pzp_github', 'HTTP ' . (int) wp_remote_retrieve_response_code( $feed ) );
		}

		$xml = (string) wp_remote_retrieve_body( $feed );
		if ( preg_match( '#<entry>(.*?)</entry>#s', $xml, $entry ) ) {
			if ( preg_match( '#<updated>([^<]+)</updated>#', $entry[1], $m ) ) {
				$last_updated = $m[1];
			}
			if ( preg_match( '#href="[^"]*/releases/tag/([^"]+)"#', $entry[1], $m ) ) {
				$ref = $m[1];
			}
		}

		if ( '' === $last_updated ) {
			// Noch kein Release: Zeitpunkt des letzten Pushs über die API.
			if ( defined( 'WPHC_GITHUB_TOKEN' ) && WPHC_GITHUB_TOKEN ) {
				$args['headers'] = array( 'Authorization' => 'Bearer ' . WPHC_GITHUB_TOKEN );
			}
			$api = wp_remote_get( sprintf( 'https://api.github.com/repos/%s/%s', $owner, $repo ), $args );
			if ( is_wp_error( $api ) ) {
				return $api;
			}
			$json = json_decode( (string) wp_remote_retrieve_body( $api ), true );
			if ( 200 !== (int) wp_remote_retrieve_response_code( $api ) || empty( $json['pushed_at'] ) ) {
				return new WP_Error( 'pzp_github', 'HTTP ' . (int) wp_remote_retrieve_response_code( $api ) );
			}
			$last_updated = $json['pushed_at'];
		}

		$tested = '';
		$readme = wp_remote_get( sprintf( 'https://raw.githubusercontent.com/%s/%s/%s/readme.txt', $owner, $repo, $ref ), array_diff_key( $args, array( 'headers' => 1 ) ) );
		if ( ! is_wp_error( $readme ) && 200 === (int) wp_remote_retrieve_response_code( $readme ) ) {
			if ( preg_match( '/^Tested up to:\s*([0-9]+(?:\.[0-9]+){0,2})/mi', (string) wp_remote_retrieve_body( $readme ), $m ) ) {
				$tested = $m[1];
			}
		}

		return array(
			'last_updated' => $last_updated,
			'tested'       => $tested,
		);
	}

	/**
	 * Sorts and stores a finished report. Stored as an option (not a
	 * transient) so it survives until the next scan, however long the
	 * interval is.
	 */
	private function save_report( array $items, $source ) {
		uasort( $items, array( $this, 'sort_by_severity' ) );

		$result = array(
			'generated' => time(),
			'source'    => 'auto' === $source ? 'auto' : 'manual',
			'wp'        => $this->wp_major(),
			'items'     => $items,
		);

		update_option( self::REPORT_OPTION, $result, false );

		return $result;
	}

	public function get_report() {
		$report = get_option( self::REPORT_OPTION, null );
		if ( is_array( $report ) && isset( $report['items'] ) ) {
			return $report;
		}

		// Bericht aus Version < 1.2.0, falls noch nicht übernommen.
		$legacy = get_transient( self::TRANSIENT );
		return is_array( $legacy ) ? $legacy : null;
	}

	/* ---------------------------------------------------------------------
	 * Schrittweise Prüfung (AJAX) mit Fortschrittsanzeige
	 * ------------------------------------------------------------------ */

	private function ajax_guard() {
		if ( ! current_user_can( self::CAP ) ) {
			wp_send_json_error( array( 'message' => __( 'Keine Berechtigung.', self::TD ) ), 403 );
		}
		check_ajax_referer( 'pzp_scan', 'nonce' );
	}

	public function ajax_scan_start() {
		$this->ajax_guard();

		delete_transient( self::PARTIAL );
		set_transient( self::PARTIAL, array(), HOUR_IN_SECONDS );

		$plugins = array();
		foreach ( $this->installed_plugins() as $file => $data ) {
			$plugins[] = array(
				'file' => $file,
				'name' => isset( $data['Name'] ) ? $data['Name'] : $file,
			);
		}

		wp_send_json_success( array( 'plugins' => $plugins ) );
	}

	public function ajax_scan_step() {
		$this->ajax_guard();

		@set_time_limit( 120 );

		$file      = isset( $_POST['file'] ) ? sanitize_text_field( wp_unslash( $_POST['file'] ) ) : '';
		$installed = $this->installed_plugins();

		if ( '' === $file || ! isset( $installed[ $file ] ) ) {
			wp_send_json_error( array( 'message' => __( 'Unbekanntes Plugin.', self::TD ) ) );
		}

		$partial          = (array) get_transient( self::PARTIAL );
		$partial[ $file ] = $this->scan_item( $file, $installed[ $file ], $this->scan_context() );
		set_transient( self::PARTIAL, $partial, HOUR_IN_SECONDS );

		wp_send_json_success( array( 'level' => $partial[ $file ]['level'] ) );
	}

	public function ajax_scan_finish() {
		$this->ajax_guard();

		$partial = (array) get_transient( self::PARTIAL );
		delete_transient( self::PARTIAL );

		// Nur Plugins übernehmen, die es noch gibt.
		$items = array_intersect_key( $partial, $this->installed_plugins() );
		$this->save_report( $items, 'manual' );

		wp_send_json_success(
			array(
				'redirect' => add_query_arg( 'pzp_scanned', (string) time(), admin_url( 'tools.php?page=' . self::SLUG ) ),
			)
		);
	}

	/**
	 * Plugin files that WordPress itself associates with the directory.
	 * Basis for distinguishing between "closed" and "premium"/self-hosted.
	 *
	 * The update_plugins transient is populated not only by WordPress.org's
	 * own check, but by every third-party update checker that hooks into it
	 * (e.g. the Plugin Update Checker library this very plugin uses for its
	 * GitHub-based updates). Genuine wordpress.org entries are identifiable
	 * by an `id` in the form "w.org/plugins/<slug>" — third-party updaters
	 * never use that format, so we only count those as "known to wp.org".
	 */
	private function slugs_known_to_wporg() {
		$updates = get_site_transient( 'update_plugins' );
		$known   = array();

		if ( is_object( $updates ) ) {
			foreach ( array( 'response', 'no_update' ) as $bucket ) {
				if ( empty( $updates->$bucket ) ) {
					continue;
				}
				foreach ( (array) $updates->$bucket as $file => $entry ) {
					$id = is_object( $entry ) && isset( $entry->id ) ? $entry->id : '';
					if ( 0 === strpos( $id, 'w.org/plugins/' ) ) {
						$known[] = $file;
					}
				}
			}
		}

		return $known;
	}

	private function slug_from_file( $file ) {
		if ( false === strpos( $file, '/' ) ) {
			return basename( $file, '.php' );
		}
		return dirname( $file );
	}

	/**
	 * Splits a comma-separated string of email addresses, validates each
	 * one, and returns a comma-separated string of the valid addresses plus
	 * an array of the ones that were rejected.
	 *
	 * @param string $raw
	 * @return array{0: string, 1: string[]}
	 */
	private function sanitize_email_list( $raw ) {
		$valid   = array();
		$invalid = array();

		foreach ( explode( ',', (string) $raw ) as $address ) {
			$address = trim( $address );
			if ( '' === $address ) {
				continue;
			}
			if ( is_email( $address ) ) {
				$valid[] = $address;
			} else {
				$invalid[] = $address;
			}
		}

		return array( implode( ', ', $valid ), $invalid );
	}

	private function months_since( $date ) {
		if ( ! $date ) {
			return null;
		}
		$ts = strtotime( $date );
		if ( ! $ts ) {
			return null;
		}
		return (int) floor( ( time() - $ts ) / MONTH_IN_SECONDS );
	}

	private function wp_major() {
		$parts = explode( '.', get_bloginfo( 'version' ) );
		return isset( $parts[1] ) ? $parts[0] . '.' . $parts[1] : $parts[0];
	}

	/**
	 * Host der "Update URI" eines Plugins, wenn sie auf einen anderen Host
	 * als WordPress.org zeigt, sonst ein leerer String.
	 */
	private function update_uri_host( $data ) {
		$uri = isset( $data['UpdateURI'] ) ? trim( (string) $data['UpdateURI'] ) : '';
		if ( '' === $uri ) {
			return '';
		}

		$host = strtolower( (string) wp_parse_url( $uri, PHP_URL_HOST ) );
		if ( '' === $host || 'wordpress.org' === $host || 'w.org' === $host || '.wordpress.org' === substr( $host, -14 ) ) {
			return '';
		}

		return $host;
	}

	/** Beschriftung des Zustands; Plugins mit eigenem Update-Weg bekommen ein eigenes Etikett. */
	private function level_label( $item, $labels ) {
		if ( 'info' === $item['level'] && ! empty( $item['source'] ) && 'custom' === $item['source'] ) {
			return __( 'Eigener Update-Weg', self::TD );
		}
		return $labels[ $item['level'] ];
	}

	private function flag( &$item, $level, $message ) {
		$item['messages'][] = $message;
		if ( self::LEVELS[ $level ] > self::LEVELS[ $item['level'] ] ) {
			$item['level'] = $level;
		}
	}

	private function sort_by_severity( $a, $b ) {
		$diff = self::LEVELS[ $b['level'] ] - self::LEVELS[ $a['level'] ];
		if ( 0 !== $diff ) {
			return $diff;
		}
		return strcasecmp( $a['name'], $b['name'] );
	}

	/* ---------------------------------------------------------------------
	 * Cron
	 * ------------------------------------------------------------------ */

	/**
	 * Wird vom Cron aufgerufen (regelmäßig und einmalig als Erstlauf):
	 * prüft alle Plugins und benachrichtigt bei Bedarf.
	 */
	public function run_cron_scan() {
		// Zuerst den nächsten Termin einplanen: Der Zeitplan bleibt so auch
		// dann erhalten, wenn dieser Lauf scheitert oder gesperrt ist.
		if ( $this->settings()['auto_scan'] ) {
			$this->schedule_next();
		}

		$result = $this->scan( 'auto' );

		if ( null === $result ) {
			return; // Es läuft bereits eine Prüfung.
		}

		$this->update_state( array( 'last_auto' => time() ) );
		$this->maybe_notify( $result );
	}

	private function maybe_notify( $result ) {
		$settings = $this->settings();

		if ( empty( $settings['email_notify'] ) ) {
			return;
		}

		$critical = array_filter(
			$result['items'],
			static function ( $item ) {
				return 'kritisch' === $item['level'];
			}
		);

		// Veraltetes WordPress/PHP (Handlungsbedarf) wird wie ein kritisches Plugin gemeldet.
		$env_critical = array();
		foreach ( $this->environment_rows() as $row ) {
			if ( 'kritisch' === $row['level'] ) {
				$env_critical[ 'env:' . strtolower( $row['name'] ) ] = $row;
			}
		}

		$all_keys = array_merge( array_keys( $critical ), array_keys( $env_critical ) );
		$state    = $this->state();

		if ( ! $all_keys ) {
			// Nichts mehr offen: Merkliste leeren, damit ein erneuter Befund wieder gemeldet wird.
			if ( $state['notified'] ) {
				$this->update_state( array( 'notified' => array() ) );
			}
			return;
		}

		$new = array_diff( $all_keys, (array) $state['notified'] );

		if ( ! empty( $settings['email_only_new'] ) && ! $new ) {
			return;
		}

		$lines = array();
		foreach ( $critical as $file => $item ) {
			$lines[] = sprintf( '- %s (%s)', $item['name'], implode( ' ', $item['messages'] ) );
		}
		foreach ( $env_critical as $row ) {
			$lines[] = sprintf( '- %s %s (%s)', $row['name'], $row['version'], implode( ' ', $row['messages'] ) );
		}

		// Umgebung der Website (Produktnamen, daher nicht übersetzt).
		$environment = sprintf( 'WordPress %1$s / PHP %2$s', get_bloginfo( 'version' ), PHP_VERSION );

		$site = wp_specialchars_decode( get_bloginfo( 'name' ) );
		if ( $critical ) {
			$subject = sprintf( __( '[%1$s] %2$d Plugins brauchen Aufmerksamkeit', self::TD ), $site, count( $critical ) );
		} else {
			$subject = sprintf( __( '[%s] WordPress/PHP braucht Aufmerksamkeit', self::TD ), $site );
		}

		$sent = wp_mail(
			$settings['email_to'],
			$subject,
			implode( "\n", $lines ) . "\n\n" . $environment . "\n" . admin_url( 'tools.php?page=' . self::SLUG )
		);

		if ( $sent ) {
			$this->update_state( array( 'notified' => $all_keys ) );
		}
	}

	/**
	 * Übernimmt Altdaten nach einem Update und stellt sicher, dass der
	 * Zeitplan zu den Einstellungen passt. Läuft im Admin-Bereich; ist ein
	 * Plugin-Update per Update-Checker eingespielt worden (ohne erneute
	 * Aktivierung), greift das hier beim nächsten Aufruf des Dashboards.
	 */
	public function maybe_upgrade() {
		$state = $this->state();

		if ( self::version() !== $state['version'] ) {
			$legacy = get_transient( self::TRANSIENT );
			if ( is_array( $legacy ) && false === get_option( self::REPORT_OPTION, false ) ) {
				update_option( self::REPORT_OPTION, $legacy, false );
			}
			delete_transient( self::TRANSIENT );
			$this->update_state( array( 'version' => self::version() ) );
		}

		$this->ensure_schedule();
	}

	/**
	 * Bringt den Cron in Einklang mit den Einstellungen:
	 *  - automatische Prüfung aus      -> alles abräumen
	 *  - Termin fehlt oder veraltet    -> neu planen (auch Einstellung geändert,
	 *    oder wiederkehrender Cron aus Version < 1.3.0)
	 *  - noch nie geprüft              -> einmaligen Erstlauf einplanen
	 * Ist idempotent und billig, daher gefahrlos bei jedem Admin-Aufruf.
	 */
	private function ensure_schedule() {
		$settings = $this->settings();

		if ( empty( $settings['auto_scan'] ) ) {
			wp_clear_scheduled_hook( self::CRON_HOOK );
			wp_clear_scheduled_hook( self::INITIAL_HOOK );
			return;
		}

		$state = $this->state();

		// wp_get_schedule() liefert nur bei wiederkehrenden Ereignissen etwas.
		if (
			! wp_next_scheduled( self::CRON_HOOK )
			|| wp_get_schedule( self::CRON_HOOK )
			|| $state['schedule_sig'] !== $this->schedule_signature( $settings )
		) {
			$this->schedule_next( $settings );
		}

		if ( ! $this->get_report() && ! wp_next_scheduled( self::INITIAL_HOOK ) ) {
			wp_schedule_single_event( time() + MINUTE_IN_SECONDS, self::INITIAL_HOOK );
		}
	}

	private function schedule_signature( $settings ) {
		return md5( implode( '|', array( $settings['scan_frequency'], $settings['scan_time'], $settings['scan_weekday'], $settings['scan_monthday'] ) ) );
	}

	/**
	 * Plant genau einen Termin, den nächsten laut Einstellung. Nach jedem
	 * Lauf wird der übernächste geplant (statt eines festen Intervalls),
	 * damit Uhrzeit, Wochentag und Monatstag exakt eingehalten werden.
	 */
	private function schedule_next( $settings = null ) {
		$settings = $settings ? $settings : $this->settings();

		wp_clear_scheduled_hook( self::CRON_HOOK );
		wp_schedule_single_event( $this->next_run( $settings, time() ), self::CRON_HOOK );
		$this->update_state( array( 'schedule_sig' => $this->schedule_signature( $settings ) ) );
	}

	/**
	 * Nächster Termin nach $from (Unix-Zeitstempel), gerechnet in der
	 * Zeitzone der Website.
	 */
	private function next_run( $settings, $from ) {
		$tz   = wp_timezone();
		$now  = ( new DateTimeImmutable( '@' . (int) $from ) )->setTimezone( $tz );
		list( $hour, $minute ) = array_map( 'intval', explode( ':', $settings['scan_time'] ) );
		$next = $now->setTime( $hour, $minute, 0 );

		switch ( $settings['scan_frequency'] ) {
			case 'weekly':
				$diff = ( (int) $settings['scan_weekday'] - (int) $next->format( 'N' ) + 7 ) % 7;
				$next = $next->modify( '+' . $diff . ' days' );
				if ( $next <= $now ) {
					$next = $next->modify( '+7 days' );
				}
				break;

			case 'monthly':
				$day  = (int) $settings['scan_monthday'];
				$next = $next->setDate( (int) $next->format( 'Y' ), (int) $next->format( 'n' ), $day );
				if ( $next <= $now ) {
					$first = $next->modify( 'first day of next month' );
					$next  = $first->setDate( (int) $first->format( 'Y' ), (int) $first->format( 'n' ), $day );
				}
				break;

			default: // daily
				if ( $next <= $now ) {
					$next = $next->modify( '+1 day' );
				}
		}

		return $next->getTimestamp();
	}

	/* ---------------------------------------------------------------------
	 * Plugins list: column and warning row
	 * ------------------------------------------------------------------ */

	public function add_column( $columns ) {
		$columns['pzp_health'] = esc_html__( 'Zustand', self::TD );
		return $columns;
	}

	/**
	 * Link to the report page from the plugins list.
	 * The anchor jumps straight to the settings, which sit on the same
	 * page below the report.
	 */
	public function action_links( $links ) {
		$link = sprintf(
			'<a href="%s">%s</a>',
			esc_url( admin_url( 'tools.php?page=' . self::SLUG . '#pzp-einstellungen' ) ),
			esc_html__( 'Einstellungen', self::TD )
		);
		array_unshift( $links, $link );
		return $links;
	}

	public function render_column( $column, $file, $data ) {
		if ( 'pzp_health' !== $column ) {
			return;
		}

		$report = $this->get_report();
		if ( ! $report || ! isset( $report['items'][ $file ] ) ) {
			printf(
				'<span aria-hidden="true">&ndash;</span><span class="screen-reader-text">%s</span>',
				esc_html__( 'Noch nicht geprüft', self::TD )
			);
			return;
		}

		$item  = $report['items'][ $file ];
		$color = array(
			'ok'       => '#008a20',
			'info'     => '#646970',
			'warnung'  => '#996800',
			'kritisch' => '#d63638',
		);
		$label = array(
			'ok'       => __( 'Gepflegt', self::TD ),
			'info'     => __( 'Externe Quelle', self::TD ),
			'warnung'  => __( 'Prüfen', self::TD ),
			'kritisch' => __( 'Handlungsbedarf', self::TD ),
		);

		printf(
			'<strong style="color:%1$s">%2$s</strong>',
			esc_attr( $color[ $item['level'] ] ),
			esc_html( $this->level_label( $item, $label ) )
		);

		if ( $item['last_updated'] ) {
			printf(
				'<br><span class="description">%s</span>',
				esc_html( sprintf( __( 'Update: %s', self::TD ), date_i18n( 'M Y', strtotime( $item['last_updated'] ) ) ) )
			);
		}
	}

	public function render_warning_row( $file, $data ) {
		$report = $this->get_report();
		if ( ! $report || ! isset( $report['items'][ $file ] ) ) {
			return;
		}

		$item = $report['items'][ $file ];
		if ( in_array( $item['level'], array( 'ok', 'info' ), true ) ) {
			return;
		}

		$columns = 4;
		if ( isset( $GLOBALS['wp_list_table'] ) && method_exists( $GLOBALS['wp_list_table'], 'get_column_count' ) ) {
			$columns = $GLOBALS['wp_list_table']->get_column_count();
		}

		$border = 'kritisch' === $item['level'] ? '#d63638' : '#dba617';
		?>
		<tr class="plugin-update-tr pzp-warning-tr<?php echo $item['active'] ? ' active' : ''; ?>">
			<td colspan="<?php echo (int) $columns; ?>" class="plugin-update colspanchange">
				<div class="update-message notice inline notice-alt" style="border-left-color:<?php echo esc_attr( $border ); ?>">
					<p><?php echo esc_html( implode( ' ', $item['messages'] ) ); ?></p>
				</div>
			</td>
		</tr>
		<?php
	}

	/**
	 * Removes the divider between a plugin and its warning row, so both
	 * read as one unit and the warning isn't mistaken for belonging to
	 * the plugin listed below it.
	 */
	public function admin_styles( $hook ) {
		if ( 'plugins.php' !== $hook ) {
			return;
		}

		$css = '
		.plugins tr:has(+ tr.pzp-warning-tr) > td,
		.plugins tr:has(+ tr.pzp-warning-tr) > th {
			box-shadow: none;
			border-bottom: 0;
		}
		.plugins tr.pzp-warning-tr > td.plugin-update {
			border-top: 0;
		}
		.plugins tr.pzp-warning-tr .update-message {
			margin: 0 20px 12px 40px;
		}';

		wp_add_inline_style( 'list-tables', $css );
	}

	/* ---------------------------------------------------------------------
	 * Report page
	 * ------------------------------------------------------------------ */

	public function register_page() {
		add_management_page(
			__( 'Plugin-Zustandsprüfung', self::TD ),
			__( 'Plugin-Zustand', self::TD ),
			self::CAP,
			self::SLUG,
			array( $this, 'render_page' )
		);
	}

	public function handle_actions() {
		if ( ! isset( $_POST['pzp_action'] ) || ! current_user_can( self::CAP ) ) {
			return;
		}

		check_admin_referer( 'pzp_action' );

		if ( 'scan' === $_POST['pzp_action'] ) {
			$this->scan( 'manual' );
			// Zeitstempel statt fixem '1', damit die Redirect-URL bei jedem
			// Scan eindeutig ist -- sonst hält der Browser die zuletzt für
			// diese (sonst identische) URL gemerkte Scrollposition fest.
			$redirect = add_query_arg( 'pzp_scanned', (string) time(), admin_url( 'tools.php?page=' . self::SLUG ) );
		} else {
			$frequency = sanitize_key( wp_unslash( $_POST['scan_frequency'] ?? 'weekly' ) );
			if ( ! array_key_exists( $frequency, $this->frequencies() ) ) {
				$frequency = 'weekly';
			}

			$email_raw                = wp_unslash( $_POST['email_to'] ?? get_option( 'admin_email' ) );
			list( $email_to, $email_invalid ) = $this->sanitize_email_list( $email_raw );
			if ( '' === $email_to ) {
				$email_to = get_option( 'admin_email' );
			}

			$settings = array(
				'stale_months'    => max( 1, absint( $_POST['stale_months'] ?? 24 ) ),
				'notice_months'   => max( 1, absint( $_POST['notice_months'] ?? 12 ) ),
				'auto_scan'       => empty( $_POST['auto_scan'] ) ? 0 : 1,
				'scan_frequency'  => $frequency,
				'scan_time'       => $this->sanitize_time( sanitize_text_field( wp_unslash( $_POST['scan_time'] ?? '03:00' ) ) ),
				'scan_weekday'    => min( 7, max( 1, absint( $_POST['scan_weekday'] ?? 1 ) ) ),
				'scan_monthday'   => min( 28, max( 1, absint( $_POST['scan_monthday'] ?? 1 ) ) ),
				'email_notify'    => empty( $_POST['email_notify'] ) ? 0 : 1,
				'email_only_new'  => empty( $_POST['email_only_new'] ) ? 0 : 1,
				'email_to'        => $email_to,
			);
			update_option( self::OPTION, $settings );
			$this->ensure_schedule();
			$redirect = add_query_arg( 'pzp_saved', '1', admin_url( 'tools.php?page=' . self::SLUG ) );
			if ( $email_invalid ) {
				$redirect = add_query_arg( 'pzp_email_invalid', rawurlencode( implode( ', ', $email_invalid ) ), $redirect );
			}
			$redirect .= '#pzp-einstellungen';
		}

		wp_safe_redirect( $redirect );
		exit;
	}

	public function render_page() {
		if ( ! current_user_can( self::CAP ) ) {
			return;
		}

		$report   = $this->get_report();
		$settings = $this->settings();
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Plugin-Zustandsprüfung', self::TD ); ?></h1>

			<?php if ( isset( $_GET['pzp_scanned'] ) ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Prüfung abgeschlossen.', self::TD ); ?></p></div>
				<script>
					// Manche Browser stellen nach einem Redirect trotzdem eine
					// gemerkte Scrollposition wieder her (unabhängig von der
					// eindeutigen URL). Deshalb an mehreren Stellen erzwingen,
					// auch nach dem vollständigen Laden bzw. mit kurzer Verzögerung.
					if ( 'scrollRestoration' in history ) {
						history.scrollRestoration = 'manual';
					}
					function pzpScrollTop() { window.scrollTo( 0, 0 ); }
					pzpScrollTop();
					window.addEventListener( 'load', pzpScrollTop );
					setTimeout( pzpScrollTop, 150 );
				</script>
			<?php elseif ( isset( $_GET['pzp_saved'] ) ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Einstellungen gespeichert.', self::TD ); ?></p></div>
				<?php if ( ! empty( $_GET['pzp_email_invalid'] ) ) : ?>
					<div class="notice notice-warning is-dismissible">
						<p>
							<?php
							printf(
								/* translators: %s: comma-separated list of rejected addresses */
								esc_html__( 'Folgende E-Mail-Adresse(n) waren ungültig und wurden nicht übernommen: %s', self::TD ),
								esc_html( wp_unslash( $_GET['pzp_email_invalid'] ) )
							);
							?>
						</p>
					</div>
				<?php endif; ?>
			<?php endif; ?>

			<form method="post" id="pzp-scan-form" style="margin:1em 0">
				<?php wp_nonce_field( 'pzp_action' ); ?>
				<input type="hidden" name="pzp_action" value="scan">
				<?php submit_button( __( 'Jetzt prüfen', self::TD ), 'primary', 'submit', false ); ?>
				<?php if ( $report ) : ?>
					<span class="description" style="margin-left:1em">
						<?php esc_html_e( 'Letzte Prüfung:', self::TD ); ?>
						<?php echo esc_html( wp_date( 'j. F Y, H:i', (int) $report['generated'] ) ); ?>
						<?php if ( ! empty( $report['source'] ) ) : ?>
							(<?php echo 'auto' === $report['source'] ? esc_html__( 'automatisch', self::TD ) : esc_html__( 'manuell', self::TD ); ?>)
						<?php endif; ?>
					</span>
				<?php endif; ?>
			</form>

			<div id="pzp-progress-box" hidden style="max-width:46em;margin:0 0 1em">
				<progress id="pzp-progress" value="0" max="1" style="width:100%"></progress>
				<p id="pzp-progress-text" class="description" role="status" aria-live="polite"></p>
			</div>

			<?php if ( ! $report ) : ?>
				<p>
					<?php
					if ( $settings['auto_scan'] ) {
						esc_html_e( 'Noch keine Daten. Der erste Durchlauf startet automatisch im Hintergrund, sobald WordPress das nächste Mal Cron-Aufgaben ausführt (in der Regel binnen weniger Minuten). Alternativ kannst du ihn mit „Jetzt prüfen" sofort starten.', self::TD );
					} else {
						esc_html_e( 'Noch keine Daten. Der erste Durchlauf ruft für jedes installierte Plugin einmal die WordPress.org-API auf und kann je nach Anzahl eine halbe bis zwei Minuten dauern.', self::TD );
					}
					?>
				</p>
			<?php else : ?>
				<?php $this->render_table( $report ); ?>
			<?php endif; ?>

			<h2 id="pzp-einstellungen"><?php esc_html_e( 'Einstellungen', self::TD ); ?></h2>
			<form method="post">
				<?php wp_nonce_field( 'pzp_action' ); ?>
				<input type="hidden" name="pzp_action" value="settings">
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="notice_months"><?php esc_html_e( 'Warnung ab', self::TD ); ?></label></th>
						<td>
							<input name="notice_months" id="notice_months" type="number" min="1" max="120"
								value="<?php echo esc_attr( $settings['notice_months'] ); ?>" class="small-text"> <?php esc_html_e( 'Monate ohne Update', self::TD ); ?>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="stale_months"><?php esc_html_e( 'Handlungsbedarf ab', self::TD ); ?></label></th>
						<td>
							<input name="stale_months" id="stale_months" type="number" min="1" max="120"
								value="<?php echo esc_attr( $settings['stale_months'] ); ?>" class="small-text"> <?php esc_html_e( 'Monate ohne Update', self::TD ); ?>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Automatische Prüfung', self::TD ); ?></th>
						<td>
							<label>
								<input type="checkbox" name="auto_scan" value="1" <?php checked( $settings['auto_scan'], 1 ); ?>>
								<?php esc_html_e( 'Installierte Plugins automatisch im Hintergrund prüfen', self::TD ); ?>
							</label>
							<p>
								<label for="scan_frequency"><?php esc_html_e( 'Abstand:', self::TD ); ?></label>
								<select name="scan_frequency" id="scan_frequency">
									<?php foreach ( $this->frequencies() as $key => $label ) : ?>
										<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $settings['scan_frequency'], $key ); ?>>
											<?php echo esc_html( $label ); ?>
										</option>
									<?php endforeach; ?>
								</select>
								<span id="pzp-row-weekday">
									<label for="scan_weekday"><?php esc_html_e( 'Wochentag:', self::TD ); ?></label>
									<select name="scan_weekday" id="scan_weekday">
										<?php for ( $n = 1; $n <= 7; $n++ ) : ?>
											<option value="<?php echo (int) $n; ?>" <?php selected( (int) $settings['scan_weekday'], $n ); ?>>
												<?php echo esc_html( $GLOBALS['wp_locale']->get_weekday( $n % 7 ) ); ?>
											</option>
										<?php endfor; ?>
									</select>
								</span>
								<span id="pzp-row-monthday">
									<label for="scan_monthday"><?php esc_html_e( 'Tag im Monat:', self::TD ); ?></label>
									<input type="number" name="scan_monthday" id="scan_monthday" min="1" max="28" class="small-text"
										value="<?php echo esc_attr( $settings['scan_monthday'] ); ?>">
								</span>
								<label for="scan_time"><?php esc_html_e( 'Uhrzeit:', self::TD ); ?></label>
								<input type="time" name="scan_time" id="scan_time" value="<?php echo esc_attr( $settings['scan_time'] ); ?>">
							</p>
							<p class="description">
								<?php esc_html_e( 'Der erste Durchlauf startet nach der Einrichtung von selbst, danach läuft die Prüfung zum gewählten Zeitpunkt über WP-Cron.', self::TD ); ?>
								<?php echo esc_html( sprintf( __( 'Zeitzone der Website: %s.', self::TD ), wp_timezone_string() ) ); ?>
								<?php esc_html_e( 'Die Uhrzeit ist der früheste Startzeitpunkt: WP-Cron startet die Prüfung beim ersten Seitenaufruf danach.', self::TD ); ?>
							</p>
							<?php $this->render_schedule_status( $settings ); ?>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'E-Mail-Benachrichtigung', self::TD ); ?></th>
						<td>
							<label>
								<input type="checkbox" name="email_notify" value="1" <?php checked( $settings['email_notify'], 1 ); ?>>
								<?php esc_html_e( 'Bei Handlungsbedarf per E-Mail benachrichtigen', self::TD ); ?>
							</label>
							<p>
								<input type="text" name="email_to" class="regular-text" placeholder="<?php esc_attr_e( 'name@example.com, name2@example.com', self::TD ); ?>"
									value="<?php echo esc_attr( $settings['email_to'] ); ?>"
									aria-label="<?php esc_attr_e( 'Empfänger', self::TD ); ?>">
							</p>
							<p>
								<label>
									<input type="checkbox" name="email_only_new" value="1" <?php checked( $settings['email_only_new'], 1 ); ?>>
									<?php esc_html_e( 'Nur mailen, wenn neue Befunde hinzugekommen sind', self::TD ); ?>
								</label>
							</p>
							<p class="description">
								<?php esc_html_e( 'Mehrere Adressen durch Komma trennen.', self::TD ); ?>
								<?php esc_html_e( 'Die Mail geht nur raus, wenn tatsächlich etwas als „Handlungsbedarf" eingestuft wurde.', self::TD ); ?>
								<?php esc_html_e( 'Sie wird nach einer automatischen Prüfung verschickt.', self::TD ); ?>
							</p>
						</td>
					</tr>
				</table>
				<?php submit_button( __( 'Einstellungen speichern', self::TD ) ); ?>
			</form>

			<h3><?php esc_html_e( 'Zur Einordnung der Befunde', self::TD ); ?></h3>
			<p class="description" style="max-width:46em">
				<?php
				echo wp_kses_post(
					sprintf(
						/* translators: %1$s and %2$s are the <code> tags wrapping "Tested up to" and "readme.txt". */
						__( 'Der Wert „Getestet bis" stammt aus dem Header %1$s der %2$s. Er wird vom Plugin-Autor selbst gepflegt und von niemandem überprüft — die Zahl lässt sich hochsetzen, ohne eine Zeile Code zu ändern. Ein Befund dazu ist also ein Hinweis, kein Beweis. Im Zweifel sagt das Datum des letzten Updates mehr über den Pflegezustand aus.', self::TD ),
						'<code>Tested up to</code>',
						'<code>readme.txt</code>'
					)
				);
				?>
			</p>
		</div>
		<?php
		$this->render_scan_script();
	}

	/**
	 * Zeigt, wann zuletzt automatisch und wann als Nächstes geprüft wird,
	 * und warnt, wenn der Cron offenbar nicht läuft.
	 */
	private function render_schedule_status( $settings ) {
		if ( empty( $settings['auto_scan'] ) ) {
			return;
		}

		$next  = wp_next_scheduled( self::CRON_HOOK );
		$state = $this->state();
		$bits  = array();

		if ( $state['last_auto'] ) {
			$bits[] = sprintf( __( 'Letzter automatischer Lauf: %s.', self::TD ), wp_date( 'j. F Y, H:i', (int) $state['last_auto'] ) );
		}
		if ( $next ) {
			$bits[] = sprintf( __( 'Nächster Lauf: %s.', self::TD ), wp_date( 'j. F Y, H:i', $next ) );
		}

		if ( $bits ) {
			echo '<p class="description">' . esc_html( implode( ' ', $bits ) ) . '</p>';
		}

		$cron_off = defined( 'DISABLE_WP_CRON' ) && DISABLE_WP_CRON;
		$overdue  = $next && $next < time() - DAY_IN_SECONDS;

		if ( $cron_off || $overdue ) {
			echo '<div class="notice notice-warning inline"><p>' . esc_html__( 'Achtung: WP-Cron scheint auf dieser Website nicht zuverlässig zu laufen (deaktiviert oder Lauf überfällig). Ohne System-Cron, der wp-cron.php regelmäßig aufruft, findet die automatische Prüfung nur statt, wenn die Seite besucht wird.', self::TD ) . '</p></div>';
		}
	}

	/**
	 * Fortschrittsanzeige für „Jetzt prüfen": prüft die Plugins einzeln per
	 * AJAX. Ohne JavaScript greift das normale Formular als Fallback.
	 */
	private function render_scan_script() {
		$strings = array(
			'preparing' => __( 'Prüfung wird vorbereitet …', self::TD ),
			'progress'  => __( 'Prüfe %1$d von %2$d: %3$s', self::TD ),
			'finishing' => __( 'Bericht wird gespeichert …', self::TD ),
			'error'     => __( 'Die Prüfung wurde abgebrochen:', self::TD ),
		);
		$config  = array(
			'ajax'    => admin_url( 'admin-ajax.php' ),
			'nonce'   => wp_create_nonce( 'pzp_scan' ),
			'strings' => $strings,
		);
		?>
		<script>
		( function () {
			var cfg  = <?php echo wp_json_encode( $config ); ?>;
			var form = document.getElementById( 'pzp-scan-form' );
			if ( ! form || ! window.fetch ) { return; }

			var box  = document.getElementById( 'pzp-progress-box' );
			var bar  = document.getElementById( 'pzp-progress' );
			var text = document.getElementById( 'pzp-progress-text' );
			var btn  = form.querySelector( 'input[type=submit]' );

			function call( action, extra ) {
				var body = new URLSearchParams( { action: action, nonce: cfg.nonce } );
				Object.keys( extra || {} ).forEach( function ( k ) { body.set( k, extra[ k ] ); } );
				return fetch( cfg.ajax, { method: 'POST', credentials: 'same-origin', body: body } )
					.then( function ( r ) { return r.json(); } )
					.then( function ( j ) {
						if ( ! j || ! j.success ) {
							throw new Error( j && j.data && j.data.message ? j.data.message : 'HTTP' );
						}
						return j.data;
					} );
			}

			form.addEventListener( 'submit', function ( e ) {
				e.preventDefault();
				btn.disabled = true;
				box.hidden   = false;
				bar.removeAttribute( 'value' ); // unbestimmt, bis die Anzahl bekannt ist
				text.textContent = cfg.strings.preparing;

				call( 'pzp_scan_start' ).then( function ( data ) {
					var list  = data.plugins;
					var total = list.length;
					bar.max   = Math.max( total, 1 );
					bar.value = 0;

					var chain = Promise.resolve();
					list.forEach( function ( plugin, i ) {
						chain = chain.then( function () {
							text.textContent = cfg.strings.progress
								.replace( '%1$d', i + 1 ).replace( '%2$d', total ).replace( '%3$s', plugin.name );
							return call( 'pzp_scan_step', { file: plugin.file } ).then( function () {
								bar.value = i + 1;
							} );
						} );
					} );

					return chain.then( function () {
						text.textContent = cfg.strings.finishing;
						return call( 'pzp_scan_finish' );
					} );
				} ).then( function ( data ) {
					window.location.href = data.redirect;
				} ).catch( function ( err ) {
					text.textContent = cfg.strings.error + ' ' + err.message;
					btn.disabled = false;
				} );
			} );
		}() );

		( function () {
			var freq = document.getElementById( 'scan_frequency' );
			if ( ! freq ) { return; }
			function toggle() {
				document.getElementById( 'pzp-row-weekday' ).style.display  = 'weekly' === freq.value ? '' : 'none';
				document.getElementById( 'pzp-row-monthday' ).style.display = 'monthly' === freq.value ? '' : 'none';
			}
			freq.addEventListener( 'change', toggle );
			toggle();
		}() );
		</script>
		<?php
	}

	/**
	 * Bewertet WordPress- und PHP-Version der Website. Die Empfehlungen
	 * stammen aus denselben Quellen wie „Werkzeuge → Website-Zustand":
	 * dem von WordPress zwischengespeicherten Core-Update-Transient und
	 * wp_check_php_version() (api.wordpress.org). Es entstehen keine
	 * zusätzlichen Verbindungen zu anderen Hosts.
	 *
	 * @return array[] Zeilen mit name, version, recommended, level, messages.
	 */
	private function environment_rows() {
		$rows = array();

		// WordPress.
		$wp_version = get_bloginfo( 'version' );
		$wp         = array(
			'name'        => 'WordPress',
			'version'     => $wp_version,
			'recommended' => '',
			'level'       => 'info',
			'messages'    => array(),
		);

		$core = get_site_transient( 'update_core' );
		if ( is_object( $core ) && ! empty( $core->updates ) && is_array( $core->updates ) ) {
			$first = reset( $core->updates );
			if ( is_object( $first ) && ! empty( $first->current ) ) {
				$wp['recommended'] = (string) $first->current;
			}
		}

		if ( '' === $wp['recommended'] ) {
			$wp['messages'][] = __( 'Keine Update-Information vorhanden; unter Dashboard → Aktualisierungen nach Updates suchen.', self::TD );
		} elseif ( version_compare( $wp_version, $wp['recommended'], '>=' ) ) {
			$wp['level']      = 'ok';
			$wp['messages'][] = __( 'WordPress ist auf dem neuesten Stand.', self::TD );
		} elseif ( $this->branch( $wp_version ) === $this->branch( $wp['recommended'] ) ) {
			$wp['level']      = 'kritisch';
			$wp['messages'][] = sprintf( __( 'Wartungs- bzw. Sicherheitsupdate auf %s verfügbar.', self::TD ), $wp['recommended'] );
		} else {
			$wp['level']      = 'warnung';
			$wp['messages'][] = sprintf( __( 'Neuere Hauptversion %s verfügbar.', self::TD ), $wp['recommended'] );
		}
		$rows[] = $wp;

		// PHP.
		$php_row = array(
			'name'        => 'PHP',
			'version'     => PHP_VERSION,
			'recommended' => '',
			'level'       => 'info',
			'messages'    => array(),
		);

		if ( ! function_exists( 'wp_check_php_version' ) && is_readable( ABSPATH . 'wp-admin/includes/misc.php' ) ) {
			require_once ABSPATH . 'wp-admin/includes/misc.php';
		}
		$check = function_exists( 'wp_check_php_version' ) ? wp_check_php_version() : false;

		if ( ! is_array( $check ) ) {
			$php_row['messages'][] = __( 'Die PHP-Empfehlung konnte bei WordPress.org nicht abgefragt werden.', self::TD );
		} else {
			$php_row['recommended'] = isset( $check['recommended_version'] ) ? (string) $check['recommended_version'] : '';

			if ( isset( $check['is_acceptable'] ) && ! $check['is_acceptable'] ) {
				$php_row['level']      = 'kritisch';
				$php_row['messages'][] = sprintf(
					__( 'Diese PHP-Version ist für diese WordPress-Version zu alt (Minimum: %s).', self::TD ),
					isset( $check['minimum_version'] ) ? $check['minimum_version'] : '?'
				);
			} elseif ( isset( $check['is_secure'] ) && ! $check['is_secure'] ) {
				$php_row['level']      = 'kritisch';
				$php_row['messages'][] = __( 'Diese PHP-Version erhält keine Sicherheitsupdates mehr.', self::TD );
			} elseif ( isset( $check['is_supported'] ) && ! $check['is_supported'] ) {
				$php_row['level']      = 'warnung';
				$php_row['messages'][] = __( 'Diese PHP-Version erhält nur noch Sicherheitsupdates.', self::TD );
			} else {
				$php_row['level'] = 'ok';
				if ( '' !== $php_row['recommended'] && version_compare( $this->branch( PHP_VERSION ), $php_row['recommended'], '<' ) ) {
					$php_row['messages'][] = sprintf( __( 'Wird unterstützt; empfohlen ist PHP %s.', self::TD ), $php_row['recommended'] );
				} else {
					$php_row['messages'][] = __( 'Wird unterstützt.', self::TD );
				}
			}
		}
		$rows[] = $php_row;

		return $rows;
	}

	/** Liefert „Haupt.Neben" einer Versionsnummer (6.8.2 -> 6.8). */
	private function branch( $version ) {
		$parts = explode( '.', preg_replace( '/[^0-9.].*$/', '', (string) $version ) );
		return implode( '.', array_slice( $parts, 0, 2 ) );
	}

	private function render_environment_table( $colors ) {
		$labels = array(
			'ok'       => __( 'Aktuell', self::TD ),
			'info'     => __( 'Unbekannt', self::TD ),
			'warnung'  => __( 'Prüfen', self::TD ),
			'kritisch' => __( 'Handlungsbedarf', self::TD ),
		);
		?>
		<table class="wp-list-table widefat fixed striped">
			<thead>
				<tr>
					<th style="width:22%"><?php esc_html_e( 'Komponente', self::TD ); ?></th>
					<th style="width:10%"><?php esc_html_e( 'Version', self::TD ); ?></th>
					<th style="width:12%"><?php esc_html_e( 'Empfohlen', self::TD ); ?></th>
					<th style="width:12%"><?php esc_html_e( 'Zustand', self::TD ); ?></th>
					<th><?php esc_html_e( 'Befund', self::TD ); ?></th>
				</tr>
			</thead>
			<tbody>
			<?php foreach ( $this->environment_rows() as $row ) : ?>
				<tr>
					<td><strong><?php echo esc_html( $row['name'] ); ?></strong></td>
					<td><?php echo esc_html( $row['version'] ); ?></td>
					<td><?php echo $row['recommended'] ? esc_html( $row['recommended'] ) : '&ndash;'; ?></td>
					<td>
						<strong style="color:<?php echo esc_attr( $colors[ $row['level'] ] ); ?>">
							<?php echo esc_html( $labels[ $row['level'] ] ); ?>
						</strong>
					</td>
					<td><?php echo esc_html( implode( ' ', $row['messages'] ) ); ?></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		<p class="description">
			<?php esc_html_e( 'Die Versionsempfehlungen stammen von WordPress.org (dieselbe Quelle wie Werkzeuge → Website-Zustand).', self::TD ); ?>
		</p>
		<?php
	}

	private function render_table( $report ) {
		$colors = array(
			'ok'       => '#008a20',
			'info'     => '#646970',
			'warnung'  => '#996800',
			'kritisch' => '#d63638',
		);
		$labels = array(
			'ok'       => __( 'Gepflegt', self::TD ),
			'info'     => __( 'Externe Quelle', self::TD ),
			'warnung'  => __( 'Prüfen', self::TD ),
			'kritisch' => __( 'Handlungsbedarf', self::TD ),
		);
		?>
		<h2><?php esc_html_e( 'Umgebung', self::TD ); ?></h2>
		<?php $this->render_environment_table( $colors ); ?>

		<h2><?php esc_html_e( 'Plugins', self::TD ); ?></h2>
		<table class="wp-list-table widefat fixed striped">
			<thead>
				<tr>
					<th style="width:22%"><?php esc_html_e( 'Plugin', self::TD ); ?></th>
					<th style="width:10%"><?php esc_html_e( 'Version', self::TD ); ?></th>
					<th style="width:12%"><?php esc_html_e( 'Letztes Update', self::TD ); ?></th>
					<th style="width:10%"><?php esc_html_e( 'Getestet bis', self::TD ); ?></th>
					<th style="width:12%"><?php esc_html_e( 'Zustand', self::TD ); ?></th>
					<th><?php esc_html_e( 'Befund', self::TD ); ?></th>
				</tr>
			</thead>
			<tbody>
			<?php foreach ( $report['items'] as $item ) : ?>
				<tr>
					<td>
						<strong><?php echo esc_html( $item['name'] ); ?></strong>
						<?php if ( ! $item['active'] ) : ?>
							<span class="description"> (<?php esc_html_e( 'inaktiv', self::TD ); ?>)</span>
						<?php endif; ?>
					</td>
					<td><?php echo esc_html( $item['version'] ); ?></td>
					<td>
						<?php
						echo $item['last_updated']
							? esc_html( date_i18n( 'j. M Y', strtotime( $item['last_updated'] ) ) )
							: '&ndash;';
						?>
					</td>
					<td><?php echo $item['tested'] ? esc_html( $item['tested'] ) : '&ndash;'; ?></td>
					<td>
						<strong style="color:<?php echo esc_attr( $colors[ $item['level'] ] ); ?>">
							<?php echo esc_html( $this->level_label( $item, $labels ) ); ?>
						</strong>
					</td>
					<td><?php echo esc_html( implode( ' ', $item['messages'] ) ); ?></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		<p class="description">
			<?php echo esc_html( sprintf( __( 'Geprüft gegen WordPress %s.', self::TD ), $report['wp'] ) ); ?>
			<?php esc_html_e( '„Externe Quelle" heißt, dass das Plugin im Verzeichnis nicht gefunden wurde und WordPress es auch nie von dort bezogen hat — bei Premium-Plugins der Normalfall.', self::TD ); ?>
			<?php esc_html_e( '„Eigener Update-Weg" heißt, dass das Plugin über den Header „Update URI" ein eigenes Update-Ziel angibt und die Aktualität nicht geprüft werden konnte. Plugins auf GitHub werden anhand des letzten Releases und der readme.txt nach denselben Kriterien bewertet wie Verzeichnis-Plugins.', self::TD ); ?>
		</p>
		<?php
	}

	/* ---------------------------------------------------------------------
	 * Activation / Deactivation
	 * ------------------------------------------------------------------ */

	/**
	 * Richtet den Zeitplan gleich bei der Aktivierung ein und plant den
	 * Erstlauf, sodass nach der Ersteinrichtung ohne weiteres Zutun ein
	 * Bericht entsteht und danach im gewählten Abstand automatisch geprüft wird.
	 */
	public static function activate() {
		$instance = self::instance();
		$instance->ensure_schedule();
	}

	public static function deactivate() {
		wp_clear_scheduled_hook( self::CRON_HOOK );
		wp_clear_scheduled_hook( self::INITIAL_HOOK );
		delete_transient( self::TRANSIENT );
		delete_transient( self::PARTIAL );
		delete_transient( self::LOCK );
		delete_option( self::REPORT_OPTION );
	}
}

register_activation_hook( __FILE__, array( 'PZP_Plugin_Health', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'PZP_Plugin_Health', 'deactivate' ) );

add_action( 'plugins_loaded', array( 'PZP_Plugin_Health', 'instance' ) );
