<?php

declare(strict_types=1);

namespace App\Core;

final class EmailTemplate
{
    public static function action(string $title, string $preheader, string $greeting, array $paragraphs, string $buttonLabel, string $url, string $closing = 'The SmartStudyPro team'): string
    {
        $logo = self::escape(abs_url(asset('images/smartstudypro-logo.png')));
        $safeUrl = self::escape($url);
        $safeTitle = self::escape($title);
        $safeGreeting = self::escape($greeting);
        $safePreheader = self::escape($preheader);
        $safeButton = self::escape($buttonLabel);
        $safeClosing = self::escape($closing);
        $copy = '';
        foreach ($paragraphs as $paragraph) {
            $copy .= '<p style="margin:0 0 16px;color:#475467;font-family:Arial,Helvetica,sans-serif;font-size:15px;line-height:1.75">' . nl2br(self::escape((string) $paragraph), false) . '</p>';
        }

        return '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="color-scheme" content="light"><meta name="supported-color-schemes" content="light"><title>' . $safeTitle . '</title></head>'
            . '<body style="margin:0;padding:0;background-color:#f6f7fb;color:#202124;font-family:Arial,Helvetica,sans-serif;-webkit-text-size-adjust:100%">'
            . '<div style="display:none!important;visibility:hidden;opacity:0;color:transparent;height:0;width:0;max-height:0;max-width:0;overflow:hidden;mso-hide:all">' . $safePreheader . '</div>'
            . '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="width:100%;background-color:#f6f7fb"><tr><td align="center" style="padding:40px 16px">'
            . '<table role="presentation" width="600" cellspacing="0" cellpadding="0" border="0" style="width:100%;max-width:600px;border-collapse:separate;border-spacing:0;background-color:#ffffff;border:1px solid #e8eaf0;border-radius:12px;overflow:hidden">'
            . '<tr><td style="padding:27px 36px 24px;border-bottom:1px solid #eef0f4">'
            . '<img src="' . $logo . '" width="148" alt="SmartStudyPro" style="display:block;width:148px;max-width:100%;height:auto;border:0">'
            . '</td></tr>'
            . '<tr><td style="padding:38px 36px 18px">'
            . '<p style="margin:0 0 12px;color:#c65b00;font-family:Arial,Helvetica,sans-serif;font-size:11px;line-height:1.4;font-weight:700;letter-spacing:1.5px;text-transform:uppercase">SMART STUDY. REAL PROGRESS.</p>'
            . '<h1 style="margin:0 0 22px;color:#17134f;font-family:Arial,Helvetica,sans-serif;font-size:26px;line-height:1.3;font-weight:700;letter-spacing:-.4px">' . $safeTitle . '</h1>'
            . '<p style="margin:0 0 17px;color:#202124;font-family:Arial,Helvetica,sans-serif;font-size:15px;line-height:1.7">Hello ' . $safeGreeting . ',</p>'
            . $copy
            . '<table role="presentation" cellspacing="0" cellpadding="0" border="0" style="margin:28px 0 25px;border-collapse:separate"><tr><td align="center" bgcolor="#17134f" style="background-color:#17134f;border-radius:7px">'
            . '<a href="' . $safeUrl . '" style="display:inline-block;padding:14px 24px;border:1px solid #17134f;border-radius:7px;color:#ffffff;font-family:Arial,Helvetica,sans-serif;font-size:14px;line-height:1.2;font-weight:700;text-decoration:none">' . $safeButton . '</a>'
            . '</td></tr></table>'
            . '<p style="margin:0 0 9px;color:#667085;font-family:Arial,Helvetica,sans-serif;font-size:12px;line-height:1.6">If the button doesn’t work, copy and paste this link into your browser:</p>'
            . '<p style="margin:0 0 26px;padding:12px 14px;background-color:#f7f8fa;border:1px solid #eceef2;border-radius:6px;word-break:break-all;color:#344054;font-family:Arial,Helvetica,sans-serif;font-size:12px;line-height:1.6"><a href="' . $safeUrl . '" style="color:#34306f;text-decoration:underline">' . $safeUrl . '</a></p>'
            . '<p style="margin:0 0 5px;color:#475467;font-family:Arial,Helvetica,sans-serif;font-size:14px;line-height:1.6">Warm regards,</p>'
            . '<p style="margin:0;color:#202124;font-family:Arial,Helvetica,sans-serif;font-size:14px;line-height:1.6;font-weight:700">' . $safeClosing . '</p>'
            . '</td></tr>'
            . '<tr><td style="padding:0 36px;background-color:#fbfbfd"><table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0"><tr><td height="4" style="height:4px;background-color:#f3a33b;font-size:1px;line-height:1px">&nbsp;</td></tr></table></td></tr>'
            . '<tr><td style="padding:25px 36px 27px;border-top:1px solid #eef0f4;background-color:#fbfbfd">'
            . '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0"><tr><td align="left" style="padding:0 0 14px">'
            . '<p style="margin:0 0 7px;color:#17134f;font-family:Arial,Helvetica,sans-serif;font-size:14px;line-height:1.4;font-weight:700">A little progress goes a long way. ✨</p>'
            . '<p style="margin:0;color:#667085;font-family:Arial,Helvetica,sans-serif;font-size:12px;line-height:1.7">Keep curious, keep creating, and keep making things happen. We’re cheering you on.</p>'
            . '</td></tr><tr><td style="padding:13px 0;border-top:1px solid #e9eaf0;border-bottom:1px solid #e9eaf0">'
            . '<p style="margin:0 0 6px;color:#17134f;font-family:Arial,Helvetica,sans-serif;font-size:12px;line-height:1.5;font-weight:700">SMARTSTUDYPRO</p>'
            . '<p style="margin:0;color:#667085;font-family:Arial,Helvetica,sans-serif;font-size:11px;line-height:1.7">Homework support · Science projects · Courses &amp; products</p>'
            . '</td></tr><tr><td style="padding:13px 0 0">'
            . '<p style="margin:0 0 8px;color:#667085;font-family:Arial,Helvetica,sans-serif;font-size:11px;line-height:1.7">You’re receiving this service email because you have an account or requested an action on SmartStudyPro. Essential account, security and transaction emails can’t be switched off.</p>'
            . '<p style="margin:0 0 8px;font-family:Arial,Helvetica,sans-serif;font-size:11px;line-height:1.8"><a href="' . self::escape(abs_url('/dashboard/account#email-preferences')) . '" style="color:#34306f;text-decoration:underline;font-weight:700">Manage email preferences</a><span style="color:#98a2b3"> &nbsp;·&nbsp; </span><a href="' . self::escape(abs_url('/dashboard/account#email-preferences')) . '" style="color:#34306f;text-decoration:underline">Unsubscribe from news &amp; offers</a></p>'
            . '<p style="margin:0;color:#98a2b3;font-family:Arial,Helvetica,sans-serif;font-size:10px;line-height:1.7">If you didn’t request this email, you can safely ignore it.<br>© ' . gmdate('Y') . ' SmartStudyPro. All rights reserved.</p>'
            . '</td></tr></table></td></tr></table>'
            . '<p style="margin:15px 0 0;color:#98a2b3;font-family:Arial,Helvetica,sans-serif;font-size:10px;line-height:1.5">Made for curious minds, with care from the SmartStudyPro team.</p>'
            . '</td></tr></table></body></html>';
    }

    public static function basic(string $subject, string $body): string
    {
        $paragraphs = preg_split('/\\R{2,}/', trim($body)) ?: [trim($body)];
        return self::action($subject, $subject, 'there', $paragraphs, 'Visit SmartStudyPro', abs_url('/'));
    }

    private static function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
