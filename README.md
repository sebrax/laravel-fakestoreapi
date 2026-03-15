# Fakestore API

Uma API REST em Laravel 12 que espelha a [Fakestore API](https://fakestoreapi.com) pública, persistindo produtos localmente e expondo endpoints para listagem, filtragem, atualização, exclusão e agregação.

---

## Índice

- [Visão Geral](#visão-geral)
- [Arquitetura](#arquitetura)
- [Requisitos](#requisitos)
- [Instalação e Configuração](#instalação-e-configuração)
- [Executando a Aplicação](#executando-a-aplicação)
- [Variáveis de Ambiente](#variáveis-de-ambiente)
- [Endpoints da API](#endpoints-da-api)
- [Documentação da API](#documentação-da-api)
- [Executando os Testes](#executando-os-testes)
- [Importando a Coleção do Postman](#importando-a-coleção-do-postman)

---

## Visão Geral

A aplicação busca produtos da API Fakestore externa e os armazena localmente em um banco de dados MySQL. Uma vez importados, os produtos podem ser consultados com filtros, parcialmente atualizados e excluídos de forma lógica (soft delete) com uma justificativa obrigatória. Todas as mutações são registradas em uma tabela de auditoria (`product_logs`).

Comportamentos principais:

- **Importação idempotente** — executar a importação múltiplas vezes cria novos produtos, atualiza os alterados e ignora os idênticos. Produtos excluídos logicamente são restaurados automaticamente caso reapareçam na fonte externa.
- **Preço calculado** — toda resposta de produto inclui `price_with_tax`, calculado com 10% sobre o preço armazenado.
- **Regra de negócio na exclusão** — produtos com `rating_rate` acima de `4.5` não podem ser excluídos.
- **Auditoria** — cada atualização (com diff por campo) e cada exclusão (com motivo) é registrada em `product_logs`.
- **Lógica de retry** — o cliente da API externa tenta a requisição até 3 vezes com back-off exponencial antes de retornar `503`.

---

## Arquitetura

```
app/
├── Http/
│   ├── Controllers/     # Camada HTTP — delega para os serviços
│   ├── Requests/        # Validação via Form Requests
│   └── Resources/       # Formatação das respostas (ProductResource)
├── Services/
│   ├── ProductService.php        # Regras de negócio: import, list, update, delete, statistics
│   └── FakestoreApiService.php   # Cliente da API externa com retry (3 tentativas)
├── Repositories/
│   ├── ProductRepositoryInterface.php
│   ├── ProductRepository.php     # Implementação com Eloquent
│   ├── LogRepositoryInterface.php
│   └── LogRepository.php
├── DTOs/
│   └── ProductDto.php            # Objeto de valor tipado mapeado da resposta da API externa
├── Models/
│   ├── Product.php               # Chave primária UUID, soft deletes
│   └── ProductLog.php            # Registro de auditoria por ação no produto
└── Exceptions/
    ├── ExternalApiException.php      # Retorna 503 quando a API externa está indisponível
    └── ProductDeletionException.php  # Retorna 422 na violação da regra de rating
```

---

## Requisitos

| Requisito | Versão |
|---|---|
| PHP | ^8.2 |
| Composer | ^2.x |
| MySQL | ^8.0 |
| Node.js | ^18.x (para build dos assets) |

---

## Instalação e Configuração

**1. Clone o repositório**

```bash
git clone <url-do-repositorio>
cd fakestoreapi
```

**2. Execute o script de setup**

Este comando instala as dependências PHP e Node, copia o `.env.example` para `.env`, gera a chave da aplicação e executa todas as migrations:

```bash
composer setup
```

**3. Configure o ambiente**

Abra o arquivo `.env` e preencha as credenciais do banco de dados e a URL da API externa:

```env
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=fakestoreapi
DB_USERNAME=root
DB_PASSWORD=sua_senha

FAKESTORE_API_URL=https://fakestoreapi.com/products
```

**4. (Opcional) Crie o banco de dados manualmente**

Caso o banco ainda não exista, crie-o antes de rodar as migrations:

```sql
CREATE DATABASE fakestoreapi CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Em seguida, execute as migrations:

```bash
php artisan migrate
```

---

## Executando a Aplicação

Inicie o servidor de desenvolvimento:

```bash
php artisan serve
```

A API estará disponível em `http://localhost:8000/api`.

Alternativamente, o script all-in-one inicia o servidor HTTP, o worker de filas e o Vite simultaneamente:

```bash
composer dev
```

---

## Variáveis de Ambiente

| Variável | Descrição | Padrão / Exemplo |
|---|---|---|
| `APP_NAME` | Nome da aplicação | `Laravel` |
| `APP_ENV` | Ambiente | `local` |
| `APP_KEY` | Chave de criptografia (gerada automaticamente) | — |
| `APP_URL` | URL base | `http://localhost` |
| `DB_CONNECTION` | Driver do banco de dados | `mysql` |
| `DB_HOST` | Host do banco de dados | `127.0.0.1` |
| `DB_PORT` | Porta do banco de dados | `3306` |
| `DB_DATABASE` | Nome do banco de dados | `fakestoreapi` |
| `DB_USERNAME` | Usuário do banco de dados | `root` |
| `DB_PASSWORD` | Senha do banco de dados | — |
| `FAKESTORE_API_URL` | Endpoint da API de produtos externa | `https://fakestoreapi.com/products` |

---

## Endpoints da API

Todos os endpoints são prefixados com `/api`. Os endpoints versionados estão sob `/api/v1`.

### Health Check

| Método | Endpoint | Descrição |
|---|---|---|
| `GET` | `/api/healthcheck` | Retorna status da aplicação, versão e timestamp |

**Resposta `200`:**
```json
{
  "name": "Laravel",
  "status": "Healthy",
  "version": "1.0.0",
  "timestamp": "2026-03-15T00:00:00.000000Z"
}
```

---

### `POST /api/v1/products/import`

Busca todos os produtos da API Fakestore externa e faz upsert local. Pode ser chamado múltiplas vezes com segurança — produtos existentes e sem alteração são ignorados.

**Resposta `200`:**
```json
{
  "imported": 15,
  "updated": 3,
  "skipped": 2
}
```

| Status | Condição |
|---|---|
| `200` | Importação concluída |
| `503` | API externa indisponível após 3 tentativas |

---

### `GET /api/v1/products`

Retorna uma lista paginada de produtos com filtros e ordenação opcionais.

**Parâmetros de query:**

| Parâmetro | Tipo | Restrições | Descrição |
|---|---|---|---|
| `price_min` | numeric | `>= 0` | Preço mínimo |
| `price_max` | numeric | `>= 0`, `>= price_min` | Preço máximo |
| `category` | string | — | Correspondência exata de categoria |
| `search` | string | `min: 1` | Busca no título do produto (LIKE) |
| `rating_min` | numeric | `0–5` | Avaliação mínima |
| `sort_by` | string | `price`, `title`, `rating` | Campo de ordenação (padrão: `title`) |
| `sort_direction` | string | `asc`, `desc` | Direção da ordenação (padrão: `asc`) |
| `per_page` | integer | `1–100` | Itens por página (padrão: `15`) |

**Resposta `200`** — coleção paginada com `data`, `links` e `meta`.

---

### `GET /api/v1/products/{id}`

Retorna um único produto pelo UUID.

**Resposta `200`:**
```json
{
  "data": {
    "id": "019ced85-c8c1-70a4-86d8-e88784503375",
    "external_id": 10,
    "title": "SanDisk SSD PLUS 1TB Internal SSD",
    "price": 109.0,
    "price_with_tax": 119.9,
    "description": "...",
    "category": "electronics",
    "image": "https://fakestoreapi.com/img/...",
    "rating_rate": 2.9,
    "rating_count": 470,
    "created_at": "2026-03-14T18:04:53.000000Z",
    "updated_at": "2026-03-14T18:04:53.000000Z"
  }
}
```

| Status | Condição |
|---|---|
| `200` | Encontrado |
| `404` | Não encontrado |

---

### `PATCH /api/v1/products/{id}`

Atualiza parcialmente um produto. Somente `title`, `price` e `category` podem ser alterados. Cada campo modificado é registrado com diff em `product_logs`.

**Parâmetros da requisição (query string ou corpo JSON):**

| Campo | Tipo | Restrições |
|---|---|---|
| `title` | string | `min: 3` |
| `price` | numeric | `> 0` |
| `category` | string | `min: 1` |

**Resposta `200`** — `ProductResource` atualizado.

| Status | Condição |
|---|---|
| `200` | Atualizado |
| `422` | Falha de validação |
| `404` | Não encontrado |

---

### `DELETE /api/v1/products/{id}`

Exclui logicamente (soft delete) um produto. O campo `reason` é obrigatório. Produtos com `rating_rate > 4.5` são protegidos e não podem ser excluídos.

**Parâmetros da requisição (query string ou corpo JSON):**

| Campo | Tipo | Restrições |
|---|---|---|
| `reason` | string | **obrigatório** |

**Resposta `204`** — sem conteúdo em caso de sucesso.

| Status | Condição |
|---|---|
| `204` | Excluído |
| `422` | Motivo ausente ou `rating_rate > 4.5` |
| `404` | Não encontrado |

---

### `GET /api/v1/products/statistics`

Retorna estatísticas agregadas de todos os produtos não excluídos.

**Resposta `200`:**
```json
{
  "total_products": 20,
  "average_price": 162.05,
  "highest_price": 999.99,
  "lowest_price": 7.95,
  "categories_count": 4
}
```

---

## Documentação da API

Este projeto utiliza o [Scramble](https://scramble.dedoc.co) para gerar documentação OpenAPI interativa diretamente do código-fonte — sem necessidade de anotações.

Com a aplicação em execução, acesse:

```
http://localhost:8000/docs/api
```

---

## Executando os Testes

A suíte de testes utiliza o [Pest PHP](https://pestphp.com). Os testes de integração usam `RefreshDatabase` e rodam contra a conexão de banco de dados configurada.

**Executar todos os testes:**

```bash
composer test
```

Ou diretamente via Artisan:

```bash
php artisan test
```

**Executar um arquivo específico:**

```bash
php artisan test tests/Feature/ProductEndpointsTest.php
php artisan test tests/Feature/ProductServiceTest.php
php artisan test tests/Unit/ProductDtoTest.php
```

**Executar com relatório de cobertura:**

```bash
php artisan test --coverage
```

### Suítes de teste

| Arquivo | Tipo | Descrição |
|---|---|---|
| `tests/Feature/ProductEndpointsTest.php` | Integração | Testes HTTP para todos os endpoints da API |
| `tests/Feature/ProductServiceTest.php` | Unitário | Lógica do `ProductService` com repositórios mockados |
| `tests/Feature/FakestoreApiServiceTest.php` | Unitário | Cliente da API externa e comportamento de retry |
| `tests/Unit/ProductDtoTest.php` | Unitário | Mapeamento do `ProductDto` a partir da resposta da API |

---

## Importando a Coleção do Postman

O arquivo `fakestore_api.postman_collection.json` na raiz do projeto contém todas as requisições com exemplos de resposta salvos.

**Passo 1 — Abra o Postman**

Inicie o aplicativo desktop do Postman ou acesse [web.postman.co](https://web.postman.co).

**Passo 2 — Importe o arquivo**

- Clique em **Import** (canto superior esquerdo)
- Selecione **Files** e escolha o arquivo `fakestore_api.postman_collection.json` na raiz do projeto
- Clique em **Import**

**Passo 3 — Configure a variável `baseUrl`**

A coleção utiliza a variável `baseUrl` para o host. Após importar:

- Abra a coleção **Fakestore API**
- Clique na aba **Variables**
- Defina o `Current value` de `baseUrl` como `http://localhost:8000/api`
- Clique em **Save**

**Passo 4 — Execute as requisições na ordem recomendada**

1. **Import Products** `POST /v1/products/import` — popula o banco local a partir da API externa. O script de pós-resposta embutido chama automaticamente o List Products e armazena o UUID do primeiro produto na variável `productId` da coleção.
2. **List Products** `GET /v1/products` — lista todos os produtos
3. **List Products (Filtered)** `GET /v1/products?category=electronics&sort_by=price&...` — aplica filtros
4. **Get Single Product** `GET /v1/products/{{productId}}` — utiliza a variável `productId` definida no passo 1
5. **Edit Product** `PATCH /v1/products/{{productId}}` — atualiza `title`, `price` ou `category`
6. **Statistics** `GET /v1/products/statistics` — exibe dados agregados
7. **Delete Product** `DELETE /v1/products/{{productId}}` — exclusão lógica com motivo obrigatório

> A variável `productId` é preenchida automaticamente pelo script de pós-resposta da requisição **Import Products**. Se o banco estiver vazio ao executá-la, os produtos serão importados e o UUID do primeiro será capturado imediatamente.
