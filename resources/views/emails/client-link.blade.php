<!DOCTYPE html>
<html lang="en">
<body style="margin:0;padding:24px;background:#f9fafb;font-family:Arial,Helvetica,sans-serif;color:#111827;">
    <div style="max-width:520px;margin:0 auto;background:#ffffff;border:1px solid #e5e7eb;border-radius:8px;padding:28px;">
        <p style="margin:0 0 16px;font-size:18px;font-weight:bold;color:#2563eb;">ScopeAnchor</p>

        <p style="margin:0 0 12px;font-size:15px;">Hello {{ $project->client_name }},</p>

        <p style="margin:0 0 20px;font-size:15px;line-height:1.6;">
            {{ $freelancerName }} has shared the scope of
            <strong>{{ $project->title }}</strong> with you. Please open the page below to read it and
            approve it, or ask for changes.
        </p>

        <p style="margin:0 0 20px;">
            <a href="{{ $url }}" style="display:inline-block;background:#2563eb;color:#ffffff;text-decoration:none;padding:10px 20px;border-radius:6px;font-size:14px;">
                Review the scope
            </a>
        </p>

        <p style="margin:0 0 8px;font-size:13px;color:#6b7280;">
            This link works until {{ $expiresAt }}. If the button does not work, copy this address into your browser:
        </p>
        <p style="margin:0 0 20px;font-size:13px;word-break:break-all;color:#2563eb;">{{ $url }}</p>

        <p style="margin:0;font-size:12px;color:#9ca3af;">
            If you were not expecting this email, you can ignore it.
        </p>
    </div>
</body>
</html>
