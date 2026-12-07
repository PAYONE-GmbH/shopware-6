# 1.0.0
- Erste Version der PAYONE Payment Integration für Shopware 6.1

# 1.0.1
Fehlerbehebung

* Korrigierte Kodierung der Antwortparameter während PayPal ECS
* Fehlende CVC-Längenkonfigurationen für weniger verwendete Kartentypen hinzugefügt
* Ein Fehler wurde behoben, durch den benutzerdefinierte Felder in dem Bestellabschluss nicht angezeigt wurden, wenn nicht die standardmäßige Shop-Sprachen verwendet wurde. Wir unterstützen derzeit DE und EN und planen, dies zu erweitern.

Wartung

* Best Practices für die Überprüfung des Shopware-Codes eingebaut

# 1.0.2
Erweiterung

* Möglichkeit zum Teil-Einzug und Teil-Rückerstattung integriert

# 1.1.0

Neue Funktionen

* Teilweise Einzüge und Rückerstattungen sind jetzt möglich!
* UI-Verbesserungen in den Einstellungen (diese sind jetzt zusammenklappbar)
* Sie können jetzt die Autorisierungsmethode für jede Zahlungsmethode wählen!
* Neue Zahlungsmethode: iDeal
* Neue Zahlungsmethode: EPS

Fehlerbehebungen

* korrigierte PayPal ECS-Schaltfläche
* Übersetzungsfehler beim Checkout behoben
* Besseres Feedback bei der Überprüfung von API-Anmeldeinformationen ohne aktive PAYONE-Zahlungsmethoden
* ein Fehler behoben, der bei der Migration von 1.0.0 auf 1.0.1 auftreten konnte

Bekannte Inkompatibilitäten

* Backurlhandling in Shopware 6.2 ist derzeit fehlerhaft. Wenn ein Kunde zu seiner bevorzugten Zahlungsmethode umgeleitet wird, sich aber entscheidet, zu stornieren und eine andere Zahlungsmethode zu wählen, stehen keine PAYONE-Zahlungsmethoden zur Verfügung. Wir arbeiten an einer Lösung, um eine korrekte Handhabung dieses Anwendungsfalles zu ermöglichen.

# 2.0.0

Neue Funktionen

* Neue Zahlungsmethode: Vorauszahlung
* Neue Zahlungsmethode: Paydirekt
* Unterstützung des Storno-Zahlungsflusses von Shopware 6.2

Fehlerbehebung(en)

* ein Fehler behoben, durch den bestehende Einstellungen wie die Zuweisung von Zahlungsmethoden nach einem Plugin-Update verloren gehen konnten
* falsches Vertriebskanal-Routing von PayPal-Express-Zahlungen korrigiert (thx @boxblinkracer)
* verschiedene kleinere Korrekturen

Wartung

* Kompatibilität für Shopware 6.2.x+
* getestet mit Shopware 6.3.0.2
* Wir mussten die Unterstützung für Shopware <6.2.0 einstellen.

# 2.1.0

Neue Funktionen

* Neue Zahlungsmethode: PAYONE sichere Rechnung
* Neue Zahlungsmethode: Trustly
* Neue zahlungsspezifische Einstellung zur Übergabe der Shopware-Bestellnummer im Feld `narrative_text` für (Vor-)Autorisierungsanfragen

Fehlerbehebung(en)

* Überarbeitung der txstatus-Logik, so dass benutzerdefinierte Felder mit den Backend-Optionen übereinstimmen

# 2.2.0

Neue Funktionen

* Kompatibilität mit Shopware 6.4.x

Fehlerbehebungen

* API-Test für paydirekt behoben
* Lieferadresse bei Paypal-Zahlungen immer angeben
* gefixte Labels für PAYONE Statusmapping (endlich!)

Wartung

* getestet mit Shop-Version 6.4.1.0
* bessere Übersetzungen der Fehlermeldungen


# 2.3.0

Neue Funktionen

* neue PAYONE Berechtigungsverwaltung
* Status Mapping pro Zahlungsmethode möglich

Fehlerbehebungen

* Fix für die Freischaltung der Schaltfläche "Jetzt kaufen"
* PayPal Express: Telefonnummer ist kein Pflichtfeld mehr

Wartung

* getestet mit Shopware 6.4.3.1
* massive Überarbeitungen in der Pluginstruktur
* Elasticsearch Kompatibilität hergestellt

# 2.3.1

Fehlerbehebungen

* Abwärtskompatiblität zu Version <6.4.0

# 2.3.2

Fehlerbehebungen

* Transaktionstatus-Übertragung des txstatus "paid"

Wartung

* getestet mit Shopware 6.4.4.0

Hinweis

* Wir werden die Kompatibilität zu 6.2.* in zukünftigen Versionen einstellen

# 2.4.0

Neue Funktionen

* Neue Zahlart: Apple Pay
* Weiterleitung des Transaktionsstatus an Drittsysteme ermöglichen

Fehlerbehebungen

* Verschiedene Fehler in mehreren Sprachen behoben
* Fehler bei der Vorkasse behoben

Wartung

* Kompatibel mit 0€ Bestellungen
* getestet mit 6.4.1

# 2.4.1

Neue Funktionen

* PAYONE Zahlungsarten für 0€ Bestellungen gesperrt
* Apple-pay hinzugefügt
* Zahlartenbeschreibung hinzugefügt

Fehlerbehebungen

* Fehler beim Laden der Konfiguration behoben
* Storefront Anfragen korrigiert
* Fehlende Services behoben
* Fehlender Parameter bei der Vorkasse hinzugefügt

Wartung

* Abwärtskompatibilität beheben
* Kartentyp Discover entfernt
* Abhängigkeit zur GitHub-Pipeline hinzufügen
* getestet mit 6.4.5.0

# 3.0.0

Fehlerbehebungen

* Löschung von Kunden ist jetzt möglich
* Gutschrift nur bei noch nicht gutgeschriebenen Artikeln möglich
* Fehlende Abhängigkeiten hinzugefügt für die Installation via Store

Wartung

* Kompatibilität zu 6.4.7.0 hergestellt
* Unterstützung für 6.2 entfernt

# 3.1.0

Neue Funktionen

* Neue Zahlungsart: Rechnung
* Checkbox für Kreditkartenzahlungen hinzugefügt, um Zahlungsdaten zu speichern

Fehlerbehebungen

* Der Capturemode Parameter wurde entfernt bei abgeschlossenen Zahlungen
* den ZeroAmountCartValidator geupdatet
* Data Protection Check wird immer aktiviert

Wartung

* Artikel ohne Steuern werden beim Capture berücksichtigt
* Versandinformationen wurden bei Unzer hinzugefügt

Getestet mit:
Shopware 6.4.10.0

# 3.2.0

Neue Funktionen

* Neue Zahlungsart: Bancontact
* Bankgruppen Typen für iDEAL hinzugefügt
* Regelmäßiges automatisiertes reinigen der redirect Tabelle
* Zahlungsziel auf den Standardrechnungen für den Rechnungskauf hinzugefügt

Fehlerbehebung

* Versandkosten zu einzelnen Artikeln hinzugefügt
* Fehler in Regel zur Entfernung des gesicherten Rechnungskaufs behoben

# 3.3.0

Neue Funktionen

* Neue Zahlungsart: Ratepay Rechnungskauf
* Neue Zahlungsart: Ratepay Lastschrift
* Neue Zahlungsart: Ratepay Ratenkauf

Wartung

* Sales Landingpage ins Backend integriert
* Getestet mit 6.4.14

# 4.0.0

Neue Funktionen

* Unterstützung für Shopware 6.3 aufgehoben
* Allgemeine Code Optimierungen durchgeführt

* Wichtige Änderung: Die Transaktionsdaten von PAYONE Zahlungen
wurden bisher immer in den Zusatzfeldern der Bestellungen gespeichert.
Da die Zusatzfelder als JSON in der Datenbank gespeichert werden,
war das Durchsuchen der Transaktionsdaten bei großen Datenmengen nicht
sehr performant. Deshalb wurde für die Transaktionsdaten eine Entity
Extension eingerichtet, sodass die Daten in einer extra Datenbanktabelle
gespeichert werden, die deutlich performanter durchsucht werden kann.
Beim Plugin Update werden die alten Zusatzfelder in die Entity Extension
migriert und danach werden die Zusatzfelder gelöscht. Sollten Sie in Ihrem
eigenen Code oder zum Beispiel bei der Synchronisation zu externen Systemen
unsere Zusatzfelder verwendet haben, müssen Sie das auf die neue Entity
Extension anpassen.

Fehlerbehebung

* Löschung gespeicherter Kreditkarten entfernt

Wartung

* BIC aus der Lastschrift entfernt
* Getestet mit 6.4.16

### Lesen der Transaktionsdaten ###
```
$criteria = (new Criteria())
->addAssociation(PayonePaymentOrderTransactionExtension::NAME)
->addFilter(new EqualsFilter(PayonePaymentOrderTransactionExtension::NAME . '.transactionId', $payoneTransactionId));

/** @var null|OrderTransactionEntity $transaction */
$transaction = $this->transactionRepository->search($criteria, $context)->first();

/** @var PayonePaymentOrderTransactionDataEntity $payoneTransactionData */
$payoneTransactionData = $transaction->getExtension(PayonePaymentOrderTransactionExtension::NAME);
   ```

### Aktualisieren der Transaktionsdaten ###

```
$this->transactionRepository->upsert([[
   'id'                                         => $transaction->getId(),
   PayonePaymentOrderTransactionExtension::NAME => [
        'id' => $payoneTransactionData->getId(),
        'sequenceNumber' => 1,
        'transactionState' => 'appointed'
   ],
]], $context);
 ```

# 4.1.0

Neue Funktionen

* Neue Zahlungsart: Klarna Rechnung
* Neue Zahlungsart: Klarna Sofort
* Neue Zahlungsart: Klarna Ratenkauf
* Neue Zahlungsart: P24
* Der Kreditkarten - Kartentyp wird nun im Adminbereich bei den Bestelldetails angezeigt

Fehlerbehebung

* Fehler in der Weiterleitung behoben, wenn Multi-Saleschannels genutzt werden - Vielen Dank an @patchee500
* Fehler bei Unzer B2B behoben
* Fehler beim Refund mit falscher tx_id behoben

Wartung

* Getestet mit: 6.4.17.1

# 4.2.0

Neue Funktionen

* Neue Zahlungsart: PAYONE WeChat Pay
* Neue Zahlungsart: PAYONE Postfinance Card
* Neue Zahlungsart: PAYONE Postfinance E-Finance
* Neue Zahlungsart: PAYONE AliPay
* Opt-in für automatischen Capture

Fehlerbehebung

* Fehler mit der Bestellnummer bei paydirekt behoben
* Fehler beim Capture bei iDEAL behoben
* Fehler bei Datentyp Migration behoben
* Fehler bei der Unterstützung von Rabattcodes behoben

Wartung

* Zahlungsartenfilter Technologie verbessert
* Geburtstagsfeld aus der Zahlungsart offene Rechnung entfernt
* iDEAL Bankliste geupdated
* Getestet mit 6.4.20

# 4.2.1

Fehlerbehebung

* Fehler beim Capture in Bancontact behoben
* Schreibfehler in dfp snippet für Payla behoben
* Fehler txid in Datenbank behoben
* Fehler Klarna Eventname behoben

Wartung

* Getestet mit 6.4.20.2

# 5.0.2

Neue Funktionen

* Unterstützung für Shopware 6.5 hinzugefügt
* Unterstützung für Shopware 6.4 aufgehoben
* Allgemeine Code Optimierungen durchgeführt
* Falls Sie Klassen und Funktionen des Plugins in eigenen Plugins nutzen oder Code des Plugins erweitern, sollten Sie Ihren Code nach dem Update auf Funktionalität prüfen, da einige Stellen angepasst wurden

Wartung

* Getestet mit 6.5.1.1
* 1er Lauf getestet mit 6.5.2.1
* 2ter Lauf getestet mit 6.5.3.0

# 6.0.0

Neue Funktionen

* Unterstützung für Shopware 6.6 hinzugefügt
* Verbesserung der Refundfunktion auf der Bestelldetailsseite
* Neue Loggingfunktion auf der Bestelldetailsseite
* neue Zahlungsart: Amazon Pay Express
* neue Zahlungsart: Amazon Pay
* B2B Zahlungen für BNPL gesicherter Rechnungskauf

Fehlerbehebung

* iDEAL Bankliste geupdated
* Fehler beim Geburtstagsfeld in Unzer B2B behoben
* Hash Methode upgedated
* notification forwarding repariert
* notification logging repariert

Wartung

* getestet mit 6.5.8.9 und 6.6.1.2

# 6.0.1

Fehlerbehebung

* alte .js Datei entfernt

# 6.1.2

Neue Funktionen

* Einzelartikel für alle Zahlungsarten aktivieren
* Hinzufügen von Artikeldetails auf der Bestellungsdetailseite

Fehlerbehebungen

* Probleme mit dem Zahlungsfilter behoben
* Probleme mit der Rechtevergabe behoben
* Problem mit der Benachrichtigungsweiterleitungs-Detailseite behoben (Danke @hgnb99)
* Problem mit Apple Pay behoben

Wartung

* Kreditkarteninhaber hinzufügen
* Speicherung von SEPA-Mandaten entfernt
* composer.json angepasst
* getestet mit 6.6.5.1

# 6.2.0

Neue Funktionen

* neue Zahlart: PayPal v2
* neue Zahlart: PayPal Express v2

Fehlerbehebung

* zeigt Fehlermeldungen im Backend nur noch bei tatsächlichem Fehler an

Wartung

* webhooks: Sortierreihenfolge für Handler hinzugefügt
* getestet mit 6.6.9

# 6.3.0

Fehlerbehebung

* Das Problem mit der nicht übertragenen Telefonnummer wurde behoben
* Der Fehler im Zahlungsfilter bei leerem Warenkorb wurde behoben
* Die Validierung verschiedener Versandadressen wurde behoben

Wartung

* Bundesstaaten für bestimmte Länder hinzugefügt
* Webhook für die automatische Vorkasse auf 'paid' geändert
* Bankgruppentyp-Parameter für iDEAL entfernt
* getestet mit 6.6.10.5

# 7.0.0

Neue Funktionen

* Kompatibilität hergestellt mit 6.7.x

Fehlerbehebung

* PayPal: Fehler bei abweichender Liefer- und Rechnungsadresse behoben

Wartung

* Deaktivierte Zahlungsarten aus dem Frontend entfernt (Paydirekt, Trustly, Sofort)
* Getested mit 6.7.3

# 7.0.1

Neue Funktionen

* Verbessert den Kreditkartenprüfungsprozess durch die Einführung eines dedizierten Anfrage-DTO und eines generischen Anfrage-Enrichers.
* Vereinfacht die Kreditkartenprüfungsanfrage und reduziert die Abhängigkeit von bestimmten Bestell- oder Warenkorbinformationen. Außerdem zentralisiert es die Logik zur Anreicherung von Anfrageparametern.

Fehlerbehebung

* Behebt einen Fehler, der Probleme beim Bearbeiten von Bestellungen mit fehlgeschlagener Kreditkartenzahlungen verursacht.

Wartung

* Removes twig/twig requirement.

# 7.1.0

Neue Funktionen

* Neue Zahlart: Wero
* Neue Zahlart: GooglePay
* Kompatibilität zur Stücklisten-Funktion von Pickware Pro

Fehlerbehebung

* Behebt einen Fehler, der Probleme beim Konfigurieren von RatePay Profilen verursachte.
* Reaktivierung der optionalen Übermittlung von Bestellpositionen

Wartung

* Getestet mit 6.7.4.2

# 7.2.0

Neue Funktionen

* Bezahlinformationen werden nun für den PAYONE gesicherten Rechungskauf gespeichert und auf Rechnungen ausgegeben

Fehlerbehebung

* Lieferung von Bruttopreisen für Bestell- und Versand-Positionen in Payment Requests (auch für B2B-Kunden)
* Kompatibilität ab Shopware Version 6.7.5.0 hergestellt
* Ein gelegentlich auftretender Fehler beim Plugin-Update in PaymentMethodInstaller wurde behoben.
* Behebt einen Fehler bei der Bezahlung mit RatePay

Wartung

* Getestet mit 6.7.6.2

# 7.3.0

Neue Funktionen

* Neue Zahlart: Click to pay
* Erweiterung der Browserunterstützung für Apple Pay auf Chrome und Firefox

Fehlerbehebung

* Verbesserte Handhabung der Standardwerte für Zahlungsmethodeneinstellungen
* Optimierung der Installations-Routine
* Anpassung des CI-Workflows für die Migration auf Shopware 6.7
* Index für `order_transaction_id` hinzugefügt

Maintenance

* Bump cross-spawn auf 7.0.6

# 7.3.1

Fehlerbehebung

* Fehler in der Verkaufskanalverwaltung behoben (aufgetreten bei anderen Verwaltungssprachen als Deutsch und Englisch)
* Apple Pay: Problem bei neuen Bestellungen behoben
* Klarna: Verbesserte Verarbeitung bei neuen Bestellungen

# 7.3.2

Fehlerbehebung

* Fehler bei Teilerstattungen in Kreditkartentransaktionen behoben
* Apple Pay & Klarna: Probleme mit identischer Referenz-Nummer behoben
* Falschen Spaltennamen in API- und Transkationslog korrigiert

# 7.3.3

Neue Funktionen

* Google Pay: Button-Konfiguration in die PAYONE-Einstellungen integriert
* Klarna: Länder-Restriktionen entfernt

Bugfixes

* Beheben eines "undefined array key"-Zugriffs bei der Teilzahlungsprüfung
* Kreditkarte: Validierungsfehler im Checkout (Kompatibilitätsanpssung für Shopware 6.7.10.2)

# 7.4.0

Maintenance

* Apple Pay: Aktualisiert auf die Version 1.latest, um die Kompatibilität mit den neuesten Funktionen der Version 1 sicherzustellen.

Bugfixes

* Fehler behoben, durch den Positionen bei Teilerstattungen für Kreditkarten- / Click-to-Pay-Transaktionen nicht auswählbar waren

# 7.4.1

Bugfixes

* Problem behoben, bei dem fehlgeschlagene PAYONE-Zahlungen nach einer Weiterleitung nicht auf den konfigurierten Zahlungsstatus gesetzt wurden

# 7.4.2

Bugfixes

* Problem behoben, bei dem für PAYONE-Zahlungen die Standard-Rechnungsadresse anstelle der in der Bestellung verwendeten Rechnungsadresse übermittelt wurde
* Logging-Fehler mit Apple Pay behoben
* Verdrehte Übertragung von Vorname/Nachname behoben bei Apple Pay
* Weiterleitung von Notifications mit Sonderzeichen korrigiert
* Problem beim Wechsel der Zahlungsart nach Abbruch eines Express-Checkouts behoben

# 7.4.3

Bugfixes

* Problem behoben, bei dem Versandkosten-Rabatte nicht in den übermittelten Positionen enthalten waren, wodurch Klarna solche Bestellungen abgelehnt hat
* Übermittelten Bundesstaat der Lieferadresse für einige Länder korrigiert, z. B. Argentinien, Mexiko und Indien

# 7.5.0

Neue Funktionen

* Apple Pay: Das Merchant-Identity-Zertifikat und der private Schlüssel können jetzt in den Plugin-Einstellungen hochgeladen werden, für alle Verkaufskanäle oder je Verkaufskanal. Die Dateien werden beim Hochladen geprüft und im privaten Dateisystem gespeichert. Dateien in `config/apple-pay-cert/` werden weiterhin als Fallback verwendet.
* Apple Pay: Der Inhalt der Datei zur Domain-Verifizierung aus dem Apple-Developer-Portal kann jetzt in den Plugin-Einstellungen eingefügt werden. Der Shop stellt ihn unter `/.well-known/apple-developer-merchantid-domain-association` bereit, die Datei muss also nicht mehr auf den Server hochgeladen werden.
* Apple Pay: Neue Einstellung, um Apple Pay ohne eigenen Apple-Developer-Account zu nutzen (Mass Enablement). PAYONE erstellt dann die Apple-Pay-Session, ein eigenes Händlerzertifikat wird nicht benötigt. Voraussetzung ist die Freischaltung durch PAYONE; derzeit nur im Live-Modus verfügbar.

Fehlerbehebung

* Apple Pay: Die Bestellung wird jetzt vor der Autorisierung der Zahlung angelegt. Die Autorisierung verwendet die echte Bestellnummer als Referenz, sodass genehmigte Apple-Pay-Zahlungen nicht mehr ohne Bestellung im Shop bleiben können.
* Apple Pay: Das Apple-Pay-Fenster zeigt jetzt einen Fehler an, wenn die Bestellung oder die Zahlung fehlschlägt, statt Erfolg zu melden.
* Apple Pay: Für die Händler-Validierung werden nur noch Apple-Pay-Gateway-URLs akzeptiert.
* Apple Pay: Die Store-API-Route `store-api.payone.apple-pay.validate-merchant` ist wieder aufrufbar.
* Apple Pay: Apple Pay wird im Checkout nicht mehr angeboten, wenn keine unterstützte Kartenart eingestellt ist (Apple Pay meldet die Zahlart dann als nicht verfügbar). Die Plugin-Einstellungen zeigen in diesem Fall einen Warnhinweis.
* Fehlgeschlagene Zahlungen werden jetzt mit Fehlercode und Fehlermeldung von PAYONE im PAYONE-Log protokolliert (ohne Zahlungstoken, Kartendaten oder Zugangsdaten). Bisher war der Grund nur im PAYONE-Händlerportal sichtbar.

Breaking Changes

* Apple Pay: Die Routen `frontend.payone.apple-pay.process-payment` / `store-api.payone.apple-pay.process` und `AbstractApplePayRoute::process()` wurden entfernt. Die Storefront verwendet jetzt `frontend.payone.apple-pay.place-order`.
