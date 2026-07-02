<?php

return [
    // School Information
    'name' => 'Rivervale Primary School',
    'code' => 'RPS-2026',
    'moe_code' => 'RPS001',  // Ministry of Education code
    'location' => 'Malaysia',
    'staff_count' => 200,
    'student_count' => 840,  // ~35 students per class × 24 classes
    'classes_count' => 24,

    // Relief Configuration
    'relief' => [
        'max_periods_per_week' => 5,          // Max relief periods per teacher per week
        'max_periods_per_day' => 2,           // Max consecutive reliefs per day
        'min_rest_between_reliefs' => 1,      // Minimum periods between reliefs
        'prefer_same_subject' => true,         // Prioritize subject expertise
        'auto_assign_on_leave_approval' => true,  // Auto-trigger relief when leave approved
    ],

    // Leave Categories
    'leave_types' => [
        'medical' => [
            'name' => 'Medical Leave',
            'requires_certificate' => true,
            'min_days' => 0,
        ],
        'personal' => [
            'name' => 'Personal Leave',
            'requires_certificate' => false,
            'min_days' => 1,
        ],
        'professional' => [
            'name' => 'Professional Development',
            'requires_certificate' => true,
            'min_days' => 1,
        ],
        'official' => [
            'name' => 'Official Duty',
            'requires_certificate' => true,
            'min_days' => 1,
        ],
        'compassionate' => [
            'name' => 'Compassionate Leave',
            'requires_certificate' => true,
            'min_days' => 1,
        ],
        'emergency' => [
            'name' => 'Emergency Leave',
            'requires_certificate' => false,
            'min_days' => 0,
        ],
    ],

    // Teacher Exemptions from Relief Duties
    'exempt_roles' => ['hod', 'kp', 'principal'],
    'exempt_periods_weekly' => 0,  // HODs don't do relief
    'exempt_during_duties' => [  // Exempt when doing these duties
        'examination_supervision',
        'administrative_meeting',
        'staff_meeting',
        'professional_development',
    ],

    // School Hours & Periods
    'school_hours' => [
        'start' => '07:30',
        'end' => '13:00',
        'lunch_start' => '10:30',
        'lunch_end' => '11:10',
    ],

    'periods' => [
        ['number' => 1, 'start' => '07:30', 'end' => '08:10', 'name' => 'Period 1', 'duration' => 40],
        ['number' => 2, 'start' => '08:10', 'end' => '08:50', 'name' => 'Period 2', 'duration' => 40],
        ['number' => 3, 'start' => '08:50', 'end' => '09:30', 'name' => 'Period 3', 'duration' => 40],
        ['number' => 4, 'start' => '09:30', 'end' => '10:10', 'name' => 'Period 4', 'duration' => 40],
        ['number' => 5, 'start' => '10:30', 'end' => '11:10', 'name' => 'Period 5 (After Lunch)', 'duration' => 40],
        ['number' => 6, 'start' => '11:10', 'end' => '11:50', 'name' => 'Period 6', 'duration' => 40],
        ['number' => 7, 'start' => '11:50', 'end' => '12:30', 'name' => 'Period 7', 'duration' => 40],
        ['number' => 8, 'start' => '12:30', 'end' => '13:00', 'name' => 'Period 8', 'duration' => 30],
    ],

    'working_days' => ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'],

    // Department Configuration
    'departments' => [
        'Mathematics' => [
            'hod_id' => null,  // Set by admin
            'subjects' => ['Mathematics'],
            'teachers_count' => 30,
        ],
        'English' => [
            'hod_id' => null,
            'subjects' => ['English'],
            'teachers_count' => 30,
        ],
        'Malay' => [
            'hod_id' => null,
            'subjects' => ['Malay'],
            'teachers_count' => 20,
        ],
        'Science' => [
            'hod_id' => null,
            'subjects' => ['Science', 'Biology', 'Chemistry', 'Physics'],
            'teachers_count' => 30,
        ],
        'Social Studies' => [
            'hod_id' => null,
            'subjects' => ['History', 'Geography'],
            'teachers_count' => 20,
        ],
        'Physical Education' => [
            'hod_id' => null,
            'subjects' => ['PE', 'Sports'],
            'teachers_count' => 15,
        ],
        'Arts & Aesthetics' => [
            'hod_id' => null,
            'subjects' => ['Art', 'Music'],
            'teachers_count' => 15,
        ],
    ],

    // MOE Compliance Settings
    'moe_compliance' => [
        'report_absences' => true,
        'report_frequency' => 'monthly',  // monthly, quarterly, yearly
        'audit_logging' => true,
        'data_encryption' => true,
        'require_2fa' => false,  // Set to true after initial setup
    ],

    // Notification Settings
    'notifications' => [
        'email_relief_assignment' => true,
        'email_leave_approval' => true,
        'sms_urgent_relief' => false,
        'in_app_notifications' => true,
        'send_time' => '06:00',  // Send before school starts
    ],

    // System Defaults
    'defaults' => [
        'timezone' => 'Asia/Kuala_Lumpur',
        'date_format' => 'd/m/Y',
        'time_format' => 'H:i',
        'language' => 'en',  // en, ms
    ],

    // Integration
    'integrations' => [
        'unitime' => [
            'enabled' => true,
            'server_url' => env('UNITIME_BASE_URL', 'http://localhost:8080/UniTime'),
            'import_method' => 'xml',  // xml, api
        ],
        'sms_gateway' => [
            'enabled' => false,
            'provider' => 'twilio',  // twilio, nexmo, local
        ],
        'email_server' => [
            'enabled' => true,
            'provider' => 'smtp',  // smtp, sendgrid, mailgun
        ],
    ],
];
