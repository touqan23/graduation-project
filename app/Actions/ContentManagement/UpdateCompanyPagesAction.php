<?php

namespace App\Actions\ContentManagement;

use App\Actions\General\BaseAction;
use App\Actions\General\TranslateTextAction;
use App\Actions\Company\UploadMediaToS3Action;
use App\Models\Globalsetting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Http\UploadedFile;

class UpdateCompanyPagesAction extends BaseAction
{
    public function __construct(
        protected TranslateTextAction $translator,
        protected UploadMediaToS3Action $uploader
    ) {}

    public function execute(array $settings): array
    {
        return $this->executeAction(
            function () use ($settings) {
                $updatedKeys = [];

                foreach ($settings as $key => $val) {
                    if ($val === null) {
                        continue;
                    }

                    $setting = Globalsetting::where('key', $key)->first();
                    if (!$setting) {
                        continue;
                    }

                    // 1. معالجة الصور والميديا
                    if ($val instanceof UploadedFile && $val->isValid()) {
                        $oldValues = $setting->getTranslations('value');
                        $oldPath = $oldValues['ar'] ?? null;

                        $s3Path = $this->uploader->execute($val, 'main_pages', $oldPath);

                        $setting->setTranslations('value', [
                            'ar' => $s3Path,
                            'en' => $s3Path
                        ]);
                    }
                    // 2. معالجة النصوص الفردية
                    elseif (is_string($val)) {
                        if ($key === 'experience_video_url' || filter_var($val, FILTER_VALIDATE_URL)) {
                            $setting->setTranslations('value', [
                                'ar' => $val,
                                'en' => $val
                            ]);
                        } else {
                            $translated = $this->translator->execute($val);
                            $setting->setTranslations('value', $translated);
                        }
                    }
                    // 3. معالجة القوائم والمصفوفات المركبة مع ترجمة محتواها
                    elseif (is_array($val)) {
                        if (isset($val['ar']) || isset($val['en'])) {
                            // إذا المطور باعث ar و en جاهزين ومفصلين
                            $setting->setTranslations('value', $val);
                        } else {
                            // إذا بعث قائمة بالعربي فقط، نقوم بترجمتها للإنجليزية تلقائياً
                            $translatedAr = $val;
                            $translatedEn = $this->translateArrayRecursively($val);

                            $setting->setTranslations('value', [
                                'ar' => $translatedAr,
                                'en' => $translatedEn
                            ]);
                        }
                    }

                    $setting->save();
                    $updatedKeys[] = $key;
                }

                Cache::forget('global_settings_ar');
                Cache::forget('global_settings_en');

                return [
                    'updated_keys' => $updatedKeys
                ];
            },
            [
                'ar' => 'تم تحديث محتوى الواجهة الرئيسية وإعدادات الشركة بنجاح',
                'en' => 'Global landing and company content updated successfully'
            ],
            [],
            true
        );
    }

    /**
     * دالة مساعدة لترجمة جميع النصوص داخل المصفوفات المتداخلة تلقائياً
     */
    private function translateArrayRecursively(array $array): array
    {
        $translated = [];

        foreach ($array as $key => $value) {
            if (is_array($value)) {
                $translated[$key] = $this->translateArrayRecursively($value);
            } elseif (is_string($value) && !empty($value)) {
                // تجنب ترجمة المكونات التي ليست نصوصاً قابلة للترجمة مثل الأيقونات والروابط والروابط الرقمية
                if (in_array($key, ['icon', 'id', 'url', 'link', 'type']) || filter_var($value, FILTER_VALIDATE_URL) || is_numeric($value)) {
                    $translated[$key] = $value;
                } else {
                    $translated[$key] = $this->translator->execute($value)['en'] ?? $value;
                }
            } else {
                $translated[$key] = $value;
            }
        }

        return $translated;
    }
}
