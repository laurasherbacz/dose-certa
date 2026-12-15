(function () {
  const { api, session, showFeedback } = window.DoseCerta;
  if (!session.getToken() || !session.getUser() || Number(session.getUser().type_id) !== 2) return;

  const medicineForm = document.querySelector("#medicine-form");
  const medicineEditForm = document.querySelector("#medicine-edit-form");
  const medicineEditModalElement = document.querySelector("#medicine-edit-modal");
  const medicineEditModal = bootstrap.Modal.getOrCreateInstance(medicineEditModalElement);
  const scheduleForm = document.querySelector("#schedule-form");
  const medicineBody = document.querySelector("#medicine-list");
  const scheduleBody = document.querySelector("#schedule-list");
  const medicineFeedback = document.querySelector("#medicine-feedback");
  const editMedicineFeedback = document.querySelector("#edit-medicine-feedback");
  const scheduleFeedback = document.querySelector("#schedule-feedback");
  const pageFeedback = document.querySelector("#page-feedback");
  let medicines = [];
  let schedules = [];

  function field(form, name) {
    return form.elements.namedItem(name);
  }

  function addCell(row, value) {
    const cell = document.createElement("td");
    cell.textContent = value === null || value === undefined || value === "" ? "—" : String(value);
    row.append(cell);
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

  function formatDate(date) {
    const match = /^(\d{4})-(\d{2})-(\d{2})$/.exec(String(date || ""));
    return match ? `${match[3]}/${match[2]}/${match[1]}` : "—";
  }

  function showTableMessage(body, columns, message) {
    body.replaceChildren();
    const row = body.insertRow();
    const cell = row.insertCell();
    cell.colSpan = columns;
    cell.className = "text-center text-muted py-4";
    cell.textContent = message;
  }

  function renderMedicines() {
    medicineBody.replaceChildren();
    const selector = field(scheduleForm, "id_medicamento");
    selector.replaceChildren(new Option("Selecione um medicamento", ""));

    if (medicines.length === 0) {
      const row = medicineBody.insertRow();
      const cell = row.insertCell();
      cell.colSpan = 7;
      cell.className = "text-center text-muted py-4";
      cell.textContent = "Nenhum medicamento cadastrado.";
    }

    medicines.forEach((medicine) => {
      selector.add(new Option(`${medicine.nome} — ${medicine.dosagem}`, medicine.id_medicamento));
      const row = medicineBody.insertRow();
      addCell(row, medicine.nome);
      addCell(row, medicine.dosagem);
      addCell(row, medicine.unidade);
      addCell(row, `${medicine.estoque_atual} ${medicine.unidade}`);
      addCell(row, medicine.estoque_minimo === null || medicine.estoque_minimo === undefined
        ? "—"
        : `${medicine.estoque_minimo} ${medicine.unidade}`);
      addCell(row, formatDate(medicine.data_inicio));
      const actions = row.insertCell();
      addAction(actions, "Editar", "editMedicine", medicine.id_medicamento, "btn-outline-primary");
      addAction(actions, "Excluir", "deleteMedicine", medicine.id_medicamento, "btn-outline-danger");
    });
  }

  function renderSchedules() {
    scheduleBody.replaceChildren();
    if (schedules.length === 0) {
      const row = scheduleBody.insertRow();
      const cell = row.insertCell();
      cell.colSpan = 4;
      cell.className = "text-center text-muted py-4";
      cell.textContent = "Nenhum horário cadastrado.";
      return;
    }

    schedules.forEach((schedule) => {
      const row = scheduleBody.insertRow();
      addCell(row, `${schedule.medicamento} ${schedule.dosagem || ""}`.trim());
      addCell(row, String(schedule.hora).slice(0, 5));
      addCell(row, Number(schedule.lembrete_ativo) === 1 ? "Ativo" : "Inativo");
      const actions = row.insertCell();
      addAction(actions, "Editar", "editSchedule", schedule.id_horario, "btn-outline-primary");
      addAction(actions, "Excluir", "deleteSchedule", schedule.id_horario, "btn-outline-danger");
    });
  }

  async function loadData() {
    try {
      const [medicineResult, scheduleResult] = await Promise.all([
        api.request("medicamentos/list"),
        api.request("horarios-medicamentos/list")
      ]);
      medicines = Array.isArray(medicineResult.data) ? medicineResult.data : [];
      schedules = Array.isArray(scheduleResult.data) ? scheduleResult.data : [];
      renderMedicines();
      renderSchedules();
      pageFeedback.hidden = true;
    } catch (error) {
      if (medicineBody.querySelector("[data-loading]")) {
        showTableMessage(medicineBody, 7, "Não foi possível carregar os medicamentos.");
      }
      if (scheduleBody.querySelector("[data-loading]")) {
        showTableMessage(scheduleBody, 4, "Não foi possível carregar os horários.");
      }
      showFeedback(pageFeedback, error.message, "danger");
    }
  }

  function medicinePayload(form) {
    return {
      nome: field(form, "nome").value.trim(),
      dosagem: field(form, "dosagem").value.trim(),
      unidade: field(form, "unidade").value.trim(),
      quantidade_por_dose: Number(field(form, "quantidade_por_dose").value),
      data_inicio: field(form, "data_inicio").value,
      duracao_dias: field(form, "duracao_dias").value || null,
      estoque_atual: Number(field(form, "estoque_atual").value),
      estoque_minimo: Number(field(form, "estoque_minimo").value),
      valor_pago: field(form, "valor_pago").value || "0",
      exige_receita: field(form, "exige_receita").value
    };
  }

  async function saveMedicine(event, form, isEdit) {
    event.preventDefault();
    if (!form.reportValidity()) return;

    const id = isEdit ? field(form, "id_medicamento").value : "";
    const payload = medicinePayload(form);
    const submit = form.querySelector('[type="submit"]');
    submit.disabled = true;
    const label = submit.textContent;
    submit.textContent = "Salvando...";
    try {
      const result = await api.request(id ? `medicamentos/${id}` : "medicamentos/", {
        method: id ? "PUT" : "POST",
        format: "form",
        body: payload
      });
      if (id && Number(result.data?.estoque_minimo) !== payload.estoque_minimo) {
        throw new Error("A API não confirmou a atualização do estoque mínimo.");
      }
      showFeedback(medicineFeedback, isEdit ? "Medicamento atualizado." : "Medicamento cadastrado.", "success");
      form.reset();
      if (isEdit) medicineEditModal.hide();
      await loadData();
    } catch (error) {
      showFeedback(isEdit ? editMedicineFeedback : medicineFeedback, error.message, "danger");
    } finally {
      submit.disabled = false;
      submit.textContent = label;
    }
  }

  medicineForm.addEventListener("submit", (event) => saveMedicine(event, medicineForm, false));
  medicineEditForm.addEventListener("submit", (event) => saveMedicine(event, medicineEditForm, true));

  medicineEditModalElement.addEventListener("hidden.bs.modal", () => {
    medicineEditForm.reset();
    field(medicineEditForm, "id_medicamento").value = "";
    editMedicineFeedback.hidden = true;
  });

  medicineBody.addEventListener("click", async (event) => {
    const button = event.target.closest("button");
    if (!button) return;
    const id = button.dataset.editMedicine || button.dataset.deleteMedicine;
    const medicine = medicines.find((item) => String(item.id_medicamento) === id);
    if (!medicine) return;

    if (button.dataset.editMedicine) {
      editMedicineFeedback.hidden = true;
      Object.entries({
        nome: medicine.nome,
        dosagem: medicine.dosagem,
        unidade: medicine.unidade,
        quantidade_por_dose: medicine.quantidade_por_dose ?? "",
        data_inicio: medicine.data_inicio ?? "",
        duracao_dias: medicine.duracao_dias ?? "",
        estoque_atual: medicine.estoque_atual ?? "",
        estoque_minimo: medicine.estoque_minimo ?? "",
        valor_pago: medicine.valor_pago ?? "",
        exige_receita: medicine.exige_receita ?? ""
      }).forEach(([name, value]) => { field(medicineEditForm, name).value = value; });
      field(medicineEditForm, "id_medicamento").value = medicine.id_medicamento;
      medicineEditModal.show();
      return;
    }

    if (!window.confirm(`Excluir ${medicine.nome}?`)) return;
    try {
      await api.request(`medicamentos/${medicine.id_medicamento}`, { method: "DELETE" });
      showFeedback(medicineFeedback, "Medicamento excluído.", "success");
      await loadData();
    } catch (error) {
      showFeedback(medicineFeedback, error.message, "danger");
    }
  });

  scheduleForm.addEventListener("submit", async (event) => {
    event.preventDefault();
    if (!scheduleForm.reportValidity()) return;

    const id = field(scheduleForm, "id_horario").value;
    const body = {
      id_medicamento: Number(field(scheduleForm, "id_medicamento").value),
      hora: field(scheduleForm, "hora").value,
      lembrete_ativo: field(scheduleForm, "lembrete_ativo").checked ? 1 : 0
    };
    const submit = scheduleForm.querySelector('[type="submit"]');
    submit.disabled = true;
    const label = submit.textContent;
    submit.textContent = "Salvando...";
    try {
      await api.request(id ? `horarios-medicamentos/${id}` : "horarios-medicamentos/", {
        method: id ? "PUT" : "POST",
        format: "form",
        body
      });
      showFeedback(scheduleFeedback, id ? "Horário atualizado." : "Horário cadastrado.", "success");
      scheduleForm.reset();
      await loadData();
    } catch (error) {
      showFeedback(scheduleFeedback, error.message, "danger");
    } finally {
      submit.disabled = false;
      submit.textContent = label;
    }
  });

  scheduleBody.addEventListener("click", async (event) => {
    const button = event.target.closest("button");
    if (!button) return;
    const id = button.dataset.editSchedule || button.dataset.deleteSchedule;
    const schedule = schedules.find((item) => String(item.id_horario) === id);
    if (!schedule) return;

    if (button.dataset.editSchedule) {
      field(scheduleForm, "id_horario").value = schedule.id_horario;
      field(scheduleForm, "id_medicamento").value = schedule.id_medicamento;
      field(scheduleForm, "hora").value = String(schedule.hora).slice(0, 5);
      field(scheduleForm, "lembrete_ativo").checked = Number(schedule.lembrete_ativo) === 1;
      scheduleForm.scrollIntoView({ behavior: "smooth", block: "start" });
      return;
    }

    if (!window.confirm("Excluir este horário?")) return;
    try {
      await api.request(`horarios-medicamentos/${schedule.id_horario}`, { method: "DELETE" });
      showFeedback(scheduleFeedback, "Horário excluído.", "success");
      await loadData();
    } catch (error) {
      showFeedback(scheduleFeedback, error.message, "danger");
    }
  });

  loadData();
})();
