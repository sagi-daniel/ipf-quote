# IPF Ajánlatkérő (`ipf-quote`)

Kis WordPress-bővítmény: ajánlatkérő űrlap termékoldalra, shortcode-dal.

**Miért így?** A raklapos vevő nem a fólia vastagságát, hanem a saját csomagolását ismeri, ezért az űrlap erről kérdez, „Nem tudom” opcióval, modal nélkül, a termékadatok mellett.
**Élesben** a szekció a műszaki adatok után kerül, és minden ajánlatkérő gomb (mobilon egy rögzített gomb is) ide görget a két mostani popup-űrlap helyett.

## Követelmények

- WordPress ≥ 6.5, PHP ≥ 8.1. Fejlesztve és tesztelve itt: **WordPress 7.1.3, PHP 8.5.12** (LocalWP, nginx 1.26, MySQL 8.4).
- Nincs külső függőség és build lépés.

## Telepítés

1. Másold az `ipf-quote` mappát a `wp-content/plugins/` alá.
2. Bővítmények → **IPF Ajánlatkérő** → Aktiválás.
3. Hozz létre egy oldalt (pl. „Gépi sztreccsfóliák – teszt”), és illeszd be a shortcode-ot.

## Shortcode

```
[ipf_ajanlatkeres product="Gépi sztreccsfólia" variants="Natúr,Fekete,Kék"]
```

| Attribútum | Alapérték     | Leírás                                                                                               |
| ---------- | ------------- | ---------------------------------------------------------------------------------------------------- |
| `product`  | az oldal címe | a termék neve; ez azonosítja a terméket a kérésben. Termékoldalon elhagyható.                        |
| `variants` | üres          | választható kivitelek vesszővel elválasztva (legfeljebb 6), `felirat` vagy `kulcs:felirat` alakban; üresen a kivitelválasztó nem jelenik meg |
| `lang`     | az oldal nyelve | csak felülírásra, pl. `en_US`; csak telepített nyelv fogadható el, egyébként az oldal nyelve marad |

A CSS és a JS csak azon az oldalon töltődik be, ahol a shortcode szerepel.

### Többnyelvű oldal (Polylang / WPML)

- Az űrlap **az oldal nyelvén** jelenik meg (`determine_locale()`), külön beállítás nélkül; a fordítás: `languages/ipf-quote-en_US.po/.mo`. Új nyelvhez a `languages/ipf-quote.pot` alapján kell egy `ipf-quote-<locale>.po/.mo`.
- Az űrlap a nyelvét elküldi, a szerver **ugyanazon a nyelven** válaszol (hibák, sikerüzenet), és a leadhez elmenti (admin: „Nyelv” oszlop).
- A kivitelek nyelvenként fordíthatók, de a kulcsuk közös marad, így a dataLayer és az admin nyelvtől független:
  - magyar oldal: `[ipf_ajanlatkeres variants="natur:Natúr,fekete:Fekete,kek:Kék"]`
  - angol oldal: `[ipf_ajanlatkeres variants="natur:Natural,fekete:Black,kek:Blue"]`
- A bővítmény csak a saját szövegtartományát tölti be a kért nyelven, mert a Polylang és a WPML a frontenden felülírja a `switch_to_locale()`-t.

## Mezők és döntések

- **Kapcsolattartás:** név*, cégnév*, e-mail\*, telefon (nem kötelező; visszahíváshoz).
- **3 üzleti adat:**
  - havi raklapszám-sáv\* (100 alatt / 100–500 / 500–2000 / 2000 felett, napi bontással is; a határok kb. a kis felhasználók, a félautomata gép megtérülése és az automata sor szintjén);
  - a fóliázás módja\* (a gép típusa → a fólia típusa);
  - a rakomány súlya (a fólia vastagságához).

  Mindegyikben van **„Nem tudom”** opció. Ha a raklapszámra vagy a gépre „Nem tudom” a válasz, a sikerüzenet szaktanácsadói visszahívást ígér.

- **Kivitel:** nem kötelező, az utolsó, „Nem tudom” opció van alapból kiválasztva. Ez a termékazonosítás része, nem üzleti adat.
- **Szabad szöveges „Megjegyzés” mező szándékosan nincs:** a feladat 2–3 strukturált adatot kér, és a szabad szöveg a spam fő csatornája.

## Előkalkuláció az értékesítőnek (csak admin)

A válaszokból becsült havi és éves fóliaigény (kg) és besorolás: _alkalmi vevő_ / _rendszeres_ / _nagy volumen_ / _visszahívás szükséges_. Iparági ökölszabály: előnyújtós gépnél 150–250 g, előnyújtás nélkül 350–450 g raklaponként; nehéz rakománynál ×1,25, könnyűnél ×0,8. A 100 kg-os minimum alatti igény **nem esik ki**: „alkalmi vevő” besorolást kap, mert évente egyszer is vásárolhat. Az értékek az `includes/class-estimate.php` konstansaiban hangolhatók, és az értékesítéssel validálandók; a látogató ebből semmit nem lát.

## Működés

| Réteg           | Megoldás                                                                                                                                                                                                                        |
| --------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Frontend        | `assets/quote.js` (vanilla JS, `fetch`), `assets/quote.css` (mobile-first)                                                                                                                                                      |
| Végpont         | `POST /wp-json/ipf-quote/v1/request` (`includes/class-rest.php`)                                                                                                                                                                |
| Kérésellenőrzés | saját nonce (`ipf_quote_submit`) a végponton → hibás vagy hiányzó nonce esetén **403**; a JS a `wp_rest` nonce-ot is küldi (`X-WP-Nonce`), hogy bejelentkezett felhasználónál se vesszen el a munkamenet. Kijelentkezett látogatónál a nonce minden vendégnél azonos, így csak azt igazolja, hogy a beküldő 24 órán belül letöltötte az oldalt; a botok ellen a honeypot és a lenti éles teendők védenek |
| Termékkontextus | a termék és a kivitellista HMAC-aláírással megy át; a szerver csak az aláírt listából fogad el kivitelt                                                                                                                         |
| Validálás       | `includes/class-fields.php`: whitelist a választós mezőkre, `sanitize_*`, `is_email`, a telefon mintája, webcím tiltva a névben és a cégnévben, a hozzájárulásnál szigorúan `1` → hibánál **422** mezőszintű magyar üzenetekkel |
| Tárolás         | privát CPT (`ipf_quote`), az adatok meta mezőkben; azonosító: **`IPF-ÉÉÉÉ-NNNNNN`** (a post ID-ből) → **201** `{ ref, callback, message }`                                                                                      |
| Kimenet         | késői escape (`esc_html`, `esc_attr`, `esc_url`); a válasz nem tükrözi vissza a nyers bemenetet                                                                                                                                 |
| Spamvédelem     | honeypot mező: ha kitöltik, a szerver csendes **200**-zal válaszol, nem ment, és mérési esemény sem keletkezik                                                                                                                  |

## Kipróbálás

### Sikeres beküldés

1. Nyisd meg a tesztoldalt kijelentkezve (vagy privát ablakban).
2. Töltsd ki kitalált adatokkal (pl. _Teszt Elek, Próba Kft., teszt@pelda.hu_), fogadd el az adatkezelést, majd küldd el.
3. Várt eredmény:
   - a gomb „Küldés folyamatban…” feliratra vált és letiltódik;
   - utána a zöld sikerüzenetben megjelenik az azonosító (pl. `IPF-2026-000123`).
4. **Tárolt adat:** Admin → **Ajánlatkérések**. A listában látszik a cég, a raklapszám, a becsült havi fóliaigény, a fóliázás módja és a kivitel; a sorra kattintva az összes adat és az **előkalkuláció** (becsült kg/hó, kg/év, besorolás).
5. **Mérési esemény:** a böngészőkonzolban `dataLayer` → az utolsó elem `quote_request_submitted`. Név, e-mail, telefon és cégnév nincs benne.

### Hibás beküldés

- Üres űrlap elküldése → összegző hibaüzenet, mezőszintű hibák, a fókusz az első hibás mezőre kerül, és nincs mérési esemény.
- Rossz e-mail (`nem-email`) → „Az e-mail-cím formátuma nem megfelelő…”.
- A hozzájárulás nélkül → a hozzájárulásra vonatkozó hibaüzenet.
- Hálózati hiba (DevTools → Network → Offline) → általános hibaüzenet, a kitöltött adatok megmaradnak, újrapróbálható.

### Manipulált kérések (DevTools vagy curl)

Az `<URL>` és a `<NONCE>` / `<SIG>` értékét a tesztoldal forrásából (a rejtett mezőkből) kell kimásolni.

```bash
# Hibás nonce → 403
curl -i -X POST "<URL>/wp-json/ipf-quote/v1/request" -F ipf_nonce=rossz -F product="Gépi sztreccsfólia"

# Nem whitelistelt érték → 422, errors.pallets
curl -i -X POST "<URL>/wp-json/ipf-quote/v1/request" -F ipf_nonce=<NONCE> -F product="Gépi sztreccsfólia" \
  -F variants="Natúr,Fekete,Kék" -F sig=<SIG> -F pallets=9999 -F wrapping=automatic \
  -F name=Teszt -F company=Teszt -F email=teszt@pelda.hu -F consent=1

# Hamisított termék / kivitellista → 422 (ipf_quote_invalid_context)
curl -i -X POST "<URL>/wp-json/ipf-quote/v1/request" -F ipf_nonce=<NONCE> -F product="Más termék" -F sig=<SIG>

# Honeypot kitöltve → 200 {"ok":true}, nincs rekord
curl -i -X POST "<URL>/wp-json/ipf-quote/v1/request" -F ipf_nonce=<NONCE> -F ipf_website=spam
```

Windows alatt (Git Bash) a curl az ékezetes parancssori értékeket nem UTF-8-ként küldi, ezért az aláírás nem egyezik → 422. Ilyenkor az ékezetes értékeket fájlból kell küldeni (`-F "product=<product.txt"`), vagy a böngésző konzoljából `fetch`-csel tesztelni.

Ha a névbe `<script>alert(1)</script>` kerül, a szerver kiszedi a tageket, az adminban pedig escape-elt szövegként jelenik meg.

### Mobil és billentyűzet

- DevTools → eszközemuláció, **360 px**: egy oszlop, nincs vízszintes görgetés, legalább 44 px-es érintési célok. Lent a rögzített „Ajánlatot kérek” gomb az űrlaphoz görget, és eltűnik, amikor az űrlap látszik.
- Csak billentyűzettel (Tab / Shift+Tab / Space / nyilak / Enter) végig kitölthető és elküldhető; a fókusz minden elemen látható.

## Tesztelve / nem futott

**Ténylegesen lefuttatva (LocalWP, WP 7.1.3, PHP 8.5.12, Chrome):**

- sikeres beküldés kijelentkezve (curl) és bejelentkezve (böngésző) → 201, azonosító, rekord az adminban;
- üres és hibás űrlap → mezőszintű hibák, fókusz az első hibán; hibás nonce → 403; nem whitelistelt érték, hamis kivitel és hamis termék → 422; honeypot → 200, nincs rekord;
- dupla kattintás → egy rekord; `<script>` a névben → tag nélkül mentve; `dataLayer` → csak sikeres beküldés után, személyes adat nélkül;
- 360 px széles nézet (iframe-ben): nincs vízszintes görgetés, minden érintési cél ≥ 44 px; billentyűzetes kitöltés, látható fókusz;
- `php -l` (PHP 8.1 és 8.5), `node --check`.

**Nem futott:**

- `WP_DEBUG` + `WP_DEBUG_LOG` melletti notice/warning-ellenőrzés (a helyi `wp-config.php`-ban ki van kapcsolva);
- PHPCS/WPCS (nincs telepítve);
- valódi mobileszköz és képernyőolvasó;
- élő környezet (LiteSpeed-cache, Cloudflare) – csak leírásként, lent;
- **Polylang**: helyben WPML van (beállítás nélkül), ezért a nyelvváltást a `lang` attribútummal teszteltem (magyar és angol tesztoldal: felület, kliens- és szerverüzenetek, sikerüzenet, admin). A Polylang automatikus nyelvfelismerése élesben ellenőrizendő.

## Ismert korlátok – ami az éles használathoz még hiányzik

- **Spamvédelem:** csak honeypot. Élesbe kell még:
  - időcsapda (aláírt token, legalább 3 mp);
  - rate limit IP-re és e-mailre;
  - Cloudflare Turnstile, csak az űrlap érintésekor betöltve;
  - WAF-szabály a végpontra;
  - az ismétlődő beküldések kiszűrése.
- **Nonce és oldalcache:** a nonce a renderelt HTML-ben van. Az éles oldal 7 napos LiteSpeed-cache-e mellett a nonce lejár (12–24 óra) → 403 („A munkamenet lejárt…”). Élesben a nonce-ot az űrlap első érintésekor frissen kell lekérni, vagy az oldalt ki kell zárni a cache-ből.
- **Nincs értesítés és integráció:** nincs e-mail az értékesítőnek, nincs visszaigazolás a látogatónak, nincs CRM/webhook (a feladat szerint szándékosan).
- **Adatkezelés:** az adatkezelési tájékoztató linkje a WP adatvédelmi oldalából jön (ha be van állítva). Adatmegőrzési idő és automatikus törlés nincs. A bővítmény eltávolításakor **az adatok megmaradnak** (üzleti adatok – tudatos döntés).
- **Analitika:** a `dataLayer`-esemény elkészül, de GTM/GA4 nincs bekötve; élesben a meglévő Consent Mode szerint kell kezelni.
- **Fordítás:** a forrásnyelv magyar (`ipf-quote` text domain, tudatos döntés); angol fordítás van (`en_US`), más nyelvhez a POT-ból kell fájlt készíteni.
- **JavaScript nélkül** az űrlap nem küldhető el (üzenet jelzi); a `method="post"` miatt ilyenkor sem kerül személyes adat az URL-be.
- **Jogosultság:** a leadeket minden Szerkesztő (Editor) szerepkörű felhasználó látja (`capability_type => post`); élesben saját jogosultság javasolt.
- **Kódstílus:** WPCS szerint készült, de PHPCS nem futott.
