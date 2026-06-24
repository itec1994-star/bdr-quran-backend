<?php

return [
    'resource' => [
        'label' => 'طالب',
        'plural_label' => 'الطلاب',
        'navigation_label' => 'الطلاب',
        'navigation_group' => 'إدارة الطلاب',
    ],

    'fields' => [
        'name' => 'الاسم',
        'landline' => 'الهاتف الأرضي',
        'home_address_area' => 'منطقة العنوان',
        'home_address_latitude' => 'خط العرض',
        'home_address_longitude' => 'خط الطول',
        'year_of_birth' => 'سنة الميلاد',
        'attendance_count' => 'عدد مرات الحضور',
        'group' => 'المجموعة',
        'image' => 'الصورة',
        'sort_num' => 'رقم الترتيب',
        'secret_code' => 'الرمز السري',
        'coins' => 'العملات',
        'idle' => 'غير نشط',
        'seventh_rule_flag' => 'علامة القاعدة السابعة',
        'on_ijaza' => 'في إجازة',
        'phone' => 'رقم الهاتف',
        'created_at' => 'تاريخ الإنشاء',
        'updated_at' => 'تاريخ التحديث',
    ],

    'pages' => [
        'create' => [
            'title' => 'إنشاء طالب جديد',
        ],
        'edit' => [
            'title' => 'تعديل الطالب',
        ],
        'list' => [
            'title' => 'قائمة الطلاب',
        ],
    ],

    'actions' => [
        'create' => 'إنشاء طالب',
        'edit' => 'تعديل',
        'delete' => 'حذف',
        'bulk_delete' => 'حذف المحدد',
    ],
];
