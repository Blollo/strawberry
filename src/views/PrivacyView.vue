<template>
  <section class="reading legal">
    <h1>Privacy e cookie</h1>
    <p>Aggiornata il 26 dicembre 2026</p>
    <p>
      Giusti Riccardo è il titolare del trattamento dei dati di questo portfolio personale. Per domande o per esercitare
      i tuoi diritti puoi scrivere a <a href="mailto:info@giustiriccardo.it">info@giustiriccardo.it</a>.
    </p>

    <h2>Quando visiti il sito</h2>
    <p>
      Il server riceve l’indirizzo IP, la data e l’ora, la risorsa richiesta e informazioni tecniche sul browser. Questi
      dati servono a mostrare le pagine, individuare errori e proteggere il sito. La base giuridica è il legittimo
      interesse del titolare a mantenere il servizio funzionante e sicuro (art. 6, par. 1, lett. f del GDPR).
    </p>
    <p>
      I registri tecnici servono per il tempo necessario a rilevare e risolvere problemi o abusi. In caso di incidente,
      le informazioni pertinenti possono essere conservate fino alla conclusione delle verifiche e, se necessario, per
      tutelare un diritto.
    </p>

    <h2>Quando scrivi all’autore</h2>
    <p>
      Il <RouterLink :to="{ name: 'contact' }">modulo Contatti</RouterLink> richiede email e messaggio per inoltrare la
      tua richiesta e permettere all’autore di risponderti. Senza questi dati non è possibile inviare il modulo. La base
      giuridica è il legittimo interesse a gestire la corrispondenza ricevuta. Se chiedi di avviare trattative per un
      contratto, la base è l’esecuzione delle misure precontrattuali richieste da te (art. 6, par. 1, lett. b del GDPR).
    </p>
    <p>
      Il messaggio arriva nella casella di posta dell’autore. Il sito non ne archivia una copia nel database e non ti
      iscrive a una newsletter. La corrispondenza viene conservata fino alla conclusione dello scambio, salvo obblighi
      di legge o necessità di tutelare un diritto. Evita informazioni sensibili o dati di terzi.
    </p>

    <h2>Protezione dei moduli e area riservata</h2>
    <p>
      Per limitare invii ripetuti e accessi abusivi, il sito registra un identificativo ricavato dall’IP, il tipo di
      operazione e l’orario. Il conteggio considera gli ultimi 15 minuti. I record più vecchi vengono eliminati alla
      successiva operazione protetta da questo limite o alla pulizia programmata, se precedente. La finalità è la
      sicurezza del servizio, sulla base del legittimo interesse del titolare.
    </p>
    <p>
      L’accesso riservato utilizza email e credenziali protette per la durata dell’abilitazione. I link di recupero
      scadono dopo 30 minuti. I relativi codici protetti vengono eliminati dopo il ripristino o con la pulizia dei
      codici scaduti. L’assistente AI è riservato all’amministratore. Quando viene usato, il servizio AI riceve la
      conversazione recente e il tipo di pagina aperta. Il modulo Contatti non gli inoltra i messaggi.
    </p>

    <h2>Cookie e preferenze</h2>
    <p>
      Questo sito usa strumenti tecnici. Non impiega cookie pubblicitari o di profilazione né servizi di analisi del
      comportamento dei lettori.
    </p>
    <ul>
      <li>
        <strong>PHPSESSID</strong> è un cookie di prima parte che protegge l’invio dei moduli e gestisce l’accesso
        riservato. Viene creato quando serve per l’invio e dura per la sessione del browser. Dopo un’ora di inattività
        l’accesso amministrativo scade.
      </li>
      <li>
        <strong>theme</strong> ricorda la scelta del tema chiaro o scuro nella memoria di sessione della scheda
        (sessionStorage). Rimane sul dispositivo e si cancella tornando al tema di sistema o chiudendo la scheda.
      </li>
    </ul>
    <p>
      Puoi cancellare o bloccare questi dati nelle impostazioni del browser. Se blocchi i cookie, puoi leggere il sito
      ma i moduli e l’accesso riservato potrebbero non funzionare.
    </p>

    <h2>Chi riceve i dati</h2>
    <p>
      Il titolare utilizza Hosting Solutions (Genesys Informatica S.r.l.) per il sito e la posta elettronica. Il
      fornitore dichiara di avere la propria
      <a href="https://www.hostingsolutions.it/azienda/gdpr-normativa-europea-dati-personali" rel="noreferrer"
        >infrastruttura fisica in Italia</a
      >. I fornitori tecnici possono trattare i dati necessari a erogare e proteggere i servizi. Le copie di sicurezza
      sono soggette ai cicli di rotazione del servizio. I dati possono essere comunicati alle autorità quando previsto
      dalla legge.
    </p>
    <p>
      I link a negozi e social network portano a siti esterni. Se li segui, la destinazione riceve la tua richiesta e
      applica la propria informativa, anche per eventuali trasferimenti fuori dallo Spazio economico europeo.
    </p>

    <h2>I tuoi diritti</h2>
    <p>
      <strong
        >Puoi opporti in qualsiasi momento, per motivi legati alla tua situazione particolare, ai trattamenti basati sul
        legittimo interesse.</strong
      >
      In questo caso il trattamento cessa, salvo motivi legittimi prevalenti o necessità di tutelare un diritto in
      giudizio.
    </p>
    <p>
      Puoi chiedere accesso, rettifica, cancellazione, limitazione e, quando applicabile, portabilità dei dati. Per
      farlo scrivi a <a href="mailto:info@giustiriccardo.it">info@giustiriccardo.it</a>. Puoi anche segnalare una
      fotografia o un testo che ti riguarda indicando la pagina interessata.
    </p>
    <p>
      Hai diritto di presentare reclamo al
      <a href="https://www.garanteprivacy.it/" rel="noreferrer">Garante per la protezione dei dati personali</a>
      o all’autorità di controllo competente.
    </p>
  </section>
</template>
