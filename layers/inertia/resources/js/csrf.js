/**
 * Returns the name of the form field Yii reads the CSRF token from, which `Html::csrfMetaTags()` writes in the
 * `csrf-param` meta tag. A plain HTML form sends the token in it, because it cannot send the `X-CSRF-Token` header.
 *
 * @returns {string|undefined} The name, or `undefined` when the page has no such tag.
 */
export function csrfParam() {
  return document
    .querySelector('meta[name="csrf-param"]')
    ?.getAttribute("content");
}

/**
 * Sends the CSRF token of Yii in the `X-CSRF-Token` header of every request Inertia makes to the application.
 *
 * Yii checks the token of every request that changes data. The first page carries it in the `csrf-token` meta tag that
 * `Html::csrfMetaTags()` writes; every page after it carries it in the `csrfToken` shared prop, because Yii issues a new
 * token when the visitor signs in and the meta tag of the first page is not loaded again. The cookie-based
 * `X-XSRF-TOKEN` header Inertia sends by default is not one Yii reads.
 *
 * @param {object} http The `http` export of the Inertia adapter.
 * @param {object} router The `router` export of the Inertia adapter.
 * @param {object} page The initial page object.
 */
export function sendCsrfToken(http, router, page) {
  let token =
    page?.props?.csrfToken ??
    document
      .querySelector('meta[name="csrf-token"]')
      ?.getAttribute("content") ??
    "";

  router.on("navigate", (event) => {
    // a partial reload carries no shared prop, so the token of the last full page stays.
    token = event.detail.page.props.csrfToken ?? token;
  });

  http.onRequest((request) => {
    const sameOrigin =
      new URL(request.url, window.location.href).origin ===
      window.location.origin;

    if (token !== "" && sameOrigin) {
      request.headers = { ...request.headers, "X-CSRF-Token": token };
    }

    return request;
  });
}
