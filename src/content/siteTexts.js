/**
 * Page texts editable in place by an authenticated admin, with the copy shown
 * until a value is saved. Keys must match SITE_TEXT_KEYS in
 * public/api/handlers/content.php, which rejects any other key.
 */
export const siteTextDefaults = {
  intro: 'Le storie prendono forma.',
  heroNote: 'Parole, pagine.\nUn mondo da scoprire.',
  homeBooksTitle: 'Libri',
  homeBooksEmpty: 'Le prossime storie troveranno spazio qui.',
  homeAboutTitle: 'Chi sono',
  homeAbout: 'Uno spazio per le storie, le idee e il piacere di scrivere.',
  biography: '',
  booksTitle: 'Libri',
  booksEmpty: 'Nessun libro pubblicato.',
  aboutTitle: 'Chi sono',
  bookReadTitle: 'Leggi il libro',
  contactTitle: 'Parliamone.',
  contactIntro: 'Per una domanda, un pensiero o una nuova storia.',
  homePhotosTitle: 'Foto',
  homePhotosEmpty: 'Le prime fotografie troveranno spazio qui.',
  photosTitle: 'Foto',
  photosEmpty: 'Nessuna raccolta pubblicata.',
};

// Keep in sync with SITE_IMAGE_DEFAULTS in public/api/lib/images.php.
export const siteImageDefaults = {
  heroImage: '/images/home-hero.webp',
  aboutPortrait: '/images/author-portrait.webp',
};
