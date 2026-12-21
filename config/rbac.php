<?php


/* Read me: First-->add Primision in file rbac.php
            Secend->run php artisan db:seed --class=PermissionSeeder
            & php artisan db:seed --class=Roleseeder
*/
return [
    'guard' => 'web',

    'modules' => [
        'dashboard' => ['view'],
        'auth' => ['manage', 'view_users'],
        'users' => ['read', 'create', 'update', 'delete'],
        'roles' => ['read', 'create', 'update', 'delete'],
        'permissions'=>['read', 'create', 'update', 'delete'],

        'categories'=>['read', 'create', 'update', 'delete'],
        'transactions'=>['read', 'create', 'delete'],

        'consumption'=>['view'],
        'AdminPayroll'=>['view'],
        'Payroll'=>['view'],
        'Log'=>['view'],
        'AdminHr'=>['view'],
        'attendance_management' => ['view', 'create', 'update', 'delete'],
        'contractor_attendance' => ['view', 'manage', 'delete', 'export'],
        'library'=>['view'],
        'librarybooks'=>['view','manage'],
        'libraryreservations'=>['view','manage','create'],
        'librarystatistics'=>['view'],
        'complaints' => ['read', 'create', 'update', 'delete', 'manage', 'reply', 'export', 'review'],
        'complaintcategories' => ['read', 'create', 'update', 'delete'],
        'complaintstatistics' => ['view'],
        'hr' => ['view', 'manage'],
        'hr_archive' => ['view', 'manage'],
        //شکایات
        'complaintmanagers' => ['read', 'create', 'update', 'delete'],  // ✅ جدید

        //شایستگی
        // در بخش modules → assessment
        'assessment' => [
            'view',              // مشاهده ارزیابی‌ها
            'evaluate',          // ثبت ارزیابی
            'manage',            // مدیریت کامل (HR Admin)
            'approve',           // تایید ارزیابی
            // ✅ Permission های جدید
            'template_manage',   // مدیریت تمپلیت‌ها (فقط HR Admin)
            'template_view',     // مشاهده تمپلیت‌ها
            'proposal_create',   // ایجاد پیشنهاد سوال (بالادست‌ها)
            'proposal_review',   // بررسی پیشنهادات (فقط HR Admin)
        ],

        'system_settings' => ['manage_database', 'manage_general'],

        'groups' => ['read', 'create', 'update', 'delete', 'assign_users'],




        'finance' => ['view', 'manage'],
        'equipment_costs' => ['view', 'export', 'manage'],







    ],
    'labels' => [
        // ماژول‌ها (برای دسته‌بندی در UI)
        'module_names' => [
            'dashboard' => 'داشبورد',
            'auth'      => 'احراز هویت',
            'permissions'=>'دسترسی ها',
            'users'     => 'مدیریت کاربران',
            'roles'     => 'نقش‌ها و دسترسی‌ها',
            'Material'=>'کالاها',
            'categories'=>'دسته بندی کالا',
            'transactions'=>'تراکنش های انبار',
            'stock'=>'گزارش موجودی',
            'low-stock'=>'گزارش موجودی کم',
            'consumption'=>'گزارش مصرف',
            'AdminPayroll'=>'مدیر فیش حقوقی',
            'Payroll'=>'فیش حقوقی',
            'AdminHr'=>'مدیریت کنترل تردد',
            'attendance_management' => 'مدیریت تردد',
            'contractor_attendance' => 'مدیریت کنترل تردد پیمانکار',
            'librarybooks'=>'مدیریت کتاب ها',
            'libraryreservations'=>'مدیریت رزروها',
            'librarystatistics'=>'مشاهده داشبورد کتابخانه',
            'library'=>'مشاهده کتابخانه',
            'complaints' => 'شکایات، انتقادات و پیشنهادات',
            'complaintcategories' => 'دسته‌بندی شکایات',
            'complaintstatistics' => 'داشبورد آماری شکایات',
            'hr'=>'منابع انسانی',
            'hr_archive'=>'بایگانی مدارک پرسنلی',
            'virtual_secretariat' => 'دبیرخانه مجازی',
            'workflow_dashboard' => 'داشبورد فرآیندها',
            'complaintmanagers' => 'مسئولین پیگیری شکایات',  // ✅ جدید
            // در بخش labels.module_names:
            'assessment' => 'ارزیابی عملکرد و شایستگی',
            'system_settings_SqlServer' => 'تنظیمات Sql Server',
            'groups' => 'گروه‌های کاربری',
            'warehouse_gtrabar' => 'انبار (Gtrabar)',

            'finance' => 'ماژول مالی',
            'equipment_costs' => 'گزارش هزینه تجهیزات',

            'pre_warehouse' => 'پیش‌انبار',
// اضافه کردن به بخش 'labels.module_names':

            // در بخش labels.actions
            'template_manage' => 'مدیریت تمپلیت سوالات',
            'template_view'   => 'مشاهده تمپلیت سوالات',
            'proposal_create' => 'ایجاد پیشنهاد سوال',
            'proposal_review' => 'بررسی پیشنهادات سوالات',


        ],

        // اکشن‌های عمومی و اختصاصی
        'actions' => [
            'read'       => 'مشاهده',
            'create'     => 'ایجاد',
            'update'     => 'ویرایش',
            'delete'     => 'حذف',
            'view'       => 'نمایش',
            'manage'     => 'مدیریت کل',
            'view_users' => 'مشاهده کاربران',
            'export'     => 'خروجی اکسل',
            'approve'    => 'تایید نهایی',
            'send'       => 'ارسال',
            'reply'      => 'پاسخ به شکایت',
            // در آرایه 'actions' می‌توانید اضافه کنید (اختیاری):
            'create_request' => 'ثبت درخواست',
            'view_requests' => 'مشاهده درخواست‌ها',
            'manage_templates' => 'مدیریت قالب‌ها',
            'view_all' => 'مشاهده همه فرآیندها',
            'view_department' => 'مشاهده فرآیندهای واحد',
            'review' => 'بررسی و پاسخ به شکایات ارجاع‌شده',  // ✅ جدید
            // در بخش labels.actions:
            'evaluate' => 'ثبت ارزیابی',
            'manage_database' => 'مدیریت اتصالات دیتابیس',
            'manage_general'  => 'تنظیمات عمومی سیستم',
            'assign_users' => 'اختصاص کاربران',


            // ✅ اکشن‌های ماژول Warehouse_Gtrabar
            'stock_view' => 'مشاهده موجودی انبار',
            'equipment_view' => 'مشاهده تجهیزات',
            'equipment_manage' => 'مدیریت تجهیزات',
            'part_trace_view' => 'مشاهده ردیابی قطعات',
            'part_trace_manage' => 'مدیریت نصب/خروج قطعات',


            // ═══════ اکشن‌های ماژول پیش‌انبار ═══════
            'commercial_create'   => 'ثبت خرید جدید',
            'commercial_finalize' => 'نهایی‌سازی خرید',
            'warehouse_allocate'  => 'تخصیص انبار',
            'warehouse_receive'   => 'دریافت / رد کالا',
            'custodian_approve'   => 'تأیید / رد متولی',
            'location_assign'     => 'تعیین محل نگهداری',
            'history_view'        => 'مشاهده تاریخچه',
            'item_manage'      => 'مدیریت کالاها',
            'warehouse_manage' => 'مدیریت انبارها',
            'warehouse_approve' => 'تایید/رد انبار کلی',
            'view_all_warehouse' => 'مشاهده همه خریدها',
            'commercial_voucher' => 'ورود حواله بازرگانی',
            'warehouse_receipt' => 'ورود رسید انبار',
            'warehouse_return_schedule' => 'تعیین تاریخ تحویل کالای مرجوعی به بازرگانی',

            // اضافه کردن به بخش 'labels.actions':
            'create_trip'       => 'ثبت سفر',
            'view_trips'        => 'مشاهده سفرها',
            'create_expense'    => 'ثبت هزینه',
            'view_expenses'     => 'مشاهده هزینه‌ها',
            'approve_expense'   => 'تایید هزینه',
            'reject_expense'    => 'رد هزینه',
            'manage_trucks'     => 'مدیریت کامیون‌ها',
            'manage_limits'     => 'مدیریت سقف هزینه‌ها',
            'manage_categories' => 'مدیریت دسته‌بندی‌ها',
            'manage_assignments_trucks' => 'مدیریت اختصاص راننده به کامیون',
        ],
    ]

];
