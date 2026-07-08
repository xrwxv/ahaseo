<?php
class AHA_SEO_GSC_Admin {

    public static function add_menu() {
        add_submenu_page(
            'ahaseo',
            __('Search Console', 'ahaseo'),
            __('Search Console', 'ahaseo'),
            'manage_options',
            'ahaseo-gsc',
            [__CLASS__, 'render_page']
        );
    }

    public static function register_settings() {
        register_setting('ahaseo_gsc', 'ahaseo_gsc_api_key');
        register_setting('ahaseo_gsc', 'ahaseo_gsc_site_url');
    }

    public static function render_page() {
        $gsc = AHA_SEO_GSC::init();
        $api_key = get_option('ahaseo_gsc_api_key', '');
        $site_url = get_option('ahaseo_gsc_site_url', '');
        $connected = $gsc->is_connected();

        // Handle disconnect
        if (isset($_GET['disconnect']) && wp_verify_nonce($_GET['disconnect'], 'aha_gsc_disconnect')) {
            delete_option('ahaseo_gsc_api_key');
            delete_option('ahaseo_gsc_site_url');
            delete_option('ahaseo_gsc_cached_data');
            wp_redirect(admin_url('admin.php?page=ahaseo-gsc&disconnected=1'));
            exit;
        }

        ?>
        <div class="wrap ahaseo-admin">
            <h1><?php _e('Google Search Console', 'ahaseo'); ?></h1>

            <?php if (isset($_GET['disconnected'])): ?>
                <div class="notice notice-success"><p><?php _e('Berhasil disconnect dari Google Search Console.', 'ahaseo'); ?></p></div>
            <?php endif; ?>

            <?php if (!$connected): ?>
                <!-- Simple Setup Form -->
                <div class="ahaseo-section" style="max-width: 600px;">
                    <h2><?php _e('Setup Google Search Console', 'ahaseo'); ?></h2>
                    <p style="color: #646970;"><?php _e('Hanya butuh 2 langkah. Tidak perlu OAuth, consent screen, atau redirect URI.', 'ahaseo'); ?></p>

                    <div class="aha-gsc-simple-steps">
                        <div class="aha-gsc-step-simple">
                            <span class="aha-gsc-step-num">1</span>
                            <div>
                                <strong><?php _e('Buat API Key di Google Cloud', 'ahaseo'); ?></strong>
                                <p><?php _e('Buka', 'ahaseo'); ?> <a href="https://console.cloud.google.com/apis/credentials" target="_blank">Google Cloud Console</a> → APIs & Services → Credentials → Create Credentials → <strong>API Key</strong>.</p>
                                <p><?php _e('Kemudian enable', 'ahaseo'); ?> <strong>Search Console API</strong> <?php _e('di Library.', 'ahaseo'); ?></p>
                            </div>
                        </div>
                        <div class="aha-gsc-step-simple">
                            <span class="aha-gsc-step-num">2</span>
                            <div>
                                <strong><?php _e('Paste API Key & Site URL di bawah', 'ahaseo'); ?></strong>
                                <p><?php _e('Site URL harus sama persis dengan yang terdaftar di GSC (contoh:', 'ahaseo'); ?> <code>https://ahadigital.id/</code> <?php _e('atau', 'ahaseo'); ?> <code>sc-domain:ahadigital.id</code>)</p>
                            </div>
                        </div>
                    </div>

                    <form method="post" action="options.php" style="margin-top: 25px;">
                        <?php settings_fields('ahaseo_gsc'); ?>
                        <table class="form-table">
                            <tr>
                                <th scope="row"><?php _e('API Key', 'ahaseo'); ?></th>
                                <td>
                                    <input type="text" name="ahaseo_gsc_api_key" value="<?php echo esc_attr($api_key); ?>" class="regular-text" style="font-family:monospace;" placeholder="AIzaSy...">
                                    <p class="description"><?php _e('API Key dari Google Cloud Console.', 'ahaseo'); ?></p>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row"><?php _e('Site URL', 'ahaseo'); ?></th>
                                <td>
                                    <input type="text" name="ahaseo_gsc_site_url" value="<?php echo esc_attr($site_url); ?>" class="regular-text" placeholder="https://yoursite.com/ atau sc-domain:yoursite.com">
                                    <p class="description"><?php _e('URL property di Google Search Console Anda.', 'ahaseo'); ?></p>
                                </td>
                            </tr>
                        </table>
                        <?php submit_button(__('Simpan & Connect', 'ahaseo')); ?>
                    </form>
                </div>

            <?php else: ?>
                <!-- Connected Dashboard -->
                <div class="aha-gsc-dashboard">

                    <div class="ahaseo-section aha-gsc-status-bar">
                        <span class="aha-gsc-status-badge connected">● <?php _e('Connected', 'ahaseo'); ?></span>
                        <code style="font-size: 13px;"><?php echo esc_html($site_url); ?></code>
                        <a href="<?php echo esc_url(wp_nonce_url(admin_url('admin.php?page=ahaseo-gsc&disconnect=1'), 'aha_gsc_disconnect')); ?>" class="button button-small" style="margin-left:auto;">
                            <?php _e('Disconnect', 'ahaseo'); ?>
                        </a>
                    </div>

                    <!-- Controls -->
                    <div class="ahaseo-section">
                        <div class="aha-gsc-controls">
                            <select id="aha-gsc-days">
                                <option value="7"><?php _e('Last 7 Days', 'ahaseo'); ?></option>
                                <option value="28" selected><?php _e('Last 28 Days', 'ahaseo'); ?></option>
                                <option value="90"><?php _e('Last 3 Months', 'ahaseo'); ?></option>
                                <option value="180"><?php _e('Last 6 Months', 'ahaseo'); ?></option>
                                <option value="365"><?php _e('Last Year', 'ahaseo'); ?></option>
                            </select>
                            <button type="button" id="aha-gsc-refresh" class="button">
                                <span class="dashicons dashicons-update"></span> <?php _e('Refresh', 'ahaseo'); ?>
                            </button>
                        </div>
                    </div>

                    <!-- Overview Cards -->
                    <div class="aha-gsc-overview" id="aha-gsc-overview">
                        <div class="aha-gsc-card clicks">
                            <div class="aha-gsc-card-label"><?php _e('Total Clicks', 'ahaseo'); ?></div>
                            <div class="aha-gsc-card-value" id="gsc-clicks">-</div>
                        </div>
                        <div class="aha-gsc-card impressions">
                            <div class="aha-gsc-card-label"><?php _e('Impressions', 'ahaseo'); ?></div>
                            <div class="aha-gsc-card-value" id="gsc-impressions">-</div>
                        </div>
                        <div class="aha-gsc-card ctr">
                            <div class="aha-gsc-card-label"><?php _e('Avg. CTR', 'ahaseo'); ?></div>
                            <div class="aha-gsc-card-value" id="gsc-ctr">-</div>
                        </div>
                        <div class="aha-gsc-card position">
                            <div class="aha-gsc-card-label"><?php _e('Avg. Position', 'ahaseo'); ?></div>
                            <div class="aha-gsc-card-value" id="gsc-position">-</div>
                        </div>
                    </div>

                    <!-- Chart -->
                    <div class="ahaseo-section">
                        <h2><?php _e('Performance Over Time', 'ahaseo'); ?></h2>
                        <div id="aha-gsc-chart" style="height: 300px; position: relative;">
                            <canvas id="aha-gsc-chart-canvas"></canvas>
                        </div>
                    </div>

                    <!-- Tabs -->
                    <div class="aha-gsc-tabs">
                        <button type="button" class="aha-gsc-tab active" data-tab="queries"><?php _e('Top Queries', 'ahaseo'); ?></button>
                        <button type="button" class="aha-gsc-tab" data-tab="pages"><?php _e('Top Pages', 'ahaseo'); ?></button>
                    </div>

                    <div class="aha-gsc-tab-content active" data-tab="queries">
                        <div class="ahaseo-section" style="border-radius:0 0 4px 4px;">
                            <table class="wp-list-table widefat fixed striped" id="aha-gsc-queries-table">
                                <thead>
                                    <tr>
                                        <th><?php _e('Query', 'ahaseo'); ?></th>
                                        <th style="text-align:right"><?php _e('Clicks', 'ahaseo'); ?></th>
                                        <th style="text-align:right"><?php _e('Impressions', 'ahaseo'); ?></th>
                                        <th style="text-align:right"><?php _e('CTR', 'ahaseo'); ?></th>
                                        <th style="text-align:right"><?php _e('Position', 'ahaseo'); ?></th>
                                    </tr>
                                </thead>
                                <tbody id="aha-gsc-queries-body">
                                    <tr><td colspan="5" style="text-align:center;padding:30px;"><?php _e('Loading...', 'ahaseo'); ?></td></tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="aha-gsc-tab-content" data-tab="pages">
                        <div class="ahaseo-section" style="border-radius:0 0 4px 4px;">
                            <table class="wp-list-table widefat fixed striped" id="aha-gsc-pages-table">
                                <thead>
                                    <tr>
                                        <th><?php _e('Page', 'ahaseo'); ?></th>
                                        <th style="text-align:right"><?php _e('Clicks', 'ahaseo'); ?></th>
                                        <th style="text-align:right"><?php _e('Impressions', 'ahaseo'); ?></th>
                                        <th style="text-align:right"><?php _e('CTR', 'ahaseo'); ?></th>
                                        <th style="text-align:right"><?php _e('Position', 'ahaseo'); ?></th>
                                    </tr>
                                </thead>
                                <tbody id="aha-gsc-pages-body">
                                    <tr><td colspan="5" style="text-align:center;padding:30px;"><?php _e('Loading...', 'ahaseo'); ?></td></tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                </div>

                <script>
                (function($) {
                    'use strict';

                    var nonce = '<?php echo wp_create_nonce('aha_gsc_nonce'); ?>';

                    function formatNumber(num) {
                        if (num >= 1000000) return (num / 1000000).toFixed(1) + 'M';
                        if (num >= 1000) return (num / 1000).toFixed(1) + 'K';
                        return num.toString();
                    }

                    function fetchData(type, days) {
                        return $.ajax({
                            url: ajaxurl,
                            type: 'POST',
                            data: {
                                action: 'aha_gsc_fetch_data',
                                nonce: nonce,
                                data_type: type,
                                days: days
                            }
                        });
                    }

                    function loadOverview(days) {
                        fetchData('overview', days).done(function(r) {
                            if (r.success) {
                                $('#gsc-clicks').text(formatNumber(r.data.clicks));
                                $('#gsc-impressions').text(formatNumber(r.data.impressions));
                                $('#gsc-ctr').text(r.data.ctr + '%');
                                $('#gsc-position').text(r.data.position);
                            }
                        });
                    }

                    function loadQueries(days) {
                        fetchData('queries', days).done(function(r) {
                            if (r.success) {
                                var html = '';
                                if (r.data.length === 0) {
                                    html = '<tr><td colspan="5" style="text-align:center;padding:30px;"><?php _e("No data available.", "ahaseo"); ?></td></tr>';
                                } else {
                                    r.data.forEach(function(row) {
                                        var ctr = row.impressions > 0 ? ((row.clicks / row.impressions) * 100).toFixed(2) : '0.00';
                                        html += '<tr>';
                                        html += '<td><code style="font-size:12px;background:#f0f6fc;padding:2px 6px;border-radius:3px;">' + escHtml(row.keys[0]) + '</code></td>';
                                        html += '<td style="text-align:right;font-weight:600;">' + formatNumber(row.clicks) + '</td>';
                                        html += '<td style="text-align:right;">' + formatNumber(row.impressions) + '</td>';
                                        html += '<td style="text-align:right;">' + ctr + '%</td>';
                                        html += '<td style="text-align:right;">' + row.position.toFixed(1) + '</td>';
                                        html += '</tr>';
                                    });
                                }
                                $('#aha-gsc-queries-body').html(html);
                            }
                        });
                    }

                    function loadPages(days) {
                        fetchData('pages', days).done(function(r) {
                            if (r.success) {
                                var html = '';
                                if (r.data.length === 0) {
                                    html = '<tr><td colspan="5" style="text-align:center;padding:30px;"><?php _e("No data available.", "ahaseo"); ?></td></tr>';
                                } else {
                                    r.data.forEach(function(row) {
                                        var url = row.keys[0];
                                        var display = url.replace(/^https?:\/\//, '').substring(0, 55);
                                        if (url.length > 55) display += '...';
                                        var ctr = row.impressions > 0 ? ((row.clicks / row.impressions) * 100).toFixed(2) : '0.00';
                                        html += '<tr>';
                                        html += '<td><a href="' + escUrl(url) + '" target="_blank" style="font-size:12px;word-break:break-all;">' + escHtml(display) + '</a></td>';
                                        html += '<td style="text-align:right;font-weight:600;">' + formatNumber(row.clicks) + '</td>';
                                        html += '<td style="text-align:right;">' + formatNumber(row.impressions) + '</td>';
                                        html += '<td style="text-align:right;">' + ctr + '%</td>';
                                        html += '<td style="text-align:right;">' + row.position.toFixed(1) + '</td>';
                                        html += '</tr>';
                                    });
                                }
                                $('#aha-gsc-pages-body').html(html);
                            }
                        });
                    }

                    function loadChart(days) {
                        fetchData('dates', days).done(function(r) {
                            if (r.success && r.data.length > 0) {
                                var labels = [], clicks = [], impressions = [];
                                r.data.forEach(function(row) {
                                    labels.push(row.keys[0].substring(5));
                                    clicks.push(row.clicks);
                                    impressions.push(row.impressions);
                                });
                                drawChart(labels, clicks, impressions);
                            }
                        });
                    }

                    function drawChart(labels, clicks, impressions) {
                        var canvas = document.getElementById('aha-gsc-chart-canvas');
                        if (!canvas) return;
                        var ctx = canvas.getContext('2d');
                        var w = canvas.parentElement.offsetWidth;
                        var h = 300;
                        canvas.width = w;
                        canvas.height = h;
                        ctx.clearRect(0, 0, w, h);

                        var pad = { t: 20, r: 60, b: 40, l: 60 };
                        var cw = w - pad.l - pad.r;
                        var ch = h - pad.t - pad.b;

                        var maxC = Math.max.apply(null, clicks);
                        var maxI = Math.max.apply(null, impressions);

                        // Grid
                        ctx.strokeStyle = '#e0e0e0';
                        ctx.lineWidth = 1;
                        for (var i = 0; i <= 5; i++) {
                            var y = pad.t + (ch / 5) * i;
                            ctx.beginPath(); ctx.moveTo(pad.l, y); ctx.lineTo(w - pad.r, y); ctx.stroke();
                        }

                        // Clicks line
                        ctx.strokeStyle = '#2271b1';
                        ctx.lineWidth = 2;
                        ctx.beginPath();
                        clicks.forEach(function(v, i) {
                            var x = pad.l + (cw / (labels.length - 1)) * i;
                            var y = pad.t + ch - ((v / maxC) * ch);
                            if (i === 0) ctx.moveTo(x, y); else ctx.lineTo(x, y);
                        });
                        ctx.stroke();

                        // Clicks fill
                        ctx.fillStyle = 'rgba(34,113,177,0.08)';
                        ctx.beginPath();
                        ctx.moveTo(pad.l, pad.t + ch);
                        clicks.forEach(function(v, i) {
                            var x = pad.l + (cw / (labels.length - 1)) * i;
                            var y = pad.t + ch - ((v / maxC) * ch);
                            ctx.lineTo(x, y);
                        });
                        ctx.lineTo(w - pad.r, pad.t + ch);
                        ctx.closePath(); ctx.fill();

                        // Impressions line (dashed)
                        ctx.strokeStyle = '#46b450';
                        ctx.lineWidth = 2;
                        ctx.setLineDash([5, 4]);
                        ctx.beginPath();
                        impressions.forEach(function(v, i) {
                            var x = pad.l + (cw / (labels.length - 1)) * i;
                            var y = pad.t + ch - ((v / maxI) * ch);
                            if (i === 0) ctx.moveTo(x, y); else ctx.lineTo(x, y);
                        });
                        ctx.stroke(); ctx.setLineDash([]);

                        // X labels
                        ctx.fillStyle = '#666'; ctx.font = '11px sans-serif'; ctx.textAlign = 'center';
                        var step = Math.ceil(labels.length / 7);
                        labels.forEach(function(l, i) {
                            if (i % step === 0) {
                                ctx.fillText(l, pad.l + (cw / (labels.length - 1)) * i, h - 15);
                            }
                        });

                        // Y labels (clicks left)
                        ctx.textAlign = 'right'; ctx.fillStyle = '#2271b1';
                        for (var i = 0; i <= 5; i++) {
                            var val = Math.round((maxC / 5) * (5 - i));
                            ctx.fillText(formatNumber(val), pad.l - 8, pad.t + (ch / 5) * i + 4);
                        }

                        // Y labels (impressions right)
                        ctx.textAlign = 'left'; ctx.fillStyle = '#46b450';
                        for (var i = 0; i <= 5; i++) {
                            var val = Math.round((maxI / 5) * (5 - i));
                            ctx.fillText(formatNumber(val), w - pad.r + 8, pad.t + (ch / 5) * i + 4);
                        }

                        // Legend
                        ctx.textAlign = 'left'; ctx.fillStyle = '#333'; ctx.font = '12px sans-serif';
                        ctx.fillStyle = '#2271b1'; ctx.fillRect(w - 170, 5, 12, 3);
                        ctx.fillStyle = '#333'; ctx.fillText('Clicks', w - 152, 13);
                        ctx.fillStyle = '#46b450'; ctx.fillRect(w - 90, 5, 12, 3);
                        ctx.fillStyle = '#333'; ctx.fillText('Impressions', w - 72, 13);
                    }

                    function escHtml(str) {
                        var d = document.createElement('div'); d.textContent = str; return d.innerHTML;
                    }
                    function escUrl(str) { return str.replace(/["'<>]/g, ''); }

                    function loadAll() {
                        var days = $('#aha-gsc-days').val();
                        loadOverview(days); loadQueries(days); loadPages(days); loadChart(days);
                    }

                    $(document).ready(function() {
                        $('.aha-gsc-tab').on('click', function() {
                            var tab = $(this).data('tab');
                            $('.aha-gsc-tab').removeClass('active');
                            $(this).addClass('active');
                            $('.aha-gsc-tab-content').removeClass('active');
                            $('.aha-gsc-tab-content[data-tab="' + tab + '"]').addClass('active');
                        });

                        $('#aha-gsc-refresh').on('click', function() {
                            $(this).prop('disabled', true);
                            loadAll();
                            setTimeout(function() { $('#aha-gsc-refresh').prop('disabled', false); }, 2000);
                        });

                        $('#aha-gsc-days').on('change', loadAll);

                        loadAll();
                        $(window).on('resize', function() { loadChart($('#aha-gsc-days').val()); });
                    });
                })(jQuery);
                </script>
            <?php endif; ?>
        </div>
        <?php
    }
}
