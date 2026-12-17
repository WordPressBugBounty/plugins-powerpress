<!--
Episode Link Template
-->
<?php

$episode_link = $DataSource['episode_link'] ?? '';

?>
<div class="pp-section-content">

    <!-- SECTION TITLE -->
    <div class="row" style="margin-top: 10px;">
        <div class="col">
            <h4 id="pp-episode-link-title-<?php echo esc_attr($FeedSlug); ?>" class="pp-section-title-block" style="width: auto;"><?php esc_html_e('Episode Link', 'powerpress'); ?></h4>
        </div>
    </div>

    <!-- SECTION DESCRIPTION -->
    <div class="row" style="margin-top: 10px;">
        <div class="col">
            <p class="pp-box-text" style="margin-top: 0;">
                <?php esc_html_e('Overrides the link for this episode in this feed. Podcast apps will open this URL instead of the WordPress post. The post itself keeps its URL.', 'powerpress'); ?>
            </p>
        </div>
    </div>

    <!-- EPISODE LINK INPUT -->
    <div class="col-12" style="margin-top: 10px;">
        <div class="row">
            <input class="pp-settings-text-input"
                type="text"
                id="pp-episode-link-<?php echo esc_attr($FeedSlug); ?>"
                name="<?php echo esc_attr($namePrefix); ?>[episode_link]"
                value="<?php echo esc_textarea($episode_link); ?>"
                placeholder="https://example.com/myepisode"
                aria-labelledby="pp-episode-link-title-<?php echo esc_attr($FeedSlug); ?>"
                style="width: 100%;" />
        </div>
    </div>
</div>
<br>
