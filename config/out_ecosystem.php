<?php

/**
 * OUT Sovereign Ecosystem Configuration (OUT RustFS Object Vault & OUT Moodle Bridge).
 *
 * @author Renatus Bernardo
 */

return [
    'rustfs' => [
        'enabled' => (bool) env('RUSTFS_ENABLED', false),
        'endpoint' => env('RUSTFS_ENDPOINT', 'http://out-rustfs:9000'),
        'public_url' => env('RUSTFS_PUBLIC_URL', env('APP_URL', 'http://localhost:8088')),
        'console_url' => env('RUSTFS_CONSOLE_URL', ''),
        'region' => env('RUSTFS_REGION', 'af-east-tz-1'),
        'access_key' => env('RUSTFS_ACCESS_KEY', ''),
        'secret_key' => env('RUSTFS_SECRET_KEY', ''),
        'media_bucket' => env('RUSTFS_MEDIA_BUCKET', 'out-media-raw'),
        'hls_bucket' => env('RUSTFS_HLS_BUCKET', 'out-media-hls'),
        'moodle_bucket' => env('RUSTFS_MOODLE_BUCKET', 'out-moodle-objects'),
        'backup_bucket' => env('RUSTFS_BACKUP_BUCKET', 'out-backups'),
        'use_path_style' => (bool) env('RUSTFS_USE_PATH_STYLE', true),
        'nginx_accel_prefix' => env('RUSTFS_NGINX_ACCEL_PREFIX', '/_rustfs-internal'),
        'ffmpeg_binary' => env('FFMPEG_BINARY', '/usr/bin/ffmpeg'),
        'ffprobe_binary' => env('FFPROBE_BINARY', '/usr/bin/ffprobe'),
        'auto_transcode_hls' => (bool) env('RUSTFS_AUTO_TRANSCODE_HLS', true),
    ],

    'moodle' => [
        'enabled' => (bool) env('MOODLE_BRIDGE_ENABLED', false),
        'wwwroot' => env('MOODLE_WWWROOT', 'http://localhost:8089'),
        'internal_url' => env('MOODLE_INTERNAL_URL', 'http://out-edge:8089'),
        'ws_token' => env('MOODLE_WS_TOKEN', ''),
        'shared_secret' => env('MOODLE_SHARED_SECRET', ''),
        'lti_client_id' => env('MOODLE_LTI_CLIENT_ID', 'lmsout-lti-client'),
        'lti_key_id' => env('MOODLE_LTI_KEY_ID', 'lmsout-lti-key-1'),
        'sso_ttl_seconds' => (int) env('MOODLE_SSO_TTL', 300),
    ],

    'wolinet_ai' => [
        'base_url' => env('WOLINET_AI_URL', env('WOLINET_LANGO_URL', 'https://lango.wolinet.com/v1')),
        'api_key' => env('WOLINET_AI_KEY', env('WOLINET_LANGO_KEY', '')),
        'model' => env('WOLINET_AI_MODEL', 'Wolinet Max'),
        'knowledge_id' => env('WOLINET_KNOWLEDGE_ID', ''),
        'timeout' => (int) env('WOLINET_AI_TIMEOUT', 120),
        'models' => [
            'Wolinet Max' => 'Wolinet Max',
            'Wolinet Pro Free' => 'Wolinet Pro Free',
            'Wolinet Turbo' => 'Wolinet Turbo',
            'Wolinet Pro Max' => 'Wolinet Pro Max',
            'Wolinet Scorpio' => 'Wolinet Scorpio',
            'Wolinet Scorpio Pro' => 'Wolinet Scorpio Pro',
            'Wolinet Cloud' => 'Wolinet Cloud',
            'Wolinet Voice' => 'Wolinet Voice',
            'Wolinet Max Image' => 'Wolinet Max Image',
            'Wolinet Max Audio' => 'Wolinet Max Audio',
            'Wolinet Image Pro' => 'Wolinet Image Pro',
            'Wolinet Image' => 'Wolinet Image',
            'Wolinet Embed Small' => 'Wolinet Embed Small',
            'Wolinet Embed Large' => 'Wolinet Embed Large',
            'Wolinet Embeddings' => 'Wolinet Embeddings',
            'Wolinet Transcribe' => 'Wolinet Transcribe',
        ],
    ],

    'r2_backup' => [
        'enabled' => (bool) env('R2_BACKUP_ENABLED', false),
        'account_id' => env('R2_ACCOUNT_ID', ''),
        'endpoint' => env('R2_ENDPOINT', ''),
        'bucket' => env('R2_BUCKET', 'lmsout-backups'),
        'region' => env('R2_REGION', 'auto'),
        'key' => env('R2_ACCESS_KEY_ID', ''),
        'secret' => env('R2_SECRET_ACCESS_KEY', ''),
        'prefix' => env('R2_BACKUP_PREFIX', 'backups'),
    ],
];
