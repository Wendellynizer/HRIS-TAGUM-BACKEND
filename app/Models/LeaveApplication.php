<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LeaveApplication extends Model
{
    protected $connection = 'lms_db';

    protected $table = 'tblLeaveApplications';

    protected $fillable = [
        'employee_control_no',
        'employee_name',
        'leave_type_id',
        'start_date',
        'end_date',
        'selected_dates',
        'selected_date_pay_status',
        'selected_date_coverage',
        'total_days',
        'deductible_days',
        'cto_deducted_hours',
        'pay_mode',
        'linked_forced_leave_deducted_days',
        'linked_vacation_leave_deducted_days',
        'reason',
        'commutation',
        'is_monetization',
        'equivalent_amount',
        'status',
        'admin_id',
        'admin_approved_at',
        'hr_id',
        'hr_approved_at',
        'recall_effective_date',
        'recall_selected_dates',
        'remarks',
        'requires_documents',
        'attachment_required',
        'attachment_submitted',
        'attachment_reference',
        'details_of_leave',
        'selected_date_half_day_portion',
        'certification_leave_credits_snapshot',
        'monetization_leave_credits',
        'without_pay_days',
        'linked_sick_leave_deducted_days',
        'allow_sl_vl_cross_deduction',
        'selected_date_deduction',
        'selected_date_without_pay',
    ];
}
