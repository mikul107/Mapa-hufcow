MAPA HUFCÓW CHORĄGWI MAZOWIECKIEJ ZHP — wersja 2.2.2

INSTALACJA I AKTUALIZACJA
1. WordPress → Wtyczki → Dodaj nową wtyczkę → Wyślij wtyczkę na serwer.
2. Wybierz mazowieckie-hufce.zip. Przy aktualizacji wybierz zastąpienie obecnej wersji.
3. Włącz wtyczkę, jeśli nie jest aktywna.
4. Shortcode [mapa_hufcow] pozostaje bez zmian. Dotychczasowy iframe z mapa.html i
   resize.js nadal działa. Jeśli masz cache strony, wyczyść go po aktualizacji.
5. Ustawienia → Mapa hufców ZHP → Instrukcja obsługi.

MAPA
Kliknij lub dotknij obszaru hufca. Pod mapą pojawi się nazwa i przycisk strony, jeśli ustawiono adres. Klawiaturą użyj Tab i Enter. Wybór usuwa × lub Escape. Podpisy małych obszarów są połączone z nimi linią.

EDYCJA
• Rozwiń powiat i wybierz przynależność każdej gminy z listy.
• Aby zmienić cały powiat, wybierz docelowy hufiec/chorągiew i kliknij
  „Przypisz wszystkie gminy”. Dotyczy również gmin ukrytych przez filtr.
• Można filtrować po nazwie i aktualnej przynależności.
• Kliknij „Zapisz zmiany”. Publiczna mapa pobiera nowe przypisania przy otwarciu.
• W sekcji „Adresy hufców” można zmienić link każdego z 25 hufców; puste pole
  wyłącza link. Zapisz adresy osobnym przyciskiem. Kliknięcie „Strona hufca” otwiera
  stronę hufca w tej samej karcie (domyślnie). Przełącznik „Otwieraj w nowej
  karcie” zmienia to zachowanie. Adresy nie wpływają na przypisania gmin.
• Przycisk podglądu otwiera zapisaną mapę. Przywracanie podziału startowego wymaga
  potwierdzenia. Ustawienia przechowywane są w bazie WordPressa, opcja
  mazowieckie_hufce_przypisania. Uprawnienie: manage_options.
• Nie trzeba zmieniać plików ani rysować granic. Hufce i katalog 314 gmin
  (42 powiaty, stan danych 2025) są predefiniowane. Nie można dodawać nowych
  jednostek administracyjnych z panelu. Plik przypisanie-gmin.csv jest historycznym
  podziałem startowym, nie aktualnym eksportem zmian.

TECHNICZNE
Mapę można osadzić także bezpośrednio:
<iframe data-mapa-hufcow="1" src="/wp-content/plugins/mazowieckie-hufce/mapa.html" title="Mapa hufców ZHP" sandbox="allow-scripts allow-popups allow-popups-to-escape-sandbox allow-top-navigation-by-user-activation" style="width:100%;height:900px;border:0"></iframe>
<script src="/wp-content/plugins/mazowieckie-hufce/resize.js"></script>
Nowy resize.js obsługuje nawigację całej strony w dotychczasowym iframe. Jeśli
przeglądarka zachowała stary skrypt w cache, wyczyść cache lub dopisz ?ver=2.2.2
do adresu resize.js w kodzie osadzenia. Shortcode przekazuje adres REST API; samodzielny iframe próbuje też standardowe
ścieżki REST i admin-ajax. Publiczny odczyt zawiera kody TERYT, ID hufców i ich publiczne adresy stron. Gdy API jest niedostępne, mapa pokazuje podział startowy.
Otwarty lokalnie plik HTML pokazuje podział startowy.
Geometria: GeoJSON Polska 2025 (PRG / Geoportal)
https://github.com/waszkiewiczja/GeoJSON-Polska-Wojewodztwa-Powiaty-Gminy
TopoJSON Client (ISC) i polygon-clipping (MIT) są dołączone lokalnie; ich licencje
są w archiwum. Bez zewnętrznych usług mapowych i kluczy API.
Przypisania startowe zostały potwierdzone przez użytkownika, nie zweryfikowano
niezależnie oficjalnej uchwały. Paleta zgodna z dotychczasową mapą.
