<?php

declare(strict_types=1);

return [
    'categories' => [
        'General Feedback', 'User Experience', 'Feature Request', 'Bug Report', 'Quality of Service', 'Compliment',
    ],

    'public_limit' => 5,

    'notify_email' => env('FEEDBACK_NOTIFY_EMAIL'),

    'path' => 'give-feedback',

    'reference_prefix' => 'FB-',

    'tenant' => null,

    'user_model' => null,

    'public' => [
        'enabled' => true,
        'vite' => null,
        'head' => null,
        'logo' => null,
        'decoration' => null,
    ],

    'navigation' => [
        'visible' => true,
        'cluster' => null,
        'group' => null,
        'parent_item' => null,
        'sort' => 10,
        'label' => null,
        'icon' => null,
        'active_icon' => null,
        'slug' => null,
        'mine_visible' => true,
        'mine_cluster' => null,
        'mine_group' => null,
        'mine_parent_item' => null,
        'mine_sort' => 20,
        'mine_label' => null,
        'mine_icon' => null,
        'mine_active_icon' => null,
        'mine_slug' => null,
    ],
];
