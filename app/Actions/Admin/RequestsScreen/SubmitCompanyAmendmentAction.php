<?php

namespace App\Actions\Admin\RequestsScreen;

use App\Actions\General\TranslateTextAction;
use App\Models\CompanyRequest;
use App\Jobs\Company\Company\UploadCompanyDocuments;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class SubmitCompanyAmendmentAction
{
    protected $translator;

    public function __construct(TranslateTextAction $translator)
    {
        $this->translator = $translator;
    }

    public function execute(int $requestId, array $data, array $files = []): CompanyRequest
    {
        return DB::transaction(function () use ($requestId, $data, $files) {

            // 1. قفل السجل لحمايته من التعديلات المتزامنة (Race Condition Protection)
            $companyRequest = CompanyRequest::lockForUpdate()->findOrFail($requestId);

            if ($companyRequest->request_status !== 'action_required') {
                throw ValidationException::withMessages([
                    'status' => 'هذا الطلب غير متاح للتعديل حالياً.',
                ]);
            }

            // 2. ترجمة الحقول النصية (فقط إذا تم إرسالها وتعديلها)
            if (isset($data['company_name'])) {
                $data['company_name'] = $this->translator->execute($data['company_name']);
            }
            if (isset($data['company_description'])) {
                $data['company_description'] = $this->translator->execute($data['company_description']);
            }
            if (isset($data['nationality'])) {
                $data['nationality'] = $this->translator->execute($data['nationality']);
            }
            if (isset($data['address'])) {
                $data['address'] = $this->translator->execute($data['address']);
            }

            // 3. تحديث حالة الطلب وتنظيف الملاحظات الإدارية
            $data['request_status'] = 'pending';
            $data['admin_notes']    = null;

            $companyRequest->update($data);

            // 4. معالجة الملفات المرفوعة (وحذف القديمة المطابقة)
            $tempFiles = [];

            if (!empty($files) && is_array($files)) {
                foreach ($files as $docData) {
                    if (isset($docData['file']) && $docData['file']->isValid() && isset($docData['type'])) {
                        $file = $docData['file'];
                        $fileType = $docData['type']; // مثلاً: commercial_register

                        // --- [حذف الملف القديم] ---
                        // افتراض أنك تستخدمين علاقة documents() لتخزين الملفات
                        $oldDocument = $companyRequest->documents()->where('file_type', $fileType)->first();

                        if ($oldDocument) {
                            // حذف الملف الفعلي من الـ Storage (سواء S3 أو Local)
                            Storage::disk(config('filesystems.default'))->delete($oldDocument->file_path);
                            // حذف السجل من قاعدة البيانات
                            $oldDocument->delete();
                        }
                        // ----------------------------

                        // تخزين مؤقت للملف الجديد
                        $tempPath = $file->store('temp', 'local');

                        $tempFiles[] = [
                            'temp_path'     => $tempPath,
                            'file_type'     => $fileType,
                            'original_name' => $file->getClientOriginalName()
                        ];
                    }
                }
            }

            // 5. إطلاق الـ Job لمعالجة الملفات الجديدة في الخلفية
            if (!empty($tempFiles)) {
                UploadCompanyDocuments::dispatch($companyRequest, $tempFiles);
            }

            // 6. تنظيف كاش Redis الخاص بهذا الطلب (حتى يرى الأدمن التعديلات فوراً)
            // بناءً على المفاتيح التي اتفقنا عليها سابقاً
            Cache::forget("admin:company_request_detail:{$companyRequest->id}");
            // ملاحظة: إذا كنتِ تستخدمين Wildcard لمسح قائمة الطلبات (Lists)، استدعيه هنا.

            return $companyRequest;
        });
    }
}
