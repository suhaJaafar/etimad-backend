<?php

namespace Database\Seeders;

use App\ApplicantTypeEnum;
use App\Models\DocumentType;
use Illuminate\Database\Seeder;

class DocumentTypeSeeder extends Seeder
{
    /**
     * The documents applications are asked for, from the department's own checklists, in the order they are checked:
     * [name, instruction to the applicant, who brings it (null: both), whether it expires]. All of them are required.
     * A company's license and the temporary post receipt are one document: the receipt stands in for three months,
     * until the license arrives.
     *
     * @var list<array{string, string, ApplicantTypeEnum|null, bool}>
     */
    public const TYPES = [
        ['مستمسكات المدير المفوض', 'البطاقة الوطنية الموحدة وبطاقة السكن للمدير المفوض، وجه وظهر لكل منهما.', null, false],
        ['عقد الإيجار', 'عقد إيجار مقر الشركة أو المكتب بكل صفحاته، مختوماً من مكتب الدلالية.', null, false],
        ['وصل البريد العراقي', 'وصل القبض من الشركة العامة للاتصالات والبريد.', ApplicantTypeEnum::Office, false],
        ['إجازة ممارسة المهنة من غرفة التجارة', 'شهادة الانتساب إلى غرفة التجارة وهويتها، نافذة لسنة.', ApplicantTypeEnum::Office, true],
        ['إجازة ممارسة مهنة نقل وتوصيل البريد', 'الإجازة الجدارية من الشركة العامة للبريد والتوفير، نافذة لسنة. إذا لم تستلمها بعد فارفع وصل القبض المؤقت (صالح ثلاثة أشهر)، ثم ارفع الإجازة عند استلامها.', ApplicantTypeEnum::Company, true],
        ['نسخة عقد تقديم خدمات التوصيل', 'العقد بكل صفحاته، موقّعاً ومختوماً من الطرفين. صالح لسنة.', null, true],
        ['عرض سعر', 'كتاب عرض أسعار التوصيل لكل محافظة، موقّعاً ومختوماً.', null, false],
        ['شهادة تأسيس الشركة', 'الشهادة الصادرة من دائرة تسجيل الشركات في وزارة التجارة.', ApplicantTypeEnum::Company, false],
        ['عقد التأسيس', 'عقد تأسيس الشركة بكل صفحاته.', ApplicantTypeEnum::Company, false],
        ['بيان التأسيس', 'الوثيقة الإلكترونية الصادرة من دائرة تسجيل الشركات، مع رمز التحقق (QR).', ApplicantTypeEnum::Company, false],
        ['محضر اجتماع الهيئة العامة التأسيسي', 'المحضر الذي عيّن المدير المفوض.', ApplicantTypeEnum::Company, false],
        ['كتاب تأسيس الشركة', 'كتاب دائرة تسجيل الشركات بتأسيس الشركة.', ApplicantTypeEnum::Company, false],
    ];

    /**
     * Seed the catalogue once. After that it belongs to the staff, so reseeding never brings back a document they
     * renamed or removed.
     */
    public function run(): void
    {
        if (DocumentType::query()->exists()) {
            return;
        }

        foreach (self::TYPES as $index => [$name, $description, $appliesTo, $hasExpiry]) {
            DocumentType::create([
                'name' => $name,
                'description' => $description,
                'applies_to' => $appliesTo?->value,
                'is_required' => true,
                'has_expiry' => $hasExpiry,
                'sort_order' => $index + 1,
                'is_active' => true,
            ]);
        }
    }
}
