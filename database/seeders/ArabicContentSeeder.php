<?php

namespace Database\Seeders;

use App\Models\Metric;
use App\Models\Project;
use App\Models\Service;
use App\Models\SkillCategory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;

/**
 * Arabic texts for the starting content of ContentSeeder (services, projects,
 * skill groups and numbers), so the Arabic site (/ar) is Arabic from day one.
 *
 * Safe to run on a live site, as often as you like:
 *   php artisan db:seed --class=ArabicContentSeeder --force
 * It only touches records whose English text is still the original one, and
 * only fills Arabic fields that are empty — nothing typed in the dashboard is
 * ever overwritten. New content: type its Arabic text in the dashboard.
 */
class ArabicContentSeeder extends Seeder
{
    public function run(): void
    {
        $this->fill(Service::class, 'title', [
            'Code' => [
                'title_ar' => 'الكود',
                'description_ar' => 'كود نظيف ومُختبَر وسهل الصيانة — مكتوب بعناية ومُراجَع، ومبني ليعيش طويلًا بعد إطلاقه.',
            ],
            'Apps' => [
                'title_ar' => 'التطبيقات',
                'description_ar' => 'تطبيقات ويب ومنتجات متكاملة — من تسجيل الدخول حتى آخر بكسل.',
            ],
            'Dashboards' => [
                'title_ar' => 'لوحات التحكم',
                'description_ar' => 'لوحات تحليل وإدارة تحوّل البيانات الخام إلى قرارات.',
            ],
            'Databases' => [
                'title_ar' => 'قواعد البيانات',
                'description_ar' => 'تصميم الجداول والاستعلامات والأداء — قواعد بيانات تكبر وتبقى سريعة.',
            ],
            'CLI & Automation' => [
                'title_ar' => 'سطر الأوامر والأتمتة',
                'description_ar' => 'أدوات وسكربتات وخطوط CI/CD — عمليات قابلة للتكرار تنجز الأعمال الرتيبة عنك.',
            ],
        ]);

        $this->fill(Project::class, 'title', [
            'Garage Parking System' => [
                'title_ar' => 'نظام إدارة الجراج',
                'role_ar' => 'منصة لإدارة مواقف السيارات',
                'summary_ar' => 'منصة لإدارة مواقف السيارات في الجراجات: توفّر الأماكن لحظيًا، وتسجيل الدخول والخروج، والاشتراكات، وتقارير الإيرادات.',
                'description_ar' => "## التحدي\nكان موظفو الجراج يسجّلون السيارات والاشتراكات والمدفوعات على الورق، فلم يكن أحد يعرف عدد الأماكن الفارغة أو دخل الجراج في اليوم.\n\n## ما بنيناه\n- عرض حيّ لكل مكان في الجراج وحالته\n- تسجيل دخول وخروج سريع مع حساب الرسوم تلقائيًا\n- اشتراكات شهرية للعملاء الدائمين\n- تقارير يومية وشهرية للإيرادات\n\n## النتيجة\nأصبحت شاشة واحدة تعرض الجراج كاملًا بنظرة، وصار تقرير نهاية اليوم يستغرق ثوانيَ بدلًا من ساعة.",
            ],
            'LMS' => [
                'title_ar' => 'نظام إدارة التعلّم',
                'role_ar' => 'منصة تعليمية متكاملة',
                'summary_ar' => 'نظام لإدارة التعلّم يضم الدورات والدروس والاختبارات ومتابعة تقدّم الطلاب.',
                'description_ar' => "## التحدي\nاحتاجت أكاديمية إلى مكان واحد تنشر فيه الدورات وتسجّل الطلاب وتتابع تقدّمهم.\n\n## ما بنيناه\n- دورات بدروس مرتّبة وفيديوهات ومرفقات\n- اختبارات تُصحَّح تلقائيًا\n- لوحة لكل طالب تعرض تقدّمه في كل دورة\n- مساحة إدارة للمدرّبين\n\n## النتيجة\nينشر المدرّبون دورة جديدة في دقائق، ويعرف الطلاب دائمًا ما الذي يدرسونه بعد ذلك.",
            ],
            'Student Observer' => [
                'title_ar' => 'متابعة الطلاب',
                'role_ar' => 'متابعة الطلاب وتقاريرهم',
                'summary_ar' => 'تطبيق للمدارس لتسجيل ملاحظات المعلمين عن الطلاب وتحويلها إلى تقارير تقدّم واضحة.',
                'description_ar' => "## التحدي\nكان المعلمون يكتبون ملاحظاتهم في دفاتر، فكان من الصعب ملاحظة تطوّر الطالب أو مشاركته مع أولياء الأمور.\n\n## ما بنيناه\n- إدخال سريع للملاحظات لكل طالب ومادة\n- رسوم بيانية تعرض تقدّم كل طالب عبر الوقت\n- تقارير قابلة للطباعة لأولياء الأمور والمشرفين\n\n## النتيجة\nيرى المعلمون بنظرة من يحتاج إلى المساعدة، والتقارير جاهزة دون عمل إضافي.",
            ],
            'DevTools CLI' => [
                'title_ar' => 'أدوات المطورين (CLI)',
                'role_ar' => 'أداة سطر أوامر لإنتاجية المطورين',
                'summary_ar' => 'مجموعة أدوات لسطر الأوامر تؤتمت الأجزاء المتكررة من بدء مشاريع Laravel واختبارها ونشرها.',
                'description_ar' => "## التحدي\nكان كل مشروع جديد يكرر خطوات الإعداد والفحص والنشر نفسها يدويًا.\n\n## ما بنيناه\n- إنشاء مشروع جديد بأمر واحد وفق معاييرنا\n- فحص الكود والاختبار والبناء في أمر واحد\n- أدوات مساعدة للنشر على بيئة الاختبار وبيئة الإنتاج\n\n## النتيجة\nأصبح إعداد المشروع وإطلاقه أسرع بكثير وأقل عرضة للأخطاء.",
            ],
            'Fleet Tracker' => [
                'title_ar' => 'تتبّع الأسطول',
                'role_ar' => 'تتبّع لحظي للمركبات',
                'summary_ar' => 'تتبّع لحظي لمركبات التوصيل على خريطة حيّة، مع سجل الرحلات والتنبيهات.',
                'description_ar' => "## التحدي\nلم تكن شركة توصيل تعرف أين مركباتها ولا المدة الحقيقية لرحلاتها.\n\n## ما بنيناه\n- خريطة حيّة لكل مركبة تتحدّث لحظيًا عبر WebSockets\n- سجل للرحلات بالمسافة والمدة\n- تنبيهات للتوقفات الطويلة والتوصيلات المتأخرة\n\n## النتيجة\nيخطط المنسّقون المسارات ببيانات حقيقية، ويحصل العملاء على مواعيد توصيل دقيقة.",
            ],
        ]);

        $this->fill(SkillCategory::class, 'name', [
            'Frontend' => ['name_ar' => 'الواجهات الأمامية', 'meta_ar' => 'واجهة / تجربة'],
            'Backend' => ['name_ar' => 'الخوادم والمنطق', 'meta_ar' => 'واجهات برمجية / منطق'],
            'Database' => ['name_ar' => 'قواعد البيانات', 'meta_ar' => 'بيانات / حالة'],
            'DevOps & Tools' => ['name_ar' => 'DevOps والأدوات', 'meta_ar' => 'نشر / تشغيل'],
        ]);

        $this->fill(Metric::class, 'label', [
            'Years experience' => ['label_ar' => 'سنوات من الخبرة', 'short_label_ar' => 'سنوات'],
            'Projects shipped' => ['label_ar' => 'مشروع منجز', 'short_label_ar' => 'مشاريع'],
            'Happy clients' => ['label_ar' => 'عميل سعيد', 'short_label_ar' => 'عملاء'],
            'Commits pushed' => ['label_ar' => 'تعديل برمجي', 'short_label_ar' => 'تعديلات'],
            'Deploys' => ['label_ar' => 'عمليات النشر', 'badge_ar' => 'هذا العام', 'note_ar' => '+12.4% هذا الشهر'],
            'Uptime' => ['label_ar' => 'نسبة التشغيل', 'badge_ar' => '30 يومًا', 'note_ar' => '+0.03% هذا الشهر'],
            'Projects' => ['label_ar' => 'المشاريع', 'badge_ar' => 'الكل', 'note_ar' => '+3 هذا الشهر'],
            'Coffees' => ['label_ar' => 'أكواب القهوة', 'note_ar' => '+7.1% هذا الشهر'],
        ]);
    }

    /**
     * For each record whose $column is still the original English text, fill
     * the Arabic fields that are empty.
     *
     * @param  class-string<Model>  $model
     * @param  array<string, array<string, string>>  $rows  English text => [arabic column => text]
     */
    private function fill(string $model, string $column, array $rows): void
    {
        foreach ($rows as $english => $arabic) {
            $model::query()->where($column, $english)->get()->each(function (Model $record) use ($arabic) {
                $empty = array_filter($arabic, fn ($text, $field) => blank($record->getRawOriginal($field)), ARRAY_FILTER_USE_BOTH);
                if ($empty) {
                    $record->forceFill($empty)->saveQuietly();
                }
            });
        }
    }
}
