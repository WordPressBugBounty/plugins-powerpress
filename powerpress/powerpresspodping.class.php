<?php

if (!defined('ABSPATH')) exit;


class PowerPressPodping
{
    const AUTH_REJECTED = 401;

    /**
     * Podping constructor.
     */
    public function __construct(){}


    /**
     * Calls Blubrry API to pubilsh update to Podping
     * @param string $url URL of feed to update
     * @param string $program_keyword Blubrry program keyword
     * @throws Exception Throws exception if keyword is missing or if Blubrry API returns an error
     * @return bool
     */
    public function publish($url, $program_keyword = "", $reason=false) {

        $GeneralSettings = get_option('powerpress_general', array());
        if (!$program_keyword) {
            $program_keyword = $GeneralSettings['blubrry_program_keyword'];
        }
        if (!$program_keyword) {
            throw new Exception("Could not detect Blubrry program keyword." );
        }

        $post_array = array('auth_suffix' => $this->getAuthKey(), 'powerpress_version' => POWERPRESS_VERSION, 'feed_url' => $url);

        if ($reason)
            $post_array['reason'] = $reason;

        require_once(POWERPRESS_ABSPATH . '/powerpressadmin-auth.class.php');
        $creds = get_option('powerpress_creds');
        $auth = new PowerPressAuth();
        if ($creds) {
            $accessToken = powerpress_getAccessToken();
            $req_url = sprintf('/2/episode/%s/podping-notification/?format=json&cache=' . wp_rand(), rawurlencode($program_keyword));
            $req_url .= (defined('POWERPRESS_BLUBRRY_API_QSA') ? '?' . POWERPRESS_BLUBRRY_API_QSA : '');
            $req_url .= (defined('POWERPRESS_PUBLISH_PROTECTED') ? '&protected=true' : '');
            $podping_results = $auth->api($accessToken, $req_url, $post_array, false, 60 * 30);
        } else {
            if (empty($GeneralSettings['blubrry_auth'])) {
                throw new Exception("No Blubrry account linked." );
            }

            // PAUSED WHILE THE LAST REJECTION IS 0 TO 24H OLD
            $rejected_at = (int)get_option('powerpress_podping_auth_rejected', 0);
            $pause_age = time() - $rejected_at;
            if ($rejected_at > 0 && $pause_age >= 0 && $pause_age < DAY_IN_SECONDS) {
                throw new Exception('Podping paused after a rejected Blubrry login.', (int) self::AUTH_REJECTED);
            }

            $api_url_array = powerpress_get_api_array();
            foreach ($api_url_array as $index => $api_url) {
                $req_url = sprintf('/episode/%s/podping-notification/?format=json&cache=' . wp_rand(), rawurlencode($program_keyword));
                $req_url .= (defined('POWERPRESS_BLUBRRY_API_QSA') ? '&' . POWERPRESS_BLUBRRY_API_QSA : '');
                $req_url .= (defined('POWERPRESS_PUBLISH_PROTECTED') ? '&protected=true' : '');
                $json_data = powerpress_remote_fopen(rtrim($api_url, '/') . $req_url, $GeneralSettings['blubrry_auth'], $post_array, 60 * 30); // give this up to 30 minutes, though 3 seocnds to 20 seconds is all one should need.
                if (!$json_data && $api_url == 'https://api.blubrry.com/' && !self::loginRejected()) { // Let's force cURL and see if that helps...
                    $json_data = powerpress_remote_fopen(rtrim($api_url, '/') . $req_url, $GeneralSettings['blubrry_auth'], $post_array, 60 * 30, false, true);
                }
                if ($json_data != false || self::loginRejected())
                    break;
            }
            $podping_results = powerpress_json_decode($json_data);

            // REJECTED LOGIN, PAUSE FOR A DAY
            if (self::loginRejected($podping_results)) {
                update_option('powerpress_podping_auth_rejected', time(), false);
                throw new Exception('Podping error: Blubrry login rejected.', (int) self::AUTH_REJECTED);
            }

            // CLEAR AN EXPIRED PAUSE
            if ($rejected_at > 0 && is_array($podping_results)) {
                delete_option('powerpress_podping_auth_rejected');
            }
        }

        if (!$podping_results || !empty($podping_results['error'])) {
            $error = $auth->getLastError();
            if (!empty($podping_results['error'])) {
                $error = $podping_results['error'];
            }
            if ($error) {
                throw new Exception(sprintf('Podping error: %s', esc_html($error)));
            } else {
                throw new Exception("Unknown podping error occurred.");
            }
        }
        return true;
    }

    /** queue the notice for a failed ping, true when the login was rejected */
    public static function reportFailure(Exception $e): bool {
        // REJECTED LOGIN, RECONNECT LINK FOR ADMINS
        if ($e->getCode() === self::AUTH_REJECTED) {
            $message = esc_html__('Blubrry login rejected, podping paused.', 'powerpress');

            if (current_user_can(POWERPRESS_CAPABILITY_MANAGE_OPTIONS)) {
                $tools_url = esc_url(admin_url('admin.php?page=powerpress/powerpressadmin_tools.php'));
                $link_text = esc_html__('Reset & Reconnect', 'powerpress');
                $message = "{$message} <a href=\"{$tools_url}\">{$link_text}</a>";
            }

            powerpress_page_message_add_error($message);

            return true;
        }

        // OTHER FAILURES, DEBUG ONLY
        if (defined('WP_DEBUG') && WP_DEBUG) {
            powerpress_page_message_add_error($e->getMessage());
        }

        return false;
    }

    /** true when the api turned down the saved basic auth login: a 401, or a forced password reset */
    private static function loginRejected($results = null): bool {
        if ((int)($GLOBALS['g_powerpress_remote_errorno'] ?? 0) === 401) {
            return true;
        }

        $error = (is_array($results) && !empty($results['error'])) ? (string)$results['error'] : '';

        return stripos($error, 'password is no longer valid') !== false;
    }

    /**
     * @return string
     */
    public function getAuthKey()
    {
        $auth_key = get_option('powerpress_podping_authkey');

        // generate auth key only once for each powerpress install
        if (!$auth_key) {
            $feed_url = get_home_url() . '/feed/podcast';
            // start with crc32 of the feed url
            $auth_key = (string) crc32($feed_url);
            $needed_characters = 22 - strlen($auth_key);
            $charset = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789';

            // fill in the rest of the 22 total characters randomly
            while ($needed_characters) {
                $auth_key .= $charset[wp_rand(0, strlen($charset) - 1)];
                $needed_characters -= 1;
            }

            update_option('powerpress_podping_authkey', $auth_key);
        }
        return $auth_key;
    }
}