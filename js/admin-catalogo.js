(function () {
  const { api, showFeedback } = window.DoseCerta;
  const tableBody = document.getElementById("catalog-items");
  const form = document.getElementById("catalog-form");
  const modalElement = document.getElementById("catalog-modal");
  const modal = bootstrap.Modal.getOrCreateInstance(modalElement);
  const formFeedback = document.getElementById("catalog-form-feedback");
  const categorySelect = document.getElementById("catalog-category");
  const imagesModal = bootstrap.Modal.getOrCreateInstance(document.getElementById("catalog-images-modal"));
  const imagesForm = document.getElementById("catalog-images-form");
  const imagesInput = document.getElementById("catalog-images-input");
  const imagesPreview = document.getElementById("catalog-images-preview");
  const imagesList = document.getElementById("catalog-images-list");
  const imagesFeedback = document.getElementById("catalog-images-feedback");
  const imagesUpload = document.getElementById("catalog-images-upload");
  let catalogItems = [];
  let selectedImages = [];
  let previewUrls = [];
  let currentCatalogItem = null;

  function showMessage(element, message, type) {
    element.className = `alert alert-${type}`;
    showFeedback(element, message, type);
  }

  function categoryOptions(selectedId) {
    categorySelect.replaceChildren(new Option("Selecione uma categoria", ""));
    const categories = new Map();
    catalogItems.forEach((item) => {
      const id = Number(item.id_categoria);
      if (id > 0 && item.nome_categoria) categories.set(id, item.nome_categoria);
    });
    categories.forEach((name, id) => {
      categorySelect.add(new Option(name, String(id)));
    });
    if (selectedId && !categories.has(Number(selectedId))) {
      categorySelect.add(new Option(`Categoria ${selectedId}`, String(selectedId)));
    }
    categorySelect.value = selectedId ? String(selectedId) : "";
  }

  function addCell(row, value) {
    const cell = document.createElement("td");
    cell.textContent = value == null ? "" : String(value);
    row.append(cell);
    return cell;
  }

  function renderItems() {
    tableBody.replaceChildren();
    if (catalogItems.length === 0) {
      const row = tableBody.insertRow();
      const cell = row.insertCell();
      cell.colSpan = 5;
      cell.className = "text-center text-muted py-4";
      cell.textContent = "Nenhum medicamento cadastrado.";
      return;
    }

    catalogItems.forEach((item) => {
      const row = tableBody.insertRow();
      addCell(row, item.nome);
      addCell(row, item.dosagem_padrao);
      addCell(row, item.nome_categoria || `Categoria ${item.id_categoria}`);
      const status = document.createElement("td");
      const badge = document.createElement("span");
      const active = Number(item.ativo) === 1;
      badge.className = `badge text-bg-${active ? "success" : "secondary"}`;
      badge.textContent = active ? "Ativo" : "Inativo";
      status.append(badge);
      row.append(status);

      const actions = document.createElement("td");
      const images = document.createElement("button");
      images.type = "button";
      images.className = "btn btn-sm btn-outline-secondary me-1";
      images.textContent = "Imagens";
      images.addEventListener("click", () => openImages(item));
      actions.append(images);

      const edit = document.createElement("button");
      edit.type = "button";
      edit.className = "btn btn-sm btn-outline-primary me-1";
      edit.textContent = "Editar";
      edit.addEventListener("click", () => openForm(item));
      actions.append(edit);

      const toggle = document.createElement("button");
      toggle.type = "button";
      toggle.className = `btn btn-sm ${active ? "btn-outline-danger" : "btn-outline-success"}`;
      toggle.textContent = active ? "Inativar" : "Ativar";
      toggle.addEventListener("click", () => changeStatus(item, active));
      actions.append(toggle);
      row.append(actions);
    });
  }

  async function loadCatalog() {
    tableBody.innerHTML = '<tr><td colspan="5" class="text-center text-muted py-4">Carregando catálogo...</td></tr>';
    try {
      const result = await api.request("catalogo-medicamentos/list");
      if (!Array.isArray(result.data)) throw new Error("A API retornou uma lista de catálogo inválida.");
      catalogItems = result.data;
      categoryOptions();
      renderItems();
    } catch (error) {
      tableBody.replaceChildren();
      const row = tableBody.insertRow();
      const cell = row.insertCell();
      cell.colSpan = 5;
      cell.className = "text-center text-danger py-4";
      cell.textContent = error.message;
    }
  }

  function clearImagePreviews() {
      previewUrls.forEach((url) => URL.revokeObjectURL(url));
      previewUrls = [];
      imagesPreview.replaceChildren();
    }

    function renderImagePreviews() {
      clearImagePreviews();
      selectedImages.forEach((file) => {
        const url = URL.createObjectURL(file);
        previewUrls.push(url);
        const image = document.createElement("img");
        image.src = url;
        image.alt = `Prévia: ${file.name}`;
        image.className = "rounded border";
        image.style.cssText = "width:90px;height:90px;object-fit:cover";
        imagesPreview.append(image);
      });
    }

    function renderSavedImages(images) {
      imagesList.replaceChildren();
      if (images.length === 0) {
        const empty = document.createElement("p");
        empty.className = "text-muted mb-0";
        empty.textContent = "Este medicamento ainda não possui imagens.";
        imagesList.append(empty);
        return;
      }

      images.forEach((image) => {
        const card = document.createElement("div");
        card.className = "border rounded p-2 text-center";
        card.style.width = "150px";
        const thumbnail = document.createElement("img");
        thumbnail.src = image.url;
        thumbnail.alt = image.texto_alt || currentCatalogItem.nome;
        thumbnail.className = "rounded mb-2";
        thumbnail.style.cssText = "width:120px;height:120px;object-fit:cover";
        const remove = document.createElement("button");
        remove.type = "button";
        remove.className = "btn btn-sm btn-outline-danger w-100";
        remove.textContent = "Remover";
        remove.addEventListener("click", () => removeImage(image));
        card.append(thumbnail, remove);
        imagesList.append(card);
      });
    }

    async function loadImages() {
      imagesList.innerHTML = '<p class="text-muted mb-0">Carregando imagens...</p>';
      try {
        const result = await api.request(`catalogo-medicamentos/${currentCatalogItem.id_catalogo}/imagens`);
        if (!Array.isArray(result.data)) throw new Error("A API retornou uma galeria inválida.");
        renderSavedImages(result.data);
      } catch (error) {
        imagesList.replaceChildren();
        const message = document.createElement("p");
        message.className = "text-danger mb-0";
        message.textContent = error.message;
        imagesList.append(message);
      }
    }

    function openImages(item) {
      currentCatalogItem = item;
      document.getElementById("catalog-images-title").textContent = `Imagens: ${item.nome}`;
      imagesForm.reset();
      selectedImages = [];
      clearImagePreviews();
      imagesUpload.disabled = true;
      imagesFeedback.hidden = true;
      imagesModal.show();
      loadImages();
    }

    async function removeImage(image) {
      if (!window.confirm("Remover esta imagem do medicamento?")) return;
      try {
        await api.request(`catalogo-medicamentos/${currentCatalogItem.id_catalogo}/imagens/${image.id_imagem}`, {
          method: "DELETE"
        });
        await loadImages();
        showMessage(imagesFeedback, "Imagem removida.", "success");
      } catch (error) {
        showMessage(imagesFeedback, error.message, "danger");
      }
    }

    imagesInput.addEventListener("change", () => {
      selectedImages = Array.from(imagesInput.files || []);
      imagesFeedback.hidden = true;
      if (selectedImages.length > 10
        || selectedImages.some((file) => !["image/jpeg", "image/png", "image/webp"].includes(file.type)
          || file.size > 5 * 1024 * 1024)) {
        selectedImages = [];
        imagesInput.value = "";
        imagesUpload.disabled = true;
        clearImagePreviews();
        showMessage(imagesFeedback, "Selecione até 10 imagens JPEG, PNG ou WEBP, com no máximo 5 MB cada.", "danger");
        return;
      }
      imagesUpload.disabled = selectedImages.length === 0;
      renderImagePreviews();
    });

    imagesForm.addEventListener("submit", async (event) => {
      event.preventDefault();
      if (!currentCatalogItem || selectedImages.length === 0) return;

      const body = new FormData();
      selectedImages.forEach((file) => body.append("images[]", file));
      imagesUpload.disabled = true;
      try {
        const result = await api.request(`catalogo-medicamentos/${currentCatalogItem.id_catalogo}/imagens`, {
          method: "POST",
          body
        });
        imagesInput.value = "";
        selectedImages = [];
        clearImagePreviews();
        await loadImages();
        showMessage(imagesFeedback, result.message || "Imagens enviadas.", "success");
      } catch (error) {
        showMessage(imagesFeedback, error.message, "danger");
        imagesUpload.disabled = selectedImages.length === 0;
      }
    });

  document.getElementById("catalog-images-modal").addEventListener("hidden.bs.modal", () => {
    clearImagePreviews();
    selectedImages = [];
  });

  function openForm(item) {
    form.reset();
    form.classList.remove("was-validated");
    form.elements.catalogo_id.value = item ? item.id_catalogo : "";
    form.elements.nome.value = item ? item.nome : "";
    form.elements.dosagem_padrao.value = item ? item.dosagem_padrao : "";
    form.elements.ativo.value = item ? String(Number(item.ativo) === 1 ? 1 : 0) : "1";
    categoryOptions(item ? item.id_categoria : "");
    document.getElementById("catalog-modal-title").textContent = item ? "Editar medicamento" : "Novo medicamento";
    formFeedback.hidden = true;
    modal.show();
  }

  async function changeStatus(item, active) {
    if (active && !window.confirm(`Inativar ${item.nome} do catálogo?`)) return;
    try {
      if (active) {
        await api.request(`catalogo-medicamentos/${item.id_catalogo}`, { method: "DELETE" });
      } else {
        await api.request(`catalogo-medicamentos/${item.id_catalogo}`, {
          method: "PUT",
          format: "form",
          body: {
            id_categoria: item.id_categoria,
            nome: item.nome,
            dosagem_padrao: item.dosagem_padrao,
            ativo: 1
          }
        });
      }
      await loadCatalog();
      showMessage(document.getElementById("catalog-feedback"), active ? "Medicamento inativado." : "Medicamento ativado.", "success");
    } catch (error) {
      showMessage(document.getElementById("catalog-feedback"), error.message, "danger");
    }
  }

  document.getElementById("new-catalog-item").addEventListener("click", () => openForm(null));
  form.addEventListener("submit", async (event) => {
    event.preventDefault();
    if (!form.checkValidity()) {
      form.classList.add("was-validated");
      return;
    }

    const id = form.elements.catalogo_id.value;
    const body = {
      id_categoria: Number(form.elements.id_categoria.value),
      nome: form.elements.nome.value.trim(),
      dosagem_padrao: form.elements.dosagem_padrao.value.trim(),
      ativo: Number(form.elements.ativo.value)
    };
    const submit = form.querySelector('[type="submit"]');
    submit.disabled = true;
    try {
      await api.request(id ? `catalogo-medicamentos/${id}` : "catalogo-medicamentos/", {
        method: id ? "PUT" : "POST",
        format: "form",
        body
      });
      modal.hide();
      await loadCatalog();
      showMessage(document.getElementById("catalog-feedback"), id ? "Medicamento atualizado." : "Medicamento cadastrado.", "success");
    } catch (error) {
      showMessage(formFeedback, error.message, "danger");
    } finally {
      submit.disabled = false;
    }
  });

  loadCatalog();
})();
