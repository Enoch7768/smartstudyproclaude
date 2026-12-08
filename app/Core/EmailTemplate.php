<?php

declare(strict_types=1);

namespace App\Core;

final class EmailTemplate
{
    public static function action(string $title, string $preheader, string $greeting, array $paragraphs, string $buttonLabel, string $url, string $closing = 'The SmartStudyPro team'): string
    {
        $logo = self::escape(abs_url(asset('images/smartstudypro-logo.png')));
        $copy = '';
        foreach ($paragraphs as $paragraph) {
            $copy .= '<p style="margin:0 0 16px;color:#344054;font:15px/1.75 Arial,sans-serif">' . nl2br(self::escape((string) $paragraph)) . '</p>';
        }
        $safeUrl = self::escape($url);
        $safeTitle = self::escape($title);
        return '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>' . $safeTitle . '</title></head>'
            . '<body style="margin:0;padding:0;background:#f3f4f8;color:#172033;font-family:Arial,sans-serif"><div style="display:none;max-height:0;overflow:hidden;opacity:0">' . self::escape($preheader) . '</div>'
            . '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background:#f3f4f8;padding:32px 12px"><tr><td align="center">'
            . '<table role="presentation" width="600" cellspacing="0" cellpadding="0" border="0" style="width:100%;max-width:600px;background:#fff;border:1px solid #e4e6ee">'
            . '<tr><td style="padding:25px 32px;background:#0c086b;border-bottom:4px solid #c65b00"><img src="' . $logo . '" width="176" alt="SmartStudyPro" style="display:block;width:176px;max-width:100%;height:auto;background:#fff;padding:5px 8px"></td></tr>'
            . '<tr><td style="padding:34px 32px 30px"><p style="margin:0 0 10px;color:#c65b00;font-size:11px;font-weight:700;letter-spacing:2px;text-transform:uppercase">SMART STUDY. REAL PROGRESS.</p>'
            . '<h1 style="margin:0 0 20px;color:#0c086b;font-size:27px;line-height:1.25;font-weight:700">' . $safeTitle . '</h1>'
            . '<p style="margin:0 0 16px;color:#172033;font:16px/1.6 Arial,sans-serif">Hello ' . self::escape($greeting) . ',</p>' . $copy
            . '<table role="presentation" cellspacing="0" cellpadding="0" border="0" style="margin:26px 0"><tr><td bgcolor="#c65b00" style="background:#c65b00"><a href="' . $safeUrl . '" style="display:inline-block;padding:14px 23px;color:#fff;text-decoration:none;font-size:15px;font-weight:700">' . self::escape($buttonLabel) . '</a></td></tr></table>'
            . '<p style="margin:0 0 8px;color:#667085;font:12px/1.6 Arial,sans-serif">If the button does not work, copy this link into your browser:</p>'
            . '<p style="margin:0 0 24px;word-break:break-all;color:#0c086b;font:12px/1.6 Arial,sans-serif"><a href="' . $safeUrl . '" style="color:#0c086b">' . $safeUrl . '</a></p>'
            . '<p style="margin:0;color:#344054;font:14px/1.6 Arial,sans-serif">Warm regards,<br><strong>' . self::escape($closing) . '</strong></p></td></tr>'
            . '<tr><td style="padding:18px 32px;background:#f8f8fb;border-top:1px solid #e8e9ef;color:#667085;font:11px/1.7 Arial,sans-serif">SmartStudyPro · Homework support, science projects and practical learning.<br>If you did not request this, you can safely ignore this email.</td></tr>'
            . '</table><p style="margin:16px 0 0;color:#98a2b3;font:11px Arial,sans-serif">© ' . gmdate('Y') . ' SmartStudyPro</p></td></tr></table></body></html>';
    }

    public static function basic(string $subject, string $body): string
    {
        $paragraphs = preg_split('/\R{2,}/', trim($body)) ?: [trim($body)];
        return self::action($subject, $subject, 'there', $paragraphs, 'Visit SmartStudyPro', abs_url('/'));
    }

    private static function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
