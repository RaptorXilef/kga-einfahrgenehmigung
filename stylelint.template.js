/**
 * Path: stylelint.template.js
 * @description Spezialisierte SCSS-Qualitätssicherung. (Maximal-Optimierung 2026)
 */

export default {
    extends: [
        'stylelint-config-standard-scss',
        'stylelint-config-recess-order', // Erzwingt logische Reihenfolge (recess)
    ],
    plugins: [
        'stylelint-declaration-strict-value',
    ],
    languageOptions: {
        directionality: {
            block: 'top-to-bottom',
            inline: 'left-to-right', // Ermöglicht automatisches --fix für flow-relative Properties
        },
    },
    rules: {
        'alpha-value-notation': 'number',
        'no-empty-source': null,
        'scss/at-rule-no-unknown': true,

        // ERLAUBT exakte Typografie-Skalierungen (z.B. 0.03125 = 1/32)
        'number-max-precision': 5,

        // NEU: Verbanne HEX-Farben komplett, um den OKLCH-Standard zu erzwingen
        'color-no-hex': [
            true,
            { message: 'Nutze oklch() oder CSS-Variablen statt HEX-Farben für moderne Themes.' },
        ],

        // NEU: Erzwinge CSS Logical Properties (z. B. margin-inline statt margin-left)
        'property-layout-mappings': [
            'flow-relative',
            {
                ignoreProperties: ['top', 'bottom', 'left', 'right'], // Erlaubt für absolute Positionierung
            },
        ],

        // Begrenzt die Verschachtlung auf 3 Ebenen
        'max-nesting-depth': [
            3,
            {
                ignorePseudoClasses: ['hover', 'focus', 'active', 'focus-visible'],
            },
        ],

        // Warnt vor der Nutzung von Variablen für Design-Tokens
        'scale-unlimited/declaration-strict-value': [
            // ARCHITEKTUR-FIX: Präzise Regex statt gierigem /color/, um color-scheme natürlich auszuschließen
            ['/^color$/', '/-color$/', 'font-family', 'font-size', 'font-weight', 'spacing'],
            {
                ignoreValues: [
                    '0',
                    'inherit',
                    'transparent',
                    'initial',
                    'none',
                    'currentColor',
                    'sans-serif',
                    'arial',
                    'monospace',
                    '/^\\d+(%|vw|vh|rem|em)$/',
                ],
                disableFix: true,
                severity: 'warning',
                message:
                    // biome-ignore lint/suspicious/noTemplateCurlyInString: Stylelint uses this as an internal placeholder
                    "Hinweis: Idealerweise nutzt du eine Variable für '${property}'. Hart-codierte Werte sind unerwünscht.",
            },
        ],

        // NEU & OPTIMIERT: BEM mit striktem Namespace-Zwang (c-, o-, u-, l-, s-, is-, has-)
        'selector-class-pattern': [
            '^(c|o|u|l|s|is|has)-([a-z][a-z0-9]*)(-[a-z0-9]+)*(__[a-z0-9]+(-[a-z0-9]+)*)?(--[a-z0-9]+(-[a-z0-9]+)*)?$',
            {
                message:
                    'Klassennamen müssen das Namespace-BEM-Muster nutzen (z.B. .c-card__title, .l-layout, .s-scope oder .u-hidden)',
            },
        ],
    },
    ignoreFiles: ['**/_palette.scss', 'vendor/**/*.scss', 'public/assets/**/*.css'],
};
