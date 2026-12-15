(function () {
  const { api, session, showFeedback } = window.DoseCerta;
  if (!session.getToken() || !session.getUser() || Number(session.getUser().type_id) !== 2) return;

  const form = document.querySelector("#recipe-form");
  const list = document.querySelector("#recipe-list");
  const feedback = document.querySelector("#recipe-feedback");
  const pageFeedback = document.querySelector("#page-feedback");
  const medicationSelect = form.elements.namedItem("id_medicamentos");
  let recipes = [];
  let medicines = [];

  function showListMessage(message) {
    list.replaceChildren();
    const row = list.insertRow();
    const cell = row.insertCell();
    cell.colSpan = 5;
    cell.className = "text-center text-muted py-4";
    cell.textContent = message;
  }

  function render() {
    medicationSelect.replaceChildren();
    medicines.forEach((medicine) => {
      medicationSelect.add(new Option(`${medicine.nome} — ${medicine.dosagem}`, medicine.id_medicamento));
    });

    list.replaceChildren();
    if (recipes.length === 0) {
      const row = list.insertRow();
      const cell = row.insertCell();
      cell.colSpan = 5;
      cell.className = "text-center text-muted py-4";
      cell.textContent = "Nenhuma receita cadastrada.";
      return;
    }

    recipes.forEach((recipe) => {
      const row = list.insertRow();
      const append = (value) => {
        const cell = row.insertCell();
        cell.textContent = value || "—";
      };
      append(recipe.medico);
      append((recipe.medicamentos || []).map((item) => `${item.nome} ${item.dosagem || ""}`.trim()).join(", "));
      append(recipe.validade);
      append(recipe.observacao);
      const actions = row.insertCell();
      const edit = document.createElement("button");
      edit.type = "button";
      edit.className = "btn btn-sm btn-outline-primary me-1";
      edit.textContent = "Editar";
      edit.dataset.editRecipe = recipe.id_receita;
      const remove = document.createElement("button");
      remove.type = "button";
      remove.className = "btn btn-sm btn-outline-danger";
      remove.textContent = "Excluir";
      remove.dataset.deleteRecipe = recipe.id_receita;
      actions.append(edit, remove);
    });
  }

  async function loadData() {
    try {
      const [recipeResult, medicineResult] = await Promise.all([
        api.request("receitas/list"),
        api.request("medicamentos/list")
      ]);
      recipes = Array.isArray(recipeResult.data) ? recipeResult.data : [];
      medicines = Array.isArray(medicineResult.data) ? medicineResult.data : [];
      render();
      pageFeedback.hidden = true;
    } catch (error) {
      if (list.querySelector("[data-loading]")) {
        showListMessage("Não foi possível carregar as receitas.");
      }
      showFeedback(pageFeedback, error.message, "danger");
    }
  }

  function payload() {
    return {
      medico: form.elements.namedItem("medico").value.trim(),
      data_emissao: form.elements.namedItem("data_emissao").value || null,
      validade: form.elements.namedItem("validade").value,
      observacao: form.elements.namedItem("observacao").value.trim() || null,
      id_medicamentos: Array.from(medicationSelect.selectedOptions, (option) => Number(option.value))
    };
  }

  form.addEventListener("submit", async (event) => {
    event.preventDefault();
    if (!form.reportValidity()) return;

    const id = form.elements.namedItem("id_receita").value;
    const submit = form.querySelector('[type="submit"]');
    submit.disabled = true;
    const label = submit.textContent;
    submit.textContent = "Salvando...";
    try {
      await api.request(id ? `receitas/${id}` : "receitas/", {
        method: id ? "PUT" : "POST",
        format: "form",
        body: payload()
      });
      showFeedback(feedback, id ? "Receita atualizada." : "Receita cadastrada.", "success");
      form.reset();
      await loadData();
    } catch (error) {
      showFeedback(feedback, error.message, "danger");
    } finally {
      submit.disabled = false;
      submit.textContent = label;
    }
  });

  list.addEventListener("click", async (event) => {
    const button = event.target.closest("button");
    if (!button) return;
    const id = button.dataset.editRecipe || button.dataset.deleteRecipe;
    const recipe = recipes.find((item) => String(item.id_receita) === id);
    if (!recipe) return;

    if (button.dataset.editRecipe) {
      form.elements.namedItem("id_receita").value = recipe.id_receita;
      form.elements.namedItem("medico").value = recipe.medico || "";
      form.elements.namedItem("data_emissao").value = recipe.data_emissao || "";
      form.elements.namedItem("validade").value = recipe.validade || "";
      form.elements.namedItem("observacao").value = recipe.observacao || "";
      const ids = new Set((recipe.medicamentos || []).map((item) => String(item.id_medicamento)));
      Array.from(medicationSelect.options).forEach((option) => {
        option.selected = ids.has(option.value);
      });
      form.scrollIntoView({ behavior: "smooth", block: "start" });
      return;
    }

    if (!window.confirm("Excluir esta receita?")) return;
    try {
      await api.request(`receitas/${recipe.id_receita}`, { method: "DELETE" });
      showFeedback(feedback, "Receita excluída.", "success");
      await loadData();
    } catch (error) {
      showFeedback(feedback, error.message, "danger");
    }
  });

  loadData();
})();
