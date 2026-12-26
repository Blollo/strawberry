<?php

declare(strict_types=1);

// Initial gallery, December 2026. Hash the path so this fallback is independent
// of sorting and does not list original URLs when an image is withdrawn.
const PHOTO_DESCRIPTIONS = [
    '9f01025fcaa78b44d313' => 'Un gabbiano ad ali spiegate sul selciato illuminato dal sole.',
    'f8c997cc623f9bbbe473' => 'Un airone in volo radente sopra uno specchio d’acqua tra gli alberi.',
    'f9c4816d30c635f11360' => 'Una cavalletta verde aggrappata a un filo d’erba.',
    '3c7cd19e2cd7ac0b5827' => 'Una chiocciola dal guscio striato avanza su una foglia verde.',
    'a31abdb718c7deb8f2b9' => 'Una farfalla dalle ali screziate di arancio e azzurro su un fiore bianco.',
    '385eaf7b870a298fd8ac' => 'Due gabbiani sul bordo di un molo, uno con il becco aperto verso il cielo.',
    '37cb9a3b1e969fcea252' => 'Un gabbiano spicca il volo dal molo, con un’ala alzata sul mare blu.',
    'ad0b0c76b484b74a4231' => 'Primo piano di un’orchidea con petali bianchi, gialli e maculati di rosso.',
    '08c2c9d915bc256b18fc' => 'Un passero sul terreno coperto di fili d’erba secca.',
    'ce731833fe786e64a773' => 'Primo piano di pesci disposti uno sopra l’altro, con le bocche aperte.',
    'c55f59a04e27ab956102' => 'Una grande onda si infrange sotto un cielo carico di nuvole.',
    '6b4e56a9057162e0c2f4' => 'Orchidea color porpora in controluce con altri fiori sfocati sullo sfondo.',
    'bec2d0bf75d84c87ea2e' => 'Orchidee rosa striate illuminate di lato.',
    '9e098735adbc29f0f60f' => 'Due persone si abbracciano in una piazza, in bianco e nero.',
    '60eadc0c0f4b7429ff76' => 'Tre persone in primo piano in una strada affollata, in bianco e nero.',
    '57febfc10f219fb38670' => 'Una strada tra alti palazzi si apre sulla facciata di una chiesa a due campanili.',
    '790cdafd1f7833825a36' => 'Persone sedute ai tavoli davanti a una facciata decorata a motivi geometrici.',
    'e74b496143b7ec2ea421' => 'Due passanti ripresi con l’inquadratura inclinata tra le vetrine di una strada.',
    '403ac0dc0941c43108b2' => 'Una passante guarda il telefono in un vicolo affollato, con i capelli illuminati dal sole.',
    '241e2b80a745d56d23f7' => 'Un gruppo di persone visto dal basso tra le facciate dei palazzi.',
    'ffb84afe7612fc816804' => 'Due passanti davanti a una vetrina piena di oggetti, in bianco e nero.',
    '6e9c5ed4f370a56dd66e' => 'Uno stormo di piccioni si alza sopra i pedoni in una grande piazza.',
    '979d45728605a83aff72' => 'La torre Eiffel vista accanto a una giostra, in bianco e nero.',
    '423affaa042778020425' => 'Una strada stretta tra edifici in pietra conduce a una torre merlata.',
    '37d7ffeff83dd4a39a6d' => 'Un sorriso tra le sagome di persone raccolte intorno a un tavolo.',
    '3fe51950a138637909c4' => 'Passanti in una piazza davanti a un palazzo merlato, in bianco e nero.',
    '3a383b903f416d222730' => 'Una donna con cappello alza il telefono per scattare una fotografia.',
    '48d4255fcb747afb5c9b' => 'Due persone si baciano davanti al bancone di un locale.',
    '743b9286840db44768e9' => 'La figura di un passante e le facciate dei palazzi riflesse in una vetrina.',
    '2cf4856821404985d2d3' => 'Una persona scende una scalinata tra edifici in pietra, in bianco e nero.',
    'eeb961e90e8069b523b6' => 'Una donna con occhiali da sole e ciondolo a croce si volta tra la folla.',
    'e427023f52e401ad121d' => 'Profilo di una donna con occhiali scuri e capelli chiari mossi dal vento.',
    '7364d927a95beff46528' => 'Un uomo con berretto, barba bianca e occhiali scuri davanti a una scalinata.',
    '6dfbba1f06cf6eefb97f' => 'Una donna con canottiera scura e tatuaggi sulle braccia guarda verso l’obiettivo.',
    'bb246d4f8d5e414bed62' => 'Tre volti ravvicinati tra la folla, con una maglia a righe in primo piano.',
    'e067a5d1b63f1218b196' => 'Un volto sorridente sotto un ampio parasole, in bianco e nero.',
    '8c6b52c915d0d5e48e5d' => 'Ritratto in negativo nei toni del blu e del grigio.',
    '622553daeeb48ab6848e' => 'Profilo di una donna con occhiali da sole e grandi orecchini chiari.',
    '77d72f0f44ef59d4ea65' => 'Una persona con capelli corti e occhiali scuri guarda verso l’alto.',
    '049af428e47738d05402' => 'Una donna in giallo sotto un ombrello verde chiaro.',
    '7c8ec7288e90cb110ce5' => 'Un uomo con tatuaggi sul petto e occhiali da sole sulla testa guarda di lato.',
    '14903dfd053f226dc4da' => 'Una donna con foulard azzurro chiaro guarda verso l’obiettivo tra la folla.',
    'c5c98c0051904df3427f' => 'Un uomo in uniforme e berretto sorride voltandosi in una piazza.',
    '0d85b97d2855db2b3fd6' => 'Volti tra gli oggetti esposti in una bancarella, in bianco e nero.',
    'b3795fc9872d15c118d0' => 'Un uomo con cappello a tesa corta e occhiali scuri tra i passanti.',
    'd2c28bd37c3eddab591e' => 'Una figura carica di indumenti cammina sulla spiaggia sotto il bordo di un ombrellone.',
    '0f1a1e9bd33afd934130' => 'Una donna con occhiali da sole e grandi orecchini tiene una macchina fotografica.',
    'a1d7bb13975de6d48c20' => 'Una donna con i capelli raccolti tiene in mano alcuni opuscoli colorati.',
    '2a926157f69a5b3fa009' => 'Ritratto laterale di un uomo con il petto tatuato e gli occhiali sulla testa.',
    '4bb667acfda56da33b2a' => 'Un uomo con giacca grigia e abito bianco cammina con un bastone rosso.',
    '64e681fde9f1a6e4db42' => 'Tre persone conversano in strada, una si porta la mano alla fronte.',
    'fd3b925e5118df9a263e' => 'Una donna con occhiali da sole si volta tra due passanti sfocati.',
    'aa0484667f02d8fdab39' => 'Due persone chine sulla sabbia bagnata giocano sul bagnasciuga.',
    '7de6daf0806560a6f54b' => 'Una persona attraversa la spiaggia portando numerosi indumenti, in controluce.',
    'f6e9fe4cc27a683c1f12' => 'Una donna con cappello a tesa larga e occhiali da sole tra la folla.',
    'adefcea5ae001329732a' => 'Un canale stretto tra case colorate con balconi fioriti.',
    'f1cc944b1f0dab2681e9' => 'Un ponte ad arco attraversa il canale tra le case illuminate dal sole.',
    '23c739c35dafb3cffb54' => 'Palazzi affacciati sul Canal Grande e cupole in lontananza.',
    '2ddf09950d758cdcfe0a' => 'Sagoma scura di un’imbarcazione davanti a montagne avvolte nella foschia.',
    '02e7e61c5bad24ea9be2' => 'Fiori e vegetazione sulle dune davanti a una lunga spiaggia.',
    '42b346c00f1b2826e44e' => 'Il sole filtra tra le nuvole e si riflette sul mare dietro i fili d’erba.',
    '7033520e749fa5a80019' => 'Onde che si infrangono accanto a una struttura su palafitte con reti da pesca.',
    '7f47dcc49fd754b5330f' => 'Una barca di legno tirata a riva sotto un albero.',
    '234945ff34ae5ddfa4c0' => 'La prua di una gondola tra i riflessi colorati delle case nell’acqua.',
    '0742b1c407ce76ee4b3c' => 'Spruzzi di schiuma bianca su acqua turchese e scogli scuri.',
    'e147c4fa8ceb9b248ba8' => 'La Porta di Brandeburgo sotto grandi nuvole scure, con passanti in primo piano.',
    '253f29d88e68e862d1b6' => 'Il sole arancione tramonta sul mare tra i tronchi degli alberi.',
    '60b2f41298d6fa5a3dff' => 'Una striscia di luce al tramonto sotto nuvole scure sopra il mare.',
    'c32348d99b66c2b8bd33' => 'Passanti e luci sfocate lungo un marciapiede di sera.',
    'bba5790199877197ede3' => 'Riflessi argentati sulle onde che raggiungono la riva al buio.',
    'e7ee6ef436823707a1ce' => 'Onde bianche sugli scogli stratificati di una costa rocciosa.',
    '3991af7f8def58683fbb' => 'Luci dei lampioni e dei palazzi riflesse nel fiume all’ora blu.',
    '99b4f58068c0c938247e' => 'Il sole basso illumina un paesaggio erboso sotto un cielo nuvoloso.'
];

function with_photo_description(array $photo): array
{
    if (!isset($photo['alt']) && empty($photo['caption'])) {
        $key = substr(hash('sha256', $photo['image']), 0, 20);
        $photo['alt'] = PHOTO_DESCRIPTIONS[$key] ?? '';
    }
    return $photo;
}
