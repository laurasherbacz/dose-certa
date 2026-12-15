(function () {
  const { api, showFeedback } = window.DoseCerta;
  const feedback = document.getElementById("admin-feedback");

  async function loadDashboard() {
    try {
      const [usersResult, catalogResult, faqResult] = await Promise.all([
        api.request("users/list"),
        api.request("catalogo-medicamentos/list"),
        api.request("faqs/list")
      ]);
      const users = usersResult.data;
      const catalog = catalogResult.data;
      const faqs = faqResult.data;
      if (!users || !Array.isArray(catalog) || !Array.isArray(faqs)) {
        throw new Error("A API retornou dados incompletos para o painel.");
      }

      const activeCatalog = catalog.filter((item) => Number(item.ativo) === 1).length;
      const publishedFaqs = faqs.filter((faq) => Number(faq.publicada) === 1).length;
      document.getElementById("common-user-count").textContent = users.usuarios_comuns ?? "—";
      document.getElementById("admin-user-count").textContent = users.administradores ?? "—";
      document.getElementById("catalog-count").textContent = activeCatalog;
      document.getElementById("catalog-subtitle").textContent = `${catalog.length} itens cadastrados`;
      document.getElementById("published-faq-count").textContent = publishedFaqs;
      document.getElementById("draft-faq-count").textContent = `rascunhos: ${faqs.length - publishedFaqs}`;
    } catch (error) {
      showFeedback(feedback, error.message, "danger");
    }
  }

  loadDashboard();
})();
