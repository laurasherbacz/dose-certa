<?php

error_reporting(E_ALL & ~E_DEPRECATED & ~E_USER_DEPRECATED);
// timezone para São Paulo América
date_default_timezone_set('America/Sao_Paulo');

ob_start();

require  __DIR__ . "/vendor/autoload.php";

// os headers abaixo são necessários para permitir o acesso a API por clientes externos ao domínio
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header('Access-Control-Allow-Credentials: true'); // Permitir credenciais

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

use CoffeeCode\Router\Router;
// localhost/acme-3am/api
$route = new Router(url("api"),":");

$route->namespace("Source\Controller");
// localhost/acme-3am/api/hello
$route->get("/hello", "Api:hello");

// Medicamentos em uso e catálogo mantido pela administração
$route->group("/medicamentos");
$route->get("/list/{medicamento_id}", "Medicamentos:listById");
$route->get("/list", "Medicamentos:listAll");
$route->get("/list/paginator/{page}/{per_page}", "Medicamentos:listPaginator");
$route->post("/", "Medicamentos:insert");
$route->put("/{medicamento_id}", "Medicamentos:update");
$route->delete("/{medicamento_id}", "Medicamentos:delete");
$route->group(null);

$route->group("/horarios-medicamentos");
$route->get("/list", "HorariosMedicamentos:listAll");
$route->get("/list/{id_horario}", "HorariosMedicamentos:listById");
$route->post("/", "HorariosMedicamentos:insert");
$route->put("/{id_horario}", "HorariosMedicamentos:update");
$route->delete("/{id_horario}", "HorariosMedicamentos:delete");
$route->group(null);

$route->group("/receitas");
$route->get("/list", "Receitas:list");
$route->get("/list/{id_receita}", "Receitas:listById");
$route->post("/", "Receitas:insert");
$route->put("/{id_receita}", "Receitas:update");
$route->delete("/{id_receita}", "Receitas:delete");
$route->group(null);

$route->group("/receitas-medicamentos");
$route->get("/list", "ReceitasMedicamentos:list");
$route->get("/list/{id_receita}", "ReceitasMedicamentos:listById");
$route->post("/", "ReceitasMedicamentos:insert");
$route->put("/{id_receita}/{id_medicamento}", "ReceitasMedicamentos:update");
$route->delete("/{id_receita}/{id_medicamento}", "ReceitasMedicamentos:delete");
$route->group(null);

$route->group("/gastos");
$route->get("/list", "Gastos:list");
$route->get("/list/{id_gasto}", "Gastos:listById");
$route->post("/", "Gastos:insert");
$route->put("/{id_gasto}", "Gastos:update");
$route->delete("/{id_gasto}", "Gastos:delete");
$route->group(null);

$route->group("/compartilhamentos-acesso");
$route->get("/list", "CompartilhamentosAcesso:list");
$route->get("/list/{id_compartilhamento}", "CompartilhamentosAcesso:listById");
$route->post("/", "CompartilhamentosAcesso:insert");
$route->put("/{id_compartilhamento}", "CompartilhamentosAcesso:update");
$route->delete("/{id_compartilhamento}", "CompartilhamentosAcesso:delete");
$route->group(null);

$route->group("/registros-doses");
$route->post("/gerar/{id_titular}/{data_prevista}", "RegistrosDoses:generateForDate");
$route->get("/{id_titular}/{data_prevista}", "RegistrosDoses:listByDate");
$route->put("/{id_registro}", "RegistrosDoses:markStatus");
$route->group(null);

$route->group("/catalogo-medicamentos");
$route->get("/list/{catalogo_id}", "CatalogoMedicamentos:listById");
$route->get("/list", "CatalogoMedicamentos:listAll");
$route->get("/{catalogo_id}/imagens", "CatalogoMedicamentos:listImages");
$route->post("/{catalogo_id}/imagens", "CatalogoMedicamentos:uploadImages");
$route->delete("/{catalogo_id}/imagens/{image_id}", "CatalogoMedicamentos:deleteImage");
$route->post("/", "CatalogoMedicamentos:insert");
$route->put("/{catalogo_id}", "CatalogoMedicamentos:update");
$route->delete("/{catalogo_id}", "CatalogoMedicamentos:delete");
$route->group(null);

$route->get("/products", "Products:productsList");
$route->get("/products/menu", "Products:productsMenu");
$route->get("/products/list/{productId}","Products:productsListById");
$route->put("/products/{productId}","Products:update");
$route->delete("/products/{productId}","Products:delete");
$route->post("/products", "Products:insert");
$route->get("/products-categories/list", "ProductsCategories:productsCategoriesList");


$route->get("/users/list", "Users:usersList");
$route->get("/users/administrators", "Users:administratorsList");
$route->post("/register","Users:register"); // Registrar usuário comum
$route->post("/login","Users:auth"); // login de usuário comum
$route->put("/update","Users:update"); // update de usuário comum
$route->get("/users/me", "Users:me");
$route->post("/users/photo", "Users:uploadPhoto");
$route->post("/register-admin","Users:registerAdmin"); // Registrar usuário admin (somente proprietário)
$route->post("/login-admin","Users:authAdmin"); // login de usuário admin
$route->put("/update-admin","Users:updateAdmin"); // update de usuário admin


/* ============== FAQS ================*/
$route->get("/faqs-categories/list", "FaqsCategories:faqsCategoryList");
$route->get("/faqs-categories/list/{categoryId}", "FaqsCategories:faqsCategoryListById");

$route->get("/faqs/list", "Faqs:faqsListAll");
$route->get("/faqs/list/{faqId}", "Faqs:faqsListById");

$route->post("/faqs-categories/create", "FaqsCategories:faqsCategoriesCreate");
$route->post("/faqs/insert", "Faqs:faqInsert");

$route->put("/faqs/update/{faqId}", "Faqs:faqUpdate");
$route->put("/faqs-categories/update/{categoryId}", "FaqsCategories:faqCategoryUpdate");

$route->delete("/faqs/{faqId}", "Faqs:faqDelete");
$route->delete("/faqs-categories/{categoryId}", "FaqsCategories:faqCategoryDelete");

// Orders
$route->get("/orders", "Orders:ordersList");
$route->get("/orders/list/{orderId}", "Orders:ordersListById");
$route->post("/orders", "Orders:insert");
$route->put("/orders/{orderId}", "Orders:update");
$route->delete("/orders/{orderId}", "Orders:delete");

// OrdersItems
$route->get("/orders-items", "OrdersItems:ordersItemsList");
$route->get("/orders-items/list/{orderItemId}", "OrdersItems:ordersItemsListById");
$route->post("/orders-items", "OrdersItems:insert");
$route->put("/orders-items/{orderItemId}", "OrdersItems:update");
$route->delete("/orders-items/{orderItemId}", "OrdersItems:delete");
// --------------- Fim - Exercícios - Desafios ---------------

$route->dispatch(); 

/** ERROR REDIRECT */
if ($route->error()) {
    header('Content-Type: application/json; charset=UTF-8');
    //http_response_code(404);

    echo json_encode([
        "code" => 404,
        "status" => "not_found",
        "message" => "URL não encontrada"
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

}

ob_end_flush(); 