# Changelog · Historia zmian

[English](#english) · [Polski](#polski)

## English

### 1.7.1 (unreleased)

- Verify the order key and customer before including survey data in HTML. Recognize external consent cookies and block conflicting CookieYes choices, including on cached pages.
- Check AJAX receipts, cached GitHub metadata and installation URLs more strictly. Reject malformed or duplicate calendar dates.
- Skip unused settings and batch option queries on WordPress 6.4 and later. Add optional settings cleanup on deletion while retaining order markers.
- Align bundled translations with the plugin slug. Rename custom translation files from `tp-gcr-<locale>` to `tp-google-customer-reviews-<locale>`.
- Test the installation ZIP against WordPress Coding Standards, active consent plugins and a local WordPress upgrade.

### 1.7.0 (unreleased)

- Added marketing consent checks for WP Consent API, CookieYes and Complianz, conflict warnings and optional browser diagnostics.
- Recorded successful survey render calls on the WooCommerce order to prevent repeat prompts.
- Added opt-in GitHub updates through WordPress, restricted to stable releases with a matching ZIP digest.
- Added a delivery calendar with closed dates, weekend exclusions, cutoff times and destination, shipping and product rules.

### 1.6.0

- Added local diagnostics and accessible help for all nine settings. Administrators can check configuration without sending an order to Google.
- Migrated the badge to Google Store Widget. Existing corner settings are preserved. Badge-only pages no longer load the survey library.
- Validated Merchant IDs, survey data and GTIN check digits. A missing or invalid GTIN no longer adds an invalid product to the survey.
- Added tests for PHP 8.5 and 8.6 with WordPress 7.2 and WooCommerce 11.4.1, and automated installation ZIP and SHA-256 generation.

### [1.5.0][release] — 2026-12-23

**Upgrading from 1.4.0** — If you installed the plugin from a GitHub ZIP, keep the existing plugin folder name when replacing its contents. GitHub includes the version number in the archive folder name, which can leave a second copy installed.

#### Fixed

- Turning off the integration now disables both the survey and the rating badge. Scripts load only on pages that need a widget.
- The survey now works regardless of plugin load order. On block-based confirmation pages, keep the Additional Information block even if it has no visible content.
- The survey uses the shipping country, falling back to the billing country when needed. It skips orders without a country or a valid email address.
- Product GTINs come from the purchased variation. If the default `_gtin` field is empty, the plugin checks WooCommerce’s built-in global unique ID.
- The delivery estimate uses at least one calendar day and leaves the original order date unchanged.

#### Added

- An optional setting includes `pending` and `on-hold` orders. By default, only `processing` and `completed` orders qualify.
- The `tp_gcr_should_load` filter lets a store block both widgets before the plugin prepares order data. It allows loading by default.
- Declared compatibility with WooCommerce High-Performance Order Storage (HPOS). Added regression tests and compiled Polish and English translations.

### Earlier versions

These entries follow the plugin version recorded in each linked revision. GitHub releases start with 1.5.0.

- **[1.4.0][v140]** — Added an integration switch, an optional rating badge, position settings for both widgets and the `tpgcr_gtin_meta_key` and `tpgcr_gtin_value` filters.
- **[1.3.0][v130]** — Limited the survey to processing and completed orders, added translation catalogs and switched the default widget language to English.
- **[1.2.2][v122]** — Added the checkout survey with configurable Merchant ID, language and delivery time. The plugin skips missing products when reading GTINs.

## Polski

### 1.7.1 (w przygotowaniu)

- Przed dodaniem danych ankiety do strony wtyczka sprawdza klucz zamówienia i tożsamość kupującego. Rozpoznaje pliki cookie zewnętrznych banerów i blokuje sprzeczne decyzje CookieYes także na stronach z pamięci podręcznej.
- Wzmocniono kontrolę potwierdzeń AJAX, zapamiętanych danych wydania z GitHuba oraz adresu instalatora. Kalendarz odrzuca błędne i powtórzone daty.
- Ograniczono odczyty ustawień i połączono zapytania w WordPressie od wersji 6.4. Opcjonalne usuwanie ustawień przy odinstalowaniu zachowuje znaczniki przy zamówieniach.
- Domena tłumaczeń odpowiada nazwie katalogu wtyczki. Jeśli korzystasz z własnych tłumaczeń, zmień nazwy ich plików z `tp-gcr-<język>` na `tp-google-customer-reviews-<język>`.
- Dodano automatyczne testy standardów WordPressa, aktywnych wtyczek zgód i instalacji lokalnej aktualizacji.

### 1.7.0 (w przygotowaniu)

- Dodano obsługę zgód z WP Consent API, CookieYes i Complianz, ostrzeżenia o konfliktach oraz opcjonalną diagnostykę w przeglądarce.
- Wtyczka zapisuje w zamówieniu WooCommerce informację o wywołaniu formularza bez błędu i pomija ponowną prośbę o zgodę.
- Dodano opcjonalne aktualizacje przez WordPress ze stabilnych wydań GitHuba oraz kontrolę sumy pobranej paczki ZIP.
- Kalendarz dostaw uwzględnia dni wolne, weekendy, godzinę graniczną oraz reguły dla krajów, metod wysyłki i produktów.

### 1.6.0

- Dodano lokalną diagnostykę i objaśnienia wszystkich dziewięciu pól ustawień. Administrator może sprawdzić konfigurację bez wysyłania zamówienia do Google.
- Odznaka korzysta z widżetu Google Store Widget i zachowuje wybrany róg ekranu. Strony z samą odznaką nie ładują biblioteki ankiet.
- Dodano sprawdzanie identyfikatora sprzedawcy, danych formularza i cyfr kontrolnych GTIN. Błędne identyfikatory produktów są pomijane bez blokowania formularza.
- Dodano testy dla PHP 8.5 i 8.6 na WordPressie 7.2 i WooCommerce 11.4.1 oraz automatyczne tworzenie instalacyjnego ZIP-a i sumy SHA-256.

### [1.5.0][release] — 2026-12-23

**Aktualizacja z 1.4.0** — Przy aktualizacji z archiwum ZIP z GitHuba zachowaj dotychczasową nazwę folderu wtyczki i zastąp jego zawartość. GitHub dodaje numer wersji do nazwy folderu, przez co w sklepie mogą pozostać dwie kopie wtyczki.

#### Poprawki

- Wyłączenie integracji wyłącza zarówno formularz zgody, jak i odznakę z oceną. Skrypty ładują się tylko na stronach, które wyświetlają przynajmniej jeden z tych elementów.
- Formularz działa niezależnie od kolejności ładowania wtyczek. Na blokowej stronie potwierdzenia zamówienia pozostaw blok dodatkowych informacji, nawet jeśli nie wyświetla treści.
- Formularz korzysta z kraju dostawy, a w razie jego braku z kraju rozliczeniowego. Wtyczka pomija zamówienia bez kraju lub prawidłowego adresu e-mail.
- Wtyczka pobiera GTIN kupionego wariantu. Gdy domyślne pole `_gtin` jest puste, sprawdza wbudowany identyfikator globalny WooCommerce.
- Wtyczka przyjmuje co najmniej jeden dzień kalendarzowy na dostawę. Obliczenie terminu dostawy nie zmienia daty zamówienia.

#### Nowości

- Można włączyć formularz dla zamówień oczekujących na płatność (`pending`) i wstrzymanych (`on-hold`). Domyślnie obejmuje on tylko zamówienia w realizacji (`processing`) i zrealizowane (`completed`).
- Filtr `tp_gcr_should_load` pozwala zablokować oba widżety, zanim wtyczka przygotuje dane zamówienia. Domyślnie zezwala na ich załadowanie.
- Wtyczka deklaruje zgodność z HPOS, mechanizmem przechowywania zamówień WooCommerce. Dodano testy regresji oraz skompilowane tłumaczenia polskie i angielskie.

### Wcześniejsze wersje

Poniższe wpisy opierają się na numerach wersji w kodzie wtyczki. Pierwszym wydaniem w GitHub Releases jest 1.5.0.

- **[1.4.0][v140]** — Dodano przełącznik integracji, opcjonalną odznakę z oceną, ustawienia położenia obu widżetów oraz filtry `tpgcr_gtin_meta_key` i `tpgcr_gtin_value`.
- **[1.3.0][v130]** — Ograniczono wyświetlanie formularza do zamówień w realizacji i zrealizowanych, dodano katalogi tłumaczeń i zmieniono domyślny język widżetu na angielski.
- **[1.2.2][v122]** — Dodano formularz zgody po zakupie z ustawieniami identyfikatora sprzedawcy, języka i czasu dostawy. Przy pobieraniu GTIN wtyczka pomija produkty, których nie ma już w sklepie.

[release]: https://github.com/AQQry/Google-Customer-Reviews/releases/tag/v1.5.0
[v140]: https://github.com/AQQry/Google-Customer-Reviews/tree/3d832887c4c8113d500c23eb76628e2b12ddd59a
[v130]: https://github.com/AQQry/Google-Customer-Reviews/tree/0edf0c6b0c9d0b4e0209fb0e65a52c097cf03e42
[v122]: https://github.com/AQQry/Google-Customer-Reviews/tree/3a89580816389ed73dd38e58dab64c7e50522edf
