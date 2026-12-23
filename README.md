# TP Google Customer Reviews for WooCommerce

[Changelog](CHANGELOG.md#english) · [Historia zmian](CHANGELOG.md#polski)

## English

### Overview
TP Google Customer Reviews integrates Google Customer Reviews with WooCommerce. It displays an opt-in widget after checkout to collect customer feedback and can show a rating badge on your site.

### Requirements
- WordPress 5.0 or higher
- PHP 7.0 or higher
- WooCommerce
- Google Merchant ID

### Options
- **Enable Google Customer Reviews** – toggle the integration on or off.
- **Google Merchant ID** – identifier used to link your shop with Google.
- **Language** – language code for the opt-in widget.
- **Estimated delivery time (days)** – calendar days added to the order date to estimate delivery (minimum 1).
- **Orders awaiting payment** – optionally show the opt-in for `pending` and `on-hold` orders. Off by default.
- **Display rating badge** – show a Google rating badge on your pages.
- **Show badge only on shop pages** – limit the badge to WooCommerce areas.
- **Badge position** – choose `bottom_left` or `bottom_right`. The default `none` hides the badge.
- **Opt-in style** – choose `CENTER_DIALOG`, `BOTTOM_LEFT_DIALOG`, or `BOTTOM_RIGHT_DIALOG`.

### Installation
1. Upload the plugin to `/wp-content/plugins` or install it via the WordPress plugin screen.
2. Activate the plugin through the **Plugins** menu.
3. Go to **Settings → TP Google Customer Reviews** and configure the options.

### Usage
The opt-in appears on the confirmation page for `processing` and `completed` orders. Keep the Additional Information block on block-based confirmation pages. Status is checked when the page loads. A subsequent payment notification cannot open a dialog on a closed page. Google handles invitations for customers who opt in.

Scripts load only for an eligible survey or a visible badge. Disabling the integration disables both. The plugin supports WooCommerce HPOS and legacy order storage.

### Privacy
To display the opt-in, the browser provides Google with the order number, billing email, shipping country (billing country if missing), estimated delivery date and available product GTINs. This happens before the customer chooses whether to receive the survey. Exclude confirmation pages from shared caches. To gate both widgets using a server-side consent decision, return `false` from the `tp_gcr_should_load` filter. By default this filter allows loading.

### Filters
The plugin reads the purchased variation or simple product. If the default `_gtin` field is empty, the plugin tries WooCommerce’s built-in global unique ID when available.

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
- Google Merchant ID

### Opcje
- **Włącz Google Customer Reviews** – włącza lub wyłącza integrację.
- **Google Merchant ID** – identyfikator Twojego sklepu w Google.
- **Język** – kod języka używany przez okno zgody.
- **Szacowany czas dostawy (dni)** – liczba dni kalendarzowych dodawanych do daty zamówienia (minimum 1).
- **Zamówienia oczekujące na płatność** – pozwala wyświetlić formularz także dla statusów `pending` i `on-hold`. Domyślnie wyłączone.
- **Wyświetl odznakę ocen** – pokazuje odznakę Google na stronie.
- **Pokazuj odznakę tylko w sklepie** – ogranicza odznakę do stron WooCommerce.
- **Pozycja odznaki** – wybierz `bottom_left` lub `bottom_right`. Domyślna wartość `none` ukrywa odznakę.
- **Styl okna zgody** – wybierz `CENTER_DIALOG`, `BOTTOM_LEFT_DIALOG` lub `BOTTOM_RIGHT_DIALOG`.

### Instalacja
1. Wgraj wtyczkę do `/wp-content/plugins` lub zainstaluj ją z poziomu ekranu wtyczek WordPressa.
2. Aktywuj wtyczkę w menu **Wtyczki**.
3. Przejdź do **Ustawienia → TP Google Customer Reviews** i skonfiguruj opcje.

### Użycie
Okno zgody pojawia się na stronie potwierdzenia zamówienia dla statusów `processing` i `completed`. W wersji blokowej pozostaw blok dodatkowych informacji o zamówieniu. Wtyczka sprawdza status w chwili wczytania strony. Późniejsze potwierdzenie płatności nie otworzy okna po zamknięciu strony. Google obsługuje zaproszenia dla klientów, którzy wyrazili zgodę.

Wtyczka ładuje skrypty tylko wtedy, gdy ma wyświetlić formularz lub odznakę. Wyłączenie integracji wyłącza obie funkcje. Wtyczka obsługuje HPOS i tradycyjny sposób przechowywania zamówień WooCommerce.

### Prywatność
Aby wyświetlić okno zgody, przeglądarka przekazuje Google numer zamówienia, e-mail z danych rozliczeniowych, kraj dostawy (w razie braku kraj rozliczeniowy), przewidywaną datę dostawy i dostępne numery GTIN. Dzieje się to przed podjęciem przez klienta decyzji o otrzymaniu ankiety. Wyklucz strony potwierdzenia ze współdzielonej pamięci podręcznej. Jeśli sklep sprawdza zgodę po stronie serwera, filtr `tp_gcr_should_load` może zablokować oba widżety, zwracając `false`. Domyślnie filtr pozwala na ich załadowanie.

### Filtry
Wtyczka pobiera GTIN kupionego wariantu lub produktu prostego. Gdy domyślne pole `_gtin` jest puste, sprawdza również wbudowany identyfikator globalny WooCommerce, jeśli jest dostępny.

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

