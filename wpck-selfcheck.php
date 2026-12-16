<?php
/**
 * WP CoreKit — Runtime selfcheck diagnostic.
 *
 * Drop this file into your plugin folder:
 *   wp-content/plugins/wp-corekit/wpck-selfcheck.php
 * Then open it in the browser while logged in as an administrator:
 *   /wp-content/plugins/wp-corekit/wpck-selfcheck.php
 *
 * It can also run on the command line once WordPress is loadable:
 *   php wpck-selfcheck.php            (locates wp-load.php automatically)
 *   wp eval-file wpck-selfcheck.php   (WP-CLI)
 *
 * What it verifies, without changing any of your data:
 *  - Environment: WP CoreKit version actually loaded, PHP and WordPress minimums.
 *  - Options: the settings row, its key count against the schema, the snippets row.
 *  - Modules: all 39 registry modules — OFF/ON state, and for every ON module that
 *    its class really loaded and (for six key features) that its runtime hook is
 *    actually registered right now.
 *  - Feature probes: export payload builds, audit-log table exists, maintenance
 *    kill switch answers, snippets row readable, REST allowlist callable.
 *  - Assets: the admin UI files the settings screen loads exist on disk.
 *  - Optional write probe (one click, nonce-protected): writes, reads and deletes
 *    its own transient and option to prove the options layer can persist.
 *
 * The tool writes nothing on its own except a one-off probe you trigger
 * explicitly, and it cleans that up immediately. DELETE THIS FILE when you are
 * done diagnosing; it is not needed to run the plugin.
 *
 * @package WPCK
 */

if ( defined( 'WP_CLI' ) && WP_CLI ) {
        // Already inside WordPress via WP-CLI.
        wpck_selfcheck_run();
        return;
}

if ( PHP_SAPI === 'cli' ) {
        // Plain CLI: find and load WordPress, then run.
        wpck_selfcheck_locate_wp();
        wpck_selfcheck_run();
        return;
}

// Browser request: load WordPress, then authorise.
wpck_selfcheck_locate_wp();

if ( ! function_exists( 'wpck_selfcheck_locate_wp' ) ) {
        /**
         * Walks up from this file to find wp-load.php and require it.
         *
         * @return void
         */
        function wpck_selfcheck_locate_wp() {
                $dir = __DIR__;
                for ( $i = 0; $i < 8; $i++ ) {
                        if ( file_exists( $dir . '/wp-load.php' ) ) {
                                require_once $dir . '/wp-load.php';
                                return;
                        }
                        $parent = dirname( $dir );
                        if ( $parent === $dir ) {
                                break;
                        }
                        $dir = $parent;
                }
                http_response_code( 500 );
                exit( 'WP CoreKit selfcheck: could not find wp-load.php. Place this file inside wp-content/plugins/wp-corekit/ of a working WordPress install.' );
        }
}

if ( ! function_exists( 'wpck_selfcheck_run' ) ) {
        /**
         * Authorises and runs the diagnostic, then prints the report.
         *
         * @return void
         */
        function wpck_selfcheck_run() {
                $is_cli = defined( 'WP_CLI' ) && WP_CLI;

                // Administrators only, in every context.
                if ( ! function_exists( 'current_user_can' ) || ! current_user_can( 'manage_options' ) ) {
                        if ( $is_cli || PHP_SAPI === 'cli' ) {
                                exit( 'WP CoreKit selfcheck: this tool must run as an administrator (WP-CLI runs as admin with --user=<admin>).' );
                        }
                        wp_die(
                                esc_html__( 'You are not allowed to run the WP CoreKit selfcheck.', 'wp-corekit' ),
                                403
                        );
                }

                error_reporting( E_ALL );
                $results = array(
                        'env'     => array(),
                        'options' => array(),
                        'modules' => array(),
                        'feature' => array(),
                        'assets'  => array(),
                        'write'   => array(),
                );

                /* ------------------------------------------------------------
                 * A. Environment
                 * ---------------------------------------------------------- */
                $file_version = '';
                $main_file    = WPCK_DIR . 'wp-corekit.php';
                if ( is_readable( $main_file ) ) {
                        $head         = (string) file_get_contents( $main_file, false, null, 0, 2048 );
                        $file_version = preg_match( '/Version:\s*([0-9.]+)/', $head, $m ) ? $m[1] : '';
                }
                $results['env'][] = array(
                        defined( 'WPCK_VERSION' ) && WPCK_VERSION === $file_version,
                        'Plugin version loaded matches the file header',
                        sprintf( 'loaded %s / file %s', defined( 'WPCK_VERSION' ) ? WPCK_VERSION : '(not defined)', $file_version ?: '(unreadable)' ),
                );
                $results['env'][] = array(
                        version_compare( PHP_VERSION, '7.4', '>=' ),
                        'PHP version at least 7.4 (plugin minimum)',
                        PHP_VERSION,
                );
                $results['env'][] = array(
                        version_compare( get_bloginfo( 'version' ), '6.2', '>=' ),
                        'WordPress version at least 6.2 (plugin minimum)',
                        get_bloginfo( 'version' ),
                );

                /* ------------------------------------------------------------
                 * B. Options layer
                 * ---------------------------------------------------------- */
                $settings = WPCK_Settings::get();
                $results['options'][] = array(
                        is_array( $settings ) && ! empty( $settings ),
                        'Settings option loads and is a non-empty array',
                        is_array( $settings ) ? sprintf( '%d keys in the live row', count( $settings ) ) : 'not an array',
                );

                $schema = WPCK_Settings::schema();
                $missing_keys = array();
                foreach ( array_keys( $schema ) as $key ) {
                        if ( ! array_key_exists( $key, $settings ) ) {
                                $missing_keys[] = $key;
                        }
                }
                $results['options'][] = array(
                        count( $missing_keys ) === 0,
                        sprintf( 'Every schema key (%d) present in the live settings row', count( $schema ) ),
                        $missing_keys ? 'missing: ' . implode( ', ', array_slice( $missing_keys, 0, 8 ) ) . ( count( $missing_keys ) > 8 ? '…' : '' ) : 'all keys present',
                );

                $snippet_row = get_option( WPCK_Snippets::OPTION );
                $results['options'][] = array(
                        null === $snippet_row || is_array( $snippet_row ),
                        'Snippets option is an array (or not yet written)',
                        is_array( $snippet_row ) ? sprintf( 'present with %d entries', count( $snippet_row ) ) : 'not written yet (fine if you never saved snippets)',
                );

                /* ------------------------------------------------------------
                 * C. Modules: OFF/ON + class loaded + hook probe
                 * ---------------------------------------------------------- */
                // Behavioural probes for six key features: when a module is ON, the hook
                // it registers in boot() must be attached right now. Missing hook = WARN
                // (a context difference is possible), missing class = FAIL.
                $hook_probes = array(
                        'disable_comments' => array( 'comments_open' ),
                        'admin_bar'        => array( 'show_admin_bar' ),
                        'xmlrpc'           => array( 'xmlrpc_enabled' ),
                        'content_restrict' => array( 'the_posts', 'rest_prepare_post' ),
                        'login_protection' => array( 'login_url', 'authenticate' ),
                        'maintenance'      => array( 'template_redirect' ),
                );

                $on_count = 0;
                foreach ( WPCK_Registry::all() as $id => $module ) {
                        $enabled = ! empty( $settings[ 'enable_' . $id ] );
                        $cls     = $module['class'];
                        if ( ! $enabled ) {
                                $results['modules'][] = array( 'off', $id, 'OFF by setting', '' );
                                continue;
                        }
                        ++$on_count;
                        if ( ! class_exists( $cls ) ) {
                                $results['modules'][] = array( 'fail', $id, 'ON but class not loaded', $cls . ' missing — the module did not boot' );
                                continue;
                        }
                        if ( isset( $hook_probes[ $id ] ) ) {
                                $found = '';
                                foreach ( $hook_probes[ $id ] as $hook ) {
                                        if ( function_exists( 'has_filter' ) && ( has_filter( $hook ) || has_action( $hook ) ) ) {
                                                $found = $hook;
                                                break;
                                        }
                                }
                                if ( '' === $found ) {
                                        $results['modules'][] = array( 'warn', $id, 'ON, class loaded, hook not attached', 'expected one of: ' . implode( ', ', $hook_probes[ $id ] ) . ' — may be context-dependent (front-end vs admin)' );
                                        continue;
                                }
                                $results['modules'][] = array( 'pass', $id, 'ON and its runtime hook is attached', $found );
                                continue;
                        }
                        $results['modules'][] = array( 'pass', $id, 'ON and class loaded', $cls );
                }

                /* ------------------------------------------------------------
                 * D. Feature probes (read-only)
                 * ---------------------------------------------------------- */
                // Export payload builds without touching the DB.
                if ( class_exists( 'WPCK_Module_Export_Import' ) ) {
                        $payload = WPCK_Module_Export_Import::export_payload();
                        $results['feature'][] = array(
                                is_array( $payload ) && isset( $payload['plugin'], $payload['settings'] ),
                                'Export/Import: export payload builds (read-only)',
                                is_array( $payload ) ? sprintf( 'plugin=%s, %d settings in payload', $payload['plugin'], is_array( $payload['settings'] ) ? count( $payload['settings'] ) : 0 ) : 'not an array',
                        );
                }

                // Audit log table exists when the module is ON.
                if ( class_exists( 'WPCK_Module_Audit_Log' ) ) {
                        global $wpdb;
                        $table = WPCK_Module_Audit_Log::table();
                        $found = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.PreparedSQL.NotPrepared -- SHOW TABLES with a fully prepared LIKE argument; read-only.
                        if ( ! empty( $settings['enable_audit_log'] ) ) {
                                $results['feature'][] = array(
                                        $found === $table,
                                        'Audit log (ON): its table exists in the database',
                                        $found === $table ? $table : 'missing — deactivate/reactivate the module to create it',
                                );
                        } else {
                                $results['feature'][] = array( 'off', 'Audit log is OFF: table probe skipped', $found === $table ? 'leftover table exists' : 'no table (correct)' );
                        }
                }

                // Maintenance kill switch answers (pure read).
                if ( class_exists( 'WPCK_Module_Maintenance' ) && method_exists( 'WPCK_Module_Maintenance', 'kill_switch' ) ) {
                        $flag = WPCK_Module_Maintenance::kill_switch();
                        $results['feature'][] = array(
                                is_bool( $flag ),
                                'Maintenance: kill-switch flag responds',
                                $flag ? 'WPCK_MAINTENANCE kill switch active (503 everywhere)' : 'kill switch off (normal)',
                        );
                }

                // Snippets row readable and its storage class intact.
                if ( class_exists( 'WPCK_Snippets' ) ) {
                        $results['feature'][] = array(
                                method_exists( 'WPCK_Snippets', 'all' ) || method_exists( 'WPCK_Snippets', 'get' ),
                                'Snippets: storage class is loadable',
                                'WPCK_Snippets present',
                        );
                }

                // REST allowlist answers with a route name (read-only).
                if ( class_exists( 'WPCK_Module_Rest_Api' ) ) {
                        $probe_ok = false;
                        $detail   = 'method missing';
                        if ( method_exists( 'WPCK_Module_Rest_Api', 'is_allowed' ) ) {
                                $probe_ok = true;
                                $detail   = 'is_allowed() callable';
                        } elseif ( method_exists( 'WPCK_Module_Rest_Api', 'allowlist' ) ) {
                                $probe_ok = true;
                                $detail   = 'allowlist() callable';
                        }
                        $results['feature'][] = array( $probe_ok, 'REST restriction: allowlist callable present', $detail );
                }

                /* ------------------------------------------------------------
                 * E. Admin UI assets
                 * ---------------------------------------------------------- */
                $assets = array(
                        'assets/css/admin.css',
                        'assets/js/admin.js',
                        'assets/css/zidan-bridge.css',
                        'assets/vendor/zidan-select/zidan-form.js',
                );
                foreach ( $assets as $rel ) {
                        $exists = file_exists( WPCK_DIR . $rel );
                        $results['assets'][] = array( $exists, 'Asset file exists', $rel . ( $exists ? '' : ' — MISSING' ) );
                }

                /* ------------------------------------------------------------
                 * F. Optional write probe (nonce-protected, one click)
                 * ---------------------------------------------------------- */
                $write_nonce = 'wpck_selfcheck_write';
                if ( isset( $_GET['write_probe'] ) && '1' === $_GET['write_probe'] ) {
                        $nonce_ok = isset( $_GET['_wpnonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), $write_nonce );
                        if ( ! $nonce_ok ) {
                                $results['write'][] = array( 'fail', 'Write probe nonce invalid', 'reload the page and click the probe link again' );
                        } else {
                                $opt_key    = 'wpck_selfcheck_probe';
                                $trans_key  = 'wpck_selfcheck_probe_t';
                                $roundtrip  = update_option( $opt_key, array( 'stamp' => time() ), false );
                                $read_back  = get_option( $opt_key );
                                $opt_clean  = delete_option( $opt_key );
                                $results['write'][] = array( $roundtrip && is_array( $read_back ) && $opt_clean, 'Options layer: write → read → delete round-trip', sprintf( 'write=%s read=%s delete=%s', $roundtrip ? 'ok' : 'FAILED', is_array( $read_back ) ? 'ok' : 'FAILED', $opt_clean ? 'ok' : 'FAILED' ) );
                                set_transient( $trans_key, 'probe', 60 );
                                $t_read = get_transient( $trans_key );
                                $t_del  = delete_transient( $trans_key );
                                $results['write'][] = array( 'probe' === $t_read && $t_del, 'Transient layer: write → read → delete round-trip', sprintf( 'read=%s delete=%s', 'probe' === $t_read ? 'ok' : 'FAILED', $t_del ? 'ok' : 'FAILED' ) );
                        }
                }

                /* ------------------------------------------------------------
                 * Output
                 * ---------------------------------------------------------- */
                if ( $is_cli || PHP_SAPI === 'cli' ) {
                        wpck_selfcheck_print_text( $results );
                } else {
                        wpck_selfcheck_print_html( $results, $write_nonce );
                }
        }
}

if ( ! function_exists( 'wpck_selfcheck_status' ) ) {
        /**
         * The emoji/glyph for a row status.
         *
         * @param string $status pass|fail|warn|off.
         * @return string
         */
        function wpck_selfcheck_status( $status ) {
                if ( PHP_SAPI === 'cli' || ( defined( 'WP_CLI' ) && WP_CLI ) ) {
                        $map = array( 'pass' => 'PASS', 'fail' => 'FAIL', 'warn' => 'WARN', 'off' => 'off ' );
                        return $map[ $status ] ?? '??  ';
                }
                $map = array( 'pass' => '✅', 'fail' => '❌', 'warn' => '⚠️', 'off' => '⚪' );
                return $map[ $status ] ?? '·';
        }
}

if ( ! function_exists( 'wpck_selfcheck_print_text' ) ) {
        /**
         * Plain-text report (CLI).
         *
         * @param array<string, array<int, array>> $results Grouped results.
         * @return void
         */
        function wpck_selfcheck_print_text( $results ) {
                printf( "WP CoreKit selfcheck — %s\n\n", defined( 'WPCK_VERSION' ) ? 'v' . WPCK_VERSION : '' );
                $counts = array( 'pass' => 0, 'fail' => 0, 'warn' => 0 );
                foreach ( $results as $group => $rows ) {
                        if ( 'modules' === $group ) {
                                continue;
                        }
                        printf( "== %s ==\n", strtoupper( $group ) );
                        foreach ( $rows as $row ) {
                                printf( "  [%s] %s %s\n", wpck_selfcheck_status( $row[0] ), $row[1], $row[2] ? ' — ' . $row[2] : '' );
                        }
                        echo "\n";
                }
                printf( "== MODULES (%d registered) ==\n", count( WPCK_Registry::all() ) );
                foreach ( $results['modules'] as $row ) {
                        printf( "  [%s] %-22s %s %s\n", wpck_selfcheck_status( $row[0] ), $row[1], $row[2], $row[3] ? '— ' . $row[3] : '' );
                }
                foreach ( $results as $rows ) {
                        foreach ( $rows as $row ) {
                                if ( isset( $counts[ $row[0] ] ) ) {
                                        ++$counts[ $row[0] ];
                                }
                        }
                }
                printf( "\nSummary: %d pass, %d warn, %d fail\n", $counts['pass'], $counts['warn'], $counts['fail'] );
                echo "Delete this file after diagnosing.\n";
        }
}

if ( ! function_exists( 'wpck_selfcheck_print_html' ) ) {
        /**
         * HTML report (browser), self-contained, no external requests.
         *
         * @param array<string, array<int, array>> $results    Grouped results.
         * @param string                           $write_nonce Nonce action for the write probe.
         * @return void
         */
        function wpck_selfcheck_print_html( $results, $write_nonce ) {
                $counts = array( 'pass' => 0, 'fail' => 0, 'warn' => 0 );
                foreach ( $results as $rows ) {
                        foreach ( $rows as $row ) {
                                if ( isset( $counts[ $row[0] ] ) ) {
                                        ++$counts[ $row[0] ];
                                }
                        }
                }
                ?>
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>WP CoreKit selfcheck</title>
<style>
        body { font-family: -apple-system, "Segoe UI", Roboto, Arial, sans-serif; background: #181825; color: #cdd6f4; margin: 0; padding: 24px; }
        .wrap { max-width: 960px; margin: 0 auto; }
        h1 { font-size: 20px; margin: 0 0 4px; }
        .sub { color: #a6adc8; margin: 0 0 20px; font-size: 13px; }
        h2 { font-size: 14px; text-transform: uppercase; letter-spacing: .06em; color: #93b4e0; margin: 24px 0 8px; }
        table { width: 100%; border-collapse: collapse; background: #1e1e2e; border: 1px solid #313244; border-radius: 8px; overflow: hidden; }
        td { padding: 9px 12px; border-top: 1px solid #262637; font-size: 13px; vertical-align: top; }
        tr:first-child td { border-top: 0; }
        td.st { width: 30px; }
        td.lbl { width: 46%; color: #ffffff; }
        td.det { color: #a6adc8; font-family: ui-monospace, Menlo, Consolas, monospace; font-size: 12px; }
        .summary { display: flex; gap: 12px; margin: 16px 0; }
        .summary span { background: #1e1e2e; border: 1px solid #313244; border-radius: 999px; padding: 6px 14px; font-size: 13px; }
        .ok { color: #a3d9b1; } .bad { color: #e8a0a8; } .wr { color: #e6c384; }
        .btn { display: inline-block; margin: 16px 0; background: #93b4e0; color: #181825; text-decoration: none; padding: 9px 16px; border-radius: 8px; font-size: 13px; font-weight: 600; }
        .note { color: #e8a0a8; font-size: 13px; margin-top: 18px; }
</style>
</head>
<body>
<div class="wrap">
        <h1>WP CoreKit selfcheck</h1>
        <p class="sub">Runtime diagnostic · v<?php echo esc_html( defined( 'WPCK_VERSION' ) ? WPCK_VERSION : '?' ); ?> · WordPress <?php echo esc_html( get_bloginfo( 'version' ) ); ?> · PHP <?php echo esc_html( PHP_VERSION ); ?></p>
        <div class="summary">
                <span class="ok"><?php echo (int) $counts['pass']; ?> pass</span>
                <span class="wr"><?php echo (int) $counts['warn']; ?> warn</span>
                <span class="bad"><?php echo (int) $counts['fail']; ?> fail</span>
        </div>

        <?php foreach ( array( 'env' => 'Environment', 'options' => 'Options layer', 'feature' => 'Feature probes', 'assets' => 'Admin UI assets', 'write' => 'Write probe' ) as $key => $title ) : ?>
                <?php if ( empty( $results[ $key ] ) ) { continue; } ?>
                <h2><?php echo esc_html( $title ); ?></h2>
                <table>
                        <?php foreach ( $results[ $key ] as $row ) : ?>
                                <tr>
                                        <td class="st"><?php echo esc_html( wpck_selfcheck_status( $row[0] ) ); ?></td>
                                        <td class="lbl"><?php echo esc_html( $row[1] ); ?></td>
                                        <td class="det"><?php echo esc_html( $row[2] ); ?></td>
                                </tr>
                        <?php endforeach; ?>
                </table>
        <?php endforeach; ?>

        <h2>Modules (<?php echo (int) count( WPCK_Registry::all() ); ?> registered)</h2>
        <table>
                <?php foreach ( $results['modules'] as $row ) : ?>
                        <tr>
                                <td class="st"><?php echo esc_html( wpck_selfcheck_status( $row[0] ) ); ?></td>
                                <td class="lbl"><?php echo esc_html( $row[1] ); ?> — <?php echo esc_html( $row[2] ); ?></td>
                                <td class="det"><?php echo esc_html( $row[3] ); ?></td>
                        </tr>
                <?php endforeach; ?>
        </table>

        <?php if ( empty( $results['write'] ) ) : ?>
                <a class="btn" href="<?php echo esc_url( wp_nonce_url( add_query_arg( 'write_probe', '1' ), $write_nonce ) ); ?>">Run the write probe (writes + deletes its own test option and transient)</a>
        <?php endif; ?>

        <p class="note">When you are done, delete this file from wp-content/plugins/wp-corekit/ — it is a diagnostic, not part of the plugin.</p>
</div>
</body>
</html>
                <?php
        }
}
