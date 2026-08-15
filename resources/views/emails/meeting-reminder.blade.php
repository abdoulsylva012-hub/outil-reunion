<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Rappel de réunion</title>
</head>
<body style="font-family: Arial, sans-serif; line-height: 1.6; color: #333;">
    <div style="max-width: 600px; margin: 0 auto; padding: 20px;">
        <!-- Header -->
        <div style="background-color: #f8f9fa; padding: 20px; border-radius: 5px; margin-bottom: 20px;">
            <h2 style="margin: 0; color: #2563eb;">Rappel de réunion</h2>
            <p style="margin: 5px 0 0 0; color: #6b7280; font-size: 14px;">
                Dans {{ $timeLabel }}
            </p>
        </div>

        <!-- Content -->
        <div style="padding: 20px; background-color: #ffffff; border: 1px solid #e5e7eb; border-radius: 5px; margin-bottom: 20px;">
            <!-- Meeting Title -->
            <h3 style="margin: 0 0 20px 0; color: #1f2937; font-size: 18px;">
                {{ $meeting->titre }}
            </h3>

            <!-- Meeting Details -->
            <div style="background-color: #f9fafb; padding: 15px; border-radius: 5px; margin-bottom: 20px;">
                <!-- Date and Time -->
                <div style="margin-bottom: 15px;">
                    <p style="margin: 0 0 5px 0; color: #6b7280; font-size: 12px; font-weight: 600; text-transform: uppercase;">
                        📅 Date et Heure
                    </p>
                    <p style="margin: 0; color: #1f2937; font-size: 16px; font-weight: 600;">
                        {{ $startTime }}
                    </p>
                </div>

                <!-- Room -->
                <div style="margin-bottom: 15px;">
                    <p style="margin: 0 0 5px 0; color: #6b7280; font-size: 12px; font-weight: 600; text-transform: uppercase;">
                        📍 Salle
                    </p>
                    <p style="margin: 0; color: #1f2937; font-size: 16px; font-weight: 600;">
                        {{ $salleInfo }}
                    </p>
                </div>

                <!-- Organizer -->
                <div>
                    <p style="margin: 0 0 5px 0; color: #6b7280; font-size: 12px; font-weight: 600; text-transform: uppercase;">
                        👤 Organisateur
                    </p>
                    <p style="margin: 0; color: #1f2937; font-size: 14px;">
                        {{ $meeting->organizer->name }}
                    </p>
                </div>
            </div>

            <!-- Agenda -->
            @if ($meeting->agenda)
                <div style="margin-bottom: 20px;">
                    <p style="margin: 0 0 10px 0; color: #6b7280; font-size: 12px; font-weight: 600; text-transform: uppercase;">
                        📋 Agenda
                    </p>
                    <p style="margin: 0; color: #1f2937; font-size: 14px; line-height: 1.5; white-space: pre-wrap;">
                        {{ $meeting->agenda }}
                    </p>
                </div>
            @endif

            <!-- CTA Button -->
            <div style="text-align: center; margin-top: 25px;">
                <a href="{{ $detailsUrl }}" style="display: inline-block; background-color: #2563eb; color: white; padding: 12px 30px; text-decoration: none; border-radius: 5px; font-weight: 600; font-size: 14px;">
                    Voir les détails
                </a>
            </div>
        </div>

        <!-- Footer -->
        <div style="text-align: center; padding-top: 20px; color: #6b7280; font-size: 12px; border-top: 1px solid #e5e7eb;">
            <p style="margin: 0;">
                Outil de Réunion - Rappel automatique
            </p>
            <p style="margin: 5px 0 0 0;">
                Ne pas répondre à cet email
            </p>
        </div>
    </div>
</body>
</html>
