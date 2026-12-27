// Only final score screens. Never treat a level counter or a timer as a result.
export function finalScore(text, confidence) {
    if (!Number.isFinite(confidence) || confidence < 75) return null;
    const clean = text.toLowerCase().normalize('NFKC')
        .replace(/[٠-٩۰-۹]/g, digit => String(digit.charCodeAt(0) & 15))
        .replace(/[\u061c\u200e\u200f\u202a-\u202e\u064b-\u065fـ]/g, '')
        .replace(/[٪]/g, '%').replace(/\s+/g, ' ').trim();
    if (!/\b(final score|final results?|results|game over|you scored|game completed|quiz completed|finished|play again|congratulations)\b|النتيجة النهائية|انتهت اللعبة|انتهى الاختبار|العب مرة أخرى|النتائج/.test(clean)) return null;
    if (/\b(next question|question \d|round \d|high score|best score|leaderboard|time left)\b|السؤال التالي|أفضل نتيجة/.test(clean)) return null;
    const matches = [...clean.matchAll(/(?<![\d.,-])(\d{1,6})\s*(?:\/|out of|من)\s*(\d{1,6})(?![\d.,])/g)];
    const percents = [...clean.matchAll(/(?<![\d.,-])(\d{1,3})\s*%/g)];
    if (matches.length > 1 || percents.length > 1) return null;
    let score, max_score;
    if (matches.length) {
        const match = matches[0];
        if (/\b(level|stage|page|question|round|lives)\s*[:#]?\s*$|مرحلة\s*$/.test(clean.slice(0, match.index))) return null;
        score = Number(match[1]);
        max_score = Number(match[2]);
        if (percents.length && Math.round(100 * score / max_score) !== Number(percents[0][1])) return null;
    } else if (percents.length && /score|accuracy|result|النتيجة|نتيجتك|الدقة/.test(clean)) {
        score = Number(percents[0][1]);
        max_score = 100;
    } else return null;
    return max_score > 0 && score <= max_score ? { score, max_score } : null;
}
