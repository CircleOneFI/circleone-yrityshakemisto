# CircleOne Yrityshakemisto

WordPress-lisäosa, joka julkaisee alueen yritykset hakemistona kunnan tai yritysyhdistyksen sivustolla. Kävijä löytää yrityksen palveluluokan perusteella tai hakutaulukosta. Yritys voi päivittää omat tietonsa omalla tunnuksellaan.

## Sisällys

- [Vaatimukset](#vaatimukset)
- [Käyttöönotto](#käyttöönotto)
- [Sisällöt](#sisällöt)
- [Lohko](#lohko)
- [Yritysten tunnukset](#yritysten-tunnukset)
- [Julkiset tiedot ja rajapinta](#julkiset-tiedot-ja-rajapinta)
- [Ulkoasu](#ulkoasu)
- [Tarkistuskomento](#tarkistuskomento)
- [Kehitys](#kehitys)
- [Poisto](#poisto)
- [Lisenssi](#lisenssi)

## Vaatimukset

| Vaatimus | Versio |
|---|---|
| WordPress | 7.2 tai uudempi |
| PHP | 8.4 tai uudempi |
| Advanced Custom Fields Pro | Pakollinen |

Jos jokin puuttuu, lisäosa näyttää hallinnassa ilmoituksen eikä tee muuta.

## Käyttöönotto

1. Asenna ja aktivoi ACF Pro.
2. Lataa `circleone-yrityshakemisto.zip` [uusimmasta julkaisusta](https://github.com/CircleOneFI/circleone-yrityshakemisto/releases/latest), asenna se kohdasta **Lisäosat > Lisää lisäosa > Lataa lisäosa** ja aktivoi se.
3. Lisää toimialat, palvelut ja yritykset.
4. Lisää sivulle lohko **Yrityshakemisto**.

Uudet versiot näkyvät WordPressin päivityksissä. Lisäosa asentaa päivityksen vain, jos julkaisu on allekirjoitettu ylläpitäjän avaimella.

Kartta yrityksen muokkausnäkymässä tarvitsee Google Maps -avaimen, joka annetaan ACF:n asetuksissa.

## Sisällöt

| Sisältötyyppi | Nimi hallinnassa | Sisältö |
|---|---|---|
| `company` | Yritykset | Yrityksen tiedot, toimiala ja palvelut |
| `service` | Palvelut | Palvelupuu |
| `industry` | Toimialat | Toimialat |

Toimialan ja palvelun otsikko voi alkaa koodilla, esimerkiksi `43320 Rakennuspuusepän asennustyöt` tai `1.2. Remontit`. Koodi ei ole pakollinen.

Palvelupuu syntyy kahdesta kentästä. **Palvelun ID** on palvelun oma numero. **Vanhempi** on yläluokan palvelun ID, ja pääluokalla se on tyhjä. Luokka näkyy hakemistossa vasta, kun siinä tai sen alaluokassa on julkaistu yritys.

Sisältötyyppien nimet ovat yleisiä. Jos toinen lisäosa käyttää samaa nimeä, hallinnassa näkyy ilmoitus.

## Lohko

| Asetus | Vaihtoehdot |
|---|---|
| Näytä | Palveluhaku ja yrityshaku, vain palveluhaku tai vain yrityshaku |
| Oletuksena näkyvät sarakkeet | Taulukon sarakkeet. Yrityksen nimi näkyy aina. |

Palvelin tulostaa kaikki yritykset valmiiksi HTML:ään, joten hakemisto on luettavissa ilman JavaScriptiä. Selaimessa siihen lisätään välilehdet, haku, lajittelu, sarakkeiden valinta ja sivutus. Samalla sivulla voi olla useita lohkoja.

Haku kohdistuu yrityksen nimeen, Y-tunnukseen, toimialaan, palveluihin, perustamisvuoteen ja markkina-alueeseen.

## Yritysten tunnukset

Luo yritykselle käyttäjä, jonka rooli on **Yritys**, ja merkitse käyttäjä yrityksen kirjoittajaksi. Kirjautumisen jälkeen yritys päätyy suoraan yritysluetteloon, ja hallinnasta on piilotettu se, mitä yritys ei tarvitse. Muiden käyttäjien hallinta ei muutu.

Lisäosa luo roolin `company` vain, jos sitä ei ole. Uusi rooli saa muokata omia julkaistuja yrityksiään mutta ei julkaista uusia. Yritykset käyttävät WordPressin sivujen oikeuksia, joten rooli tarvitsee oikeudet `edit_pages` ja `edit_published_pages`. Olemassa olevan roolin oikeuksia lisäosa ei muuta.

## Julkiset tiedot ja rajapinta

Hakemisto näyttää vain julkaistut yritykset. Julkisia ovat kaikki yrityksen kentät paitsi **Yhteyshenkilö**. Myös ALV-tunnus ja muistiinpanot ovat julkisia: ne eivät näy lohkossa, mutta ne saa rajapinnasta.

| Reitti | Sisältö |
|---|---|
| `/wp-json/circleone-yrityshakemisto/v1/companies` | Yritykset |
| `/wp-json/circleone-yrityshakemisto/v1/services` | Palvelupuu ja yritysten määrät |
| `/wp-json/circleone-yrityshakemisto/v1/industries` | Toimialat |

Reitit ovat avoimia ja vain lukua varten. Sisältötyypit eivät ole WordPressin omassa rajapinnassa (`/wp/v2`), koska se näyttäisi myös yritysten käyttäjätilit. Salasanalla suojattu yritys ei ole julkinen. Yritysten tietoihin kirjoitettuja lyhytkoodeja ei suoriteta.

Tiedot ovat välimuistissa enintään 12 tuntia. Välimuisti tyhjenee aina, kun yritys, palvelu tai toimiala tallennetaan tai poistetaan. Jos muutat kenttiä suoraan tietokantaan tai skriptillä, tyhjennä se komennolla `wp transient delete coyh_model`.

## Ulkoasu

Teema säätää ulkoasun CSS-muuttujilla, jotka voi asettaa esimerkiksi `body`-elementille:

```css
body {
	--yrityshakemisto-accent: #dcefe3;
	--yrityshakemisto-accent-text: #12372a;
}
```

| Muuttuja | Käyttö | Oletus |
|---|---|---|
| `--yrityshakemisto-accent` | Valittu välilehti, valittu sarake ja sivutuksen painikkeet | `#d8e9fc` |
| `--yrityshakemisto-accent-text` | Teksti edellisten päällä | `#002b4f` |
| `--yrityshakemisto-control` | Muut painikkeet ja taulukon otsikkorivi | `#f7f8f9` |
| `--yrityshakemisto-control-hover` | Painike osoittimen alla | `#eef3fc` |
| `--yrityshakemisto-control-text` | Teksti edellisten päällä ja palvelupuussa | `#002b4f` |
| `--yrityshakemisto-surface` | Palvelupuun ja yrityskortin tausta | `#f4f4f4` |
| `--yrityshakemisto-current` | Valittu palvelu puussa | `#d8e9fc` |
| `--yrityshakemisto-border` | Hakukentän, valikon ja välilehtien reuna | `#6b7785` |
| `--yrityshakemisto-line` | Taulukon rivien väli | `#d5dadf` |
| `--yrityshakemisto-focus` | Näppäimistökohdistuksen kehys | `#002b4f` |
| `--yrityshakemisto-radius` | Kulmien pyöristys | `5px` |
| `--yrityshakemisto-font-size` | Taulukon ja yrityskortin kirjasinkoko | `0.9em` |

Kun vaihdat värejä, tarkista tekstin kontrasti (vähintään 4,5:1).

## Tarkistuskomento

```bash
wp yrityshakemisto check
```

Komento kertoo yritysten, toimialojen, palveluiden ja lohkojen määrät, yritykset palveluittain ja poikkeamat, esimerkiksi viittaukset poistettuun palveluun. Se vain lukee.

## Kehitys

Lisäosassa ei ole käännösvaihetta eikä ulkopuolisia kirjastoja: `assets/` ladataan sellaisenaan.

```
circleone-yrityshakemisto.php   vaatimukset, tiedostojen lataus ja käynnistys
includes/
  class-coyh-directory.php      hakemisto: ainoa, joka lukee yrityksiä, palveluita ja toimialoja
  class-coyh-content.php        sisältötyypit ja rooli
  class-coyh-fields.php         ACF-kentät
  class-coyh-block.php          lohkon HTML
  class-coyh-rest.php           rajapinta
  class-coyh-company-role.php   yritysroolin hallintanäkymä
  class-coyh-cli.php            tarkistuskomento
  class-coyh-updater.php        päivitykset GitHub-julkaisuista
blocks/, assets/                lohkon määrittely, editori, selaimen koodi ja tyylit
dev/seed.php                    keksitty testidata
tests/                          testit ja muistinvarainen WordPress
```

```bash
php tests/run.php        # testit, ei vaadi WordPressiä
composer install         # kerran: PHPCS
composer lint
```

Testidata Local-sivustolle: `wp eval-file dev/seed.php`, poisto `wp eval-file dev/seed.php poista`.

### Uuden version julkaisu

1. Vaihda versionumero neljään paikkaan: `circleone-yrityshakemisto.php` (rivi `Version` ja vakio `COYH_VERSION`), `readme.txt` (rivi `Stable tag`) ja `package.json`.
2. Kirjaa muutokset tiedoston `readme.txt` osioon Changelog.
3. Tee commit ja työnnä versiotagi: `git tag v0.1.0 && git push origin main v0.1.0`.
4. Kun työnkulku Release on valmis, allekirjoita ja julkaise: `bin/sign-release.sh v0.1.0`. Skripti poistaa samalla kolmea uusinta vanhemmat julkaisut. Niiden tagit säilyvät.

## Poisto

Lisäosan poistaminen käytöstä tai kokonaan ei poista yrityksiä, palveluita, toimialoja, käyttäjiä eikä roolia. Vain lisäosan oma välimuisti poistetaan.

## Lisenssi

GPL-2.0-or-later, katso [LICENSE](LICENSE).

Copyright (C) 2026 CircleOne / Teemu Jönkkäri
