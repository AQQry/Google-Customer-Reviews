# Changelog · Historia zmian

[English](#english) · [Polski](#polski)

## English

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
