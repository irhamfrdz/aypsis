<?php

return [
    // Enable only when the PIC planning and HRD approval workflow is ready for payroll.
    'require_overtime_plan_approval' => env('ATTENDANCE_REQUIRE_OVERTIME_PLAN_APPROVAL', false),
];
