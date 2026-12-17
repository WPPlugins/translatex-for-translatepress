<?php
/*
Plugin Name: TranslateX for TranslatePress
Description: TranslateX automatic translator API for TranslatePress
Version: 1.0.0
Author URI: https://translatex.com
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html
Text Domain: translatex-for-translatepress
*/

/*  Copyright 2020 - 2025 GTranslate Inc. ( website: https://gtranslate.com )

    This program is free software; you can redistribute it and/or modify
    it under the terms of the GNU General Public License as published by
    the Free Software Foundation; either version 2 of the License, or
    (at your option) any later version.

    This program is distributed in the hope that it will be useful,
    but WITHOUT ANY WARRANTY; without even the implied warranty of
    MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
    GNU General Public License for more details.

    You should have received a copy of the GNU General Public License
    along with this program; if not, write to the Free Software
    Foundation, Inc., 51 Franklin St, Fifth Floor, Boston, MA  02110-1301  USA
*/

if(!defined('ABSPATH'))
    exit;

// add admin notices
add_action('admin_notices', function() {
    if(!is_plugin_active('translatepress-multilingual/index.php')) {
        echo '<div class="notice notice-warning">',
        '<p><strong><img src="' . esc_url(plugins_url('translatex_logo.svg', __FILE__)) . '" alt="Translate|X" height="20" style="vertical-align:bottom"> for TranslatePress:</strong> ' . esc_html__('TranslatePress plugin is missing or inactive!', 'translatex-for-translatepress') . '</p>',
        '</div>';
    }
});

// add custom css
add_action('admin_enqueue_scripts', function() {
    if(isset($_GET['page']) and $_GET['page'] == 'trp_machine_translation') {
        $custom_css = '.trp-alternative-engines-select__wrapper .tp-ai-upsell {display:none!important}';
        wp_add_inline_style('trp-settings-style', $custom_css);
    }
}, 20);

// add translatex into translatepress automatic translation engines list
add_filter('trp_machine_translation_engines', function($engines) {
    $engines[] = array(
        'value' => 'translatex',
        'label' => 'TranslateX',
    );

    return $engines;
}, 10);

add_action('trp_machine_translation_extra_settings_middle', function($mt_settings) {
    $api_key = isset($mt_settings['translatex-api-key']) ? $mt_settings['translatex-api-key'] : '';

    echo '<div class="trp-engine trp-automatic-translation-engine__container" id="translatex">';

    echo '<span class="trp-primary-text-bold">' . esc_html__('TranslateX API Key', 'translatex-for-translatepress') . '</span>';
    echo '<div class="trp-automatic-translation-api-key-container">';
    echo '<input type="text" id="trp-translatex-api-key" placeholder="' . esc_attr__('Add your API Key here...', 'translatex-for-translatepress') . '" class="trp-text-input" name="trp_machine_translation_settings[translatex-api-key]" value="' . esc_attr($api_key) . '">';
    echo '</div>';

    echo '<span class="trp-description-text">';
    /* translators: %s in the text represents a static link to translatex.com */
    printf(esc_html__('Enter your TranslateX API key. You can get your API key at %s', 'translatex-for-translatepress'), '<a href="https://translatex.com" target="_blank">https://translatex.com</a>');
    echo '</span>';

    echo '</div>';
});

add_filter('trp_machine_translation_sanitize_settings', function($mt_settings) {
    if(isset($_POST['trp_machine_translation_settings']['translatex-api-key'], $_REQUEST['trp_test_api_nonce_field']) and wp_verify_nonce(sanitize_text_field(wp_unslash($_REQUEST['trp_test_api_nonce_field'])), 'trp_test_api_nonce')) {
        $mt_settings['translatex-api-key'] = sanitize_text_field(wp_unslash($_POST['trp_machine_translation_settings']['translatex-api-key']));
    }

    return $mt_settings;
});

add_filter('trp_automatic_translation_engines_classes', function($classes) {
    $classes['translatex'] = 'TRPX_TranslateX_Machine_Translator';

    class TRPX_TranslateX_Machine_Translator extends TRP_Machine_Translator {

        public function send_request($sl, $tl, $strings_array) {
            $api_key = $this->get_api_key();

            $request_body = array();
            foreach($strings_array as $text)
                $request_body[] = 'text='.rawurlencode(html_entity_decode($text, ENT_QUOTES));
            $request_body = implode('&', $request_body);

            $response = wp_remote_post('https://api.translatex.com/translate?sl='.urlencode($sl).'&tl='.urlencode($tl).'&key='.urlencode($api_key), array(
                'headers' => array(
                    'accept' => '*',
                    'x-api-client' => 'TX-For-TranslatePress',
                ),
                'method' => 'POST',
                'timeout' => 45,
                'body' => $request_body,
            ));

            return $response;
        }

        public function translate_array($new_strings, $target_language_code, $source_language_code = null) {
            if($source_language_code == null)
                $source_language_code = $this->settings['default-language'];

            if(empty($new_strings) or !$this->verify_request_parameters($target_language_code, $source_language_code))
                return array();

            $source_language = $this->machine_translation_codes[$source_language_code];
            $target_language = $this->machine_translation_codes[$target_language_code];

            $translated_strings = array();

            // split our strings that need translation in chunks of maximum 100 strings
            $new_strings_chunks = array_chunk($new_strings, 100, true);

            // if there are more than 100 strings we make multiple requests
            foreach($new_strings_chunks as $new_strings_chunk){
                $response = $this->send_request($source_language, $target_language, $new_strings_chunk);

                // this is run only if "Log machine translation queries." is set to Yes.
                $this->machine_translator_logger->log(array(
                    'strings'   => serialize($new_strings_chunk),
                    'response'  => serialize($response ),
                    'lang_source'  => $source_language,
                    'lang_target'  => $target_language,
                ));

                // analyze the response
                if(is_array($response) and !is_wp_error($response) and isset($response['response']) and isset($response['response']['code']) and $response['response']['code'] == 200) {
                    $translation_response = json_decode($response['body']);

                    if(empty($translation_response->err)) {
                        $this->machine_translator_logger->count_towards_quota($new_strings_chunk);

                        // if we have strings build the translation strings array and make sure we keep the original keys from $new_string
                        $translations = empty($translation_response->translation) ? array() : $translation_response->translation;
                        $i = 0;

                        foreach($new_strings_chunk as $key => $old_string) {
                            if(empty($translations[$i])) {
                                // If for some reason the translation is empty, we use the original
                                $translated_strings[$key] = $old_string;
                            } else {
                                $translated_strings[$key] = $translations[$i];
                            }

                            $i++;
                        }
                    }

                    if($this->machine_translator_logger->quota_exceeded())
                        break;
                }
            }

            // will have the same indexes as $new_string or it will be an empty array if something went wrong
            return $translated_strings;
        }

        public function test_request() {
            return $this->send_request('en', 'it', array('Hello World!'));
        }

        public function get_api_key() {
            return isset($this->settings['trp_machine_translation_settings'], $this->settings['trp_machine_translation_settings']['translatex-api-key']) ? $this->settings['trp_machine_translation_settings']['translatex-api-key'] : false;
        }

        public function get_supported_languages() {
            $api_key = $this->get_api_key();

            if($api_key) {
                $response = wp_remote_get('https://api.translatex.com/supported-languages?key='.urlencode($api_key), array(
                    'headers' => array(
                        'accept' => '*',
                        'x-api-client' => 'TX-For-TranslatePress',
                    ),
                    'timeout' => 10,
                ));

                if(is_array($response) and !is_wp_error($response) and isset($response['response']) and isset($response['response']['code']) and $response['response']['code'] == 200) {
                    $data = json_decode($response['body']);

                    $supported_languages = array();
                    foreach($data->languages as $language) {
                        $supported_languages[] = $language->language;
                    }

                    return $supported_languages;
                }
            }

            return array();
        }

        public function get_engine_specific_language_codes($languages){
            return $this->trp_languages->get_iso_codes($languages);
        }

        // show the unsupported languages for formality
        public function check_formality() {
            return array();
        }

        public function check_api_key_validity() {
            $machine_translator = $this;
            $translation_engine = $this->settings['trp_machine_translation_settings']['translation-engine'];
            $api_key = $machine_translator->get_api_key();

            $is_error = false;
            $return_message = '';

            if($translation_engine === 'translatex' and $this->settings['trp_machine_translation_settings']['machine-translation'] === 'yes') {
                if(isset($this->correct_api_key) and $this->correct_api_key != null) {
                    return $this->correct_api_key;
                }

                if(empty($api_key)) {
                    $is_error = true;
                    $return_message = __('Please enter your TranslateX API key.', 'translatex-for-translatepress');
                } else {
                    // perform test
                    $response = $machine_translator->test_request();
                    $code = wp_remote_retrieve_response_code($response);
                    if($code !== 200) {
                        $is_error = true;

                        if(isset($response['body'])) {
                            $resp = json_decode($response['body']);
                            if(is_object($resp) and isset($resp->err))
                                $return_message = $resp->err;
                            else
                                $return_message = esc_html__('Unexpected response', 'translatex-for-translatepress');
                        } else {
                            $return_message = esc_html__('Failed to make a request', 'translatex-for-translatepress');
                        }
                    }
                }

                $this->correct_api_key = array(
                    'message' => $return_message,
                    'error'   => $is_error,
                );
            }

            return array(
                'message' => $return_message,
                'error' => $is_error,
            );
        }
    }

    return $classes;
});

