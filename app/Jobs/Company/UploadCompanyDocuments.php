<?php

namespace App\Jobs\Company;

use App\Models\CompanyDocument;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;

class UploadCompanyDocuments implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        protected $model,
        protected array $tempFiles
    ) {}

    public function handle(): void
    {
        foreach ($this->tempFiles as $fileData) {
            if (Storage::disk('local')->exists($fileData['temp_path'])) {
                $fileContents = Storage::disk('local')->get($fileData['temp_path']);
                $s3Path = 'companies/documents/' . basename($fileData['temp_path']);
                Storage::disk('s3')->put($s3Path, $fileContents, 'private'); // private أفضل للعقود والوثائق الرسمية
                $this->model->documents()->create([
                    'file_path'     => $s3Path,
                    'file_type'     => $fileData['file_type'],
                ]);
                Storage::disk('local')->delete($fileData['temp_path']);
            }
        }
    }
}
