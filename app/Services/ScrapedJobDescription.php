<?php

namespace App\Services;

/**
 * Tidies a job description that arrives from the job scraper, so it reads
 * like a job typed in the dashboard. The scraper sends whatever it finds;
 * the structure is rebuilt here from the text itself.
 *
 * - Bullets left in flattened text ("Duties: • Do this. • Do that.") become
 *   a list again, and a short "Heading:" before them its own line.
 * - Text flattened with no markers at all ("... day one. What You Will Do
 *   You will build ... Design, build and maintain ... .") is read sentence
 *   by sentence: a short title-like phrase that runs straight into a new
 *   sentence is a heading, a run of short point-like sentences is a list,
 *   and ordinary sentences ("You will ...", "We ...") stay paragraphs.
 * - Plain text with line breaks becomes paragraphs and lists.
 * - HTML is kept to a few safe tags, because the job page prints the
 *   description as HTML. Lines under a heading that are only separated by
 *   <br> become a list, and Cloudflare-hidden emails ("[email protected]")
 *   are decoded back to the real address.
 *
 * This is reading text, not knowing it: some headings will be missed and an
 * occasional sentence may land in the wrong place, but the result is never
 * worse than one long paragraph. The same input always gives the same
 * output, and formatting a result again changes nothing, so a job's
 * duplicate fingerprint stays comparable with later copies of the listing.
 */
class ScrapedJobDescription
{
    /** Kept as they are (attributes removed, except a safe href on links). */
    private const KEEP = ['p', 'br', 'ul', 'ol', 'li', 'strong', 'b', 'em', 'i', 'u', 'h2', 'h3', 'h4', 'h5', 'h6', 'a', 'blockquote'];

    /** Removed together with everything inside them. */
    private const DROP = ['script', 'style', 'iframe', 'frame', 'object', 'embed', 'form', 'input', 'button', 'select', 'textarea', 'noscript', 'svg', 'canvas', 'video', 'audio', 'img', 'picture', 'link', 'meta', 'head', 'title', 'template'];

    /** Bullet characters scrapers leave in flattened text. */
    private const BULLET = '[•●▪◦‣∙]';

    /** A line that starts a list item, with the marker it starts with. */
    private const ITEM_LINE = '/^\s*(?:(\d{1,2})[.)]|[•●▪◦‣∙·\-*✓✔➤►▶➢])\s+(.*)$/u';

    /** Flattened text shorter than this is left as one paragraph. */
    private const PROSE_MIN = 300;

    /** Headings that are a single word. */
    private const ONE_WORD_HEADINGS = [
        'requirements', 'responsibilities', 'qualifications', 'qualification', 'benefits', 'perks', 'skills',
        'overview', 'summary', 'duties', 'eligibility', 'compensation', 'role', 'description', 'location',
        'education', 'experience', 'salary', 'responsibility', 'requirement', 'criteria', 'about',
    ];

    /** Headings of several words that do not look like titles ("Nice to have"). */
    private const PHRASE_HEADINGS = [
        'the role', 'about the role', 'about the job', 'about the company', 'about us', 'about you', 'nice to have',
        'good to have', 'must have', 'key responsibilities', 'main responsibilities', 'job responsibilities',
        'job requirements', 'job description', 'job summary', 'job details', 'role overview', 'how to apply',
        'what we offer', 'who we are', 'who you are', 'why join us', 'our offer', 'your profile', 'your tasks',
        'required skills', 'preferred skills', 'preferred qualifications', 'additional information',
    ];

    /** Multi-word headings found even in the middle of a run of text. */
    private const MID_HEADING = '/(?<=\s)(What (?:You|We)(?:[\'’]ll| Will| Would| Are)?(?: \p{Lu}[\p{L}\'’]*){1,2}|Why (?:Join )?\p{Lu}[\p{L}]+|Nice [Tt]o [Hh]ave|Who (?:You|We) Are|About (?:Us|You|[Tt]he (?:Role|Company|Job))|How [Tt]o Apply|Key Responsibilities)(?=\s+[\p{Lu}\d][^\s]*\s+[\p{Ll}\d])/u';

    /**
     * A capitalised run starting with one of these is the start of a point
     * ("Familiarity with Linux ...", "Drive Site Reliability ..."), not a
     * title. Known headings are not affected.
     */
    private const POINT_OPENINGS = [
        'familiarity', 'experience', 'knowledge', 'proficiency', 'understanding', 'ability', 'strong', 'excellent',
        'good', 'proven', 'deep', 'solid', 'hands-on', 'minimum', 'basic', 'working', 'previous', 'prior', 'fluency',
        'background', 'expertise', 'design', 'develop', 'manage', 'deploy', 'support', 'assist', 'lead', 'package',
        'work', 'implement', 'drive', 'collaborate', 'build', 'create', 'maintain', 'ensure', 'prepare', 'conduct',
        'handle', 'coordinate', 'identify', 'plan', 'review', 'monitor', 'provide', 'own', 'write', 'test', 'use',
        'communicate', 'oversee', 'track', 'perform', 'deliver', 'analyze', 'analyse', 'optimize', 'optimise',
    ];

    /** Words a heading does not end with. */
    private const SMALL_WORDS = ['and', 'or', 'of', 'the', 'a', 'an', 'to', 'in', 'for', 'with', 'at', 'on', 'by', 'from', 'as', 'is', 'are', 'be', 'our', 'your'];

    /** A sentence starting with one of these is ordinary prose, not a point. */
    private const PROSE_STARTS = [
        'you', "you'll", "you're", 'we', "we'll", "we're", 'our', 'ours', 'the', 'this', 'that', 'these', 'those',
        'it', "it's", 'its', 'they', 'their', 'there', 'here', 'i', 'he', 'she', 'if', 'as', 'in', 'at', 'for',
        'from', 'with', 'when', 'while', 'whether', 'join', 'please', 'none', 'each', 'every', 'all', 'so', 'but',
        'and', 'also', 'however', 'additionally', 'moreover', 'ideally', 'candidates', 'applicants', 'interested',
        'successful', 'apply', 'send', 'email', 'contact', 'note',
    ];

    /** A dot after these does not end a sentence. */
    private const ABBREVIATIONS = ['e.g', 'i.e', 'eg', 'ie', 'etc', 'mr', 'mrs', 'ms', 'dr', 'no', 'vs', 'jr', 'sr', 'st', 'ltd', 'pvt', 'co', 'inc', 'approx', 'dept', 'govt', 'min', 'max', 'sec', 'rs', 'pkr', 'jan', 'feb', 'mar', 'apr', 'jun', 'jul', 'aug', 'sep', 'sept', 'oct', 'nov', 'dec'];

    public static function format(string $raw): string
    {
        $raw = trim(str_replace(["\r\n", "\r"], "\n", $raw));

        if ($raw === '') {
            return '';
        }

        $html = preg_match('/<\/?[a-z][a-z0-9]*[\s>\/]/i', $raw)
            ? self::fromHtml($raw)
            : self::fromText(e($raw));

        if (trim(strip_tags($html)) === '') {
            // nothing readable survived (only scripts, images, ...)
            return '<p>'.e(trim(preg_replace('/\s+/u', ' ', strip_tags($raw)))).'</p>';
        }

        return $html;
    }

    // ─────────────────────────────────────────────────────────────────
    // Plain text
    // ─────────────────────────────────────────────────────────────────

    /**
     * Plain text (already escaped). Blank lines end a paragraph, bullet or
     * numbered lines make a list, a short line ending in ":" is a heading.
     * Text with no line breaks at all is read as flattened text.
     */
    private static function fromText(string $text): string
    {
        if (! str_contains($text, "\n")) {
            return self::splitInline($text);
        }

        $out = '';
        $paragraph = [];
        $list = null;   // 'ul' or 'ol' while a list is open

        $closeParagraph = function () use (&$out, &$paragraph) {
            if ($paragraph) {
                $out .= '<p>'.implode('<br>', $paragraph).'</p>';
                $paragraph = [];
            }
        };
        $closeList = function () use (&$out, &$list) {
            if ($list) {
                $out .= "</{$list}>";
                $list = null;
            }
        };

        foreach (explode("\n", $text) as $line) {
            $line = trim(preg_replace('/[ \t\x{00A0}]+/u', ' ', $line));

            if ($line === '') {
                $closeParagraph();
                $closeList();

                continue;
            }

            if (preg_match(self::ITEM_LINE, $line, $m) && trim($m[2]) !== '') {
                $closeParagraph();
                $type = $m[1] !== '' ? 'ol' : 'ul';
                if ($list !== $type) {
                    $closeList();
                    $out .= "<{$type}>";
                    $list = $type;
                }
                $out .= '<li>'.trim($m[2]).'</li>';

                continue;
            }

            $closeList();

            if (self::isHeading($line)) {
                $closeParagraph();
                $out .= '<p><strong>'.$line.'</strong></p>';

                continue;
            }

            $paragraph[] = $line;
        }

        $closeParagraph();
        $closeList();

        return $out;
    }

    // ─────────────────────────────────────────────────────────────────
    // Flattened text
    // ─────────────────────────────────────────────────────────────────

    /**
     * One flattened run of text or inline HTML. With two or more bullets it
     * becomes intro, lists and headings. Without bullets, a long run is read
     * sentence by sentence (see structureProse); a short one stays as it is.
     */
    private static function splitInline(string $inline, bool $prose = true): string
    {
        $inline = trim(preg_replace('/\s+/u', ' ', $inline));

        if (preg_match_all('/'.self::BULLET.'/u', $inline) < 2) {
            if ($prose && mb_strlen(strip_tags($inline)) >= self::PROSE_MIN) {
                return self::structureProse($inline);
            }

            return $inline === '' ? '' : '<p>'.$inline.'</p>';
        }

        $parts = preg_split('/\s*'.self::BULLET.'\s*/u', $inline);
        $intro = trim(array_shift($parts));
        $items = array_values(array_filter(array_map('trim', $parts), fn ($p) => $p !== ''));

        $out = '';
        [$text, $heading] = self::splitHeading($intro);
        $out .= self::paragraphs($text);
        if ($heading !== null) {
            $out .= '<p><strong>'.$heading.'</strong></p>';
        }

        $out .= '<ul>';
        $last = count($items) - 1;
        foreach ($items as $i => $item) {
            if ($i < $last) {
                // "Last point of a list. Next heading:" before the next bullet
                [$item, $heading] = self::splitHeading($item);
                $out .= '<li>'.$item.'</li>';
                if ($heading !== null) {
                    $out .= '</ul><p><strong>'.$heading.'</strong></p><ul>';
                }

                continue;
            }

            // the last bullet runs on into the rest of the post
            [$item, $rest] = self::splitFirstSentence($item);
            $out .= '<li>'.$item.'</li></ul>'.self::paragraphs($rest);
        }

        return str_replace('<ul></ul>', '', $out);
    }

    /**
     * Flattened text with no bullets: find the headings, then within each
     * part turn runs of point-like sentences into lists and keep the rest
     * as paragraphs of a few sentences.
     */
    private static function structureProse(string $inline): string
    {
        // "tasks.Responsibilities:Handle" - joined lines without a space
        $text = preg_replace('/(?<=[a-z\d)][.!?:;])(?=\p{Lu}\p{Ll})/u', ' ', $inline);

        $tokens = [];   // ['h', heading] or ['s', sentence]
        foreach (self::sentences($text) as $sentence) {
            array_push($tokens, ...self::headingsIn($sentence));
        }

        $out = '';
        $paragraph = [];
        $points = [];

        $flushParagraph = function () use (&$out, &$paragraph) {
            if (! $paragraph) {
                return;
            }
            $size = (int) ceil(count($paragraph) / (int) ceil(count($paragraph) / 3));
            foreach (array_chunk($paragraph, max(1, $size)) as $chunk) {
                $out .= self::paragraphs(implode(' ', $chunk));
            }
            $paragraph = [];
        };
        $flushPoints = function () use (&$out, &$paragraph, &$points, $flushParagraph) {
            if (count($points) >= 2) {
                $flushParagraph();
                $out .= '<ul>';
                foreach ($points as $point) {
                    $out .= '<li>'.self::boldLabel($point).'</li>';
                }
                $out .= '</ul>';
            } else {
                // a single point among prose is just part of the paragraph
                array_push($paragraph, ...$points);
            }
            $points = [];
        };

        foreach ($tokens as [$type, $value]) {
            if ($type === 'h') {
                $flushPoints();
                $flushParagraph();
                $out .= '<p><strong>'.$value.'</strong></p>';
            } elseif (self::isPoint($value)) {
                $points[] = $value;
            } else {
                $flushPoints();
                $paragraph[] = $value;
            }
        }
        $flushPoints();
        $flushParagraph();

        return $out;
    }

    /** Split flattened text into sentences, minding "e.g." and "Rs." */
    private static function sentences(string $text): array
    {
        $sentences = [];
        $start = 0;

        preg_match_all('/[.!?]["”’)]?\s+(?=[\p{Lu}\d"“(])/u', $text, $matches, PREG_OFFSET_CAPTURE);
        foreach ($matches[0] as [$match, $offset]) {
            $before = substr($text, $start, $offset - $start);
            $lastWord = mb_strtolower((string) preg_replace('/^.*\s/us', '', $before));
            $lastWord = trim($lastWord, '("“');

            // an abbreviation, an initial ("A.") or a number ("1.")
            if (in_array($lastWord, self::ABBREVIATIONS, true) || preg_match('/^(\p{L}|\d{1,2})$/u', $lastWord)) {
                continue;
            }

            $end = $offset + strlen(rtrim($match));
            $sentences[] = trim(substr($text, $start, $end - $start));
            $start = $end;
        }

        $sentences[] = trim(substr($text, $start));

        return array_values(array_filter($sentences, fn ($s) => $s !== ''));
    }

    /**
     * A sentence as tokens: headings it starts with or contains, and the
     * text around them. A short "Company | Job title" page caption left in
     * front of a heading is dropped.
     */
    private static function headingsIn(string $sentence): array
    {
        $tokens = [];

        if ($found = self::leadingHeading($sentence)) {
            $tokens[] = ['h', $found[0]];
            $sentence = $found[1];
        }

        while (preg_match(self::MID_HEADING, $sentence, $m, PREG_OFFSET_CAPTURE)) {
            $before = trim(substr($sentence, 0, $m[1][1]));
            if ($before !== '' && ! self::isCaption($before)) {
                $tokens[] = ['s', $before];
            }
            $tokens[] = ['h', $m[1][0]];
            $sentence = trim(substr($sentence, $m[1][1] + strlen($m[1][0])));
        }

        if ($sentence !== '' && ! self::isCaption($sentence)) {
            $tokens[] = ['s', $sentence];
        }

        return $tokens;
    }

    /** [heading, rest] when the sentence starts with a heading, else null. */
    private static function leadingHeading(string $sentence): ?array
    {
        if (str_contains($sentence, '<')) {
            return null;
        }

        $words = preg_split('/\s+/u', $sentence);

        for ($k = min(6, count($words) - 2); $k >= 1; $k--) {
            $heading = array_slice($words, 0, $k);
            $rest = array_slice($words, $k);

            // "Requirements: Minimum Matric ..." - checked without the colon
            $colon = str_ends_with($heading[$k - 1], ':');
            $check = $heading;
            $check[$k - 1] = rtrim($check[$k - 1], ':');

            $kind = self::looksLikeHeading($check);
            if (! $kind || ! self::startsSentence($rest)) {
                continue;
            }

            // with a colon only a section name is a heading; "Salary: ..."
            // or "Ownership: ..." is a labelled line
            if ($colon && ! self::isSectionName($check)) {
                continue;
            }

            // a capitalised run is only a title when it does not read like
            // a point ("Familiarity with Linux GPU server ...", "Requirements
            // Minimum 2 years") and is not followed by an acronym
            if ($kind === 'title' && (
                count($rest) < 8   // "Meta Business | Suite familiarity is a plus."
                || in_array(mb_strtolower($check[0]), self::POINT_OPENINGS, true)
                || in_array(mb_strtolower($check[$k - 1]), self::POINT_OPENINGS, true)
                || preg_match('/^\p{Lu}{2,}\b/u', $rest[0])
            )) {
                continue;
            }

            return [implode(' ', $heading), implode(' ', $rest)];
        }

        return null;
    }

    /** 'known' for a usual heading, 'title' for a capitalised run, else null. */
    private static function looksLikeHeading(array $words): ?string
    {
        foreach ($words as $word) {
            if (! preg_match('/^[\p{L}][\p{L}\'’&\/-]*$/u', $word) && $word !== '&') {
                return null;
            }
        }

        if (! preg_match('/^\p{Lu}/u', $words[0])) {
            return null;
        }

        $last = mb_strtolower(end($words));
        if (in_array($last, self::SMALL_WORDS, true)) {
            return null;
        }

        $phrase = str_replace('’', "'", mb_strtolower(implode(' ', $words)));

        if (count($words) === 1) {
            return in_array($phrase, self::ONE_WORD_HEADINGS, true) ? 'known' : null;
        }

        // one style throughout: "What you'll be doing" or "What You Will Do";
        // "What you'll be doing Deja Vu" has run into a company name
        $lower = $upper = 0;
        foreach (array_slice($words, 1) as $word) {
            if (in_array(mb_strtolower($word), self::SMALL_WORDS, true) || $word === '&') {
                continue;
            }
            preg_match('/^\p{Lu}/u', $word) ? $upper++ : $lower++;
        }
        if ($lower && $upper) {
            return null;
        }

        if (in_array($phrase, self::PHRASE_HEADINGS, true) || preg_match('/^(what (you|we)|why|who (you|we))\b/u', $phrase)) {
            return 'known';
        }

        // a title: up to five words, each capitalised except small words
        if (count($words) > 5) {
            return null;
        }
        foreach ($words as $word) {
            if (! preg_match('/^\p{Lu}/u', $word) && ! in_array(mb_strtolower($word), self::SMALL_WORDS, true)) {
                return null;
            }
        }

        return 'title';
    }

    /**
     * "You will build ...", "3+ years ...", "Minimum 2 years ...", or a name
     * of up to three words and then a verb ("Deja Vu Collective is ...").
     */
    private static function startsSentence(array $words): bool
    {
        if (count($words) < 2) {
            return false;
        }

        if (preg_match('/^\d/u', $words[0])) {
            return true;
        }

        if (! preg_match('/^["“]?\p{Lu}/u', $words[0])) {
            return false;
        }

        for ($i = 1; $i < min(4, count($words)); $i++) {
            if (preg_match('/^[\p{Ll}\d]/u', $words[$i])) {
                return true;
            }
            if (! preg_match('/^\p{Lu}/u', $words[$i])) {
                return false;
            }
        }

        return false;
    }

    /** A section of a job post ("Requirements", "What we offer"). */
    private static function isSectionName(array $words): bool
    {
        $phrase = str_replace('’', "'", mb_strtolower(implode(' ', $words)));

        return in_array($phrase, ['requirements', 'requirement', 'responsibilities', 'responsibility', 'qualifications', 'qualification', 'benefits', 'perks', 'skills', 'duties', 'eligibility', 'criteria'], true)
            || in_array($phrase, self::PHRASE_HEADINGS, true)
            || preg_match('/^(what (you|we)|why|who (you|we))\b/u', $phrase);
    }

    /** "Proto | DevOps Engineer": a page caption, not part of the text. */
    private static function isCaption(string $text): bool
    {
        return (bool) preg_match('/^[^.!?|:]{1,40} \| [^.!?|:]{1,60}$/u', $text)
            && count(preg_split('/\s+/u', $text)) <= 8;
    }

    /** A sentence that reads like a point of a list rather than prose. */
    private static function isPoint(string $sentence): bool
    {
        if (mb_strlen(strip_tags($sentence)) > 300) {
            return false;
        }

        // "Ownership: A lean team ..." is a point, whatever follows the label
        if (self::boldLabel($sentence) !== $sentence) {
            return true;
        }

        $first = str_replace('’', "'", mb_strtolower((string) preg_replace('/[^\p{L}\'’].*$/us', '', $sentence)));
        if (in_array($first, self::PROSE_STARTS, true)) {
            return false;
        }

        // "Proto is a ...", "Eduviax Academy is seeking ..."
        if (preg_match('/^(?:\S+\s+){1,3}(?:is|are|was|were|has|have|will|offers|provides|seeks)\b/iu', $sentence)) {
            return false;
        }

        return true;
    }

    /** "Ownership: A lean team ..." with the label in bold. */
    private static function boldLabel(string $point): string
    {
        if (preg_match('/^([^:<>.!?]{2,40}):\s+(\S.*)$/us', $point, $m) && count(preg_split('/\s+/u', trim($m[1]))) <= 5) {
            return '<strong>'.trim($m[1]).':</strong> '.$m[2];
        }

        return $point;
    }

    /** ["Text before.", "Heading:"] when the text ends with a short heading. */
    private static function splitHeading(string $text): array
    {
        $text = trim($text);

        if (self::isHeading($text)) {
            return ['', $text];
        }

        if (preg_match('/^(.*[.!?)])\s+([^.!?:<>]{2,60}:)$/us', $text, $m)) {
            return [trim($m[1]), trim($m[2])];
        }

        return [$text, null];
    }

    /** ["First sentence.", "the rest"], or [text, ""] for a single sentence. */
    private static function splitFirstSentence(string $text): array
    {
        if (preg_match('/^(.+?[.!?])\s+(\S.*)$/us', $text, $m)) {
            return [trim($m[1]), trim($m[2])];
        }

        return [$text, ''];
    }

    /** Text as a paragraph, with a trailing run of #hashtags on its own line. */
    private static function paragraphs(string $text): string
    {
        $text = trim($text);

        if ($text === '') {
            return '';
        }

        if (preg_match('/^(.*?)\s+((?:#[\p{L}\p{N}_]+\s*){2,})$/us', $text, $m)) {
            return '<p>'.trim($m[1]).'</p><p>'.trim($m[2]).'</p>';
        }

        return '<p>'.$text.'</p>';
    }

    private static function isHeading(string $line): bool
    {
        return mb_strlen($line) <= 60 && str_ends_with($line, ':') && ! preg_match('/[.!?]\s/u', $line);
    }

    // ─────────────────────────────────────────────────────────────────
    // HTML
    // ─────────────────────────────────────────────────────────────────

    /**
     * Keep a few safe tags, then rebuild any paragraph that is really a
     * flattened list or still holds the original line breaks.
     */
    private static function fromHtml(string $html): string
    {
        $doc = self::load($html, 'scraped-root');
        $root = $doc->getElementById('scraped-root');
        if (! $root) {
            return self::fromText(e(strip_tags($html)));
        }

        self::clean($root);

        // a top-level run of text and inline tags is a paragraph of its own
        self::wrapLooseInline($doc, $root);

        // a description that is only paragraphs was flattened by the scraper;
        // one with lists or headings already has its structure
        $flat = true;
        foreach (['ul', 'ol', 'li', 'h2', 'h3', 'h4', 'h5', 'h6', 'br', 'blockquote'] as $tag) {
            if ($root->getElementsByTagName($tag)->length) {
                $flat = false;
                break;
            }
        }

        foreach (iterator_to_array($root->getElementsByTagName('p')) as $p) {
            if (self::hasBlockChild($p)) {
                continue;
            }

            self::trimBreaks($p);
            if (trim($p->textContent) === '' && ! $p->getElementsByTagName('a')->length) {
                $p->parentNode->removeChild($p);

                continue;
            }

            $inner = self::innerHtml($p);
            $text = $p->textContent;

            if (preg_match('/\S\s*\n\s*\S/u', $text)) {
                $rebuilt = self::fromText(trim($inner));
            } elseif (preg_match_all('/'.self::BULLET.'/u', $text) >= 2) {
                $rebuilt = self::splitInline($inner, $flat);
            } elseif ($flat && mb_strlen($text) >= self::PROSE_MIN) {
                $rebuilt = self::structureProse($inner);
            } elseif ($list = self::linesAsList($p)) {
                $rebuilt = $list;
            } else {
                continue;
            }

            self::replaceWithHtml($doc, $p, $rebuilt);
        }

        return trim(self::innerHtml($root));
    }

    /**
     * "Responsibilities:" followed by a paragraph of short lines separated
     * only by <br> is a list that lost its bullets.
     */
    private static function linesAsList(\DOMElement $p): ?string
    {
        if (! $p->getElementsByTagName('br')->length || preg_match('/<br\s*\/?>\s*<br/i', self::innerHtml($p))) {
            return null;
        }

        $previous = $p->previousSibling;
        while ($previous && ! $previous instanceof \DOMElement) {
            $previous = $previous->previousSibling;
        }
        if (! $previous || ! self::isHeadingElement($previous)) {
            return null;
        }

        $lines = array_map('trim', preg_split('/<br\s*\/?>/i', self::innerHtml($p)));
        $lines = array_values(array_filter($lines, fn ($l) => trim(strip_tags($l)) !== ''));
        if (count($lines) < 2) {
            return null;
        }
        foreach ($lines as $line) {
            // a long line is a paragraph; a bold line is a heading of its own
            if (mb_strlen(strip_tags($line)) > 200 || preg_match('/^<(strong|b)>.*<\/\1>$/is', $line)) {
                return null;
            }
        }

        return '<ul><li>'.implode('</li><li>', $lines).'</li></ul>';
    }

    /** <h3>..</h3>, or <p><strong>Requirements:</strong></p> */
    private static function isHeadingElement(\DOMElement $element): bool
    {
        $tag = strtolower($element->tagName);
        if (in_array($tag, ['h2', 'h3', 'h4', 'h5', 'h6'], true)) {
            return true;
        }

        if ($tag !== 'p' || mb_strlen(trim($element->textContent)) > 60) {
            return false;
        }

        $strong = 0;
        foreach ($element->childNodes as $child) {
            if ($child instanceof \DOMText && trim($child->nodeValue) === '') {
                continue;
            }
            if ($child instanceof \DOMElement && in_array(strtolower($child->tagName), ['strong', 'b'], true)) {
                $strong++;

                continue;
            }

            return false;
        }

        return $strong === 1;
    }

    /** Line breaks at the very start or end of a paragraph only add space. */
    private static function trimBreaks(\DOMElement $p): void
    {
        foreach (['firstChild' => 'nextSibling', 'lastChild' => 'previousSibling'] as $end => $step) {
            $node = $p->{$end};
            while ($node) {
                $next = $node->{$step};
                if ($node instanceof \DOMText && preg_match('/^[\s\x{00A0}]*$/u', $node->nodeValue)) {
                    $p->removeChild($node);
                } elseif ($node instanceof \DOMElement && strtolower($node->tagName) === 'br') {
                    $p->removeChild($node);
                } else {
                    break;
                }
                $node = $next;
            }
        }
    }

    private static function clean(\DOMNode $node): void
    {
        foreach (iterator_to_array($node->childNodes) as $child) {
            if ($child instanceof \DOMComment || $child instanceof \DOMProcessingInstruction) {
                $node->removeChild($child);

                continue;
            }

            if (! $child instanceof \DOMElement) {
                continue;
            }

            $tag = strtolower($child->tagName);

            if ($email = self::cloudflareEmail($child)) {
                // the source page hid the address from bots; put it back
                $link = $node->ownerDocument->createElement('a');
                $link->setAttribute('href', 'mailto:'.$email);
                $link->appendChild($node->ownerDocument->createTextNode($email));
                $node->replaceChild($link, $child);

                continue;
            }

            if (in_array($tag, self::DROP, true)) {
                $node->removeChild($child);

                continue;
            }

            self::clean($child);

            if (! in_array($tag, self::KEEP, true)) {
                // div, span, font, ...: keep what is inside, drop the tag;
                // a block-level wrapper still ends a line
                $isBlock = in_array($tag, ['div', 'section', 'article', 'header', 'footer', 'main', 'table', 'tr', 'dl', 'dd', 'dt', 'h1'], true);
                if ($isBlock) {
                    $node->insertBefore($node->ownerDocument->createTextNode("\n"), $child);
                }
                while ($child->firstChild) {
                    $node->insertBefore($child->firstChild, $child);
                }
                if ($isBlock) {
                    $node->insertBefore($node->ownerDocument->createTextNode("\n"), $child);
                }
                $node->removeChild($child);

                continue;
            }

            $href = $tag === 'a' ? trim((string) $child->getAttribute('href')) : '';
            foreach (iterator_to_array($child->attributes) as $attribute) {
                $child->removeAttribute($attribute->nodeName);
            }
            if ($tag === 'a' && preg_match('#^mailto:#i', $href)) {
                $child->setAttribute('href', $href);
            } elseif ($tag === 'a' && preg_match('#^https?://#i', $href)) {
                $child->setAttribute('href', $href);
                $child->setAttribute('target', '_blank');
                $child->setAttribute('rel', 'nofollow noopener');
            }
        }
    }

    /**
     * Cloudflare replaces an email with "[email protected]" and keeps the
     * address in data-cfemail (or after "#" in the link), each byte XORed
     * with the first one.
     */
    private static function cloudflareEmail(\DOMElement $element): ?string
    {
        $hex = $element->getAttribute('data-cfemail');
        if ($hex === '' && preg_match('#/cdn-cgi/l/email-protection\#([0-9a-f]+)#i', $element->getAttribute('href'), $m)) {
            $hex = $m[1];
        }
        if ($hex === '' || strlen($hex) < 4 || strlen($hex) % 2 || ! ctype_xdigit($hex)) {
            return null;
        }

        $key = hexdec(substr($hex, 0, 2));
        $email = '';
        for ($i = 2; $i < strlen($hex); $i += 2) {
            $email .= chr(hexdec(substr($hex, $i, 2)) ^ $key);
        }

        return filter_var($email, FILTER_VALIDATE_EMAIL) ?: null;
    }

    private static function wrapLooseInline(\DOMDocument $doc, \DOMElement $root): void
    {
        $run = [];
        $flush = function () use (&$run, $doc, $root) {
            $text = '';
            foreach ($run as $n) {
                $text .= $n->textContent;
            }
            if (trim($text) !== '') {
                $p = $doc->createElement('p');
                $root->insertBefore($p, $run[0]);
                foreach ($run as $n) {
                    $p->appendChild($n);
                }
            }
            $run = [];
        };

        foreach (iterator_to_array($root->childNodes) as $child) {
            $inline = $child instanceof \DOMText
                || ($child instanceof \DOMElement && in_array(strtolower($child->tagName), ['strong', 'b', 'em', 'i', 'u', 'a', 'br'], true));
            if ($inline) {
                $run[] = $child;
            } elseif ($run) {
                $flush();
            }
        }
        if ($run) {
            $flush();
        }
    }

    private static function hasBlockChild(\DOMElement $element): bool
    {
        foreach ($element->childNodes as $child) {
            if ($child instanceof \DOMElement && in_array(strtolower($child->tagName), ['p', 'ul', 'ol', 'li', 'h2', 'h3', 'h4', 'h5', 'h6', 'blockquote'], true)) {
                return true;
            }
        }

        return false;
    }

    private static function load(string $html, string $id): \DOMDocument
    {
        $doc = new \DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="utf-8"?><div id="'.$id.'">'.$html.'</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        return $doc;
    }

    private static function innerHtml(\DOMNode $node): string
    {
        $html = '';
        foreach ($node->childNodes as $child) {
            $html .= $node->ownerDocument->saveHTML($child);
        }

        return $html;
    }

    private static function replaceWithHtml(\DOMDocument $doc, \DOMElement $old, string $html): void
    {
        $wrapper = self::load($html, 'scraped-fragment')->getElementById('scraped-fragment');
        if (! $wrapper) {
            return;
        }

        foreach (iterator_to_array($wrapper->childNodes) as $child) {
            $old->parentNode->insertBefore($doc->importNode($child, true), $old);
        }
        $old->parentNode->removeChild($old);
    }
}
