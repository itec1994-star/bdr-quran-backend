<?php

return [
    'resource' => [
        'label' => 'Student',
        'plural_label' => 'Students',
        'navigation_label' => 'Students',
        'navigation_group' => 'Student Management',
    ],

    'fields' => [
        'name' => 'Name',
        'landline' => 'Landline',
        'home_address_area' => 'Home Address Area',
        'home_address_latitude' => 'Latitude',
        'home_address_longitude' => 'Longitude',
        'year_of_birth' => 'Year of Birth',
        'attendance_count' => 'Attendance Count',
        'group' => 'Group',
        'image' => 'Image',
        'sort_num' => 'Sort Number',
        'secret_code' => 'Secret Code',
        'coins' => 'Coins',
        'idle' => 'Idle',
        'seventh_rule_flag' => 'Seventh Rule Flag',
        'on_ijaza' => 'On Ijaza',
        'phone' => 'Phone',
        'created_at' => 'Created At',
        'updated_at' => 'Updated At',
    ],

    'pages' => [
        'create' => [
            'title' => 'Create Student',
        ],
        'edit' => [
            'title' => 'Edit Student',
        ],
        'list' => [
            'title' => 'Students',
        ],
    ],

    'actions' => [
        'create' => 'Create Student',
        'edit' => 'Edit',
        'delete' => 'Delete',
        'bulk_delete' => 'Delete Selected',
    ],
];
