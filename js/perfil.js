(function () {
  const { api, session, showFeedback } = window.DoseCerta;
  const form = document.getElementById("profile-form");
  const feedback = document.getElementById("profile-feedback");
  const photoFeedback = document.getElementById("photo-feedback");
  const photoInput = document.getElementById("profile-photo-input");
  const uploadPhotoButton = document.getElementById("upload-profile-photo");
  const photo = document.getElementById("profile-photo");
  const avatar = document.getElementById("profile-avatar");
  let selectedPhoto = null;
  let previewUrl = null;

  function showMessage(element, message, type) {
    element.className = `alert alert-${type}`;
    showFeedback(element, message, type);
  }

  function setIdentity(name, photoUrl) {
    const safeName = name || "Usuário";
    const initial = safeName.trim().charAt(0).toUpperCase() || "U";
    document.querySelectorAll("[data-user-name]").forEach((element) => {
      element.textContent = safeName;
    });
    document.querySelectorAll("[data-user-avatar]").forEach((element) => {
      element.textContent = initial;
      element.classList.toggle("d-none", Boolean(photoUrl));
    });
    avatar.textContent = initial;

    document.querySelectorAll("[data-user-photo]").forEach((element) => {
      if (photoUrl) {
        element.src = photoUrl;
        element.classList.remove("d-none");
      } else {
        element.classList.add("d-none");
      }
    });
    if (photoUrl) {
      photo.src = photoUrl;
      photo.classList.remove("d-none");
      avatar.classList.add("d-none");
    } else {
      photo.classList.add("d-none");
      avatar.classList.remove("d-none");
    }
  }

  async function loadProfile() {
    try {
      const result = await api.request("users/me");
      const profile = result.data;
      form.elements.name.value = profile.name || "";
      form.elements.email.value = profile.email || "";
      form.elements.address.value = profile.address || "";
      setIdentity(profile.name, profile.photo);
    } catch (error) {
      showMessage(feedback, error.message, "danger");
    }
  }

  form.addEventListener("submit", async (event) => {
    event.preventDefault();
    if (!form.checkValidity()) {
      form.classList.add("was-validated");
      return;
    }

    const currentPassword = form.elements.current_password.value;
    const newPassword = form.elements.new_password.value;
    const confirmation = form.elements.password_confirmation.value;
    if (currentPassword || newPassword || confirmation) {
      if (!currentPassword || !newPassword || newPassword.length < 8) {
        showMessage(feedback, "Informe a senha atual e uma nova senha com pelo menos 8 caracteres.", "danger");
        return;
      }
      if (newPassword !== confirmation) {
        showMessage(feedback, "A confirmação da nova senha não confere.", "danger");
        return;
      }
    }

    const body = {
      name: form.elements.name.value.trim(),
      email: form.elements.email.value.trim(),
      address: form.elements.address.value.trim()
    };
    if (currentPassword || newPassword) {
      body.current_password = currentPassword;
      body.new_password = newPassword;
    }

    const submit = form.querySelector('[type="submit"]');
    submit.disabled = true;
    try {
      const result = await api.request("update", { method: "PUT", body });
      if (!result.data || !result.data.token) throw new Error("A API não retornou uma sessão atualizada.");
      session.saveSession(result.data.token, result.data);
      form.elements.current_password.value = "";
      form.elements.new_password.value = "";
      form.elements.password_confirmation.value = "";
      setIdentity(result.data.name, result.data.photo);
      showMessage(feedback, result.message || "Perfil atualizado com sucesso.", "success");
    } catch (error) {
      showMessage(feedback, error.message, "danger");
    } finally {
      submit.disabled = false;
    }
  });

  photoInput.addEventListener("change", async () => {
    selectedPhoto = photoInput.files && photoInput.files[0] ? photoInput.files[0] : null;
    uploadPhotoButton.disabled = !selectedPhoto;
    photoFeedback.hidden = true;
    if (previewUrl) URL.revokeObjectURL(previewUrl);

    if (!selectedPhoto) return;
    if (!["image/jpeg", "image/png", "image/webp"].includes(selectedPhoto.type) || selectedPhoto.size > 5 * 1024 * 1024) {
      selectedPhoto = null;
      photoInput.value = "";
      uploadPhotoButton.disabled = true;
      showMessage(photoFeedback, "Selecione uma imagem JPEG, PNG ou WEBP de até 5 MB.", "danger");
      return;
    }

    previewUrl = URL.createObjectURL(selectedPhoto);
    photo.src = previewUrl;
    photo.classList.remove("d-none");
    avatar.classList.add("d-none");
  });

  uploadPhotoButton.addEventListener("click", async () => {
    if (!selectedPhoto) return;
    const formData = new FormData();
    formData.append("photo", selectedPhoto);
    uploadPhotoButton.disabled = true;
    try {
      const result = await api.request("users/photo", { method: "POST", body: formData });
      setIdentity(form.elements.name.value, result.data.photo);
      const user = session.getUser();
      if (user) session.saveSession(session.getToken(), { ...user, photo: result.data.photo });
      if (previewUrl) URL.revokeObjectURL(previewUrl);
      previewUrl = null;
      selectedPhoto = null;
      photoInput.value = "";
      showMessage(photoFeedback, result.message || "Foto atualizada com sucesso.", "success");
    } catch (error) {
      showMessage(photoFeedback, error.message, "danger");
      uploadPhotoButton.disabled = false;
    }
  });

  loadProfile();
})();
