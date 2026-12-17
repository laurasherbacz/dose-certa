(function () {
  const { api, session, showFeedback } = window.DoseCerta;
  const profileForm = document.getElementById("admin-profile-form");
  const registerForm = document.getElementById("admin-register-form");
  const profileFeedback = document.getElementById("admin-profile-feedback");
  const registerFeedback = document.getElementById("admin-register-feedback");
  const administratorsFeedback = document.getElementById("administrators-feedback");
  const administratorsList = document.getElementById("administrators-list");
  const refreshAdministrators = document.getElementById("refresh-administrators");
  const adminPhotoInput = document.getElementById("admin-photo-input");
  const uploadAdminPhoto = document.getElementById("upload-admin-photo");
  const adminPhotoFeedback = document.getElementById("admin-photo-feedback");
  const adminPhoto = document.getElementById("admin-profile-photo");
  const adminAvatar = document.getElementById("admin-profile-avatar");
  let selectedAdminPhoto = null;
  let adminPhotoPreviewUrl = null;
  const user = session.getUser();

  if (!user) return;

  function showMessage(element, message, type) {
    element.className = `alert alert-${type}`;
    showFeedback(element, message, type);
  }

  function setAdminPhoto(photoUrl) {
    const initial = (profileForm.elements.name.value || "A").trim().charAt(0).toUpperCase() || "A";
    adminAvatar.textContent = initial;
    document.querySelectorAll("[data-admin-avatar]").forEach((element) => {
      element.textContent = initial;
    });
    document.querySelectorAll("[data-admin-photo]").forEach((element) => {
      if (photoUrl) {
        element.src = photoUrl;
        element.classList.remove("d-none");
      } else {
        element.classList.add("d-none");
      }
    });
    if (photoUrl) {
      adminPhoto.src = photoUrl;
      adminPhoto.classList.remove("d-none");
      adminAvatar.classList.add("d-none");
    } else {
      adminPhoto.classList.add("d-none");
      adminAvatar.classList.remove("d-none");
    }
  }

  function escapeHtml(value) {
    const element = document.createElement("span");
    element.textContent = value == null ? "" : String(value);
    return element.innerHTML;
  }

  async function loadAdministrators() {
    refreshAdministrators.disabled = true;
    administratorsList.innerHTML = '<tr><td colspan="4" class="text-muted">Carregando administradores...</td></tr>';
    try {
      const result = await api.request("users/administrators");
      const administrators = result.data?.administrators || [];
      if (administrators.length === 0) {
        administratorsList.innerHTML = '<tr><td colspan="4" class="text-muted">Nenhum administrador cadastrado.</td></tr>';
        return;
      }

      administratorsList.replaceChildren();
      administrators.forEach((administrator) => {
        const row = document.createElement("tr");
        const createdAt = administrator.criado_em
          ? new Date(administrator.criado_em).toLocaleDateString("pt-BR")
          : "—";
        row.innerHTML = `
          <td>${escapeHtml(administrator.nome)}</td>
          <td>${escapeHtml(administrator.email)}</td>
          <td><span class="badge ${Number(administrator.ativo) === 1 ? "text-bg-success" : "text-bg-secondary"}">${Number(administrator.ativo) === 1 ? "Ativo" : "Inativo"}</span></td>
          <td>${escapeHtml(createdAt)}</td>
        `;
        administratorsList.appendChild(row);
      });
      administratorsFeedback.hidden = true;
    } catch (error) {
      administratorsList.innerHTML = '<tr><td colspan="4" class="text-muted">Não foi possível carregar a lista.</td></tr>';
      showMessage(administratorsFeedback, error.message, "danger");
    } finally {
      refreshAdministrators.disabled = false;
    }
  }

  refreshAdministrators.addEventListener("click", loadAdministrators);
  loadAdministrators();

  profileForm.elements.name.value = user.name || "";
  profileForm.elements.email.value = user.email || "";
  setAdminPhoto(user.photo);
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
      setAdminPhoto(result.data.photo);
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
      await loadAdministrators();
    } catch (error) {
      showMessage(registerFeedback, error.message, "danger");
    } finally {
      submit.disabled = false;
    }
  });

  adminPhotoInput.addEventListener("change", () => {
    selectedAdminPhoto = adminPhotoInput.files && adminPhotoInput.files[0]
      ? adminPhotoInput.files[0]
      : null;
    uploadAdminPhoto.disabled = !selectedAdminPhoto;
    adminPhotoFeedback.hidden = true;
    if (adminPhotoPreviewUrl) URL.revokeObjectURL(adminPhotoPreviewUrl);

    if (!selectedAdminPhoto) return;
    if (!["image/jpeg", "image/png", "image/webp"].includes(selectedAdminPhoto.type)
      || selectedAdminPhoto.size > 5 * 1024 * 1024) {
      selectedAdminPhoto = null;
      adminPhotoInput.value = "";
      uploadAdminPhoto.disabled = true;
      showMessage(adminPhotoFeedback, "Selecione uma imagem JPEG, PNG ou WEBP de até 5 MB.", "danger");
      return;
    }

    adminPhotoPreviewUrl = URL.createObjectURL(selectedAdminPhoto);
    setAdminPhoto(adminPhotoPreviewUrl);
  });

  uploadAdminPhoto.addEventListener("click", async () => {
    if (!selectedAdminPhoto) return;
    const body = new FormData();
    body.append("photo", selectedAdminPhoto);
    uploadAdminPhoto.disabled = true;
    try {
      const result = await api.request("users/photo", { method: "POST", body });
      setAdminPhoto(result.data.photo);
      session.saveSession(session.getToken(), { ...session.getUser(), photo: result.data.photo });
      if (adminPhotoPreviewUrl) URL.revokeObjectURL(adminPhotoPreviewUrl);
      adminPhotoPreviewUrl = null;
      selectedAdminPhoto = null;
      adminPhotoInput.value = "";
      showMessage(adminPhotoFeedback, result.message || "Foto atualizada com sucesso.", "success");
    } catch (error) {
      showMessage(adminPhotoFeedback, error.message, "danger");
      uploadAdminPhoto.disabled = false;
    }
  });
})();
