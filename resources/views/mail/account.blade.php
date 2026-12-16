<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <title>{{ $subject }}</title>
    <style>
        .action:hover, .action:focus { background-color: #941d19 !important; }
        @media only screen and (max-width: 480px) {
            .sheet { padding: 28px 20px !important; }
            .title { font-size: 28px !important; line-height: 34px !important; }
            .action { display: block !important; padding: 14px 10px !important; }
        }
    </style>
</head>
<body style="margin:0;padding:0;background-color:#fbf8f1;color:#26221f;">
    <div style="display:none;max-height:0;overflow:hidden;mso-hide:all;">
        {{ $greeting }}. Tautan ini berlaku selama {{ $minutes }} menit.
    </div>
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" bgcolor="#fbf8f1">
        <tr>
            <td align="center" style="padding:36px 12px;">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="max-width:540px;font-family:Arial,Helvetica,sans-serif;">
                    <tr>
                        <td align="center" style="padding-bottom:26px;">
                            <img src="{{ \App\Support\SeoMeta::PRODUCTION_URL }}/images/titip-momen-logo-web.png"
                                 alt="titip.moment" width="168" height="39"
                                 style="display:block;border:0;color:#c62620;font-size:22px;font-weight:bold;">
                        </td>
                    </tr>
                    <tr>
                        <td class="sheet" align="center" bgcolor="#fffefa" style="padding:40px 44px 30px;border:1px solid #e2dacf;border-radius:14px;">
                            <h1 class="title" style="margin:0 0 16px;font: bold 34px/41px Georgia,'Times New Roman',serif;letter-spacing:-0.8px;color:#26221f;">
                                {{ $greeting }}
                            </h1>
                            @foreach ($introLines as $line)
                                <p style="margin:0;font-size:16px;line-height:25px;color:#514b45;">{{ $line }}</p>
                            @endforeach
                            <p style="margin:28px 0 14px;">
                                <a class="action" href="{{ $actionUrl }}" style="display:inline-block;padding:14px 30px;border-radius:28px;background-color:#c62620;color:#ffffff;font:bold 16px/22px Arial,Helvetica,sans-serif;text-decoration:none;mso-padding-alt:14px 30px;">
                                    {{ $actionText }}
                                </a>
                            </p>
                            <p style="margin:0;font-size:14px;line-height:21px;color:#655d56;">
                                Tautan berlaku selama <strong>{{ $minutes }} menit</strong>.
                            </p>
                            <div style="margin-top:28px;padding-top:22px;border-top:1px solid #e2dacf;">
                                @foreach ($outroLines as $line)
                                    <p style="margin:0;font-size:14px;line-height:22px;color:#655d56;">{{ $line }}</p>
                                @endforeach
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <td align="center" style="padding-top:22px;font-size:14px;line-height:22px;color:#655d56;">
                            Butuh bantuan?
                            <a href="mailto:kontak@titipmoment.id" style="color:#655d56;text-decoration:underline;">kontak@titipmoment.id</a>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
