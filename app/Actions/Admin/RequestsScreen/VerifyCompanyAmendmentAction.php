<?php

namespace App\Actions\Admin\RequestsScreen;

use App\Http\Resources\AdminCompanyRequestDetailResource;
use App\Models\CompanyRequest;
use Illuminate\Validation\ValidationException;

class VerifyCompanyAmendmentAction
{
    public function execute(int $requestId)
    {
        // نجلب الطلب مع علاقة الملفات
        $companyRequest = CompanyRequest::with('documents')->findOrFail($requestId);

        // حماية إضافية: لا نسمح برؤية البيانات إذا لم يكن الطلب بحاجة لتعديل
        if ($companyRequest->request_status !== 'action_required') {
            throw ValidationException::withMessages([
                'status' => 'This request is not open for amendments.',
            ]);
        }

        return AdminCompanyRequestDetailResource::make($companyRequest)->resolve();
    }
}
