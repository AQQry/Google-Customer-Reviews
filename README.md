# TP Google Customer Reviews for WooCommerce

[Changelog](CHANGELOG.md#english) · [Historia zmian](CHANGELOG.md#polski)

## English

### Overview
TP Google Customer Reviews integrates Google Customer Reviews with WooCommerce. It displays an opt-in widget after checkout to collect customer feedback and can show a rating badge on your site.

### Requirements
- WordPress 5.0 or higher
- PHP 7.0 or higher
- WooCommerce
- A Merchant Center account enrolled in [Google Customer Reviews](https://support.google.com/merchants/answer/14628991) and an HTTPS checkout

### Options
- **Enable Google Customer Reviews** – toggle the integration on or off.
- **Google Merchant ID** – identifier used to link your shop with Google.
- **Language** – survey language code, e.g. `pl` or `en`. Leave blank to let Google choose.
- **Estimated delivery time (days)** – calendar days added to the order date to estimate delivery (minimum 1).
- **Orders awaiting payment** – optionally show the opt-in for `pending` and `on-hold` orders. Off by default.
- **Display rating badge** – show a Google rating badge on your pages.
- **Show badge only on shop pages** – limit the badge to WooCommerce areas.
- **Badge position** – choose `bottom_left` or `bottom_right`. The default `none` hides the badge.
- **Opt-in style** – choose `CENTER_DIALOG`, `BOTTOM_LEFT_DIALOG`, or `BOTTOM_RIGHT_DIALOG`.

### Consent and repeat visits
Automatic mode detects WP Consent API (marketing), CookieYes (advertisement) and Complianz (marketing). The plugin also checks recognized consent cookies on the server and in the browser. All detected sources must allow loading. CookieYes requires both consent and advertising approval. Automatic mode allows widgets when it finds no provider or recognized cookie. For external banners, explicitly select the provider to block widgets before the first choice. The `tp_gcr_should_load` filter can always veto loading. Reload after changing consent. Do not share cached confirmation pages across customers.

The browser acknowledges a successful call to the Google survey renderer using an order-specific nonce. WooCommerce records a single flag so later visits skip the prompt. This does not confirm survey enrollment. A failed script load leaves the order eligible. Browser diagnostics are optional and write event codes only to the local console.

Custom confirmation pages must preserve the WooCommerce order key in the URL and the original customer session. The plugin checks the key and customer ID, including guest status, before adding survey data to the page.

### Removing the plugin
Deactivation keeps your settings. To remove them on deletion, enable **Delete settings on uninstall** and save first. Each site in a network chooses independently. Deletion clears the update cache and retains orders and their survey markers.

### Delivery calendar
The default estimate uses calendar days. Optionally skip weekends, enter closed dates such as `2027-01-01` and set a cutoff in the store time zone. At or after cutoff, counting starts on the next open day. For example, with a Friday 14:00 cutoff, weekends excluded and a one-day estimate, Friday at 14:00 gives Tuesday if Monday is open.

Each field accepts one rule per line. A destination such as `DE=4` or shipping method such as `flat_rate=2` replaces the default. Instance `flat_rate:12=3` overrides that method for instance 12. The longest matching estimate applies across the country and shipments. Product rule `123=5` sets a minimum for product 123. A variation overrides its parent. The longest applicable minimum covers the entire order.

### GitHub updates
On WordPress 5.8 or later, install the release ZIP in the `tp-google-customer-reviews` folder, then opt in to **Updates from GitHub**. On multisite, use the main site as a network administrator. Enable automatic installation on the WordPress **Plugins** screen if desired. The plugin checks the latest stable release on api.github.com, caches metadata and verifies the ZIP against the GitHub asset SHA-256 digest. The server IP is visible to GitHub. No order data is sent. No upgrade is offered for missing or unverified assets.

### Installation
1. Upload the `tp-google-customer-reviews-<version>.zip` release asset through **Plugins → Add New Plugin → Upload Plugin**. If your existing installation uses a different folder name, keep that name when replacing its contents to avoid a second copy.
2. Activate the plugin through the **Plugins** menu.
3. Go to **Settings → TP Google Customer Reviews** and configure the options.

### Diagnostics and verification
In **Settings → TP Google Customer Reviews**, save your settings to refresh **Diagnostics**. The panel checks local configuration, including WooCommerce, HTTPS, Merchant ID format, badge visibility and the presence of a loading filter. It displays the WordPress, WooCommerce and PHP versions and the order storage mode. It reads no customer orders and makes no requests to Google.

Check [survey setup](https://support.google.com/merchants/answer/14629205) and [the store widget](https://support.google.com/merchants/answer/14632921) in Merchant Center. Confirm enrollment and domain ownership for the configured account. Test a purchase on the verified domain and check the prompt and consent flow. Only one integration should render each widget.

Tested with WordPress 7.2, WooCommerce 11.4.1 and PHP 8.5 and 8.6. Your WooCommerce version may require newer WordPress and PHP versions than the plugin minimums.

### Usage
The opt-in appears on the confirmation page for `processing` and `completed` orders. Keep the Additional Information block on block-based confirmation pages. Status is checked when the page loads. A subsequent payment notification cannot open a dialog on a closed page. Google handles invitations for customers who opt in.

Scripts load only for an eligible survey or a visible badge. Disabling the integration disables both. The plugin supports WooCommerce HPOS and legacy order storage.

### Privacy
To display the opt-in, the browser provides Google with the order number, billing email, shipping country (billing country if missing), estimated delivery date and available product GTINs. This happens before the customer chooses whether to receive the survey. Exclude confirmation pages from shared caches. Check your consent configuration before enabling the integration.

### Filters
The plugin reads the purchased variation or simple product. If the default `_gtin` field is empty, the plugin tries WooCommerce’s built-in global unique ID when available. It keeps leading zeros and skips invalid GTINs without suppressing the survey.

- `tpgcr_gtin_meta_key` – change the meta key used to fetch the GTIN (default `_gtin`).
- `tpgcr_gtin_value` – modify the GTIN value before it is sent to Google.

```php
add_filter( 'tpgcr_gtin_meta_key', function ( $meta_key, $product ) {
    return '_barcode';
}, 10, 2 );

add_filter( 'tpgcr_gtin_value', function ( $gtin, $product ) {
    return trim( $gtin );
}, 10, 2 );
```

---

## Polski

### Przegląd
TP Google Customer Reviews integruje Google Customer Reviews z WooCommerce. Wyświetla okno zgody po dokonaniu zakupu w celu zbierania opinii klientów i może pokazywać odznakę ocen na stronie.

### Wymagania
- WordPress 5.0 lub nowszy
- PHP 7.0 lub nowszy
- WooCommerce
- Konto Merchant Center z włączonym programem [Opinie konsumenckie Google](https://support.google.com/merchants/answer/14628991?hl=pl) i połączenie HTTPS podczas zakupów

### Opcje
- **Włącz Google Customer Reviews** – włącza lub wyłącza integrację.
- **Google Merchant ID** – identyfikator Twojego sklepu w Google.
- **Język** – kod języka formularza, np. `pl` lub `en`. Puste pole pozostawia wybór języka Google.
- **Szacowany czas dostawy (dni)** – liczba dni kalendarzowych dodawanych do daty zamówienia (minimum 1).
- **Zamówienia oczekujące na płatność** – pozwala wyświetlić formularz także dla statusów `pending` i `on-hold`. Domyślnie wyłączone.
- **Wyświetl odznakę ocen** – pokazuje odznakę Google na stronie.
- **Pokazuj odznakę tylko w sklepie** – ogranicza odznakę do stron WooCommerce.
- **Pozycja odznaki** – wybierz `bottom_left` lub `bottom_right`. Domyślna wartość `none` ukrywa odznakę.
- **Styl okna zgody** – wybierz `CENTER_DIALOG`, `BOTTOM_LEFT_DIALOG` lub `BOTTOM_RIGHT_DIALOG`.

### Zgody i ponowne wizyty
Tryb automatyczny wykrywa WP Consent API (marketing), CookieYes (reklamy) i Complianz (marketing). Wtyczka sprawdza też znane pliki cookie zgód na serwerze i w przeglądarce. Wszystkie wykryte źródła muszą zezwalać na ładowanie. CookieYes wymaga zgody ogólnej i reklamowej. Tryb automatyczny pozwala na ładowanie widżetów, jeśli nie wykryje dostawcy ani znanego pliku cookie. Gdy baner działa poza WordPressem, wybierz go jawnie, aby zablokować widżety przed pierwszą decyzją klienta. Filtr `tp_gcr_should_load` zawsze może zablokować widżety. Po zmianie zgody odśwież stronę. Wyklucz potwierdzenia zamówień ze współdzielonej pamięci podręcznej.

Po wywołaniu formularza bez błędu przeglądarka wysyła do sklepu potwierdzenie z tokenem przypisanym do zamówienia. WooCommerce zapisuje znacznik, dzięki któremu przy następnej wizycie formularz nie pojawi się ponownie. Znacznik nie potwierdza zgody na ankietę. Jeśli skrypt się nie załaduje, można spróbować ponownie. Opcjonalna diagnostyka przeglądarki wypisuje tylko kody zdarzeń w lokalnej konsoli.

Własny szablon potwierdzenia musi zachować klucz zamówienia WooCommerce w adresie URL oraz sesję kupującego. Przed dodaniem danych ankiety do strony wtyczka sprawdza klucz i identyfikator klienta. Przy zamówieniu gościnnym wymaga sesji gościa.

### Usuwanie wtyczki
Wyłączenie wtyczki zachowuje ustawienia. Aby usunąć je wraz z wtyczką, zaznacz **Usuń ustawienia podczas odinstalowania** i zapisz zmiany. W sieci witryn każda witryna decyduje osobno. Po usunięciu wtyczki znika pamięć podręczna informacji o wydaniu. Zamówienia i znaczniki wyświetlenia ankiety pozostają w sklepie.

### Kalendarz dostaw
Domyślnie wtyczka liczy dni kalendarzowe. Możesz pominąć weekendy, podać daty dni wolnych, np. `2027-01-01`, i ustawić godzinę graniczną w strefie czasowej sklepu. Od tej godziny liczenie rozpoczyna się w następnym dniu pracy. Jeśli ustawisz godzinę 14:00, pomijanie weekendów i jeden dzień dostawy, zakup w piątek o 14:00 da termin we wtorek, o ile poniedziałek jest dniem pracy.

W każdym polu wpisz jedną regułę na wiersz. Reguła kraju `DE=4` lub metody wysyłki `flat_rate=2` zastępuje domyślną liczbę dni. Wpis `flat_rate:12=3` ma pierwszeństwo dla instancji 12 tej metody. Obowiązuje najdłuższy pasujący termin dla kraju i przesyłek. Reguła `123=5` wyznacza minimum dla produktu 123. Wariant ma pierwszeństwo przed produktem nadrzędnym. Najdłuższe minimum obejmuje całe zamówienie.

### Aktualizacje z GitHuba
W WordPressie 5.8 lub nowszym zainstaluj paczkę wydania w folderze `tp-google-customer-reviews` i włącz **Aktualizacje z GitHuba**. W sieci witryn tę opcję ustawia administrator sieci w witrynie głównej. Automatyczną instalację możesz włączyć na ekranie **Wtyczki**. Wtyczka sprawdza najnowsze stabilne wydanie w api.github.com, przechowuje tymczasowo metadane i porównuje SHA-256 pobranego pliku z wartością zwróconą przez GitHub. GitHub widzi adres IP serwera. Wtyczka nie przesyła danych zamówień i pomija wydania bez zweryfikowanej paczki.

### Instalacja
1. Wybierz **Wtyczki → Dodaj wtyczkę → Wyślij wtyczkę na serwer** i wskaż plik `tp-google-customer-reviews-<wersja>.zip` z wydania. Jeśli poprzednią wersję zainstalowano w folderze o innej nazwie, zachowaj tę nazwę przy wymianie zawartości, aby uniknąć dwóch kopii.
2. Aktywuj wtyczkę w menu **Wtyczki**.
3. Przejdź do **Ustawienia → TP Google Customer Reviews** i skonfiguruj opcje.

### Diagnostyka i weryfikacja
Przejdź do **Ustawienia → TP Google Customer Reviews** i zapisz ustawienia, aby odświeżyć panel **Diagnostyka**. Panel sprawdza lokalną konfigurację, m.in. WooCommerce, HTTPS, format identyfikatora sprzedawcy, widoczność odznaki i obecność filtra ładowania. Pokazuje wersje WordPressa, WooCommerce i PHP oraz sposób zapisu zamówień. Nie odczytuje zamówień klientów ani nie wysyła zapytań do Google.

Sprawdź w Merchant Center [konfigurację formularza](https://support.google.com/merchants/answer/14629205?hl=pl) i [widżetu sklepu](https://support.google.com/merchants/answer/14632921?hl=pl). Potwierdź uczestnictwo w programie i własność domeny na skonfigurowanym koncie. Wykonaj zakup testowy w zweryfikowanej domenie i sprawdź formularz oraz obsługę zgód. Każdy widżet powinien być obsługiwany przez jedną integrację.

Testy przeprowadzono na WordPressie 7.2 i WooCommerce 11.4.1 z PHP 8.5 i 8.6. WooCommerce może wymagać nowszych wersji WordPressa i PHP niż minimalne wersje dla samej wtyczki.

### Użycie
Okno zgody pojawia się na stronie potwierdzenia zamówienia dla statusów `processing` i `completed`. W wersji blokowej pozostaw blok dodatkowych informacji o zamówieniu. Wtyczka sprawdza status w chwili wczytania strony. Późniejsze potwierdzenie płatności nie otworzy okna po zamknięciu strony. Google obsługuje zaproszenia dla klientów, którzy wyrazili zgodę.

Wtyczka ładuje skrypty tylko wtedy, gdy ma wyświetlić formularz lub odznakę. Wyłączenie integracji wyłącza obie funkcje. Wtyczka obsługuje HPOS i tradycyjny sposób przechowywania zamówień WooCommerce.

### Prywatność
Aby wyświetlić okno zgody, przeglądarka przekazuje Google numer zamówienia, e-mail z danych rozliczeniowych, kraj dostawy (w razie braku kraj rozliczeniowy), przewidywaną datę dostawy i dostępne numery GTIN. Dzieje się to przed podjęciem przez klienta decyzji o otrzymaniu ankiety. Wyklucz strony potwierdzenia ze współdzielonej pamięci podręcznej. Przed włączeniem integracji sprawdź konfigurację zgód.

### Filtry
Wtyczka pobiera GTIN kupionego wariantu lub produktu prostego. Gdy domyślne pole `_gtin` jest puste, sprawdza również wbudowany identyfikator globalny WooCommerce, jeśli jest dostępny. Zachowuje zera na początku i pomija błędne numery GTIN bez blokowania formularza.

- `tpgcr_gtin_meta_key` – zmienia klucz meta używany do pobierania GTIN (domyślnie `_gtin`).
- `tpgcr_gtin_value` – modyfikuje wartość GTIN przed wysłaniem do Google.

```php
add_filter( 'tpgcr_gtin_meta_key', function ( $meta_key, $product ) {
    return '_barcode';
}, 10, 2 );

add_filter( 'tpgcr_gtin_value', function ( $gtin, $product ) {
    return trim( $gtin );
}, 10, 2 );
```

