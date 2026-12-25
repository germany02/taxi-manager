<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>Alertes Taxi Manager</title>
</head>
<body style="margin:0;padding:24px;background:#f4f7fb;font-family:Arial,sans-serif;color:#1e293b;">
    <div style="max-width:640px;margin:0 auto;background:#ffffff;border:1px solid #dbe3ee;border-radius:16px;overflow:hidden;">
        <div style="background:#092849;color:#ffffff;padding:18px 24px;font-size:18px;font-weight:700;">
            Alertes de votre espace
        </div>
        <div style="padding:24px;">
            <p style="margin:0 0 16px;">Bonjour {{ $owner->name }},</p>
            <p style="margin:0 0 20px;">Voici les alertes actuellement ouvertes sur Taxi Manager.</p>
            @foreach ($alerts as $alert)
                <div style="margin:0 0 12px;padding:12px 14px;border:1px solid #f0e0a8;background:#fff2cc;border-radius:12px;">
                    <p style="margin:0 0 4px;font-weight:700;color:#7a5b00;">{{ $alert['title'] }}</p>
                    <p style="margin:0;color:#7a5b00;">{{ $alert['message'] }}</p>
                </div>
            @endforeach
            <p style="margin:20px 0 0;">
                <a href="{{ route('alerts') }}" style="display:inline-block;background:#163a6b;color:#ffffff;text-decoration:none;padding:10px 16px;border-radius:8px;">Voir les alertes</a>
            </p>
        </div>
    </div>
</body>
</html>
