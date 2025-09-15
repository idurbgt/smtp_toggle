<?php

/**
 * SMTP Toggle Plugin for Roundcube
 *
 * Plugin to enable/disable SMTP service for users
 * Connected to OpenLDAP backend (iRedMail)
 *
 * @version 1.0
 * @author PT. Sentra Data
 * @license GPL-3.0+
 */

class smtp_toggle extends rcube_plugin
{
    public $task = 'settings';
    public $noajax = false;
    public $noframe = false;

    private $rcmail;

    function init()
    {
        $this->rcmail = rcube::get_instance();
        $this->load_config();
        $this->add_texts('localization/', false);

        $this->add_hook('preferences_sections', array($this, 'preferences_sections'));
        $this->add_hook('preferences_list', array($this, 'preferences_list'));
        $this->add_hook('preferences_save', array($this, 'preferences_save'));

        $this->include_stylesheet($this->local_skin_path() . '/smtp_toggle.css');
    }

    function preferences_sections($args)
    {
        $args['list']['smtp_service'] = array(
            'id' => 'smtp_service',
            'section' => $this->gettext('smtp_service'),
        );

        return $args;
    }

    function preferences_list($args)
    {
        if ($args['section'] != 'smtp_service') {
            return $args;
        }

        $args['blocks']['main']['name'] = $this->gettext('smtp_service');

        $current_status = $this->get_smtp_status();

        $field_id = 'rcmfd_smtp_enabled';
        $checkbox = new html_checkbox(array(
            'name' => '_smtp_enabled',
            'id' => $field_id,
            'value' => 1
        ));

        $args['blocks']['main']['options']['smtp_enabled'] = array(
            'title' => html::label($field_id, rcube::Q($this->gettext('enable_smtp'))),
            'content' => $checkbox->show($current_status ? 1 : 0),
        );

        return $args;
    }

    function preferences_save($args)
    {
        if ($args['section'] != 'smtp_service') {
            return $args;
        }

        $smtp_enabled = rcube_utils::get_input_value('_smtp_enabled', rcube_utils::INPUT_POST);
        $enable = ($smtp_enabled == 1);

        $result = $this->modify_ldap_smtp($enable);

        if ($result === true) {
            $args['prefs']['smtp_enabled'] = $enable;
            $this->rcmail->output->show_message(
                $this->gettext($enable ? 'smtp_enabled_success' : 'smtp_disabled_success'),
                'confirmation'
            );
        } else {
            $args['abort'] = true;
            $this->rcmail->output->show_message(
                $this->gettext('smtp_toggle_error') . ': ' . $result,
                'error'
            );
        }

        return $args;
    }

    private function get_smtp_status()
    {
        $user_email = $this->rcmail->user->get_username();
        return $this->check_ldap_smtp_status($user_email);
    }

    private function check_ldap_smtp_status($email)
    {
        $config = $this->rcmail->config->get('smtp_toggle', array());

        if (empty($config['ldap_server']) || empty($config['bind_dn']) || empty($config['base_dn'])) {
            return false;
        }

        $ldap_conn = ldap_connect($config['ldap_server'], $config['ldap_port'] ?? 389);
        if (!$ldap_conn) {
            return false;
        }

        ldap_set_option($ldap_conn, LDAP_OPT_PROTOCOL_VERSION, 3);
        ldap_set_option($ldap_conn, LDAP_OPT_REFERRALS, 0);

        if (!@ldap_bind($ldap_conn, $config['bind_dn'], $config['bind_pass'])) {
            ldap_close($ldap_conn);
            return false;
        }

        $filter = str_replace('%u', ldap_escape($email, '', LDAP_ESCAPE_FILTER),
                             $config['user_filter'] ?? '(mail=%u)');

        $search = @ldap_search($ldap_conn, $config['base_dn'], $filter, array('enabledService'));

        if (!$search) {
            ldap_close($ldap_conn);
            return false;
        }

        $entries = ldap_get_entries($ldap_conn, $search);
        ldap_close($ldap_conn);

        if ($entries['count'] < 1) {
            return false;
        }

        $enabled_services = isset($entries[0]['enabledservice']) ? $entries[0]['enabledservice'] : array();

        foreach ($enabled_services as $service) {
            if (strtolower($service) == 'smtp') {
                return true;
            }
        }

        return false;
    }

    private function modify_ldap_smtp($enable)
    {
        $config = $this->rcmail->config->get('smtp_toggle', array());
        $user_email = $this->rcmail->user->get_username();

        if (empty($config['ldap_server']) || empty($config['bind_dn']) || empty($config['base_dn'])) {
            return $this->gettext('config_error');
        }

        $ldap_conn = ldap_connect($config['ldap_server'], $config['ldap_port'] ?? 389);
        if (!$ldap_conn) {
            return $this->gettext('ldap_connect_error');
        }

        ldap_set_option($ldap_conn, LDAP_OPT_PROTOCOL_VERSION, 3);
        ldap_set_option($ldap_conn, LDAP_OPT_REFERRALS, 0);

        if (!@ldap_bind($ldap_conn, $config['bind_dn'], $config['bind_pass'])) {
            ldap_close($ldap_conn);
            return $this->gettext('ldap_bind_error');
        }

        $filter = str_replace('%u', ldap_escape($user_email, '', LDAP_ESCAPE_FILTER),
                             $config['user_filter'] ?? '(mail=%u)');

        $search = @ldap_search($ldap_conn, $config['base_dn'], $filter, array('dn'));

        if (!$search) {
            ldap_close($ldap_conn);
            return $this->gettext('user_search_error');
        }

        $entries = ldap_get_entries($ldap_conn, $search);

        if ($entries['count'] < 1) {
            ldap_close($ldap_conn);
            return $this->gettext('user_not_found');
        }

        $user_dn = $entries[0]['dn'];
        $smtp_services = array('smtp', 'smtpsecured', 'smtptls');

        $success = true;
        foreach ($smtp_services as $service) {
            $modify_data = array('enabledService' => $service);

            if ($enable) {
                $result = @ldap_mod_add($ldap_conn, $user_dn, $modify_data);
            } else {
                $result = @ldap_mod_del($ldap_conn, $user_dn, $modify_data);
            }

            if (!$result && ldap_errno($ldap_conn) !== 20) {
                $success = false;
                break;
            }
        }

        ldap_close($ldap_conn);

        if ($success) {
            rcube::write_log('smtp_toggle', sprintf(
                'SMTP %s for user %s',
                $enable ? 'enabled' : 'disabled',
                $user_email
            ));
            return true;
        } else {
            return $this->gettext('ldap_modify_error');
        }
    }
}