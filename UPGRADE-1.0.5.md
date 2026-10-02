# FloraSelector Free 1.0.5 — vertaalrelease

Deze WordPress-versie gebruikt dezelfde plantnamen, taalgegevens voor de bezoekersinterface, veiligheidsmeldingen en maand-/regiolabels als FloraSelector 1.16.11. Beschikbare talen: NL, EN, FR, DE, SV, NB (Noors Bokmål), DA en ES. De bezoekers- en beheertaal zijn afzonderlijk instelbaar.

Ook de Free-specifieke beheerschermen, het versieoverzicht, eigen planten, seizoenen, afbeeldingenbeheer, afbeeldingsimport en klimaatfoutmeldingen zijn aangevuld. De Free-versie bevat geen actieve affiliateknoppen; de standaardvertaalgegevens zijn gelijk aan de commerciële versie waar die relevant zijn.

De bestaande map `floraselector/`, het bestand `floraselector.php` en het text domain `floraselector` blijven behouden. Free blijft zonder licentie werken. De commerciële licentiemodule is niet toegevoegd; klantprojecten en PDF-export zijn geen onderdelen van de Free-distributie. Onbeperkte eigen planten en afbeeldingen blijven onderdeel van Free.

## Validatie

- 104 schermuitvoeren: 13 frontend-/backendschermen maal acht talen; geen PHP-fouten of syntaxfouten in inline JavaScript.
- Acht DOM-tests: Top 20, handmatige combinatie en gelijke scores bij dezelfde invoer in alle talen.
- 288 veiligheidsscenario’s: honden, katten, honden en katten, andere huisdieren en kinderen; afzonderlijk en gecombineerd; onbekend, voorzichtig, veilig en giftig.
- 128 combinaties van algemene plantwaarschuwingen.
- Klimaat- en afbeeldingsimportmeldingen en de JavaScript-taalgegevens van het beheer gecontroleerd in acht talen.
- Alle PHP-, JavaScript- en JSON-bestanden geldig; 1.118 gedeelde en Free-specifieke tekstingangen met acht taalwaarden.
- De originele 73 plantrecords, botanische veiligheidsregistratie, klimaatprofielen en vier postcodebestanden zijn ongewijzigd.
- De plant-, renderer-, maand- en regiotaalgegevens zijn identiek aan de commerciële versie 1.16.11.

De tests gebruiken PHP met WordPress-testinterfaces en JavaScript met een DOM-testomgeving. Geen live WordPress-database, volledige browser-/mediabibliotheektest, externe downloads, WordPress Plugin Check of onafhankelijke taalkundige beoordeling uitgevoerd. De bestaande botanische veiligheidsclassificaties zijn niet opnieuw gecertificeerd.

## Installatie

Upload `floraselector-1.0.5-final.zip` over de bestaande WordPress-versie en vervang die. Verwijder de bestaande plugin niet vooraf. Maak eerst een back-up en controleer de update op een testkopie. Leeg daarna de pagina-/optimalisatiecache en herlaad zonder browsercache.

Controleer bij FloraSelector → Talen apart de bezoekers- en beheertaal. Test vragen, plantnamen, bloeitijden, veiligheidsfilters, combinaties, eigen planten en afbeeldingenbeheer. Bestaande zelf ingevoerde namen en teksten worden behouden en niet inhoudelijk automatisch vertaald.

Dit pakket is lokaal voorbereid; het is niet gepubliceerd naar WordPress.org.
