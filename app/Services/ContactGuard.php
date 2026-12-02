<?php

declare(strict_types=1);

namespace Lirandzu\Services;

final class ContactGuard
{
    public static function containsPrivateContact(string $text): bool
    {
        $text = trim($text);
        if ($text === '') return false;
        $patterns = [
            '/[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}/iu',
            '/(?:https?:\/\/|www\.)\S+/iu',
            '/\b(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}(?:\/[^\s]*)?/iu',
            '/\b(?:wa\.me|whatsapp|telegram|instagram|facebook|tiktok|contacte-me|contacte-nos|liga-me|ligue-me|siga-nos)\b/iu',
            '/(?:^|\s)@[A-Z0-9_.]{2,}/iu',
            '/(?:\+?258[\s().-]?)?8[2-7]\d[\s().-]?\d{3}[\s().-]?\d{4}/u',
            '/(?<!\d)(?:\+|00)?\d(?:[\s().-]*\d){8,14}(?!\d)/u',
            '/\b(?:rua|avenida|av\.?|estrada|street|st\.?|road|rd\.?|avenue|ave\.?|lane|ln\.?|drive|dr\.?|address|endereco|endereço|morada|apartment|apt\.?|suite|unit|building|house|plot|n[ºo]\.?|casa\s+n[ºo]|talh[aã]o|porta\s+n[ºo]|quarteir[aã]o|morada\s+exacta|endereco\s+exacto|endereço\s+exacto)\b/iu',
        ];
        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $text) === 1) return true;
        }
        return false;
    }
}
