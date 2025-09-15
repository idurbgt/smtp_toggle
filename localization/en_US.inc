<?php

/**
 * English (US) localization for SMTP Toggle Plugin
 */

$labels = array();
$messages = array();

// Section and labels
$labels['smtp_service'] = 'SMTP Service';
$labels['enable_smtp'] = 'Enable outgoing SMTP';

// Success messages
$messages['smtp_enabled_success'] = 'SMTP service has been enabled successfully.';
$messages['smtp_disabled_success'] = 'SMTP service has been disabled successfully.';

// Error messages
$messages['smtp_toggle_error'] = 'Failed to update SMTP service';
$messages['config_error'] = 'Plugin configuration error';
$messages['ldap_connect_error'] = 'Cannot connect to LDAP server';
$messages['ldap_bind_error'] = 'LDAP authentication failed';
$messages['user_search_error'] = 'Failed to search user in LDAP';
$messages['user_not_found'] = 'User not found in LDAP directory';
$messages['ldap_modify_error'] = 'Failed to modify LDAP entry';

return array('labels' => $labels, 'messages' => $messages);