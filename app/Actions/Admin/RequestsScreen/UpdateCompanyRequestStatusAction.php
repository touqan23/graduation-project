<?php

namespace App\Actions\Admin\RequestsScreen;

use App\Jobs\Company\Company\SendCompanyRequestStatusEmailJob;
use App\Models\CompanyRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;

class UpdateCompanyRequestStatusAction
{
    public function execute(int $requestId, string $status, ?string $adminNotes = null)
    {
        return DB::transaction(function () use ($requestId, $status, $adminNotes) {
            // إعادة جلب البيانات مع Lock for update لحماية قاعدة البيانات أيضاً
            $companyRequest = CompanyRequest::lockForUpdate()->find($requestId);

            $allowedStatuses = ['approved', 'rejected', 'pending', 'action_required'];
            if (!in_array($status, $allowedStatuses)) {
                throw ValidationException::withMessages([
                    'status' => 'Enter a valid status [approved, rejected, pending, action_required]',
                ]);}
            $amendmentUrl = null;

            if($status === 'approved' && $companyRequest->request_status == 'pending') {

                $companyRequest->update(['request_status'   => 'approved']);
                dispatch(new SendCompanyRequestStatusEmailJob($companyRequest, 'approved'));

            }else if ($status === 'rejected' && $companyRequest->request_status == 'pending') {

                $companyRequest->update(['request_status' => 'rejected']);
                dispatch(new SendCompanyRequestStatusEmailJob($companyRequest, 'rejected'));

            }else if ($status === 'pending') {
                if($companyRequest->payment_status !== 'unpaid') {
                    throw ValidationException::withMessages([
                        'notice' => 'This Requist is paid from the company, cant pending it.....',
                    ]);
                }
                $companyRequest->update(['request_status' => 'pending']);
                dispatch(new SendCompanyRequestStatusEmailJob($companyRequest, 'pending'));

            }else if ($status === 'action_required') {
                if (empty($adminNotes)) {
                    throw ValidationException::withMessages([
                        'admin_notes' => 'Admin notes are required when requesting an amendment.',
                    ]);
                }

                if ($companyRequest->request_status !== 'pending') {
                    throw ValidationException::withMessages([
                        'status' => 'Cant order data update after being the status not pending.',
                    ]);
                }

                // توليد رابط خلفية مشفر صالح لمدة 48 ساعة
                // ملاحظة: نقوم بدمج هذا التوقيع مع رابط الـ React الخاص ببوابة الشركات
                $backendSignedUrl = URL::temporarySignedRoute(
                    'api.company.request.amendment', // اسم الـ Route الذي سيفحص التوقيع لاحقاً
                    now()->addHours(48),
                    ['request' => $companyRequest->id]
                );

                // تحويل الرابط ليوجه للـ Frontend (React) مع إرفاق التوقيع كـ Query String
                $frontendBase = config('app.frontend_url') . '/amend-application';
                $amendmentUrl = $frontendBase . '?' . parse_url($backendSignedUrl, PHP_URL_QUERY);
                print $amendmentUrl;

                $companyRequest->update([
                    'request_status' => $status,
                    'admin_notes'    => $adminNotes
                ]);

                dispatch(new SendCompanyRequestStatusEmailJob($companyRequest, $status, $adminNotes, $amendmentUrl));
            }

            // 7. مسح الكاش
            //Cache::tags(['events_timeline'])->flush();
        });

    }

}
