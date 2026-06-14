<?php

namespace App\Actions\Admin\joinedCompaniesAndEvents;

use App\Models\Company;
use Illuminate\Support\Facades\Cache;

class ActiveCompanyStatusAction
{
    public function execute(Company $company): bool
    {
        $company->is_active = !$company->is_active;
        $company->save();

        if (!$company->is_active) {
            // سحب صلاحيات الدخول: نقوم بحذف جميع الـ Tokens الخاصة بمستخدم هذه الشركة
            // بحيث يتم طرده من التطبيق/الويب فوراً ولا يستطيع تسجيل الدخول مجدداً
            $company->user->tokens()->delete();
        }

        // تنظيف كاش القائمة الموحدة
        //Cache::tags(['companies_list'])->flush();
        Cache::forget("admin:Joined_companies");
        return $company->is_active;
    }
}
