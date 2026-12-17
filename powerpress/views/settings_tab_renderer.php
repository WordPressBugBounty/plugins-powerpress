<?php
/**
 * tab bar + panels + sidebar for the settings pages
 *
 * tab keys:
 * - id          settings-{id} panel + {id}-tab button
 * - label       tab button text
 * - title       sidebar toggle tooltip (default Blubrry Services)
 * - sub_nav     sidebar buttons above the services card (callable), in the block js/settings-tabs.js expands
 * - content     main column (callable)
 * - pane        content in one {id}-all pane + hidden {id}-default-open button
 * - in_tab_bar  tab button shown (default true)
 */

// ===========
// PAGE LAYOUT
// ===========

/** tabbed settings page */
function powerpress_render_tabbed_settings_page(array $tabs, $General, string $feed_url): void {
    // 1. ACTIVE TAB
    $active_id = '';
    foreach ($tabs as $tab) {
        if ($tab['in_tab_bar'] ?? true) {
            $active_id = $tab['id'];
            break;
        }
    }

    // 2. ENTER KEY SAVE BUTTON
    ?>
    <input type="submit" name="Submit" value="<?php esc_attr_e('Save Changes', 'powerpress'); ?>" class="screen-reader-text" tabindex="-1" aria-hidden="true" />
    <?php

    // 3. TAB BAR
    ?>
    <div class="pp-tab" id="pp-settings-tab-bar" data-current-tab="settings-<?php echo esc_attr($active_id); ?>">
        <?php foreach ($tabs as $tab) {
            if (!($tab['in_tab_bar'] ?? true)) continue;

            $id = $tab['id'];
            $class = ($tab['id'] === $active_id) ? 'tablinks active' : 'tablinks';
            ?>
        <button type="button" id="<?php echo esc_attr($id); ?>-tab" class="<?php echo esc_attr($class); ?>" data-pp-tab="settings-<?php echo esc_attr($id); ?>" onclick="powerpress_openTab(event, 'settings-<?php echo esc_js($id); ?>')"><?php echo esc_html($tab['label']); ?></button>
        <?php } ?>
    </div>
    <?php

    // 4. PANELS
    foreach ($tabs as $tab) {
        powerpress_render_settings_tab($tab, $General, $tab['id'] === $active_id, $feed_url);
    }
}

/** settings panel w/ sidebar column + main column */
function powerpress_render_settings_tab(array $tab, $General, bool $active, string $feed_url): void {
    $id = $tab['id'];
    $class = $active ? 'pp-tabcontent active' : 'pp-tabcontent';
    $title = $tab['title'] ?? __('Blubrry Services', 'powerpress');
    ?>
    <div id="settings-<?php echo esc_attr($id); ?>" class="<?php echo esc_attr($class); ?>">
        <!-- SIDEBAR COLUMN -->
        <div class="pp-sidenav-toggle-container">
            <?php powerpress_render_sidenav_toggle($tab['id'], $title, $General, $feed_url); ?>
            <div class="pp-sidenav">
                <?php if (isset($tab['sub_nav'])) { ?>
                <div data-pp-subnav="settings-<?php echo esc_attr($id); ?>">
                    <?php $tab['sub_nav'](); ?>
                </div>
                <?php }

                powerpressadmin_edit_blubrry_services($General);
                powerpress_render_sidenav_links();
                ?>
            </div>
        </div>

        <!-- MAIN COLUMN -->
        <div class="pp-tab-main">
            <?php if (!empty($tab['pane'])) { ?>
            <button type="button" style="display: none;" id="<?php echo esc_attr($id); ?>-default-open" class="pp-sidenav-tablinks active" onclick="sideNav(event, '<?php echo esc_js($id); ?>-all')"><img class="pp-nav-icon" alt="" src="<?php echo esc_url(powerpress_get_root_url() . 'images/settings_nav_icons/rss-symbol.svg'); ?>"></button>
            <div id="<?php echo esc_attr($id); ?>-all" class="pp-sidenav-tab active">
                <?php $tab['content'](); ?>
            </div>
            <?php } else {
                $tab['content']();
            } ?>
        </div>
    </div>
    <?php
}

// ==============
// SIDEBAR PIECES
// ==============

/** sidebar toggle bar w/ feed + hosting links */
function powerpress_render_sidenav_toggle(string $tab_id, string $title, $General, string $feed_url): void {
    $id = "{$tab_id}-toggle-sidenav";
    $has_hosting = !empty($General['blubrry_program_keyword']);
    $hosting_url = powerpress_get_publish_url();
    ?>
    <div id="<?php echo esc_attr($id); ?>" class="pp-sidenav__toggle" title="<?php echo esc_attr($title); ?>" aria-label="<?php esc_attr_e('Toggle menu', 'powerpress'); ?>">
        <span class="pp-sidenav__toggle-menu" onclick="powerpress_displaySideNav(this.parentElement);">
            <span class="pp-sidenav__toggle-icon dashicons dashicons-menu"></span>
            <span class="pp-sidenav__toggle-text"><?php esc_html_e('More Options', 'powerpress'); ?></span>
            <span class="dashicons dashicons-arrow-down-alt2"></span>
        </span>
        <span class="pp-sidenav__toggle-actions">
            <?php if ($has_hosting) { ?>
            <a class="pp-sidenav__toggle-hosting" href="<?php echo esc_url($hosting_url); ?>" target="_blank" title="<?php esc_attr_e('Blubrry Dashboard', 'powerpress'); ?>" onclick="event.stopPropagation();">
                <img src="<?php echo esc_url(powerpress_get_root_url() . 'images/settings_nav_icons/blubrry.svg'); ?>" alt="Blubrry" width="20" height="20">
            </a>
            <?php } ?>
            <a class="pp-sidenav__toggle-feed" href="<?php echo esc_url($feed_url); ?>" target="_blank" title="<?php esc_attr_e('View RSS Feed', 'powerpress'); ?>" onclick="event.stopPropagation();">
                <span class="dashicons dashicons-rss"></span>
            </a>
        </span>
    </div>
    <?php
}

/** sidebar resource links */
function powerpress_render_sidenav_links(): void {
    $links = [
        ['https://www.blubrry.com/support/', __('POWERPRESS DOCUMENTATION', 'powerpress')],
        ['https://www.blubrry.com/podcast-insider/', __('PODCAST INSIDER BLOG', 'powerpress')],
        ['https://blubrry.com/manual/', __('PODCAST MANUAL', 'powerpress')],
        ['https://blubrry.com/services/', __('BLUBRRY RESOURCES', 'powerpress')],
        ['https://blubrry.com/support/', __('BLUBRRY SUPPORT', 'powerpress')],
        ['https://wordpress.org/support/plugin/powerpress/', __('BLUBRRY POWERPRESS FORUM', 'powerpress')],
    ];
    ?>
    <div class="pp-sidenav-links">
        <?php foreach ($links as [$url, $label]) { ?>
        <div class="pp-sidenav-extra"><a href="<?php echo esc_url($url); ?>" class="pp-sidenav-extra-text"><?php echo esc_html($label); ?></a></div>
        <?php } ?>
    </div>
    <?php
}
