<?php

namespace App\Jobs\Event;

use App\Models\EventRequest;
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

class SendEventStatusEmailJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries   = 3;
    public int $timeout = 45; // زيادة بسيطة للوقت لضمان معالجة قوالب الـ HTML المرتبطة ببيانات مالية

    public EventRequest $eventRequest;
    public string $statusType; // 'approved', 'rejected', 'auto_rejected', 'cancelled'

    /**
     * Create a new job instance.
     */
    public function __construct(EventRequest $eventRequest, string $statusType)
    {
        $this->eventRequest = $eventRequest;
        $this->statusType   = $statusType;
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

        // جلب إيميل المستلم
        $recipientEmail = $this->eventRequest->organizer_email;

        if (!$recipientEmail) {
            Log::error("[Event Mail] Recipient email not found for Request ID: {$this->eventRequest->id}");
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

        Log::info("[Event Mail] Email sent successfully", [
            'request_id'  => $this->eventRequest->id,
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

        // تجهيز التواريخ والمبالغ بشكل منسق في حال كانت الحالة 'approved'
        $totalPrice = number_format($this->eventRequest->total_price ?? 0, 2);
        $deposit    = number_format($this->eventRequest->required_deposit ?? 0, 2);
        $dueDate    = $this->eventRequest->payment_due_date ? Carbon::parse($this->eventRequest->payment_due_date)->format('Y-m-d H:i') : 'N/A';

        switch ($this->statusType) {
            case 'approved':
                $subject = '🎉 Event Request Approved & Confirmed';
                $html = "
                    <div style='font-family: Arial, sans-serif; color: #333; line-height: 1.6;'>
                        <h2 style='color: #2da44e;'>Congratulations! Your Event Request has been Approved</h2>
                        <p>We are pleased to inform you that your request for reserving the slot has been successfully approved.</p>
                        <hr style='border: 0; border-top: 1px solid #eee;' />
                        <h3>Financial & Booking Summary:</h3>
                        <ul>
                            <li><strong>Total Price:</strong> {$totalPrice} SAR</li>
                            <li><strong>Required Deposit (25%):</strong> {$deposit} SAR</li>
                            <li><strong>Payment Due Date:</strong> <span style='color: #cf222e; font-weight: bold;'>{$dueDate}</span></li>
                        </ul>
                        <p style='background: #fff8c5; padding: 10px; border-left: 4px solid #d4a72c;'>
                            <strong>Important Notice:</strong> Please ensure the deposit amount is settled before the due date mentioned above to secure your reservation.
                        </p>
                        <p>Best regards,<br>DIEMS Exhibition Management Team</p>
                    </div>
                ";
                break;

            case 'rejected':
            case 'auto_rejected':
                $subject = '⚠️ Update Regarding Your Event Request';
                $html = "
                    <div style='font-family: Arial, sans-serif; color: #333; line-height: 1.6;'>
                        <h2 style='color: #cf222e;'>Update on Your Event Request</h2>
                        <p>Thank you for your interest in organizing your event with us.</p>
                        <p>We regret to inform you that your request for the requested time slot has been <strong>rejected</strong> or the slot has been booked by another prior applicant.</p>
                        <p>You are welcome to browse other available slots and submit a new request through your dashboard at any time.</p>
                        <hr style='border: 0; border-top: 1px solid #eee;' />
                        <p>Best regards,<br>DIEMS Exhibition Management Team</p>
                    </div>
                ";
                break;

            case 'cancelled':
                $subject = '🚫 Event Request Cancellation Notice';
                $html = "
                    <div style='font-family: Arial, sans-serif; color: #333; line-height: 1.6;'>
                        <h2 style='color: #57606a;'>Your Event Request Has Been Cancelled</h2>
                        <p>This email is to confirm that your event reservation has been successfully <strong>cancelled</strong>.</p>
                        <p>The time slot associated with this request is now released and back to available status for new bookings.</p>
                        <p>If you did not initiate this action or believe this happened by mistake, please contact our support desk immediately.</p>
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
        // 1. الكتابة في ملفات Log النظام
        Log::error('[Event Mail] Job processing failed completely', [
            'request_id'  => $this->eventRequest->id,
            'status_type' => $this->statusType,
            'error'       => $e->getMessage(),
        ]);

        // 2. التسجيل في جدول activity_log للـ Admin
        activity('system_error')
            ->performedOn($this->eventRequest)
            ->withProperties([
                'job'         => self::class,
                'request_id'  => $this->eventRequest->id,
                'status_type' => $this->statusType,
                'recipient'   => $this->eventRequest->organizer_email ?? 'N/A',
                'error'       => $e->getMessage(),
                'trace'       => $e->getTraceAsString(),
                'failed_at'   => now()->toDateTimeString(),
            ])
            ->log("فشل إرسال البريد الإلكتروني الخاص بطلب الفعالية رقم (#{$this->eventRequest->id}) - الحالة ({$this->statusType}): {$e->getMessage()}");
    }
}
