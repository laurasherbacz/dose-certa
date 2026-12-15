(function () {
  const { api, session, showFeedback } = window.DoseCerta;
  const user = session.getUser();
  if (!session.getToken() || !user || Number(user.type_id) !== 2) return;

  const pageFeedback = document.querySelector("#page-feedback");
  const doseList = document.querySelector("#dose-list");
  const lowStockList = document.querySelector("#low-stock-list");
  const recipesDueList = document.querySelector("#recipes-due-list");
  const userId = Number(user.id);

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

  function dateOrdinal(value) {
    const match = /^(\d{4})-(\d{2})-(\d{2})$/.exec(String(value || "").slice(0, 10));
    if (!match) return null;
    const year = Number(match[1]);
    const month = Number(match[2]);
    const day = Number(match[3]);
    const timestamp = Date.UTC(year, month - 1, day);
    const parsed = new Date(timestamp);
    if (
      parsed.getUTCFullYear() !== year
      || parsed.getUTCMonth() !== month - 1
      || parsed.getUTCDate() !== day
    ) return null;
    return timestamp;
  }

  function addListMessage(list, message) {
    list.replaceChildren();
    const item = document.createElement("li");
    item.className = "list-group-item text-muted";
    item.textContent = message;
    list.append(item);
  }

  function addTableMessage(message) {
    doseList.replaceChildren();
    const row = doseList.insertRow();
    const cell = row.insertCell();
    cell.colSpan = 4;
    cell.className = "text-center text-muted py-4";
    cell.textContent = message;
  }

  function renderDoses(doses) {
    const taken = doses.filter((dose) => dose.status === "TOMADO").length;
    const pending = doses.filter((dose) => dose.status === "PENDENTE");
    document.querySelector("#doses-summary").textContent = `${taken} de ${doses.length}`;
    const nextPending = pending[0];
    document.querySelector("#doses-pending").textContent = pending.length
      ? `${pending.length} ${pending.length === 1 ? "pendente" : "pendentes"}${nextPending ? `; próxima às ${String(nextPending.hora).slice(0, 5)}` : ""}`
      : "Nenhuma dose pendente";

    doseList.replaceChildren();
    if (doses.length === 0) {
      addTableMessage("Nenhuma dose programada para hoje.");
      return;
    }

    doses.forEach((dose) => {
      const row = doseList.insertRow();
      const time = row.insertCell();
      time.textContent = String(dose.hora || "").slice(0, 5);
      const medication = row.insertCell();
      medication.textContent = `${dose.medicamento || "Medicamento"} ${dose.dosagem || ""}`.trim();
      const status = row.insertCell();
      const badge = document.createElement("span");
      const statusLabels = {
        TOMADO: ["Tomado", "text-bg-success"],
        NAO_TOMADO: ["Não tomado", "text-bg-danger"],
        PENDENTE: ["Pendente", "text-bg-warning"]
      };
      const [label, style] = statusLabels[dose.status] || ["Desconhecido", "text-bg-secondary"];
      badge.className = `badge ${style}`;
      badge.textContent = label;
      status.append(badge);

      const action = row.insertCell();
      if (dose.status === "PENDENTE") {
        const button = document.createElement("button");
        button.type = "button";
        button.className = "btn btn-sm btn-primary";
        button.textContent = "Marcar como tomado";
        button.dataset.markDose = dose.id_registro;
        action.append(button);
      } else {
        action.textContent = "—";
      }
    });
  }

  function renderLowStock(medicines) {
    const lowStock = medicines.filter((medicine) => {
      const current = Number(medicine.estoque_atual);
      const minimum = Number(medicine.estoque_minimo);
      return Number.isFinite(current) && Number.isFinite(minimum) && current <= minimum;
    });
    document.querySelector("#low-stock-count").textContent = String(lowStock.length);
    if (lowStock.length === 0) {
      addListMessage(lowStockList, "Nenhum medicamento com estoque baixo.");
      return;
    }

    lowStockList.replaceChildren();
    lowStock.forEach((medicine) => {
      const item = document.createElement("li");
      item.className = "list-group-item";
      item.textContent = `${medicine.nome}: ${medicine.estoque_atual} ${medicine.unidade} (mínimo ${medicine.estoque_minimo})`;
      lowStockList.append(item);
    });
  }

  function renderRecipes(recipes, today) {
    const todayOrdinal = dateOrdinal(localDateValue(today));
    const dueRecipes = recipes.map((recipe) => {
      const validity = dateOrdinal(recipe.validade);
      return {
        ...recipe,
        daysRemaining: validity === null ? null : Math.round((validity - todayOrdinal) / 86400000)
      };
    }).filter((recipe) => recipe.daysRemaining !== null && recipe.daysRemaining <= 7);
    document.querySelector("#recipes-due-count").textContent = String(dueRecipes.length);

    if (dueRecipes.length === 0) {
      addListMessage(recipesDueList, "Nenhuma receita vencida ou próxima do vencimento.");
      return;
    }

    recipesDueList.replaceChildren();
    dueRecipes.forEach((recipe) => {
      const item = document.createElement("li");
      item.className = "list-group-item";
      let dueText = "Vence hoje";
      if (recipe.daysRemaining < 0) {
        dueText = `Vencida há ${Math.abs(recipe.daysRemaining)} ${Math.abs(recipe.daysRemaining) === 1 ? "dia" : "dias"}`;
      } else if (recipe.daysRemaining > 0) {
        dueText = `Vence em ${recipe.daysRemaining} ${recipe.daysRemaining === 1 ? "dia" : "dias"}`;
      }
      item.textContent = `${recipe.medico} — ${dueText} (${formatDate(recipe.validade)})`;
      recipesDueList.append(item);
    });
  }

  function renderMonthlyExpenses(expenses, today) {
    const month = localDateValue(today).slice(0, 7);
    const monthlyExpenses = expenses.filter((expense) => String(expense.data_compra).slice(0, 7) === month);
    const total = monthlyExpenses.reduce((sum, expense) => {
      const value = Number(expense.valor);
      if (!Number.isFinite(value)) throw new Error("A API retornou um valor inválido em um gasto.");
      return sum + value;
    }, 0);
    const label = new Intl.DateTimeFormat("pt-BR", { month: "long", year: "numeric" }).format(today);
    document.querySelector("#monthly-expense-label").textContent =
      `Gasto em ${label.charAt(0).toUpperCase()}${label.slice(1)}`;
    document.querySelector("#monthly-expense-total").textContent = new Intl.NumberFormat("pt-BR", {
      style: "currency",
      currency: "BRL"
    }).format(total);
    document.querySelector("#monthly-expense-count").textContent =
      `${monthlyExpenses.length} ${monthlyExpenses.length === 1 ? "compra" : "compras"}`;
  }

  async function loadDashboard() {
    if (!Number.isInteger(userId) || userId < 1) {
      showFeedback(pageFeedback, "Não foi possível identificar o usuário da sessão.", "danger");
      return;
    }

    const today = new Date();
    const todayValue = localDateValue(today);
    document.querySelector("#dashboard-date").textContent = `Hoje, ${formatDate(todayValue)}`;
    try {
      await api.request(`registros-doses/gerar/${userId}/${todayValue}`, { method: "POST" });
      const [doseResult, medicineResult, recipeResult, expenseResult] = await Promise.all([
        api.request(`registros-doses/${userId}/${todayValue}`),
        api.request("medicamentos/list"),
        api.request("receitas/list"),
        api.request("gastos/list")
      ]);
      if (![doseResult, medicineResult, recipeResult, expenseResult].every((result) => Array.isArray(result.data))) {
        throw new Error("A API retornou dados inválidos para o painel.");
      }
      const doses = doseResult.data;
      const medicines = medicineResult.data;
      const recipes = recipeResult.data;
      const expenses = expenseResult.data;
      renderDoses(doses);
      renderLowStock(medicines);
      renderRecipes(recipes, today);
      renderMonthlyExpenses(expenses, today);
      pageFeedback.hidden = true;
    } catch (error) {
      if (doseList.querySelector("[data-loading]")) addTableMessage("Não foi possível carregar as doses de hoje.");
      if (lowStockList.querySelector("[data-loading]")) addListMessage(lowStockList, "Não foi possível carregar os medicamentos.");
      if (recipesDueList.querySelector("[data-loading]")) addListMessage(recipesDueList, "Não foi possível carregar as receitas.");
      showFeedback(pageFeedback, error.message, "danger");
    }
  }

  doseList.addEventListener("click", async (event) => {
    const button = event.target.closest("[data-mark-dose]");
    if (!button) return;

    button.disabled = true;
    try {
      await api.request(`registros-doses/${button.dataset.markDose}`, {
        method: "PUT",
        format: "form",
        body: { status: "TOMADO" }
      });
      await loadDashboard();
    } catch (error) {
      button.disabled = false;
      showFeedback(pageFeedback, error.message, "danger");
    }
  });

  loadDashboard();
})();
