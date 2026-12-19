function matches(categories, title) {
  const normalize = (s) => s.trim().normalize().toLocaleLowerCase('it');
  return categories.filter((item) => normalize(item.title) === normalize(title));
}

export function previewAction(proposal, books, photos) {
  if (proposal.kind === 'create_book') {
    const found = proposal.category ? matches(books, proposal.category) : [];
    if (proposal.category && found.length !== 1)
      throw Error('Indica il nome esatto di una categoria di libri univoca.');
    return {
      kind: proposal.kind,
      title: proposal.title,
      description: proposal.description,
      category: found[0] ?? null,
    };
  }
  if (proposal.kind !== 'move_category') throw Error('Operazione non disponibile.');
  const candidates = [];
  for (const [section, list] of [
    ['books', books],
    ['photos', photos],
  ]) {
    if (proposal.section !== 'auto' && proposal.section !== section) continue;
    const source = matches(list, proposal.category);
    const target = matches(list, proposal.target);
    if (!source.length || !target.length) continue;
    if (source.length !== 1 || target.length !== 1 || source[0] === target[0]) {
      throw Error('Servono due categorie diverse con nomi univoci.');
    }
    const ordered = list.filter((item) => item !== source[0]);
    ordered.splice(ordered.indexOf(target[0]) + (proposal.position === 'after' ? 1 : 0), 0, source[0]);
    candidates.push({ kind: proposal.kind, section, ordered, original: list.slice() });
  }
  if (candidates.length !== 1)
    throw Error('Specifica Libri o Foto e i nomi esatti delle due categorie della stessa sezione.');
  const [action] = candidates;
  if (action.ordered.every((item, i) => item === action.original[i]))
    throw Error('Le categorie sono già in questo ordine.');
  return action;
}

export async function applyAction(action, api, uploadImage, cover, visible) {
  if (action.kind === 'create_book') {
    return api('save', {
      title: action.title,
      description: action.description,
      category_id: action.category?.id ?? null,
      chapters: [],
      visible,
      cover: cover ? await uploadImage(cover) : '',
    });
  }
  if (action.kind !== 'move_category') throw Error('Operazione non disponibile.');
  return api(action.section === 'books' ? 'book-category-order' : 'category-order', {
    ids: action.ordered.map((item) => item.id),
    expected: action.original.map(({ id, title }) => ({ id, title })),
  });
}
