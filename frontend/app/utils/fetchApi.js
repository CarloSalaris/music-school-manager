import { useAuthStore } from "~/stores/auth";

export const fetchApi = {
  get: (url, options) => request("GET")(url, undefined, options),
  post: request("POST"),
  put: request("PUT"),
  delete: (url, options) => request("DELETE")(url, undefined, options),
};
function request(method) {
  return (url, body, options) => {
    const runtimeConfig = useRuntimeConfig();
    const requestOptions = {
      method,
      // The session is an httpOnly cookie (Sanctum SPA mode): the browser
      // sends it, no token in the code
      credentials: "include",
      ...options,
      headers: {
        Accept: "application/json",
        "X-Api-Version": 2,
        ...csrfHeader(),
        ...options?.headers,
      },
    };

    if (body) {
      // Se non è una chiamata con file in upload, aggiungo il content-type
      if (!requestOptions.withUpload) {
        requestOptions.headers["Content-Type"] = "application/json";
        requestOptions.body = JSON.stringify(body);
      } else {
        requestOptions.body = body;
      }
    }
    const query = options?.params ? toQueryString(options.params) : "";
    const paramsString = query ? "?" + query : "";

    // Questa chiamata è alla fetch del browser, mentre $fetch userebbe ofetch,
    // che però dà problemi nel recupero del data in caso di errore (è inaccessibile)
    // Per questo creo la paramsString e la aggiungo alla url a mano
    return fetch(
      runtimeConfig.public.apiBaseUrl + url + paramsString,
      requestOptions,
    ).then(handleResponse);
  };
}

// helper functions

// Nested values become bracketed keys with explicit indexes, which PHP parses
// back into arrays: filters[data_nascita][value][0]=2020-01-01. An index
// keeps an empty slot in place; null travels as "", which Laravel reads as null.
function toQueryString(params, prefix = "") {
  return Object.entries(params)
    .map(([key, value]) => {
      const name = prefix ? `${prefix}[${key}]` : key;
      return value !== null && typeof value === "object"
        ? toQueryString(value, name)
        : `${encodeURIComponent(name)}=${encodeURIComponent(value ?? "")}`;
    })
    .filter(Boolean)
    .join("&");
}

// Laravel's XSRF-TOKEN cookie is readable on purpose: echoing it in a header
// proves the request comes from our page (CSRF protection for the session).
// Native fetch doesn't do it by itself, unlike axios.
function csrfHeader() {
  const token = document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]*)/)?.[1];
  return token ? { "X-XSRF-TOKEN": decodeURIComponent(token) } : {};
}

function handleResponse(response) {
  // if has attachments, downloads the file
  const contentDisposition = response.headers.get("Content-Disposition");
  if (contentDisposition && contentDisposition.startsWith("attachment")) {
    return response.blob().then((blob) => {
      const a = document.createElement("a");
      a.href = URL.createObjectURL(blob);
      a.download = contentDisposition
        .split(";")[1]
        .split("=")[1]
        .replace(/"/g, "");
      a.click();
      return Promise.resolve();
    });
  }

  // if response is not json then return text
  const contentType = response.headers.get("Content-Type");
  if (!contentType || !contentType.includes("application/json")) {
    return response.text().then((text) => {
      if (!response.ok) {
        const error = {
          error: text,
          status: response.statusText,
        };
        return Promise.reject(error);
      }
      return text;
    });
  }

  // if JSON
  return response.text().then((text) => {
    const parsed = text && JSON.parse(text);
    if (!response.ok) {
      // console.log(parsed, response);
      const error = {
        error: parsed.data ? parsed.data.error : parsed.error,
        status: response.statusText,
        ...(parsed || {}),
      };
      // 401: no session; 419: CSRF token mismatch, i.e. the session expired
      if ([401, 419].includes(response.status)) {
        useAuthStore().sessionExpired(error.error);
      }

      // console.log(error);
      return Promise.reject(error);
    }

    if (parsed.warnings?.length) {
      parsed.warnings.forEach((w) => {
        toastWarning(w, { autoClose: false });
      });
    }

    return parsed;
  });
}
