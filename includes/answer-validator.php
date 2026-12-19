<?php
function normalize_answer(string $answer, string $mode): string {
    $answer=trim($answer);
    if (mb_strlen($answer,'UTF-8')>500) json_error('پاسخ بیش از حد طولانی است.');
    $answer=strtr($answer,[
        'ي'=>'ی','ى'=>'ی','ك'=>'ک','ۀ'=>'ه','ة'=>'ه',
        '۰'=>'0','۱'=>'1','۲'=>'2','۳'=>'3','۴'=>'4','۵'=>'5','۶'=>'6','۷'=>'7','۸'=>'8','۹'=>'9',
        '٠'=>'0','١'=>'1','٢'=>'2','٣'=>'3','٤'=>'4','٥'=>'5','٦'=>'6','٧'=>'7','٨'=>'8','٩'=>'9',
    ]);
    switch ($mode) {
        // Challenge responses are short tokens. Ignore visual whitespace and
        // bidi/zero-width marks so an accidental space cannot invalidate an answer.
        case 'case_insensitive': return mb_strtoupper(preg_replace('/[\s\p{Z}\x{200B}\x{200C}\x{200D}\x{200E}\x{200F}\x{FEFF}]+/u','',$answer),'UTF-8');
        case 'compact': return mb_strtoupper(preg_replace('/[\s,،\[\]]+/u','',$answer),'UTF-8');
        case 'numeric': $v=preg_replace('/[\s\p{Z}٬,]+/u','',$answer); if (!preg_match('/^-?\d+$/u',$v)) return '#INVALID#'; return (string)(int)$v;
        case 'exact': return $answer;
        default: return mb_strtoupper(preg_replace('/\s+/u',' ',$answer),'UTF-8');
    }
}
