<?php

namespace App\Services;

use App\Actions\Admin\Events\ApproveEventRequestAction;
use App\Actions\Admin\Events\CancelEventRequestAction;
use App\Actions\Admin\Events\RejectEventRequestAction;
use Illuminate\Validation\ValidationException;

class UpdateEventStatusService
{
    public function __construct(
        private CancelEventRequestAction $cancel,
        private RejectEventRequestAction $reject,
        private ApproveEventRequestAction $approve,
    ) {}

    public function updateStatus(int $requestId,int $hallId, string $status)
    {
        if($status === 'approved') {
            if($hallId === null)
                throw ValidationException::withMessages([
                    'enter a valid hall id',
                ]);

            $this->approve->execute($requestId, $hallId);
        }

        elseif ($status === 'rejected') {
            $this->reject->execute($requestId);
        }

        elseif ($status === 'cancelled') {
            $this->cancel->execute($requestId);
        }

        else {
            throw ValidationException::withMessages([
                'enter a valid status [approved, rejected or cancelled]',
            ]);
        }
    }
}
