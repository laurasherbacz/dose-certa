(function () {
  const { api, session, showFeedback } = window.DoseCerta;
  const profileForm = document.getElementById("admin-profile-form");
  const registerForm = document.getElementById("admin-register-form");
  const profileFeedback = document.getElementById("admin-profile-feedback");
  const registerFeedback = document.getElementById("admin-register-feedback");
  const user = session.getUser();

  if (!user) return;

  function showMessage(element, message, type) {
    element.className = `alert alert-${type}`;
    showFeedback(element, message, type);
  }

  profileForm.elements.name.value = user.name || "";
  profileForm.elements.email.value = user.email || "";
  if (!user.email) {
    showMessage(profileFeedback, "O e-mail não está na sessão atual. Informe seu e-mail ou entre novamente para carregá-lo.", "warning");
  }

  profileForm.addEventListener("submit", async (event) => {
    event.preventDefault();
    if (!profileForm.checkValidity()) {
      profileForm.classList.add("was-validated");
      return;
    }

    const currentPassword = profileForm.elements.current_password.value;
    const newPassword = profileForm.elements.new_password.value;
    const confirmation = profileForm.elements.password_confirmation.value;
    if (currentPassword || newPassword || confirmation) {
      if (!currentPassword || !newPassword || newPassword.length < 8) {
        showMessage(profileFeedback, "Para alterar a senha, informe a senha atual e uma nova senha com pelo menos 8 caracteres.", "danger");
        return;
      }
      if (newPassword !== confirmation) {
        showMessage(profileFeedback, "A confirmação da nova senha não confere.", "danger");
        return;
      }
    }

    const body = {
      name: profileForm.elements.name.value.trim(),
      email: profileForm.elements.email.value.trim()
    };
    if (currentPassword || newPassword) {
      body.current_password = currentPassword;
      body.new_password = newPassword;
    }
    const submit = profileForm.querySelector('[type="submit"]');
    submit.disabled = true;
    try {
      const result = await api.request("update-admin", { method: "PUT", body });
      if (!result.data || !result.data.token) throw new Error("A API não retornou uma sessão atualizada.");
      session.saveSession(result.data.token, result.data);
      document.querySelectorAll("[data-user-name]").forEach((element) => {
        element.textContent = result.data.name;
      });
      profileForm.elements.current_password.value = "";
      profileForm.elements.new_password.value = "";
      profileForm.elements.password_confirmation.value = "";
      showMessage(profileFeedback, result.message || "Perfil atualizado com sucesso.", "success");
    } catch (error) {
      showMessage(profileFeedback, error.message, "danger");
    } finally {
      submit.disabled = false;
    }
  });

  registerForm.addEventListener("submit", async (event) => {
    event.preventDefault();
    if (!registerForm.checkValidity()) {
      registerForm.classList.add("was-validated");
      return;
    }
    if (registerForm.elements.password.value !== registerForm.elements.password_confirmation.value) {
      showMessage(registerFeedback, "A confirmação da senha não confere.", "danger");
      return;
    }

    const body = {
      name: registerForm.elements.name.value.trim(),
      email: registerForm.elements.email.value.trim(),
      password: registerForm.elements.password.value
    };
    const submit = registerForm.querySelector('[type="submit"]');
    submit.disabled = true;
    try {
      const result = await api.request("register-admin", { method: "POST", body });
      registerForm.reset();
      registerForm.classList.remove("was-validated");
      showMessage(registerFeedback, result.message || "Administrador cadastrado com sucesso.", "success");
    } catch (error) {
      showMessage(registerFeedback, error.message, "danger");
    } finally {
      submit.disabled = false;
    }
  });
})();
