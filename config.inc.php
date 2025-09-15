<?php

/**
 * Configuration file for SMTP Toggle Plugin
 *
 * IMPORTANT: Secure this file with proper permissions (chmod 640)
 * Only readable by web server user (www-data/apache)
 */

$config = array();

// LDAP Configuration for iRedMail
$config['smtp_toggle'] = array(
    // LDAP server connection
    'ldap_server' => '127.0.0.1',              // LDAP server IP/hostname
    'ldap_port'   => 389,                       // LDAP port (389 for non-SSL, 636 for SSL)

    // Admin/Service account with write permissions
    'bind_dn'     => 'cn=vmailadmin,dc=example,dc=com',  // Admin bind DN
    'bind_pass'   => 'your_admin_password',              // Admin password

    // User search configuration
    'base_dn'     => 'o=domains,dc=example,dc=com',      // Base DN for user search
    'user_filter' => '(mail=%u)',                        // User search filter (%u = email)

    // Optional: Use SSL/TLS connection
    'use_ssl'     => false,                     // Set to true for LDAPS (port 636)
    'use_tls'     => false,                     // Set to true for StartTLS

    // Optional: Debug logging
    'debug'       => false,                     // Enable debug logging
);

/**
 * Configuration Examples:
 *
 * For standard iRedMail OpenLDAP setup:
 * - ldap_server: Usually localhost (127.0.0.1)
 * - bind_dn: cn=vmailadmin,dc=example,dc=com (replace example.com with your domain)
 * - base_dn: o=domains,dc=example,dc=com (for multi-domain) or ou=Users,domainName=example.com,o=domains,dc=example,dc=com (for single domain)
 *
 * To find your correct DN structure, use:
 * ldapsearch -x -D "cn=vmailadmin,dc=example,dc=com" -W -b "o=domains,dc=example,dc=com" "(mail=user@example.com)" dn
 */

return $config;