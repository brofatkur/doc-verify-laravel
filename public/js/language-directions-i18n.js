/**
 * DocVerify IPPTI — Dynamic Language Direction Translator (ID, EN, ZH, AR, DE, PT)
 * Translates Master Data Arah Bahasa pairs (including legacy/free-text formats)
 * into the active UI language selected by the visitor.
 */
(function (window) {
    'use strict';

    const LANG_TOKEN_MAP = {
        'indonesia':  { id: 'Indonesia', en: 'Indonesian', zh: '印度尼西亚语', ar: 'الإندونيسية', de: 'Indonesisch', pt: 'Indonésio' },
        'indonesian': { id: 'Indonesia', en: 'Indonesian', zh: '印度尼西亚语', ar: 'الإندونيسية', de: 'Indonesisch', pt: 'Indonésio' },
        'inggris':    { id: 'Inggris',   en: 'English',    zh: '英语',       ar: 'الإنجليزية',   de: 'Englisch',    pt: 'Inglês' },
        'english':    { id: 'Inggris',   en: 'English',    zh: '英语',       ar: 'الإنجليزية',   de: 'Englisch',    pt: 'Inglês' },
        'belanda':    { id: 'Belanda',   en: 'Dutch',      zh: '荷兰语',     ar: 'الهولندية',    de: 'Niederländisch', pt: 'Holandês' },
        'dutch':      { id: 'Belanda',   en: 'Dutch',      zh: '荷兰语',     ar: 'الهولندية',    de: 'Niederländisch', pt: 'Holandês' },
        'mandarin':   { id: 'Mandarin',  en: 'Mandarin',   zh: '中文（普通话）', ar: 'الصينية (الماندرين)', de: 'Mandarin', pt: 'Mandarim' },
        'chinese':    { id: 'Mandarin',  en: 'Mandarin',   zh: '中文（普通话）', ar: 'الصينية (الماندرين)', de: 'Mandarin', pt: 'Mandarim' },
        'arab':       { id: 'Arab',      en: 'Arabic',     zh: '阿拉伯语',   ar: 'العربية',      de: 'Arabisch',    pt: 'Árabe' },
        'arabic':     { id: 'Arab',      en: 'Arabic',     zh: '阿拉伯语',   ar: 'العربية',      de: 'Arabisch',    pt: 'Árabe' },
        'jerman':     { id: 'Jerman',    en: 'German',     zh: '德语',       ar: 'الألمانية',    de: 'Deutsch',     pt: 'Alemão' },
        'german':     { id: 'Jerman',    en: 'German',     zh: '德语',       ar: 'الألمانية',    de: 'Deutsch',     pt: 'Alemão' },
        'jepang':     { id: 'Jepang',    en: 'Japanese',   zh: '日语',       ar: 'اليابانية',    de: 'Japanisch',   pt: 'Japonês' },
        'japanese':   { id: 'Jepang',    en: 'Japanese',   zh: '日语',       ar: 'اليابانية',    de: 'Japanisch',   pt: 'Japonês' },
        'prancis':    { id: 'Prancis',   en: 'French',     zh: '法语',       ar: 'الفرنسية',     de: 'Französisch', pt: 'Francês' },
        'perancis':   { id: 'Prancis',   en: 'French',     zh: '法语',       ar: 'الفرنسية',     de: 'Französisch', pt: 'Francês' },
        'french':     { id: 'Prancis',   en: 'French',     zh: '法语',       ar: 'الفرنسية',     de: 'Französisch', pt: 'Francês' },
        'spanyol':    { id: 'Spanyol',   en: 'Spanish',    zh: '西班牙语',   ar: 'الإسبانية',    de: 'Spanisch',    pt: 'Espanhol' },
        'spanish':    { id: 'Spanyol',   en: 'Spanish',    zh: '西班牙语',   ar: 'الإسبانية',    de: 'Spanisch',    pt: 'Espanhol' },
        'korea':      { id: 'Korea',     en: 'Korean',     zh: '韩语',       ar: 'الكورية',      de: 'Koreanisch',  pt: 'Coreano' },
        'korean':     { id: 'Korea',     en: 'Korean',     zh: '韩语',       ar: 'الكورية',      de: 'Koreanisch',  pt: 'Coreano' },
        'rusia':      { id: 'Rusia',     en: 'Russian',    zh: '俄语',       ar: 'الروسية',      de: 'Russisch',    pt: 'Russo' },
        'russian':    { id: 'Rusia',     en: 'Russian',    zh: '俄语',       ar: 'الروسية',      de: 'Russisch',    pt: 'Russo' },
        'portugis':   { id: 'Portugis',  en: 'Portuguese', zh: '葡萄牙语',   ar: 'البرتغالية',   de: 'Portugiesisch', pt: 'Português' },
        'portuguese': { id: 'Portugis',  en: 'Portuguese', zh: '葡萄牙语',   ar: 'البرتغالية',   de: 'Portugiesisch', pt: 'Português' },
        'jawa':       { id: 'Jawa',      en: 'Javanese',   zh: '爪哇语',     ar: 'الجاوية',      de: 'Javanisch',   pt: 'Javanês' },
        'javanese':   { id: 'Jawa',      en: 'Javanese',   zh: '爪哇语',     ar: 'الجاوية',      de: 'Javanisch',   pt: 'Javanês' },
        'turki':      { id: 'Turki',     en: 'Turkish',    zh: '土耳其语',   ar: 'التركية',      de: 'Türkisch',    pt: 'Turco' },
        'turkish':    { id: 'Turki',     en: 'Turkish',    zh: '土耳其语',   ar: 'التركية',      de: 'Türkisch',    pt: 'Turco' },
        'italia':     { id: 'Italia',    en: 'Italian',    zh: '意大利语',   ar: 'الإيطالية',    de: 'Italienisch', pt: 'Italiano' },
        'italian':    { id: 'Italia',    en: 'Italian',    zh: '意大利语',   ar: 'الإيطالية',    de: 'Italienisch', pt: 'Italiano' },
    };

    const LANG_KEYS = Object.keys(LANG_TOKEN_MAP).sort((a, b) => b.length - a.length);
    const PAIR_REGEX = new RegExp(
        '\\b(' + LANG_KEYS.join('|') + ')\\s*[-–—]\\s*(' + LANG_KEYS.join('|') + ')\\b(\\s*\\([^)]+\\))?',
        'gi'
    );
    const SINGLE_LANG_REGEX = new RegExp('\\b(' + LANG_KEYS.join('|') + ')\\b', 'gi');

    function translateToken(word, lang) {
        const entry = LANG_TOKEN_MAP[String(word || '').toLowerCase()];
        if (!entry) return word;
        return entry[lang] || entry.id;
    }

    /**
     * Translate one or more language directions (e.g., "Indonesia - Inggris, Inggris - Indonesia"
     * or "INDONESIA - JERMAN JERMAN - INDONESIA" or "Jerman - Indonesia (DEU-IDN)") into target lang.
     */
    function translateLanguageDirections(rawText, lang) {
        const text = String(rawText || '').trim();
        if (!text) return '';
        const targetLang = ['id', 'en', 'zh', 'ar', 'de', 'pt'].includes(lang) ? lang : 'id';

        // Match all "LangA - LangB (optional code)" pairs cleanly
        const pairs = [];
        let match;
        PAIR_REGEX.lastIndex = 0;
        while ((match = PAIR_REGEX.exec(text)) !== null) {
            const src = translateToken(match[1], targetLang);
            const dst = translateToken(match[2], targetLang);
            const suffix = match[3] ? ' ' + match[3].trim() : '';
            pairs.push(`${src} - ${dst}${suffix}`);
        }

        if (pairs.length > 0) {
            // Preserve deduplicated order while joining nicely
            return pairs.join(', ');
        }

        // Fallback: translate standalone language names if no "A - B" dash pattern exists
        return text.replace(SINGLE_LANG_REGEX, (m) => translateToken(m, targetLang));
    }

    window.translateLanguageDirections = translateLanguageDirections;
})(window);
