/** Create a client that reads the current session token for every mutation. */
export function createApi(getCsrfToken) {
  return async function api(action, data) {
    const isForm = data instanceof FormData;
    const options =
      data === undefined
        ? {}
        : {
            method: 'POST',
            headers: {
              'X-CSRF-Token': getCsrfToken(),
              ...(isForm ? {} : { 'Content-Type': 'application/json' }),
            },
            body: isForm ? data : JSON.stringify(data),
          };
    const response = await fetch('/api/index.php?action=' + action, options);
    let result;
    try {
      result = await response.json();
    } catch {
      throw Error('Servizio non disponibile: configura il backend PHP.');
    }
    if (!response.ok) throw Error(result.error || 'Operazione non riuscita.');
    return result;
  };
}
