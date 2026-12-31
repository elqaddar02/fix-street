<?php

// The messages the citizen forms can produce. Anything not listed here falls
// back to Laravel's English text.
return [
    'confirmed' => 'التأكيد غير مطابق.',
    'current_password' => 'كلمة المرور غير صحيحة.',
    'email' => 'أدخل بريدًا إلكترونيًا صحيحًا.',
    'exists' => 'القيمة المختارة في حقل «:attribute» غير صالحة.',
    'lowercase' => 'يجب كتابة «:attribute» بأحرف صغيرة.',
    'max' => ['string' => 'يجب ألا يتجاوز «:attribute» :max حرفًا.'],
    'min' => ['string' => 'يجب ألا يقل عدد أحرف «:attribute» عن :min.'],
    'required' => 'حقل «:attribute» مطلوب.',
    'unique' => 'هذه القيمة مستخدمة من قبل: «:attribute».',

    'custom' => [
        'email' => ['unique' => 'هذا البريد الإلكتروني مستخدم من قبل.'],
    ],

    'attributes' => [
        'category_id' => 'الفئة',
        'city_id' => 'المدينة',
        'current_password' => 'كلمة المرور الحالية',
        'district_id' => 'المقاطعة',
        'email' => 'البريد الإلكتروني',
        'message' => 'الرسالة',
        'name' => 'الاسم',
        'password' => 'كلمة المرور',
        'quartier_id' => 'الحي',
        'subject' => 'الموضوع',
        'title' => 'وصف المشكلة',
    ],
];
