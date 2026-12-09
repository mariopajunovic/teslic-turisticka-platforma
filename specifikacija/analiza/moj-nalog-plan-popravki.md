# Moj nalog (biznis + autor) - analiza i plan popravki

Datum: 2026-12-09. Izvor istine: `pencil/13_Moj-profil.pen` (izvod: `pencil-moj-nalog-izvod.md`).
Analiza: tri read-only agenta (biznis, autor, zajedničko) + ručna provjera ključnih nalaza.

## Zaključak

Podaci NISU mock - liste i brojevi dolaze iz baze. "Hardkodovan" utisak daju:
1. Pencil komponente postoje kao Vue fajlovi, ali su stubovi ili se ne koriste, pa stranice imaju gole `<input type="file">`, gola dugmad i admin editor.
2. Ekrani ne prate dizajn (nav, Moj profil, Mediji, Postavke, header naloga).
3. Hardkodovani srpski tekstovi van i18n (SettingsPanel, PostRow, 'MOJ NALOG', flash poruke, Fortify poruke, mailovi).
4. Više akcija u UI-u ne radi (uredi/obriši, greške u postavkama).

## Faza 0 - Pencil (prvo)

Šta u dizajnu fali ili treba odluku prije koda:
- [ ] Biznis "Događaji" (lista + forma sa Upload-om) - postoji u kodu, nema u dizajnu ni sidebaru.
- [ ] Biznis/Autor "Pregled" (dashboard) - postoji u kodu, nema u dizajnu.
- [ ] Puna forma listinga (JIB, godina, cijene, usluge, radno vrijeme po danima, lat/lng, društvene) - u dizajnu je samo "Moj profil" sa 7 polja.
- [ ] Forma oglasa - nije u dizajnu.
- [ ] Postavke: polje "Trenutna lozinka" (Fortify ga traži) - nema u dizajnu.
- [ ] Stanje "email nije potvrđen" + ponovo pošalji link - nije u dizajnu.
- [ ] Panel "Nalog na odobrenju" - nije u dizajnu (postoji samo NalogBlokiran).
Za svaku stavku: dodati ekran u .pen (od postojećih komponenti) ILI ukloniti iz koda.

## Faza 1 - Komponente po Pencil-u (temelj, bez njih nema 1:1)

| Pencil | Vue danas | Posao |
|---|---|---|
| Upload | `components/account/UploadBox.vue` stub, ne koristi se | funkcionalna (input, drag&drop, v-model fajlova, preview, greška, hint tipova/MB) |
| AvatarUpload | `components/account/AvatarUpload.vue` stub | funkcionalna (input, preview, inicijali, hint "JPG ili PNG, do 2 MB") |
| Editor | `components/account/RichEditor.vue` stub; forme koriste admin `RichTextField` (admin tokeni `bg-brand` ne postoje u javnom CSS-u) | javni editor po dizajnu |
| Switch | `ToggleSwitch.vue` radi, ne koristi se | koristiti |
| PanelTabs | `AccountTabs.vue` postoji, ne koristi se; layout ima inline pilule | koristiti, kratke labele iz dizajna |
| RedObjave | `PostRow.vue` - dugmad u `<Link>`, emit niko ne sluša | popraviti strukturu i akcije |
| PraznoStanje | `EmptyState.vue` - CTA se ne koristi | dodati CTA iz dizajna |
| Header naloga (logo, Moj nalog, avatar, Odjava) | koristi se javni `AppHeader` | napraviti po dizajnu |
| UspjehSnimanja, NalogBlokiran | ne postoje | napraviti |

## Faza 2 - Ekrani 1:1

Navigacija (`resources/js/constants/account.js`, `AccountLayout.vue`, `AccountSidebar.vue`):
- Biznis: Moj profil | Moje objave | Oglasi | Mediji | Postavke (mobile: Profil | Objave | Oglasi | Mediji | Postavke)
- Autor: Moje priče | Nova priča | Autorski profil | Postavke (mobile: Priče | Nova priča | Profil | Postavke)
- aktivno stanje po prefiksu (radi na /uredi, /nova, /en/...), linkovi kroz `localePath`, 'MOJ NALOG' u i18n.

Biznis:
- **Moj profil** = forma subjekta: StatusBadge, AvatarUpload, Naziv, Kategorija, Opis (500), Adresa, Telefon, E-mail, Radno vrijeme, Upload "Fotografije subjekta", Sačuvaj nacrt / Pošalji. (Danas je to profil korisnika unutar Postavki.)
- **Moje objave**: jedinstven feed (Biznis profil, Oglas, Priča), meta "Ažurirano dd.mm.yyyy. · Tip", "Razlog odbijanja:", thumb, CTA u praznom stanju.
- **Oglasi**: status Isteklo po roku, meta "Rok važenja / Isteklo / Sačuvano kao nacrt".
- **Mediji**: novi ekran - Upload (JPG, PNG, MP4 do 5 MB) + grid 4 kolone, galerija subjekta.
- **Postavke**: jedna kartica "Nalog" + kartica "Obavijesti" (2 switcha) + jedno dugme "Sačuvaj izmjene"; podnaslov "Upravljajte nalogom i obavijestima."

Autor:
- **Moje priče**: meta format iz dizajna, thumb, CTA, prikaz uspjeha (panel UspjehSnimanja).
- **Nova priča**: Galerija (Upload), sekcija "Poveži sa" (Biznis / Lokacija / Događaj), javni Editor; polje "Kratak izvod" nije u dizajnu.
- **Autorski profil**: AvatarUpload, Bio 500, "Pregled - Blok o autoru" (postoji `common/AuthorBlock.vue`), Sačuvaj nacrt / Pošalji na odobrenje (danas ide direktno uživo).
- **Postavke**: isto kao biznis; dodati kontroler (danas closure).

## Faza 3 - Funkcionalni bagovi (nezavisno od dizajna, visok prioritet)

1. **Postavke ne prikazuju greške** - Fortify koristi error bagove `updatePassword` / `updateProfileInformation`, `SettingsPanel.vue` ih ne čita; pogrešna lozinka / zauzet e-mail tiho propadaju. Sirovi status `password-updated` se prikazuje kao tekst; na BiznisPostavke flash dvaput.
2. **Dupli mail korisniku** pri odobrenju/odbijanju - `TracksStatus::bootTracksStatus` šalje `ContentStatusChanged`, a isto šalju i `AdminResourceController.php:225,235,245` i `BusinessesController.php:118,130,140`.
3. **Uredi/obriši u listama ne rade** - nema DELETE ruta za Business, Ad, Event, Story; klik na kantu otvara uređivanje; `<button>` unutar `<a>`.
4. **Blokiran korisnik sa aktivnom sesijom radi dalje** - `EnsureRole` provjerava samo ulogu; blokiranje ne gasi sesije.
5. **Izmjena objavljenog oglasa/događaja skida ga sa sajta** (nema pending toka kao kod biznisa/priča).
6. **Verifikacija e-maila u konfliktu sa odobravanjem** - link traži prijavu, a nalog na odobrenju ne može da se prijavi; nema UI za status/ponovno slanje; promjena e-maila poništi verifikaciju bez poruke.
7. Validacija: `category_id` prima kategoriju bilo kog tipa (BusinessObjavaRequest, AdRequest); limiti upload-a 10 MB i `image/*` umjesto dizajn 2/5 MB JPG/PNG; opis/bio 1000 umjesto 500.
8. Sitno: `FormTextarea` nema `hint` prop (hint za usluge se ne vidi); generička poruka greške u formama; razlog odbijanja se ne prikazuje na Uredi priče; mrtav kod na Pregled ekranima (`ukupno`, neiskorišten `Link`); hex boje umjesto tokena.

## Faza 4 - i18n i obavijesti

- Kolone `notify_status` / `newsletter` u `users` + poštovanje preferencije u `ContentStatusChanged`.
- Obavijest korisniku kad admin odobri nalog (danas samo promjena statusa).
- Hardkodovani tekstovi u i18n: SettingsPanel (Sačuvaj e-mail, Promijeni lozinku, Najmanje 8 znakova), PostRow (Izmjene na čekanju, Vraćeno na doradu), AutorProfil (Promijeni fotografiju, Sačuvaj profil), 'MOJ NALOG', Fortify poruke (na odobrenju, blokiran), RegisterResponse, flash poruke kontrolera; ključ `prijava_naslov` fali.
- Shared props: dodati avatar, inicijale i stanje verifikacije u `auth.user`.

## Predloženi redoslijed

1. Faza 3 tačke 1-4 (bagovi koji već sada smetaju na produkciji).
2. Faza 0 odluke + Pencil ekrani koji fale.
3. Faza 1 komponente.
4. Faza 2 ekrani (nav -> Postavke -> Moj profil -> Mediji -> Objave/Oglasi -> Autor).
5. Faza 3 ostatak + Faza 4.

---

## Urađeno 2026-12-09 (Faza 3, tačke 1-4)

- Postavke: Fortify error bagovi (`updatePassword`, `updateProfileInformation`) se čitaju; poruke uspjeha prevedene (nema više sirovog `password-updated`); dupli alert na BiznisPostavke uklonjen; srpske poruke i nazivi polja u validaciji (`lang/bs.json`, `lang/bs/validation.php`).
- Dupli mail: `approve`/`reject` u admin kontrolerima više ne šalju ručno; šalje samo `TracksStatus` (jednom). `vrati` i dalje šalje (status Nacrt trait ne pokriva).
- Uredi/obriši: `PostRow` ima pravi link za uređivanje i brisanje uz potvrdu; DELETE rute za objavu, oglas, događaj i priču (samo vlasnik); linkovi kroz `localePath`.
- Blokiran / neodobren korisnik sa aktivnom sesijom se odjavljuje (`EnsureRole`).
- Novi prevodi: migracija `2026_12_09_130000_prevodi_moj_nalog` (dopisuje samo ključeve koji fale) + `translations-import.json`.
- Testovi: `tests/Feature/NalogAkcijeTest.php`.

## Prijedlog: kompletan dizajn po ulogama (za Pencil, prije koda)

Cilj: svaka uloga ima SVE što joj treba za svoj sadržaj, bez slijepih ulica.

### Biznis korisnik (jedan subjekt po nalogu - tako je i u bazi danas)
| Ekran | Šta mora imati | Stanje u dizajnu |
|---|---|---|
| Pregled (početna naloga) | status subjekta, brojevi po statusu za SVE tipove (profil, oglasi, događaji), "zahtijeva pažnju" (odbijeno/vraćeno sa razlogom), brze akcije | NEMA - dizajnirati |
| Moj profil (subjekt) | sva polja koja javna stranica biznisa prikazuje: naziv, kategorija, kratki + detaljni opis, adresa/lokacija na mapi, kontakt (telefon, e-mail, web, društvene), radno vrijeme, usluge, način plaćanja, raspon cijena, logo, naslovna, galerija, status + razlog, Sačuvaj nacrt / Pošalji | DJELIMIČNO (7 polja) - proširiti |
| Moje objave | jedinstven feed svih tipova sa filterom po tipu i statusu | IMA |
| Oglasi + forma | lista sa rokom/isteklo; forma: naslov, vrsta, cijena, rok, opis, fotografije | lista IMA, forma NEMA |
| Događaji i manifestacije + forma | lista; forma: naslov, vrsta, datum + vrijeme, lokacija, organizator, opis, naslovna + galerija | NEMA - dizajnirati |
| Mediji | galerija subjekta (upload, brisanje, redoslijed, naslovna) | IMA |
| Postavke | nalog (e-mail, lozinka sa trenutnom lozinkom), obavijesti (2 switcha), status potvrde e-maila + ponovo pošalji | DJELIMIČNO |

### Autor
| Ekran | Šta mora imati | Stanje u dizajnu |
|---|---|---|
| Pregled | brojevi po statusu, "zahtijeva pažnju", brza akcija Nova priča | NEMA |
| Moje priče | lista sa filterom po statusu, uredi/obriši | IMA |
| Nova priča / Uredi | naslov, kategorija, kratki izvod (koristi se na karticama na sajtu), editor, naslovna + galerija, Poveži sa (biznis/lokacija/događaj, više veza - postoji `ContentLink`) | IMA (bez izvoda i naslovne) |
| Autorski profil | avatar, ime, bio, preview bloka "O autoru" | IMA |
| Postavke | isto kao biznis | DJELIMIČNO |

### Zajedničko
- Header naloga (logo, Moj nalog, avatar, Odjava) - IMA u dizajnu, nema u kodu.
- Paneli: Prazno, Uspjeh slanja, Nalog blokiran - IMA; dodati: Nalog na odobrenju, Potvrdi e-mail.
- Dijalog potvrde brisanja - NEMA (sada se koristi browserov confirm).
- Mobile verzije svih novih ekrana.
