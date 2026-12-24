# Audyt TP Google Customer Reviews for WooCommerce

24 grudnia 2026 · [kod 1.7.0](https://github.com/AQQry/Google-Customer-Reviews/tree/e60d9731f60bff0bdaf686642774cb07f15ffe31) · [gałąź testowa 1.7.1](https://github.com/AQQry/Google-Customer-Reviews/tree/release/1.7.1)

**Rekomendacja — testy w sklepie przed wydaniem stabilnym.** W wersji 1.7.1 poprawiono ochronę danych zamówienia, zgodę na załadowanie Google, wydajność i kontrolę aktualizacji. Publikacja stabilna pozostaje wstrzymana. Dostęp do obu instrukcji Google zwrócił HTTP 403. Nie sprawdzono konta Merchant Center, raportowania ani rzeczywistej wysyłki ankiety.

## Ustalenia i poprawki

| Priorytet | Zachowanie w 1.7.0 | Zmiana w 1.7.1 i sposób sprawdzenia |
|---|---|---|
| Wysoki | Wtyczka ufała numerowi przekazanemu przez `woocommerce_thankyou`. Zwykła strona WooCommerce kontroluje dostęp, lecz dodatkowy szablon również może wywołać tę akcję. | Przed dodaniem danych do HTML wtyczka sprawdza klucz zamówienia oraz zgodność klienta z sesją. Sprawdzono niewłaściwy klucz, gościa, innego użytkownika i zalogowanego właściciela. |
| Wysoki | Tryb automatyczny mógł pominąć odmowę zewnętrznego banera, gdy WordPress nie wykrywał jego wtyczki. Sam wpis `advertisement:yes` wystarczał przy sprzecznych danych CookieYes. | PHP i JavaScript sprawdzają znane pliki cookie. CookieYes wymaga zgody ogólnej i reklamowej. Brak decyzji przy wybranym dostawcy, odmowa lub sprzeczne wpisy blokują widżety. Przetestowano cofnięcie zgody w trakcie ładowania. |
| Średni | Zapis potwierdzenia renderowania akceptował konwersję nieprawidłowego numeru na dodatni. Błąd aplikacji przy HTTP 200 mógł zostać pominięty. | Walidacja identyfikatora oraz tokenu powiązanego z zamówieniem. JavaScript sprawdza również treść odpowiedzi. Diagnostyka wypisuje kod błędu bez e-maila, numeru i tokenu. |
| Średni | Uszkodzone metadane wydania w pamięci podręcznej mogły spowodować błąd typu lub wyświetlenie nieprawidłowej oferty. | Sprawdzane są typy, wersja, adres archiwum i SHA-256. Testy obejmują awarię API, niewłaściwy adres lub sumę, starszą wersję i poprawną aktualizację przez WordPress. |
| Średni | Przy odznace wtyczka odczytywała także ustawienia dostawy. Brakujące opcje skutkowały osobnymi zapytaniami. | Wczesne zakończenie pracy po wyłączeniu, ograniczenie listy ustawień i zbiorcze odczyty w WordPressie od 6.4. Wyniki poniżej. |
| Niski | Kalendarz akceptował zduplikowane daty, a uszkodzone dane wejściowe mogły przerwać przetwarzanie. | Odrzucanie błędnych i powtórzonych dat. Sprawdzono również weekendy, zmianę czasu, święta i godzinę graniczną. |
| Niski | Brak wyboru, co zrobić z ustawieniami po usunięciu wtyczki. | Domyślnie pozostają. Opcja usunięcia dotyczy ustawień konkretnej witryny. Przetestowano oba warianty i zachowanie zamówień oraz znaczników ankiety. |

### Ważne dla prywatności

- W trybie automatycznym bez wykrytego dostawcy i bez rozpoznanego pliku cookie Google może się załadować. Dla zewnętrznego banera wybierz dostawcę w panelu przed uruchomieniem integracji. Inny system zgód można podłączyć przez `tp_gcr_should_load`.
- Zgoda na ładowanie widżetu jest odrębna od decyzji o przyjęciu ankiety. Przy wyświetlaniu formularza Google otrzymuje numer zamówienia, e-mail, kraj, datę dostawy i opcjonalne GTIN-y. Sprawdź informację dla kupującego oraz podstawę przetwarzania.
- Wyklucz strony potwierdzeń z pamięci współdzielonej WordPressa, serwera i CDN. Kontrola JavaScript nie usunie danych, jeśli cudzy HTML zostanie wcześniej dostarczony przez pamięć podręczną.
- Znacznik przy zamówieniu oznacza wywołanie funkcji renderującej bez wyjątku. Przy utraconym potwierdzeniu AJAX ponowne wyświetlenie jest możliwe. Znacznik nie dowodzi przyjęcia zaproszenia przez Google.

## Wydajność

Lokalny WordPress 7.2, WooCommerce 11.4.1, PHP 8.5.14, SQLite i HPOS. Każdy wariant uruchomiono 11 razy w osobnych procesach PHP. Pomiar obejmuje wyłącznie funkcję `tp_gcr_enqueue_widgets()` po inicjalizacji skryptów. Ustawiono identyfikator sprzedawcy, pozycję odznaki i oba przełączniki. Pozostałe wartości pochodziły z ustawień domyślnych. Liczbę zapytań zmierzono przez `get_num_queries()`, czas przez `hrtime()`. Czasy są medianami.

| Scenariusz | SQL 1.7.0 | SQL 1.7.1 | Czas 1.7.0 | Czas 1.7.1 |
|---|---:|---:|---:|---:|
| Integracja wyłączona, zapisana aktywna odznaka | 14 | 0 | 4,570 ms | 0,013 ms |
| Zwykła strona bez odznaki | 0 | 0 | 0,009 ms | 0,010 ms |
| Tylko odznaka | 14 | 1 | 4,766 ms | 0,716 ms |
| Potwierdzenie zamówienia z 10 produktami | 63 | 50 | 46,262 ms | 46,187 ms |

Na potwierdzeniu zamówienia koszt odczytu produktów i pozycji przez WooCommerce nadal dominuje. Pomiar nie wykazał istotnej poprawy czasu tego scenariusza. Różnice w sklepie z pełną konfiguracją, MySQL lub trwałą pamięcią obiektową mogą być mniejsze.

Skrypt po kompresji gzip urósł z 1419 do 1625 bajtów. W lokalnym pomiarze Node.js 24 z dwiema zgodami i dwoma widżetami mediana uruchomienia symulowanego kodu wzrosła z około 1,8 do 3,2 µs. Pomiar obejmował 11 serii po 10 000 uruchomień po rozgrzewce, bez sieci i rzeczywistego DOM. W Chromium przy odmowie nie podjęto próby pobrania skryptów Google. Wynik nie opisuje czasu ładowania całej strony.

## Jakość i zgodność

| Kontrola | 1.7.0 | 1.7.1 |
|---|---:|---:|
| WordPress Coding Standards 3.4.1, PHP_CodeSniffer 3.13.6, PHP z paczki | 849 błędów, 32 ostrzeżenia | 0 błędów, 0 ostrzeżeń |
| Plugin Check 2.2.0 przez WP-CLI 3.0.1 | 98 błędów, 12 ostrzeżeń | 2 błędy, 1 ostrzeżenie |

Większość wskazań dotyczyła formatowania i domeny tłumaczeń. W 1.7.1 domena odpowiada katalogowi `tp-google-customer-reviews`. Własne pliki tłumaczeń z prefiksem `tp-gcr-` trzeba odpowiednio przemianować. Wtyczka dostarcza oba zaktualizowane katalogi językowe po 86 komunikatów. Atrybuty formularzy są teraz kodowane bezpośrednio przy wyświetlaniu.

Plugin Check nadal zgłasza trzy pozycje istotne przy dystrybucji w katalogu WordPress.org.

1. `plugin_updater_detected` — opcjonalny mechanizm pobierania aktualizacji z GitHuba i nagłówek Update URI są wymagane przez wybrany sposób dystrybucji. W katalogu WordPress.org trzeba byłoby zrezygnować z tego mechanizmu.
2. `no_stable_tag` — paczka testowa nie deklaruje stabilnej wersji w pliku readme.txt.
3. `load_plugin_textdomain` — rejestracja lokalnych tłumaczeń zapewnia ich dostępność w instalacjach z GitHuba. WordPress.org oferuje własne pakiety językowe.

## Weryfikacja techniczna

- PHP 8.5.14 i 8.6.1, po 208 zaliczonych asercji PHP i 12 testów JavaScript. Sprawdzono klasyczne i blokowe potwierdzenie, HPOS, starszy magazyn zamówień, kontrolę dostępu, GTIN-y oraz znacznik Google for WooCommerce.
- Aktywne osobno CookieYes 3.5.10, Complianz 7.5.9 i WP Consent API 2.1.0 z testowymi wartościami cookie. Sprawdzono stan przed wyborem, odmowę i akceptację. W Chromium 156 wykonano dodatkowo osiem scenariuszy z przechwyceniem żądań i lokalnymi odpowiedziami zamiast połączeń z Google. Nie klikano produkcyjnych banerów.
- W dzienniku testów wystąpiły dwa komunikaty PHP Notice o zbyt wczesnym ładowaniu tłumaczeń WooCommerce. Ślad wywołań prowadzi do inicjalizacji Jetpack w WooCommerce i do zadania cyklicznego Complianz. Nie stwierdzono błędów PHP w plikach badanej wtyczki.
- W panelu sprawdzono 19 pól z opisami, polskie tłumaczenia oraz brak przewijania poziomego przy szerokościach 375, 782, 1024, 1130 i 1440 px.
- WordPress odnalazł i zainstalował testowe archiwum w tymczasowej witrynie przez `Plugin_Upgrader`. Odpowiedzi API były symulowane. Weryfikacja SHA-256 zapewnia zgodność pliku z metadanymi GitHuba. Nie jest niezależnym podpisem autora.
- Skrypt `bash scripts/check.sh --tag v1.7.1` sprawdza wersję i tworzy paczkę bez publikacji. [Opis testów](https://github.com/AQQry/Google-Customer-Reviews/blob/release/1.7.1/tests/README.md). Pełny Plugin Check, pomiary i próby w Chromium wykonano osobno.

## Przed wydaniem stabilnym

1. Zweryfikować instrukcje [formularza](https://support.google.com/merchants/answer/14629205) i [odznaki](https://support.google.com/merchants/answer/14632921) oraz uczestnictwo konta w programie i domenę HTTPS.
2. Złożyć zamówienia za zgodą i bez zgody na zweryfikowanej domenie, także po powrocie z bramki płatniczej. Potwierdzić zachowanie klucza zamówienia, sesji oraz bloku Dodatkowe informacje. Sprawdzić reguły dostawy i filtrowanie pamięci podręcznej.
3. Sprawdzić wyświetlenie jednej ankiety i jednej odznaki z aktywnym motywem oraz faktycznym banerem. Potwierdzić dane w Merchant Center. Przed użyciem w sieci witryn sprawdzić usuwanie ustawień na kopii multisite. Testy automatyczne obejmują pojedynczą witrynę.
4. Dopiero po akceptacji wyników zdecydować o stabilnym wydaniu. Samo wysłanie gałęzi testowej uruchamia testy bez publikacji.
