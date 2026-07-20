<?php

namespace App\Jobs\Company;

use App\Actions\Company\UploadMediaToS3Action;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Database\Eloquent\Model;

class ProcessMediaUploadJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        protected Model $model,
        protected string $attribute,
        protected string $tempLocalPath,
        protected string $s3Folder,
        protected ?string $oldPath = null
    ) {}

    public function handle(UploadMediaToS3Action $uploader): void
    {
        $s3Path = $uploader->execute($this->tempLocalPath, $this->s3Folder, $this->oldPath);

        if (!empty($s3Path)) {
            $this->model->update([
                $this->attribute => $s3Path
            ]);
        }
    }
}
