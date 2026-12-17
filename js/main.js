(function () {
  const apiBase = new URL("../api/", document.currentScript.src);

  class SessionStorage {
    constructor() {
      this.tokenKey = "dose_certa_token";
      this.userKey = "dose_certa_user";
    }

    saveSession(token, user) {
      localStorage.setItem(this.tokenKey, token);
      localStorage.setItem(this.userKey, JSON.stringify({
        id: user.id,
        name: user.name,
        email: user.email || null,
        photo: user.photo || null,
        type_id: Number(user.type_id)
      }));
    }

    getToken() {
      return localStorage.getItem(this.tokenKey);
    }

    getUser() {
      const user = localStorage.getItem(this.userKey);
      if (!user) return null;
      try {
        return JSON.parse(user);
      } catch {
        this.clearSession();
        return null;
      }
    }

    clearSession() {
      localStorage.removeItem(this.tokenKey);
      localStorage.removeItem(this.userKey);
    }
  }

  class ApiError extends Error {
    constructor(message, status, response) {
      super(message);
      this.name = "ApiError";
      this.status = status;
      this.response = response;
    }
  }

  class HttpClientBase {
    constructor(baseUrl, session) {
      this.baseUrl = baseUrl;
      this.session = session;
    }

    async request(path, options) {
      const settings = options || {};
      const headers = { Accept: "application/json" };
      let requestBody;
      if (settings.body !== undefined) {
        if (settings.body instanceof FormData) {
          requestBody = settings.body;
        } else if (settings.format === "form") {
          headers["Content-Type"] = "application/x-www-form-urlencoded; charset=UTF-8";
          const parameters = new URLSearchParams();
          Object.entries(settings.body).forEach(([key, value]) => {
            if (value === null || value === undefined) return;
            if (Array.isArray(value)) {
              if (value.length === 0) {
                parameters.append(key, "");
              } else {
                value.forEach((item) => parameters.append(`${key}[]`, String(item)));
              }
            } else {
              parameters.append(key, String(value));
            }
          });
          requestBody = parameters.toString();
        } else {
          headers["Content-Type"] = "application/json";
          requestBody = JSON.stringify(settings.body);
        }
      }

      const token = settings.auth === false ? null : this.session.getToken();
      if (token) headers.Authorization = `Bearer ${token}`;

      let response;
      try {
        response = await fetch(new URL(path.replace(/^\/+/, ""), this.baseUrl), {
          method: settings.method || "GET",
          headers,
          body: requestBody
        });
      } catch {
        throw new Error("Não foi possível conectar à API. Verifique se o servidor está disponível.");
      }

      let result;
      try {
        result = await response.json();
      } catch {
        throw new ApiError("A API retornou uma resposta inválida.", response.status, null);
      }

      if (!response.ok) {
        if (response.status === 401 && token && this.isProtectedPage()) {
          this.session.clearSession();
          window.location.replace(this.loginUrl());
        }
        const message = result && typeof result.message === "string"
          ? result.message
          : "Não foi possível concluir a operação.";
        throw new ApiError(message, response.status, result);
      }

      return result;
    }

    isProtectedPage() {
      return /\/(app|admin)\//.test(window.location.pathname)
        && !window.location.pathname.endsWith("/admin/login.html");
    }

    loginUrl() {
      return window.location.pathname.includes("/admin/")
        ? "login.html"
        : "../login.html";
    }
  }

  const session = new SessionStorage();
  const api = new HttpClientBase(apiBase, session);

  function showFeedback(element, message, type) {
    if (!element) return;
    element.className = `alert alert-${type || "danger"}`;
    element.textContent = message;
    element.hidden = false;
  }

  function redirectFor(user) {
    const adminLogin = window.location.pathname.endsWith("/admin/login.html");
    if (Number(user.type_id) === 1) {
      window.location.assign(adminLogin ? "painel.html" : "admin/painel.html");
    } else {
      window.location.assign("app/painel.html");
    }
  }

  async function handleAuthForm(form) {
    const feedback = form.querySelector("[data-feedback]");
    if (!form.checkValidity()) {
      form.classList.add("was-validated");
      return;
    }

    const submit = form.querySelector('[type="submit"]');
    const originalText = submit.textContent;
    submit.disabled = true;
    submit.textContent = "Aguarde...";
    if (feedback) feedback.hidden = true;

    try {
      const values = new FormData(form);
      if (form.dataset.authMode === "register") {
        if (values.get("password") !== values.get("password_confirmation")) {
          throw new Error("As senhas não conferem.");
        }
        await api.request("register", {
          method: "POST",
          auth: false,
          body: {
            name: values.get("name").trim(),
            email: values.get("email").trim(),
            password: values.get("password")
          }
        });
        showFeedback(feedback, "Cadastro concluído. Entre com seu e-mail e senha.", "success");
        form.reset();
        form.classList.remove("was-validated");
        return;
      }

      const isAdmin = form.dataset.authRole === "admin";
      const result = await api.request(isAdmin ? "login-admin" : "login", {
        method: "POST",
        auth: false,
        body: {
          email: values.get("email").trim(),
          password: values.get("password")
        }
      });
      const user = result.data;
      if (!user || !user.token || Number(user.type_id) !== (isAdmin ? 1 : 2)) {
        throw new Error("O servidor não retornou uma sessão válida para este perfil.");
      }
      session.saveSession(user.token, user);
      redirectFor(user);
    } catch (error) {
      showFeedback(feedback, error.message, "danger");
    } finally {
      submit.disabled = false;
      submit.textContent = originalText;
    }
  }

  function initializeAuth() {
    document.querySelectorAll("[data-auth-form]").forEach((form) => {
      form.addEventListener("submit", (event) => {
        event.preventDefault();
        handleAuthForm(form);
      });
    });
  }

  function initializeProtectedPage() {
    const path = window.location.pathname;
    const isAdminPage = /\/admin\//.test(path) && !path.endsWith("/admin/login.html");
    const isAppPage = /\/app\//.test(path);
    if (!isAdminPage && !isAppPage) return;

    const user = session.getUser();
    const token = session.getToken();
    if (!token || !user) {
      session.clearSession();
      window.location.replace(isAdminPage ? "login.html" : "../login.html");
      return;
    }

    const expectedRole = isAdminPage ? 1 : 2;
    if (Number(user.type_id) !== expectedRole) {
      window.location.replace(expectedRole === 1 ? "../admin/painel.html" : "../app/painel.html");
      return;
    }

    const userName = user.name || "Conta";
    const initial = userName.trim().charAt(0).toUpperCase() || "U";
    document.querySelectorAll("[data-user-name]").forEach((element) => {
      element.textContent = userName;
    });
    document.querySelectorAll("[data-user-avatar]").forEach((element) => {
      element.textContent = initial;
      element.classList.toggle("d-none", Boolean(user.photo));
    });
    document.querySelectorAll("[data-user-photo]").forEach((element) => {
      if (user.photo) {
        element.src = user.photo;
        element.classList.remove("d-none");
      } else {
        element.classList.add("d-none");
      }
    });

    document.querySelectorAll(".side .nav-link.mt-auto").forEach((link) => {
      if (link.textContent.trim().toLowerCase() !== "sair") return;
      link.href = isAdminPage ? "login.html" : "../login.html";
      link.addEventListener("click", (event) => {
        event.preventDefault();
        session.clearSession();
        window.location.assign(link.href);
      });
    });

    if (!document.body.hasAttribute("data-api-integrated")) {
      const content = document.querySelector("main.content");
      if (content) {
        const notice = document.createElement("div");
        notice.className = "alert alert-warning";
        notice.setAttribute("role", "status");
        notice.textContent = "Esta tela ainda exibe dados demonstrativos e não está integrada à API.";
        content.prepend(notice);
      }
    }
  }

  function initializeValidation() {
    document.querySelectorAll("form.needs-validation").forEach((form) => {
      form.addEventListener("submit", (event) => {
        if (!form.checkValidity()) {
          event.preventDefault();
          event.stopPropagation();
        }
        form.classList.add("was-validated");
      });
    });
  }

  window.DoseCerta = { api, session, ApiError, showFeedback };

  document.addEventListener("DOMContentLoaded", () => {
    initializeAuth();
    initializeProtectedPage();
    initializeValidation();
  });
})();
