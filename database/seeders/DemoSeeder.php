<?php

namespace Database\Seeders;

use App\Domain\Applications\Actions\CreateApplication;
use App\Domain\Applications\Actions\DecideApplication;
use App\Domain\Applications\Actions\SendForDecision;
use App\Domain\Applications\Actions\StartApplication;
use App\Domain\Applications\Actions\SubmitApplication;
use App\Domain\Documents\Actions\AnalyzeDocument;
use App\Domain\Documents\Actions\ExpireDocuments;
use App\Domain\Documents\Actions\QueueDocumentAnalysis;
use App\Domain\Documents\Actions\RejectDocument;
use App\Domain\Documents\Actions\UploadDocumentFiles;
use App\Domain\Documents\Actions\VerifyDocument;
use App\Domain\Inspections\Actions\FileInspectionReport;
use App\Domain\Inspections\Actions\ScheduleInspection;
use App\Domain\Inspections\Actions\UploadInspectionPhotos;
use App\Enums\ApplicantType;
use App\Enums\ApplicationSource;
use App\Enums\Guard;
use App\Enums\RejectionReason;
use App\Models\Admin;
use App\Models\Application;
use App\Models\ApplicationDocument;
use App\Models\DocumentType;
use App\Models\Governorate;
use App\Models\Role;
use App\Models\User;
use App\Services\DocumentAnalysis\DocumentAnalyzer;
use App\Services\DocumentAnalysis\FakeDocumentAnalyzer;
use App\Services\DocumentFileService;
use Carbon\CarbonImmutable;
use Database\Seeders\Demo\PlaceholderFile;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Random\Engine\Mt19937;
use Random\Randomizer;

/**
 * Realistic demo data, so the frontend can build its pages before the APIs are finished: the staff, and companies and
 * offices across Iraq at every stage of their application, from a draft to approved or rejected, through rejected,
 * expired, uploaded-again and unclear (as the automatic check found) documents, site inspections on time, overdue and not recommended, and late applications,
 * with applications recorded in person and from old paper files. Everything goes through the
 * same Actions as the API with the clock wound back, so the statuses, the review history and the applicants'
 * notifications are what production would have written. The scans and the site photos are generated stand-ins.
 *
 * It doesn't use Faker, which is a dev dependency, so it also runs on the UAT image. It adds nothing when applications
 * already exist, and never runs in production.
 */
class DemoSeeder extends Seeder
{
    /**
     * Every demo account lives under this domain.
     */
    public const DOMAIN = 'etimad.example';

    /**
     * The password of every demo account.
     */
    public const PASSWORD = 'password';

    /**
     * Seeds the random choices, so every run tells the same stories.
     */
    private const SEED = 20261222;

    /**
     * The demo staff as [role, name, email].
     *
     * @var list<array{string, string, string}>
     */
    private const STAFF = [
        ['Super Admin', 'سارة عبد الرحمن النعيمي', 'admin@etimad.example'],
        ['Registration Officer', 'زينب علي الموسوي', 'officer@etimad.example'],
        ['Registration Officer', 'مصطفى جاسم الربيعي', 'officer2@etimad.example'],
        ['Field Inspector', 'حسن فلاح العبودي', 'inspector@etimad.example'],
        ['Field Inspector', 'كرار محمد الشمري', 'inspector2@etimad.example'],
        ['Approver', 'محمد عبد الله الحسيني', 'approver@etimad.example'],
    ];

    /**
     * The demo applications as [type, name, owner, governorate ISO code, address, landmark, story]. The story is how far
     * it got; see tell().
     *
     * @var list<array{ApplicantType, string, string, string, string, string, string}>
     */
    private const APPLICATIONS = [
        [ApplicantType::Company, 'شركة الأمين للنقل والتوصيل', 'علي حسين كاظم', 'IQ-BG', 'الكرادة داخل، محلة 901، زقاق 6', 'قرب مجمع ابن سينا', 'rejected_lease'],
        [ApplicantType::Office, 'مكتب نجمة بغداد للتوصيل السريع', 'أحمد قاسم الساعدي', 'IQ-BG', 'حي الجامعة، شارع الربيع', 'قرب جامع الرحمن', 'complete'],
        [ApplicantType::Company, 'شركة الرافدين السريع لخدمات التوصيل', 'مصطفى عادل الجبوري', 'IQ-BG', 'المنصور، شارع 14 رمضان', 'قرب مطعم الساعة', 'complete'],
        [ApplicantType::Company, 'شركة نخلة البصرة للتوصيل', 'حيدر جبار المالكي', 'IQ-BA', 'العشار، شارع الكورنيش', 'قرب ساحة أم البروم', 'review'],
        [ApplicantType::Company, 'شركة دجلة للنقل العام والتوصيل', 'سيف خالد العبيدي', 'IQ-NI', 'الموصل، حي الزهور', 'قرب جامعة الموصل', 'missing'],
        [ApplicantType::Company, 'شركة أربيل إكسبريس للتوصيل', 'كاروان أحمد محمد', 'IQ-AR', 'أربيل، شارع 100 متري', 'قرب فاميلي مول', 'receipt'],
        [ApplicantType::Company, 'شركة النجف الأشرف للتوصيل السريع', 'عباس هادي الكعبي', 'IQ-NA', 'النجف، حي الأمير', 'قرب مستشفى الصدر', 'expired'],
        [ApplicantType::Company, 'شركة الفرات الأوسط لخدمات التوصيل', 'ضياء كريم الحسناوي', 'IQ-KA', 'كربلاء، حي الحسين', 'قرب مدينة الألعاب', 'draft'],
        [ApplicantType::Company, 'شركة بابل للنقل والتوصيل', 'أحمد ناظم الشمري', 'IQ-BB', 'الحلة، حي البكرلي', 'قرب جامعة بابل', 'paper'],
        [ApplicantType::Company, 'شركة الوسط للتوصيل', 'علي جواد الزبيدي', 'IQ-WA', 'الكوت، حي الجمهورية', 'قرب سدة الكوت', 'walk_in'],
        [ApplicantType::Company, 'شركة الجنوب الذهبي للتوصيل', 'نزار فاضل الحلفي', 'IQ-DQ', 'الناصرية، حي الحبوبي', 'قرب ساحة الحبوبي', 'uploaded_again'],
        [ApplicantType::Office, 'مكتب الصقر للتوصيل', 'ليث صباح التميمي', 'IQ-BG', 'زيونة، شارع الربيعي', 'قرب إعدادية زيونة', 'review'],
        [ApplicantType::Office, 'مكتب الكوفة للتوصيل', 'مرتضى رحيم الكوفي', 'IQ-NA', 'الكوفة، حي ميثم التمار', 'قرب مسجد الكوفة', 'missing'],
        [ApplicantType::Office, 'مكتب السليمانية للتوصيل السريع', 'آزاد عمر رشيد', 'IQ-SU', 'السليمانية، شارع سالم', 'قرب بازار السليمانية', 'rejected_ids'],
        [ApplicantType::Office, 'مكتب الأنبار للتوصيل', 'عمر ياسين الدليمي', 'IQ-AN', 'الرمادي، حي الأندلس', 'قرب جسر الرمادي', 'draft'],
        [ApplicantType::Office, 'مكتب ديالى السريع', 'محمد عبد الكريم العزاوي', 'IQ-DI', 'بعقوبة، حي المعلمين', 'قرب كورنيش بعقوبة', 'walk_in'],
        [ApplicantType::Office, 'مكتب الشعلة للتوصيل', 'رعد ستار الفريجي', 'IQ-BG', 'الشعلة، شارع السوق', 'قرب ساحة الشعلة', 'paper'],
        [ApplicantType::Office, 'مكتب العمارة للتوصيل', 'جاسم محمد الساعدي', 'IQ-MA', 'العمارة، حي الحسين', 'قرب جسر العمارة', 'expired'],
        [ApplicantType::Office, 'مكتب الديوانية السريع', 'فراس عباس الخزاعي', 'IQ-QA', 'الديوانية، حي العسكري', 'قرب ساحة الساعة', 'complete'],
        [ApplicantType::Office, 'مكتب كركوك للتوصيل', 'دلشاد كمال أحمد', 'IQ-KI', 'كركوك، حي الواسطي', 'قرب قلعة كركوك', 'flagged'],
        [ApplicantType::Company, 'شركة المنصور الحديثة للتوصيل', 'باسم حميد الدراجي', 'IQ-BG', 'المنصور، شارع الأميرات', 'قرب جامع الملوكي', 'scheduled'],
        [ApplicantType::Office, 'مكتب الزبير للتوصيل', 'قاسم عبد الحسين البدران', 'IQ-BA', 'الزبير، حي الشهداء', 'قرب سوق الزبير', 'overdue'],
        [ApplicantType::Company, 'شركة سامراء للخدمات اللوجستية', 'خالد إبراهيم السامرائي', 'IQ-SD', 'سامراء، حي القادسية', 'قرب الملوية', 'inspected'],
        [ApplicantType::Office, 'مكتب الكاظمية للتوصيل', 'علاء رزاق الكاظمي', 'IQ-BG', 'الكاظمية، شارع باب المراد', 'قرب ساحة عدن', 'not_recommended'],
        [ApplicantType::Company, 'شركة دهوك للتوصيل السريع', 'شيروان صالح حسن', 'IQ-DA', 'دهوك، شارع زاخو', 'قرب جامعة دهوك', 'awaiting_decision'],
        [ApplicantType::Company, 'شركة الحلة الأولى للتوصيل', 'مهند كاظم الجنابي', 'IQ-BB', 'الحلة، شارع 40', 'قرب ساحة الاحتفالات', 'approved'],
        [ApplicantType::Office, 'مكتب السماوة للتوصيل', 'حامد عزيز الزيادي', 'IQ-MU', 'السماوة، حي الجمهوري', 'قرب جسر السماوة', 'rejected'],
    ];

    /**
     * What each document is in English, for the stand-in pages, and how many files a scan of it makes.
     *
     * @var array<string, array{string, int}>
     */
    private const SCANS = [
        'مستمسكات المدير المفوض' => ['Authorised manager IDs', 4],
        'عقد الإيجار' => ['Lease contract', 2],
        'وصل البريد العراقي' => ['Iraqi Post receipt', 1],
        'إجازة ممارسة المهنة من غرفة التجارة' => ['Chamber of Commerce licence', 2],
        'إجازة ممارسة مهنة نقل وتوصيل البريد' => ['Postal delivery licence', 1],
        'نسخة عقد تقديم خدمات التوصيل' => ['Delivery services contract', 2],
        'عرض سعر' => ['Price quote', 1],
        'شهادة تأسيس الشركة' => ['Certificate of incorporation', 1],
        'عقد التأسيس' => ['Articles of association', 3],
        'بيان التأسيس' => ['Incorporation statement', 1],
        'محضر اجتماع الهيئة العامة التأسيسي' => ['Founding assembly minutes', 1],
        'كتاب تأسيس الشركة' => ['Company formation letter', 1],
    ];

    private Randomizer $random;

    private CarbonImmutable $now;

    /**
     * @var array<string, Admin>
     */
    private array $staff = [];

    /**
     * What happens after today's run of documents:expire, such as a license uploaded once the receipt it replaces expired.
     *
     * @var list<callable(): void>
     */
    private array $afterExpiry = [];

    /**
     * @var list<string>
     */
    private array $temporaryFiles = [];

    /**
     * The accounts to sign in with, as [who, email].
     *
     * @var list<array{string, string}>
     */
    private array $accounts = [];

    public function __construct(
        private StartApplication $startApplication,
        private CreateApplication $createApplication,
        private SubmitApplication $submitApplication,
        private UploadDocumentFiles $uploadFiles,
        private VerifyDocument $verifyDocument,
        private RejectDocument $rejectDocument,
        private ExpireDocuments $expireDocuments,
        private ScheduleInspection $scheduleInspection,
        private UploadInspectionPhotos $uploadPhotos,
        private FileInspectionReport $fileReport,
        private SendForDecision $sendForDecision,
        private DecideApplication $decideApplication,
        private AnalyzeDocument $analyzeDocument,
    ) {}

    /**
     * Seed the demo data, unless the database already has applications.
     */
    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command?->warn('The demo data is never seeded in production.');

            return;
        }

        if (Application::query()->exists()) {
            $this->command?->info('Applications already exist, so the demo data was not added.');

            return;
        }

        // Every upload is checked as it happens (see upload()), by the fake model, so seeding never waits on a real one or
        // fills the queue; the queued checks that follow find their files already checked.
        $queue = config('queue.default');
        config(['queue.default' => 'sync']);
        app()->instance(DocumentAnalyzer::class, new FakeDocumentAnalyzer);

        // The roles and the document catalogue it builds on, when it runs on its own (they are kept as they are otherwise).
        $this->callSilent([PermissionSeeder::class, AdminRoleSeeder::class, GovernorateSeeder::class, DocumentTypeSeeder::class]);

        // With no application left, the files of the applications a previous migrate:fresh dropped belong to nobody.
        Storage::disk(DocumentFileService::DISK)->deleteDirectory('applications');

        $this->random = new Randomizer(new Mt19937(self::SEED));
        $this->now = CarbonImmutable::now();

        try {
            DB::transaction(function (): void {
                $this->seedStaff();

                foreach (self::APPLICATIONS as $index => $definition) {
                    $this->seedApplication($index + 1, ...$definition);
                }

                $this->accounts[] = ['Applicant without an application yet', $this->applicant(99, 'ياسر نبيل العامري', 'new')->email];

                // The daily documents:expire run of today, and what followed it.
                Date::setTestNow($this->now);
                $this->expireDocuments->handle();
                array_map(fn (callable $step) => $step(), $this->afterExpiry);
            });
        } finally {
            Date::setTestNow();
            array_map('unlink', $this->temporaryFiles);
            config(['queue.default' => $queue]);
            app()->forgetInstance(DocumentAnalyzer::class);
        }

        $this->command?->info('Every demo account signs in with the password "'.self::PASSWORD.'".');
        $this->command?->table(['Who', 'Email'], $this->accounts);
    }

    /**
     * Seed the demo staff with their roles.
     */
    private function seedStaff(): void
    {
        foreach (self::STAFF as [$roleName, $name, $email]) {
            $admin = Admin::create(['name' => $name, 'email' => $email, 'password' => self::PASSWORD, 'is_active' => true]);
            $admin->assignRole(Role::query()->forGuard(Guard::Admin)->where('name', $roleName)->sole());

            $this->staff[Str::before($email, '@')] = $admin;
            $this->accounts[] = ["Staff: {$roleName}", $email];
        }
    }

    /**
     * Seed one application and tell its story.
     */
    private function seedApplication(int $number, ApplicantType $type, string $name, string $owner, string $iso, string $address, string $landmark, string $story): void
    {
        $governorate = Governorate::query()->where('iso_code', $iso)->sole();
        $phone = sprintf('+96477%08d', 10_000_000 + $number);
        $located = $this->random->getInt(0, 2) > 0;
        $details = [
            'type' => $type,
            'name' => $name,
            'owner_name' => $owner,
            'phone' => $phone,
            'governorate_id' => $governorate->id,
            'address' => $address,
            'landmark' => $landmark,
            'latitude' => $located ? round($governorate->latitude + $this->random->getFloat(-0.03, 0.03), 7) : null,
            'longitude' => $located ? round($governorate->longitude + $this->random->getFloat(-0.03, 0.03), 7) : null,
        ];

        $required = DocumentType::query()->active()->forApplicant($type)->where('is_required', true)->ordered()->get();
        $start = $this->startOf($story);

        if (in_array($story, ['walk_in', 'paper'], true)) {
            $this->tellRecorded($details, $story, $required, $start);

            return;
        }

        $user = $this->applicant($number, $owner, match (true) {
            $number === 1 => 'company',
            $number === 2 => 'office',
            default => sprintf('applicant%02d', $number),
        }, $phone);

        Date::setTestNow($start);
        $application = $this->startApplication->handle($user, $details);

        if ($number <= 2) {
            $this->accounts[] = ['Applicant: '.$application->name.' ('.str_replace('_', ' ', $story).')', $user->email];
        }

        $this->tell($application, $story, $required, $start);
    }

    /**
     * Tell how far an application its applicant started online got.
     *
     * @param  Collection<int, DocumentType>  $required
     */
    private function tell(Application $application, string $story, Collection $required, CarbonImmutable $start): void
    {
        $officer = $this->staff[$this->random->getInt(0, 1) === 0 ? 'officer' : 'officer2'];
        $uploaded = $start->addHours(2);
        $submitted = $start->addHours(5);
        $reviewed = $start->addDays(2)->setTime(10, 0);

        match ($story) {
            'draft' => $this->uploadAll($application, $required->take(intdiv($required->count(), 2)), $uploaded),
            'missing' => $this->submit($application, $required->take($required->count() - 2), $uploaded, $submitted),
            'review' => $this->review($this->submit($application, $required, $uploaded, $submitted), $required->take(2), $officer, $reviewed),
            'complete', 'expired' => $this->review($this->submit($application, $required, $uploaded, $submitted), $required, $officer, $reviewed),
            'rejected_lease' => $this->reviewRejecting($this->submit($application, $required, $uploaded, $submitted), $required, $officer, $reviewed, 'عقد الإيجار', RejectionReason::Other, 'عقد الإيجار غير مختوم من مكتب الدلالية.'),
            'rejected_ids' => $this->reviewRejecting($this->submit($application, $required, $uploaded, $submitted), $required, $officer, $reviewed, 'مستمسكات المدير المفوض', RejectionReason::Incomplete, 'ظهر بطاقة السكن غير مرفوع.'),
            'uploaded_again' => $this->uploadAll(
                $this->reviewRejecting($this->submit($application, $required, $uploaded, $submitted), $required, $officer, $reviewed, 'عرض سعر', RejectionReason::Unclear, null),
                $required->where('name', 'عرض سعر'),
                $reviewed->addDays(3),
            ),
            'receipt' => $this->tellReceipt($application, $required, $officer, $uploaded, $submitted, $reviewed),
            'flagged' => $this->tellFlagged($application, $required, $uploaded, $submitted),
            'scheduled', 'overdue', 'inspected', 'not_recommended', 'awaiting_decision', 'approved', 'rejected' => $this->tellInspected(
                $this->review($this->submit($application, $required, $uploaded, $submitted), $required, $officer, $reviewed),
                $story,
                $officer,
                $reviewed,
            ),
        };
    }

    /**
     * An office that photographed its lease contract out of focus: the automatic check told it to upload a clearer one,
     * and the document still waits for the staff.
     *
     * @param  Collection<int, DocumentType>  $required
     */
    private function tellFlagged(Application $application, Collection $required, CarbonImmutable $uploaded, CarbonImmutable $submitted): void
    {
        $lease = $required->firstWhere('name', 'عقد الإيجار');

        $this->uploadAll($application, $required->except($lease->id), $uploaded);
        Date::setTestNow($uploaded->addHour());
        $this->upload($application, $lease, [$this->scan(PlaceholderFile::card(30), 'lease-contract-blurred.png')]);
        $this->submit($application, new Collection, $uploaded, $submitted);
    }

    /**
     * A complete application on its way through the site inspection to the decision. The visit is at ten in the morning
     * where the staff are, a few days after it was set; the inspector files the report the same day.
     */
    private function tellInspected(Application $application, string $story, Admin $officer, CarbonImmutable $reviewed): void
    {
        $inspector = $this->staff[$this->random->getInt(0, 1) === 0 ? 'inspector' : 'inspector2'];
        $today = $this->now->setTimezone(config('etimad.timezone'))->startOfDay();
        // How many days from today the visit is: ahead for one still to come, behind for the rest.
        $visitDay = match ($story) {
            'scheduled' => 3,
            'overdue' => -3,
            'inspected', 'not_recommended' => -4,
            'awaiting_decision' => -14,
            'approved' => -45,
            'rejected' => -30,
        };
        $visit = $today->addDays($visitDay)->setTime(10, 0)->utc();
        $scheduledOn = max($reviewed->addDay(), $visit->subDays(5));

        Date::setTestNow($scheduledOn);
        $inspection = $this->scheduleInspection->handle($application, $inspector, $visit, $officer);

        if (in_array($story, ['scheduled', 'overdue'], true)) {
            return;
        }

        $recommended = ! in_array($story, ['not_recommended', 'rejected'], true);

        Date::setTestNow($visit->addHours(2));
        $this->uploadPhotos->handle($inspection, $inspector, array_map(
            fn (int $photo) => $this->scan(PlaceholderFile::card($this->random->getInt(0, 359)), "site-photo-{$photo}.png"),
            range(1, $this->random->getInt(3, 8)),
        ));
        Date::setTestNow($visit->addHours(4));
        $this->fileReport->handle($application, $inspection, $inspector, $recommended, $recommended ? null : 'المقر غير مطابق للعنوان المسجل، ولا توجد لوحة تعريفية.');

        if (in_array($story, ['inspected', 'not_recommended'], true)) {
            return;
        }

        Date::setTestNow($visit->addDays(2)->setTime(9, 0));
        $this->sendForDecision->handle($application);

        if ($story === 'awaiting_decision') {
            return;
        }

        Date::setTestNow($visit->addDays(5)->setTime(9, 30));
        $this->decideApplication->handle(
            $application,
            $this->staff['approver'],
            $story === 'approved',
            $story === 'approved' ? null : 'المقر غير مطابق للعنوان المسجل في الطلب.',
        );
    }

    /**
     * A company that had only the post receipt: verified as a temporary license for three months, expired, and then
     * replaced by the license itself, which waits for review.
     *
     * @param  Collection<int, DocumentType>  $required
     */
    private function tellReceipt(Application $application, Collection $required, Admin $officer, CarbonImmutable $uploaded, CarbonImmutable $submitted, CarbonImmutable $reviewed): void
    {
        $license = $required->firstWhere('name', 'إجازة ممارسة مهنة نقل وتوصيل البريد');

        $this->uploadAll($application, $required->except($license->id), $uploaded);
        Date::setTestNow($uploaded);
        $this->upload($application, $license, [$this->scan(PlaceholderFile::page('Postal delivery licence: temporary post receipt', 1, 1), 'post-receipt.pdf')]);
        $this->submit($application, new Collection, $uploaded, $submitted);
        $this->review($application, $required, $officer, $reviewed, receiptExpiry: $reviewed->addMonths(3));

        $this->afterExpiry[] = function () use ($application, $license): void {
            Date::setTestNow($this->now);
            $this->upload($application, $license, [$this->scan(PlaceholderFile::page('Postal delivery licence', 1, 1), 'postal-licence.pdf')]);
        };
    }

    /**
     * An application the staff recorded with the applicant in front of them, or from an old paper file, with its scans.
     * A paper file is reviewed in full; someone who came in person still has documents waiting.
     *
     * @param  array<string, mixed>  $details
     * @param  Collection<int, DocumentType>  $required
     */
    private function tellRecorded(array $details, string $story, Collection $required, CarbonImmutable $start): void
    {
        $source = $story === 'paper' ? ApplicationSource::PaperFile : ApplicationSource::WalkIn;
        $recordedBy = $this->staff[$story === 'paper' ? 'admin' : 'officer'];

        Date::setTestNow($start);
        $application = $this->createApplication->handle($details, $source, $recordedBy);
        $this->uploadAll($application, $required, $start->addMinutes(30));
        $this->review($application, $story === 'paper' ? $required : $required->take(3), $this->staff['officer'], $start->addDays(1)->setTime(11, 0));
    }

    /**
     * When the story starts, counted back from today: the further along, the longer ago. An expired document was
     * verified more than a year ago.
     */
    private function startOf(string $story): CarbonImmutable
    {
        $daysAgo = match ($story) {
            'draft' => $this->random->getInt(1, 6),
            'missing', 'review', 'rejected_lease', 'rejected_ids', 'flagged' => $this->random->getInt(5, 25),
            'uploaded_again', 'walk_in' => $this->random->getInt(10, 35),
            'complete' => $this->random->getInt(30, 120),
            'scheduled', 'overdue', 'inspected', 'not_recommended' => $this->random->getInt(20, 30),
            'awaiting_decision', 'rejected' => $this->random->getInt(40, 50),
            'approved' => $this->random->getInt(60, 70),
            'receipt' => 150,
            'paper' => $this->random->getInt(180, 240),
            'expired' => 400,
        };

        return $this->now->startOfDay()->subDays($daysAgo)->setTime($this->random->getInt(6, 12), $this->random->getInt(0, 59));
    }

    /**
     * Upload the documents and submit the application.
     *
     * @param  Collection<int, DocumentType>  $documentTypes
     */
    private function submit(Application $application, Collection $documentTypes, CarbonImmutable $uploaded, CarbonImmutable $submitted): Application
    {
        $this->uploadAll($application, $documentTypes, $uploaded);

        Date::setTestNow($submitted);

        return $this->submitApplication->handle($application);
    }

    /**
     * Upload files as a document and check them at once, at the seeded time, as the queue would just after.
     *
     * @param  list<UploadedFile>  $files
     */
    private function upload(Application $application, DocumentType $documentType, array $files): ApplicationDocument
    {
        $document = $this->uploadFiles->handle($application, $documentType, $files);
        $this->analyzeDocument->handle($document->fresh(), QueueDocumentAnalysis::fileIds($document));

        return $document;
    }

    /**
     * Upload the scans of each document, a few minutes apart.
     *
     * @param  Collection<int, DocumentType>  $documentTypes
     */
    private function uploadAll(Application $application, Collection $documentTypes, CarbonImmutable $at): Application
    {
        foreach ($documentTypes->values() as $index => $documentType) {
            Date::setTestNow($at->addMinutes(4 * $index));
            $this->upload($application, $documentType, $this->scansOf($documentType));
        }

        return $application;
    }

    /**
     * Verify the documents of these types. A document that expires is valid for a year, a temporary receipt for less.
     *
     * @param  Collection<int, DocumentType>  $documentTypes
     */
    private function review(Application $application, Collection $documentTypes, Admin $officer, CarbonImmutable $at, ?CarbonImmutable $receiptExpiry = null): Application
    {
        foreach ($documentTypes->values() as $index => $documentType) {
            Date::setTestNow($at->addMinutes(3 * $index));
            $document = $application->documents()->where('document_type_id', $documentType->id)->sole();
            $expiresOn = $documentType->name === 'إجازة ممارسة مهنة نقل وتوصيل البريد' && $receiptExpiry ? $receiptExpiry : $at->addYear();

            $this->verifyDocument->handle($application, $document, $officer, $documentType->has_expiry ? $expiresOn->toDateString() : null);
        }

        return $application;
    }

    /**
     * Verify every document but one, which is rejected with the reason.
     *
     * @param  Collection<int, DocumentType>  $documentTypes
     */
    private function reviewRejecting(Application $application, Collection $documentTypes, Admin $officer, CarbonImmutable $at, string $rejected, RejectionReason $reason, ?string $note): Application
    {
        $this->review($application, $documentTypes->where('name', '!=', $rejected), $officer, $at);

        Date::setTestNow($at->addHour());
        $document = $application->documents()->whereRelation('documentType', 'name', $rejected)->sole();
        $this->rejectDocument->handle($application, $document, $officer, $reason, $note);

        return $application;
    }

    /**
     * An applicant account that signs in with the demo password.
     */
    private function applicant(int $number, string $name, string $mailbox, ?string $phone = null): User
    {
        return User::create([
            'name' => $name,
            'email' => "{$mailbox}@".self::DOMAIN,
            'phone' => $phone ?? sprintf('+96477%08d', 10_000_000 + $number),
            'password' => self::PASSWORD,
            'is_active' => true,
        ]);
    }

    /**
     * The stand-in scans of a document: photos of the cards for the IDs, pages of PDF for the papers.
     *
     * @return list<UploadedFile>
     */
    private function scansOf(DocumentType $documentType): array
    {
        [$title, $count] = self::SCANS[$documentType->name] ?? [Str::ascii($documentType->name) ?: 'Document', 1];

        if ($documentType->name === 'مستمسكات المدير المفوض') {
            return array_map(
                fn (string $side) => $this->scan(PlaceholderFile::card(crc32($side) % 360), "{$side}.png"),
                ['national-card-front', 'national-card-back', 'residence-card-front', 'residence-card-back'],
            );
        }

        return array_map(
            fn (int $page) => $this->scan(PlaceholderFile::page($title, $page, $count), Str::slug($title).($count > 1 ? "-page-{$page}" : '').'.pdf'),
            range(1, $count),
        );
    }

    /**
     * A generated file as if it was uploaded.
     */
    private function scan(string $contents, string $name): UploadedFile
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'etimad-demo-');
        file_put_contents($path, $contents);
        $this->temporaryFiles[] = $path;

        return new UploadedFile($path, $name, null, null, true);
    }
}
