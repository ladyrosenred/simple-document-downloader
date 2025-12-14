# Simple Document Downloader - WordPress Plugin

Egyszerű dokumentum- és képkezelő WordPress bővítmény admin felülettel és shortcode támogatással. Modern Tailwind CSS dizájnnal.

## Főbb jellemzők

✅ **Többféle fájltípus támogatás** - PDF, DOC, DOCX, JPG, PNG, GIF, WebP  
✅ **Biztonságos fájltárolás** - WordPress mappán kívül  
✅ **Többnyelvű felület** - Magyar és angol nyelv támogatás  
✅ **Admin feltöltés** - Egyszerű felület új fájlok feltöltéséhez  
✅ **Fájl csere** - Meglévő dokumentumok lecserélése backup-pal  
✅ **Fájl törlés** - Biztonságos törlés megerősítéssel  
✅ **Shortcode generátor** - Vizuális felület shortcode-ok létrehozásához  
✅ **3 különböző shortcode** - Lista, egyedi fájl, csoportos megjelenítés  
✅ **Fájlméret limit** - Konfigurálható maximális méret (alapértelmezett: 10 MB)  
✅ **MIME validáció** - Szigorú fájltípus ellenőrzés  
✅ **Nonce védelem** - CSRF támadások elleni védelem  
✅ **Jogosultság ellenőrzés** - Csak megfelelő jogosultsággal rendelkezők tölthetnek fel  
✅ **Modern UI** - Tailwind CSS alapú admin felület  

## Telepítés

### 1. Mappa létrehozása

A bővítmény a WordPress telepítési könyvtárán **kívül** tárol fájlokat. Győződj meg róla, hogy a szerver engedélyezi a mappa létrehozását.

**Példa struktúra:**
```
/var/www/html/
├── wordpress/              ← ABSPATH (WordPress telepítés)
│   ├── wp-content/
│   ├── wp-admin/
│   └── wp-config.php
└── documents/              ← Automatikusan létrejön
    ├── .htaccess
    ├── index.php
    └── *.pdf fájlok
```

### 2. Plugin aktiválás

1. Töltsd fel a plugin fájlokat a `wp-content/plugins/simple-document-downloader/` mappába
   - `simple-document-downloader.php` - Fő plugin fájl
   - `includes/class-shortcodes.php` - Shortcode-ok osztály
   - `languages/` - Fordítási fájlok (magyar, angol)
2. WordPress Admin → Bővítmények → **Simple Document Downloader** → Aktiválás

### 3. Ellenőrzés

A bővítmény aktiváláskor automatikusan:
- Létrehozza a `/documents` mappát a WordPress szülőkönyvtárában
- Létrehozza a `.htaccess` fájlt (közvetlen hozzáférés tiltása)
- Létrehozza az `index.php` fájlt (directory listing tiltása)
- Betölti a Tailwind CSS-t az admin oldalon
- Betölti a nyelvi fájlokat a WordPress beállítás szerint

### 4. Nyelv beállítása

A plugin automatikusan a WordPress nyelvi beállítását követi:

1. **WordPress Admin → Beállítások → Általános**
2. **Webhely nyelve** → Válassz nyelvet:
   - **Magyar** - A teljes felület magyarul jelenik meg
   - **English (United States)** - The entire interface appears in English
3. Mentés

A plugin minden szövege (admin felület, hibaüzenetek, shortcode-ok) automatikusan lefordításra kerül.

**Támogatott nyelvek:**
- 🇭🇺 Magyar (hu_HU)
- 🇬🇧 English (en_US)

## Használat

### Admin felület

**Elérés:** WordPress Admin → Eszközök → Dokumentumok kezelése

#### 1. Új fájl feltöltése

![Új fájl feltöltése](docs/upload-tab.png)

- Válaszd ki a fájlt (PDF, DOC, DOCX, vagy kép)
- Kattints a "Feltöltés" gombra
- Az eredeti fájlnév megmarad
- **Támogatott:** PDF, DOC, DOCX, JPG, PNG, GIF, WebP

#### 2. Fájl cseréje

![Fájl cseréje](docs/replace-tab.png)

- Válaszd ki a cserélendő fájlt a legördülő listából (fájlmérettel együtt látható)
- Válaszd ki az új fájlt
- Kattints a "Csere végrehajtása" gombra
- Az eredeti fájl `.bak` néven automatikusan mentésre kerül

#### 3. Fájlok listája

![Fájlok listája](docs/list-tab.png)

- Megtekintheted az összes feltöltött dokumentumot és képet
- Fájltípus ikonok: 📕 PDF, 📘 DOC/DOCX, 🖼️ Képek
- Látható: fájlnév, méret, módosítás dátuma
- Műveletek: 
  - **👁️ Megtekintés** - Megnyitás új ablakban
  - **🔄 Csere** - Átugrik a csere fülre
  - **🗑️ Törlés** - Biztonságos törlés megerősítéssel (JavaScript confirm)

#### 4. Shortcode generátor

![Shortcode generátor](docs/shortcodes-tab.png)

Vizuális felület shortcode-ok generálásához és másolásához.

**📄 Egyedi fájl:**
- Válassz ki 1 fájlt a dropdown-ból
- Választható stílus: Default / Inline / Button
- Élő előnézet a generált shortcode-ról
- 📋 Másolás gomb (vágólapra másolás 1 kattintással)

**📚 Több fájl:**
- Pipáld ki a kívánt fájlokat (checkboxok)
- Választható stílus: Default / Compact / Grid
- Limit beállítása (0 = mind)
- Dinamikus shortcode generálás
- 📋 Másolás gomb

**🗂️ Összes fájl:**
- Szűrés típus szerint: Mind / Csak PDF / Csak DOC / Csak DOCX / Csak képek
- Választható stílus: Default / Compact / Grid
- Limit beállítása (0 = mind)
- Automatikus shortcode generálás
- 📋 Másolás gomb

**Példa generált shortcode-ok:**
```
[display_document file="pelda.pdf" style="default"]
[display_documents files="file1.pdf, file2.jpg" style="grid" limit="5"]
[display_documents type="pdf" style="compact"]
```

### Shortcode használata

A plugin **3 különböző shortcode-ot** kínál a fájlok megjelenítésére:

---

## 1️⃣ `[list_documents]` - Egyszerű lista

Alapvető lista nézet minden fájllal.

```
[list_documents]
```

**Kimenet:**
```html
<ul class="document-list">
    <li>
        <span class="file-icon">📕</span>
        <a href="/?docs_download=pelda.pdf">pelda.pdf</a> (1.2 MB)
    </li>
    <li>
        <span class="file-icon">🖼️</span>
        <a href="/?docs_download=kepem.jpg">kepem.jpg</a> (345 KB)
    </li>
</ul>
```

---

## 2️⃣ `[display_document]` - Egyedi fájl megjelenítése

Egy konkrét fájl szép formázással történő megjelenítése.

### Paraméterek:
- `file` - A fájl neve (kötelező)
- `style` - Megjelenési stílus: `default`, `inline`, `button`

### Használati példák:

#### **Default stílus** (ajánlott):
```
[display_document file="arlista.pdf"]
```

**Megjelenés:**
```
┌─────────────────────────────────────────────────────┐
│ 📕  arlista.pdf                    [Letöltés ⬇️]   │
│     PDF • 1.2 MB                                    │
└─────────────────────────────────────────────────────┘
```

#### **Inline stílus** (szövegbe ágyazva):
```
Töltsd le az [display_document file="utmutato.pdf" style="inline"] fájlt.
```

**Megjelenés:**
```
Töltsd le az 📕 utmutato.pdf - PDF (1.2 MB) ⬇️ fájlt.
```

#### **Button stílus** (nagy gomb):
```
[display_document file="katalogus.pdf" style="button"]
```

**Megjelenés:**
```
┌───────────────────────────────────────┐
│  📕 katalogus.pdf (1.2 MB) ⬇️        │  ← Kék gomb
└───────────────────────────────────────┘
```

---

## 3️⃣ `[display_documents]` - Csoportos/szűrt megjelenítés

Több fájl megjelenítése szűréssel és különböző stílusokban.

### Paraméterek:
- `type` - Fájltípus szűrés: `pdf`, `doc`, `docx`, `image`, `all`
- `files` - Konkrét fájlnevek vesszővel elválasztva
- `limit` - Maximum hány fájl (0 = összes)
- `style` - Megjelenési stílus: `default`, `compact`, `grid`

### Használati példák:

#### **Összes fájl (default stílus):**
```
[display_documents]
```

#### **Csak PDF fájlok:**
```
[display_documents type="pdf"]
```

#### **Csak képek:**
```
[display_documents type="image"]
```

#### **Konkrét fájlok megjelenítése:**
```
[display_documents files="arlista.pdf, katalogus.pdf, kep1.jpg"]
```

#### **Maximum 5 fájl:**
```
[display_documents limit="5"]
```

#### **Compact stílus** (tömör lista):
```
[display_documents style="compact"]
```

**Megjelenés:**
```
📕 arlista.pdf ──────────────── PDF (1.2 MB) ⬇️
📘 dokumentum.docx ──────────── DOCX (850 KB) ⬇️
🖼️ kep.jpg ────────────────── JPG (345 KB) ⬇️
```

#### **Grid stílus** (kártya nézet):
```
[display_documents style="grid"]
```

**Megjelenés:**
```
┌────────────┐  ┌────────────┐  ┌────────────┐
│     📕     │  │     📘     │  │     🖼️     │
│ arlista.pdf│  │  doksi.docx│  │   kep.jpg  │
│ PDF•1.2 MB │  │ DOCX•850 KB│  │ JPG•345 KB │
│ [Letöltés] │  │ [Letöltés] │  │ [Letöltés] │
└────────────┘  └────────────┘  └────────────┘
```

#### **Kombinált példák:**

Csak PDF-ek grid nézetben, max 6 darab:
```
[display_documents type="pdf" style="grid" limit="6"]
```

Konkrét fájlok compact nézetben:
```
[display_documents files="fontos.pdf, info.docx" style="compact"]
```

---

## 📊 Stílus összehasonlítás

| Stílus | Legjobb használat | Megjelenés |
|--------|-------------------|------------|
| **default** | Részletes lista fájl adatokkal | Nagy kártyák bal szegéllyel |
| **compact** | Sok fájl tömör megjelenítése | Egysoros lista elemek |
| **grid** | Vizuális galéria, kevés fájl | Reszponzív kártya grid |
| **inline** | Szövegbe ágyazott link | Inline szöveg link |
| **button** | Call-to-action letöltés | Nagy kék gomb |

### Shortcode CSS testreszabása

Adj hozzá egyedi stílusokat a témád `style.css` fájljában:

```css
.document-list {
    list-style: none;
    padding: 0;
}

.document-list li {
    padding: 10px;
    margin: 5px 0;
    background: #f5f5f5;
    border-left: 3px solid #0073aa;
}

.document-list li a {
    text-decoration: none;
    color: #0073aa;
    font-weight: bold;
}

.document-list li a:hover {
    text-decoration: underline;
}
```

## Konfiguráció

### Fájlméret limit módosítása

Alapértelmezett: **10 MB**

 **Módosítás:**
 ```php
 // simple-document-downloader.php
 define('DOCS_MAX_SIZE', 50 * 1024 * 1024); // 50 MB
 ```
 
 ### Mappa elérési út módosítása

Alapértelmezett: `dirname(ABSPATH) . '/documents'`

 **Módosítás:**
 ```php
 // simple-document-downloader.php
 define('DOCS_ABS_PATH', '/custom/path/to/documents');
 ```
 
 ⚠️ **Figyelem:** Győződj meg róla, hogy az új mappa írható a webszerver számára!

## Biztonsági funkciók

| Védelem | Leírás |
|---------|--------|
| **WordPress mappán kívüli tárolás** | Fájlok nem érhetők el közvetlenül HTTP-n keresztül |
| **.htaccess védelem** | `Deny from all` direktíva |
| **Nonce ellenőrzés** | CSRF támadások elleni védelem |
| **Capability check** | Csak `upload_files` joggal rendelkezők tölthetnek fel |
| **MIME validáció** | Csak valódi PDF fájlok engedélyezettek |
| **Fájlméret limit** | DoS támadások elleni védelem |
| **Fájlnév sanitizálás** | Path traversal védelem (`basename()`) |
| **Output escaping** | XSS támadások elleni védelem |

Részletes biztonsági dokumentáció: [BIZTONSAG.md](BIZTONSAG.md)

## Jogosultságok

### Ki tölthet fel fájlokat?

Alapértelmezetten a következő szerepkörök:
- **Administrator** ✅
- **Editor** ✅
- **Author** ✅ (ha van `upload_files` capability)
- **Contributor** ❌
- **Subscriber** ❌

### Jogosultságok testreszabása

```php
// functions.php - Csak adminok tölthetnek fel
add_action('init', function() {
    $role = get_role('editor');
    $role->remove_cap('upload_files');
});
```

## Gyors útmutató: Shortcode generátor használata

### 1. Shortcode létrehozása 3 egyszerű lépésben:

**Lépés 1:** Menj az admin felületre
```
WordPress Admin → Eszközök → Dokumentumok kezelése → Shortcode-ok tab
```

**Lépés 2:** Válaszd ki a fájl(oka)t és állítsd be a megjelenítést
- **Egyedi fájl:** Válassz 1 fájlt dropdown-ból
- **Több fájl:** Pipáld ki a fájlokat
- **Összes fájl:** Állítsd be a szűrőket (típus, stílus, limit)

**Lépés 3:** Másold ki a generált shortcode-ot
- Kattints a **📋 Másolás** gombra
- A gomb zöldre vált: **✅ Másolva!**
- Shortcode a vágólapon!

### 2. Shortcode beillesztése WordPress-be:

1. Menj oda, ahol meg akarod jeleníteni a fájlokat (oldal/bejegyzés)
2. Gutenberg Editor: Használj **Shortcode blokk**ot
3. Classic Editor: Illeszd be közvetlenül
4. Mentés → Megtekintés

### 3. Tippek:

💡 **Grid stílus** - Képek megjelenítésére ideális  
💡 **Compact stílus** - Sok fájl listázásához  
💡 **Button stílus** - Call-to-action letöltésekhez  
💡 **Type="pdf"** - Csak PDF-ek szűrése  
💡 **Limit="5"** - Maximum 5 fájl megjelenítése  

## Gyakori problémák és megoldások

### Probléma: "A mappa nem írható" hiba

**Megoldás:**
```bash
# Linux/Unix
sudo chown www-data:www-data /var/www/html/documents
sudo chmod 755 /var/www/html/documents
```

### Probléma: 403 Forbidden a letöltésnél

**Ok:** Ez a normális működés! A fájlok csak a PHP handler-en keresztül érhetők el.

**Ellenőrzés:**
- Shortcode működik? ✅ Minden rendben
- Közvetlen URL nem működik? ✅ Biztonság működik

### Probléma: Nagy fájlok nem töltődnek fel

**Megoldás:** PHP beállítások módosítása (`php.ini`):
```ini
upload_max_filesize = 50M
post_max_size = 50M
max_execution_time = 300
```

### Probléma: .bak fájlok halmozódnak

**Megoldás:** A bővítmény már kezeli ezt! Csak az utolsó backup marad meg. Ha manuálisan szeretnéd törölni:
```bash
find /var/www/html/documents -name "*.bak" -delete
```

## Plugin struktúra

```
simple-document-downloader/
├── simple-document-downloader.php    ← Fő plugin fájl
│   ├── Beállítások (DOCS_ABS_PATH, DOCS_MAX_SIZE, DOCS_ALLOWED_MIMES)
│   ├── Mappa létrehozás és védelem (.htaccess, index.php)
│   ├── Többnyelvűség betöltése
│   ├── Letöltési handler
│   ├── Admin menü és űrlap feldolgozás
│   ├── Tailwind CSS betöltés
│   └── Admin felület renderelés
│
├── includes/                      ← Includes mappa
│   └── class-shortcodes.php       ← Shortcode-ok osztály
│       ├── SDM_Shortcodes osztály
│       ├── [list_documents] - Egyszerű lista
│       ├── [display_document] - Egyedi fájl (3 stílus)
│       ├── [display_documents] - Csoportos (3 stílus)
│       └── Helper metódusok (render_grid_style, render_compact_style, render_default_style)
│
├── languages/                     ← Fordítási fájlok
│   ├── simple-document-downloader.pot        ← Fordítási sablon
│   ├── simple-document-downloader-hu_HU.po   ← Magyar fordítás
│   ├── simple-document-downloader-hu_HU.mo   ← Magyar (compiled)
│   ├── simple-document-downloader-en_US.po   ← Angol fordítás
│   └── simple-document-downloader-en_US.mo   ← Angol (compiled)
│
├── docs/                          ← Dokumentáció mappa
│   └── MULTILINGUAL.md            ← Többnyelvűségi útmutató
│
├── README.md                      ← Dokumentáció
├── BIZTONSAG.md                   ← Biztonsági útmutató
└── .gitignore                     ← Git kizárási lista
```

### Miért külön fájlban a shortcode-ok?

✅ **Átláthatóbb kód** - Könnyebb navigálni  
✅ **Karbantarthatóság** - Shortcode-ok egy helyen  
✅ **OOP megközelítés** - Osztály alapú struktúra  
✅ **Skálázhatóság** - Könnyen bővíthető új shortcode-okkal  
✅ **Tesztelhetőség** - Elkülönített logika  

## Rendszerkövetelmények

- **WordPress:** 5.0 vagy újabb
- **PHP:** 7.4 vagy újabb
- **Szerver:** Apache vagy Nginx
- **Szükséges PHP funkciók:** `filesize()`, `readfile()`, `rename()`, `copy()`

## Változásnapló

### v2.1.1 (2025-01-01) - "Multilingual Support"
- 🌍 **ÚJ:** Többnyelvű támogatás (i18n)
  - Magyar (hu_HU) és angol (en_US) nyelv
  - Automatikus nyelvváltás WordPress beállítás szerint
  - Minden szöveg lefordítva (admin, shortcode-ok, üzenetek)
  - .po/.mo fordítási fájlok
  - .pot sablon fájl új nyelvek hozzáadásához
- 📝 Többnyelvűségi dokumentáció (docs/MULTILINGUAL.md)
- 🔧 .gitignore fájl hozzáadva

### v2.1 (2025-11-02) - "Törlés és Shortcode Generátor"
- 🗑️ **ÚJ:** Fájl törlés funkció
  - Biztonságos törlés Nonce védelemmel
  - JavaScript megerősítő popup
  - Piros törlés gomb a listában
  - Sikeres/sikertelen visszajelzés
- 📝 **ÚJ:** Shortcode generátor tab az admin felületen
  - 3 generátor típus: Egyedi fájl / Több fájl / Összes fájl
  - Élő shortcode előnézet
  - 📋 Vágólapra másolás 1 kattintással
  - Dinamikus frissítés (nincs "Generálás" gomb)
  - Checkbox lista több fájl kiválasztásához
  - Stílus választó minden típushoz
  - Limit beállítás
  - Típus szűrés (PDF, DOC, DOCX, képek)
  - Vizuális feedback másoláskor (✅ Másolva!)
- 🔧 **JAVÍTÁS:** Fájl feltöltés hiba javítva
  - `wp_handle_upload` és `target_path` ütközés megoldva
  - `realpath()` ellenőrzés hozzáadva
  - Debug logolás eltávolítva
- 🎨 4 tapos navigáció: Feltöltés / Csere / Lista / Shortcode-ok
- 🎨 Piros törlés gomb vizuális megkülönböztetéssel

### v2.0 (2025-11-02) - "Simple Document Downloader"
- 🎨 **ÚJ:** Modern Tailwind CSS admin dizájn
- 📄 **ÚJ:** Többféle fájltípus támogatás (PDF, DOC, DOCX, JPG, PNG, GIF, WebP)
- ✨ **ÚJ:** 3 shortcode fájlok megjelenítéséhez
  - `[list_documents]` - Egyszerű lista
  - `[display_document]` - Egyedi fájl (3 stílus: default, inline, button)
  - `[display_documents]` - Csoportos/szűrt (3 stílus: default, compact, grid)
- ✨ **ÚJ:** Fájltípus szűrés shortcode-okban (pdf, doc, docx, image)
- ✨ **ÚJ:** Limit opció shortcode-okban
- ✨ **ÚJ:** Konkrét fájlok megjelenítése shortcode-dal
- ✨ **ÚJ:** Új fájlok feltöltése
- ✨ **ÚJ:** Tab-os admin felület (Feltöltés/Csere/Lista)
- ✨ **ÚJ:** Dinamikus fájl ikonok fájltípusonként
- ✨ **ÚJ:** Statisztikai kártyák (fájlszám, tárterület, max méret)
- 🔒 **BIZTONSÁG:** Fájlok WordPress mappán kívül
- 🔒 **BIZTONSÁG:** .htaccess védelem
- 🔒 **BIZTONSÁG:** Fájlméret limit (10 MB)
- 🔒 **BIZTONSÁG:** Fejlett MIME validáció minden fájltípusra
- 🔒 **BIZTONSÁG:** Content-Disposition (inline/attachment) fájltípustól függően
- 🔧 Jobb backup kezelés (.bak fájlok)
- 🔧 Fejlett fájl lista nézet táblázattal
- 🔧 Hover effektek és animációk
- 🏗️ **REFACTOR:** Shortcode-ok külön osztályba szervezve (`class-shortcodes.php`)
- 🏗️ **REFACTOR:** OOP megközelítés a shortcode-oknál
- 🏗️ **REFACTOR:** Helper metódusok a különböző stílusok renderelésére
- 📝 Teljes biztonsági dokumentáció
- 🚀 Plugin átnevezve "Simple Download Manager"-ről "Simple Document Downloader"-re

### v1.0 (eredeti) - "Simple Download Manager"
- Alapvető csere funkció (csak PDF)
- Shortcode listázás
- Admin felület

## Licenc

Ez a bővítmény szabadon használható és módosítható.

## Támogatás

Ha kérdésed van vagy hibát találtál:
1. Olvasd el a [BIZTONSAG.md](BIZTONSAG.md) dokumentációt
2. Ellenőrizd a "Gyakori problémák" szekciót
3. Ha biztonsági problémát találsz, jelentsd felelősségteljesen

## Hozzájárulás

Pull request-ek és javaslatok üdvözöltek!

---

**Plugin:** Simple Document Downloader  
**Verzió:** 2.1  
**Text Domain:** simple-document-downloader  
**Utolsó frissítés:** 2025-11-02  
**Új funkciók:** 🗑️ Törlés | 📝 Shortcode generátor | 🔧 Feltöltés javítások
