<?php

declare(strict_types=1);

return [
    'status' => [
        'pending' => 'قيد المراجعة',
        'confirmed' => 'مؤكَّد',
        'shipped' => 'تم الشحن',
        'delivered' => 'تم التسليم',
        'cancelled' => 'ملغى',
    ],

    'payment_method' => [
        'cash_on_delivery' => 'الدفع عند الاستلام',
        'bank_transfer' => 'تحويل بنكي',
    ],

    'payment_status' => [
        'pending' => 'بانتظار الدفع',
        'awaiting_review' => 'قيد المراجعة',
        'paid' => 'مدفوع',
        'rejected' => 'لم يصل',
    ],

    'invalid_phone' => 'أدخل رقم موبايل: مصري مثل 01012345678، أو أي رقم آخر مع مفتاح دولته، مثل ‎+249912345678.',

    'placed' => 'تم استلام طلبك رقم :number.',
    'transfer_noted' => 'شكراً لك — سنؤكّد تحويلك قريباً.',
    'expired_note' => 'أُلغي تلقائياً: لم يُؤكَّد التحويل في الوقت المحدد.',

    'whatsapp_message' => 'مرحباً، أرغب في تأكيد دفع الطلب رقم :number بمبلغ :total. مرفق إشعار التحويل.',

    /*
     * The two lines `/orders/track` fails with; the English file carries
     * the reasoning. One message for every kind of miss, on purpose.
     */
    'track' => [
        'not_found' => 'لم نجد طلباً بهذه البيانات. تأكّد من الرقم الذي طلبت به وحاول مرّة أخرى.',
        'throttled' => 'محاولات كثيرة. حاول بعد :minutes دقيقة.',
    ],

    'mail' => [
        'subject' => 'طلبك لدى QADI رقم :number',
        'greeting' => 'شكراً لك، :name.',
        'intro' => 'استلمنا طلبك وسنتواصل معك على :phone.',
        'cod' => 'ستدفع :total نقداً عند وصول المندوب.',
        'transfer' => 'طلبك محجوز إلى أن نؤكّد تحويلك البالغ :total.',
        'items' => 'تفاصيل الطلب',
        'delivery' => 'التوصيل إلى',
        'subtotal' => 'المجموع',
        'shipping' => 'التوصيل',
        'total' => 'الإجمالي',
        'footer' => 'QADI — فنّ العطر.',
    ],
];
