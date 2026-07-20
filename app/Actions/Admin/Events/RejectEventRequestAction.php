<?php

namespace App\Actions\Admin\Events;

use App\Models\EventRequest;
use App\Jobs\Company\Event\SendEventStatusEmailJob;

class RejectEventRequestAction
{
    public function execute(int $requestId): void
    {
        $eventRequest = EventRequest::findOrFail($requestId);

        if ($eventRequest->request_status === 'pending') {
            $eventRequest->update(['request_status' => 'rejected']);

            // إرسال إيميل الرفض
            dispatch(new SendEventStatusEmailJob($eventRequest, 'rejected'));
        }
    }
}
