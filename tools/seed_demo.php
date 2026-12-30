<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once dirname(__DIR__) . '/dinc/db.php';

$demoCategories = [
    'Code Lab' => [
        ['PHP runtime check', 'بررسی اجرای PHP', 'php -v; php -m', 'php,setup,read-only'],
        ['SQLite extension scan', 'بررسی افزونه SQLite', 'php -m | findstr /i sqlite', 'php,sqlite,setup'],
        ['Start a local preview', 'اجرای پیش‌نمایش محلی', 'php -S 127.0.0.1:8080 -t .', 'php,local,workflow'],
        ['Git change snapshot', 'نمای کلی تغییرات Git', 'git status --short; git log -1 --oneline', 'git,workflow,read-only'],
        ['JSON feature switch', 'کلید آزمایشی JSON', '{"mode":"demo","enabled":true,"limit":12}', 'json,config,safe-example'],
        ['Three-column CSS grid', 'چیدمان سه‌ستونه CSS', 'display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 12px;', 'css,layout,snippet'],
        ['Clamp a number', 'محدود کردن یک عدد', 'const clamp = (value, min, max) => Math.min(max, Math.max(min, value));', 'javascript,snippet'],
        ['Check an example endpoint', 'بررسی نشانی نمونه', 'curl -I https://example.com', 'http,http,read-only'],
        ['List SQLite tables', 'فهرست جدول‌های SQLite', "SELECT name FROM sqlite_master WHERE type = 'table' ORDER BY name;", 'sqlite,sql,read-only'],
        ['Fake demo credential', 'اعتبارنامه ساختگی نمونه', 'DEMO_TOKEN=not-a-real-credential', 'security,safe-example,demo'],
        ['Release checklist', 'فهرست بررسی انتشار', "[ ] Review changes; [ ] Run syntax checks; [ ] Update README; [ ] Create a backup", 'checklist,release,workflow'],
        ['URL query example', 'نمونه پارامترهای نشانی', 'https://example.com/search?q=blue%20bird&page=2', 'http,url,reference'],
        ['UTC timestamp in PHP', 'زمان UTC در PHP', 'gmdate("Y-m-d\\TH:i:s\\Z")', 'php,time,snippet'],
        ['Small input test', 'آزمایش ورودی کوتاه', 'Expected: 3 items; Actual: 3 items; Result: PASS', 'testing,checklist,demo'],
        ['Copy a sample folder', 'کپی پوشه نمونه', 'Copy-Item -LiteralPath .\\demo -Destination .\\demo-backup -Recurse', 'powershell,backup,safe-example'],
        ['HTTP status note', 'یادداشت کدهای HTTP', '200 OK = success; 404 = missing; 429 = slow down and retry later.', 'http,reference,quick-note'],
        ['Browser storage probe', 'بررسی ذخیره‌سازی مرورگر', 'localStorage.setItem("demo-mode", "on"); localStorage.getItem("demo-mode");', 'javascript,browser,safe-example'],
        ['SQLite transaction shape', 'الگوی تراکنش SQLite', 'BEGIN; UPDATE settings SET value = "demo" WHERE key = "mode"; COMMIT;', 'sqlite,sql,workflow'],
        ['Markdown link sample', 'نمونه پیوند Markdown', '[Example page](https://example.com) — use a descriptive label.', 'markdown,docs,reference'],
        ['Bug report card', 'قالب گزارش ایراد', 'Steps: 1) Open the demo page 2) Select a filter; Expected: matching cards; Actual: describe what appeared.', 'debug,template,workflow'],
    ],
    'Kitchen Lab' => [
        ['Overnight oat ratio', 'نسبت اوت شبانه', '1 part rolled oats + 1 part milk; chill overnight; add fruit before serving.', 'recipe,breakfast,ratio'],
        ['Lemon herb rice', 'برنج لیمویی و سبزی', 'Cook rice; fluff with lemon zest, chopped parsley, a little olive oil, and salt.', 'recipe,side-dish,quick-note'],
        ['Chickpea lunch bowl', 'کاسه ناهار نخود', 'Base: cooked chickpeas + cucumber + tomato; finish with yogurt sauce and toasted seeds.', 'recipe,lunch,vegetarian'],
        ['Cocoa date bites', 'توپک خرما و کاکائو', 'Blend soft dates, oats, cocoa, and a spoon of nut butter; roll and chill.', 'recipe,snack,no-bake'],
        ['Pancake base ratio', 'نسبت پایه پنکیک', '1 cup flour + 1 cup milk + 1 egg; rest briefly; cook small portions on a warm pan.', 'recipe,breakfast,ratio'],
        ['Cold brew reminder', 'یادداشت قهوه سرد', 'Use coarse coffee and cold water; steep in the fridge; strain and dilute to taste.', 'recipe,coffee,prep'],
        ['Quick tahini dressing', 'سس ارده فوری', 'Whisk tahini + lemon juice; add water slowly; season with garlic and salt.', 'recipe,sauce,quick-note'],
        ['Crisp oven potatoes', 'سیب‌زمینی تنوری ترد', 'Cut evenly; dry well; toss with oil and paprika; roast on a preheated tray until browned.', 'recipe,side-dish,oven'],
        ['Tomato egg skillet', 'تخم‌مرغ و گوجه در تابه', 'Soften chopped tomato with cumin; make small wells; add eggs and cook until set.', 'recipe,breakfast,one-pan'],
        ['Pasta water note', 'یادداشت آب پاستا', 'Salt the water; save a small cup before draining; add it gradually to help sauce cling.', 'recipe,pasta,quick-note'],
        ['Smoky spice mix', 'ترکیب ادویه دودی', 'Mix smoked paprika, cumin, garlic powder, black pepper, and a pinch of sugar.', 'recipe,spices,make-ahead'],
        ['Ginger tea blend', 'ترکیب چای زنجبیل', 'Steep sliced ginger with black tea; add lemon after brewing and sweeten if desired.', 'recipe,tea,drink'],
        ['Flexible soup base', 'پایه منعطف سوپ', 'Soften onion and carrot; add stock and any seasonal vegetables; simmer until tender.', 'recipe,soup,flexible'],
        ['Vinaigrette formula', 'فرمول سس سالاد', 'Whisk 3 parts olive oil with 1 part vinegar; add mustard, salt, and pepper.', 'recipe,salad,ratio'],
        ['Simple marinade plan', 'برنامه ساده مزه‌دار کردن', 'Combine yogurt, lemon, garlic, and spices; keep chilled; cook food fully before serving.', 'recipe,prep,food-safety'],
        ['Market checklist', 'فهرست خرید بازار', '[ ] Greens  [ ] Citrus  [ ] Beans  [ ] Grains  [ ] Yogurt  [ ] Fresh herbs', 'checklist,shopping,planning'],
        ['Leftover label', 'برچسب غذای باقی‌مانده', 'Dish: ____ ; Packed on: ____ ; Reheat until steaming; discard if storage time is uncertain.', 'checklist,food-safety,template'],
        ['Sunday prep rhythm', 'برنامه آماده‌سازی یکشنبه', 'Wash produce; cook one grain; prepare one sauce; portion snacks; label containers.', 'workflow,meal-prep,planning'],
        ['Flavor pairing notes', 'یادداشت ترکیب طعم‌ها', 'Bright: lemon + herbs; warm: cinnamon + orange; savory: tomato + basil; earthy: mushroom + thyme.', 'reference,flavor,idea'],
        ['Kitchen reset', 'مرتب‌سازی آشپزخانه', '[ ] Cool and store food  [ ] Wash tools  [ ] Wipe counters  [ ] Refill the tea tin', 'checklist,cleanup,workflow'],
    ],
    'Field Notes' => [
        ['Day hike pack list', 'فهرست کوله یک‌روزه', '[ ] Water  [ ] Snack  [ ] Light layer  [ ] Map  [ ] Charged phone  [ ] Small first-aid kit', 'travel,hiking,checklist'],
        ['Departure time buffer', 'حاشیه زمانی حرکت', 'Plan to arrive 20 minutes before the meeting point; add extra time for transit changes.', 'travel,planning,quick-note'],
        ['Layering reminder', 'یادآوری لایه‌های لباس', 'Start with a breathable base; add an insulating layer; keep a wind shell easy to reach.', 'travel,weather,reference'],
        ['Water break rhythm', 'فاصله استراحت برای آب', 'Take small regular sips; plan breaks around shade and route conditions; adjust for the day.', 'hiking,checklist,wellbeing'],
        ['Offline map plan', 'برنامه نقشه آفلاین', 'Download the route area on Wi-Fi; check that the saved map opens with mobile data off.', 'travel,maps,checklist'],
        ['Sample arrival note', 'یادداشت نمونه ورود', 'Stay: Example Inn; Check-in window: 15:00–18:00; Reservation code: DEMO-0000 (fake).', 'travel,safe-example,template'],
        ['Document backup routine', 'روش پشتیبان مدارک', 'Keep a photocopy separate from originals; store a second copy in an encrypted account you control.', 'travel,security,checklist'],
        ['Useful direction phrases', 'عبارت‌های راه‌یابی', 'Where is the station? / Is this the right platform? / Could you show it on the map?', 'travel,language,reference'],
        ['Turnaround rule', 'قاعده زمان بازگشت', 'Choose a turnaround time before setting out; return sooner if weather, pace, or daylight changes.', 'hiking,safety,planning'],
        ['Charging plan', 'برنامه شارژ وسایل', 'Charge phone and battery pack the night before; carry one short cable; enable low-power mode.', 'travel,gear,checklist'],
        ['Weather check points', 'زمان‌های بررسی هوا', 'Check the forecast the evening before and again before departure; note wind and rain, not only temperature.', 'weather,travel,workflow'],
        ['Photo file naming', 'نام‌گذاری عکس‌ها', 'YYYY-MM-DD_place_sequence.jpg — example: 2026-05-18-coast-001.jpg', 'photos,organization,template'],
        ['First-aid pouch audit', 'بازبینی کیف کمک‌های اولیه', '[ ] Check expiry dates  [ ] Replace used items  [ ] Add blister care  [ ] Keep it dry', 'hiking,checklist,gear'],
        ['Picnic plan', 'برنامه پیک‌نیک', 'Pack sturdy fruit, sandwiches, napkins, water, and a bag for every wrapper; leave the spot clean.', 'travel,food,outdoors'],
        ['Share a route safely', 'اشتراک امن مسیر', 'Send the route and expected return time to a trusted person; use a fictional contact in this demo.', 'hiking,safety,safe-example'],
        ['Packing cube labels', 'برچسب کیسه‌های سفر', 'TOPS / WARM LAYER / SLEEP / WASH KIT — keep the first-night items near the zipper.', 'travel,packing,organization'],
        ['Connection buffer', 'زمان حاشیه برای تعویض', 'For a transfer, check terminal distance and boarding time; keep essentials in the day bag.', 'travel,airport,planning'],
        ['Transit card checklist', 'فهرست کارت حمل‌ونقل', '[ ] Check fare rules  [ ] Add a small balance  [ ] Save the route map  [ ] Keep a backup payment method', 'travel,city,checklist'],
        ['Night walk basics', 'نکات پیاده‌روی شبانه', 'Choose a familiar lit route; tell someone the plan; carry a light and keep the phone charged.', 'safety,outdoors,checklist'],
        ['Return trip log', 'گزارش مسیر برگشت', 'Route: ____ ; Best stop: ____ ; What to pack next time: ____ ; Total walking time: ____', 'travel,journal,template'],
    ],
    'Studio Desk' => [
        ['Clean microphone chain', 'زنجیره ساده میکروفون', 'Mic → interface → recorder; set peaks around -12 dBFS; record a short test before the take.', 'audio,workflow,reference'],
        ['Voice warm-up timer', 'زمان‌بندی گرم‌کردن صدا', '2 min relaxed breathing; 2 min humming; 2 min clear consonants; stop if anything feels strained.', 'audio,voice,routine'],
        ['Soft portrait lighting', 'نور نرم پرتره', 'Place the key light slightly above eye level; bounce fill from a white card; keep the background simple.', 'photo,lighting,setup'],
        ['Starting camera settings', 'تنظیمات شروع دوربین', 'Still subject: try 1/125 s; moving subject: raise shutter speed; check focus and histogram after a test.', 'photo,reference,experiment'],
        ['Export sizes', 'اندازه خروجی تصویر', 'Web preview: 1600 px long edge, JPEG quality 82; archive: keep the original RAW or lossless master.', 'photo,export,reference'],
        ['Session file names', 'نام‌گذاری فایل جلسه', 'project_YYYYMMDD_take## — example: paperboats_20260518_take03.wav', 'audio,files,organization'],
        ['Session backup steps', 'مراحل پشتیبان جلسه', '[ ] Save project  [ ] Copy audio and project file  [ ] Verify copied file opens  [ ] Keep one separate backup', 'audio,backup,checklist'],
        ['Four-bar MIDI sketch', 'طرح MIDI چهار میزانی', 'Kick on 1 and 3; soft snare on 2 and 4; vary one hi-hat accent every second bar.', 'music,midi,idea'],
        ['Room tone capture', 'ضبط صدای محیط', 'Record 30 seconds of silence before the scene; note room, mic position, and appliance noise.', 'audio,recording,workflow'],
        ['Muted color palette', 'پالت رنگ آرام', 'Slate blue #596779; warm paper #E5DCCB; pine #61786B; use the brightest tone sparingly.', 'design,color,reference'],
        ['Desk reset', 'مرتب‌سازی میز کار', '[ ] Coil cables  [ ] Clear the lens  [ ] Return adapters  [ ] Leave one clear writing area', 'studio,cleanup,checklist'],
        ['Headphone translation check', 'بررسی صدای هدفون', 'Listen quietly on headphones, then check once on small speakers; note changes rather than chasing loudness.', 'audio,mix,workflow'],
        ['Simple video slate', 'کلاکت ساده ویدئو', 'Project: ____ ; Scene: ____ ; Take: ____ ; Frame rate: ____ ; Audio recorder: ____', 'video,template,workflow'],
        ['Project folder layout', 'ساختار پوشه پروژه', 'project/ 01_source/ 02_audio/ 03_edits/ 04_exports/ 05_notes/', 'files,organization,template'],
        ['Keyboard shortcut card', 'کارت میانبر صفحه‌کلید', 'Undo: Ctrl+Z; Save: Ctrl+S; Duplicate: Ctrl+D; verify app-specific shortcuts before a live session.', 'workflow,reference,quick-note'],
        ['Podcast opening shape', 'الگوی شروع پادکست', 'One-sentence hook → show name → what listeners will learn → first question.', 'audio,writing,template'],
        ['Reference board prompt', 'راهنمای تابلوی مرجع', 'Collect 6 images: two for texture, two for light, one for color, one that breaks the pattern.', 'design,inspiration,exercise'],
        ['Portrait crop guide', 'راهنمای برش پرتره', 'Leave a little space above the head; avoid joints at the frame edge; make two crops before choosing.', 'photo,composition,reference'],
        ['Render checklist', 'فهرست بررسی خروجی', '[ ] Correct frame size  [ ] Audio attached  [ ] First and last frames checked  [ ] Export plays fully', 'video,export,checklist'],
        ['One-minute sound prompt', 'ایده صدای یک‌دقیقه‌ای', 'Build a one-minute soundscape from paper, water, keys, and a quiet room; label all recordings as demo.', 'audio,creative-prompt,experiment'],
    ],
    'Story Forge' => [
        ['Character contradiction', 'تناقض شخصیت', 'A meticulous clockmaker is always late to the one appointment that matters. Why?', 'writing,character,prompt'],
        ['Map a place by sound', 'نقشه‌کشی مکان با صدا', 'Describe a street using only three sounds heard at dawn, noon, and midnight.', 'writing,setting,exercise'],
        ['Opening scene constraint', 'محدودیت صحنه آغازین', 'Begin with a door already open. Do not explain who opened it until the final paragraph.', 'writing,scene,prompt'],
        ['The object that returns', 'شیئی که بازمی‌گردد', 'Choose a small object that appears in three unrelated places; let its meaning change each time.', 'writing,symbol,idea'],
        ['One rule of magic', 'یک قانون جادو', 'A spell can change one memory, but the caster must give up a different memory of equal importance.', 'writing,worldbuilding,prompt'],
        ['Rumor generator', 'سازنده شایعه', 'Truth: the lighthouse is automated. Rumor: it flashes only when someone lies nearby.', 'writing,mystery,idea'],
        ['Dialogue without names', 'گفت‌وگو بدون اسم', 'Write 8 lines of dialogue. Each speaker wants a different thing, but neither says it directly.', 'writing,dialogue,exercise'],
        ['Five-minute scene sprint', 'نوشتن سریع صحنه', 'Timer: 5 minutes. Place: a quiet train car. Change: one passenger recognizes the luggage, not its owner.', 'writing,routine,prompt'],
        ['Side character secret', 'راز شخصیت فرعی', 'Give a helpful stranger a harmless secret that complicates the hero’s plan but reveals kindness.', 'writing,character,idea'],
        ['Reverse the expected clue', 'وارونه‌کردن سرنخ', 'The muddy footprint is not evidence of entry; it proves someone left before the rain began.', 'writing,mystery,plot'],
        ['Working title sparks', 'جرقه‌های عنوان موقت', 'The Borrowed Weather; A Map of Small Detours; The Last Quiet Platform.', 'writing,titles,brainstorm'],
        ['Fictional map legend', 'راهنمای نقشه خیالی', 'Blue squares = closed wells; red thread = old boundary; empty circles = places no one remembers.', 'writing,worldbuilding,reference'],
        ['Fair mystery clue', 'سرنخ منصفانه معما', 'Plant the clue early in an ordinary object; show it twice before the reveal; never hide key facts from the reader.', 'writing,mystery,structure'],
        ['Folktale seed', 'هسته افسانه محلی', 'Every winter, a village leaves one window lit for a traveler who may have arrived a hundred years ago.', 'writing,folklore,prompt'],
        ['Conflict ladder', 'نردبان کشمکش', 'Need: return a borrowed book; obstacle: the library moved; deeper obstacle: the catalog lists the borrower as missing.', 'writing,plot,outline'],
        ['Observe a waiting room', 'مشاهده اتاق انتظار', 'Invent three fictional details from the room: a repeated gesture, a strange label, and an empty chair.', 'writing,observation,exercise'],
        ['Tiny poem structure', 'ساختار شعر کوتاه', 'Line 1: a concrete object; line 2: a sound; line 3: a small change in light.', 'writing,poetry,exercise'],
        ['Alternate history switch', 'نقطه تغییر تاریخ', 'What if public clocks stopped for one hour every year, and nobody agreed on which hour was missing?', 'writing,alternate-history,prompt'],
        ['Ending image', 'تصویر پایانی', 'End on an image of a repaired umbrella drying indoors, though the forecast promises clear skies.', 'writing,ending,idea'],
        ['Revision pass', 'مرحله بازنویسی', '[ ] Mark repeated words  [ ] Check each scene goal  [ ] Cut one explanation  [ ] Read dialogue aloud', 'writing,revision,checklist'],
    ],
];

$demoCounts = [
    'Code Lab' => 7,
    'Kitchen Lab' => 13,
    'Field Notes' => 9,
    'Studio Desk' => 15,
    'Story Forge' => 11,
];
foreach ($demoCounts as $name => $count) {
    if (!isset($demoCategories[$name]) || $count < 1 || $count > count($demoCategories[$name])) {
        throw new RuntimeException("The demo count is invalid for category: {$name}");
    }
}

$pdo = vault_db();
$domainTagByCategory = [
    'Code Lab' => 'code',
    'Kitchen Lab' => 'food',
    'Field Notes' => 'travel',
    'Studio Desk' => 'studio',
    'Story Forge' => 'writing',
];
$compactHints = ['checklist', 'reference', 'workflow', 'recipe', 'prompt', 'idea'];
$findCategory = $pdo->prepare('SELECT id FROM cats WHERE name = :name');
$addCategory = $pdo->prepare('INSERT INTO cats (name, created_at, sort_order) VALUES (:name, :created_at, :sort_order)');
$findTag = $pdo->prepare('SELECT id FROM tags WHERE name = :name');
$addTag = $pdo->prepare('INSERT INTO tags (name, created_at) VALUES (:name, :created_at)');
$findContent = $pdo->prepare('SELECT id FROM contents WHERE cat_id = :cat_id AND title_en = :title_en');
$deleteContent = $pdo->prepare('DELETE FROM contents WHERE cat_id = :cat_id AND title_en = :title_en');
$addContent = $pdo->prepare(
    'INSERT INTO contents (
        cat_id, title_en, title_fa, body_enc, is_compressed,
        explanation_enc, explanation_is_compressed, created_at, updated_at
    ) VALUES (
        :cat_id, :title_en, :title_fa, :body_enc, :is_compressed,
        :explanation_enc, :explanation_is_compressed, :created_at, :updated_at
    )'
);
$clearContentTags = $pdo->prepare('DELETE FROM content_tags WHERE content_id = :content_id');
$linkTag = $pdo->prepare('INSERT OR IGNORE INTO content_tags (content_id, tag_id) VALUES (:content_id, :tag_id)');
$now = gmdate('c');
$addedCategories = 0;
$addedItems = 0;
$removedItems = 0;

$pdo->beginTransaction();
try {
    $renameCategory = $pdo->prepare('UPDATE cats SET name = :new_name WHERE name = :old_name');
    foreach ([
        'Demo: Code Lab' => 'Code Lab',
        'Demo: Kitchen Lab' => 'Kitchen Lab',
        'Demo: Field Notes' => 'Field Notes',
        'Demo: Studio Desk' => 'Studio Desk',
        'Demo: Story Forge' => 'Story Forge',
    ] as $oldName => $newName) {
        $renameCategory->execute([':new_name' => $newName, ':old_name' => $oldName]);
    }

    $nextSortOrder = (int) $pdo->query('SELECT COALESCE(MAX(sort_order), -1) + 1 FROM cats')->fetchColumn();

    foreach ($demoCategories as $categoryName => $items) {
        $findCategory->execute([':name' => $categoryName]);
        $categoryId = $findCategory->fetchColumn();

        if ($categoryId === false) {
            $addCategory->execute([
                ':name' => $categoryName,
                ':created_at' => $now,
                ':sort_order' => $nextSortOrder++,
            ]);
            $categoryId = (int) $pdo->lastInsertId();
            $addedCategories++;
        } else {
            $categoryId = (int) $categoryId;
        }

        foreach (array_slice($items, $demoCounts[$categoryName]) as [$titleLtr]) {
            $deleteContent->execute([':cat_id' => $categoryId, ':title_en' => $titleLtr]);
            $removedItems += $deleteContent->rowCount();
        }

        foreach (array_slice($items, 0, $demoCounts[$categoryName]) as [$titleLtr, $titleRtl, $body, $tagList]) {
            $findContent->execute([':cat_id' => $categoryId, ':title_en' => $titleLtr]);
            $contentId = $findContent->fetchColumn();

            if ($contentId === false) {
                $explanation = 'نمونهٔ ساختگی برای نمایش بخش «' . $titleRtl . '» است و هیچ رمز یا اطلاعات واقعی ندارد.';
                [$bodyEncrypted, $bodyCompressed] = vault_encrypt($body);
                [$explanationEncrypted, $explanationCompressed] = vault_encrypt($explanation);
                $addContent->execute([
                    ':cat_id' => $categoryId,
                    ':title_en' => $titleLtr,
                    ':title_fa' => $titleRtl,
                    ':body_enc' => $bodyEncrypted,
                    ':is_compressed' => $bodyCompressed,
                    ':explanation_enc' => $explanationEncrypted,
                    ':explanation_is_compressed' => $explanationCompressed,
                    ':created_at' => $now,
                    ':updated_at' => $now,
                ]);
                $contentId = (int) $pdo->lastInsertId();
                $addedItems++;
            } else {
                $contentId = (int) $contentId;
            }

            $clearContentTags->execute([':content_id' => $contentId]);
            $tagNames = ['demo', $domainTagByCategory[$categoryName]];
            foreach ($compactHints as $hint) {
                if (str_contains($tagList, $hint)) {
                    $tagNames[] = $hint === 'prompt' || $hint === 'idea' ? 'ideas' : $hint;
                    break;
                }
            }

            foreach (array_unique($tagNames) as $tagName) {
                if ($tagName === '') {
                    continue;
                }

                $findTag->execute([':name' => $tagName]);
                $tagId = $findTag->fetchColumn();
                if ($tagId === false) {
                    $addTag->execute([':name' => $tagName, ':created_at' => $now]);
                    $tagId = (int) $pdo->lastInsertId();
                } else {
                    $tagId = (int) $tagId;
                }

                $linkTag->execute([':content_id' => $contentId, ':tag_id' => $tagId]);
            }
        }
    }

    $pdo->exec('DELETE FROM tags WHERE NOT EXISTS (SELECT 1 FROM content_tags WHERE content_tags.tag_id = tags.id)');

    $pdo->commit();
} catch (Throwable $error) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    throw $error;
}

echo "Added {$addedCategories} demo categories and {$addedItems} items; removed {$removedItems} extra demo items.\n";
