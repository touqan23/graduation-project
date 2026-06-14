<?php

namespace App\Actions\Admin\joinedCompaniesAndEvents;

use App\Models\Company;
use App\Models\Booth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;

class AssignBoothToCompanyAction
{
    public function execute(int $boothId, int $companyId, int $requestId)
    {
        $booth = Booth::findOrFail($boothId);
        $company = Company::findOrFail($companyId);

        // حماية النظام: التأكد أن البوث متاح
        if (!$booth->available && $booth->company_id !== null &&  $booth->company_request_id !== null) {
            throw ValidationException::withMessages([
                'booth_id' => ['This Booth is already booked for another company.']
            ]);
        }

        // نستخدم DB::transaction لضمان تحديث الجدولين معاً أو التراجع إذا حدث خطأ
        DB::transaction(function () use ($company, $booth, $requestId) {
            // 1. ربط البوث بالشركة وإخراجه من التوفر
            $booth->update([
                'company_id' => $company->id,
                'company_request_id' => $requestId,
                'available'  => false
            ]);

            // 2. تحديث المساحة الفعلية للشركة (تراكمية، في حال حجزت أكثر من بوث)
            ///////////////////////////////في  مشكلة هناااا
            $company->update([
                'final_area' => $company->final_area + $booth->size_sqm
            ]);
        });

        Cache::forget("company:detail:{$companyId}");
        Cache::forget("admin:company_details:{$companyId}");

        return true;
    }
}
