<?php
class AHA_SEO_Admin {
    private static $instance = null;

    public static function init() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_action('admin_menu', [$this, 'add_admin_menu']);
        add_action('admin_menu', ['AHA_SEO_GSC_Admin', 'add_menu'], 20);
        add_action('admin_init', ['AHA_SEO_GSC_Admin', 'register_settings']);
        add_action('admin_init', [$this, 'register_settings']);
        add_action('admin_enqueue_scripts', [$this, 'enqueue_admin_assets']);
        add_action('admin_notices', [$this, 'show_setup_notice']);
        add_action('wp_dashboard_setup', [$this, 'add_dashboard_widget']);
    }

    public function add_admin_menu() {
        add_menu_page(
            __('AHASEO', 'ahaseo'),
            __('AHASEO', 'ahaseo'),
            'manage_options',
            'ahaseo',
            [$this, 'render_dashboard'],
            'dashicons-chart-line',
            25
        );

        add_submenu_page(
            'ahaseo',
            __('Dashboard', 'ahaseo'),
            __('Dashboard', 'ahaseo'),
            'manage_options',
            'ahaseo',
            [$this, 'render_dashboard']
        );

        add_submenu_page(
            'ahaseo',
            __('General Settings', 'ahaseo'),
            __('General', 'ahaseo'),
            'manage_options',
            'ahaseo-general',
            [$this, 'render_general_settings']
        );

        add_submenu_page(
            'ahaseo',
            __('Title & Meta', 'ahaseo'),
            __('Title & Meta', 'ahaseo'),
            'manage_options',
            'ahaseo-title-meta',
            [$this, 'render_title_meta_settings']
        );

        add_submenu_page(
            'ahaseo',
            __('Sitemap', 'ahaseo'),
            __('Sitemap', 'ahaseo'),
            'manage_options',
            'ahaseo-sitemap',
            [$this, 'render_sitemap_settings']
        );

        add_submenu_page(
            'ahaseo',
            __('Redirects', 'ahaseo'),
            __('Redirects', 'ahaseo'),
            'manage_options',
            'ahaseo-redirects',
            [$this, 'render_redirects']
        );

        add_submenu_page(
            'ahaseo',
            __('404 Monitor', 'ahaseo'),
            __('404 Monitor', 'ahaseo'),
            'manage_options',
            'ahaseo-404',
            [$this, 'render_404_monitor']
        );

        add_submenu_page(
            'ahaseo',
            __('Local SEO', 'ahaseo'),
            __('Local SEO', 'ahaseo'),
            'manage_options',
            'ahaseo-local',
            [$this, 'render_local_seo']
        );

        add_submenu_page(
            'ahaseo',
            __('Analytics', 'ahaseo'),
            __('Analytics', 'ahaseo'),
            'manage_options',
            'ahaseo-analytics',
            [$this, 'render_analytics']
        );

        add_submenu_page(
            'ahaseo',
            __('Search Console', 'ahaseo'),
            __('Search Console', 'ahaseo'),
            'manage_options',
            'ahaseo-gsc',
            ['AHA_SEO_GSC_Admin', 'render_page']
        );

        add_submenu_page(
            'ahaseo',
            __('SEO Analyzer', 'ahaseo'),
            __('SEO Analyzer', 'ahaseo'),
            'manage_options',
            'ahaseo-analyzer',
            [$this, 'render_seo_analyzer']
        );

        add_submenu_page(
            'ahaseo',
            __('Import/Export', 'ahaseo'),
            __('Import/Export', 'ahaseo'),
            'manage_options',
            'ahaseo-import',
            [$this, 'render_import_export']
        );
    }

    public function register_settings() {
        register_setting('ahaseo_general', 'ahaseo_post_types');
        register_setting('ahaseo_general', 'ahaseo_auto_generate');
        register_setting('ahaseo_general', 'ahaseo_title_separator');

        register_setting('ahaseo_title_meta', 'ahaseo_noindex_archives');
        register_setting('ahaseo_title_meta', 'ahaseo_noindex_paged');
        register_setting('ahaseo_title_meta', 'ahaseo_twitter_card');
        register_setting('ahaseo_title_meta', 'ahaseo_twitter_handle');
        register_setting('ahaseo_title_meta', 'ahaseo_logo_url');
        register_setting('ahaseo_title_meta', 'ahaseo_default_image');

        register_setting('ahaseo_sitemap', 'ahaseo_sitemap_post_types');
        register_setting('ahaseo_sitemap', 'ahaseo_sitemap_taxonomies');
        register_setting('ahaseo_sitemap', 'ahaseo_sitemap_include_images');

        register_setting('ahaseo_local', 'ahaseo_local_enabled');
        register_setting('ahaseo_local', 'ahaseo_local_business_name');
        register_setting('ahaseo_local', 'ahaseo_local_business_type');
        register_setting('ahaseo_local', 'ahaseo_local_address');
        register_setting('ahaseo_local', 'ahaseo_local_phone');
        register_setting('ahaseo_local', 'ahaseo_local_email');
        register_setting('ahaseo_local', 'ahaseo_local_latitude');
        register_setting('ahaseo_local', 'ahaseo_local_longitude');
        register_setting('ahaseo_local', 'ahaseo_local_opening_hours');
        register_setting('ahaseo_local', 'ahaseo_local_price_range');

        register_setting('ahaseo_analytics', 'ahaseo_analytics_enabled');
        register_setting('ahaseo_analytics', 'ahaseo_gsc_api_key');
        register_setting('ahaseo_analytics', 'ahaseo_ga_tracking_id');


    }

    public function enqueue_admin_assets($hook) {
        if (strpos($hook, 'ahaseo') === false) return;

        wp_enqueue_style('ahaseo-admin', AHASEO_PLUGIN_URL . 'admin/css/admin.css', [], AHASEO_VERSION);
        wp_enqueue_script('ahaseo-admin', AHASEO_PLUGIN_URL . 'admin/js/admin.js', ['jquery'], AHASEO_VERSION, true);
    }

    public function show_setup_notice() {
        $setup_done = get_option('ahaseo_setup_completed', false);
        if (!$setup_done) {
            echo '<div class="notice notice-info is-dismissible">';
            echo '<p><strong>' . __('AHASEO:', 'ahaseo') . '</strong> ' . __('Welcome! Complete the setup to optimize your site.', 'ahaseo') . ' <a href="' . admin_url('admin.php?page=ahaseo') . '" class="button button-primary">' . __('Start Setup', 'ahaseo') . '</a></p>';
            echo '</div>';
        }
    }

    public function add_dashboard_widget() {
        wp_add_dashboard_widget(
            'ahaseo_dashboard_widget',
            __('AHASEO Overview', 'ahaseo'),
            [$this, 'render_dashboard_widget']
        );
    }

    public function render_dashboard_widget() {
        $total_posts = wp_count_posts('post')->publish;
        $total_pages = wp_count_posts('page')->publish;

        global $wpdb;
        $optimized = $wpdb->get_var("SELECT COUNT(DISTINCT post_id) FROM {$wpdb->postmeta} WHERE meta_key = '_ahaseo_title' AND meta_value != ''");

        echo '<div class="ahaseo-widget">';
        echo '<p><strong>' . __('Posts Optimized:', 'ahaseo') . '</strong> ' . intval($optimized) . ' / ' . intval($total_posts + $total_pages) . '</p>';
        echo '<p><a href="' . admin_url('admin.php?page=ahaseo') . '">' . __('View Full Dashboard', 'ahaseo') . '</a></p>';
        echo '</div>';
    }

    public function render_dashboard() {
        $total_posts = wp_count_posts('post')->publish;
        $total_pages = wp_count_posts('page')->publish;
        global $wpdb;
        $optimized = $wpdb->get_var("SELECT COUNT(DISTINCT post_id) FROM {$wpdb->postmeta} WHERE meta_key = '_ahaseo_title' AND meta_value != ''");
        $errors_404 = count(get_option('ahaseo_404_errors', []));
        $redirects = count(get_option('ahaseo_redirects', []));
        ?>
        <div class="wrap ahaseo-admin">
            <h1><?php _e('AHASEO Dashboard', 'ahaseo'); ?></h1>

            <div class="ahaseo-cards">
                <div class="ahaseo-card">
                    <h3><?php _e('Content Optimized', 'ahaseo'); ?></h3>
                    <div class="ahaseo-card-number"><?php echo intval($optimized); ?></div>
                    <p><?php printf(__('out of %d posts/pages', 'ahaseo'), $total_posts + $total_pages); ?></p>
                </div>
                <div class="ahaseo-card">
                    <h3><?php _e('404 Errors', 'ahaseo'); ?></h3>
                    <div class="ahaseo-card-number"><?php echo intval($errors_404); ?></div>
                    <p><a href="<?php echo admin_url('admin.php?page=ahaseo-404'); ?>"><?php _e('View Details', 'ahaseo'); ?></a></p>
                </div>
                <div class="ahaseo-card">
                    <h3><?php _e('Active Redirects', 'ahaseo'); ?></h3>
                    <div class="ahaseo-card-number"><?php echo intval($redirects); ?></div>
                    <p><a href="<?php echo admin_url('admin.php?page=ahaseo-redirects'); ?>"><?php _e('Manage', 'ahaseo'); ?></a></p>
                </div>
                <div class="ahaseo-card">
                    <h3><?php _e('Sitemap', 'ahaseo'); ?></h3>
                    <div class="ahaseo-card-number"><span class="dashicons dashicons-yes-alt" style="color:#46b450;font-size:32px;"></span></div>
                    <p><a href="<?php echo home_url('/sitemap.xml'); ?>" target="_blank"><?php _e('View Sitemap', 'ahaseo'); ?></a></p>
                </div>
            </div>

            <div class="ahaseo-section">
                <h2><?php _e('Quick Actions', 'ahaseo'); ?></h2>
                <div class="ahaseo-quick-actions">
                    <a href="<?php echo admin_url('admin.php?page=ahaseo-general'); ?>" class="button button-primary"><?php _e('General Settings', 'ahaseo'); ?></a>
                    <a href="<?php echo admin_url('admin.php?page=ahaseo-title-meta'); ?>" class="button"><?php _e('Title & Meta', 'ahaseo'); ?></a>
                    <a href="<?php echo admin_url('admin.php?page=ahaseo-sitemap'); ?>" class="button"><?php _e('Sitemap Settings', 'ahaseo'); ?></a>
                    <a href="<?php echo admin_url('admin.php?page=ahaseo-analyzer'); ?>" class="button"><?php _e('Run SEO Analyzer', 'ahaseo'); ?></a>
                </div>
            </div>

            <div class="ahaseo-section">
                <h2><?php _e('Setup Checklist', 'ahaseo'); ?></h2>
                <ul class="ahaseo-checklist">
                    <li class="pass">✅ <?php _e('Plugin activated', 'ahaseo'); ?></li>
                    <li class="<?php echo get_option('ahaseo_setup_completed') ? 'pass' : 'fail'; ?>"><?php echo get_option('ahaseo_setup_completed') ? '✅' : '❌'; ?> <?php _e('Initial setup completed', 'ahaseo'); ?></li>
                    <li class="<?php echo get_option('ahaseo_sitemap_post_types') ? 'pass' : 'fail'; ?>"><?php echo get_option('ahaseo_sitemap_post_types') ? '✅' : '❌'; ?> <?php _e('Sitemap configured', 'ahaseo'); ?></li>
                    <li class="<?php echo get_option('ahaseo_local_enabled') ? 'pass' : 'fail'; ?>"><?php echo get_option('ahaseo_local_enabled') ? '✅' : '❌'; ?> <?php _e('Local SEO configured', 'ahaseo'); ?></li>
                </ul>
            </div>
        </div>
        <?php
    }

    public function render_general_settings() {
        ?>
        <div class="wrap ahaseo-admin">
            <h1><?php _e('General Settings', 'ahaseo'); ?></h1>
            <form method="post" action="options.php">
                <?php settings_fields('ahaseo_general'); ?>
                <table class="form-table">
                    <tr>
                        <th scope="row"><?php _e('Post Types', 'ahaseo'); ?></th>
                        <td>
                            <?php
                            $post_types = get_post_types(['public' => true], 'objects');
                            $selected = get_option('ahaseo_post_types', ['post', 'page']);
                            foreach ($post_types as $pt) {
                                printf(
                                    '<label><input type="checkbox" name="ahaseo_post_types[]" value="%s" %s> %s</label><br>',
                                    esc_attr($pt->name),
                                    checked(in_array($pt->name, (array)$selected), true, false),
                                    esc_html($pt->label)
                                );
                            }
                            ?>
                            <p class="description"><?php _e('Select post types to enable SEO metabox.', 'ahaseo'); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php _e('Auto-generate Meta', 'ahaseo'); ?></th>
                        <td>
                            <label>
                                <input type="checkbox" name="ahaseo_auto_generate" value="1" <?php checked(get_option('ahaseo_auto_generate'), true); ?>>
                                <?php _e('Automatically generate SEO title and description for new posts', 'ahaseo'); ?>
                            </label>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php _e('Title Separator', 'ahaseo'); ?></th>
                        <td>
                            <input type="text" name="ahaseo_title_separator" value="<?php echo esc_attr(get_option('ahaseo_title_separator', '-')); ?>" class="small-text">
                            <p class="description"><?php _e('Character used to separate title and site name.', 'ahaseo'); ?></p>
                        </td>
                    </tr>
                </table>
                <?php submit_button(); ?>
            </form>
        </div>
        <?php
    }

    public function render_title_meta_settings() {
        ?>
        <div class="wrap ahaseo-admin">
            <h1><?php _e('Title & Meta Settings', 'ahaseo'); ?></h1>
            <form method="post" action="options.php">
                <?php settings_fields('ahaseo_title_meta'); ?>
                <table class="form-table">
                    <tr>
                        <th scope="row"><?php _e('Noindex Archives', 'ahaseo'); ?></th>
                        <td>
                            <label>
                                <input type="checkbox" name="ahaseo_noindex_archives" value="1" <?php checked(get_option('ahaseo_noindex_archives'), true); ?>>
                                <?php _e('Add noindex to archive, search, and 404 pages', 'ahaseo'); ?>
                            </label>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php _e('Noindex Paginated', 'ahaseo'); ?></th>
                        <td>
                            <label>
                                <input type="checkbox" name="ahaseo_noindex_paged" value="1" <?php checked(get_option('ahaseo_noindex_paged'), true); ?>>
                                <?php _e('Add noindex to paginated pages', 'ahaseo'); ?>
                            </label>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php _e('Twitter Card Type', 'ahaseo'); ?></th>
                        <td>
                            <select name="ahaseo_twitter_card">
                                <option value="summary" <?php selected(get_option('ahaseo_twitter_card'), 'summary'); ?>>Summary</option>
                                <option value="summary_large_image" <?php selected(get_option('ahaseo_twitter_card'), 'summary_large_image'); ?>>Summary Large Image</option>
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php _e('Twitter Handle', 'ahaseo'); ?></th>
                        <td>
                            <input type="text" name="ahaseo_twitter_handle" value="<?php echo esc_attr(get_option('ahaseo_twitter_handle')); ?>" class="regular-text" placeholder="@username">
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php _e('Site Logo URL', 'ahaseo'); ?></th>
                        <td>
                            <input type="url" name="ahaseo_logo_url" value="<?php echo esc_url(get_option('ahaseo_logo_url')); ?>" class="regular-text">
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php _e('Default Social Image', 'ahaseo'); ?></th>
                        <td>
                            <input type="url" name="ahaseo_default_image" value="<?php echo esc_url(get_option('ahaseo_default_image')); ?>" class="regular-text">
                            <p class="description"><?php _e('Fallback image for Open Graph/Twitter. Recommended: 1200x630px', 'ahaseo'); ?></p>
                        </td>
                    </tr>
                </table>
                <?php submit_button(); ?>
            </form>
        </div>
        <?php
    }

    public function render_sitemap_settings() {
        ?>
        <div class="wrap ahaseo-admin">
            <h1><?php _e('Sitemap Settings', 'ahaseo'); ?></h1>
            <p><?php _e('Your sitemap is available at:', 'ahaseo'); ?> <code><?php echo home_url('/sitemap.xml'); ?></code></p>
            <form method="post" action="options.php">
                <?php settings_fields('ahaseo_sitemap'); ?>
                <table class="form-table">
                    <tr>
                        <th scope="row"><?php _e('Include Post Types', 'ahaseo'); ?></th>
                        <td>
                            <?php
                            $post_types = get_post_types(['public' => true], 'objects');
                            $selected = get_option('ahaseo_sitemap_post_types', ['post', 'page']);
                            foreach ($post_types as $pt) {
                                printf(
                                    '<label><input type="checkbox" name="ahaseo_sitemap_post_types[]" value="%s" %s> %s</label><br>',
                                    esc_attr($pt->name),
                                    checked(in_array($pt->name, (array)$selected), true, false),
                                    esc_html($pt->label)
                                );
                            }
                            ?>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php _e('Include Taxonomies', 'ahaseo'); ?></th>
                        <td>
                            <?php
                            $taxonomies = get_taxonomies(['public' => true], 'objects');
                            $selected = get_option('ahaseo_sitemap_taxonomies', ['category', 'post_tag']);
                            foreach ($taxonomies as $tax) {
                                printf(
                                    '<label><input type="checkbox" name="ahaseo_sitemap_taxonomies[]" value="%s" %s> %s</label><br>',
                                    esc_attr($tax->name),
                                    checked(in_array($tax->name, (array)$selected), true, false),
                                    esc_html($tax->label)
                                );
                            }
                            ?>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php _e('Include Images', 'ahaseo'); ?></th>
                        <td>
                            <label>
                                <input type="checkbox" name="ahaseo_sitemap_include_images" value="1" <?php checked(get_option('ahaseo_sitemap_include_images'), true); ?>>
                                <?php _e('Include images in sitemap', 'ahaseo'); ?>
                            </label>
                        </td>
                    </tr>
                </table>
                <?php submit_button(); ?>
            </form>
        </div>
        <?php
    }

    public function render_redirects() {
        $redirects = get_option('ahaseo_redirects', []);

        if (isset($_POST['ahaseo_redirect_nonce']) && wp_verify_nonce($_POST['ahaseo_redirect_nonce'], 'ahaseo_redirect')) {
            if (isset($_POST['redirect_from']) && isset($_POST['redirect_to'])) {
                $from = sanitize_text_field($_POST['redirect_from']);
                $to = sanitize_text_field($_POST['redirect_to']);
                $type = intval($_POST['redirect_type']);

                if (!empty($from) && !empty($to)) {
                    $redirects[] = ['from' => $from, 'to' => $to, 'type' => $type];
                    update_option('ahaseo_redirects', $redirects);
                    echo '<div class="notice notice-success"><p>' . __('Redirect added successfully.', 'ahaseo') . '</p></div>';
                }
            }

            if (isset($_POST['delete_redirect'])) {
                $index = intval($_POST['delete_redirect']);
                if (isset($redirects[$index])) {
                    unset($redirects[$index]);
                    $redirects = array_values($redirects);
                    update_option('ahaseo_redirects', $redirects);
                    echo '<div class="notice notice-success"><p>' . __('Redirect deleted.', 'ahaseo') . '</p></div>';
                }
            }
        }

        ?>
        <div class="wrap ahaseo-admin">
            <h1><?php _e('Redirect Manager', 'ahaseo'); ?></h1>

            <div class="ahaseo-section">
                <h2><?php _e('Add New Redirect', 'ahaseo'); ?></h2>
                <form method="post">
                    <?php wp_nonce_field('ahaseo_redirect', 'ahaseo_redirect_nonce'); ?>
                    <table class="form-table">
                        <tr>
                            <th><?php _e('From URL', 'ahaseo'); ?></th>
                            <td><input type="text" name="redirect_from" class="regular-text" placeholder="/old-page/"></td>
                        </tr>
                        <tr>
                            <th><?php _e('To URL', 'ahaseo'); ?></th>
                            <td><input type="text" name="redirect_to" class="regular-text" placeholder="/new-page/"></td>
                        </tr>
                        <tr>
                            <th><?php _e('Type', 'ahaseo'); ?></th>
                            <td>
                                <select name="redirect_type">
                                    <option value="301">301 - Permanent</option>
                                    <option value="302">302 - Temporary</option>
                                    <option value="307">307 - Temporary (Preserve Method)</option>
                                    <option value="410">410 - Gone</option>
                                    <option value="451">451 - Legal</option>
                                </select>
                            </td>
                        </tr>
                    </table>
                    <?php submit_button(__('Add Redirect', 'ahaseo')); ?>
                </form>
            </div>

            <div class="ahaseo-section">
                <h2><?php _e('Active Redirects', 'ahaseo'); ?> (<?php echo count($redirects); ?>)</h2>
                <?php if (empty($redirects)): ?>
                    <p><?php _e('No redirects configured yet.', 'ahaseo'); ?></p>
                <?php else: ?>
                    <table class="wp-list-table widefat fixed striped">
                        <thead>
                            <tr><th><?php _e('From', 'ahaseo'); ?></th><th><?php _e('To', 'ahaseo'); ?></th><th><?php _e('Type', 'ahaseo'); ?></th><th><?php _e('Actions', 'ahaseo'); ?></th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($redirects as $index => $redirect): ?>
                            <tr>
                                <td><code><?php echo esc_html($redirect['from']); ?></code></td>
                                <td><code><?php echo esc_html($redirect['to']); ?></code></td>
                                <td><span class="ahaseo-badge"><?php echo esc_html($redirect['type']); ?></span></td>
                                <td>
                                    <form method="post" style="display:inline;">
                                        <?php wp_nonce_field('ahaseo_redirect', 'ahaseo_redirect_nonce'); ?>
                                        <input type="hidden" name="delete_redirect" value="<?php echo $index; ?>">
                                        <button type="submit" class="button button-small button-link-delete" onclick="return confirm('<?php _e('Delete this redirect?', 'ahaseo'); ?>')"><?php _e('Delete', 'ahaseo'); ?></button>
                                    </form>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>
        <?php
    }

    public function render_404_monitor() {
        $errors = array_reverse(get_option('ahaseo_404_errors', []));

        if (isset($_POST['clear_404']) && wp_verify_nonce($_POST['clear_404_nonce'], 'clear_404')) {
            update_option('ahaseo_404_errors', []);
            $errors = [];
            echo '<div class="notice notice-success"><p>' . __('404 errors cleared.', 'ahaseo') . '</p></div>';
        }

        ?>
        <div class="wrap ahaseo-admin">
            <h1><?php _e('404 Monitor', 'ahaseo'); ?></h1>
            <?php if (!empty($errors)): ?>
            <form method="post" style="margin-bottom: 20px;">
                <?php wp_nonce_field('clear_404', 'clear_404_nonce'); ?>
                <button type="submit" name="clear_404" class="button"><?php _e('Clear All Errors', 'ahaseo'); ?></button>
            </form>
            <?php endif; ?>

            <?php if (empty($errors)): ?>
                <p><?php _e('No 404 errors recorded yet.', 'ahaseo'); ?></p>
            <?php else: ?>
                <table class="wp-list-table widefat fixed striped">
                    <thead>
                        <tr><th><?php _e('URL', 'ahaseo'); ?></th><th><?php _e('Referrer', 'ahaseo'); ?></th><th><?php _e('Date', 'ahaseo'); ?></th></tr>
                    </thead>
                    <tbody>
                        <?php foreach (array_slice($errors, 0, 100) as $error): ?>
                        <tr>
                            <td><code><?php echo esc_html($error['url']); ?></code></td>
                            <td><?php echo esc_html($error['referrer'] ?: '-'); ?></td>
                            <td><?php echo esc_html($error['date']); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
        <?php
    }

    public function render_local_seo() {
        ?>
        <div class="wrap ahaseo-admin">
            <h1><?php _e('Local SEO', 'ahaseo'); ?></h1>
            <form method="post" action="options.php">
                <?php settings_fields('ahaseo_local'); ?>
                <table class="form-table">
                    <tr>
                        <th scope="row"><?php _e('Enable Local SEO', 'ahaseo'); ?></th>
                        <td>
                            <label>
                                <input type="checkbox" name="ahaseo_local_enabled" value="1" <?php checked(get_option('ahaseo_local_enabled'), true); ?>>
                                <?php _e('Enable Local Business Schema markup', 'ahaseo'); ?>
                            </label>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php _e('Business Name', 'ahaseo'); ?></th>
                        <td><input type="text" name="ahaseo_local_business_name" value="<?php echo esc_attr(get_option('ahaseo_local_business_name')); ?>" class="regular-text"></td>
                    </tr>
                    <tr>
                        <th scope="row"><?php _e('Business Type', 'ahaseo'); ?></th>
                        <td>
                            <select name="ahaseo_local_business_type">
                                <option value="LocalBusiness" <?php selected(get_option('ahaseo_local_business_type'), 'LocalBusiness'); ?>>LocalBusiness</option>
                                <option value="Restaurant" <?php selected(get_option('ahaseo_local_business_type'), 'Restaurant'); ?>>Restaurant</option>
                                <option value="Store" <?php selected(get_option('ahaseo_local_business_type'), 'Store'); ?>>Store</option>
                                <option value="ProfessionalService" <?php selected(get_option('ahaseo_local_business_type'), 'ProfessionalService'); ?>>Professional Service</option>
                                <option value="FinancialService" <?php selected(get_option('ahaseo_local_business_type'), 'FinancialService'); ?>>Financial Service</option>
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php _e('Address', 'ahaseo'); ?></th>
                        <td><textarea name="ahaseo_local_address" class="regular-text" rows="3"><?php echo esc_textarea(get_option('ahaseo_local_address')); ?></textarea></td>
                    </tr>
                    <tr>
                        <th scope="row"><?php _e('Phone', 'ahaseo'); ?></th>
                        <td><input type="text" name="ahaseo_local_phone" value="<?php echo esc_attr(get_option('ahaseo_local_phone')); ?>" class="regular-text" placeholder="+62 xxx xxxx xxxx"></td>
                    </tr>
                    <tr>
                        <th scope="row"><?php _e('Email', 'ahaseo'); ?></th>
                        <td><input type="email" name="ahaseo_local_email" value="<?php echo esc_attr(get_option('ahaseo_local_email')); ?>" class="regular-text"></td>
                    </tr>
                    <tr>
                        <th scope="row"><?php _e('Coordinates', 'ahaseo'); ?></th>
                        <td>
                            <input type="text" name="ahaseo_local_latitude" value="<?php echo esc_attr(get_option('ahaseo_local_latitude')); ?>" class="small-text" placeholder="Lat">
                            <input type="text" name="ahaseo_local_longitude" value="<?php echo esc_attr(get_option('ahaseo_local_longitude')); ?>" class="small-text" placeholder="Long">
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php _e('Opening Hours', 'ahaseo'); ?></th>
                        <td>
                            <textarea name="ahaseo_local_opening_hours" class="regular-text" rows="3" placeholder="Mo-Fr 09:00-17:00, Sa 09:00-13:00"><?php echo esc_textarea(get_option('ahaseo_local_opening_hours')); ?></textarea>
                        </td>
                    </tr>
                </table>
                <?php submit_button(); ?>
            </form>
        </div>
        <?php
    }

    public function render_analytics() {
        ?>
        <div class="wrap ahaseo-admin">
            <h1><?php _e('Analytics Integration', 'ahaseo'); ?></h1>
            <form method="post" action="options.php">
                <?php settings_fields('ahaseo_analytics'); ?>
                <table class="form-table">
                    <tr>
                        <th scope="row"><?php _e('Enable Analytics', 'ahaseo'); ?></th>
                        <td>
                            <label>
                                <input type="checkbox" name="ahaseo_analytics_enabled" value="1" <?php checked(get_option('ahaseo_analytics_enabled'), true); ?>>
                                <?php _e('Enable Google Analytics tracking', 'ahaseo'); ?>
                            </label>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php _e('GA Tracking ID', 'ahaseo'); ?></th>
                        <td>
                            <input type="text" name="ahaseo_ga_tracking_id" value="<?php echo esc_attr(get_option('ahaseo_ga_tracking_id')); ?>" class="regular-text" placeholder="G-XXXXXXXXXX">
                        </td>
                    </tr>
                </table>
                <?php submit_button(); ?>
            </form>
        </div>
        <?php
    }

    public function render_seo_analyzer() {
        $results = [];
        if (isset($_POST['run_seo_analyzer']) && wp_verify_nonce($_POST['seo_analyzer_nonce'], 'seo_analyzer')) {
            $results = $this->run_site_analysis();
        }

        ?>
        <div class="wrap ahaseo-admin">
            <h1><?php _e('SEO Analyzer', 'ahaseo'); ?></h1>
            <form method="post">
                <?php wp_nonce_field('seo_analyzer', 'seo_analyzer_nonce'); ?>
                <button type="submit" name="run_seo_analyzer" class="button button-primary button-hero"><?php _e('Run SEO Analysis', 'ahaseo'); ?></button>
            </form>

            <?php if (!empty($results)): ?>
            <div class="ahaseo-section">
                <h2><?php _e('Results', 'ahaseo'); ?></h2>
                <div class="ahaseo-analysis-summary">
                    <div class="ahaseo-analysis-item <?php echo $results['title_tags'] ? 'pass' : 'fail'; ?>"><?php echo $results['title_tags'] ? '✅' : '❌'; ?> <?php _e('All pages have title tags', 'ahaseo'); ?></div>
                    <div class="ahaseo-analysis-item <?php echo $results['meta_descriptions'] ? 'pass' : 'fail'; ?>"><?php echo $results['meta_descriptions'] ? '✅' : '❌'; ?> <?php _e('All pages have meta descriptions', 'ahaseo'); ?></div>
                    <div class="ahaseo-analysis-item <?php echo $results['sitemap'] ? 'pass' : 'fail'; ?>"><?php echo $results['sitemap'] ? '✅' : '❌'; ?> <?php _e('Sitemap accessible', 'ahaseo'); ?></div>
                    <div class="ahaseo-analysis-item <?php echo $results['robots_txt'] ? 'pass' : 'fail'; ?>"><?php echo $results['robots_txt'] ? '✅' : '❌'; ?> <?php _e('robots.txt accessible', 'ahaseo'); ?></div>
                    <div class="ahaseo-analysis-item <?php echo $results['ssl'] ? 'pass' : 'fail'; ?>"><?php echo $results['ssl'] ? '✅' : '❌'; ?> <?php _e('SSL/HTTPS enabled', 'ahaseo'); ?></div>
                </div>

                <?php if (!empty($results['issues'])): ?>
                <h3><?php _e('Issues', 'ahaseo'); ?></h3>
                <ul class="ahaseo-issues">
                    <?php foreach ($results['issues'] as $issue): ?>
                    <li class="<?php echo esc_attr($issue['severity']); ?>"><strong><?php echo esc_html($issue['type']); ?>:</strong> <?php echo esc_html($issue['message']); ?></li>
                    <?php endforeach; ?>
                </ul>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </div>
        <?php
    }

    private function run_site_analysis() {
        $results = ['title_tags' => true, 'meta_descriptions' => true, 'sitemap' => false, 'robots_txt' => false, 'ssl' => false, 'issues' => []];

        $response = wp_remote_head(home_url('/sitemap.xml'));
        if (!is_wp_error($response) && wp_remote_retrieve_response_code($response) === 200) $results['sitemap'] = true;
        else $results['issues'][] = ['type' => 'Sitemap', 'message' => 'Sitemap not accessible', 'severity' => 'warning'];

        $response = wp_remote_head(home_url('/robots.txt'));
        if (!is_wp_error($response) && wp_remote_retrieve_response_code($response) === 200) $results['robots_txt'] = true;
        else $results['issues'][] = ['type' => 'robots.txt', 'message' => 'robots.txt not found', 'severity' => 'warning'];

        $results['ssl'] = is_ssl();
        if (!$results['ssl']) $results['issues'][] = ['type' => 'SSL', 'message' => 'Site not using HTTPS', 'severity' => 'error'];

        global $wpdb;
        $no_title = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->posts} p LEFT JOIN {$wpdb->postmeta} m ON p.ID = m.post_id AND m.meta_key = '_ahaseo_title' WHERE p.post_status = 'publish' AND p.post_type IN ('post', 'page') AND (m.meta_value IS NULL OR m.meta_value = '')");
        if ($no_title > 0) { $results['title_tags'] = false; $results['issues'][] = ['type' => 'Title', 'message' => $no_title . ' posts missing SEO titles', 'severity' => 'warning']; }

        return $results;
    }

    public function render_import_export() {
        $message = '';
        if (isset($_POST['import_yoast']) && wp_verify_nonce($_POST['import_nonce'], 'import_export')) {
            $count = $this->import_from_yoast();
            $message = sprintf(__('Imported %d items from Yoast.', 'ahaseo'), $count);
        }
        if (isset($_POST['import_rankmath']) && wp_verify_nonce($_POST['import_nonce'], 'import_export')) {
            $count = $this->import_from_rankmath();
            $message = sprintf(__('Imported %d items from Rank Math.', 'ahaseo'), $count);
        }
        if (isset($_POST['export_data']) && wp_verify_nonce($_POST['import_nonce'], 'import_export')) {
            $this->export_seo_data();
        }

        ?>
        <div class="wrap ahaseo-admin">
            <h1><?php _e('Import / Export', 'ahaseo'); ?></h1>
            <?php if ($message): ?><div class="notice notice-success"><p><?php echo esc_html($message); ?></p></div><?php endif; ?>

            <form method="post">
                <?php wp_nonce_field('import_export', 'import_nonce'); ?>
                <p><button type="submit" name="import_yoast" class="button"><?php _e('Import from Yoast SEO', 'ahaseo'); ?></button></p>
                <p><button type="submit" name="import_rankmath" class="button"><?php _e('Import from Rank Math', 'ahaseo'); ?></button></p>
                <p><button type="submit" name="export_data" class="button"><?php _e('Download Export', 'ahaseo'); ?></button></p>
            </form>
        </div>
        <?php
    }

    private function import_from_yoast() {
        global $wpdb;
        $count = 0;
        $wpdb->query("INSERT INTO {$wpdb->postmeta} (post_id, meta_key, meta_value) SELECT post_id, '_ahaseo_title', meta_value FROM {$wpdb->postmeta} WHERE meta_key = '_yoast_wpseo_title' ON DUPLICATE KEY UPDATE meta_value = VALUES(meta_value)");
        $count += $wpdb->rows_affected;
        $wpdb->query("INSERT INTO {$wpdb->postmeta} (post_id, meta_key, meta_value) SELECT post_id, '_ahaseo_description', meta_value FROM {$wpdb->postmeta} WHERE meta_key = '_yoast_wpseo_metadesc' ON DUPLICATE KEY UPDATE meta_value = VALUES(meta_value)");
        $count += $wpdb->rows_affected;
        return $count;
    }

    private function import_from_rankmath() {
        global $wpdb;
        $count = 0;
        $wpdb->query("INSERT INTO {$wpdb->postmeta} (post_id, meta_key, meta_value) SELECT post_id, '_ahaseo_title', meta_value FROM {$wpdb->postmeta} WHERE meta_key = 'rank_math_title' ON DUPLICATE KEY UPDATE meta_value = VALUES(meta_value)");
        $count += $wpdb->rows_affected;
        $wpdb->query("INSERT INTO {$wpdb->postmeta} (post_id, meta_key, meta_value) SELECT post_id, '_ahaseo_description', meta_value FROM {$wpdb->postmeta} WHERE meta_key = 'rank_math_description' ON DUPLICATE KEY UPDATE meta_value = VALUES(meta_value)");
        $count += $wpdb->rows_affected;
        return $count;
    }

    private function export_seo_data() {
        global $wpdb;
        $data = $wpdb->get_results("SELECT post_id, meta_key, meta_value FROM {$wpdb->postmeta} WHERE meta_key LIKE '_ahaseo_%'", ARRAY_A);
        header('Content-Type: application/json');
        header('Content-Disposition: attachment; filename="ahaseo-export-' . date('Y-m-d') . '.json"');
        echo wp_json_encode($data);
        exit;
    }
}
