# Izvod iz pencil/13_Moj-profil.pen (korisnički dio "Moj nalog") - stanje 2026-12-09

Sadržaj u dizajnu je primjer (mock), ne stvarni podaci. Izvor istine za RASPORED, polja, kontrole i tekst labela.

## Biznis - sidebar (desktop): MOJ NALOG: Moj profil | Moje objave | Oglasi | Mediji | Postavke
## Biznis - mobile PanelTabs: Profil | Objave | Oglasi | Mediji | Postavke
## Autor - sidebar: Moje priče | Nova priča | Autorski profil | Postavke ; mobile: Priče | Nova priča | Profil | Postavke
## Header nalog: logo "teslić" | "Moj nalog" | avatar inicijali | Odjava

### Biznis - Moj profil (ZnXQG / MuqjM)
Naslov "Moj profil" + StatusBadge (Nacrt). Podnaslov "Uredite javne informacije o vašem subjektu."
AvatarUpload "Promijeni fotografiju" (JPG ili PNG, do 2 MB)
Polja: Naziv subjekta | Kategorija (select) | Opis (textarea, "Najviše 500 znakova") | Adresa | Telefon | E-mail | Radno vrijeme (tekst, npr "Pon–Sub: 08–17h")
"Fotografije subjekta" - Upload (Prevucite fotografije ili kliknite za odabir; JPG ili PNG, do 5 MB po fotografiji)
Dugmad: Sačuvaj nacrt | Pošalji na odobrenje

### Biznis - Moje objave (doBZT / cNJFT)
"Pregled i upravljanje vašim objavama." + dugme "Nova objava"
Lista RedObjave: naslov, meta "Ažurirano dd.mm.yyyy. · <Tip: Biznis profil|Oglas|Priča|Nacrt>", StatusBadge (Objavljeno/Na odobrenju/Odbijeno/Nacrt), akcije uredi/obriši; Odbijeno ima crveni red "Razlog odbijanja: ..."
NAPOMENA: lista miješa tipove (Biznis profil, Oglas, Priča) - jedinstven feed svih objava korisnika.

### Biznis - Oglasi (sPzq3 / YnXAR)
"Vaši oglasi i njihov rok važenja." + "Novi oglas"
Red: naslov, "Rok važenja: dd.mm.yyyy." / "Isteklo: ..." / "Sačuvano kao nacrt", StatusBadge (Objavljeno/Na odobrenju/Isteklo/Nacrt), uredi/obriši

### Biznis - Mediji (dOcAc / wC22q)
"Galerija fotografija i video zapisa vašeg subjekta." Upload (JPG, PNG ili MP4 - do 5 MB po datoteci) + grid slika (4 kolone desktop)

### Biznis/Autor - Postavke (kpTFD / hIkRR / y8hygz / KmSOt)
"Upravljajte nalogom i obavijestima."
Kartica "Nalog": E-mail | Nova lozinka | Potvrdi novu lozinku (Najmanje 8 znakova)
Kartica "Obavijesti": Switch "E-mail obavijesti o statusu objava" (Primajte e-mail kada se status vaše objave promijeni.) | Switch "Newsletter" (Novosti, savjeti i obavijesti o platformi.)
Dugme: Sačuvaj izmjene

### Autor - Moje priče (ol9kb / VEmEC): "Vaše objavljene i sačuvane priče." red: naslov, "Objavljeno|Poslano|Sačuvano dd.mm.yyyy. · Priča|Nacrt", badge
### Autor - Nova priča (QLENQ / s4ZYG9)
"Napišite priču i pošaljite je na odobrenje administratoru."
Naslov | Kategorija | Sadržaj priče (Editor) | Galerija fotografija (Upload, JPG ili PNG do 5 MB) | Sekcija "Poveži sa" ("Povežite priču sa biznisom, lokacijom ili događajem iz Teslića."): Biznis (select) | Lokacija (select) | Događaj (select)
Dugmad: Sačuvaj nacrt | Pošalji na odobrenje
### Autor - Autorski profil (HpoKU / hORWY)
"Vaše javne informacije kao autora priča." AvatarUpload | Ime i prezime | Biografija (Najviše 500 znakova) | Pregled - Blok o autoru ("O AUTORU" preview) | Sačuvaj nacrt | Pošalji na odobrenje
### Paneli stanja
- Prazno (MAjzB): "Još nemate objava" / "Kreirajte prvu objavu i pošaljite je na odobrenje administratoru." / Nova objava
- UspjehSnimanja (isiM2): "Sadržaj je poslan na pregled" / "...Obavijestićemo vas e-mailom kada bude objavljen." / "Nazad na moje priče"
- NalogBlokiran (ZgUhW): "Nalog je deaktiviran" / "Vaš nalog je privremeno deaktiviran. Za više informacija kontaktirajte administratora platforme." / "Kontaktirajte administratora"

### NEMA U DIZAJNU
- Biznis "Događaji" (lista + forma) - postoji u kodu, ne u dizajnu
- Biznis "Pregled"/dashboard i Autor "Pregled" - postoje rute u kodu (nalog.biznis.pregled, nalog.autor.pregled); provjeriti ima li ih u dizajnu (nema u 13_Moj-profil.pen)
- Biznis forma "Nova objava" (puna forma listinga) - u dizajnu je "Moj profil" jedna forma subjekta
