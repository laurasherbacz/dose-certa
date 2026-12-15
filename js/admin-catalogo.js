(function () {
  const { api, showFeedback } = window.DoseCerta;
  const tableBody = document.getElementById("catalog-items");
  const form = document.getElementById("catalog-form");
  const modalElement = document.getElementById("catalog-modal");
  const modal = bootstrap.Modal.getOrCreateInstance(modalElement);
  const formFeedback = document.getElementById("catalog-form-feedback");
  const categorySelect = document.getElementById("catalog-category");
  let catalogItems = [];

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
