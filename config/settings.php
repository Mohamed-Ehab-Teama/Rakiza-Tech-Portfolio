<?php

/*
|--------------------------------------------------------------------------
| Site settings (Dashboard → Settings)
|--------------------------------------------------------------------------
| Every editable setting: its group (a tab in the dashboard), label, field
| type, default value and validation rules. The settings form is built from
| this list, and setting('key') returns the saved value or the default here.
|
| Field types:
|   text, email, url   — one-line input
|   textarea           — several lines of plain text
|   markdown           — textarea that allows **bold**, *italic* and [links](https://…)
|   lines              — textarea, one item per line (read back as an array)
|   select             — dropdown; "options" => [value => label] or "options_from" => "themes"
|   boolean            — on/off switch
|   image              — file upload (stored in storage/app/public/settings)
|
| To add a setting: add it here, then use setting('your_key') in a view.
*/

return [

    'groups' => [

        'general' => [
            'label' => 'General',
            'description' => 'Company name, tagline and the default look of the site.',
            'fields' => [
                // Its Arabic twin is "site_name_ar" (see 'translatable' below).
                'site_name' => [
                    'label' => 'Company name', 'type' => 'text', 'default' => 'Rakiza Tech',
                    'rules' => ['required', 'string', 'max:60'],
                    'translatable' => true,
                    'label_ar' => 'Company name in Arabic', 'default_ar' => 'ركيزة تك',
                    'help_ar' => 'The name on the Arabic site. The animated name in the navbar alternates between both names.',
                ],
                'tagline' => [
                    'translatable' => true,
                    'default_ar' => 'حلول رقمية: مواقع وأنظمة وتطبيقات',
                    'label' => 'Tagline', 'type' => 'text', 'default' => 'Digital Solutions: Websites, Systems & Apps',
                    'rules' => ['required', 'string', 'max:120'],
                    'help' => 'Shown in the browser tab title next to the company name.',
                ],
                'availability' => [
                    'translatable' => true,
                    'default_ar' => 'متاحون لمشاريع جديدة',
                    'label' => 'Availability status', 'type' => 'text', 'default' => 'Available for new projects',
                    'rules' => ['nullable', 'string', 'max:60'],
                    'help' => 'The small green status next to the hero and in the footer. Leave empty to hide it.',
                ],
                'location' => [
                    'translatable' => true,
                    'default_ar' => 'القاهرة / المنوفية، مصر',
                    'label' => 'Location', 'type' => 'text', 'default' => 'Cairo / Menofia, Egypt',
                    'rules' => ['nullable', 'string', 'max:80'],
                ],
                'default_theme' => [
                    'label' => 'Default color theme', 'type' => 'select', 'options_from' => 'themes', 'default' => 'system',
                    'rules' => ['required', 'string'],
                    'help' => 'What first-time visitors see. Visitors can still pick their own theme from the menu.',
                ],
            ],
        ],

        'contact' => [
            'label' => 'Contact & social',
            'description' => 'How people reach you. Empty social links are hidden on the site.',
            'fields' => [
                'contact_email' => [
                    'label' => 'Main email', 'type' => 'email', 'default' => 'mohamed111.me111@gmail.com',
                    'rules' => ['required', 'email', 'max:120'],
                ],
                'contact_email_alt' => [
                    'label' => 'Second email', 'type' => 'email', 'default' => 'katchan111.me111@gmail.com',
                    'rules' => ['nullable', 'email', 'max:120'],
                ],
                'contact_phone' => [
                    'label' => 'Phone', 'type' => 'text', 'default' => '+20 109 016 6589',
                    'rules' => ['nullable', 'string', 'max:40'],
                ],
                'whatsapp_number' => [
                    'label' => 'WhatsApp number', 'type' => 'text', 'default' => '+20 109 016 6589',
                    'rules' => ['nullable', 'string', 'max:40', 'regex:/^\+?[0-9 ()-]{8,}$/'],
                    'help' => 'With the country code, e.g. +20 109 016 6589. Empty = no WhatsApp buttons on the site.',
                ],
                'whatsapp_text' => [
                    'translatable' => true,
                    'default_ar' => 'مرحبًا ركيزة تك! أودّ التحدث عن مشروع.',
                    'label' => 'WhatsApp — first message', 'type' => 'text',
                    'default' => "Hello Rakiza Tech! I'd like to talk about a project.",
                    'rules' => ['nullable', 'string', 'max:300'],
                    'help' => 'Already typed in the chat when a visitor opens WhatsApp; they can change it.',
                ],
                'whatsapp_float' => [
                    'label' => 'Show the floating WhatsApp button', 'type' => 'boolean', 'default' => true,
                    'rules' => ['boolean'],
                    'help' => 'A round green button in the bottom corner of every page. Off = WhatsApp links only in the contact section and footer.',
                ],
                'contact_budgets' => [
                    'translatable' => true,
                    'default_ar' => "أقل من 15,000 جنيه\nمن 15,000 إلى 50,000 جنيه\nمن 50,000 إلى 150,000 جنيه\nأكثر من 150,000 جنيه\nلم أحدد بعد",
                    'label' => 'Contact form — budget choices', 'type' => 'lines',
                    'default' => "Under 15,000 EGP\n15,000 – 50,000 EGP\n50,000 – 150,000 EGP\nMore than 150,000 EGP\nNot sure yet",
                    'rules' => ['nullable', 'string', 'max:2000'],
                    'help' => 'One choice per line. Empty = the form does not ask for a budget.',
                ],
                'contact_timelines' => [
                    'translatable' => true,
                    'default_ar' => "في أسرع وقت\nخلال شهر\nمن شهر إلى 3 أشهر\nأستكشف فقط",
                    'label' => 'Contact form — timeline choices', 'type' => 'lines',
                    'default' => "As soon as possible\nWithin a month\n1 – 3 months\nJust exploring",
                    'rules' => ['nullable', 'string', 'max:2000'],
                    'help' => 'One choice per line. Empty = the form does not ask when they need it.',
                ],
                'notify_new_messages' => [
                    'label' => 'Email me when a contact message arrives', 'type' => 'boolean', 'default' => true,
                    'rules' => ['boolean'],
                    'help' => 'Sent to the main email. Needs a working mail server (MAIL_* in .env).',
                ],
                'github_url' => [
                    'label' => 'GitHub', 'type' => 'url', 'default' => 'https://github.com/Mohamed-Ehab-Teama',
                    'rules' => ['nullable', 'url', 'max:255'],
                ],
                'linkedin_url' => [
                    'label' => 'LinkedIn', 'type' => 'url', 'default' => 'https://www.linkedin.com/in/mohamed-ehab-teama-267154250/',
                    'rules' => ['nullable', 'url', 'max:255'],
                ],
                'x_url' => [
                    'label' => 'X (Twitter)', 'type' => 'url', 'default' => '',
                    'rules' => ['nullable', 'url', 'max:255'],
                ],
                'facebook_url' => [
                    'label' => 'Facebook', 'type' => 'url', 'default' => '',
                    'rules' => ['nullable', 'url', 'max:255'],
                ],
                'instagram_url' => [
                    'label' => 'Instagram', 'type' => 'url', 'default' => '',
                    'rules' => ['nullable', 'url', 'max:255'],
                ],
            ],
        ],

        'home' => [
            'label' => 'Home page texts',
            'description' => 'Headings and paragraphs of the home page sections.',
            'fields' => [
                'hero_title' => [
                    'translatable' => true,
                    'default_ar' => 'كود. تطبيقات. بيانات.',
                    'label' => 'Hero — headline', 'type' => 'text', 'default' => 'Code. Apps. Data.',
                    'rules' => ['required', 'string', 'max:60'],
                ],
                'hero_title_highlight' => [
                    'translatable' => true,
                    'default_ar' => 'جاهزة للإطلاق.',
                    'label' => 'Hero — highlighted word', 'type' => 'text', 'default' => 'Shipped.',
                    'rules' => ['nullable', 'string', 'max:30'],
                    'help' => 'Shown on its own line under the headline, in the gradient color.',
                ],
                'hero_badge' => [
                    'translatable' => true,
                    'default_ar' => 'ركيزة تك — حلول رقمية',
                    'label' => 'Hero — small label', 'type' => 'text', 'default' => 'RAKIZA TECH — DIGITAL SOLUTIONS',
                    'rules' => ['nullable', 'string', 'max:80'],
                ],
                'hero_lead' => [
                    'translatable' => true,
                    'default_ar' => 'نبني الأنظمة التي تعمل خلف الشاشات — نصمّم قاعدة البيانات والواجهات البرمجية والمنطق في الأساس، ثم الشاشات فوقها.',
                    'label' => 'Hero — intro sentence', 'type' => 'textarea',
                    'default' => 'We build the systems behind the screens — designing the database, the APIs and the logic underneath, then the screens on top.',
                    'rules' => ['required', 'string', 'max:300'],
                ],
                'hero_phrases' => [
                    'translatable' => true,
                    'default_ar' => "نبني واجهات Laravel البرمجية\nنصمّم قواعد بيانات MySQL\nنطلق تطبيقات ويب متكاملة\nنكتب كود PHP نظيفًا وقابلًا للاختبار\nنؤتمت العمل بأدوات سطر الأوامر",
                    'label' => 'Hero — typed phrases', 'type' => 'lines',
                    'default' => "building Laravel REST APIs\ndesigning MySQL schemas\nshipping full-stack web apps\nwriting clean, testable PHP\nautomating with artisan & CLIs",
                    'rules' => ['required', 'string', 'max:1000'],
                    'help' => 'One phrase per line. They are typed one after another in the hero.',
                ],
                'about_title' => [
                    'translatable' => true,
                    'default_ar' => 'مهندسون يتعاملون مع كل طبقات المنتج كحِرفة واحدة.',
                    'label' => 'About — heading', 'type' => 'text', 'default' => 'Engineers who treat the whole stack as one craft.',
                    'rules' => ['required', 'string', 'max:120'],
                ],
                'about_body' => [
                    'translatable' => true,
                    'default_ar' => "**ركيزة تك** شركة حلول رقمية من مصر. نبني المواقع والأنظمة والتطبيقات من البداية إلى النهاية — نصمّم قاعدة البيانات والواجهات البرمجية والمنطق في الأساس، ثم الشاشات فوقها.\n\nأطلقنا أنظمة حقيقية، منها منصة لإدارة مواقف السيارات، ونظام لإدارة التعلّم، وتطبيق لمتابعة الطلاب. نهتم بكود نظيف وسهل الصيانة، وبنماذج بيانات تبقى سريعة مع نموّها — أساس متين، وهذا بالضبط معنى *ركيزة*.",
                    'label' => 'About — text', 'type' => 'markdown',
                    'default' => "**Rakiza Tech** is a digital solutions company from Egypt. We build websites, systems and apps end to end — designing the database, the APIs and the logic underneath, then the screens on top.\n\nWe've shipped real systems including a garage parking platform, a learning-management system and a student-observation app. We care about clean, maintainable code and data models that stay fast as they grow — a solid foundation, which is exactly what *rakiza* (ركيزة) means.",
                    'rules' => ['required', 'string', 'max:3000'],
                    'help' => 'Leave an empty line between paragraphs. **bold** and *italic* are allowed.',
                ],
                // The code card next to the About text (sections/about.blade.php).
                // Name, location and "available" come from the General tab.
                'about_card_file' => [
                    'label' => 'About code card — file name', 'type' => 'text', 'default' => 'company.ts',
                    'rules' => ['required', 'string', 'max:40'],
                    'help' => 'Shown in the card\'s title bar, e.g. company.ts.',
                ],
                'about_card_role' => [
                    'label' => 'About code card — role', 'type' => 'text', 'default' => 'Digital Solutions',
                    'rules' => ['nullable', 'string', 'max:60'],
                    'help' => 'The "role" line. Empty = the line is left out.',
                ],
                'about_card_focus' => [
                    'label' => 'About code card — focus', 'type' => 'text', 'default' => 'websites · systems · apps',
                    'rules' => ['nullable', 'string', 'max:60'],
                    'help' => 'The "focus" line. Empty = the line is left out.',
                ],
                'about_card_stack' => [
                    'label' => 'About code card — stack', 'type' => 'lines', 'default' => "PHP\nLaravel\nMySQL\nJavaScript\nLivewire",
                    'rules' => ['nullable', 'string', 'max:500'],
                    'help' => 'One technology per line (up to 12). Shown three per row. Empty = the stack list is left out.',
                ],
                'about_card_comment' => [
                    'label' => 'About code card — comment', 'type' => 'text', 'default' => 'front to back, design to deploy',
                    'rules' => ['nullable', 'string', 'max:60'],
                    'help' => 'The grey "// …" line at the end. Empty = no comment.',
                ],
                'services_title' => [
                    'translatable' => true,
                    'default_ar' => 'ما نبنيه، من البداية إلى النهاية.',
                    'label' => 'Services — heading', 'type' => 'text', 'default' => 'What we build, end to end.',
                    'rules' => ['required', 'string', 'max:120'],
                ],
                'services_intro' => [
                    'translatable' => true,
                    'default_ar' => 'من أول سطر كود إلى قاعدة البيانات تحته وخط النشر الذي يطلقه — الخبرات التي نضعها في كل منتج.',
                    'label' => 'Services — intro', 'type' => 'textarea',
                    'default' => 'From the first line of code to the database under it and the pipeline that ships it — the disciplines we bring to every product.',
                    'rules' => ['nullable', 'string', 'max:400'],
                ],
                'work_title' => [
                    'translatable' => true,
                    'default_ar' => 'أعمال مختارة.',
                    'label' => 'Work — heading', 'type' => 'text', 'default' => 'Selected work.',
                    'rules' => ['required', 'string', 'max:120'],
                ],
                'work_intro' => [
                    'translatable' => true,
                    'default_ar' => 'مجموعة مختارة من أحدث أعمالنا — منصات تحليل، ومتاجر إلكترونية، وأدوات داخلية، وأدوات للمطورين. كلٌّ منها أُطلق كاملًا، من قاعدة البيانات إلى آخر بكسل.',
                    'label' => 'Work — intro', 'type' => 'textarea',
                    'default' => 'A focused slice of recent builds — analytics platforms, commerce engines, internal tools and developer tooling. Each shipped end to end, from schema to pixel.',
                    'rules' => ['nullable', 'string', 'max:400'],
                ],
                'websites_title' => [
                    'translatable' => true,
                    'default_ar' => 'مواقع أطلقناها.',
                    'label' => 'Websites — heading', 'type' => 'text', 'default' => 'Websites we launched.',
                    'rules' => ['required', 'string', 'max:120'],
                ],
                'websites_intro' => [
                    'translatable' => true,
                    'default_ar' => 'مواقع حيّة صمّمناها وبنيناها وأطلقناها لعملائنا — سريعة ومتجاوبة وسهلة الإدارة.',
                    'label' => 'Websites — intro', 'type' => 'textarea',
                    'default' => 'Live sites we designed, built and shipped for our clients — fast, responsive and easy for them to run.',
                    'rules' => ['nullable', 'string', 'max:400'],
                ],
                'testimonials_title' => [
                    'translatable' => true,
                    'default_ar' => 'ماذا يقول عملاؤنا.',
                    'label' => 'Testimonials — heading', 'type' => 'text', 'default' => 'What clients say.',
                    'rules' => ['required', 'string', 'max:120'],
                ],
                'testimonials_intro' => [
                    'translatable' => true,
                    'default_ar' => 'عيادات ومتاجر وأكاديميات وثقت بنا في مواقعها وأنظمتها.',
                    'label' => 'Testimonials — intro', 'type' => 'textarea',
                    'default' => 'Clinics, stores and academies that trusted us with their websites and systems.',
                    'rules' => ['nullable', 'string', 'max:400'],
                ],
                'clients_label' => [
                    'translatable' => true,
                    'default_ar' => 'يثق بنا',
                    'label' => 'Client logos — label', 'type' => 'text', 'default' => 'Trusted by',
                    'rules' => ['nullable', 'string', 'max:60'],
                    'help' => 'The small label in front of the row of client logos.',
                ],
                'metrics_title' => [
                    'translatable' => true,
                    'default_ar' => 'بالأرقام.',
                    'label' => 'Numbers dashboard — heading', 'type' => 'text', 'default' => 'By the numbers.',
                    'rules' => ['required', 'string', 'max:120'],
                ],
                'metrics_intro' => [
                    'translatable' => true,
                    'default_ar' => 'لمحة حيّة عن العمل — عمليات النشر المنجزة، ونسبة التشغيل، والعادات التي تقف خلفها. بيانات حقيقية تُعرض مثل لوحات التحكم التي نبنيها.',
                    'label' => 'Numbers dashboard — intro', 'type' => 'textarea',
                    'default' => 'A live-feeling snapshot of the work — deploys shipped, uptime held, and the habits behind them. Real instrumentation, rendered like the dashboards we build.',
                    'rules' => ['nullable', 'string', 'max:400'],
                ],
                'stack_title' => [
                    'translatable' => true,
                    'default_ar' => 'أدواتنا.',
                    'label' => 'Stack — heading', 'type' => 'text', 'default' => 'Our toolkit.',
                    'rules' => ['required', 'string', 'max:120'],
                ],
                'stack_intro' => [
                    'translatable' => true,
                    'default_ar' => 'اللغات والأطر والبنية التحتية التي نعتمد عليها — نختارها حسب المهمة لا حسب الضجة، وقد جرّبناها في منتجات تعمل فعليًا.',
                    'label' => 'Stack — intro', 'type' => 'textarea',
                    'default' => 'The languages, frameworks and infrastructure we reach for — chosen for the job, not the hype, and battle-tested across products in production.',
                    'rules' => ['nullable', 'string', 'max:400'],
                ],
                'contact_title' => [
                    'translatable' => true,
                    'default_ar' => 'لنبنِ شيئًا معًا.',
                    'label' => 'Contact — heading', 'type' => 'text', 'default' => "Let's build something.",
                    'rules' => ['required', 'string', 'max:120'],
                ],
                'contact_intro' => [
                    'translatable' => true,
                    'default_ar' => 'لديك منتج أو لوحة تحكم أو واجهة برمجية أو أداة تحتاج إلى بنائها؟ أخبرنا بما تعمل عليه — نقرأ كل رسالة ونردّ بأنفسنا.',
                    'label' => 'Contact — intro', 'type' => 'textarea',
                    'default' => "Have a product, a dashboard, an API or a tool that needs building? Tell us what you're working on — we read every message and reply personally.",
                    'rules' => ['nullable', 'string', 'max:400'],
                ],
                'footer_note' => [
                    'translatable' => true,
                    'default_ar' => 'نستقبل مشاريع جديدة لمواقع وأنظمة وتطبيقات — ونردّ عادةً خلال يوم.',
                    'label' => 'Footer — note under "Let\'s talk"', 'type' => 'text',
                    'default' => 'Taking on new websites, systems and apps — usually replying within a day.',
                    'rules' => ['nullable', 'string', 'max:160'],
                ],
                'footer_tagline' => [
                    'translatable' => true,
                    'default_ar' => 'شركة حلول رقمية تبني المواقع والأنظمة والتطبيقات — والأساس المتين خلف الشاشات.',
                    'label' => 'Footer — about line', 'type' => 'textarea',
                    'default' => 'A digital solutions company building websites, systems and apps — and the solid foundations behind the screens.',
                    'rules' => ['nullable', 'string', 'max:300'],
                ],
            ],
        ],

        'seo' => [
            'label' => 'SEO',
            'description' => 'How the site appears in Google results and when shared on social media.',
            'fields' => [
                'seo_title' => [
                    'translatable' => true,
                    'label' => 'Page title', 'type' => 'text', 'default' => '',
                    'rules' => ['nullable', 'string', 'max:70'],
                    'help' => 'Leave empty to use "Company name — Tagline". Best under 60 characters.',
                ],
                'seo_description' => [
                    'translatable' => true,
                    'default_ar' => 'ركيزة تك شركة حلول رقمية من مصر. نبني المواقع والأنظمة والتطبيقات من البداية إلى النهاية: قواعد البيانات والواجهات البرمجية والشاشات فوقها.',
                    'label' => 'Description', 'type' => 'textarea',
                    'default' => 'Rakiza Tech is a digital solutions company from Egypt. We build websites, systems and apps end to end: databases, APIs, and the screens on top.',
                    'rules' => ['required', 'string', 'max:300'],
                    'help' => 'The grey text under the title in Google. Best between 120 and 160 characters.',
                ],
                'og_image' => [
                    'label' => 'Social sharing image', 'type' => 'image', 'default' => '',
                    'rules' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
                    'help' => 'Shown when a link to the site is shared (1200 × 630 px is ideal). Empty = the built-in Rakiza Tech image.',
                ],
                'google_site_verification' => [
                    'label' => 'Google Search Console verification code', 'type' => 'text', 'default' => '',
                    'rules' => ['nullable', 'string', 'max:120'],
                    'help' => 'Only the content="…" value of the meta tag Google gives you.',
                ],
                'google_analytics_id' => [
                    'label' => 'Google Analytics measurement ID', 'type' => 'text', 'default' => '',
                    'rules' => ['nullable', 'string', 'regex:/^G-[A-Z0-9]+$/', 'max:30'],
                    'help' => 'Looks like G-XXXXXXXXXX. Leave empty to disable analytics.',
                ],
            ],
        ],

        'legal' => [
            'label' => 'Privacy policy',
            'description' => 'The text of the /privacy page, linked from the footer and under the contact form.',
            'fields' => [
                'privacy_policy' => [
                    'translatable' => true,
                    'default_ar' => <<<'MD'
                        _آخر تحديث: 18 نوفمبر 2026_

                        توضّح هذه الصفحة المعلومات التي تجمعها **ركيزة تك** عبر هذا الموقع، وسبب جمعها، وما يمكنك أن تطلبه منّا بشأنها.

                        ## ما الذي نجمعه

                        - **عند إرسال نموذج التواصل:** اسمك وبريدك الإلكتروني ورسالتك، بالإضافة إلى عنوان IP ونوع المتصفح، وهما يساعداننا على منع الرسائل المزعجة. تُحفظ الرسائل على خادمنا، وتُرسَل إلى فريقنا بالبريد عند تفعيل الإشعارات.
                        - **ملفات تعريف الارتباط (الكوكيز) التي يحتاجها الموقع:** ملف للجلسة وملف للحماية (CSRF) حتى تعمل النماذج بأمان. لا يتتبّعانك على مواقع أخرى.
                        - **تفضيلاتك:** لون المظهر الذي تختاره، وما إذا كنت قد شاهدت الحركة الافتتاحية، يُحفظان في متصفحك أنت ولا يُرسلان إلينا.
                        - **إحصاءات الزيارات، إن كانت مفعّلة:** قد نستخدم Google Analytics لعدّ الزيارات ومعرفة الصفحات المفيدة. تضع Google ملفات الكوكيز الخاصة بها لهذا الغرض؛ راجع [سياسة الخصوصية لدى Google](https://policies.google.com/privacy).

                        ## الخدمات التي يحمّلها الموقع

                        تأتي الخطوط من Google Fonts وملفات الحركة من jsDelivr. ومثل أي خدمة ترسل ملفات إلى متصفحك، فهي ترى عنوان IP الخاص بك عند تحميل الصفحة.

                        ## كيف نستخدم معلوماتك

                        فقط للرد عليك، ولحماية الموقع من الرسائل المزعجة والهجمات، ولتحسين الموقع. لا نبيع معلوماتك ولا نستخدمها في الإعلانات.

                        ## مدة الاحتفاظ بها

                        تبقى الرسائل إلى أن لا نحتاجها في تواصلنا معك، ثم نحذفها. ونحتفظ بنسخ قاعدة البيانات الاحتياطية لمدة 14 يومًا.

                        ## ما يمكنك أن تطلبه منّا

                        يمكنك أن تطلب الاطلاع على المعلومات التي نحتفظ بها عنك أو تصحيحها أو حذفها. راسلنا على البريد الإلكتروني أدناه وسنرد في أقرب وقت.

                        ## التغييرات على هذه السياسة

                        عندما نغيّر هذه السياسة، نحدّث التاريخ في أعلى هذه الصفحة.
                        MD,
                    'label' => 'Privacy policy', 'type' => 'markdown',
                    'default' => <<<'MD'
                        _Last updated: 18 November 2026_

                        This page explains what information **Rakiza Tech** collects through this website, why we collect it, and what you can ask us to do with it.

                        ## What we collect

                        - **When you send the contact form:** your name, email address and message, plus your IP address and browser type, which help us block spam. Messages are stored on our server and, when notifications are switched on, emailed to our team.
                        - **Cookies the site needs:** a session cookie and a security (CSRF) cookie, so forms work safely. They don't follow you to other websites.
                        - **Your preferences:** the color theme you choose, and whether you've already seen the intro animation, are saved in your own browser. They are never sent to us.
                        - **Visit statistics, if switched on:** we may use Google Analytics to count visits and see which pages help people. Google sets its own cookies for this; see [Google's privacy policy](https://policies.google.com/privacy).

                        ## Services this site loads

                        Fonts come from Google Fonts and animation scripts from jsDelivr. Like any service that sends files to your browser, they see your IP address when you load a page.

                        ## How we use your information

                        Only to reply to you, to keep the site safe from spam and attacks, and to improve the site. We don't sell your information or use it for advertising.

                        ## How long we keep it

                        Messages stay until we no longer need them for our conversation with you; then we delete them. Copies of our database (backups) are kept for 14 days.

                        ## What you can ask us

                        You can ask to see, correct or delete the information we hold about you. Write to us at the email address below and we'll reply as soon as we can.

                        ## Changes to this policy

                        When we change this policy, we update the date at the top of this page.
                        MD,
                    'rules' => ['required', 'string', 'max:20000'],
                    'help' => 'Use ## for headings and - for lists. This text was written for this website, but it is not legal advice: check that it matches how you work, and update the date when you change it.',
                ],
            ],
        ],

        // "super_admin_only": the tab is shown to, and saved by, Super Admins only.
        'security' => [
            'label' => 'Security',
            'description' => 'Sign-in rules for everyone who uses this dashboard.',
            'super_admin_only' => true,
            'fields' => [
                'require_two_factor' => [
                    'label' => 'Require two-step sign-in', 'type' => 'boolean', 'default' => false,
                    'help' => 'When on, anyone without two-step sign-in is sent to My profile to set it up before they can use the dashboard. Turn it on for yourself first.',
                ],
            ],
        ],

    ],

];
