<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Turns names into a form where the spellings people actually type compare equal:
 * أربيل, اربيل and إربل share hamza-less alefs; الحلة and حله drop the article and the ta marbuta; Hewlêr becomes hewler.
 * Governorates are matched with it, and applications are searched by their name and owner with it.
 */
class ArabicText
{
    /**
     * Words that name the kind of place, not the place: "محافظة بغداد" is بغداد.
     *
     * @var list<string>
     */
    private const KIND_WORDS = ['محافظه', 'لواء', 'مدينه', 'قضاء', 'ناحيه', 'governorate', 'province', 'muhafazat', 'liwa', 'city', 'al', 'el'];

    /**
     * The comparison key of a place name. Empty when nothing of a name is left.
     */
    public static function normalize(string $text): string
    {
        // Diacritics, tatweel and the direction marks GeoNames sometimes appends.
        $text = (string) preg_replace('/[\x{064B}-\x{0652}\x{0640}\x{200E}\x{200F}]/u', '', $text);
        $text = strtr($text, ['أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ٱ' => 'ا', 'ة' => 'ه', 'ى' => 'ي', 'ؤ' => 'و', 'ئ' => 'ي', 'ک' => 'ك', 'ی' => 'ي', 'ھ' => 'ه', 'ە' => 'ه']);
        $text = mb_strtolower(Str::ascii($text, 'en') === '' ? $text : self::foldLatin($text));
        $text = (string) preg_replace('/[^\p{Arabic}a-z0-9\s]/u', ' ', $text);

        $words = [];

        foreach (preg_split('/\s+/u', trim($text)) ?: [] as $word) {
            $word = (string) preg_replace('/^(ال|وال|بال|لل)/u', '', $word);
            $word = (string) preg_replace('/^(al|el|ad|an|as|ash|ath|az)-?(?=\w{3,})/', '', $word);

            if ($word !== '' && ! in_array($word, self::KIND_WORDS, true)) {
                $words[] = $word;
            }
        }

        return implode('', $words);
    }

    /**
     * Whether two place names are the same name, however spelled.
     */
    public static function same(string $a, string $b): bool
    {
        $a = self::normalize($a);

        return $a !== '' && $a === self::normalize($b);
    }

    /**
     * Strip accents from Latin letters only (ê → e), leaving Arabic letters as they are.
     */
    private static function foldLatin(string $text): string
    {
        return (string) preg_replace_callback('/[A-Za-z\x{00C0}-\x{024F}]+/u', fn (array $m) => Str::ascii($m[0], 'en'), $text);
    }
}
