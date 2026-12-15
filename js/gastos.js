(function () {
  const { api, session, showFeedback } = window.DoseCerta;
  if (!session.getToken() || !session.getUser() || Number(session.getUser().type_id) !== 2) return;

  const list = document.querySelector("#expense-list");
  const form = document.querySelector("#expense-form");
  const pageFeedback = document.querySelector("#page-feedback");
  const feedback = document.querySelector("#expense-feedback");
  const medicationSelect = form.elements.namedItem("id_medicamento");
  const modalElement = document.querySelector("#expense-modal");
  const modal = bootstrap.Modal.getOrCreateInstance(modalElement);
  const modalTitle = document.querySelector("#expense-modal-title");
  let expenses = [];
  let medicines = [];

  function field(name) {
    return form.elements.namedItem(name);
  }

  function localDateValue(date) {
    const year = date.getFullYear();
    const month = String(date.getMonth() + 1).padStart(2, "0");
    const day = String(date.getDate()).padStart(2, "0");
    return `${year}-${month}-${day}`;
  }

  function formatDate(value) {
    const match = /^(\d{4})-(\d{2})-(\d{2})/.exec(String(value || ""));
    return match ? `${match[3]}/${match[2]}/${match[1]}` : "—";
  }

  function formatCurrency(value) {
    const amount = Number(value);
    if (!Number.isFinite(amount)) return "—";
    return new Intl.NumberFormat("pt-BR", {
      style: "currency",
      currency: "BRL"
    }).format(amount);
  }

  function monthKey(date) {
    return `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, "0")}`;
  }

  function monthLabel(date) {
    const label = new Intl.DateTimeFormat("pt-BR", {
      month: "long",
      year: "numeric"
    }).format(date);
    return `${label.charAt(0).toUpperCase()}${label.slice(1)}`;
  }

  function renderSummary() {
    const now = new Date();
    const previousMonth = new Date(now.getFullYear(), now.getMonth() - 1, 1);
    const currentKey = monthKey(now);
    const previousKey = monthKey(previousMonth);
    const currentExpenses = expenses.filter((expense) => String(expense.data_compra).slice(0, 7) === currentKey);
    const previousExpenses = expenses.filter((expense) => String(expense.data_compra).slice(0, 7) === previousKey);
    const total = (records) => records.reduce((sum, expense) => {
      const value = Number(expense.valor);
      if (!Number.isFinite(value)) throw new Error("A API retornou um valor inválido em um gasto.");
      return sum + value;
    }, 0);

    document.querySelector("#current-month-label").textContent = monthLabel(now);
    document.querySelector("#current-month-total").textContent = formatCurrency(total(currentExpenses));
    document.querySelector("#current-month-count").textContent =
      `${currentExpenses.length} ${currentExpenses.length === 1 ? "compra" : "compras"}`;
    document.querySelector("#previous-month-label").textContent = monthLabel(previousMonth);
    document.querySelector("#previous-month-total").textContent = formatCurrency(total(previousExpenses));
    document.querySelector("#previous-month-count").textContent =
      `${previousExpenses.length} ${previousExpenses.length === 1 ? "compra" : "compras"}`;
  }

  function addCell(row, value) {
    const cell = row.insertCell();
    cell.textContent = value === null || value === undefined || value === "" ? "—" : String(value);
    return cell;
  }

  function addAction(cell, label, action, id, style) {
    const button = document.createElement("button");
    button.type = "button";
    button.className = `btn btn-sm ${style} me-1`;
    button.textContent = label;
    button.dataset[action] = id;
    cell.append(button);
  }

  function render() {
    medicationSelect.replaceChildren(new Option("Sem vínculo", ""));
    medicines.forEach((medicine) => {
      medicationSelect.add(new Option(`${medicine.nome} — ${medicine.dosagem}`, medicine.id_medicamento));
    });

    list.replaceChildren();
    if (expenses.length === 0) {
      const row = list.insertRow();
      const cell = row.insertCell();
      cell.colSpan = 5;
      cell.className = "text-center text-muted py-4";
      cell.textContent = "Nenhum gasto cadastrado.";
    }

    expenses.forEach((expense) => {
      const row = list.insertRow();
      addCell(row, formatDate(expense.data_compra));
      const itemName = expense.medicamento
        ? `${expense.medicamento}${expense.dosagem ? ` ${expense.dosagem}` : ""}`
        : expense.descricao;
      addCell(row, itemName);
      addCell(row, expense.quantidade);
      addCell(row, formatCurrency(expense.valor));
      const actions = row.insertCell();
      addAction(actions, "Editar", "editExpense", expense.id_gasto, "btn-outline-primary");
      addAction(actions, "Excluir", "deleteExpense", expense.id_gasto, "btn-outline-danger");
    });

    renderSummary();
  }

  async function loadData() {
    try {
      const [expenseResult, medicineResult] = await Promise.all([
        api.request("gastos/list"),
        api.request("medicamentos/list")
      ]);
      if (!Array.isArray(expenseResult.data) || !Array.isArray(medicineResult.data)) {
        throw new Error("A API retornou uma lista inválida de gastos ou medicamentos.");
      }
      expenses = expenseResult.data;
      medicines = medicineResult.data;
      render();
      pageFeedback.hidden = true;
      return true;
    } catch (error) {
      if (list.querySelector("[data-loading]")) {
        const row = list.insertRow();
        const cell = row.insertCell();
        cell.colSpan = 5;
        cell.className = "text-center text-muted py-4";
        cell.textContent = "Não foi possível carregar os gastos.";
      }
      showFeedback(pageFeedback, error.message, "danger");
      return false;
    }
  }

  function openNewExpense() {
    form.reset();
    field("id_gasto").value = "";
    field("data_compra").value = localDateValue(new Date());
    modalTitle.textContent = "Novo gasto";
    feedback.hidden = true;
    modal.show();
  }

  function openEditExpense(expense) {
    form.reset();
    medicationSelect.replaceChildren(new Option("Sem vínculo", ""));
    medicines.forEach((medicine) => {
      medicationSelect.add(new Option(`${medicine.nome} — ${medicine.dosagem}`, medicine.id_medicamento));
    });
    if (expense.id_medicamento && !medicines.some((medicine) =>
      String(medicine.id_medicamento) === String(expense.id_medicamento))) {
      const label = expense.medicamento
        ? `${expense.medicamento}${expense.dosagem ? ` — ${expense.dosagem}` : ""}`
        : "Medicamento vinculado";
      medicationSelect.add(new Option(label, expense.id_medicamento));
    }

    field("id_gasto").value = expense.id_gasto;
    field("descricao").value = expense.descricao || "";
    field("id_medicamento").value = expense.id_medicamento || "";
    field("data_compra").value = String(expense.data_compra || "").slice(0, 10);
    field("quantidade").value = expense.quantidade;
    field("valor").value = expense.valor;
    modalTitle.textContent = "Editar gasto";
    feedback.hidden = true;
    modal.show();
  }

  function payload() {
    return {
      descricao: field("descricao").value.trim(),
      id_medicamento: field("id_medicamento").value,
      data_compra: field("data_compra").value,
      quantidade: Number(field("quantidade").value),
      valor: field("valor").value
    };
  }

  document.querySelector("#new-expense-button").addEventListener("click", openNewExpense);

  form.addEventListener("submit", async (event) => {
    event.preventDefault();
    if (!form.reportValidity()) return;

    const id = field("id_gasto").value;
    const submit = form.querySelector('[type="submit"]');
    const label = submit.textContent;
    submit.disabled = true;
    submit.textContent = "Salvando...";
    try {
      await api.request(id ? `gastos/${id}` : "gastos/", {
        method: id ? "PUT" : "POST",
        format: "form",
        body: payload()
      });
      form.reset();
      modal.hide();
      if (await loadData()) {
        showFeedback(pageFeedback, id ? "Gasto atualizado." : "Gasto cadastrado.", "success");
      }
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

    const id = button.dataset.editExpense || button.dataset.deleteExpense;
    const expense = expenses.find((item) => String(item.id_gasto) === id);
    if (!expense) return;

    if (button.dataset.editExpense) {
      openEditExpense(expense);
      return;
    }

    if (!window.confirm(`Excluir o gasto de ${expense.descricao}?`)) return;
    try {
      await api.request(`gastos/${expense.id_gasto}`, { method: "DELETE" });
      if (await loadData()) showFeedback(pageFeedback, "Gasto excluído.", "success");
    } catch (error) {
      showFeedback(pageFeedback, error.message, "danger");
    }
  });

  modalElement.addEventListener("hidden.bs.modal", () => {
    form.reset();
    field("id_gasto").value = "";
    feedback.hidden = true;
  });

  loadData();
})();
