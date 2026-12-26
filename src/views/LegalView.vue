<template>
  <section class="reading legal">
    <h1>Note legali</h1>
    <p>
      Giusti Riccardo cura questo portfolio personale dedicato ai suoi libri, ai racconti e alle fotografie. Per
      contattare l’autore scrivi a <a href="mailto:info@giustiriccardo.it">info@giustiriccardo.it</a>.
    </p>
    <h2>Testi e fotografie</h2>
    <p>
      I diritti sulle opere, sulle copertine, sulle traduzioni e sulle immagini appartengono ai rispettivi titolari.
      Puoi condividere i collegamenti alle pagine del sito. Per riprodurre, modificare o pubblicare i materiali oltre
      gli usi consentiti dalla legge occorre l’autorizzazione di chi detiene i diritti.
    </p>
    <p>
      Per chiedere un’autorizzazione o segnalare un problema, indica il titolo dell’opera, il collegamento alla pagina e
      il motivo della richiesta nel <RouterLink :to="{ name: 'contact' }">modulo Contatti</RouterLink>.
    </p>
    <h2>Acquisti e siti esterni</h2>
    <p>
      I link di acquisto portano a negozi esterni. Questo sito non raccoglie ordini o pagamenti. Prima di acquistare,
      verifica sul sito di destinazione l’identità del venditore, il prezzo, le modalità di consegna e le condizioni
      applicabili, comprese quelle di recesso.
    </p>
    <p>
      Per sapere come vengono gestiti i dati durante la visita, consulta
      <RouterLink :to="{ name: 'privacy' }">Privacy e cookie</RouterLink>.
    </p>
  </section>
</template>
