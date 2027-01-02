<?php

declare(strict_types=1);

namespace App\System\Domain;

final class EmailTemplateCatalog
{
    public const string KEY_PERMIT_VERIFICATION = 'permit_verification';
    public const string KEY_HISTORY_MAGIC_LINK = 'history_magic_link';
    public const string KEY_PAYMENT_CONFIRMED = 'payment_confirmed';
    public const string KEY_PAYMENT_REMINDER = 'payment_reminder';

    /** @var array<string, EmailTemplateDefinition>|null */
    private ?array $definitions = null;

    /**
     * @return list<EmailTemplateDefinition>
     */
    public function all(): array
    {
        return array_values($this->definitionsMap());
    }

    public function has(string $key): bool
    {
        return isset($this->definitionsMap()[$key]);
    }

    public function get(string $key): EmailTemplateDefinition
    {
        $map = $this->definitionsMap();
        if (!isset($map[$key])) {
            throw new EmailTemplateDomainException(sprintf('Unbekannte E-Mail-Vorlage "%s".', $key));
        }

        return $map[$key];
    }

    /**
     * @return array<string, EmailTemplateDefinition>
     */
    private function definitionsMap(): array
    {
        if ($this->definitions !== null) {
            return $this->definitions;
        }

        $items = [
            new EmailTemplateDefinition(
                key: self::KEY_PERMIT_VERIFICATION,
                label: 'Antragsbestaetigung (Double-Opt-In)',
                description: 'Wird nach dem oeffentlichen Antrag mit Bestaetigungslink und 6-stelligem Kurzcode versendet.',
                defaultSubject: '[{{vereinsname}}] Bitte bestaetigen Sie Ihren Antrag auf Einfahrgenehmigung',
                defaultBody: implode("\n", [
                    'Guten Tag {{name}},',
                    '',
                    'bitte bestaetigen Sie Ihre E-Mail-Adresse, um Ihren Antrag auf Einfahrgenehmigung abzuschliessen.',
                    '',
                    'Vorlage: {{vorlage}}',
                    'Zeitraum: {{gueltig_von}} bis {{gueltig_bis}} | Parzelle: {{parzelle}} | Gebuehr: {{betrag}}',
                    '{{rabatt_hinweis}}',
                    '',
                    'Direktlink zur Bestaetigung:',
                    '{{link}}',
                    '',
                    'Alternativ koennen Sie diesen 6-stelligen Bestaetigungscode auf der Webseite eingeben: {{kurzcode}}',
                    'Gueltig bis: {{ablauf_am}} Uhr ({{gueltigkeit_minuten}} Minuten)',
                ]),
                placeholders: [
                    new EmailTemplatePlaceholder('vereinsname', 'Name des Vereins bzw. der Anlage', 'KGA Musterverein e.V.'),
                    new EmailTemplatePlaceholder('name', 'Vor- und Nachname der antragstellenden Person', 'Max Mustermann'),
                    new EmailTemplatePlaceholder('vorlage', 'Bezeichnung der gewaehlten Genehmigungsvorlage', 'Standard (7 Tage)'),
                    new EmailTemplatePlaceholder('gueltig_von', 'Startdatum der Genehmigung (TT.MM.JJJJ)', '01.05.2026'),
                    new EmailTemplatePlaceholder('gueltig_bis', 'Enddatum der Genehmigung (TT.MM.JJJJ)', '07.05.2026'),
                    new EmailTemplatePlaceholder('parzelle', 'Parzellennummer', '42'),
                    new EmailTemplatePlaceholder('betrag', 'Zu zahlender Betrag inkl. Waehrung', '3,00 EUR'),
                    new EmailTemplatePlaceholder('rabatt_hinweis', 'Optionale Gutschein- und Rabattzeile (leer ohne Gutschein)', 'Gutschein: KGA-TEST (Rabatt: -1,50 EUR, regulaer: 4,50 EUR)'),
                    new EmailTemplatePlaceholder('link', 'Persoenlicher Bestaetigungslink (/verify?token=...)', 'https://beispiel.test/verify?token=0123456789abcdef'),
                    new EmailTemplatePlaceholder('kurzcode', '6-stelliger numerischer Bestaetigungscode', '123456'),
                    new EmailTemplatePlaceholder('ablauf_am', 'Ablaufzeitpunkt von Link und Kurzcode (Europe/Berlin)', '01.05.2026 14:30'),
                    new EmailTemplatePlaceholder('gueltigkeit_minuten', 'Gueltigkeitsdauer in Minuten', '30'),
                ],
            ),
            new EmailTemplateDefinition(
                key: self::KEY_HISTORY_MAGIC_LINK,
                label: 'Zugangslink Verlauf (Self-Service)',
                description: 'Einmaliger Magic-Link fuer den Bereich "Meine Genehmigungen" (/history).',
                defaultSubject: '[{{vereinsname}}] Ihr Zugangslink zu Ihren Einfahrgenehmigungen',
                defaultBody: implode("\n", [
                    'Guten Tag,',
                    '',
                    'ueber folgenden persoenlichen Einmal-Link koennen Sie Ihre bisherigen Einfahrgenehmigungen einsehen und als PDF herunterladen:',
                    '{{link}}',
                    '',
                    'Dieser Link ist einmalig verwendbar und gueltig bis {{ablauf_am}} Uhr ({{gueltigkeit_minuten}} Minuten).',
                    '',
                    'Falls Sie keinen Zugangslink angefordert haben, koennen Sie diese E-Mail ignorieren.',
                ]),
                placeholders: [
                    new EmailTemplatePlaceholder('vereinsname', 'Name des Vereins bzw. der Anlage', 'KGA Musterverein e.V.'),
                    new EmailTemplatePlaceholder('link', 'Persoenlicher Einmal-Zugangslink (/history/access?token=...)', 'https://beispiel.test/history/access?token=0123456789abcdef'),
                    new EmailTemplatePlaceholder('ablauf_am', 'Ablaufzeitpunkt des Links (Europe/Berlin)', '01.05.2026 14:30'),
                    new EmailTemplatePlaceholder('gueltigkeit_minuten', 'Gueltigkeitsdauer in Minuten', '30'),
                ],
            ),
            new EmailTemplateDefinition(
                key: self::KEY_PAYMENT_CONFIRMED,
                label: 'Zahlungsbestaetigung',
                description: 'Wird optional versendet, sobald eine Genehmigung im Finanzbereich als bezahlt verbucht wird.',
                defaultSubject: '[{{vereinsname}}] Zahlungsbestaetigung fuer Genehmigung {{code}}',
                defaultBody: implode("\n", [
                    'Guten Tag {{name}},',
                    '',
                    'wir bestaetigen den Zahlungseingang fuer Ihre Einfahrgenehmigung {{code}}.',
                    '',
                    'Vorlage: {{vorlage}}',
                    'Parzelle: {{parzelle}}',
                    'Zeitraum: {{gueltig_von}} bis {{gueltig_bis}}',
                    'Bezahlter Betrag: {{betrag}}',
                    'Zahlungsdatum: {{bezahlt_am}}',
                    '',
                    'Vielen Dank fuer Ihre Zahlung.',
                ]),
                placeholders: [
                    new EmailTemplatePlaceholder('vereinsname', 'Name des Vereins bzw. der Anlage', 'KGA Musterverein e.V.'),
                    new EmailTemplatePlaceholder('name', 'Vor- und Nachname der antragstellenden Person', 'Max Mustermann'),
                    new EmailTemplatePlaceholder('code', 'Eindeutiger Genehmigungscode', 'ZM42AB12'),
                    new EmailTemplatePlaceholder('vorlage', 'Bezeichnung der Genehmigungsvorlage', 'Standard (7 Tage)'),
                    new EmailTemplatePlaceholder('parzelle', 'Parzellennummer', '42'),
                    new EmailTemplatePlaceholder('gueltig_von', 'Startdatum der Genehmigung (TT.MM.JJJJ)', '01.05.2026'),
                    new EmailTemplatePlaceholder('gueltig_bis', 'Enddatum der Genehmigung (TT.MM.JJJJ)', '07.05.2026'),
                    new EmailTemplatePlaceholder('betrag', 'Bezahlter Betrag inkl. Waehrung', '3,00 EUR'),
                    new EmailTemplatePlaceholder('bezahlt_am', 'Verbucht am (TT.MM.JJJJ, Europe/Berlin)', '02.05.2026'),
                ],
            ),
            new EmailTemplateDefinition(
                key: self::KEY_PAYMENT_REMINDER,
                label: 'Zahlungserinnerung',
                description: 'Wird bei Einzel-, Sammel- oder automatischen Cron-Zahlungserinnerungen versendet.',
                defaultSubject: '[{{vereinsname}}] Zahlungserinnerung fuer Genehmigung {{code}}',
                defaultBody: implode("\n", [
                    'Guten Tag {{name}},',
                    '',
                    'fuer Ihre Einfahrgenehmigung {{code}} wurde bislang noch kein Zahlungseingang verbucht.',
                    '',
                    'Vorlage: {{vorlage}}',
                    'Parzelle: {{parzelle}}',
                    'Zeitraum: {{gueltig_von}} bis {{gueltig_bis}}',
                    'Offener Betrag: {{betrag}}',
                    'Faellig am: {{faellig_am}}',
                    'Verwendungszweck: {{verwendungszweck}}',
                    '',
                    'Bitte ueberweisen Sie den offenen Betrag unter Angabe des Verwendungszwecks. Falls Sie den Betrag bereits ueberwiesen haben, betrachten Sie diese Erinnerung bitte als gegenstandslos.',
                ]),
                placeholders: [
                    new EmailTemplatePlaceholder('vereinsname', 'Name des Vereins bzw. der Anlage', 'KGA Musterverein e.V.'),
                    new EmailTemplatePlaceholder('name', 'Vor- und Nachname der antragstellenden Person', 'Max Mustermann'),
                    new EmailTemplatePlaceholder('code', 'Eindeutiger Genehmigungscode', 'ZM42AB12'),
                    new EmailTemplatePlaceholder('vorlage', 'Bezeichnung der Genehmigungsvorlage', 'Standard (7 Tage)'),
                    new EmailTemplatePlaceholder('parzelle', 'Parzellennummer', '42'),
                    new EmailTemplatePlaceholder('gueltig_von', 'Startdatum der Genehmigung (TT.MM.JJJJ)', '01.05.2026'),
                    new EmailTemplatePlaceholder('gueltig_bis', 'Enddatum der Genehmigung (TT.MM.JJJJ)', '07.05.2026'),
                    new EmailTemplatePlaceholder('betrag', 'Offener Betrag inkl. Waehrung', '3,00 EUR'),
                    new EmailTemplatePlaceholder('faellig_am', 'Faelligkeitsdatum (TT.MM.JJJJ, Europe/Berlin)', '15.05.2026'),
                    new EmailTemplatePlaceholder('verwendungszweck', 'SEPA-Verwendungszweck (EFG-...)', 'EFG-ZM42AB12-Mustermann-Max'),
                ],
            ),
        ];

        $map = [];
        foreach ($items as $item) {
            $map[$item->key] = $item;
        }

        $this->definitions = $map;

        return $map;
    }
}
