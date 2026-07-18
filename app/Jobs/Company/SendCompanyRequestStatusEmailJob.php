<?php

namespace App\Jobs\Company;

use App\Models\CompanyRequest;
use App\Models\ExhibitionProfile;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Mail\Message;

class SendCompanyRequestStatusEmailJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    //public $afterCommit = true;
    public int $tries   = 3;
    public int $timeout = 45; // زيادة بسيطة للوقت لضمان معالجة قوالب الـ HTML المرتبطة ببيانات مالية

    public CompanyRequest $companyRequest;
    public string $statusType;
    public ?string $adminNotes;
    public ?string $amendmentUrl;

    /**
     * Create a new job instance.
     */
    public function __construct(CompanyRequest $companyRequest, string $statusType, ?string $adminNotes = null, ?string $amendmentUrl = null)
    {
        $this->companyRequest = $companyRequest;
        $this->statusType = $statusType;
        $this->adminNotes = $adminNotes;
        $this->amendmentUrl = $amendmentUrl;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        // 1. جلب بريد المعرض من الكاش للأداء العالي
        $exhibitionEmail = Cache::rememberForever('exhibition_contact_email', function () {
            return ExhibitionProfile::value('contact_email') ?? config('mail.from.address');
        });
        $exhibitionName = 'DIEMS Helper';

        // 2. ضبط إعدادات المرسل بشكل دايناميكي
        config([
            'mail.from.address' => $exhibitionEmail,
            'mail.from.name'    => $exhibitionName
        ]);

        // 3. تجهيز بيانات الإيميل بناءً على الحالة (Subject & Body)
        $emailDetails = $this->getEmailContentByStatus();

        // جلب إيميل المستلم (تأكدي من مطابقة اسم الحقل في موديل EventRequest لديكِ مثل email أو organizer_email)
        $recipientEmail = $this->companyRequest->email;

        if (!$recipientEmail) {
            Log::error("[Company Mail] Recipient email not found for Request ID: {$this->companyRequest->id}");
            return;
        }

        // 4. إرسال الإيميل بقالب HTML مخصص
        Mail::send([], [], function (Message $message) use ($recipientEmail, $emailDetails, $exhibitionEmail, $exhibitionName) {
            $message
                ->to($recipientEmail)
                ->from($exhibitionEmail, $exhibitionName)
                ->subject($emailDetails['subject'])
                ->html($emailDetails['html']);
        });

        Log::info("[Company Mail] Email sent successfully", [
            'request_id'  => $this->companyRequest->id,
            'status_type' => $this->statusType,
            'to_email'    => $recipientEmail
        ]);
    }

    /**
     * بناء محتوى وعنوان الإيميل بناءً على الحالة
     */
    private function getEmailContentByStatus(): array
    {
        $subject = '';
        $html = '';

        $companyName = $this->companyRequest->getTranslation('company_name', 'en', false) ?? null;

        // تجهيز التواريخ والمبالغ بشكل منسق في حال كانت الحالة 'approved'
        $totalPrice = number_format($this->companyRequest->total_price, 2);
        $deposit = number_format($this->companyRequest->required_deposit, 2);
        $dueDate = $this->companyRequest->payment_due_date ? Carbon::parse($this->companyRequest->payment_due_date)->format('Y-m-d H:i') : 'N/A';

        switch ($this->statusType) {
            case 'approved':
                $subject = '🎉 Your Company Application has been Approved';
                $html = "
                    <div style='font-family: Arial, sans-serif; color: #333; line-height: 1.6;'>
                        <h2 style='color: #2da44e;'>Congratulations, {$companyName}!</h2>
                        <p>We are pleased to inform you that your application to participate in the exhibition has been successfully approved.</p>
                        <hr style='border: 0; border-top: 1px solid #eee;' />
                        <h3>Financial & Registration Summary:</h3>
                        <ul>
                            <li><strong>Total Participation Fee:</strong> {$totalPrice} SAR</li>
                            <li><strong>Required Deposit (25%):</strong> {$deposit} SAR</li>
                            <li><strong>Payment Due Date:</strong> <span style='color: #cf222e; font-weight: bold;'>{$dueDate}</span></li>
                        </ul>
                        <p style='background: #fff8c5; padding: 10px; border-left: 4px solid #d4a72c;'>
                            <strong>Important Notice:</strong> Please ensure the required payment is settled before the due date to secure your booth allocation. Failure to do so may result in application expiration.
                        </p>
                        <p>Best regards,<br>DIEMS Exhibition Management Team</p>
                    </div>
                ";
                break;

            case 'rejected':
                $subject = '⚠️ Update Regarding Your Company Application';
                $html = "
                    <div style='font-family: Arial, sans-serif; color: #333; line-height: 1.6;'>
                        <h2 style='color: #cf222e;'>Application Status Update</h2>
                        <p>Dear {$companyName},</p>
                        <p>Thank you for your interest in participating in our exhibition.</p>
                        <p>After careful consideration by our administrative team, we regret to inform you that your application has been <strong>rejected</strong> at this time, as it does not meet the current criteria or capacity limits.</p>
                        <p>We appreciate your understanding and wish you the best in your future endeavors.</p>
                        <hr style='border: 0; border-top: 1px solid #eee;' />
                        <p>Best regards,<br>DIEMS Exhibition Management Team</p>
                    </div>
                ";
                break;

            case 'pending':
                $subject = '⏳ Your Application is Pending Review';
                $html = "
                    <div style='font-family: Arial, sans-serif; color: #333; line-height: 1.6;'>
                        <h2 style='color: #0969da;'>Application Received</h2>
                        <p>Dear {$companyName},</p>
                        <p>This email is to confirm that your application (or recent updates) has been successfully received and its status is now <strong>Pending</strong>.</p>
                        <p>Our team is currently reviewing your details and documents. You will receive another email as soon as a decision is made or if further actions are required.</p>
                        <hr style='border: 0; border-top: 1px solid #eee;' />
                        <p>Best regards,<br>DIEMS Exhibition Management Team</p>
                    </div>
                ";
                break;

            case 'action_required':
                $subject = '⚠️ Action Required: Update Your Exhibition Application';
                $notes = htmlspecialchars($this->adminNotes ?? 'Please review your application.');
                $html = "
                    <div style='font-family: Arial, sans-serif; color: #333; line-height: 1.6;'>
                        <h2 style='color: #d4a72c;'>Update Required for Your Application</h2>
                        <p>Dear {$companyName},</p>
                        <p>We are currently reviewing your participation application. However, we need you to update or provide additional information before we can proceed.</p>
                        <div style='background: #fff8c5; padding: 15px; border-left: 4px solid #d4a72c; margin: 15px 0;'>
                            <strong>Message from the Review Team:</strong><br>
                            <em>{$notes}</em>
                        </div>
                        <p>Please use the secure link below to access your application and make the necessary changes. <strong>This link is valid for 48 hours and requires no password.</strong></p>
                        <a href='{$this->amendmentUrl}' style='display: inline-block; padding: 10px 20px; background: #d4a72c; color: #000; text-decoration: none; border-radius: 5px; font-weight: bold;'>Update Application</a>
                        <hr style='border: 0; border-top: 1px solid #eee;' />
                        <p>Best regards,<br>DIEMS Exhibition Management Team</p>
                    </div>
                ";
                break;
        }

        return [
            'subject' => $subject,
            'html'    => $html
        ];
    }

    /**
     * Handle a job failure.
     */
    public function failed(\Throwable $e): void
    {
        Log::error('[Company Mail] Job processing failed completely', [
            'request_id'  => $this->companyRequest->id,
            'status_type' => $this->statusType,
            'error'       => $e->getMessage(),
        ]);
    }
}
