<?php
/* What the admin panel can edit, section by section, in page order.
   Field types: line, text, rich (allows *serif* and [link](target)), image, icon, service, digits, url, email,
   strings (one per line), list (repeating group). A list with 'fixed' keeps its length because the
   animation is built for that many items; other lists can grow and shrink up to 'max'. */
declare(strict_types=1);

const RICH_HELP = 'Wrap one word in *stars* for the pink serif highlight. Links: [text](https://…), [text](#section), [text](whatsapp) or [text](email).';
const ICONS = ['pin' => 'Map pin', 'code' => 'Code', 'cap' => 'Graduation cap', 'laptop' => 'Laptop', 'clipboard' => 'Clipboard',
    'clock' => 'Clock', 'chat' => 'Chat', 'mail' => 'Mail', 'user' => 'Person', 'layers' => 'Layers', 'route' => 'Route', 'share' => 'Share'];
const SERVICE_IDS = ['product' => 'Product (orange)', 'web' => 'Web (blue)', 'mobile' => 'Mobile (green)', 'seo' => 'SEO (yellow)',
    'ai' => 'AI (purple)', 'est' => 'Estimating (mint)'];

function schema(): array
{
    return [
        'meta' => ['Search and sharing', 'How the site appears in Google and when a link is shared.', [
            ['title', 'Browser tab title', 'line', 'max' => 70],
            ['description', 'Search description', 'text', 'max' => 300, 'help' => 'Shown under the title in Google. About 150–160 characters reads best.'],
            ['og_title', 'Share title', 'line', 'max' => 100],
            ['og_description', 'Share description', 'text', 'max' => 200],
            ['og_image', 'Share image', 'image', 'help' => 'Best at 1200 × 630.'],
            ['og_image_alt', 'Share image description', 'line'],
            ['twitter', 'X handle', 'line', 'max' => 40, 'help' => 'With the @, for example @official__lewa.'],
        ]],
        'contact' => ['Contact and socials', 'Used by every WhatsApp button, the email button and the social links.', [
            ['whatsapp', 'WhatsApp number', 'digits', 'help' => 'Country code and number, digits only, for example 2349132223179.'],
            ['whatsapp_display', 'WhatsApp number as shown', 'line'],
            ['email', 'Email', 'email'],
            ['socials', 'Social links', 'list', 'max' => 8, 'item' => 'name', 'help' => 'Leave the link empty to hide one.', 'fields' => [
                ['name', 'Name', 'line', 'max' => 30], ['url', 'Link', 'url'], ['handle', 'Handle', 'line', 'max' => 40]]],
        ]],
        'nav' => ['Top menu', '', [
            ['cta', 'Button text', 'line', 'max' => 30],
        ]],
        'hero' => ['Hero', 'The opening scroll: the phone and laptop with four chapters.', [
            ['title', 'Headline', 'rich', 'max' => 120, 'help' => RICH_HELP],
            ['sub', 'Intro', 'text', 'max' => 400],
            ['hint', 'Scroll hint', 'line', 'max' => 40],
            ['phone_image', 'Phone screenshot', 'image', 'help' => 'A tall full-page phone screenshot; it scrolls inside the phone.'],
            ['laptop_image', 'Laptop screenshot', 'image', 'help' => 'A desktop screenshot, about 16 × 10.'],
            ['chapter_label', 'Chapter label', 'line', 'max' => 60, 'help' => 'Shown as “1 of 4, …”.'],
            ['chapters', 'Chapters', 'list', 'fixed' => true, 'item' => 'title', 'fields' => [
                ['service', 'Colour', 'service'], ['title', 'Title', 'line', 'max' => 40], ['text', 'Text', 'text', 'max' => 260]]],
            ['finale_title', 'Closing headline', 'rich', 'max' => 120, 'help' => RICH_HELP],
            ['finale_text', 'Closing line', 'rich', 'max' => 260, 'help' => RICH_HELP],
        ]],
        'statement' => ['Statement', 'The yellow band where the words light up as you read.', [
            ['text', 'Statement', 'text', 'max' => 700],
        ]],
        'estimating' => ['Estimating', 'The floor plan that sketches itself. Line items are a sample job: typical items and sample quantities, no prices.', [
            ['title', 'Headline', 'rich', 'max' => 100, 'help' => RICH_HELP],
            ['sub', 'Intro', 'text', 'max' => 300],
            ['steps', 'Steps', 'list', 'fixed' => true, 'item' => 'title', 'fields' => [
                ['title', 'Step', 'line', 'max' => 30], ['text', 'Text', 'text', 'max' => 260], ['tools', 'Tools line', 'line', 'max' => 80]]],
            ['losses', 'Loss types', 'list', 'fixed' => true, 'item' => 'name', 'help' => 'The floor-plan marks for each loss type are drawn in code; names and line items are yours.', 'fields' => [
                ['name', 'Tab name', 'line', 'max' => 30],
                ['items', 'Line items', 'list', 'max' => 9, 'item' => 'text', 'fields' => [
                    ['text', 'Item', 'line', 'max' => 70], ['qty', 'Sample quantity', 'line', 'max' => 20]]]]],
        ]],
        'restoration' => ['Disciplines and tools', 'The light section with six discipline cards and the tool chips.', [
            ['title', 'Headline', 'rich', 'max' => 100, 'help' => RICH_HELP],
            ['lead', 'Intro', 'text', 'max' => 400],
            ['disciplines', 'Disciplines', 'list', 'fixed' => true, 'item' => 'name', 'fields' => [
                ['name', 'Name', 'line', 'max' => 40], ['text', 'Text', 'text', 'max' => 220]]],
            ['tools_title', 'Tools heading', 'line', 'max' => 60],
            ['tools', 'Tools', 'strings', 'max' => 20, 'help' => 'One per line.'],
            ['consult', 'Consulting line', 'text', 'max' => 300],
        ]],
        'meet' => ['Where the two meet', 'The mint band: software for restoration companies.', [
            ['title', 'Headline', 'rich', 'max' => 100, 'help' => RICH_HELP],
            ['lead', 'Intro', 'text', 'max' => 300],
            ['cards', 'Cards', 'list', 'fixed' => true, 'item' => 'title', 'fields' => [
                ['service', 'Colour', 'service'], ['tag', 'Tag', 'line', 'max' => 30], ['title', 'Title', 'line', 'max' => 40], ['text', 'Text', 'text', 'max' => 200]]],
            ['cta', 'Button text', 'line', 'max' => 50],
        ]],
        'services' => ['Services', 'The sideways reel. Each service keeps its drawing and colour.', [
            ['title', 'Headline', 'rich', 'max' => 80],
            ['sub', 'Intro', 'line', 'max' => 140, 'help' => 'A “ + ” in the text shows as the plus button.'],
            ['items', 'Services', 'list', 'fixed' => true, 'item' => 'name', 'fields' => [
                ['name', 'Name', 'line', 'max' => 40], ['text', 'Description', 'text', 'max' => 260],
                ['fit', 'Who it suits', 'line', 'max' => 100], ['phrase', 'Phrase in the WhatsApp message', 'line', 'max' => 50, 'help' => '“I need help with …”']]],
        ]],
        'builder' => ['Project builder', 'The three choices that write a WhatsApp message. Each sent brief is also saved under Leads.', [
            ['title', 'Headline', 'rich', 'max' => 80],
            ['lead', 'Intro', 'text', 'max' => 300],
            ['stages', '“Where is it today?” options', 'list', 'max' => 6, 'item' => 'title', 'fields' => [
                ['title', 'Option', 'line', 'max' => 40], ['small', 'Detail', 'line', 'max' => 60]]],
            ['when', '“When would you like to start?” options', 'list', 'max' => 6, 'item' => 'title', 'fields' => [
                ['title', 'Option', 'line', 'max' => 40], ['small', 'Detail', 'line', 'max' => 60]]],
            ['greeting', 'Message opening line', 'line', 'max' => 80],
        ]],
        'ask' => ['Assistant', 'The scripted chat in the phone. It matches keywords; nothing is sent anywhere.', [
            ['title', 'Headline', 'rich', 'max' => 80],
            ['lead', 'Intro', 'text', 'max' => 300],
            ['fine', 'Small print', 'line', 'max' => 120],
            ['name', 'Assistant name', 'line', 'max' => 40],
            ['greeting', 'First message', 'text', 'max' => 300],
            ['suggestions', 'Suggested questions', 'strings', 'max' => 8, 'help' => 'One per line.'],
            ['replies', 'Answers', 'list', 'max' => 30, 'item' => 'keys', 'help' => 'Checked top to bottom; the first answer whose keywords match is used.', 'fields' => [
                ['keys', 'Keywords', 'line', 'max' => 300, 'help' => 'Comma-separated. End a word with * to match any ending (estimat* matches estimate, estimating).'],
                ['text', 'Answer', 'text', 'max' => 500, 'help' => '{time} and {diff} fill in Lagos time.'],
                ['link', 'Link text', 'line', 'max' => 50, 'help' => 'Optional.'],
                ['href', 'Link target', 'line', 'max' => 200, 'help' => 'whatsapp, #section or https://…']]],
            ['fallback', 'When nothing matches', 'text', 'max' => 300],
            ['fallback_link', 'Fallback WhatsApp link text', 'line', 'max' => 50],
        ]],
        'process' => ['Process', 'The line that draws itself through five steps.', [
            ['title', 'Headline', 'rich', 'max' => 80],
            ['steps', 'Steps', 'list', 'fixed' => true, 'item' => 'title', 'fields' => [
                ['title', 'Step', 'line', 'max' => 20], ['text', 'Text', 'text', 'max' => 200]]],
        ]],
        'about' => ['About', 'Your photo, story and facts.', [
            ['title', 'Headline', 'rich', 'max' => 60],
            ['photo', 'Photo', 'image', 'help' => 'Portrait, cropped to 4 × 5 on the page.'],
            ['photo_alt', 'Photo description', 'line', 'max' => 120],
            ['lead', 'Story', 'rich', 'max' => 900, 'help' => RICH_HELP],
            ['note', 'Second line', 'rich', 'max' => 300],
            ['facts', 'Facts', 'list', 'max' => 12, 'item' => 'label', 'fields' => [
                ['icon', 'Icon', 'icon'], ['label', 'Label', 'line', 'max' => 30], ['value', 'Value', 'rich', 'max' => 300, 'help' => RICH_HELP]]],
        ]],
        'close' => ['Closing', 'The pink “Let’s build it.” band.', [
            ['title', 'Big headline', 'line', 'max' => 30, 'help' => 'Fitted to the full width, so keep it short.'],
            ['lead', 'Text', 'text', 'max' => 300],
            ['whatsapp_label', 'WhatsApp button', 'line', 'max' => 40],
            ['share_label', 'Share button', 'line', 'max' => 30],
        ]],
        'thanks' => ['Thank-you letters', 'The falling letters at the very end.', [
            ['hint', 'Hint', 'line', 'max' => 100],
        ]],
        'footer' => ['Footer', '', [
            ['text', 'Footer line', 'line', 'max' => 100, 'help' => 'Shown after “© year”.'],
        ]],
    ];
}

/** Normalise a field definition [key, label, type, ...options] into an array. */
function fdef(array $f): array
{
    return ['k' => $f[0], 'label' => $f[1], 'type' => $f[2]] + array_slice($f, 3, null, true);
}

/** Clean one submitted value against its field; $old is the current value (kept for ids and fixed lists). */
function clean_field(array $f, $in, $old)
{
    $f = fdef($f);
    $max = $f['max'] ?? 1000;
    $str = function ($v, int $max): string {
        $v = is_string($v) ? $v : '';
        $v = str_replace(["\r\n", "\r"], "\n", $v);
        $v = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $v) ?? '';
        return mb_substr(trim($v), 0, $max);
    };
    switch ($f['type']) {
        case 'line':
            return preg_replace('/\s*\n\s*/', ' ', $str($in, $max));
        case 'text':
        case 'rich':
            return $str($in, $max);
        case 'digits':
            return substr(preg_replace('/\D/', '', is_string($in) ? $in : ''), 0, 16);
        case 'email':
            $v = $str($in, 120);
            return ($v === '' || filter_var($v, FILTER_VALIDATE_EMAIL)) ? $v : (string) $old;
        case 'url':
            $v = $str($in, 300);
            return ($v === '' || preg_match('~^https?://[^\s<>"]+$~i', $v)) ? $v : (string) $old;
        case 'image':
            $v = is_string($in) ? $in : '';
            return in_array($v, media_list(), true) ? $v : (string) $old;
        case 'icon':
            return array_key_exists($in, ICONS) ? $in : ($old ?: 'pin');
        case 'service':
            return array_key_exists($in, SERVICE_IDS) ? $in : ($old ?: 'web');
        case 'strings':
            $lines = array_values(array_filter(array_map(fn ($l) => $str($l, 120), explode("\n", is_string($in) ? $in : ''))));
            return array_slice($lines, 0, $f['max'] ?? 30);
        case 'list':
            $old = is_array($old) ? array_values($old) : [];
            $rows = is_array($in) ? array_values($in) : [];
            if (!empty($f['fixed'])) $rows = array_slice(array_pad($rows, count($old), []), 0, count($old));
            else $rows = array_slice($rows, 0, $f['max'] ?? 50);
            $out = [];
            foreach ($rows as $i => $row) {
                $row = is_array($row) ? $row : [];
                $prev = is_array($old[$i] ?? null) ? $old[$i] : [];
                $item = !empty($f['fixed']) ? $prev : [];
                foreach ($f['fields'] as $sub) {
                    $sd = fdef($sub);
                    $item[$sd['k']] = clean_field($sub, $row[$sd['k']] ?? null, $prev[$sd['k']] ?? null);
                }
                $out[] = $item;
            }
            return $out;
    }
    return $old;
}
