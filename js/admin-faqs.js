(function () {
  const { api, session, showFeedback } = window.DoseCerta;
  const faqBody = document.getElementById("faq-items");
  const categoryBody = document.getElementById("faq-categories");
  const faqForm = document.getElementById("faq-form");
  const faqModal = bootstrap.Modal.getOrCreateInstance(document.getElementById("faq-modal"));
  const faqCategorySelect = document.getElementById("faq-category");
  const faqFeedback = document.getElementById("faq-feedback");
  const faqFormFeedback = document.getElementById("faq-form-feedback");
  const categoryForm = document.getElementById("faq-category-form");
  const categoryFeedback = document.getElementById("faq-category-feedback");
  let faqs = [];
  let categories = [];

  function showMessage(element, message, type) {
    element.className = `alert alert-${type}`;
    showFeedback(element, message, type);
  }

  function appendTextCell(row, value) {
    const cell = document.createElement("td");
    cell.textContent = value == null ? "" : String(value);
    row.append(cell);
    return cell;
  }

  function updateFaqCategoryOptions(selectedId) {
    faqCategorySelect.replaceChildren(new Option("Sem categoria", ""));
    categories.forEach((category) => {
      faqCategorySelect.add(new Option(category.nome, String(category.id_categoria_faq)));
    });
    faqCategorySelect.value = selectedId ? String(selectedId) : "";
  }

  function renderFaqs() {
    faqBody.replaceChildren();
    if (faqs.length === 0) {
      const row = faqBody.insertRow();
      const cell = row.insertCell();
      cell.colSpan = 5;
      cell.className = "text-center text-muted py-4";
      cell.textContent = "Nenhuma pergunta cadastrada.";
      return;
    }
    faqs.forEach((faq) => {
      const row = faqBody.insertRow();
      appendTextCell(row, faq.pergunta);
      appendTextCell(row, faq.categoria_nome || "—");
      appendTextCell(row, faq.ordem);
      const status = document.createElement("td");
      const badge = document.createElement("span");
      const published = Number(faq.publicada) === 1;
      badge.className = `badge text-bg-${published ? "success" : "secondary"}`;
      badge.textContent = published ? "Publicada" : "Rascunho";
      status.append(badge);
      row.append(status);

      const actions = document.createElement("td");
      const edit = document.createElement("button");
      edit.type = "button";
      edit.className = "btn btn-sm btn-outline-primary me-1";
      edit.textContent = "Editar";
      edit.addEventListener("click", () => openFaqForm(faq));
      actions.append(edit);

      const remove = document.createElement("button");
      remove.type = "button";
      remove.className = "btn btn-sm btn-outline-danger";
      remove.textContent = "Excluir";
      remove.addEventListener("click", () => deleteFaq(faq));
      actions.append(remove);
      row.append(actions);
    });
  }

  function renderCategories() {
    categoryBody.replaceChildren();
    updateFaqCategoryOptions();
    if (categories.length === 0) {
      const row = categoryBody.insertRow();
      const cell = row.insertCell();
      cell.colSpan = 2;
      cell.className = "text-center text-muted py-3";
      cell.textContent = "Nenhuma categoria cadastrada.";
      return;
    }
    categories.forEach((category) => {
      const row = categoryBody.insertRow();
      appendTextCell(row, category.nome);
      const actions = document.createElement("td");
      const edit = document.createElement("button");
      edit.type = "button";
      edit.className = "btn btn-sm btn-outline-primary me-1";
      edit.textContent = "Editar";
      edit.addEventListener("click", () => {
        categoryForm.elements.id_categoria_faq.value = category.id_categoria_faq;
        categoryForm.elements.nome.value = category.nome;
        document.getElementById("faq-category-submit").textContent = "Salvar categoria";
        document.getElementById("faq-category-cancel").hidden = false;
        categoryForm.elements.nome.focus();
      });
      actions.append(edit);

      const remove = document.createElement("button");
      remove.type = "button";
      remove.className = "btn btn-sm btn-outline-danger";
      remove.textContent = "Excluir";
      remove.addEventListener("click", () => deleteCategory(category));
      actions.append(remove);
      row.append(actions);
    });
  }

  async function loadData() {
    faqBody.innerHTML = '<tr><td colspan="5" class="text-center text-muted py-4">Carregando perguntas...</td></tr>';
    categoryBody.innerHTML = '<tr><td colspan="2" class="text-center text-muted py-3">Carregando categorias...</td></tr>';
    try {
      const [faqResult, categoryResult] = await Promise.all([
        api.request("faqs/list"),
        api.request("faqs-categories/list")
      ]);
      if (!Array.isArray(faqResult.data) || !Array.isArray(categoryResult.data)) {
        throw new Error("A API retornou dados inválidos para as FAQs.");
      }
      faqs = faqResult.data;
      categories = categoryResult.data;
      renderFaqs();
      renderCategories();
    } catch (error) {
      showMessage(faqFeedback, error.message, "danger");
      faqBody.replaceChildren();
      categoryBody.replaceChildren();
    }
  }

  function openFaqForm(faq) {
    faqForm.reset();
    faqForm.classList.remove("was-validated");
    faqForm.elements.id_faq.value = faq ? faq.id_faq : "";
    faqForm.elements.pergunta.value = faq ? faq.pergunta : "";
    faqForm.elements.resposta.value = faq ? faq.resposta : "";
    faqForm.elements.ordem.value = faq ? faq.ordem : 0;
    faqForm.elements.publicada.checked = faq ? Number(faq.publicada) === 1 : true;
    updateFaqCategoryOptions(faq ? faq.id_categoria_faq : "");
    document.getElementById("faq-modal-title").textContent = faq ? "Editar pergunta" : "Nova pergunta";
    faqFormFeedback.hidden = true;
    faqModal.show();
  }

  async function deleteFaq(faq) {
    if (!window.confirm(`Excluir a pergunta "${faq.pergunta}"?`)) return;
    try {
      await api.request(`faqs/${faq.id_faq}`, { method: "DELETE" });
      await loadData();
      showMessage(faqFeedback, "Pergunta excluída.", "success");
    } catch (error) {
      showMessage(faqFeedback, error.message, "danger");
    }
  }

  async function deleteCategory(category) {
    if (!window.confirm(`Excluir a categoria "${category.nome}"?`)) return;
    try {
      await api.request(`faqs-categories/${category.id_categoria_faq}`, { method: "DELETE" });
      await loadData();
      showMessage(categoryFeedback, "Categoria excluída.", "success");
    } catch (error) {
      showMessage(categoryFeedback, error.message, "danger");
    }
  }

  function resetCategoryForm() {
    categoryForm.reset();
    categoryForm.elements.id_categoria_faq.value = "";
    document.getElementById("faq-category-submit").textContent = "Adicionar categoria";
    document.getElementById("faq-category-cancel").hidden = true;
  }

  document.getElementById("new-faq").addEventListener("click", () => openFaqForm(null));
  faqForm.addEventListener("submit", async (event) => {
    event.preventDefault();
    if (!faqForm.checkValidity()) {
      faqForm.classList.add("was-validated");
      return;
    }
    const id = faqForm.elements.id_faq.value;
    const categoryId = faqForm.elements.id_categoria_faq.value;
    const body = {
      id_admin: Number(session.getUser().id),
      id_categoria_faq: categoryId ? Number(categoryId) : null,
      pergunta: faqForm.elements.pergunta.value.trim(),
      resposta: faqForm.elements.resposta.value.trim(),
      publicada: faqForm.elements.publicada.checked ? 1 : 0,
      ordem: Number(faqForm.elements.ordem.value)
    };
    const submit = faqForm.querySelector('[type="submit"]');
    submit.disabled = true;
    try {
      await api.request(id ? `faqs/update/${id}` : "faqs/insert", {
        method: id ? "PUT" : "POST",
        format: "form",
        body
      });
      faqModal.hide();
      await loadData();
      showMessage(faqFeedback, id ? "Pergunta atualizada." : "Pergunta cadastrada.", "success");
    } catch (error) {
      showMessage(faqFormFeedback, error.message, "danger");
    } finally {
      submit.disabled = false;
    }
  });

  categoryForm.addEventListener("submit", async (event) => {
    event.preventDefault();
    if (!categoryForm.checkValidity()) {
      categoryForm.classList.add("was-validated");
      return;
    }
    const id = categoryForm.elements.id_categoria_faq.value;
    const body = { nome: categoryForm.elements.nome.value.trim() };
    const submit = document.getElementById("faq-category-submit");
    submit.disabled = true;
    try {
      await api.request(id ? `faqs-categories/update/${id}` : "faqs-categories/create", {
        method: id ? "PUT" : "POST",
        format: "form",
        body
      });
      resetCategoryForm();
      await loadData();
      showMessage(categoryFeedback, id ? "Categoria atualizada." : "Categoria cadastrada.", "success");
    } catch (error) {
      showMessage(categoryFeedback, error.message, "danger");
    } finally {
      submit.disabled = false;
    }
  });

  document.getElementById("faq-category-cancel").addEventListener("click", resetCategoryForm);
  loadData();
})();
