<?php

declare(strict_types=1);

/**
 * Application configuration – loaded from environment variables via phpdotenv.
 * Call loadEnv() once (in bootstrap) before requiring this file.
 */
return [
    'vf_base_url'      => (string) ($_ENV['VF_BASE_URL']    ?? 'https://www.vereinsflieger.de/interface/rest/'),
    'vf_app_key'       => (string) ($_ENV['VF_APP_KEY']     ?? ''),
    'vf_cid'           => (int)    ($_ENV['VF_CID']         ?? 1099),
    'admin_uids'       => array_map(
        'intval',
        explode(',', (string) ($_ENV['VF_ADMIN_UIDS'] ?? ''))
    ),
    'mandatory_value'  => (float)  ($_ENV['APP_MANDATORY_VALUE'] ?? 600.0),
    'app_env'          => (string) ($_ENV['APP_ENV']        ?? 'production'),
];
