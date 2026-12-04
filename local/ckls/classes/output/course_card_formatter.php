<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

namespace local_ckls\output;

use local_ckls\api\endpoints;

/**
 * Builds template context for CKLS course cards.
 *
 * @package    local_ckls
 * @copyright  2026 Aurélien Darie-Matisson (ADM Studio)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class course_card_formatter {
    /** @var int Maximum length of the plain-text description excerpt. */
    private const EXCERPT_LENGTH = 120;

    /**
     * Build card context from a local_ckls_course DB record.
     *
     * @param \stdClass $course
     * @param array $options variant, showcta, ctaurl, ctalabel, extraclass
     * @return array<string, mixed>
     */
    public static function from_db_record(\stdClass $course, array $options = []): array {
        $description = $course->description ?? '';
        $excerpt = $course->descriptionexcerpt ?? null;
        if ($excerpt === null || $excerpt === '') {
            $excerpt = self::compute_description_excerpt($description);
        }

        return self::build_context([
            'title' => $course->title ?? '',
            'pictureurl' => $course->pictureurl ?? '',
            'type' => $course->type ?? '',
            'duration' => $course->durationtext ?? '',
            'language' => $course->languagecode ?? '',
            'descriptionexcerpt' => $excerpt,
            'descriptionfull' => self::plain_description($description),
            'referencecode' => $course->referencecode ?? '',
        ], $options);
    }

    /**
     * Build card context from v2 training course payload.
     *
     * @param array<string, mixed> $v2
     * @param array<string, mixed> $meta
     * @param array $options
     * @return array<string, mixed>
     */
    public static function from_v2_payload(array $v2, array $meta = [], array $options = []): array {
        $description = $v2['description'] ?? ($meta['description'] ?? '');
        $excerpt = self::compute_description_excerpt($description);

        $type = $v2['type'] ?? '';
        if ($type === '' && !empty($meta['type'])) {
            $type = endpoints::map_v1_type($meta['type']) ?? strtoupper((string) $meta['type']);
        }

        return self::build_context([
            'title' => $v2['title'] ?? ($meta['title'] ?? ''),
            'pictureurl' => $v2['pictureUrl'] ?? ($meta['thumbnail'] ?? ''),
            'type' => $type,
            'duration' => $v2['durationText'] ?? ($meta['duration'] ?? ''),
            'language' => $v2['languageCode'] ?? ($meta['language'] ?? ''),
            'descriptionexcerpt' => $excerpt,
            'descriptionfull' => self::plain_description($description),
            'referencecode' => $meta['code'] ?? ($v2['referenceCode'] ?? ''),
        ], $options);
    }

    /**
     * Resolve a picture URL from a v1 training payload (field names vary by endpoint).
     *
     * @param array $v1item
     * @return string
     */
    public static function extract_v1_picture_url(array $v1item): string {
        foreach (['thumbnail', 'thumbnailUrl', 'pictureUrl', 'pictureurl', 'imageUrl', 'image', 'coverImage'] as $key) {
            $value = trim((string) ($v1item[$key] ?? ''));
            if ($value !== '') {
                return $value;
            }
        }
        return '';
    }

    /**
     * Build a course card from a v1 search result.
     *
     * @param array $v1item
     * @param array $options
     * @return array
     */
    public static function from_v1_search_hit(array $v1item, array $options = []): array {
        $meta = [
            'type' => $v1item['type'] ?? '',
            'title' => $v1item['title'] ?? '',
            'language' => $v1item['language'] ?? '',
            'code' => $v1item['code'] ?? '',
            'duration' => $v1item['duration'] ?? '',
            'description' => $v1item['description'] ?? '',
            'thumbnail' => self::extract_v1_picture_url($v1item),
        ];

        $type = endpoints::map_v1_type($meta['type']) ?? strtoupper((string) $meta['type']);

        return self::build_context([
            'title' => $meta['title'],
            'pictureurl' => $meta['thumbnail'],
            'type' => $type,
            'duration' => $meta['duration'],
            'language' => $meta['language'],
            'descriptionexcerpt' => self::compute_description_excerpt($meta['description']),
            'descriptionfull' => self::plain_description($meta['description']),
            'referencecode' => $meta['code'],
        ], $options);
    }

    /**
     * Build a course card from a search result (alias of from_v1_search_hit).
     *
     * @param array<string, mixed> $v1item
     * @param array $options
     * @return array<string, mixed>
     */
    public static function from_search_hit(array $v1item, array $options = []): array {
        return self::from_v1_search_hit($v1item, $options);
    }

    /**
     * Compute a plain-text excerpt from HTML or text description.
     *
     * @param string|null $html
     * @return string|null
     */
    public static function compute_description_excerpt(?string $html): ?string {
        $plain = self::plain_description($html);
        if ($plain === '') {
            return null;
        }
        if (\core_text::strlen($plain) <= self::EXCERPT_LENGTH) {
            return $plain;
        }
        return \core_text::substr($plain, 0, self::EXCERPT_LENGTH) . '…';
    }

    /**
     * Strip HTML and normalise whitespace for display/tooltip.
     *
     * @param string|null $html
     * @return string
     */
    public static function plain_description(?string $html): string {
        if ($html === null || trim($html) === '') {
            return '';
        }
        $plain = format_text($html, FORMAT_HTML, ['noclean' => false, 'para' => false, 'filter' => false]);
        // Not html_to_text(): it upper-cases bold text.
        $plain = preg_replace('/<(br|\/p|\/div|\/li|\/h[1-6])\b[^>]*>/i', ' ', $plain);
        $plain = html_entity_decode(strip_tags($plain), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $plain = preg_replace('/\s+/u', ' ', trim($plain));
        return $plain ?? '';
    }

    /**
     * Human-readable label for a training type enum.
     *
     * @param string|null $type
     * @return string
     */
    public static function type_label(?string $type): string {
        if ($type === null || $type === '') {
            return '';
        }
        $key = 'type_' . strtolower(str_replace([' ', '-'], '_', $type));
        $label = get_string($key, 'local_ckls');
        if ($label === "[[$key]]") {
            return $type;
        }
        return $label;
    }

    /**
     * CSS-safe slug for type modifier class.
     *
     * @param string|null $type
     * @return string
     */
    public static function type_class(?string $type): string {
        if ($type === null || $type === '') {
            return 'unknown';
        }
        return strtolower(preg_replace('/[^a-z0-9]+/i', '', $type) ?? 'unknown');
    }

    /**
     * Human-readable and chip-friendly language labels from a CKLS language code.
     *
     * @param string|null $languagecode
     * @return array{languagecode: string, languagelabel: string, languageshort: string, language: string, haslanguage: bool}
     */
    public static function format_language_display(?string $languagecode): array {
        $code = trim((string) $languagecode);
        if ($code === '') {
            return [
                'languagecode' => '',
                'languagelabel' => '',
                'languageshort' => '',
                'language' => '',
                'haslanguage' => false,
            ];
        }

        $short = strtoupper(\core_text::substr($code, 0, 2));
        $label = $code;
        $moodlecode = strtolower(str_replace('-', '_', $code));
        $langs = get_string_manager()->get_list_of_languages();

        $base = strtolower((string) preg_replace('/[-_].*/', '', $code));
        if (isset($langs[$moodlecode])) {
            $label = $langs[$moodlecode];
        } else if (isset($langs[$base])) {
            $label = $langs[$base];
        } else {
            foreach ($langs as $key => $name) {
                if (strpos($key, $base . '_') === 0) {
                    $label = $name;
                    break;
                }
            }
        }

        return [
            'languagecode' => $code,
            'languagelabel' => $label,
            'languageshort' => $short,
            'language' => $short,
            'haslanguage' => true,
        ];
    }

    /**
     * Build multi-language chip context from CKLS language codes.
     *
     * @param array<int, string> $codes
     * @param array $options variant (compact applies +N overflow after 3 chips)
     * @return array<string, mixed>
     */
    public static function format_languages_display(array $codes, array $options = []): array {
        $variant = $options['variant'] ?? '';
        $chips = [];
        foreach ($codes as $code) {
            $display = self::format_language_display($code);
            if (empty($display['haslanguage'])) {
                continue;
            }
            $short = $display['languageshort'];
            if (isset($chips[$short])) {
                // Regional variants (en-US, en-GB) share one chip; the tooltip lists them all.
                $chips[$short]['languagelabel'] .= ', ' . $display['languagelabel'];
                continue;
            }
            $chips[$short] = [
                'code' => $display['languagecode'],
                'languageshort' => $short,
                'languagelabel' => $display['languagelabel'],
            ];
        }
        $chips = array_values($chips);

        if (empty($chips)) {
            return array_merge(self::format_language_display(''), [
                'haslanguagechips' => false,
                'hasmultiplelanguages' => false,
                'languagechips' => [],
                'languagechipsoverflow' => 0,
                'languagechipstooltip' => '',
            ]);
        }

        $visiblechips = $chips;
        $overflow = 0;
        $overflowtooltip = '';
        if ($variant === 'compact' && count($chips) > 3) {
            $visiblechips = array_slice($chips, 0, 3);
            $overflow = count($chips) - 3;
            $overflowtooltip = implode(', ', array_map(fn($c) => $c['languagelabel'], array_slice($chips, 3)));
        }

        $first = $chips[0];
        return [
            'haslanguage' => true,
            'haslanguagechips' => true,
            'hasmultiplelanguages' => count($chips) > 1,
            'languagechips' => $visiblechips,
            'languagechipsoverflow' => $overflow,
            'languagechipstooltip' => $overflowtooltip,
            'languagecode' => $first['code'],
            'languageshort' => $first['languageshort'],
            'languagelabel' => $first['languagelabel'],
            'language' => $first['languageshort'],
        ];
    }

    /**
     * Normalise raw card data into the template context.
     *
     * @param array<string, mixed> $data
     * @param array $options
     * @return array<string, mixed>
     */
    private static function build_context(array $data, array $options): array {
        $variant = $options['variant'] ?? 'default';
        $pictureurl = trim((string) ($data['pictureurl'] ?? ''));
        $language = self::format_language_display($data['language'] ?? '');
        $showfulldescription = in_array($variant, ['default', 'horizontal'], true);
        $descriptionfull = $data['descriptionfull'] ?? '';
        $descriptionexcerpt = $data['descriptionexcerpt'] ?? '';

        $context = [
            'title' => format_string($data['title'] ?? '', true, ['context' => \context_system::instance()]),
            'pictureurl' => $pictureurl,
            'hasimage' => $pictureurl !== '',
            'type' => $data['type'] ?? '',
            'typelabel' => self::type_label($data['type'] ?? ''),
            'typeclass' => self::type_class($data['type'] ?? ''),
            'duration' => $data['duration'] ?? '',
            'hasduration' => !empty($data['duration']),
            'descriptionexcerpt' => $descriptionexcerpt,
            'descriptionfull' => $descriptionfull,
            'showfulldescription' => $showfulldescription,
            'hasdescription' => $showfulldescription
                ? ($descriptionfull !== '')
                : !empty($descriptionexcerpt),
            'referencecode' => $data['referencecode'] ?? '',
            'hasreferencecode' => !empty($data['referencecode']),
            'variant' => $variant,
            'extraclass' => $options['extraclass'] ?? '',
            'showcta' => !empty($options['showcta']),
            'ctaurl' => $options['ctaurl'] ?? '',
            'ctalabel' => $options['ctalabel'] ?? '',
        ];

        $context = array_merge($context, $language);
        $context['hasmeta'] = $context['hasduration'] || $context['haslanguage'] || $context['hasreferencecode'];

        return $context;
    }
}
