<?php

declare(strict_types=1);

namespace App\Identity\Domain;

final class PermissionCatalog
{
    public const string WILDCARD = '*';
    public const string SUPERADMIN_ATTRIBUTE = 'SUPERADMIN';

    public const string ADMIN_ACCESS = 'admin.access';
    public const string PERMITS_MANAGE = 'permits.manage';
    public const string PERMITS_VIEW = 'permits.view';
    public const string PERMITS_CREATE = 'permits.create';
    public const string PERMITS_SUSPEND = 'permits.suspend';
    public const string PERMITS_PRINT = 'permits.print';
    public const string VOUCHERS_MANAGE = 'vouchers.manage';
    public const string VOUCHERS_VIEW = 'vouchers.view';
    public const string VOUCHERS_CREATE = 'vouchers.create';
    public const string VOUCHERS_SUSPEND = 'vouchers.suspend';
    public const string VOUCHERS_DELETE = 'vouchers.delete';
    public const string FINANCE_MANAGE = 'finance.manage';
    public const string FINANCE_VIEW = 'finance.view';
    public const string FINANCE_MARK_PAID = 'finance.mark_paid';
    public const string FINANCE_EXPORT = 'finance.export';
    public const string STATS_VIEW = 'stats.view';
    public const string STATS_CHARTS = 'stats.charts';
    public const string STATS_RANKING = 'stats.ranking';
    public const string PRIVACY_EMAILS_VIEW = 'privacy.emails.view';
    public const string PRIVACY_FINANCE_VIEW = 'privacy.finance.view';
    public const string TEMPLATE_MANAGE = 'template.manage';
    public const string SYSTEM_USERS_MANAGE = 'system.users.manage';
    public const string SYSTEM_ROLES_MANAGE = 'system.roles.manage';
    public const string SYSTEM_MANAGE = 'system.manage';
    public const string SYSTEM_SETTINGS_MANAGE = 'system.settings.manage';
    public const string SYSTEM_LOGS_VIEW = 'system.logs.view';
    public const string SYSTEM_AUDIT_VIEW = 'system.audit.view';
    public const string SYSTEM_AUDIT_VIEW_SUPERADMIN = 'system.audit.view_superadmin';

    public const string ROLE_ADMIN_ID = 'role_admin';
    public const string ROLE_FINANCE_ID = 'role_finance';
    public const string ROLE_SUPPORT_ID = 'role_support';
    public const string ROLE_INSPECTOR_ID = 'role_inspector';

    /** @var array<string, PermissionDefinition>|null */
    private static ?array $cache = null;

    /**
     * @return array<string, PermissionDefinition>
     */
    public static function all(): array
    {
        if (self::$cache !== null) {
            return self::$cache;
        }

        $definitions = [
            // Basis-Zugriff
            new PermissionDefinition(
                key: self::ADMIN_ACCESS,
                group: 'Basis-Zugriff',
                label: 'Zugriff auf den internen Verwaltungsbereich',
                hint: 'Grundrecht fuer den Zugang zum internen Dashboard und allen freigegebenen Verwaltungsfunktionen.',
            ),

            // Genehmigungen
            new PermissionDefinition(
                key: self::PERMITS_MANAGE,
                group: 'Genehmigungen',
                label: 'Vollzugriff auf Genehmigungen (Sammelrecht)',
                hint: 'Umfasst alle Genehmigungsrechte inkl. Ansehen, Ausstellen, Sperren, Drucken und Exportieren.',
                impliedKeys: [
                    self::PERMITS_VIEW,
                    self::PERMITS_CREATE,
                    self::PERMITS_SUSPEND,
                    self::PERMITS_PRINT,
                    'permits.export.active',
                    'permits.export.future',
                    'permits.export.active_future',
                    'permits.export.expired',
                    'permits.export.all',
                ],
            ),
            new PermissionDefinition(
                key: self::PERMITS_VIEW,
                group: 'Genehmigungen',
                label: 'Alle Genehmigungen ansehen',
                hint: 'Erlaubt die Suche und Einsicht bestehender Einfahrgenehmigungen.',
            ),
            new PermissionDefinition(
                key: self::PERMITS_CREATE,
                group: 'Genehmigungen',
                label: 'Genehmigungen manuell ausstellen',
                hint: 'Erlaubt das manuelle Anlegen neuer Genehmigungen fuer Parzellen und Besucher.',
            ),
            new PermissionDefinition(
                key: self::PERMITS_SUSPEND,
                group: 'Genehmigungen',
                label: 'Genehmigungen sperren und entsperren',
                hint: 'Erlaubt das voruebergehende oder dauerhafte Sperren sowie Reaktivieren von Genehmigungen.',
            ),
            new PermissionDefinition(
                key: self::PERMITS_PRINT,
                group: 'Genehmigungen',
                label: 'Genehmigungen drucken und als PDF speichern',
                hint: 'Erlaubt den Abruf druckfaehiger PDF-Ausweise mit QR-Code.',
            ),
            new PermissionDefinition(
                key: 'permits.export.active',
                group: 'Genehmigungen',
                label: 'Export: Aktive Genehmigungen',
                hint: 'Erlaubt den Export aktuell gueltiger Genehmigungen.',
            ),
            new PermissionDefinition(
                key: 'permits.export.future',
                group: 'Genehmigungen',
                label: 'Export: Zukuenftige Genehmigungen',
                hint: 'Erlaubt den Export geplanter, zukuenftig gueltiger Genehmigungen.',
            ),
            new PermissionDefinition(
                key: 'permits.export.active_future',
                group: 'Genehmigungen',
                label: 'Export: Aktive und zukuenftige Genehmigungen',
                hint: 'Erlaubt den kombinierten Export aktueller und zukuenftiger Genehmigungen.',
            ),
            new PermissionDefinition(
                key: 'permits.export.expired',
                group: 'Genehmigungen',
                label: 'Export: Abgelaufene Genehmigungen',
                hint: 'Erlaubt den Export bereits abgelaufener Genehmigungen.',
            ),
            new PermissionDefinition(
                key: 'permits.export.all',
                group: 'Genehmigungen',
                label: 'Export: Alle Genehmigungen (ohne Zeitfilter)',
                hint: 'Erlaubt den vollstaendigen Export aller Genehmigungen unabhaengig vom Zeitraum.',
            ),

            // Vorlagen
            new PermissionDefinition(
                key: self::TEMPLATE_MANAGE,
                group: 'Vorlagen',
                label: 'Alle Ausstellungsvorlagen nutzen (Sammelrecht)',
                hint: 'Schaltet alle Standard-, Dauerkarten- und Spezialvorlagen fuer die Ausstellung frei.',
                impliedKeys: [
                    'template.std_7',
                    'template.std_14',
                    'template.std_30',
                    'template.perm_3',
                    'template.perm_6',
                    'template.perm_9',
                    'template.perm_12',
                    'template.custom_std',
                    'template.custom_perm',
                    'template.std_klause',
                ],
            ),
            new PermissionDefinition(
                key: 'template.std_7',
                group: 'Vorlagen',
                label: 'Vorlage: Ausnahme 7 Tage',
                hint: 'Erlaubt die Auswahl der 7-Tage-Ausnahmevorlage.',
            ),
            new PermissionDefinition(
                key: 'template.std_14',
                group: 'Vorlagen',
                label: 'Vorlage: Ausnahme 14 Tage',
                hint: 'Erlaubt die Auswahl der 14-Tage-Ausnahmevorlage.',
            ),
            new PermissionDefinition(
                key: 'template.std_30',
                group: 'Vorlagen',
                label: 'Vorlage: Ausnahme 30 Tage',
                hint: 'Erlaubt die Auswahl der 30-Tage-Ausnahmevorlage.',
            ),
            new PermissionDefinition(
                key: 'template.perm_3',
                group: 'Vorlagen',
                label: 'Vorlage: Dauerkarte 1 Quartal',
                hint: 'Erlaubt die Auswahl der Dauerkarte fuer 1 Quartal (3 Monate).',
            ),
            new PermissionDefinition(
                key: 'template.perm_6',
                group: 'Vorlagen',
                label: 'Vorlage: Dauerkarte 2 Quartale',
                hint: 'Erlaubt die Auswahl der Dauerkarte fuer 2 Quartale (6 Monate).',
            ),
            new PermissionDefinition(
                key: 'template.perm_9',
                group: 'Vorlagen',
                label: 'Vorlage: Dauerkarte 3 Quartale',
                hint: 'Erlaubt die Auswahl der Dauerkarte fuer 3 Quartale (9 Monate).',
            ),
            new PermissionDefinition(
                key: 'template.perm_12',
                group: 'Vorlagen',
                label: 'Vorlage: Dauerkarte 4 Quartale',
                hint: 'Erlaubt die Auswahl der Dauerkarte fuer 4 Quartale (12 Monate).',
            ),
            new PermissionDefinition(
                key: 'template.custom_std',
                group: 'Vorlagen',
                label: 'Vorlage: Spezialzeitraum Standard',
                hint: 'Erlaubt frei definierbare Zeitraeume fuer Standard-Genehmigungen.',
            ),
            new PermissionDefinition(
                key: 'template.custom_perm',
                group: 'Vorlagen',
                label: 'Vorlage: Spezialzeitraum Dauerkarte',
                hint: 'Erlaubt frei definierbare Zeitraeume fuer Dauerkarten.',
            ),
            new PermissionDefinition(
                key: 'template.std_klause',
                group: 'Vorlagen',
                label: 'Vorlage: Spezialzeitraum Klause',
                hint: 'Erlaubt die Ausstellung spezieller Genehmigungen fuer die Klause.',
            ),

            // Gutscheine
            new PermissionDefinition(
                key: self::VOUCHERS_MANAGE,
                group: 'Gutscheine',
                label: 'Vollzugriff auf Gutscheine (Sammelrecht)',
                hint: 'Umfasst das Ansehen, Erstellen, Aktivieren/Deaktivieren und Loeschen von Gutscheinen.',
                impliedKeys: [
                    self::VOUCHERS_VIEW,
                    self::VOUCHERS_CREATE,
                    self::VOUCHERS_SUSPEND,
                    self::VOUCHERS_DELETE,
                ],
            ),
            new PermissionDefinition(
                key: self::VOUCHERS_VIEW,
                group: 'Gutscheine',
                label: 'Gutschein-Uebersicht ansehen',
                hint: 'Erlaubt die Einsicht aller vorhandenen Gutscheincodes und Einloesungen.',
            ),
            new PermissionDefinition(
                key: self::VOUCHERS_CREATE,
                group: 'Gutscheine',
                label: 'Neue Gutscheine erzeugen',
                hint: 'Erlaubt das Anlegen neuer Wert- oder Einmalgutscheine.',
            ),
            new PermissionDefinition(
                key: self::VOUCHERS_SUSPEND,
                group: 'Gutscheine',
                label: 'Gutscheine aktivieren und deaktivieren',
                hint: 'Erlaubt das Sperren oder Freigeben bestehender Gutscheine.',
            ),
            new PermissionDefinition(
                key: self::VOUCHERS_DELETE,
                group: 'Gutscheine',
                label: 'Gutscheine unwiderruflich loeschen',
                hint: 'Erlaubt das endgueltige Entfernen nicht benoetigter Gutscheine.',
            ),

            // Finanzen
            new PermissionDefinition(
                key: self::FINANCE_MANAGE,
                group: 'Finanzen',
                label: 'Vollzugriff auf Finanzen (Sammelrecht)',
                hint: 'Umfasst Zahlungsuebersicht, Bestaetigungen, Kontoauszugs-Importe, Mollie und Kassen-Exporte.',
                impliedKeys: [
                    self::FINANCE_VIEW,
                    self::FINANCE_MARK_PAID,
                    'finance.bank_import',
                    'finance.camt_import',
                    'finance.mollie.manage',
                    self::FINANCE_EXPORT,
                ],
            ),
            new PermissionDefinition(
                key: self::FINANCE_VIEW,
                group: 'Finanzen',
                label: 'Zahlungsuebersicht ansehen',
                hint: 'Erlaubt die Einsicht offener und bezahlter Gebuehren.',
            ),
            new PermissionDefinition(
                key: self::FINANCE_MARK_PAID,
                group: 'Finanzen',
                label: 'Zahlungen manuell bestaetigen',
                hint: 'Erlaubt das manuelle Verbuchen eingegangener Bar- oder Ueberweisungszahlungen.',
            ),
            new PermissionDefinition(
                key: 'finance.bank_import',
                group: 'Finanzen',
                label: 'Kontoauszuege importieren (CSV)',
                hint: 'Erlaubt den CSV-Import von Bankumsaetzen zum automatischen Zahlungsabgleich.',
            ),
            new PermissionDefinition(
                key: 'finance.camt_import',
                group: 'Finanzen',
                label: 'Bankumsaetze importieren (CAMT / Berliner Sparkasse)',
                hint: 'Erlaubt den strukturierten CAMT-XML-Import von Kontoauszuegen.',
            ),
            new PermissionDefinition(
                key: 'finance.mollie.manage',
                group: 'Finanzen',
                label: 'Online-Zahlungen (Mollie) verwalten',
                hint: 'Erlaubt die Verwaltung von Mollie-Zahlungsstatus, Rueckerstattungen und Abgleichen.',
            ),
            new PermissionDefinition(
                key: self::FINANCE_EXPORT,
                group: 'Finanzen',
                label: 'Finanzdaten fuer die Kasse exportieren',
                hint: 'Erlaubt den Export von Einnahmen- und Zahlungslisten fuer die Buchhaltung.',
            ),

            // Statistiken
            new PermissionDefinition(
                key: self::STATS_VIEW,
                group: 'Statistiken',
                label: 'Statistiken ansehen',
                hint: 'Erlaubt den Zugriff auf allgemeine Kennzahlen und Auswertungen.',
            ),
            new PermissionDefinition(
                key: self::STATS_CHARTS,
                group: 'Statistiken',
                label: 'Wachstums-Diagramme ansehen',
                hint: 'Zeigt zeitliche Verlaeufe und Diagramme (schliesst stats.view mit ein).',
                impliedKeys: [self::STATS_VIEW],
            ),
            new PermissionDefinition(
                key: self::STATS_RANKING,
                group: 'Statistiken',
                label: 'Parzellen-Auswertung (Ranking) ansehen',
                hint: 'Zeigt Auswertungen pro Parzelle (schliesst stats.view mit ein).',
                impliedKeys: [self::STATS_VIEW],
            ),

            // Datenschutz
            new PermissionDefinition(
                key: self::PRIVACY_FINANCE_VIEW,
                group: 'Datenschutz',
                label: 'Betraege und Umsaetze unverschleiert anzeigen',
                hint: 'Ohne dieses Recht werden sensible Finanzsummen in Uebersichten maskiert.',
            ),
            new PermissionDefinition(
                key: self::PRIVACY_EMAILS_VIEW,
                group: 'Datenschutz',
                label: 'E-Mail-Adressen im Klartext anzeigen',
                hint: 'Ohne dieses Recht werden E-Mail-Adressen von Antragstellern gekuerzt dargestellt.',
            ),

            // Verwaltung
            new PermissionDefinition(
                key: self::SYSTEM_USERS_MANAGE,
                group: 'Verwaltung',
                label: 'Benutzerkonten verwalten (inkl. Direktrechte)',
                hint: 'Erlaubt das Anlegen, Bearbeiten und Deaktivieren von Konten sowie Zuweisen von Direktrechten.',
                impliedKeys: [self::ADMIN_ACCESS],
            ),
            new PermissionDefinition(
                key: self::SYSTEM_ROLES_MANAGE,
                group: 'Verwaltung',
                label: 'Rollen und Rechte verwalten',
                hint: 'Erlaubt das Erstellen und Bearbeiten von Rollen innerhalb der eigenen Berechtigungen.',
                impliedKeys: [self::ADMIN_ACCESS],
            ),

            // System
            new PermissionDefinition(
                key: self::SYSTEM_MANAGE,
                group: 'System',
                label: 'Vollzugriff auf Systemfunktionen (Sammelrecht)',
                hint: 'Umfasst alle Systemrechte ausser der Einsicht in Superadmin-Audit-Eintraege.',
                impliedKeys: [
                    self::ADMIN_ACCESS,
                    self::SYSTEM_USERS_MANAGE,
                    self::SYSTEM_ROLES_MANAGE,
                    self::SYSTEM_SETTINGS_MANAGE,
                    self::SYSTEM_LOGS_VIEW,
                    self::SYSTEM_AUDIT_VIEW,
                    'system.backup.manage',
                    'system.maintenance.execute',
                    'system.update.execute',
                ],
            ),
            new PermissionDefinition(
                key: self::SYSTEM_SETTINGS_MANAGE,
                group: 'System',
                label: 'Vereinseinstellungen und Fristen bearbeiten',
                hint: 'Erlaubt Aenderungen an Vereinsdaten, Gebuehren, Fristen und E-Mail-Vorlagen.',
            ),
            new PermissionDefinition(
                key: self::SYSTEM_LOGS_VIEW,
                group: 'System',
                label: 'E-Mail- und Systemprotokolle ansehen',
                hint: 'Erlaubt die Einsicht in technische Versand- und Systemprotokolle.',
            ),
            new PermissionDefinition(
                key: self::SYSTEM_AUDIT_VIEW,
                group: 'System',
                label: 'Aenderungsprotokoll (Audit-Log) ansehen',
                hint: 'Erlaubt die Einsicht nachvollziehbarer Aenderungen an Daten und Rechten.',
            ),
            new PermissionDefinition(
                key: self::SYSTEM_AUDIT_VIEW_SUPERADMIN,
                group: 'System',
                label: 'Superadmin-Eintraege im Audit-Log sichtbar machen',
                hint: 'Wird weder durch system.manage noch durch den Platzhalter * vererbt. Vergabe nur durch Superadmin.',
                assignableByNonSuperadmin: false,
            ),
            new PermissionDefinition(
                key: 'system.backup.manage',
                group: 'System',
                label: 'Sicherungen erstellen und wiederherstellen',
                hint: 'Erlaubt das Erzeugen, Herunterladen und Einspielen von Datenbanksicherungen.',
            ),
            new PermissionDefinition(
                key: 'system.maintenance.execute',
                group: 'System',
                label: 'Wartungsarbeiten und Aufgaben ausfuehren',
                hint: 'Erlaubt Wartungslaeufe wie Cache-Bereinigung oder Bereinigungsaufgaben.',
            ),
            new PermissionDefinition(
                key: 'system.update.execute',
                group: 'System',
                label: 'System-Aktualisierungen durchfuehren',
                hint: 'Erlaubt das Anwenden von System- und Datenbank-Aktualisierungen.',
            ),
        ];

        $indexed = [];
        foreach ($definitions as $definition) {
            $indexed[$definition->key] = $definition;
        }

        self::$cache = $indexed;

        return self::$cache;
    }

    /**
     * @return array<string, list<PermissionDefinition>>
     */
    public static function grouped(): array
    {
        $grouped = [];
        foreach (self::all() as $definition) {
            $grouped[$definition->group][] = $definition;
        }

        return $grouped;
    }

    public static function has(string $key): bool
    {
        return isset(self::all()[$key]);
    }

    public static function get(string $key): ?PermissionDefinition
    {
        return self::all()[$key] ?? null;
    }

    /**
     * @param list<string> $keys
     *
     * @return list<string>
     */
    public static function filterValid(array $keys, bool $allowWildcard = false): array
    {
        $seen = [];
        $result = [];

        foreach ($keys as $key) {
            $trimmed = trim($key);
            if ($trimmed === '' || isset($seen[$trimmed])) {
                continue;
            }

            if ($trimmed === self::WILDCARD) {
                if ($allowWildcard) {
                    $seen[$trimmed] = true;
                    $result[] = $trimmed;
                }
                continue;
            }

            if (self::has($trimmed)) {
                $seen[$trimmed] = true;
                $result[] = $trimmed;
            }
        }

        return $result;
    }

    /**
     * @return list<array{id: string, name: string, description: string, isSystem: bool, permissions: list<string>}>
     */
    public static function defaultRoles(): array
    {
        return [
            [
                'id' => self::ROLE_ADMIN_ID,
                'name' => 'Administrator',
                'description' => 'Vollzugriff auf alle Verwaltungsfunktionen (ohne automatische Einsicht in Superadmin-Audit-Eintraege).',
                'isSystem' => true,
                'permissions' => [self::WILDCARD],
            ],
            [
                'id' => self::ROLE_FINANCE_ID,
                'name' => 'Finanzen',
                'description' => 'Zahlungspruefung, Kassen-Exporte, Gutscheine, Statistiken und Genehmigungsverwaltung.',
                'isSystem' => true,
                'permissions' => [
                    self::ADMIN_ACCESS,
                    'finance.export',
                    'finance.mark_paid',
                    'finance.view',
                    'permits.create',
                    'permits.print',
                    'permits.suspend',
                    'permits.view',
                    'privacy.emails.view',
                    'privacy.finance.view',
                    'stats.charts',
                    'stats.ranking',
                    'stats.view',
                    'template.custom_perm',
                    'template.custom_std',
                    'template.manage',
                    'template.perm_12',
                    'template.perm_3',
                    'template.perm_6',
                    'template.perm_9',
                    'template.std_14',
                    'template.std_30',
                    'template.std_7',
                    self::VOUCHERS_CREATE,
                    self::VOUCHERS_DELETE,
                    self::VOUCHERS_SUSPEND,
                    self::VOUCHERS_VIEW,
                    'permits.export.active',
                    'permits.export.future',
                    'permits.export.expired',
                    'permits.export.active_future',
                    'permits.export.all',
                ],
            ],
            [
                'id' => self::ROLE_SUPPORT_ID,
                'name' => 'Sachbearbeitung',
                'description' => 'Ausstellung und Druck von Genehmigungen, Gutscheinpflege sowie Einsicht in Zahlungen und Protokolle.',
                'isSystem' => true,
                'permissions' => [
                    self::ADMIN_ACCESS,
                    'finance.view',
                    'permits.create',
                    'permits.print',
                    'permits.view',
                    'privacy.emails.view',
                    'system.logs.view',
                    'template.custom_perm',
                    'template.custom_std',
                    'template.manage',
                    'template.perm_12',
                    'template.perm_3',
                    'template.perm_6',
                    'template.perm_9',
                    'template.std_14',
                    'template.std_30',
                    'template.std_7',
                    self::VOUCHERS_CREATE,
                    self::VOUCHERS_SUSPEND,
                    self::VOUCHERS_VIEW,
                    'permits.export.active',
                    'permits.export.future',
                    'permits.export.active_future',
                ],
            ],
            [
                'id' => self::ROLE_INSPECTOR_ID,
                'name' => 'Pruefer vor Ort',
                'description' => 'Lesezugriff auf Genehmigungen zur Kontrolle auf dem Vereinsgelaende.',
                'isSystem' => true,
                'permissions' => [
                    self::ADMIN_ACCESS,
                    'permits.view',
                ],
            ],
        ];
    }
}
