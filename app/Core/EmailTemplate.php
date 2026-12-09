<?php

declare(strict_types=1);

namespace App\Core;

final class EmailTemplate
{
    private const FONT = "font-family:'Helvetica Neue',Helvetica,Arial,sans-serif;";

    public static function action(string $title, string $preheader, string $greeting, array $paragraphs, string $buttonLabel, string $url, string $closing = 'The SmartStudyPro team'): string
    {
        $f = self::FONT;
        $logo = self::escape(abs_url(asset('images/smartstudypro-logo.png')));
        $safeUrl = self::escape($url);
        $safeTitle = self::escape($title);
        $safeGreeting = self::escape($greeting);
        $safePreheader = self::escape($preheader);
        $safeButton = self::escape($buttonLabel);
        $safeClosing = self::escape($closing);
        $prefsUrl = self::escape(abs_url('/dashboard/account#email-preferences'));

        $copy = '';
        foreach ($paragraphs as $paragraph) {
            $copy .= '<p style="margin:0 0 16px;color:#3c4043;' . $f . 'font-size:16px;line-height:1.65">'
                . nl2br(self::escape((string) $paragraph), false) . '</p>';
        }

        return '<!doctype html><html lang="en"><head><meta charset="utf-8">'
            . '<meta name="viewport" content="width=device-width,initial-scale=1">'
            . '<meta name="color-scheme" content="light"><meta name="supported-color-schemes" content="light">'
            . '<title>' . $safeTitle . '</title></head>'
            . '<body style="margin:0;padding:0;background-color:#f6f7f9;color:#202124;' . $f . '-webkit-text-size-adjust:100%">'

            // Hidden preheader
            . '<div style="display:none!important;visibility:hidden;opacity:0;color:transparent;height:0;width:0;max-height:0;max-width:0;overflow:hidden;mso-hide:all">' . $safePreheader . '</div>'

            . '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="width:100%;background-color:#f6f7f9"><tr><td align="center" style="padding:32px 12px">'

            // Card
            . '<table role="presentation" width="560" cellspacing="0" cellpadding="0" border="0" style="width:100%;max-width:560px;border-collapse:separate;border-spacing:0;background-color:#ffffff;border:1px solid #dadce0;border-radius:10px">'

            // Logo (centered, Google-style)
            . '<tr><td align="center" style="padding:36px 40px 8px">'
            . '<img src="' . $logo . '" width="120" height="120" alt="SmartStudyPro" style="display:block;width:120px;height:auto;max-width:100%;border:0;outline:none;text-decoration:none">'
            . '</td></tr>'

            // Headline (big + bold, Spotify-style)
            . '<tr><td align="center" style="padding:20px 40px 8px">'
            . '<h1 style="margin:0;color:#1b1464;' . $f . 'font-size:30px;line-height:1.25;font-weight:700;letter-spacing:-.5px">' . $safeTitle . '</h1>'
            . '</td></tr>'

            // Body
            . '<tr><td style="padding:24px 40px 0">'
            . '<p style="margin:0 0 16px;color:#202124;' . $f . 'font-size:16px;line-height:1.65">Hi ' . $safeGreeting . ',</p>'
            . $copy
            . '</td></tr>'

            // Pill button
            . '<tr><td align="center" style="padding:12px 40px 8px">'
            . '<table role="presentation" cellspacing="0" cellpadding="0" border="0" style="border-collapse:separate"><tr>'
            . '<td align="center" bgcolor="#1b1464" style="background-color:#1b1464;border-radius:50px">'
            . '<a href="' . $safeUrl . '" style="display:inline-block;padding:15px 36px;border-radius:50px;color:#ffffff;' . $f . 'font-size:15px;line-height:1.2;font-weight:700;text-decoration:none;letter-spacing:.2px">' . $safeButton . '</a>'
            . '</td></tr></table>'
            . '</td></tr>'

            // Fallback link
            . '<tr><td style="padding:20px 40px 0">'
            . '<p style="margin:0 0 6px;color:#5f6368;' . $f . 'font-size:12px;line-height:1.6;text-align:center">Button not working? Paste this link into your browser:</p>'
            . '<p style="margin:0;word-break:break-all;text-align:center;' . $f . 'font-size:12px;line-height:1.6"><a href="' . $safeUrl . '" style="color:#1a73e8;text-decoration:none">' . $safeUrl . '</a></p>'
            . '</td></tr>'

            // Sign-off
            . '<tr><td style="padding:28px 40px 36px">'
            . '<p style="margin:0;color:#3c4043;' . $f . 'font-size:15px;line-height:1.6">Thanks,<br><span style="font-weight:700;color:#202124">' . $safeClosing . '</span></p>'
            . '</td></tr>'

            . '</table>'

            // Footer (outside the card, small and grey like Google)
            . '<table role="presentation" width="560" cellspacing="0" cellpadding="0" border="0" style="width:100%;max-width:560px"><tr><td align="center" style="padding:24px 24px 0">'
            . '<p style="margin:0 0 10px;color:#80868b;' . $f . 'font-size:12px;line-height:1.6">You received this email because you have an account with, or requested an action on, SmartStudyPro. Essential account, security and transaction emails can’t be switched off.</p>'
            . '<p style="margin:0 0 10px;' . $f . 'font-size:12px;line-height:1.6">'
            . '<a href="' . $prefsUrl . '" style="color:#5f6368;text-decoration:underline">Email preferences</a>'
            . '<span style="color:#bdc1c6">&nbsp;&nbsp;|&nbsp;&nbsp;</span>'
            . '<a href="' . $prefsUrl . '" style="color:#5f6368;text-decoration:underline">Unsubscribe from news &amp; offers</a></p>'
            . '<p style="margin:0 0 10px;color:#80868b;' . $f . 'font-size:12px;line-height:1.6">If you didn’t request this, you can safely ignore it.</p>'
            . '<p style="margin:0;color:#9aa0a6;' . $f . 'font-size:11px;line-height:1.6">© ' . gmdate('Y') . ' SmartStudyPro. All rights reserved.</p>'
            . '</td></tr></table>'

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